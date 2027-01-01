<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\GpRequests\Enums\ItemDecision;
use App\Domains\GpRequests\Enums\RequestEventType;
use App\Domains\GpRequests\Enums\RequestSource;
use App\Domains\GpRequests\Enums\RequestStatus;
use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestItem;
use App\Domains\GpRequests\Repositories\GpRequestEventRepository;
use App\Domains\GpRequests\Repositories\GpRequestRepository;
use App\Domains\GpRequests\Support\EndDateGroups;
use App\Domains\GpRequests\Support\GpRequestFilters;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Services\GpSurgeryService;
use App\Domains\Patients\Services\PatientService;
use App\Domains\Reminders\Services\ReminderLookup;
use App\Domains\Reminders\Services\ReminderStops;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\NumberSequence;
use BackedEnum;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class GpRequestService
{
    private const FIELDS = ['source', 'gp_surgery_id', 'gp_id', 'gp_email', 'send_method', 'message_to_gp'];

    /** GP-30: after a failed email the GP may still have read it, so the rest stays as it was. */
    private const FIELDS_AFTER_FAILURE = ['gp_email', 'send_method'];

    public function __construct(
        private readonly GpRequestRepository $requests,
        private readonly GpRequestEventRepository $events,
        private readonly GpRequestAccess $access,
        private readonly RequestMedicines $medicines,
        private readonly PatientService $patients,
        private readonly GpSurgeryService $surgeries,
        private readonly ReorderWindow $window,
        private readonly ReminderLookup $reminders,
        private readonly ReminderStops $reminderStops,
    ) {}

    /** @return LengthAwarePaginator<int, GpRequest> */
    public function search(GpRequestFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->requests->page($filters, $this->patientIds($filters), $page, config('gp_requests.list.per_page'));
    }

    /** @return array<string, int> Every tab, with "all" as their sum. */
    public function tabCounts(GpRequestFilters $filters): array
    {
        $found = $this->requests->countByStatus($filters, $this->patientIds($filters));
        $counts = [];

        foreach (RequestStatus::cases() as $status) {
            $counts[$status->value] = $found[$status->value] ?? 0;
        }

        return ['all' => array_sum($counts), ...$counts];
    }

    public function details(string $id): GpRequest
    {
        return $this->requests->detailsOrFail($id);
    }

    /**
     * GP-49: one Pending request for each group of end dates.
     *
     * @param  array<string, mixed>  $input
     * @return list<GpRequest>
     */
    public function create(array $input, bool $allowRepeats, User $user): array
    {
        return DB::transaction(function () use ($input, $allowRepeats, $user): array {
            $patient = $this->access->patientForRequest($input['patient_id']);
            $rows = $this->medicines->rows($input['items'], $patient);

            if (! $allowRepeats) {
                $this->refuseRepeats($patient, $rows);
            }

            $selection = $this->surgeries->checkSelection($input['gp_surgery_id'], $input['gp_id'] ?? null);

            // GP-09, REM-39: the next step of a reminder that the patient confirmed.
            $reminder = isset($input['reminder_id'])
                ? $this->reminders->lockForGpRequest($input['reminder_id'], $patient->recordIds())
                : null;

            return $this->savePending($patient, $rows, [
                ...Arr::only($input, self::FIELDS),
                ...$reminder === null ? [] : ['reminder_id' => $reminder->id, 'source' => RequestSource::Reminder],
                ...$selection,
                'gp_email' => $input['gp_email'] ?? $this->surgeries->surgeryEmail($selection['gp_surgery_id']),
            ], $user);
        });
    }

    /**
     * GP-44: a new Pending request with the medicines that the GP rejected.
     *
     * @return list<GpRequest>
     */
    public function copy(string $id, bool $allowRepeats, User $user): array
    {
        return DB::transaction(function () use ($id, $allowRepeats, $user): array {
            // Locked, so that a decision cannot be corrected while its medicines are copied.
            $old = $this->requests->lockOrFail($id);

            if (! $old->status->hasRejection()) {
                throw $this->access->wrongStatus($old);
            }

            $patient = $this->access->patientForRequest($old->patient_id);
            $rejected = $old->items->filter(fn (GpRequestItem $item) => $item->decision === ItemDecision::Rejected);
            $rows = $this->medicines->rowsFrom($rejected, $patient);

            if (! $allowRepeats) {
                $this->refuseRepeats($patient, $rows);
            }

            return $this->savePending($patient, $rows, [
                'source' => $old->source,
                'gp_surgery_id' => $old->gp_surgery_id,
                'gp_id' => $old->gp_id,
                'gp_email' => $old->surgery->email,
                'previous_request_id' => $old->id,
            ], $user);
        });
    }

    /**
     * Fields that are not in the input stay as they are.
     *
     * @param  array<string, mixed>  $input
     */
    public function edit(string $id, int $version, array $input, bool $allowRepeats, User $user): GpRequest
    {
        return DB::transaction(function () use ($id, $version, $input, $allowRepeats, $user): GpRequest {
            $request = $this->access->lockForChange($id, $version);

            if (! $request->status->canBeSent()) {
                throw $this->access->wrongStatus($request);
            }

            $allowed = $request->status === RequestStatus::Pending
                ? [...self::FIELDS, 'items']
                : self::FIELDS_AFTER_FAILURE;

            if (Arr::except($input, $allowed) !== []) {
                throw new ApiException(
                    'This request was already emailed. Only the GP email and the sending method can be changed.',
                    409,
                    errorCode: 'ALREADY_EMAILED',
                );
            }

            $request->forceFill([...Arr::only($input, self::FIELDS), ...$this->selection($request, $input)]);
            $changes = [
                ...$this->fieldChanges($request),
                ...isset($input['items']) ? $this->changeItems($request, $input['items'], $allowRepeats) : [],
            ];

            if ($changes !== []) {
                $this->access->save($request);
                $this->events->record($request, RequestEventType::Edited, $user, $changes);
            }

            if (isset($changes['items'])) {
                $this->reminderStops->endOrdered($request->patient->recordIds(), $request->items()->pluck('medicine_key')->all(), $user);
            }

            return $request;
        });
    }

    /** GP-43 */
    public function markPatientTold(string $id, int $version, User $user): GpRequest
    {
        return DB::transaction(function () use ($id, $version, $user): GpRequest {
            $request = $this->access->lockForChange($id, $version);

            if (! $request->status->hasRejection() || $request->patient_told_at !== null) {
                throw $this->access->wrongStatus($request);
            }

            $request->forceFill(['patient_told_at' => now(), 'patient_told_by' => $user->id]);
            $this->access->save($request);
            $this->events->record($request, RequestEventType::PatientTold, $user);

            return $request;
        });
    }

    /** @return ?list<string> */
    private function patientIds(GpRequestFilters $filters): ?array
    {
        return $filters->patientId === null ? null : $this->patients->profileIds($filters->patientId);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $attributes
     * @return list<GpRequest>
     */
    private function savePending(Patient $patient, array $rows, array $attributes, User $user): array
    {
        $saved = [];

        foreach (EndDateGroups::split($rows) as $group) {
            $number = NumberSequence::next('gp_requests');
            $request = $this->requests->create([
                ...$attributes,
                ...$this->window->of($patient, $group),
                'code_number' => $number,
                'request_code' => sprintf('GPR-%04d', $number),
                'patient_id' => $patient->id,
                'status' => RequestStatus::Pending,
                'requested_at' => now(),
                'created_by' => $user->id,
            ], $group);

            $this->events->record($request, RequestEventType::Created, $user, ['items' => $this->summary($group)]);
            $saved[] = $request;
        }

        // REM-45: the patient has ordered, so no more reminders for these medicines.
        $this->reminderStops->endOrdered($patient->recordIds(), array_column($rows, 'medicine_key'), $user);

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{gp_surgery_id?: string, gp_id?: ?string}
     */
    private function selection(GpRequest $request, array $input): array
    {
        if (! array_key_exists('gp_surgery_id', $input) && ! array_key_exists('gp_id', $input)) {
            return [];
        }

        $surgeryId = $input['gp_surgery_id'] ?? $request->gp_surgery_id;
        // A GP belongs to one surgery, so a new surgery clears the old GP.
        $currentGpId = $surgeryId === $request->gp_surgery_id ? $request->gp_id : null;

        return $this->surgeries->checkSelection(
            $surgeryId,
            array_key_exists('gp_id', $input) ? $input['gp_id'] : $currentGpId,
        );
    }

    /** @return array<string, array{0: ?string, 1: ?string}> */
    private function fieldChanges(GpRequest $request): array
    {
        $changes = [];

        foreach (self::FIELDS as $field) {
            if ($request->isDirty($field)) {
                $changes[$field] = [$this->plain($request->getOriginal($field)), $this->plain($request->getAttribute($field))];
            }
        }

        return $changes;
    }

    private function plain(mixed $value): ?string
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    /**
     * @param  list<array{medicine_id: string, quantity: int|string}>  $items
     * @return array<string, array{0: list<string>, 1: list<string>}>
     */
    private function changeItems(GpRequest $request, array $items, bool $allowRepeats): array
    {
        $patient = $request->currentPatient();
        $rows = $this->medicines->rows($items, $patient, $request);
        $old = $this->medicines->rowsFrom($request->items, $patient);
        $before = $this->summary($old);
        $after = $this->summary($rows);

        if ($before === $after) {
            return [];
        }

        if (! $allowRepeats) {
            $oldKeys = array_column($old, 'medicine_key');
            $added = array_filter($rows, fn (array $row) => ! in_array($row['medicine_key'], $oldKeys, true));
            $this->refuseRepeats($patient, array_values($added), $request);
        }

        $this->requests->replaceItems($request, $rows);
        $request->forceFill($this->window->of($patient, $rows));

        return ['items' => [$before, $after]];
    }

    /**
     * GP-16: a warning, not a rule. The person can send the same input again and allow it.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function refuseRepeats(Patient $patient, array $rows, ?GpRequest $request = null): void
    {
        $open = $rows === [] ? collect() : $this->requests->askingFor(
            $this->patients->profileIds($patient->id),
            array_column($rows, 'medicine_key'),
            $request?->id,
        );

        if ($open->isEmpty()) {
            return;
        }

        throw new ApiException(
            $open->pluck('request_code')->join(', ', ' and ')
                .($open->count() === 1 ? ' already asks' : ' already ask').' for this medicine. Open it, or continue.',
            409,
            ['open_requests' => $open->map->only(['id', 'request_code'])->values()->all()],
            errorCode: 'MEDICINE_ALREADY_REQUESTED',
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<string> Such as "Omeprazole 20 mg, 28 tablets".
     */
    private function summary(array $rows): array
    {
        return array_map(
            fn (array $row) => trim("{$row['medicine_name']} {$row['strength']}").", {$row['quantity_unit']->quantity($row['quantity'])}",
            $rows,
        );
    }
}
