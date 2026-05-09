<?php

namespace Tests\Feature\AuditLogs;

use App\Enums\RoleName;
use App\Livewire\AuditLogs\Index;
use App\Models\AuditLog;
use App\Models\AuditLogArchive;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_authorized_user_can_download_filtered_audit_logs_as_csv(): void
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

        $response = $this->actingAs($this->admin)
            ->get(route('audit-logs.export', ['category' => 'auth']));

        $response
            ->assertOk()
            ->assertDownload();

        $content = $response->streamedContent();

        $this->assertStringContainsString('event_name', $content);
        $this->assertStringContainsString('description', $content);
        $this->assertStringContainsString('auth.web_login_succeeded', $content);
        $this->assertStringNotContainsString('users.created', $content);
    }

    public function test_audit_log_retention_command_archives_old_logs_to_minio_then_deletes_them(): void
    {
        Storage::fake('minio');
        config()->set('cendekia.storage.document_disk', 'minio');
        config()->set('cendekia.audit.retention_days', 180);
        config()->set('cendekia.audit.archive_disk', 'minio');

        $oldLog = AuditLog::query()->create([
            'event_name' => 'auth.web_login_failed',
            'category' => 'auth',
            'description' => 'Login web gagal.',
            'happened_at' => now()->subDays(220),
        ]);

        $newLog = AuditLog::query()->create([
            'event_name' => 'users.created',
            'category' => 'access',
            'description' => 'Pengguna baru dibuat.',
            'happened_at' => now()->subDays(30),
        ]);

        $this->artisan('audit-logs:archive-prune')
            ->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $newLog->id]);

        $archive = AuditLogArchive::query()->firstOrFail();

        $this->assertSame('retention', $archive->reason);
        $this->assertSame('minio', $archive->disk);
        $this->assertSame(1, $archive->record_count);
        $this->assertStringStartsWith('archives/audit-logs/', $archive->path);

        Storage::disk('minio')->assertExists($archive->path);
        $this->assertStringContainsString('auth.web_login_failed', Storage::disk('minio')->get($archive->path));
    }
}
