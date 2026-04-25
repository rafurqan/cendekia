<?php

namespace Tests\Feature\Permissions;

use App\Enums\RoleName;
use App\Livewire\Permissions\Index;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PermissionCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_view_permission_catalog(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $admin->syncRoles([RoleName::Admin->value]);

        $this->actingAs($admin)
            ->get('/permissions')
            ->assertOk()
            ->assertSee('Katalog Permission')
            ->assertSeeLivewire(Index::class)
            ->assertSee('dashboard.view');
    }

    public function test_permission_catalog_can_filter_by_group(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $admin->syncRoles([RoleName::Admin->value]);

        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->set('groupFilter', 'users')
            ->assertSee('users.view')
            ->assertDontSee('dashboard.view');
    }

    public function test_permission_catalog_search_filters_results(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $admin->syncRoles([RoleName::Admin->value]);

        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->set('search', 'roles.')
            ->assertSee('roles.view')
            ->assertDontSee('users.view');
    }

    public function test_permission_catalog_per_page_control_changes_visible_rows(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        Permission::query()->create([
            'name' => 'zzzzzzzzzz.extra.view',
            'guard_name' => 'web',
        ]);

        $admin = User::factory()->create();
        $admin->syncRoles([RoleName::Admin->value]);

        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->assertDontSee('zzzzzzzzzz.extra.view')
            ->set('perPage', 50)
            ->assertSee('zzzzzzzzzz.extra.view');
    }
}
