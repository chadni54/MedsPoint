<?php

namespace App\Domains\Users\Repositories;

use App\Domains\Authentication\Models\UserType;
use App\Domains\Users\Enums\StaffRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class RoleRepository
{
    /** @return Collection<int, UserType> In the order of the page, riders last. */
    public function all(): Collection
    {
        $order = array_flip([...array_column(StaffRole::cases(), 'value'), UserType::DELIVERY_RIDER]);

        return UserType::query()->get()->sortBy(fn (UserType $type) => $order[$type->code] ?? count($order))->values();
    }

    public function find(StaffRole $role): UserType
    {
        return UserType::query()->findOrFail($role->value);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lock(StaffRole $role): UserType
    {
        return UserType::query()->lockForUpdate()->findOrFail($role->value);
    }

    /** @return array<string, int> Role => users, inactive ones included. Roles without any are left out. */
    public function countUsers(): array
    {
        return User::query()->toBase()
            ->selectRaw('user_type, count(*) as total')
            ->groupBy('user_type')
            ->pluck('total', 'user_type')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /** @return array<string, list<string>> Role => permission codes. Roles without any are left out. */
    public function codesByRole(): array
    {
        return DB::table('user_type_permissions')
            ->orderBy('permission_code')
            ->get()
            ->groupBy('user_type')
            ->map(fn ($rows) => $rows->pluck('permission_code')->all())
            ->all();
    }

    /** @return list<string> */
    public function codesOf(string $role): array
    {
        return DB::table('user_type_permissions')
            ->where('user_type', $role)
            ->orderBy('permission_code')
            ->pluck('permission_code')
            ->all();
    }

    /** @return array<string, string> Code => description. */
    public function descriptions(): array
    {
        return DB::table('permissions')->orderBy('code')->pluck('description', 'code')->all();
    }

    /**
     * Only the difference: codes that are in neither list stay as they are.
     *
     * @param  list<string>  $added
     * @param  list<string>  $removed
     */
    public function change(UserType $type, array $added, array $removed): void
    {
        DB::table('user_type_permissions')->where('user_type', $type->code)->whereIn('permission_code', $removed)->delete();
        DB::table('user_type_permissions')->insert(array_map(
            fn (string $code) => ['user_type' => $type->code, 'permission_code' => $code],
            $added,
        ));
        $type->forceFill(['permissions_version' => $type->permissions_version + 1])->save();
    }
}
