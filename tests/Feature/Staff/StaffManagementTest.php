<?php

namespace Tests\Feature\Staff;

use App\Enums\Gender;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Livewire\Staff\Form;
use App\Livewire\Staff\Index;
use App\Models\EducationLevel;
use App\Models\RankGroup;
use App\Models\StaffInstitution;
use App\Models\StaffProfile;
use App\Models\StaffType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_staff_index_requires_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/staff')
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_staff_index(): void
    {
        $this->actingAs($this->admin)
            ->get('/staff')
            ->assertOk()
            ->assertSee('Data Staf')
            ->assertSeeLivewire(Index::class);
    }

    public function test_authorized_user_can_view_staff_create_page(): void
    {
        $this->actingAs($this->admin)
            ->get('/staff/create')
            ->assertOk()
            ->assertSee('Tambah Staf')
            ->assertSeeLivewire(Form::class);
    }

    public function test_authorized_user_can_view_staff_edit_page(): void
    {
        $staff = StaffProfile::query()->create([
            'institution_id' => StaffInstitution::query()->firstOrFail()->id,
            'full_name' => 'Edit Staff',
            'gender' => Gender::Male->value,
            'phone' => '081999999999',
            'employee_number' => 'STF-EDIT-001',
            'staff_type_id' => StaffType::query()->firstOrFail()->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($this->admin)
            ->get(route('staff.edit', $staff))
            ->assertOk()
            ->assertSee('Edit Staf')
            ->assertSeeLivewire(Form::class);
    }

    public function test_admin_can_create_staff_profile_with_master_data_and_photo(): void
    {
        config()->set('cendekia.storage.media_disk', 'public');
        Storage::fake('public');

        $this->actingAs($this->admin);

        Livewire::test(Form::class)
            ->set('institutionId', StaffInstitution::query()->firstOrFail()->id)
            ->set('fullName', 'Siti Admin')
            ->set('identityNumber', '3174012201900001')
            ->set('startDate', '2025-07-01')
            ->set('birthPlace', 'Bandung')
            ->set('birthDate', '1990-01-22')
            ->set('gender', Gender::Female->value)
            ->set('address', 'Jl. Pendidikan No. 10')
            ->set('educationLevelId', EducationLevel::query()->firstOrFail()->id)
            ->set('email', 'siti.staff@example.com')
            ->set('nuptk', '1234567890123456')
            ->set('phone', '081234567890')
            ->set('staffTypeId', StaffType::query()->firstOrFail()->id)
            ->set('employeeNumber', 'STF-0001')
            ->set('rankGroupId', RankGroup::query()->firstOrFail()->id)
            ->set('cardNumber', '100082938481')
            ->set('cardUid', 'f1-f2-f3-f4-f5')
            ->set('status', UserStatus::Active->value)
            ->set('photo', UploadedFile::fake()->image('staff-photo.png'))
            ->call('save')
            ->assertHasNoErrors();

        $staff = StaffProfile::query()->where('employee_number', 'STF-0001')->firstOrFail();

        $this->assertSame('Siti Admin', $staff->full_name);
        $this->assertSame('100082938481', $staff->memberCard?->card_number);
        $this->assertNotNull($staff->photo_path);
        Storage::disk(config('cendekia.storage.media_disk'))->assertExists($staff->photo_path);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'staff-profiles.created',
            'actor_user_id' => $this->admin->id,
            'subject_label' => 'Siti Admin',
        ]);
    }

    public function test_staff_photo_must_match_allowed_image_mime_type(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(Form::class)
            ->set('institutionId', StaffInstitution::query()->firstOrFail()->id)
            ->set('fullName', 'Staf Foto Berbahaya')
            ->set('gender', Gender::Female->value)
            ->set('phone', '081200000003')
            ->set('staffTypeId', StaffType::query()->firstOrFail()->id)
            ->set('employeeNumber', 'STF-MIME-001')
            ->set('status', UserStatus::Active->value)
            ->set('photo', UploadedFile::fake()->create('staff-photo.jpg', 10, 'application/x-php'))
            ->call('save')
            ->assertHasErrors(['photo' => 'mimes']);

        $this->assertDatabaseMissing('staff_profiles', ['employee_number' => 'STF-MIME-001']);
    }

    public function test_staff_master_data_seeder_keeps_expected_institutions_only(): void
    {
        $this->assertSame(
            [
                'SD Primanus',
                'SMP Unggulan Al Istiqomah',
                'SMA Primanus Boarding Scholl',
            ],
            StaffInstitution::query()
                ->orderBy('sort_order')
                ->pluck('name')
                ->all(),
        );
    }

    public function test_admin_can_update_staff_profile_from_dedicated_edit_form(): void
    {
        $staff = StaffProfile::query()->create([
            'institution_id' => StaffInstitution::query()->firstOrFail()->id,
            'full_name' => 'Staf Lama',
            'gender' => Gender::Male->value,
            'phone' => '081111111111',
            'employee_number' => 'STF-0002',
            'staff_type_id' => StaffType::query()->firstOrFail()->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Form::class, ['staffId' => $staff->id])
            ->set('fullName', 'Staf Baru')
            ->set('phone', '082222222222')
            ->set('status', UserStatus::Inactive->value)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('staff.index', absolute: false));

        $staff->refresh();

        $this->assertSame('Staf Baru', $staff->full_name);
        $this->assertSame('082222222222', $staff->phone);
        $this->assertSame(UserStatus::Inactive->value, $staff->status);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'staff-profiles.updated',
            'actor_user_id' => $this->admin->id,
            'subject_label' => 'Staf Baru',
        ]);
    }

    public function test_staff_management_search_and_filters_work(): void
    {
        $schoolInstitution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $boardingSchoolInstitution = StaffInstitution::query()->where('code', 'boarding-school')->firstOrFail();
        $financeType = StaffType::query()->where('code', 'finance')->firstOrFail();
        $libraryType = StaffType::query()->where('code', 'library')->firstOrFail();

        StaffProfile::query()->create([
            'institution_id' => $schoolInstitution->id,
            'full_name' => 'Finance Staff',
            'gender' => Gender::Male->value,
            'phone' => '081111111111',
            'employee_number' => 'FIN-001',
            'staff_type_id' => $financeType->id,
            'status' => UserStatus::Active->value,
        ]);

        StaffProfile::query()->create([
            'institution_id' => $boardingSchoolInstitution->id,
            'full_name' => 'Library Staff',
            'gender' => Gender::Female->value,
            'phone' => '082222222222',
            'employee_number' => 'LIB-001',
            'staff_type_id' => $libraryType->id,
            'status' => UserStatus::Inactive->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->set('search', 'Finance')
            ->set('institutionFilter', $schoolInstitution->id)
            ->set('staffTypeFilter', $financeType->id)
            ->set('statusFilter', UserStatus::Active->value)
            ->assertSee('Finance Staff')
            ->assertDontSee('Library Staff');
    }
}
