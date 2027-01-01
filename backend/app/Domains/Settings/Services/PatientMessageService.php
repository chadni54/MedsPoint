<?php

namespace App\Domains\Settings\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\Settings\Enums\PatientMessage;
use App\Domains\Settings\Models\PatientMessageSetting;
use App\Domains\Settings\Repositories\PatientMessageRepository;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;

/** SET-16 to SET-22. Which messages may go to patients. It can stop a message, never force one. */
class PatientMessageService
{
    public function __construct(
        private readonly PatientMessageRepository $settings,
        private readonly ActivityRecorder $activity,
    ) {}

    public function get(PatientMessage $message): PatientMessageSetting
    {
        return $this->settings->get($message);
    }

    /** Ask this when the message is sent, not when it is planned. */
    public function isSentByEmail(PatientMessage $message): bool
    {
        return $this->settings->get($message)->by_email;
    }

    /** @param bool $isConfirmed The person knows that patients get nothing. */
    public function save(PatientMessage $message, int $version, bool $byEmail, bool $isConfirmed, User $user): PatientMessageSetting
    {
        return DB::transaction(function () use ($message, $version, $byEmail, $isConfirmed, $user): PatientMessageSetting {
            $setting = $this->settings->get($message, lock: true);

            if ($setting->version !== $version) {
                throw new ApiException(
                    'These settings were changed by someone else. Reload the page to see the latest details.',
                    409,
                    errorCode: 'VERSION_CONFLICT',
                );
            }

            if ($setting->by_email === $byEmail) {
                return $setting;
            }

            if (! $byEmail && ! $isConfirmed) {
                throw new ApiException(
                    "Patients will not get this message any more: {$message->label()}. Confirm that you want this.",
                    409,
                    errorCode: 'CONFIRM_NOTHING_SENT',
                );
            }

            $this->settings->save($setting, ['by_email' => $byEmail, 'updated_by' => $user->id, 'version' => $version + 1]);
            $this->activity->record(
                ActivityAction::SettingsMessagesChanged,
                $user,
                changes: ["{$message->value}.by_email" => ['old' => ! $byEmail, 'new' => $byEmail]],
            );

            return $setting;
        });
    }
}
