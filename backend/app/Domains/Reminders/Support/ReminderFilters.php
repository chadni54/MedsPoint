<?php

namespace App\Domains\Reminders\Support;

use App\Domains\Reminders\Enums\ReminderTab;

final readonly class ReminderFilters
{
    public function __construct(
        /** Null shows every reminder, also closed ones. The patient record uses that. */
        public ?ReminderTab $tab = null,
        public ?string $search = null,
        public ?string $gpSurgeryId = null,
        public ?string $gpId = null,
        public ?string $patientId = null,
        /** Only for people who may see the full number. Otherwise a search would reveal it. */
        public bool $searchesNhsNumber = false,
    ) {}
}
