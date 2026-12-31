<?php

namespace App\Domains\Authentication\Services;

use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Enums\TokenPurpose;
use App\Domains\Authentication\Jobs\SendPasswordResetLink;
use App\Domains\Authentication\Notifications\PasswordChanged;
use App\Domains\Authentication\Notifications\PasswordResetLink;
use App\Domains\Authentication\Repositories\AuthEventRepository;
use App\Domains\Authentication\Repositories\SessionRepository;
use App\Domains\Authentication\Repositories\UserRepository;
use App\Domains\Authentication\Repositories\UserTokenRepository;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class PasswordResetService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserTokenRepository $tokens,
        private readonly SessionRepository $sessions,
        private readonly AuthEventRepository $events,
        private readonly PasswordPolicy $passwordPolicy,
    ) {}

    /** Does the same work for every email. Whether an account exists is looked up later, in the job. */
    public function requestLink(string $email, string $ip): void
    {
        $this->limit($email);

        SendPasswordResetLink::dispatch($email, $ip);
    }

    public function sendLink(string $email, string $ip): void
    {
        $minutes = config('authentication.reset_link.expires_minutes');

        [$user, $token] = DB::transaction(function () use ($email, $ip, $minutes) {
            $user = $this->users->findByEmailForUpdate($email);

            if ($user === null || ! $user->canUseWebPanel()) {
                return [null, null];
            }

            $this->events->record(AuthEventType::PasswordResetRequested, $user, ip: $ip);

            return [$user, $this->tokens->replace($user, TokenPurpose::PasswordReset, $minutes)];
        });

        // Sent now, not queued: a queued one would leave the plain token in the jobs table.
        $user?->notifyNow(new PasswordResetLink($token, $minutes));
    }

    public function assertLinkWorks(#[\SensitiveParameter] string $token): void
    {
        $link = $this->tokens->findUsable($token, TokenPurpose::PasswordReset);

        if (! $link?->user->canUseWebPanel()) {
            throw $this->linkRefused();
        }
    }

    public function reset(#[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password, string $ip): void
    {
        // Checked first, so that only a holder of a real link can trigger the outside call.
        $this->assertLinkWorks($token);
        $this->passwordPolicy->refuseLeaked($password);

        $user = DB::transaction(function () use ($token, $password, $ip): User {
            $link = $this->tokens->findUsableForUpdate($token, TokenPurpose::PasswordReset);
            $user = $link ? $this->users->findForUpdate($link->user_id) : null;

            if (! $user?->canUseWebPanel()) {
                throw $this->linkRefused();
            }

            if ($user->password !== null && Hash::check($password, $user->password)) {
                throw ValidationException::withMessages([
                    'password' => ['Choose a password you have not used before.'],
                ]);
            }

            $this->users->save($user, [
                'password' => $password,
                'failed_login_count' => 0,
                'locked_until' => null,
            ]);
            $this->tokens->markUsed($link);
            $this->sessions->endAll($user);
            $this->events->record(AuthEventType::PasswordReset, $user, ip: $ip);

            return $user;
        }, attempts: 3);

        // The password is already changed: a mail problem is logged, not shown as a failure.
        rescue(fn () => $user->notify(new PasswordChanged(now())));
    }

    /** Applies to the typed email, with or without an account, so the limit reveals nothing. */
    private function limit(string $email): void
    {
        $key = 'reset-link:'.hash('sha256', User::normalizeEmail($email));

        foreach (['per_minute' => 60, 'per_hour' => 3600] as $limit => $seconds) {
            if (RateLimiter::hit("{$key}:{$limit}", $seconds) > config("authentication.reset_link.{$limit}")) {
                throw new TooManyRequestsHttpException(
                    RateLimiter::availableIn("{$key}:{$limit}"),
                    AddressLimiter::MESSAGE,
                );
            }
        }
    }

    private function linkRefused(): ApiException
    {
        return new ApiException('This link no longer works. Request a new one.', 422, errorCode: 'LINK_INVALID');
    }
}
