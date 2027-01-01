<?php

namespace App\Domains\Authentication\Services;

use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Enums\TokenPurpose;
use App\Domains\Authentication\Notifications\PasswordChanged;
use App\Domains\Authentication\Repositories\AuthEventRepository;
use App\Domains\Authentication\Repositories\SessionRepository;
use App\Domains\Authentication\Repositories\UserRepository;
use App\Domains\Authentication\Repositories\UserTokenRepository;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/** AUTH-17 and AUTH-18: people change their own profile and password. */
class AccountService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserTokenRepository $tokens,
        private readonly SessionRepository $sessions,
        private readonly AuthEventRepository $events,
        private readonly PasswordPolicy $passwordPolicy,
        private readonly WebSession $webSession,
    ) {}

    /** @param array{full_name: string, phone?: ?string} $values */
    public function updateProfile(User $user, array $values, string $ip): User
    {
        return DB::transaction(function () use ($user, $values, $ip): User {
            $locked = $this->users->findForUpdate($user->id);
            $changes = [];

            foreach ($values as $field => $value) {
                if ($locked->{$field} !== $value) {
                    $changes[$field] = ['old' => $locked->{$field}, 'new' => $value];
                }
            }

            if ($changes !== []) {
                $this->users->save($locked, [...$values, 'version' => $locked->version + 1]);
                $this->events->record(AuthEventType::UserUpdated, $locked, $locked, $changes, $ip);
            }

            return $locked;
        });
    }

    public function changePassword(
        Session $session,
        User $user,
        #[\SensitiveParameter] string $currentPassword,
        #[\SensitiveParameter] string $password,
        string $ip,
    ): void {
        $this->checkCurrentPassword($user, $currentPassword);

        if (Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => ['Choose a password you have not used before.']]);
        }

        $this->passwordPolicy->refuseLeaked($password);

        DB::transaction(function () use ($session, $user, $password, $ip): void {
            $locked = $this->users->findForUpdate($user->id);

            // Changed or reset by another request since it was checked above.
            if ($locked->password !== $user->password) {
                throw $this->currentPasswordRefused();
            }

            $this->users->save($locked, ['password' => $password]);
            $this->tokens->cancelOpen($locked, TokenPurpose::PasswordReset);
            $this->sessions->endOthers($locked, $session->getId());
            $this->events->record(AuthEventType::PasswordChanged, $locked, $locked, ip: $ip);
        });

        // Sanctum ends a session whose stored password hash is old. It stores the one of this object.
        $user->refresh();
        $this->webSession->renew($session);

        // The password is already changed: a mail problem is logged, not shown as a failure.
        rescue(fn () => $user->notify(new PasswordChanged(now())));
    }

    /** Counted before the check, so that many requests at once cannot get past the limit. */
    private function checkCurrentPassword(User $user, #[\SensitiveParameter] string $currentPassword): void
    {
        $key = "change-password:{$user->id}";
        $seconds = config('authentication.change_password.minutes') * 60;

        if (RateLimiter::hit($key, $seconds) > config('authentication.change_password.max_attempts')) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($key), AddressLimiter::MESSAGE);
        }

        if (! Hash::check($currentPassword, $user->password)) {
            throw $this->currentPasswordRefused();
        }

        RateLimiter::clear($key);
    }

    private function currentPasswordRefused(): ValidationException
    {
        return ValidationException::withMessages(['current_password' => ['Your current password is incorrect.']]);
    }
}
