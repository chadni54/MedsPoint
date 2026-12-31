<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\GpRequests\Mail\GpRequestEmail;
use App\Domains\GpRequests\Models\GpRequestSend;
use App\Domains\GpRequests\Support\NhsMailAddress;
use Illuminate\Support\Facades\Mail;

/** The only way that patient details leave Medspoint by email. */
class GpMailer
{
    /**
     * A live system needs the pharmacy's nhs.net account. The "array" mailer throws emails
     * away, so it is accepted only while developing. The "log" mailer never is: it would write
     * the NHS number to the log.
     */
    public function isSetUp(): bool
    {
        $mailer = config('mail.mailers.'.config('gp_requests.email.mailer'));

        return match ($mailer['transport'] ?? null) {
            'smtp' => filled($mailer['host'] ?? null)
                && ($mailer['require_tls'] ?? false) === true
                && NhsMailAddress::isValid(config('gp_requests.email.from_address')),
            'array' => app()->environment('local', 'testing'),
            default => false,
        };
    }

    public function send(GpRequestSend $send, string $requestCode): void
    {
        Mail::mailer(config('gp_requests.email.mailer'))
            ->to($send->to_email)
            ->send(new GpRequestEmail($requestCode, $send->message_text));
    }
}
