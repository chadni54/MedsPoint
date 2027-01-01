<?php

namespace App\Domains\ActivityLogs\Support;

/** What an entry is about. */
final readonly class ActivityRecord
{
    /**
     * @param  string  $label  A code such as PT-1001, or the name of a user, medicine or surgery. Never the name of a patient.
     * @param  ?string  $type  For the link on the page. Null without one.
     */
    public function __construct(
        public string $label,
        public ?string $type = null,
        public ?string $id = null,
    ) {}
}
