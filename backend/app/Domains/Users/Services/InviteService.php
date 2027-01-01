<?php

namespace App\Domains\Users\Services;

use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Enums\TokenPurpose;
use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Authentication\Repositories\AuthEventRepository;
use App\Domains\Authentication\Repositories\UserRepository;
use App\Domains\Authentication\Repositories\UserTokenRepository;
use App\Domains\Authentication\Services\PasswordPolicy;
use App\Domains\Users\Notifications\InviteLink;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** The link with which a new user chooses the first password. */
class InviteService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserTokenRepository $tokens,
        private readonly AuthEventRepository $events,
        private readonly PasswordPolicy $passwordPolicy,
    ) {}

    /** Called by the job. */
    public function send(string $userId, ?string $doneBy): void
    {
        $hours = config('users.invite.expires_hours');

        [$user, $token] = DB::transaction(function () use ($userId, $doneBy, $hours) {
            $user = $this->users->findForUpdate($userId);

            // Made inactive while the job waited.
            if ($user?->status !== UserStatus::Invited) {
                return [null, null];
            }

            $this->events->record(AuthEventType::UserInvited, $user, $doneBy === null ? null : User::query()->find($doneBy));

            return [$user, $this->tokens->replace($user, TokenPurpose::Invite, $hours * 60)];
        });

        // Sent now, not queued: a queued one would leave the plain token in the jobs table.
        $user?->notifyNow(new InviteLink($token, $hours));
    }

    /** Nobody has this link, so the page of the user must not say that one is open. */
    public function notSent(string $userId): void
    {
        $user = User::query()->find($userId);

        if ($user !== null) {
            $this->tokens->cancelOpen($user, TokenPurpose::Invite);
        }
    }

    public function assertLinkWorks(#[\SensitiveParameter] string $token): void
    {
        if ($this->tokens->findUsable($token, TokenPurpose::Invite)?->user->status !== UserStatus::Invited) {
            throw $this->linkRefused();
        }
    }

    public function choosePassword(#[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password, string $ip): void
    {
        // Checked first, so that only a holder of a real link can trigger the outside call.
        $this->assertLinkWorks($token);
        $this->passwordPolicy->refuseLeaked($password);

        DB::transaction(function () use ($token, $password, $ip): void {
            $link = $this->tokens->findUsableForUpdate($token, TokenPurpose::Invite);
            $user = $link ? $this->users->findForUpdate($link->user_id) : null;

            if ($user?->status !== UserStatus::Invited) {
                throw $this->linkRefused();
            }

            // A user who was inactive before still has the old one.
            if ($user->password !== null && Hash::check($password, $user->password)) {
                throw ValidationException::withMessages([
                    'password' => ['Choose a password you have not used before.'],
                ]);
            }

            $this->users->save($user, [
                'password' => $password,
                'status' => UserStatus::Active,
                'failed_login_count' => 0,
                'locked_until' => null,
                'version' => $user->version + 1,
            ]);
            $this->tokens->markUsed($link);
            $this->events->record(AuthEventType::UserActivated, $user, $user, ip: $ip);
        }, attempts: 3);
    }

    private function linkRefused(): ApiException
    {
        return new ApiException('This link no longer works. Ask an Administrator for a new one.', 422, errorCode: 'LINK_INVALID');
    }
}
