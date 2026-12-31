<?php

namespace App\Domains\Authentication\Commands;

use App\Domains\Authentication\Services\AdministratorService;
use App\Domains\Authentication\Services\PasswordPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateAdministrator extends Command
{
    protected $signature = 'medspoint:create-admin';

    protected $description = 'Create the first Administrator during installation';

    public function handle(AdministratorService $administrators): int
    {
        if (! $administrators->firstIsNeeded()) {
            $this->error('An active Administrator already exists.');

            return self::FAILURE;
        }

        // Asked for, never passed as an option, so the password stays out of the shell history.
        $input = [
            'full_name' => $this->ask('Full name'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password'),
            'password_confirmation' => $this->secret('Confirm password'),
        ];

        try {
            Validator::make($input, [
                'full_name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'string', 'email', 'max:254'],
                ...PasswordPolicy::rules(),
            ], [
                'email.*' => 'Enter a valid email address.',
                ...PasswordPolicy::messages(),
            ])->validate();

            $user = $administrators->createFirst($input['full_name'], $input['email'], $input['password']);
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $this->info("Administrator created for {$user->email}.");

        return self::SUCCESS;
    }
}
