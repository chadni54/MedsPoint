<?php

namespace App\Domains\Authentication\Repositories;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthenticationRepository
{
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function createUser(array $data): User
    {
        return User::query()->create($data);
    }

    public function credentialsAreValid(User $user, string $password): bool
    {
        return Hash::check($password, $user->password);
    }

    public function createAccessToken(User $user, string $tokenName): string
    {
        return $user->createToken($tokenName)->plainTextToken;
    }

    public function revokeCurrentToken(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
