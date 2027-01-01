<?php

namespace App\Domains\Users\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Goes to the old and the new address. It names neither, because one of them may be wrong. */
class EmailAddressChanged extends Notification implements ShouldQueue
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
        $app = config('app.name');

        return (new MailMessage)
            ->subject('The email address of your account was changed')
            ->line("An Administrator changed the email address of a {$app} account on {$time} (UK time).")
            ->line('The account now uses the new address to log in. The password is the same.')
            ->line("If you did not expect this, contact your {$app} administrator straight away.");
    }
}
