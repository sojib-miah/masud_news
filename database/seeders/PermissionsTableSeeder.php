<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'dashboard.show',

            // Users
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',

            // Roles
            'role.view',
            'role.create',
            'role.edit',
            'role.delete',

            // Permissions
            'permission.view',
            'permission.create',
            'permission.edit',
            'permission.delete',

            // Other
            'view-reports',
            'manage-reports',
            'manage-settings',
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p]);
        }

        // Admin সব পাবে
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions($permissions);

        // sup_admin — সব পাবে (admin-এর মতো)
        $supAdmin = Role::firstOrCreate(['name' => 'sup_admin']);
        $supAdmin->syncPermissions($permissions);

        // sales — শুধু নির্দিষ্ট
        $sales = Role::firstOrCreate(['name' => 'sales']);
        $sales->syncPermissions([
            'access-admin-panel',
            'view-users',
        ]);
    }
}