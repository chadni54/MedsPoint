<?php

namespace App\Domains\Authentication\Repositories;

use App\Domains\Authentication\Enums\TokenPurpose;
use App\Domains\Authentication\Models\UserToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class UserTokenRepository
{
    /** Cancels the user's older links and returns the plain token of a new one. */
    public function replace(User $user, TokenPurpose $purpose, int $expiresInMinutes): string
    {
        $this->cancelOpen($user, $purpose);

        $token = Str::random(64);

        (new UserToken)->forceFill([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'token_hash' => $this->hash($token),
            'expires_at' => now()->addMinutes($expiresInMinutes),
        ])->save();

        return $token;
    }

    public function findUsable(#[\SensitiveParameter] string $token, TokenPurpose $purpose): ?UserToken
    {
        return $this->usable($token, $purpose)->first();
    }

    /** Call inside a transaction, so that two requests cannot use one link. */
    public function findUsableForUpdate(#[\SensitiveParameter] string $token, TokenPurpose $purpose): ?UserToken
    {
        return $this->usable($token, $purpose)->lockForUpdate()->first();
    }

    public function markUsed(UserToken $token): void
    {
        $token->forceFill(['used_at' => now()])->save();
    }

    private function cancelOpen(User $user, TokenPurpose $purpose): void
    {
        UserToken::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->whereNull('cancelled_at')
            ->update(['cancelled_at' => now()]);
    }

    /** @return Builder<UserToken> */
    private function usable(#[\SensitiveParameter] string $token, TokenPurpose $purpose): Builder
    {
        return UserToken::query()
            ->where('token_hash', $this->hash($token))
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->whereNull('cancelled_at')
            ->where('expires_at', '>', now());
    }

    private function hash(#[\SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }
}
