<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuUserTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // All Menu IDs
        $menuIds = DB::table('menus')->pluck('id')->toArray();

        // Admin and Super Admin
        $users = User::whereIn('email', [
            'admin@gmail.com',
            'superadmin@gmail.com',
        ])->get();

        foreach ($users as $user) {
            foreach ($menuIds as $menuId) {
                DB::table('menu_user')->updateOrInsert(
                    [
                        'menu_id' => $menuId,
                        'user_id' => $user->id,
                    ],
                    [
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
