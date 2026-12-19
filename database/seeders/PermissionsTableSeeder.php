<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Get all menus
        $menus = DB::table('menus')->get();

        $permissions = [];

        foreach ($menus as $menu) {

            // Convert menu title to permission prefix
            $prefix = Str::slug($menu->title, '_');

            // Dashboard
            if ($prefix === 'dashboard') {
                $permissions[] = 'dashboard.show';
                continue;
            }

            // Setting
            if ($prefix === 'setting') {
                $permissions[] = 'setting.show';
                continue;
            }

            // Create CRUD permissions
            $permissions[] = $prefix . '.create';
            $permissions[] = $prefix . '.view';
            $permissions[] = $prefix . '.edit';
            $permissions[] = $prefix . '.delete';
        }

        // Remove duplicate permissions
        $permissions = array_unique($permissions);

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // Admin - All Permissions
        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $admin->syncPermissions($permissions);

        // Super Admin - All Permissions
        $supAdmin = Role::firstOrCreate([
            'name' => 'sup_admin',
            'guard_name' => 'web',
        ]);

        $supAdmin->syncPermissions($permissions);

        // Sub Admin
        $subAdmin = Role::firstOrCreate([
            'name' => 'sub_admin',
            'guard_name' => 'web',
        ]);

        $subAdmin->syncPermissions([
            'dashboard.show',
        ]);

        // Sales
        $sales = Role::firstOrCreate([
            'name' => 'sales',
            'guard_name' => 'web',
        ]);

        $sales->syncPermissions([
            'dashboard.show',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}