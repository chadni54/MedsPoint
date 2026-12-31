<?php

namespace App\Domains\Authentication\Jobs;

use App\Domains\Authentication\Services\PasswordResetService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendPasswordResetLink implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        private readonly string $email,
        private readonly string $ip,
    ) {}

    public function handle(PasswordResetService $service): void
    {
        $service->sendLink($this->email, $this->ip);
    }
}
