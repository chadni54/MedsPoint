<?php

namespace App\Domains\Authentication\Controllers;

use App\Domains\Authentication\Requests\CheckResetLinkRequest;
use App\Domains\Authentication\Requests\ForgotPasswordRequest;
use App\Domains\Authentication\Requests\ResetPasswordRequest;
use App\Domains\Authentication\Services\PasswordResetService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class PasswordResetController
{
    public function __construct(private readonly PasswordResetService $passwordResetService) {}

    public function requestLink(ForgotPasswordRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $this->passwordResetService->requestLink($email, $request->ip());

        return ApiResponse::success(
            message: "If an account exists for {$email}, we have sent a password reset link to it.",
        );
    }

    public function check(CheckResetLinkRequest $request): JsonResponse
    {
        $this->passwordResetService->assertLinkWorks($request->validated('token'));

        return ApiResponse::success();
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $this->passwordResetService->reset(
            $request->validated('token'),
            $request->validated('password'),
            $request->ip(),
        );

        return ApiResponse::success(message: 'Your password has been changed. Log in with your new password.');
    }
}
