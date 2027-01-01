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
        return $this->exactMatch($email, lock: true);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->exactMatch($email, lock: false);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function findForUpdate(string $id): ?User
    {
        return User::query()->lockForUpdate()->find($id);
    }

    /**
     * MySQL ignores accents, so "àdmin@" also finds "admin@". Accepting that would let one
     * account be reached by many spellings, each with its own reset link limit.
     */
    private function exactMatch(string $email, bool $lock): ?User
    {
        $email = User::normalizeEmail($email);
        $user = User::query()->where('email', $email)->when($lock, fn ($query) => $query->lockForUpdate())->first();

        return $user?->email === $email ? $user : null;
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
        $user->forceFill($attributes);

        if ($user->isDirty('status')) {
            $user->forceFill(['status_changed_at' => now()]);
        }

        $user->save();

        return $user;
    }
}
