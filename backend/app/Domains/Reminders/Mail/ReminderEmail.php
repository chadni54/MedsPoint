<?php

namespace App\Domains\Reminders\Mail;

use App\Domains\Reminders\Support\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Not queueable on purpose: its text would be kept in the jobs table. See SendReminderEmail. */
class ReminderEmail extends Mailable
{
    public function __construct(#[\SensitiveParameter] public readonly string $text) {}

    public function envelope(): Envelope
    {
        $from = config('reminders.email.from_address');

        return new Envelope(
            from: $from ? new Address($from, config('pharmacy.name')) : null,
            subject: self::subjectText(),
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.reminder', with: ['text' => $this->text]);
    }

    public static function subjectText(): string
    {
        return str_replace(':pharmacy', config('pharmacy.name'), config('reminders.email.subject'));
    }

    /**
     * The exact text of the email. It never names a medicine, a condition or the NHS number.
     *
     * @param  string  $endDate  "YYYY-MM-DD"
     * @param  ?string  $previousDate  The day of an earlier email that really went.
     */
    public static function textFor(GeneralSettings $settings, #[\SensitiveParameter] string $fullName, string $endDate, ?string $previousDate): string
    {
        $pharmacy = config('pharmacy.name');
        $date = fn (string $value) => CarbonImmutable::parse($value)->format('d/m/Y');
        $runsOut = "Your medicine from {$pharmacy} is due to run out on {$date($endDate)}.";

        return implode("\n\n", [
            'Hello '.self::firstName($fullName).',',
            $previousDate === null
                ? "{$runsOut} You can order your next prescription now:"
                : "We wrote to you on {$date($previousDate)}. {$runsOut} If you still need it, please order now. If you have already ordered, you do not need to do anything.",
            self::waysToOrder($settings),
            $pharmacy,
        ]);
    }

    private static function waysToOrder(GeneralSettings $settings): string
    {
        $shown = $settings->toArray();
        $ways = array_values(array_filter([
            $shown['show_website'] ? 'On our website, '.config('pharmacy.website') : null,
            $shown['show_bewell'] ? 'In the BeWell app' : null,
            $shown['show_gp'] ? 'At your GP surgery or clinic' : null,
            $shown['show_staff'] ? 'By calling or visiting the pharmacy team' : null,
        ]));

        return implode("\n", array_map(fn (string $way, int $index) => ($index + 1).". {$way}", $ways, array_keys($ways)));
    }

    /** "Mrs Ann Example" is written to as "Ann". */
    private static function firstName(#[\SensitiveParameter] string $fullName): string
    {
        $withoutTitle = preg_replace('/\A(mr|mrs|ms|miss|mx|dr|prof)\.?\s+/i', '', $fullName);

        return explode(' ', $withoutTitle)[0];
    }
}
