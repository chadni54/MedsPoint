<?php

namespace App\Domains\Authentication\Controllers;

use App\Domains\Authentication\Requests\LoginRequest;
use App\Domains\Authentication\Resources\AuthenticatedUserResource;
use App\Domains\Authentication\Services\AuthenticationService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController
{
    public function __construct(private readonly AuthenticationService $authenticationService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authenticationService->login(
            $request->session(),
            $request->validated('email'),
            $request->validated('password'),
            $request->boolean('remember'),
            $request->ip(),
        );

        return ApiResponse::success(['user' => new AuthenticatedUserResource($user)], 'Login successful.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(['user' => new AuthenticatedUserResource($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authenticationService->logout($request->session(), $request->user(), $request->ip());

        return ApiResponse::success(null, 'Logout successful.');
    }
}
