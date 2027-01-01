<?php

namespace App\Domains\Users\Services;

use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Models\UserType;
use App\Domains\Authentication\Repositories\AuthEventRepository;
use App\Domains\Users\Enums\StaffRole;
use App\Domains\Users\Repositories\RoleRepository;
use App\Domains\Users\Support\PermissionGrid;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;

/** What each role can do. The four roles themselves are fixed. */
class RoleService
{
    public function __construct(
        private readonly RoleRepository $roles,
        private readonly AuthEventRepository $events,
        private readonly ActivityRecorder $activity,
    ) {}

    /** @return list<array{code: string, name: string, users: int, can_use: list<string>, is_editable: bool}> */
    public function all(): array
    {
        $users = $this->roles->countUsers();
        $codes = $this->roles->codesByRole();

        return $this->roles->all()->map(fn (UserType $type) => [
            'code' => $type->code,
            'name' => $type->name,
            'users' => $users[$type->code] ?? 0,
            'can_use' => PermissionGrid::namesOfOpen($codes[$type->code] ?? []),
            'is_editable' => StaffRole::tryFrom($type->code) !== null,
        ])->all();
    }

    /** @return array<string, mixed> */
    public function grid(StaffRole $role): array
    {
        $type = $this->roles->find($role);
        $held = $this->roles->codesOf($role->value);
        $descriptions = $this->roles->descriptions();

        return [
            'code' => $type->code,
            'name' => $type->name,
            'version' => $type->permissions_version,
            'users' => $this->roles->countUsers()[$type->code] ?? 0,
            'modules' => PermissionGrid::rows($held),
            // Without a box, so that nobody believes that the boxes show everything.
            'other_rights' => array_values(array_map(
                fn (string $code) => $descriptions[$code],
                array_intersect([...PermissionGrid::OTHER_CODES, ...array_keys(PermissionGrid::ADMINISTRATOR_CODES)], $held),
            )),
        ];
    }

    /** @param array<string, list<string>> $modules Every module of the grid, with its ticked actions. */
    public function save(StaffRole $role, int $version, array $modules, User $administrator, string $ip): void
    {
        DB::transaction(function () use ($role, $version, $modules, $administrator, $ip): void {
            $type = $this->roles->lock($role);

            if ($type->permissions_version !== $version) {
                throw new ApiException(
                    'These permissions were changed by someone else. Reload the page to see the latest ones.',
                    409,
                    errorCode: 'VERSION_CONFLICT',
                );
            }

            $difference = PermissionGrid::difference($this->roles->codesOf($role->value), $modules);

            if ($difference === ['added' => [], 'removed' => []]) {
                return;
            }

            $this->roles->change($type, $difference['added'], $difference['removed']);
            $this->events->record(AuthEventType::PermissionsChanged, null, $administrator, [
                'user_type' => $role->value,
                ...$difference,
            ], $ip);

            $names = $this->roles->descriptions();
            $describe = fn (array $codes) => array_map(fn (string $code) => $names[$code], $codes);
            $this->activity->recordPermissions(
                $administrator,
                new ActivityRecord($type->name, 'role', $type->code),
                $describe($difference['added']),
                $describe($difference['removed']),
            );
        }, attempts: 3);
    }
}
