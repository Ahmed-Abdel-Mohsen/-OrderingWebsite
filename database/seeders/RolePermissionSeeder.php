<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'customer' => 'view customer dashboard',
            'admin' => 'view admin dashboard',
            'kitchen' => 'view kitchen dashboard',
            'delivery' => 'view delivery dashboard',
        ];

        foreach ($roles as $roleName => $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);

            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions([$permission]);
        }
    }
}
