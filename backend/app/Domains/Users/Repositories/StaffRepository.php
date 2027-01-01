<?php

namespace App\Domains\Users\Repositories;

use App\Domains\Authentication\Enums\TokenPurpose;
use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Authentication\Models\UserToken;
use App\Domains\Users\Enums\StaffRole;
use App\Domains\Users\Support\StaffFilters;
use App\Models\User;
use App\Shared\Support\LikeSearch;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** Every query starts from staff(), so the ID of a rider looks like one that does not exist. */
class StaffRepository
{
    /** @return LengthAwarePaginator<int, User> */
    public function page(StaffFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->staff()
            ->with('type')
            ->when($filters->role, fn (Builder $query, StaffRole $role) => $query->where('user_type', $role))
            ->when($filters->status, fn (Builder $query, UserStatus $status) => $query->where('status', $status))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(function (Builder $any) use ($filters): void {
                LikeSearch::orContains($any, 'full_name', Str::squish($filters->search));
                LikeSearch::orContains($any, 'email', Str::squish($filters->search));
            }))
            ->orderByRaw('case when status = ? then 1 else 0 end', [UserStatus::Inactive->value])
            ->orderBy('full_name')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function count(): int
    {
        return $this->staff()->count();
    }

    public function findOrFail(string $id): User
    {
        return $this->staff()->with(['type', 'addedBy'])->findOrFail($id);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lockOrFail(string $id): User
    {
        return $this->staff()->lockForUpdate()->findOrFail($id);
    }

    /**
     * Call inside a transaction, before the user is locked. The rows are locked in one fixed order,
     * so that two Administrators cannot remove each other at the same moment.
     *
     * @return list<string>
     */
    public function lockActiveAdministrators(): array
    {
        return User::query()
            ->where('user_type', StaffRole::Administrator)
            ->where('status', UserStatus::Active)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id')
            ->all();
    }

    /** Until when the invite link of this user works. Null when no link is open. */
    public function inviteWorksUntil(User $user): ?CarbonInterface
    {
        return UserToken::query()
            ->where('user_id', $user->id)
            ->where('purpose', TokenPurpose::Invite)
            ->whereNull('used_at')
            ->whereNull('cancelled_at')
            ->where('expires_at', '>', now())
            ->latest('expires_at')
            ->first()
            ?->expires_at;
    }

    /** @return Builder<User> */
    private function staff(): Builder
    {
        return User::query()->whereIn('user_type', StaffRole::cases());
    }
}
