<?php

namespace App\Domains\GpRequests\Mail;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestItem;
use App\Domains\Patients\Models\Patient;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Not queueable on purpose: its text would be kept in the jobs table. See SendGpRequestEmail. */
class GpRequestEmail extends Mailable
{
    public function __construct(
        public readonly string $requestCode,
        #[\SensitiveParameter] public readonly string $text,
    ) {}

    public function envelope(): Envelope
    {
        $from = config('gp_requests.email.from_address');

        return new Envelope(
            from: $from ? new Address($from, config('gp_requests.pharmacy.name')) : null,
            // No patient details: a subject is shown in many places.
            subject: "Repeat prescription request {$this->requestCode}",
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.gp-request', with: ['text' => $this->text]);
    }

    /** The exact text of the email. It is saved with the send and never built again. */
    public static function textFor(GpRequest $request, #[\SensitiveParameter] Patient $patient): string
    {
        $pharmacy = config('gp_requests.pharmacy');
        $medicines = $request->items
            ->map(fn (GpRequestItem $item) => "{$item->label()}, {$item->quantityLabel()}")
            ->join('. ');

        $details = array_filter([
            "Patient: {$patient->full_name}",
            'NHS number: '.implode(' ', sscanf($patient->nhs_number, '%3s%3s%4s')),
            "Medicines: {$medicines}",
            $request->message_to_gp === null ? null : "Message: {$request->message_to_gp}",
        ]);
        $signature = array_filter([$pharmacy['name'], $pharmacy['phone'], config('gp_requests.email.from_address')]);

        return implode("\n\n", [
            "Dear {$request->gpOrSurgeryName()},",
            'Please review this repeat prescription request.',
            implode("\n", $details),
            "If you approve, please send the prescription to {$pharmacy['name']} through EPS. If you reject a medicine, please reply with the reason.",
            implode("\n", $signature),
        ]);
    }
}
