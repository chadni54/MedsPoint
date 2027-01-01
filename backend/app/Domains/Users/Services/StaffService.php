<?php

namespace App\Domains\Users\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Enums\TokenPurpose;
use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Authentication\Repositories\AuthEventRepository;
use App\Domains\Authentication\Repositories\SessionRepository;
use App\Domains\Authentication\Repositories\UserRepository;
use App\Domains\Authentication\Repositories\UserTokenRepository;
use App\Domains\Users\Jobs\SendInviteLink;
use App\Domains\Users\Notifications\EmailAddressChanged;
use App\Domains\Users\Repositories\RoleRepository;
use App\Domains\Users\Repositories\StaffRepository;
use App\Domains\Users\Support\PermissionGrid;
use App\Domains\Users\Support\StaffFilters;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\FieldChanges;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/** People who log in to the admin panel. Riders have their own module. */
class StaffService
{
    public function __construct(
        private readonly StaffRepository $staff,
        private readonly RoleRepository $roles,
        private readonly UserRepository $users,
        private readonly UserTokenRepository $tokens,
        private readonly SessionRepository $sessions,
        private readonly AuthEventRepository $events,
        private readonly ActivityRecorder $activity,
    ) {}

    /** @return LengthAwarePaginator<int, User> */
    public function search(StaffFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->staff->page($filters, $page, config('users.list.per_page'));
    }

    public function count(): int
    {
        return $this->staff->count();
    }

    /** @return array{user: User, can_use: list<string>, invite_works_until: ?CarbonInterface} */
    public function details(string $id): array
    {
        $user = $this->staff->findOrFail($id);

        return [
            'user' => $user,
            'can_use' => PermissionGrid::namesOfOpen($this->roles->codesOf($user->user_type)),
            'invite_works_until' => $user->status === UserStatus::Invited ? $this->staff->inviteWorksUntil($user) : null,
        ];
    }

    /** @param array{full_name: string, email: string, role: string} $input */
    public function add(array $input, User $administrator, string $ip): User
    {
        return $this->saveEmail(function () use ($input, $administrator, $ip): User {
            $this->refuseUsedEmail($input['email']);

            $user = $this->users->save(new User, [
                'full_name' => $input['full_name'],
                'email' => $input['email'],
                'user_type' => $input['role'],
                'status' => UserStatus::Invited,
                'created_by' => $administrator->id,
            ]);
            $this->events->record(AuthEventType::UserCreated, $user, $administrator, ['user_type' => $input['role']], $ip);
            $this->invite($user, $administrator);

            return $user;
        });
    }

    /** @param array{full_name: string, email: string, role: string, status?: ?string} $input */
    public function edit(string $id, int $version, array $input, User $administrator, string $ip): User
    {
        $oldEmail = null;

        $user = $this->saveEmail(function () use ($id, $version, $input, $administrator, $ip, &$oldEmail): User {
            [$user, $administrators] = $this->lock($id, $version);

            if ($user->status === UserStatus::Inactive) {
                throw $this->wrongStatus('This user is inactive. Make the user active first.');
            }

            $status = UserStatus::from($input['status'] ?? $user->status->value);

            if ($status === UserStatus::Active && $user->status === UserStatus::Invited) {
                throw $this->wrongStatus('This user becomes active after choosing a password.');
            }

            $isLeaving = $status === UserStatus::Inactive;
            $previous = ['email' => $user->email, 'role' => $user->user_type, 'status' => $user->status->value];
            $user->forceFill(['full_name' => $input['full_name'], 'email' => $input['email']]);
            $details = FieldChanges::of($user);
            $roleChanges = $previous['role'] !== $input['role'];

            if ($details === [] && ! $roleChanges && ! $isLeaving) {
                return $user;
            }

            if ($isLeaving || $roleChanges) {
                $this->refuseWithoutAdministrator($user, $administrators);
            }

            if ($emailChanges = isset($details['email'])) {
                $this->refuseUsedEmail($input['email'], $user);
            }

            $this->users->save($user, [
                'user_type' => $input['role'],
                'status' => $status,
                'version' => $version + 1,
            ]);

            if ($details !== []) {
                $this->events->record(AuthEventType::UserUpdated, $user, $administrator, $details, $ip);
            }

            if ($roleChanges) {
                $this->events->record(AuthEventType::UserTypeChanged, $user, $administrator, [
                    'user_type' => ['old' => $previous['role'], 'new' => $input['role']],
                ], $ip);
            }

            // A new address is a new way in, so nothing that went to the old one may work.
            if ($emailChanges || $isLeaving) {
                $this->closeWaysIn($user);
            }

            if ($isLeaving) {
                $this->events->record(AuthEventType::UserDeactivated, $user, $administrator, ['status' => ['old' => $previous['status'], 'new' => 'inactive']], $ip);
            } elseif ($emailChanges && $user->status === UserStatus::Invited) {
                $this->invite($user, $administrator);
            }

            // An invited user never used the old address, which may belong to a stranger.
            $oldEmail = $emailChanges && $user->status !== UserStatus::Invited ? $previous['email'] : null;

            return $user;
        });

        if ($oldEmail !== null) {
            // The address is already changed: a mail problem is logged, not shown as a failure.
            foreach ([$oldEmail, $user->email] as $address) {
                rescue(fn () => Notification::route('mail', $address)->notify(new EmailAddressChanged(now())));
            }
        }

        return $user;
    }

