<?php

namespace App\Domains\Authentication\Services;

use App\Domains\Authentication\Repositories\AuthenticationRepository;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AuthenticationService
{
    public function __construct(private readonly AuthenticationRepository $repository) {}

    /**
     * @param  array{name: string, email: string, password: string}  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        $user = $this->repository->createUser($data);

        return ['user' => $user, 'token' => $this->repository->createAccessToken($user, 'web')];
    }

    /**
     * @return array{user: User, token: string}
     */
    public function login(string $email, string $password): array
    {
        $user = $this->repository->findByEmail($email);

        if (! $user || ! $this->repository->credentialsAreValid($user, $password)) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        return ['user' => $user, 'token' => $this->repository->createAccessToken($user, 'web')];
    }

    public function logout(User $user): void
    {
        $this->repository->revokeCurrentToken($user);
    }
}
