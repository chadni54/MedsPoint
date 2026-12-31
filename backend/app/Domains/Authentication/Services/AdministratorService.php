<?php

namespace App\Domains\Authentication\Services;

use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Authentication\Models\UserType;
use App\Domains\Authentication\Repositories\AuthEventRepository;
use App\Domains\Authentication\Repositories\UserRepository;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdministratorService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuthEventRepository $events,
        private readonly PasswordPolicy $passwordPolicy,
    ) {}

    public function firstIsNeeded(): bool
    {
        return ! $this->users->activeAdministratorExists();
    }

    /** AUTH-33. Runs only from the command line, during installation. */
    public function createFirst(string $fullName, string $email, #[\SensitiveParameter] string $password): User
    {
        $this->passwordPolicy->refuseLeaked($password);

        if ($this->users->emailExists($email)) {
            throw ValidationException::withMessages(['email' => ['A user with this email already exists.']]);
        }

        return DB::transaction(function () use ($fullName, $email, $password): User {
            $user = $this->users->save(new User, [
                'user_type' => UserType::ADMINISTRATOR,
                'full_name' => $fullName,
                'email' => $email,
                'password' => $password,
                'status' => UserStatus::Active,
            ]);
            $this->events->record(AuthEventType::UserCreated, $user, details: ['user_type' => UserType::ADMINISTRATOR]);

            return $user;
        });
    }
}
