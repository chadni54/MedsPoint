<?php

namespace App\Domains\ActivityLogs\Repositories;

use App\Domains\ActivityLogs\Models\ActivityLog;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityFilters;
use App\Models\User;
use App\Shared\Support\LikeSearch;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** It can only be added to and read. */
class ActivityLogRepository
{
    /** Everything except "changes", which only the page of one entry shows. */
    private const LIST_COLUMNS = ['id', 'occurred_at', 'user_id', 'user_name', 'user_type', 'module', 'action', 'record_type', 'record_id', 'record_label'];

    /** @param array<string, mixed> $attributes */
    public function add(array $attributes): void
    {
        (new ActivityLog)->forceFill($attributes)->save();
    }

    /** @return LengthAwarePaginator<int, ActivityLog> Newest first. */
    public function page(ActivityFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        $search = $filters->search === null ? '' : Str::squish($filters->search);

        return ActivityLog::query()
            ->with('role')
            ->where('occurred_at', '>=', UkDate::startOfDaysAgo($filters->days - 1))
            ->when($filters->userId, fn (Builder $query, string $id) => $id === ActivityFilters::SYSTEM
                ? $query->whereNull('user_id')->where('user_name', ActivityRecorder::SYSTEM)
                : $query->where('user_id', $id))
            ->when($filters->module, fn (Builder $query, $module) => $query->where('module', $module))
            ->when($filters->action, fn (Builder $query, $action) => $query->where('action', $action))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $any) use ($search): void {
                LikeSearch::orContains($any, 'user_name', $search);
                LikeSearch::orContains($any, 'record_label', $search);
            }))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate($perPage, self::LIST_COLUMNS, 'page', $page);
    }

    public function findOrFail(int $id): ActivityLog
    {
        return ActivityLog::query()->with('role')->findOrFail($id);
    }

    /** @return Collection<int, User> Staff and riders, inactive ones too. */
    public function users(): Collection
    {
        return User::query()->orderBy('full_name')->orderBy('id')->get(['id', 'full_name']);
    }
}
