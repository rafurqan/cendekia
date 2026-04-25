<?php

namespace Tests\Feature\AuditLogs;

use App\Enums\RoleName;
use App\Livewire\AuditLogs\Index;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuditLogManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_authorized_user_can_view_audit_logs_index(): void
    {
        $this->actingAs($this->admin)
            ->get('/audit-logs')
            ->assertOk()
            ->assertSee('Audit Log')
            ->assertSeeLivewire(Index::class);
    }

    public function test_audit_log_catalog_can_filter_by_category(): void
    {
        AuditLog::query()->create([
            'event_name' => 'auth.web_login_succeeded',
            'category' => 'auth',
            'description' => 'Login web berhasil.',
            'happened_at' => now(),
        ]);

        AuditLog::query()->create([
            'event_name' => 'users.created',
            'category' => 'access',
            'description' => 'Pengguna baru dibuat.',
            'happened_at' => now()->subMinute(),
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->set('categoryFilter', 'auth')
            ->assertSee('auth.web_login_succeeded')
            ->assertSee('Login web berhasil.');
    }
}
