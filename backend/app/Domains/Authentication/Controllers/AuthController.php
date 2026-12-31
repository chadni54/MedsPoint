<?php

namespace App\Domains\Authentication\Controllers;

use App\Domains\Authentication\Requests\LoginRequest;
use App\Domains\Authentication\Requests\RegisterRequest;
use App\Domains\Authentication\Resources\AuthenticatedUserResource;
use App\Domains\Authentication\Services\AuthenticationService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController
{
    public function __construct(private readonly AuthenticationService $authenticationService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authenticationService->register($request->validated());

        return ApiResponse::success([
            'user' => new AuthenticatedUserResource($result['user']),
            'token' => $result['token'],
        ], 'Registration successful.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authenticationService->login(
            $request->validated('email'),
            $request->validated('password')
        );

        return ApiResponse::success([
            'user' => new AuthenticatedUserResource($result['user']),
            'token' => $result['token'],
        ], 'Login successful.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'user' => new AuthenticatedUserResource($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authenticationService->logout($request->user());

        return ApiResponse::success(null, 'Logout successful.');
    }
}
