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
            RolesAndPermissionsSeeder::class,
            StaffMasterDataSeeder::class,
            TeacherMasterDataSeeder::class,
            StudentMasterDataSeeder::class,
            FoundationProfileSeeder::class,
            FinanceFoundationSeeder::class,
            AdminUserSeeder::class,
            StaffDummySeeder::class,
            TeacherDummySeeder::class,
            StudentDummySeeder::class,
            AcademicModuleSeeder::class,
            AdministrationModuleSeeder::class,
        ]);
    }
}
