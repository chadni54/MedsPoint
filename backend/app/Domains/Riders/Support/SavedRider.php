<?php

namespace App\Domains\Riders\Support;

use App\Models\User;

/** A rider after a change, with the temporary PIN if the change made one. It is shown only once. */
final readonly class SavedRider
{
    public function __construct(
        public User $rider,
        #[\SensitiveParameter]
        public ?string $temporaryPin = null,
    ) {}
}
