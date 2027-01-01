<?php

namespace App\Domains\Users\Controllers;

use App\Domains\Users\Enums\StaffRole;
use App\Domains\Users\Requests\SaveRoleRequest;
use App\Domains\Users\Services\RoleService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** An unknown role, and that of riders, gives 404: the route only accepts a StaffRole. */
class RoleController
{
    public function __construct(private readonly RoleService $roles) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(['roles' => $this->roles->all()]);
    }

    public function show(StaffRole $role): JsonResponse
    {
        return ApiResponse::success(['role' => $this->roles->grid($role)]);
    }

    public function update(SaveRoleRequest $request, StaffRole $role): JsonResponse
    {
        $this->roles->save($role, $request->version(), $request->modules(), $request->user(), $request->ip());
        $saved = $this->roles->grid($role);

        return ApiResponse::success(['role' => $saved], "Permissions are saved for {$saved['name']}");
    }
}
