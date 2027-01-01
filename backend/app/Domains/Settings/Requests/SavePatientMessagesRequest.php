<?php

namespace App\Domains\Settings\Requests;

use App\Domains\Settings\Enums\PatientMessage;
use Illuminate\Foundation\Http\FormRequest;

class SavePatientMessagesRequest extends FormRequest
{
    private const EMAIL = 'messages.'.PatientMessage::ReminderToOrder->value.'.email';

    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Another message or channel is refused, so that nobody believes that it was saved.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $message = PatientMessage::ReminderToOrder->value;

        return [
            'version' => ['bail', 'required', 'integer', 'min:1'],
            'messages' => ['bail', 'required', "array:{$message}"],
            "messages.{$message}" => ['bail', 'required', 'array:email'],
            self::EMAIL => ['bail', 'required', 'boolean'],
            'confirm_nothing_sent' => ['boolean'],
        ];
    }

    public function byEmail(): bool
    {
        return $this->boolean(self::EMAIL);
    }
}
