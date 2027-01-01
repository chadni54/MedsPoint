<?php

namespace App\Domains\Authentication\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Enums\ActivityModule;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Models\AuthEvent;
use App\Domains\Authentication\Models\UserType;
use App\Models\User;

class AuthEventRepository
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    /**
     * Call inside a transaction: the entry of the activity log is saved with it.
     *
     * Never pass a password, PIN, token or an unknown typed email in the details.
     *
     * @param  ?User  $user  The account, or null when the typed email is unknown.
     * @param  ?User  $doneBy  The signed-in person who did it, if any.
     * @param  array<string, mixed>  $details
     */
    public function record(
        AuthEventType $event,
        ?User $user,
        ?User $doneBy = null,
        array $details = [],
        ?string $ip = null,
    ): void {
        (new AuthEvent)->forceFill([
            'event' => $event,
            'user_id' => $user?->id,
            'done_by' => $doneBy?->id,
            'details' => $details ?: null,
            'ip_address' => $ip,
        ])->save();

        $this->recordActivity($event, $user, $doneBy, $details);
    }

    /** @param array<string, mixed> $details */
    private function recordActivity(AuthEventType $event, ?User $user, ?User $doneBy, array $details): void
    {
        $action = $this->action($event, $user, $doneBy);

        if ($action === null) {
            return;
        }

        if ($action->module() === ActivityModule::Account) {
            $user === null
                ? $this->activity->recordUnknownUser($action)
                : $this->activity->record($action, $user, changes: $event === AuthEventType::UserUpdated ? $details : []);

            return;
        }

        $changes = match ($event) {
            AuthEventType::UserCreated => ['user_type' => [null, $user->user_type]],
            AuthEventType::UserActivated => ['status' => ['inactive', $user->status]],
            AuthEventType::UserDeactivated => ['status' => $details['status'] ?? ['active', $user->status]],
            default => $details,
        };
        $record = $user->riderProfile === null
            ? new ActivityRecord($user->full_name, 'user', $user->id)
            : new ActivityRecord($user->riderProfile->rider_code, 'rider', $user->id);

        $this->activity->record($action, $doneBy, $record, $changes);
    }

    private function action(AuthEventType $event, ?User $user, ?User $doneBy): ?ActivityAction
    {
        $isRider = $user?->user_type === UserType::DELIVERY_RIDER;
        $isOwn = $user !== null && $user->id === $doneBy?->id;

        return match ($event) {
            AuthEventType::LoginOk => ActivityAction::AccountLoggedIn,
            AuthEventType::LoginFailed => ActivityAction::AccountLoginFailed,
            AuthEventType::LoginBlocked => ActivityAction::AccountLoginBlocked,
            AuthEventType::Logout => ActivityAction::AccountLoggedOut,
            AuthEventType::PasswordResetRequested => ActivityAction::AccountResetLinkAsked,
            AuthEventType::PasswordReset => ActivityAction::AccountPasswordReset,
            AuthEventType::PasswordChanged => ActivityAction::AccountPasswordChanged,
            AuthEventType::UserCreated => $isRider ? ActivityAction::RidersAdded : ActivityAction::UsersAdded,
            AuthEventType::UserUpdated => match (true) {
                $isRider => ActivityAction::RidersChanged,
                $isOwn => ActivityAction::AccountProfileChanged,
                default => ActivityAction::UsersChanged,
            },
            AuthEventType::UserActivated => match (true) {
                $isRider => ActivityAction::RidersMadeActive,
                // With the link of the invite.
                $isOwn => ActivityAction::AccountFirstPasswordChosen,
                default => ActivityAction::UsersMadeActive,
            },
            AuthEventType::UserDeactivated => $isRider ? ActivityAction::RidersMadeInactive : ActivityAction::UsersMadeInactive,
            AuthEventType::UserTypeChanged => ActivityAction::UsersRoleChanged,
            AuthEventType::LoginUnblocked => ActivityAction::UsersLoginUnblocked,
            AuthEventType::PinReset => ActivityAction::RidersPinReset,
            // Part of adding a user or making one active. StaffService records the link that somebody sends again.
            AuthEventType::UserInvited => null,
            // RoleService records it, with the names of the permissions.
            AuthEventType::PermissionsChanged => null,
        };
    }
}
