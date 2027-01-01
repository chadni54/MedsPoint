<?php

namespace App\Domains\Users\Controllers;

use App\Domains\Authentication\Requests\CheckResetLinkRequest;
use App\Domains\Authentication\Requests\ResetPasswordRequest;
use App\Domains\Users\Services\InviteService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class InviteController
{
    public function __construct(private readonly InviteService $invites) {}

    public function check(CheckResetLinkRequest $request): JsonResponse
    {
        $this->invites->assertLinkWorks($request->validated('token'));

        return ApiResponse::success();
    }

    public function choosePassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->invites->choosePassword($request->validated('token'), $request->validated('password'), $request->ip());

        return ApiResponse::success(message: 'Your password is saved. Log in with it.');
    }
}
