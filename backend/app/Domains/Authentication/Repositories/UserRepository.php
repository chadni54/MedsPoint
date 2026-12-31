<?php

namespace App\Domains\Authentication\Repositories;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Authentication\Models\UserType;
use App\Models\User;

class UserRepository
{
    /** Call inside a transaction: the row stays locked until it ends. */
    public function findByEmailForUpdate(string $email): ?User
    {
        return User::query()->where('email', User::normalizeEmail($email))->lockForUpdate()->first();
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function findForUpdate(string $id): ?User
    {
        return User::query()->lockForUpdate()->find($id);
    }

    public function emailExists(string $email): bool
    {
        return User::query()->where('email', User::normalizeEmail($email))->exists();
    }

    public function activeAdministratorExists(): bool
    {
        return User::query()
            ->where('user_type', UserType::ADMINISTRATOR)
            ->where('status', UserStatus::Active)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(User $user, array $attributes): User
    {
        $user->forceFill($attributes)->save();

        return $user;
    }
}
