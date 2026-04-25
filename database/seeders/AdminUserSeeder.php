<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\UserIdentityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the application's default admin user.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => env('SEED_ADMIN_EMAIL', 'admin@cendekia.local')],
            [
                'name' => env('SEED_ADMIN_NAME', 'Cendekia Admin'),
                'password' => Hash::make(env('SEED_ADMIN_PASSWORD', 'ChangeMe123!')),
                'status' => UserStatus::Active,
                'must_change_password' => true,
                'email_verified_at' => now(),
            ],
        );

        $admin->syncRoles([RoleName::SuperAdmin->value]);
        app(UserIdentityService::class)->syncForRole($admin->fresh(), RoleName::SuperAdmin->value);
    }
}
