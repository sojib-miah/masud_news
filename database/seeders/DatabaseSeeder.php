<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionsTableSeeder::class,

            UsersTableSeeder::class,

            MenusTableSeeder::class,
            MenuUserTableSeeder::class,

            SiteSettingsSeeder::class,

            BloodGroupSeeder::class,

            EducationSeeder::class,
            EducationYearSeeder::class,

            ReporterAreaSeeder::class,
            ReporterTypeSeeder::class,
        ]);
    }
}
