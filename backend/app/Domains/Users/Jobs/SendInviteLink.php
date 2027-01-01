<?php

namespace App\Domains\Users\Jobs;

use App\Domains\Users\Services\InviteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Holds only the user ID: the token is made when the email goes out. */
class SendInviteLink implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        private readonly string $userId,
        private readonly ?string $doneBy,
    ) {}

    public function handle(InviteService $invites): void
    {
        $invites->send($this->userId, $this->doneBy);
    }

    public function failed(): void
    {
        app(InviteService::class)->notSent($this->userId);
    }
}
