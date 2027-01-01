<?php

namespace App\Domains\Reminders\Services;

use App\Domains\Reminders\Enums\CloseReason;
use App\Domains\Reminders\Enums\FailureReason;
use App\Domains\Reminders\Enums\ReminderEventType;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderMedicine;
use App\Domains\Reminders\Repositories\ReminderEventRepository;
use App\Domains\Reminders\Repositories\ReminderRepository;
use App\Models\User;

/**
 * How a reminder ends. Every method works inside the transaction of the caller, on a locked
 * reminder. It does not use the Patients service, because that one uses this class.
 */
class ReminderStops
{
    public function __construct(
        private readonly ReminderRepository $reminders,
        private readonly ReminderEventRepository $events,
        private readonly ReminderAccess $access,
        private readonly OrderedMedicines $ordered,
    ) {}

    /** @param array<string, mixed> $attributes */
    public function confirm(Reminder $reminder, ?User $user, ReminderEventType $event, array $attributes = []): void
    {
        $this->end($reminder, [
            ...$attributes,
            'status' => ReminderStatus::Confirmed,
            'confirmed_at' => now(),
        ], $event, $user, array_filter([
            'order_id' => $attributes['ordered_order_id'] ?? null,
            'gp_request_id' => $attributes['ordered_gp_request_id'] ?? null,
        ]));
    }

    /** @param array<string, mixed> $attributes */
    public function close(Reminder $reminder, CloseReason $reason, ?User $user, array $attributes = []): void
    {
        $this->end($reminder, [
            ...$attributes,
            'status' => ReminderStatus::Closed,
            'close_reason' => $reason,
        ], ReminderEventType::Closed, $user, ['reason' => $reason->value]);
    }

    /**
     * REM-25: call it in the transaction that makes the patient inactive.
     *
     * @param  list<string>  $patientIds
     */
    public function closeForInactive(array $patientIds, ?User $user): void
    {
        foreach ($this->reminders->lockOpen($patientIds) as $reminder) {
            $this->close($reminder, CloseReason::PatientInactive, $user);
        }
    }

    /**
     * REM-45, REM-50: call it after an order or a GP request with these medicines was saved.
     *
     * @param  list<string>  $patientIds
     * @param  list<string>  $medicineKeys
     */
    public function endOrdered(array $patientIds, array $medicineKeys, ?User $user): void
    {
        foreach ($this->reminders->lockOpen($patientIds, $medicineKeys) as $reminder) {
            $this->endIfOrdered($reminder, $user);
        }
    }

    /** True when every medicine is ordered already, so nothing more goes to the patient. */
    public function endIfOrdered(Reminder $reminder, ?User $user): bool
    {
        $found = $this->ordered->of($reminder);

        if ($reminder->medicines->contains(fn (ReminderMedicine $medicine) => ! in_array($medicine->medicine_key, $found['keys'], true))) {
            return false;
        }

        $link = ['ordered_order_id' => $found['order_id'], 'ordered_gp_request_id' => $found['gp_request_id']];

        $wasSent = $reminder->lastAccepted() !== null || in_array($reminder->status, [ReminderStatus::Sent, ReminderStatus::NoReply], true);

        ! $wasSent
            ? $this->close($reminder, CloseReason::AlreadyOrdered, $user, $link)
            : $this->confirm($reminder, $user, ReminderEventType::Confirmed, $link);

        return true;
    }

    /** Nothing was sent, and staff call instead (the No reply tab). */
    public function handToStaff(Reminder $reminder, FailureReason $reason, ?User $user): void
    {
        $reminder->forceFill(['status' => ReminderStatus::Failed, 'failure_reason' => $reason]);
        $this->access->save($reminder);
        $this->events->record($reminder, ReminderEventType::Failed, $user, ['reason' => $reason->value]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $details
     */
    private function end(Reminder $reminder, array $attributes, ReminderEventType $event, ?User $user, array $details): void
    {
        $stopped = $this->reminders->stopPlanned($reminder);
        $reminder->forceFill($attributes);
        $this->access->save($reminder);
        $this->events->record($reminder, $event, $user, $details);

        if ($stopped > 0) {
            $this->events->record($reminder, ReminderEventType::Stopped, $user, ['messages' => $stopped]);
        }
    }
}