    public function deactivate(string $id, int $version, User $administrator, string $ip): User
    {
        return DB::transaction(function () use ($id, $version, $administrator, $ip): User {
            [$user, $administrators] = $this->lock($id, $version);

            if ($user->status === UserStatus::Inactive) {
                throw $this->wrongStatus('This user is already inactive.');
            }

            $this->refuseWithoutAdministrator($user, $administrators);
            $status = ['old' => $user->status->value, 'new' => 'inactive'];
            $this->users->save($user, ['status' => UserStatus::Inactive, 'version' => $version + 1]);
            $this->closeWaysIn($user);
            $this->events->record(AuthEventType::UserDeactivated, $user, $administrator, ['status' => $status], $ip);

            return $user;
        }, attempts: 3);
    }

    /** The old password may be known to others by now, so the user gets a link to choose a new one. */
    public function activate(string $id, int $version, User $administrator, string $ip): User
    {
        return DB::transaction(function () use ($id, $version, $administrator, $ip): User {
            [$user] = $this->lock($id, $version);

            if ($user->status !== UserStatus::Inactive) {
                throw $this->wrongStatus('This user is not inactive.');
            }

            $this->users->save($user, ['status' => UserStatus::Invited, 'version' => $version + 1]);
            // The user becomes active after choosing a password.
            $this->events->record(AuthEventType::UserActivated, $user, $administrator, ip: $ip);
            $this->invite($user, $administrator);

            return $user;
        }, attempts: 3);
    }

    public function inviteAgain(string $id, User $administrator): User
    {
        return DB::transaction(function () use ($id, $administrator): User {
            $user = $this->staff->lockOrFail($id);

            if ($user->status !== UserStatus::Invited) {
                throw $this->wrongStatus('Only a user who has not chosen a password yet can get a new link.');
            }

            $this->invite($user, $administrator);
            $this->activity->record(ActivityAction::UsersInvited, $administrator, new ActivityRecord($user->full_name, 'user', $user->id));

            return $user;
        });
    }

    /** Ends the wait after too many wrong passwords. */
    public function unblock(string $id, User $administrator, string $ip): User
    {
        return DB::transaction(function () use ($id, $administrator, $ip): User {
            $user = $this->staff->lockOrFail($id);

            if ($user->isSignInBlocked()) {
                $this->users->save($user, ['failed_login_count' => 0, 'locked_until' => null]);
                $this->events->record(AuthEventType::LoginUnblocked, $user, $administrator, ip: $ip);
            }

            return $user;
        });
    }

    /** @return array{User, list<string>} The user, and the IDs of all active Administrators. */
    private function lock(string $id, int $version): array
    {
        $administrators = $this->staff->lockActiveAdministrators();
        $user = $this->staff->lockOrFail($id);

        if ($user->version !== $version) {
            throw new ApiException(
                'This user was changed by someone else. Reload the page to see the latest details.',
                409,
                errorCode: 'VERSION_CONFLICT',
            );
        }

        return [$user, $administrators];
    }

    /** @param list<string> $administrators */
    private function refuseWithoutAdministrator(User $user, array $administrators): void
    {
        if ($administrators === [$user->id]) {
            throw new ApiException(
                'This is the only active Administrator. Make another user an Administrator first.',
                409,
                errorCode: 'LAST_ADMINISTRATOR',
            );
        }
    }

    private function closeWaysIn(User $user): void
    {
        foreach (TokenPurpose::cases() as $purpose) {
            $this->tokens->cancelOpen($user, $purpose);
        }

        $this->sessions->endAll($user);
    }

    private function invite(User $user, User $administrator): void
    {
        SendInviteLink::dispatch($user->id, $administrator->id)->afterCommit();
    }

    private function refuseUsedEmail(string $email, ?User $except = null): void
    {
        $owner = User::query()->where('email', User::normalizeEmail($email))->whereKeyNot($except?->id ?? '')->exists();

        if ($owner) {
            throw $this->emailUsed();
        }
    }

    /**
     * @param  Closure(): User  $save
     */
    private function saveEmail(Closure $save): User
    {
        try {
            return DB::transaction($save, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            // Somebody else saved the same address at this moment.
            throw $this->emailUsed();
        }
    }

    private function emailUsed(): ValidationException
    {
        return ValidationException::withMessages(['email' => ['A user with this email already exists.']]);
    }

    private function wrongStatus(string $message): ApiException
    {
        return new ApiException($message, 409, errorCode: 'WRONG_STATUS');
    }
}
