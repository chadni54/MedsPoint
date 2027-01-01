<?php

namespace App\Domains\Riders\Repositories;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Authentication\Models\UserType;
use App\Domains\Patients\Support\UkMobile;
use App\Domains\Riders\Enums\RiderType;
use App\Domains\Riders\Models\RiderProfile;
use App\Domains\Riders\Support\RiderFilters;
use App\Models\User;
use App\Shared\Support\LikeSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Every query starts from riders(). People who manage riders may not touch staff accounts, so
 * the ID of a staff user must look like one that does not exist.
 */
class RiderRepository
{
    /** @return LengthAwarePaginator<int, User> */
    public function page(RiderFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->inOrder($this->filtered($filters))
            ->when($filters->status, fn (Builder $query, UserStatus $status) => $query->where('status', $status))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, Str::squish($filters->search)),
            ))
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * The search text and the open tab are left out, so the tabs keep their numbers.
     *
     * @return array<string, int> Status => number of riders.
     */
    public function countByStatus(RiderFilters $filters): array
    {
        return $this->filtered($filters)
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }

    public function findOrFail(string $id): User
    {
        return $this->riders()->findOrFail($id);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lock(string $id): ?User
    {
        return $this->riders()->lockForUpdate()->find($id);
    }

    /**
     * @param  list<string>  $alsoIds  Riders to include, whatever their status.
     * @return Collection<int, User> Active riders, lowest rider ID first.
     */
    public function active(array $alsoIds = []): Collection
    {
        return $this->inOrder($this->riders())
            ->where(fn (Builder $query) => $query->where('status', UserStatus::Active)->orWhereIn('id', $alsoIds))
            ->get();
    }

    /** @param array<string, mixed> $attributes */
    public function saveProfile(RiderProfile $profile, array $attributes): void
    {
        $profile->forceFill($attributes)->save();
    }

    /** @return Builder<User> */
    private function riders(): Builder
    {
        return User::query()
            ->where('user_type', UserType::DELIVERY_RIDER)
            ->with('riderProfile');
    }

    /**
     * Not in riders(): lock() may not read another table before it has the lock.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    private function inOrder(Builder $query): Builder
    {
        return $query->orderBy(RiderProfile::query()->select('rider_number')->whereColumn('rider_profiles.user_id', 'users.id'));
    }

    /** @return Builder<User> */
    private function filtered(RiderFilters $filters): Builder
    {
        return $this->riders()->when($filters->type, fn (Builder $query, RiderType $type) => $query
            ->whereIn('id', RiderProfile::query()->select('user_id')->where('rider_type', $type)));
    }

    /** @param Builder<User> $query */
    private function search(Builder $query, string $text): void
    {
        LikeSearch::orContains($query, 'full_name', $text);
        $query->orWhereIn('id', RiderProfile::query()->select('user_id')
            ->where(fn (Builder $profile) => LikeSearch::orContains($profile, 'rider_code', $text)));

        // Only for text that looks like a phone number, so that "RD-1001" does not find numbers.
        if (preg_match('/\A[\d\s().+\-]+\z/', $text) === 1 && ($digits = preg_replace('/\D/', '', $text)) !== '') {
            foreach (UkMobile::searchPatterns($digits) as $pattern) {
                LikeSearch::orLike($query, 'phone', $pattern);
            }
        }
    }
}
