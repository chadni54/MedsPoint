<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\GpRequests\Enums\ItemDecision;
use App\Domains\GpRequests\Enums\RequestEventType;
use App\Domains\GpRequests\Enums\RequestStatus;
use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestItem;
use App\Domains\GpRequests\Repositories\GpRequestEventRepository;
use App\Domains\GpRequests\Repositories\GpRequestRepository;
use App\Domains\Orders\Services\OrderLookup;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\UkDate;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GpDecisionService
{
    public function __construct(
        private readonly GpRequestRepository $requests,
        private readonly GpRequestEventRepository $events,
        private readonly GpRequestAccess $access,
        private readonly OrderLookup $orders,
    ) {}

    /**
     * GP-35 to GP-40, and GP-45 for a correction. Once an order was entered, its medicines are the
     * approved ones, so the decision stays.
     *
     * @param  array{
     *     reply_date: string,
     *     reply_channel: string,
     *     note?: ?string,
     *     items: list<array{id: string, decision: string, reason?: ?string}>,
     * }  $input
     */
    public function save(string $id, int $version, array $input, User $user): GpRequest
    {
        return DB::transaction(function () use ($id, $version, $input, $user): GpRequest {
            $request = $this->access->lockForChange($id, $version);

            if ($request->status->canBeSent()) {
                throw $this->access->wrongStatus($request);
            }

            if ($this->orders->existsForGpRequest($request->id)) {
                throw new ApiException(
                    'An order was entered for this request, so the decision cannot be changed.',
                    409,
                    errorCode: 'ORDER_ENTERED',
                );
            }

            $this->checkReplyDate($request, $input['reply_date']);
            $decisions = $this->decisionsByItem($request, $input['items']);

            $isCorrection = $request->status->isDecided();
            $before = $this->snapshot($request);
            $rejectedBefore = $this->rejectedIds($request);

            foreach ($request->items as $item) {
                $this->requests->updateItem($item, $decisions[$item->id]);
            }

            $request->forceFill([
                'status' => RequestStatus::fromDecisions(array_column($decisions, 'decision')),
                'reply_date' => $input['reply_date'],
                'reply_channel' => $input['reply_channel'],
                'decision_note' => $input['note'] ?? null,
                'decided_by' => $user->id,
            ]);

            // The patient was told about other medicines, so staff must tell them again.
            if ($rejectedBefore !== $this->rejectedIds($request)) {
                $request->forceFill(['patient_told_at' => null, 'patient_told_by' => null]);
            }

            $this->access->save($request);
            $this->events->record(
                $request,
                $isCorrection ? RequestEventType::DecisionCorrected : RequestEventType::DecisionSaved,
                $user,
                [...$isCorrection ? ['old' => $before] : [], 'new' => $this->snapshot($request)],
            );

            return $request;
        });
    }

    private function checkReplyDate(GpRequest $request, string $date): void
    {
        if ($date > UkDate::today() || $date < $request->sent_on) {
            throw ValidationException::withMessages([
                'reply_date' => 'The date cannot be in the future or before the date sent.',
            ]);
        }
    }

    /**
     * Every medicine of this request, once, and no other.
     *
     * @param  list<array{id: string, decision: string, reason?: ?string}>  $items
     * @return array<string, array{decision: ItemDecision, rejection_reason: ?string}>
     */
    private function decisionsByItem(GpRequest $request, array $items): array
    {
        $given = array_column($items, 'id');
        $expected = $request->items->modelKeys();
        sort($given);
        sort($expected);

        if ($given !== $expected) {
            throw ValidationException::withMessages(['items' => 'Choose Approved or Rejected for each medicine.']);
        }

        return Arr::mapWithKeys($items, function (array $item): array {
            $decision = ItemDecision::from($item['decision']);

            return [$item['id'] => [
                'decision' => $decision,
                'rejection_reason' => $decision === ItemDecision::Rejected ? $item['reason'] : null,
            ]];
        });
    }

    /** @return list<string> */
    private function rejectedIds(GpRequest $request): array
    {
        return $request->items
            ->filter(fn (GpRequestItem $item) => $item->decision === ItemDecision::Rejected)
            ->modelKeys();
    }

    /** @return array<string, mixed> */
    private function snapshot(GpRequest $request): array
    {
        return [
            'status' => $request->status->value,
            'reply_date' => $request->reply_date,
            'reply_channel' => $request->reply_channel?->value,
            'note' => $request->decision_note,
            'decided_by' => $request->decided_by,
            'patient_told_at' => $request->patient_told_at?->toIso8601String(),
            'items' => $request->items->map(fn (GpRequestItem $item) => [
                'medicine' => $item->label(),
                'decision' => $item->decision->value,
                'reason' => $item->rejection_reason,
            ])->all(),
        ];
    }
}
