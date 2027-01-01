<?php

namespace App\Domains\Authentication\Services;

use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Repositories\AuthEventRepository;
use App\Domains\Authentication\Repositories\UserRepository;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;

class AuthenticationService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuthEventRepository $events,
        private readonly AddressLimiter $addressLimiter,
        private readonly WebSession $webSession,
        private readonly Timebox $timebox,
    ) {}

    public function login(Session $session, string $email, #[\SensitiveParameter] string $password, bool $remember, string $ip): User
    {
        $this->addressLimiter->reserve($ip);

        // Hashed before the row is locked, so that sign ins sent together do not wait for each
        // other's hash. The refusal is thrown after the transaction: inside it, the count
        // would be undone.
        $user = $this->timebox->call(function (Timebox $timebox) use ($email, $password, $ip): ?User {
            $passwordHash = $this->matchingHash($email, $password);
            $user = DB::transaction(fn () => $this->attempt($email, $passwordHash, $ip));

            if ($user !== null) {
                $timebox->returnEarly();
            }

            return $user;
        }, config('authentication.sign_in.refusal_milliseconds') * 1000);

        if ($user === null) {
            $this->addressLimiter->failed($ip);

            throw new ApiException(
                'Email or password is incorrect. Please try again.',
                401,
                errorCode: 'INVALID_CREDENTIALS',
            );
        }

        $this->addressLimiter->forgive($ip);
        $this->webSession->start($session, $user, $remember);

        return $user;
    }

    public function logout(Session $session, User $user, string $ip): void
    {
        $this->webSession->end($session);
        DB::transaction(fn () => $this->events->record(AuthEventType::Logout, $user, $user, ip: $ip));
    }

    /**
     * Returns null for every kind of refusal, so that the caller cannot tell them apart.
     *
     * @param  ?string  $matchingHash  The stored hash that the typed password matched, if any.
     */
    private function attempt(string $email, #[\SensitiveParameter] ?string $matchingHash, string $ip): ?User
    {
        $user = $this->users->findByEmailForUpdate($email);
        // Compared with the locked row, in case the password was changed since it was checked.
        $passwordIsRight = $matchingHash !== null && $user?->password === $matchingHash;

        if ($user === null || ! $user->canUseWebPanel() || $user->isSignInBlocked()) {
            $this->events->record(AuthEventType::LoginFailed, $user, ip: $ip);

            return null;
        }

        if (! $passwordIsRight) {
            $this->countFailure($user, $ip);

            return null;
        }

        $this->users->save($user, [
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ]);
        $this->events->record(AuthEventType::LoginOk, $user, $user, ip: $ip);

        return $user;
    }

    /** Hashes even without an account, so that the response time does not show there is none. */
    private function matchingHash(string $email, #[\SensitiveParameter] string $password): ?string
    {
        $hash = $this->users->findByEmail($email)?->password;

        if ($hash === null) {
            Hash::make($password);

            return null;
        }

        return Hash::check($password, $hash) ? $hash : null;
    }

    private function countFailure(User $user, string $ip): void
    {
        // A set locked_until is in the past here: that block has ended and counting restarts.
        $count = ($user->locked_until === null ? $user->failed_login_count : 0) + 1;
        $isBlocked = $count >= config('authentication.sign_in.max_attempts');

        $this->users->save($user, [
            'failed_login_count' => $count,
            'locked_until' => $isBlocked ? now()->addMinutes(config('authentication.sign_in.block_minutes')) : null,
        ]);
        $this->events->record(AuthEventType::LoginFailed, $user, ip: $ip);

        if ($isBlocked) {
            $this->events->record(AuthEventType::LoginBlocked, $user, ip: $ip);
        }
    }
}
