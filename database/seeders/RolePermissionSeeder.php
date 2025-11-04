<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // ✅ Define all permissions
        $permissions = [
            // Product permissions
            'view products',
            'manage products',

            // Order permissions
            'view orders',
            'manage orders',

            // Role management
            'assign roles',
        ];

        // Create each permission (for Passport use guard_name = api)
        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'api',
            ]);
        }

        // ✅ Define roles
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
        $customer = Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'api']);

        // ✅ Assign permissions
        $admin->syncPermissions(Permission::all());
        $customer->syncPermissions([
            'view products',
            'view orders',
        ]);
    }
}
