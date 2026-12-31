<?php

namespace App\Domains\GpRequests\Repositories;

use App\Domains\GpRequests\Enums\FailureReason;
use App\Domains\GpRequests\Enums\SendResult;
use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestSend;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** There is no delete method on purpose: every send is kept. */
class GpRequestSendRepository
{
    /** @param array<string, mixed> $attributes */
    public function create(GpRequest $request, #[\SensitiveParameter] array $attributes): GpRequestSend
    {
        $send = (new GpRequestSend)->forceFill([...$attributes, 'gp_request_id' => $request->id]);
        $send->save();

        return $send;
    }

    public function find(int $id): ?GpRequestSend
    {
        return GpRequestSend::query()->find($id);
    }

    /** @return Collection<int, GpRequestSend> Newest first. */
    public function of(GpRequest $request): Collection
    {
        return $request->sends()->with('sentBy')->get();
    }

    public function isQueued(GpRequest $request): bool
    {
        return $this->queued()->where('gp_request_id', $request->id)->exists();
    }

    /** True for one worker only, and only while the email still waits. */
    public function startAttempt(int $id): bool
    {
        return $this->queued()
            ->whereKey($id)
            ->whereNull('attempt_started_at')
            ->update(['attempt_started_at' => now()]) === 1;
    }

    /** Lets the next try start. */
    public function endAttempt(int $id): void
    {
        $this->queued()->whereKey($id)->update(['attempt_started_at' => null]);
    }

    /** False when it already has a result. */
    public function finish(int $id, SendResult $result, ?FailureReason $reason = null): bool
    {
        return $this->queued()->whereKey($id)->update([
            'result' => $result,
            'failure_reason' => $reason,
            'finished_at' => now(),
            'attempt_started_at' => null,
        ]) === 1;
    }

    /** Gives up the email of this request if it is older than $createdBefore and not being sent now. */
    public function giveUpOld(GpRequest $request, CarbonInterface $createdBefore, CarbonInterface $attemptBefore): void
    {
        $this->queued()
            ->where('gp_request_id', $request->id)
            ->where('created_at', '<=', $createdBefore)
            ->where(fn (Builder $query) => $query
                ->whereNull('attempt_started_at')
                ->orWhere('attempt_started_at', '<', $attemptBefore))
            ->update([
                'result' => SendResult::Failed,
                'failure_reason' => FailureReason::TimedOut,
                'finished_at' => now(),
                'attempt_started_at' => null,
            ]);
    }

    /** @return Builder<GpRequestSend> */
    private function queued(): Builder
    {
        return GpRequestSend::query()->where('result', SendResult::Queued);
    }
}
