<?php

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\EntryWay;
use App\Domains\Orders\Enums\OrderEventType;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\OrderTab;
use App\Domains\Orders\Exceptions\RxwebReferenceUsed;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderEventRepository;
use App\Domains\Orders\Repositories\OrderRepository;
use App\Domains\Orders\Support\OrderFilters;
use App\Domains\Patients\Services\PatientService;
use App\Domains\Reminders\Services\ReminderPlanner;
use App\Models\User;
use App\Shared\Support\NumberSequence;
use BackedEnum;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /** Fields whose changes are kept in the history. */
    private const FIELDS = [
        'patient_id', 'rxweb_order_ref', 'entry_way', 'source', 'gp_surgery_id', 'gp_id', 'gp_request_id',
        'prescription_date', 'prescription_type', 'set_reminder', 'note',
    ];

    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderEventRepository $events,
        private readonly OrderAccess $access,
        private readonly OrderMedicines $medicines,
        private readonly OrderFormCheck $check,
        private readonly PatientService $patients,
        private readonly ReminderPlanner $reminders,
    ) {}

    /** @return LengthAwarePaginator<int, Order> */
    public function search(OrderFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->orders->page($filters, $this->patientIds($filters), $page, config('orders.list.per_page'));
    }

    /** @return array<string, int> Every tab, with "all" as their sum. */
    public function tabCounts(OrderFilters $filters): array
    {
        $found = $this->orders->countByStatus($filters, $this->patientIds($filters));
        $counts = [];

        foreach (OrderTab::cases() as $tab) {
            $counts[$tab->value] = array_sum(array_map(
                fn (OrderStatus $status) => $found[$status->value] ?? 0,
                $tab->statuses(),
            ));
        }

        return ['all' => array_sum($counts), ...$counts];
    }

    public function details(string $id): Order
    {
        return $this->orders->detailsOrFail($id);
    }

    /** @param array<string, mixed> $input Every field of the form. */
    public function create(array $input, User $user): Order
    {
        return $this->refusingUsed($input, null, fn () => DB::transaction(function () use ($input, $user): Order {
            // OR-18, OR-52: refuses an inactive patient, and saves on the main record.
            $patient = $this->patients->forNewWork($input['patient_id']);
            $this->recheckGpRequest($input, null);
            $rows = $this->medicines->rows($input['items']);
            $number = NumberSequence::next('orders');

            $order = $this->orders->create([
                ...Arr::only($input, self::FIELDS),
                'patient_id' => $patient->id,
                'order_number' => $number,
                'order_code' => "ORD-{$number}",
                'status' => OrderStatus::Received,
                'created_by' => $user->id,
            ], $rows);

            $this->events->record($order, OrderEventType::Received, $user, ['items' => $this->medicines->summary($rows)]);
            $this->reminders->orderSaved($order, $user);

            return $order;
        }, OrderAccess::TRIES));
    }

    /**
     * OR-34: only until dispensing starts.
     *
     * @param  int  $version  The version the person started from.
     * @param  array<string, mixed>  $input  Every field of the form.
     */
    public function edit(string $id, int $version, array $input, User $user): Order
    {
        return $this->refusingUsed($input, $id, fn () => DB::transaction(function () use ($id, $version, $input, $user): Order {
            $order = $this->orders->lockOrFail($id);

            if ($order->status !== OrderStatus::Received) {
                throw $this->access->wrongStatus($order);
            }

            if ($order->version !== $version) {
                throw $this->access->versionConflict();
            }

            $this->recheckGpRequest($input, $order);
            $order->forceFill([
                ...Arr::only($input, self::FIELDS),
                'patient_id' => $this->patientForEdit($order, $input['patient_id']),
            ]);
            $changes = [...$this->fieldChanges($order), ...$this->changeItems($order, $input['items'])];

            if ($changes !== []) {
                $this->access->save($order);
                $this->events->record($order, OrderEventType::Edited, $user, $changes);
            }

            // Another note must not change a reminder that staff changed by hand.
            if (Arr::hasAny($changes, ['patient_id', 'prescription_type', 'set_reminder', 'items'])) {
                $this->reminders->orderEdited($order, Arr::hasAny($changes, ['prescription_type', 'set_reminder']), $user);
            }

            return $order;
        }, OrderAccess::TRIES));
    }

    /** @return ?list<string> */
    private function patientIds(OrderFilters $filters): ?array
    {
        return $filters->patientId === null ? null : $this->patients->profileIds($filters->patientId);
    }

    /** A patient who became inactive keeps this order, but it cannot move to an inactive one. */
    private function patientForEdit(Order $order, string $patientId): string
    {
        return in_array($order->patient_id, $this->patients->profileIds($patientId), true)
            ? $order->patient_id
            : $this->patients->forNewWork($patientId)->id;
    }

    /**
     * The form checked this already. Now the request is locked, so its decision cannot be
     * corrected before the order is saved.
     *
     * @param  array<string, mixed>  $input
     */
    private function recheckGpRequest(array $input, ?Order $order): void
    {
        if ($input['entry_way'] !== EntryWay::MedspointRepeat->value) {
            return;
        }

        $problems = $this->check->gpRequestProblems(
            $input['gp_request_id'],
            $input['patient_id'],
            $this->medicines->typed($input['items']),
            $order,
            lock: true,
        );

        if ($problems !== []) {
            throw ValidationException::withMessages($problems);
        }
    }

    /** @return array<string, array{0: mixed, 1: mixed}> */
    private function fieldChanges(Order $order): array
    {
        $plain = fn (mixed $value) => $value instanceof BackedEnum ? $value->value : $value;
        $changes = [];

        foreach (self::FIELDS as $field) {
            if ($order->isDirty($field)) {
                $changes[$field] = [$plain($order->getOriginal($field)), $plain($order->getAttribute($field))];
            }
        }

        return $changes;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, array{0: list<string>, 1: list<string>}>
     */
    private function changeItems(Order $order, array $items): array
    {
        $rows = $this->medicines->rows($items, $order->items);
        $before = $this->medicines->summary($order->items);
        $after = $this->medicines->summary($rows);

        if ($before === $after) {
            return [];
        }

        $this->orders->replaceItems($order, $rows);

        return ['items' => [$before, $after]];
    }

    /**
     * The unique indexes decide, so that two people saving at the same moment cannot both succeed.
     *
     * @param  array<string, mixed>  $input
     * @param  Closure(): Order  $save
     */
    private function refusingUsed(array $input, ?string $orderId, Closure $save): Order
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException $e) {
            $other = $this->orders->findByReference($input['rxweb_order_ref'], $orderId);

            if ($other !== null) {
                throw new RxwebReferenceUsed($other);
            }

            if (isset($input['gp_request_id']) && $this->orders->existsForGpRequest($input['gp_request_id'], $orderId)) {
                throw ValidationException::withMessages(['gp_request_id' => 'There is already an order for this GP request.']);
            }

            throw $e;
        }
    }
}
