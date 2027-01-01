<?php

namespace App\Domains\Reminders\Support;

use App\Domains\Reminders\Models\ReminderSettings;

/** The general settings, as new reminders use them. */
final readonly class GeneralSettings
{
    /** @var array<string, mixed> Read at once, because the row changes when it is saved. */
    private array $values;

    /** @param list<array{days_before: int, send_time: ?string}> $times The first message first. */
    public function __construct(
        public ReminderSettings $row,
        public array $times,
    ) {
        $this->values = [
            'count_from' => $row->count_from->value,
            'times' => $times,
            'staff_call_days' => $row->staff_call_days,
            'show_website' => $row->show_website,
            'show_bewell' => $row->show_bewell,
            'show_gp' => $row->show_gp,
            'show_staff' => $row->show_staff,
        ];
    }

    /** REM-49: without the times and the staff call days, no reminder is created. */
    public function isComplete(): bool
    {
        return $this->row->staff_call_days !== null
            && $this->times !== []
            && ! in_array(null, array_column($this->times, 'send_time'), true);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->values;
    }
}
