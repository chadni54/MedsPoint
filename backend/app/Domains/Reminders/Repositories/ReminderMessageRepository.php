<?php

namespace App\Domains\Reminders\Repositories;

use App\Domains\Reminders\Enums\FailureReason;
use App\Domains\Reminders\Enums\MessageResult;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderMessage;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/** There is no delete method on purpose: every message is kept (REM-19). */
class ReminderMessageRepository
{
    /** @param array<string, mixed> $attributes */
    public function create(Reminder $reminder, #[\SensitiveParameter] array $attributes): ReminderMessage
    {
        $message = (new ReminderMessage)->forceFill([
            ...$attributes,
            'reminder_id' => $reminder->id,
            'result' => MessageResult::Queued,
        ]);
        $message->save();
        $reminder->unsetRelation('messages');

        return $message;
    }

    public function find(int $id): ?ReminderMessage
    {
        return ReminderMessage::query()->find($id);
    }

    public function isQueued(Reminder $reminder): bool
    {
        return $this->queued()->where('reminder_id', $reminder->id)->exists();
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

    /** What really goes: the address and the medicines can change while the email waits. */
    public function saveContent(ReminderMessage $message, #[\SensitiveParameter] string $address, #[\SensitiveParameter] string $text): void
    {
        $message->forceFill(['sent_to' => $address, 'message_text' => $text])->save();
    }

    /** False when it already has a result. */
    public function finish(int $id, MessageResult $result, ?FailureReason $reason = null): bool
    {
        return $this->queued()->whereKey($id)->update([
            'result' => $result,
            'failure_reason' => $reason,
            'finished_at' => now(),
            'attempt_started_at' => null,
        ]) === 1;
    }

    /** @return list<int> Emails that wait since before $createdBefore and are not being sent now. */
    public function abandonedIds(CarbonInterface $createdBefore, CarbonInterface $attemptBefore): array
    {
        return $this->queued()
            ->where('created_at', '<=', $createdBefore)
            ->where(fn (Builder $query) => $query
                ->whereNull('attempt_started_at')
                ->orWhere('attempt_started_at', '<', $attemptBefore))
            ->pluck('id')
            ->all();
    }

    /** @return Builder<ReminderMessage> */
    private function queued(): Builder
    {
        return ReminderMessage::query()->where('result', MessageResult::Queued);
    }
}
