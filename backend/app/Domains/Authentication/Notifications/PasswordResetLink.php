<?php

namespace App\Domains\Authentication\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Not queueable on purpose: see PasswordResetService::sendLink(). */
class PasswordResetLink extends Notification
{
    public function __construct(
        #[\SensitiveParameter] public readonly string $token,
        private readonly int $expiresInMinutes,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Browsers do not send the part after "#" to servers, so the token stays out of their logs.
        $url = config('authentication.website_url').'/auth/reset-password#token='.$this->token;

        return (new MailMessage)
            ->subject('Reset your password')
            ->line('We received a request to reset the password for your account.')
            ->action('Create new password', $url)
            ->line("This link works once and expires in {$this->expiresInMinutes} minutes.")
            ->line('If you did not ask for this, ignore this email. Your password has not changed.');
    }
}
