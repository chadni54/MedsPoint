<?php

namespace App\Domains\Authentication\Controllers;

use App\Domains\Authentication\Requests\ChangePasswordRequest;
use App\Domains\Authentication\Requests\UpdateProfileRequest;
use App\Domains\Authentication\Resources\AuthenticatedUserResource;
use App\Domains\Authentication\Services\AccountService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** What signed-in staff change about their own account. */
class AccountController
{
    public function __construct(private readonly AccountService $accountService) {}

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->accountService->updateProfile($request->user(), $request->validated(), $request->ip());

        return ApiResponse::success(['user' => new AuthenticatedUserResource($user)], 'Profile saved.');
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->accountService->changePassword(
            $request->session(),
            $request->user(),
            $request->validated('current_password'),
            $request->validated('password'),
            $request->ip(),
        );

        return ApiResponse::success(null, 'Your password has been changed.');
    }
}
