<?php

namespace App\Domains\Users\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Not queueable on purpose: see InviteService::send(). */
class InviteLink extends Notification
{
    public function __construct(
        #[\SensitiveParameter] public readonly string $token,
        private readonly int $expiresInHours,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Browsers do not send the part after "#" to servers, so the token stays out of their logs.
        $url = config('authentication.website_url').'/auth/invite#token='.$this->token;

        return (new MailMessage)
            ->subject('Choose your '.config('app.name').' password')
            ->line('An account is ready for you. Choose a password, then log in with this email address.')
            ->action('Choose password', $url)
            ->line("This link works once and expires in {$this->expiresInHours} hours. After that, ask an Administrator for a new one.")
            ->line('If you did not expect this, ignore this email.');
    }
}
