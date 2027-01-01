<?php

namespace App\Domains\Users\Controllers;

use App\Domains\Users\Requests\SaveStaffRequest;
use App\Domains\Users\Requests\SearchStaffRequest;
use App\Domains\Users\Requests\StaffVersionRequest;
use App\Domains\Users\Resources\StaffDetailsResource;
use App\Domains\Users\Resources\StaffResource;
use App\Domains\Users\Services\StaffService;
use App\Models\User;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffController
{
    public function __construct(private readonly StaffService $staff) {}

    public function search(SearchStaffRequest $request): JsonResponse
    {
        $page = $this->staff->search($request->filters(), $request->page());

        return ApiResponse::success([
            'users' => StaffResource::collection($page->getCollection()),
            // Of all staff users: the filters do not change it.
            'total_users' => $this->staff->count(),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function show(string $user): JsonResponse
    {
        return ApiResponse::success($this->details($user));
    }

    public function store(SaveStaffRequest $request): JsonResponse
    {
        $user = $this->staff->add($request->fields(), $request->user(), $request->ip());

        return $this->saved($user, "{$user->full_name} is added", 201);
    }

    public function update(SaveStaffRequest $request, string $user): JsonResponse
    {
        $saved = $this->staff->edit($user, $request->version(), $request->fields(), $request->user(), $request->ip());

        return $this->saved($saved, "{$saved->full_name} is saved");
    }

    public function deactivate(StaffVersionRequest $request, string $user): JsonResponse
    {
        $saved = $this->staff->deactivate($user, $request->version(), $request->user(), $request->ip());

        return $this->saved($saved, "{$saved->full_name} is inactive");
    }

    public function activate(StaffVersionRequest $request, string $user): JsonResponse
    {
        $saved = $this->staff->activate($user, $request->version(), $request->user(), $request->ip());

        return $this->saved($saved, "{$saved->full_name} is invited again");
    }

    public function invite(Request $request, string $user): JsonResponse
    {
        $invited = $this->staff->inviteAgain($user, $request->user());

        return $this->saved($invited, "A new link is sent to {$invited->full_name}");
    }

    public function unblock(Request $request, string $user): JsonResponse
    {
        $saved = $this->staff->unblock($user, $request->user(), $request->ip());

        return $this->saved($saved, "{$saved->full_name} can log in again");
    }

    private function saved(User $user, string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::success($this->details($user->id), $message, $status);
    }

    /** @return array<string, mixed> */
    private function details(string $id): array
    {
        $details = $this->staff->details($id);

        return [
            'user' => new StaffDetailsResource($details['user']),
            'can_use' => $details['can_use'],
            'invite_works_until' => $details['invite_works_until']?->toIso8601String(),
        ];
    }
}
