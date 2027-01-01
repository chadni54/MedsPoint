<?php

namespace App\Domains\Users\Support;

/**
 * The boxes of the page "Edit role", and the permission codes behind each one. The website never
 * sends a code, only the names of boxes.
 *
 * Two boxes have the same codes or none in common. Boxes with the same codes are linked: they
 * can only be ticked together.
 */
class PermissionGrid
{
    public const ACTIONS = ['view', 'add', 'edit', 'export'];

    /** Module => [name, action => codes]. An action that is not here does not exist (a dash). */
    private const MODULES = [
        'patients' => ['Patients & customers', [
            'view' => ['patients.view'],
            'add' => ['patients.edit'],
            'edit' => ['patients.edit'],
            'export' => ['patients.export'],
        ]],
        'reminders' => ['Reminders', [
            'view' => ['reminders.view'],
            'add' => ['reminders.edit'],
            'edit' => ['reminders.edit'],
        ]],
        'gp_requests' => ['GP requests', [
            'view' => ['gp_requests.view'],
            'add' => ['gp_requests.edit'],
            'edit' => ['gp_requests.edit'],
        ]],
        'orders' => ['Orders', [
            'view' => ['orders.view'],
            'add' => ['orders.edit'],
            'edit' => ['orders.edit'],
        ]],
        'medicines' => ['Medicines', [
            'view' => ['medicines.view'],
            'add' => ['medicines.manage'],
            'edit' => ['medicines.manage'],
        ]],
        'inventory' => ['Inventory', [
            'view' => ['inventory.view'],
            'add' => ['inventory.edit'],
            'edit' => ['inventory.adjust'],
        ]],
        // Requests, packages, lists, the schedule, failed deliveries, returns and the history use
        // the same codes, so they are one row.
        'deliveries' => ['Packages and deliveries', [
            'view' => ['deliveries.view', 'packages.view'],
            'add' => ['deliveries.edit', 'deliveries.assign'],
            'edit' => ['deliveries.edit', 'deliveries.assign'],
        ]],
        'riders' => ['Riders', [
            'view' => ['riders.manage'],
            'add' => ['riders.manage'],
            'edit' => ['riders.manage'],
        ]],
    ];

    /** Only for Administrators, and never taken from them: otherwise a role could raise itself. */
    public const ADMINISTRATOR_CODES = [
        'users.manage' => 'Users and roles',
        'permissions.manage' => 'Permissions',
        'settings.manage' => 'Settings',
        'activity_logs.view' => 'Activity logs',
    ];

    /** Codes without a box. They are shown as text, and the grid never changes them. */
    public const OTHER_CODES = [
        'patients.change_status',
        'patients.link',
        'patients.view_nhs_number',
        'patients.import',
        'reminders.settings',
        'gp_requests.decide',
        'orders.dispense',
        'riders.reset_pin',
    ];

    /** @return list<string> */
    public static function modules(): array
    {
        return array_keys(self::MODULES);
    }

    /** @return list<string> Every code that a box gives. */
    public static function codes(): array
    {
        return array_values(array_unique(array_merge(...array_map(
            fn (array $module) => array_merge(...array_values($module[1])),
            array_values(self::MODULES),
        ))));
    }

    /** @return array<string, list<string>> Action => codes. */
    public static function actionsOf(string $module): array
    {
        return self::MODULES[$module][1];
    }

    /**
     * @param  list<string>  $held  The codes of a role.
     * @return list<array{code: string, name: string, actions: list<string>, allowed: list<string>, linked: list<list<string>>}>
     */
    public static function rows(array $held): array
    {
        return array_map(fn (string $module) => [
            'code' => $module,
            'name' => self::MODULES[$module][0],
            'actions' => array_keys(self::actionsOf($module)),
            'allowed' => self::allowed($module, $held),
            'linked' => self::linked($module),
        ], self::modules());
    }

    /**
     * @param  list<string>  $held
     * @return list<string> Names of what a role can open, for the pages of users and roles.
     */
    public static function namesOfOpen(array $held): array
    {
        $open = array_filter(self::modules(), fn (string $module) => in_array('view', self::allowed($module, $held), true));

        return [
            ...array_values(array_map(fn (string $module) => self::MODULES[$module][0], $open)),
            ...array_values(array_intersect_key(self::ADMINISTRATOR_CODES, array_flip($held))),
        ];
    }

    /**
     * @param  list<string>  $held
     * @return list<string> The ticked actions.
     */
    public static function allowed(string $module, array $held): array
    {
        return array_keys(array_filter(self::actionsOf($module), fn (array $codes) => array_diff($codes, $held) === []));
    }

    /** @return list<list<string>> Groups of actions that are ticked together. */
    public static function linked(string $module): array
    {
        $groups = [];

        foreach (self::actionsOf($module) as $action => $codes) {
            $groups[implode(' ', $codes)][] = $action;
        }

        return array_values(array_filter($groups, fn (array $group) => count($group) > 1));
    }

    /**
     * What to change. Only boxes that were ticked or cleared count, so a code that no box shows, or
     * a box that is only half given, stays as it is.
     *
     * @param  list<string>  $held
     * @param  array<string, list<string>>  $wanted  Every module, with its ticked actions.
     * @return array{added: list<string>, removed: list<string>}
     */
    public static function difference(array $held, array $wanted): array
    {
        $added = [];
        $removed = [];

        foreach ($wanted as $module => $ticked) {
            $before = self::allowed($module, $held);

            foreach (self::actionsOf($module) as $action => $codes) {
                if (in_array($action, $ticked, true) && ! in_array($action, $before, true)) {
                    array_push($added, ...$codes);
                } elseif (! in_array($action, $ticked, true) && in_array($action, $before, true)) {
                    array_push($removed, ...$codes);
                }
            }
        }

        return [
            'added' => array_values(array_unique(array_diff($added, $held))),
            'removed' => array_values(array_unique($removed)),
        ];
    }
}
