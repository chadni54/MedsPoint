<?php

namespace App\Domains\Reminders\Services;

use App\Domains\Reminders\Mail\ReminderEmail;
use App\Domains\Reminders\Models\ReminderMessage;
use Illuminate\Support\Facades\Mail;

/** The only way that a reminder leaves Medspoint. */
class ReminderMailer
{
    /**
     * The email shows that a person takes medicine, so the connection must be encrypted. The
     * "array" mailer throws emails away, so it is accepted only while developing. The "log"
     * mailer never is: it would write the address and the text to the log.
     */
    public function isSetUp(): bool
    {
        $mailer = config('mail.mailers.'.config('reminders.email.mailer'));

        return match ($mailer['transport'] ?? null) {
            'smtp' => filled($mailer['host'] ?? null)
                && ($mailer['require_tls'] ?? false) === true
                && filter_var(config('reminders.email.from_address'), FILTER_VALIDATE_EMAIL) !== false,
            'array' => app()->environment('local', 'testing'),
            default => false,
        };
    }

    public function send(ReminderMessage $message): void
    {
        Mail::mailer(config('reminders.email.mailer'))->to($message->sent_to)->send(new ReminderEmail($message->message_text));
    }
}
