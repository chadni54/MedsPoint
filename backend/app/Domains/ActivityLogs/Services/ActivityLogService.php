<?php

namespace App\Domains\ActivityLogs\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Enums\ActivityModule;
use App\Domains\ActivityLogs\Models\ActivityLog;
use App\Domains\ActivityLogs\Repositories\ActivityLogRepository;
use App\Domains\ActivityLogs\Support\ActivityFilters;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/** Reads the log. ActivityRecorder writes it. */
class ActivityLogService
{
    public function __construct(private readonly ActivityLogRepository $logs) {}

    /** @return LengthAwarePaginator<int, ActivityLog> */
    public function search(ActivityFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->logs->page($filters, $page, config('activity_logs.list.per_page'));
    }

    public function details(int $id): ActivityLog
    {
        return $this->logs->findOrFail($id);
    }

    /** @return array{users: list<array{id: string, name: string}>, modules: list<array<string, mixed>>} */
    public function choices(): array
    {
        return [
            'users' => [
                ['id' => ActivityFilters::SYSTEM, 'name' => ActivityRecorder::SYSTEM],
                ...$this->logs->users()->map(fn (User $user) => ['id' => $user->id, 'name' => $user->full_name]),
            ],
            'modules' => array_map(fn (ActivityModule $module) => [
                'code' => $module->value,
                'name' => $module->label(),
                'actions' => array_map(
                    fn (ActivityAction $action) => ['code' => $action->value, 'name' => $action->label()],
                    ActivityAction::of($module),
                ),
            ], ActivityModule::cases()),
        ];
    }
}
