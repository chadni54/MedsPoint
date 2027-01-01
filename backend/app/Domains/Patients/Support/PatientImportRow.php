<?php

namespace App\Domains\Patients\Support;

use App\Domains\Patients\Enums\ImportRowStatus;

/** One row of an uploaded file, and what import does with it. */
class PatientImportRow
{
    /**
     * @param  int  $number  The row number as Excel shows it.
     * @param  array<string, mixed>  $input  As for adding one patient.
     * @param  list<string>  $messages  What is wrong, or what to check.
     */
    public function __construct(
        public readonly int $number,
        #[\SensitiveParameter] public readonly array $input,
        public ImportRowStatus $status = ImportRowStatus::Ready,
        public array $messages = [],
    ) {}

    public function is(ImportRowStatus $status): bool
    {
        return $this->status === $status;
    }

    public function mark(ImportRowStatus $status, string ...$messages): void
    {
        $this->status = $status;
        $this->messages = array_values($messages);
    }
}
