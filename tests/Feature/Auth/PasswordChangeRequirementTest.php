<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordChangeRequirementTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_with_temporary_password_can_access_dashboard_and_see_security_notice(): void
    {
        $user = User::factory()->create([
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Password sementara masih aktif.')
            ->assertSee('Buka Profil');
    }
}
