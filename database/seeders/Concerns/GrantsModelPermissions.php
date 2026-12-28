<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Models\Permission;
use App\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Registers permissions using the existing Shield naming convention and grants them to super_admin.
 */
trait GrantsModelPermissions
{
    /**
     * Missing permissions are created in one pass and granted with a single call: looking them up
     * and granting them one by one flushed and reloaded the whole permission cache every time.
     *
     * @param list<string> $models
     * @param list<string> $actions
     */
    private function grantModelPermissions(array $models, array $actions, string $guard = 'web'): void
    {
        $names = [];
        foreach ($models as $model) {
            foreach ($actions as $action) {
                $names[] = $action . ':' . $model;
            }
        }

        $existing = Permission::query()
            ->where('guard_name', $guard)
            ->whereIn('name', $names)
            ->pluck('name')
            ->all();

        foreach (array_diff($names, $existing) as $name) {
            Permission::query()->create(['name' => $name, 'guard_name' => $guard]);
        }

        Role::query()
            ->where('name', 'super_admin')
            ->where('guard_name', $guard)
            ->first()
            ?->givePermissionTo(
                Permission::query()->where('guard_name', $guard)->whereIn('name', $names)->get()
            );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
