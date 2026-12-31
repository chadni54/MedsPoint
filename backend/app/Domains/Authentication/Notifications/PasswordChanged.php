<?php

namespace App\Domains\Authentication\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly CarbonInterface $changedAt) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $time = $this->changedAt->setTimezone('Europe/London')->format('j F Y \a\t H:i');

        return (new MailMessage)
            ->subject('Your password was changed')
            ->line("Your password was changed on {$time} (UK time).")
            ->line('If this was not you, contact your '.config('app.name').' administrator straight away.');
    }
}
