<?php

namespace Database\Seeders;

use App\Support\Access;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /** Safe to re-run: existing role customizations are never overwritten. */
    public function run(): void
    {
        $created = [];
        foreach (Access::permissionNames() as $name) {
            $permission = Permission::findOrCreate($name, 'web');
            if ($permission->wasRecentlyCreated) {
                $created[] = $name;
            }
        }

        foreach (Access::DEFAULT_ROLES as $name => $defaults) {
            $role = Role::findOrCreate($name, 'web');
            // New roles get all defaults; old roles only receive brand-new permissions.
            $toGive = $role->wasRecentlyCreated ? $defaults : array_intersect($defaults, $created);
            if ($toGive) {
                $role->givePermissionTo($toGive);
            }
        }

        Role::findByName('admin', 'web')->syncPermissions(Permission::query()->where('guard_name', 'web')->get());
    }
}
