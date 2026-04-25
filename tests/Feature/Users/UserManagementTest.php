<?php

namespace Tests\Feature\Users;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Livewire\Users\Index;
use App\Models\ParentProfile;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\UserIdentityService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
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

    public function test_users_index_requires_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/users')
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_users_index(): void
    {
        $response = $this->actingAs($this->admin)->get('/users');

        $response
            ->assertOk()
            ->assertSee('Manajemen Pengguna')
            ->assertSeeLivewire(Index::class);
    }

    public function test_admin_can_create_a_user_with_role_assignment(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->set('name', 'User Baru')
            ->set('email', 'user-baru@example.com')
            ->set('role', RoleName::Staff->value)
            ->set('status', UserStatus::Active->value)
            ->set('password', 'PasswordBaru123!')
            ->set('password_confirmation', 'PasswordBaru123!')
            ->call('save')
            ->assertHasNoErrors();

        $user = User::query()->where('email', 'user-baru@example.com')->firstOrFail();

        $this->assertSame('User Baru', $user->name);
        $this->assertTrue($user->hasRole(RoleName::Staff->value));
        $this->assertTrue($user->must_change_password);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertInstanceOf(StaffProfile::class, $user->profileable);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'users.created',
            'actor_user_id' => $this->admin->id,
            'subject_label' => 'User Baru',
        ]);
    }

    public function test_admin_can_update_user_role_and_status(): void
    {
        $targetUser = User::factory()->create([
            'status' => UserStatus::Active,
        ]);
        $targetUser->syncRoles([RoleName::Teacher->value]);

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->call('editUser', $targetUser->id)
            ->set('name', 'Guru Diperbarui')
            ->set('role', RoleName::Staff->value)
            ->set('status', UserStatus::Inactive->value)
            ->call('save')
            ->assertHasNoErrors();

        $targetUser->refresh();

        $this->assertSame('Guru Diperbarui', $targetUser->name);
        $this->assertTrue($targetUser->hasRole(RoleName::Staff->value));
        $this->assertSame(UserStatus::Inactive, $targetUser->status);
        $this->assertInstanceOf(StaffProfile::class, $targetUser->profileable);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'users.updated',
            'actor_user_id' => $this->admin->id,
            'subject_label' => 'Guru Diperbarui',
        ]);
    }

    public function test_user_management_search_filters_results(): void
    {
        $alphaUser = User::factory()->create([
            'name' => 'Alpha Staff',
            'email' => 'alpha.staff@example.com',
        ]);
        $alphaUser->syncRoles([RoleName::Staff->value]);

        $betaUser = User::factory()->create([
            'name' => 'Beta Staff',
            'email' => 'beta.staff@example.com',
        ]);
        $betaUser->syncRoles([RoleName::Staff->value]);

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->set('search', 'Alpha')
            ->assertSee('Alpha Staff')
            ->assertDontSee('Beta Staff');
    }

    public function test_user_management_role_and_status_filters_can_be_combined(): void
    {
        $inactiveStaff = User::factory()->create([
            'name' => 'Staff Nonaktif',
            'email' => 'staff-nonaktif@example.com',
            'status' => UserStatus::Inactive,
        ]);
        $inactiveStaff->syncRoles([RoleName::Staff->value]);

        $activeTeacher = User::factory()->create([
            'name' => 'Guru Aktif',
            'email' => 'guru-aktif@example.com',
            'status' => UserStatus::Active,
        ]);
        $activeTeacher->syncRoles([RoleName::Teacher->value]);

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->set('roleFilter', RoleName::Staff->value)
            ->set('statusFilter', UserStatus::Inactive->value)
            ->assertSee('Staff Nonaktif')
            ->assertDontSee('Guru Aktif');
    }

    public function test_user_management_per_page_control_changes_visible_rows(): void
    {
        foreach (range(1, 12) as $index) {
            $user = User::factory()->create([
                'name' => sprintf('Staff %02d', $index),
                'email' => sprintf('staff%02d@example.com', $index),
            ]);

            $user->syncRoles([RoleName::Staff->value]);
        }

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->assertDontSee('Staff 12')
            ->set('perPage', 25)
            ->assertSee('Staff 12');
    }

    public function test_user_identity_rotates_when_role_changes_to_different_profile_type(): void
    {
        $targetUser = User::factory()->create([
            'name' => 'Guru Lama',
            'email' => 'guru-lama@example.com',
        ]);
        $targetUser->syncRoles([RoleName::Teacher->value]);
        app(UserIdentityService::class)->syncForRole($targetUser, RoleName::Teacher->value);

        $oldTeacherId = $targetUser->profileable?->getKey();

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->call('editUser', $targetUser->id)
            ->set('role', RoleName::Parent->value)
            ->call('save')
            ->assertHasNoErrors();

        $targetUser->refresh();

        $this->assertInstanceOf(ParentProfile::class, $targetUser->profileable);
        $this->assertSoftDeleted('teachers', ['id' => $oldTeacherId]);
    }
}
