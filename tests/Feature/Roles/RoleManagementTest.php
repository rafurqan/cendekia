<?php

namespace Tests\Feature\Roles;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Livewire\Roles\Index;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleManagementTest extends TestCase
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

    public function test_authorized_user_can_view_roles_index(): void
    {
        $this->actingAs($this->admin)
            ->get('/roles')
            ->assertOk()
            ->assertSee('Manajemen Role')
            ->assertSeeLivewire(Index::class);
    }

    public function test_admin_can_create_custom_role_with_permissions(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->set('name', 'finance_staff')
            ->set('selectedPermissions', [
                PermissionName::DashboardView->value,
                PermissionName::UsersView->value,
            ])
            ->call('save')
            ->assertHasNoErrors();

        $role = Role::query()->where('name', 'finance_staff')->firstOrFail();

        $this->assertTrue($role->hasPermissionTo(PermissionName::DashboardView->value));
        $this->assertTrue($role->hasPermissionTo(PermissionName::UsersView->value));
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'roles.created',
            'subject_label' => 'finance_staff',
        ]);
    }

    public function test_locked_role_can_not_be_updated_from_role_page(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->call('editRole', RoleName::Admin->value)
            ->set('selectedPermissions', [PermissionName::DashboardView->value])
            ->call('save')
            ->assertHasErrors(['name']);
    }

    public function test_role_management_search_filters_results(): void
    {
        Role::query()->create([
            'name' => 'finance_staff',
            'guard_name' => 'web',
        ]);

        Role::query()->create([
            'name' => 'library_staff',
            'guard_name' => 'web',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->set('search', 'finance')
            ->assertSee('finance_staff')
            ->assertDontSee('library_staff');
    }

    public function test_role_management_per_page_control_changes_visible_rows(): void
    {
        foreach (range(1, 12) as $index) {
            Role::query()->create([
                'name' => sprintf('role_%02d', $index),
                'guard_name' => 'web',
            ]);
        }

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->assertDontSee('role_12')
            ->set('perPage', 25)
            ->assertSee('role_12');
    }
}
