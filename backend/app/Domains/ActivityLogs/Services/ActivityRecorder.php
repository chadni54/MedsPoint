<?php

namespace App\Domains\ActivityLogs\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Repositories\ActivityLogRepository;
use App\Domains\ActivityLogs\Support\ActivityFields;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Writes the activity log. It uses no other module, so that every module can use it. */
class ActivityRecorder
{
    /** What Medspoint does alone. */
    public const SYSTEM = 'Medspoint';

    public const UNKNOWN_USER = 'Unknown user';

    public function __construct(private readonly ActivityLogRepository $logs) {}

    /**
     * Call inside the transaction that saves the change: both are saved, or neither. One action of
     * a person is one entry, also when a module saves several events for it.
     *
     * @param  ?User  $by  Null when the system did it.
     * @param  array<string, array<mixed>>  $changes  Field => old and new value. ActivityFields decides which values are kept.
     */
    public function record(ActivityAction $action, ?User $by, ?ActivityRecord $record = null, #[\SensitiveParameter] array $changes = []): void
    {
        $this->save($action, $by, $by?->full_name ?? self::SYSTEM, $record, ActivityFields::prepare($action->module(), $changes));
    }

    /** The typed address is never saved: people type a password there by mistake. */
    public function recordUnknownUser(ActivityAction $action): void
    {
        $this->save($action, null, self::UNKNOWN_USER, null, []);
    }

    /**
     * @param  list<string>  $given  Descriptions of permissions.
     * @param  list<string>  $taken
     */
    public function recordPermissions(User $by, ActivityRecord $role, array $given, array $taken): void
    {
        $row = fn (string $name, bool $isGiven) => [
            'field' => $name, 'before' => $isGiven ? 'No' : 'Yes', 'after' => $isGiven ? 'Yes' : 'No', 'is_hidden' => false,
        ];

        $this->save(ActivityAction::UsersPermissionsChanged, $by, $by->full_name, $role, [
            ...array_map(fn (string $name) => $row($name, true), $given),
            ...array_map(fn (string $name) => $row($name, false), $taken),
        ]);
    }

    /** @param list<array{field: string, before: ?string, after: ?string, is_hidden: bool}> $changes */
    private function save(ActivityAction $action, ?User $by, string $name, ?ActivityRecord $record, array $changes): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('ActivityRecorder needs a transaction.');
        }

        $this->logs->add([
            'occurred_at' => now(),
            'user_id' => $by?->id,
            'user_name' => $name,
            'user_type' => $by?->user_type,
            'module' => $action->module(),
            'action' => $action,
            'record_type' => $record?->type,
            'record_id' => $record?->id,
            'record_label' => $record?->label,
            'changes' => $changes ?: null,
        ]);
    }
}
