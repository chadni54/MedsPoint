<?php

namespace App\Domains\Reminders\Services;

use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Repositories\ReminderRepository;
use App\Shared\Exceptions\ApiException;

/** How a change by staff starts, and how every change ends. */
class ReminderAccess
{
    public function __construct(private readonly ReminderRepository $reminders) {}

    /**
     * Call inside a transaction. Refuses when the person saw an older version (REM-46).
     *
     * @param  list<ReminderStatus>  $allowed
     */
    public function lockForChange(string $id, int $version, array $allowed): Reminder
    {
        $reminder = $this->reminders->lockOrFail($id);

        if ($reminder->version !== $version) {
            throw $this->versionConflict();
        }

        if (! in_array($reminder->status, $allowed, true)) {
            throw $this->wrongStatus($reminder);
        }

        return $reminder;
    }

    public function save(Reminder $reminder): void
    {
        if (! $this->reminders->saveNextVersion($reminder)) {
            throw $this->versionConflict();
        }
    }

    public function wrongStatus(Reminder $reminder): ApiException
    {
        return new ApiException(
            "This is not possible while the reminder is: {$reminder->status->label()}.",
            409,
            errorCode: 'WRONG_STATUS',
        );
    }

    private function versionConflict(): ApiException
    {
        return new ApiException(
            'This reminder was changed by someone else. Reload the page to see the latest details.',
            409,
            errorCode: 'VERSION_CONFLICT',
        );
    }
}
