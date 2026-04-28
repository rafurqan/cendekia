<?php

namespace Tests\Feature\Settings;

use App\Enums\Gender;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Livewire\Settings\MasterDataForm;
use App\Livewire\Settings\MasterDataIndex;
use App\Livewire\Staff\Form as StaffForm;
use App\Livewire\Students\Form as StudentForm;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\GradeLevel;
use App\Models\InventoryCategory;
use App\Models\StaffInstitution;
use App\Models\StaffProfile;
use App\Models\StaffType;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Database\Seeders\TeacherMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MasterDataManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(TeacherMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_authorized_user_can_open_master_data_settings_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('settings.master-data'))
            ->assertOk()
            ->assertSee('Master Data')
            ->assertSee('Pilih kelompok pengaturan')
            ->assertSeeLivewire(MasterDataIndex::class);
    }

    public function test_master_data_page_shows_submenu_for_the_selected_group(): void
    {
        $this->actingAs($this->admin)
            ->get(route('settings.master-data', ['section' => 'teacher_types']))
            ->assertOk()
            ->assertSee('Pilih submenu anggota')
            ->assertSee('Jenis Staf')
            ->assertSee('Jenis Guru')
            ->assertDontSee('Kategori Inventaris');
    }

    public function test_master_data_academic_group_no_longer_shows_legacy_classroom_section(): void
    {
        $this->actingAs($this->admin)
            ->get(route('settings.master-data', ['section' => 'academic_years']))
            ->assertOk()
            ->assertSee('Tahun Ajaran')
            ->assertSee('Tingkat')
            ->assertSee('Jurusan')
            ->assertDontSee('Dipakai form siswa dan modul akademik.');
    }

    public function test_authorized_user_can_open_master_data_create_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('settings.master-data.create', ['section' => 'staff_types']))
            ->assertOk()
            ->assertSee('Tambah Jenis Staf')
            ->assertSee('Halaman ini khusus untuk create data referensi baru')
            ->assertSeeLivewire(MasterDataForm::class);
    }

    public function test_authorized_user_can_open_master_data_edit_page(): void
    {
        $staffType = StaffType::query()->where('code', 'finance')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('settings.master-data.edit', ['section' => 'staff_types', 'recordId' => $staffType->id]))
            ->assertOk()
            ->assertSee('Edit Jenis Staf')
            ->assertSee('Halaman ini khusus untuk update record yang dipilih dari daftar')
            ->assertSeeLivewire(MasterDataForm::class);
    }

    public function test_legacy_master_data_classroom_routes_are_not_available_anymore(): void
    {
        $classroom = Classroom::query()->where('code', '7-a')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('settings.master-data.create', ['section' => 'classrooms']))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->get(route('settings.master-data.edit', ['section' => 'classrooms', 'recordId' => $classroom->id]))
            ->assertNotFound();
    }

    public function test_admin_can_create_and_update_master_data_record_from_modal(): void
    {
        $this->actingAs($this->admin);

        Livewire::withQueryParams(['section' => 'staff_types'])
            ->test(MasterDataIndex::class)
            ->call('openCreateModal')
            ->assertSet('showFormModal', true)
            ->set('form.code', 'operator-lab')
            ->set('form.name', 'Operator Lab')
            ->set('form.sort_order', 90)
            ->set('form.is_active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showFormModal', false);

        $staffType = StaffType::query()->where('code', 'operator-lab')->firstOrFail();

        Livewire::withQueryParams(['section' => 'staff_types'])
            ->test(MasterDataIndex::class)
            ->call('openEditModal', $staffType->id)
            ->assertSet('showFormModal', true)
            ->set('form.name', 'Operator Laboratorium')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showFormModal', false);

        $this->assertDatabaseHas('staff_types', [
            'id' => $staffType->id,
            'name' => 'Operator Laboratorium',
        ]);
    }

    public function test_admin_can_toggle_master_data_status_from_list(): void
    {
        $staffType = StaffType::query()->where('code', 'finance')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::withQueryParams(['section' => 'staff_types'])
            ->test(MasterDataIndex::class)
            ->call('toggleStatus', $staffType->id)
            ->assertHasNoErrors()
            ->assertSet('bannerStyle', 'success');

        $this->assertDatabaseHas('staff_types', [
            'id' => $staffType->id,
            'is_active' => false,
        ]);
    }

    public function test_used_master_data_can_be_deactivated_but_not_deleted(): void
    {
        $staffType = StaffType::query()->where('code', 'finance')->firstOrFail();

        StaffProfile::query()->create([
            'institution_id' => StaffInstitution::query()->firstOrFail()->id,
            'full_name' => 'Staf Keuangan Aktif',
            'gender' => Gender::Male->value,
            'phone' => '081111111111',
            'employee_number' => 'STF-MD-001',
            'staff_type_id' => $staffType->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::withQueryParams(['section' => 'staff_types'])
            ->test(MasterDataIndex::class)
            ->call('toggleStatus', $staffType->id)
            ->assertHasNoErrors()
            ->assertSet('bannerStyle', 'success');

        Livewire::withQueryParams(['section' => 'staff_types'])
            ->test(MasterDataIndex::class)
            ->call('confirmDelete', $staffType->id)
            ->assertSet('showDeleteModal', true)
            ->call('deleteRecord')
            ->assertHasErrors(['delete']);

        $this->assertDatabaseHas('staff_types', [
            'id' => $staffType->id,
            'is_active' => false,
        ]);
    }

    public function test_unused_inventory_category_can_be_deleted(): void
    {
        $category = InventoryCategory::query()->create([
            'code' => 'arsip',
            'name' => 'Arsip',
            'sort_order' => 80,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        Livewire::withQueryParams(['section' => 'inventory_categories'])
            ->test(MasterDataIndex::class)
            ->call('confirmDelete', $category->id)
            ->assertSet('showDeleteModal', true)
            ->call('deleteRecord')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('inventory_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_activating_academic_year_deactivates_other_years_and_last_active_year_cannot_be_disabled(): void
    {
        $inactiveYear = AcademicYear::query()->where('name', '2025/2026')->firstOrFail();
        $activeYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::withQueryParams(['section' => 'academic_years'])
            ->test(MasterDataIndex::class)
            ->call('toggleStatus', $inactiveYear->id)
            ->assertHasNoErrors()
            ->assertSet('bannerStyle', 'success')
            ->call('toggleStatus', $inactiveYear->id)
            ->assertHasNoErrors()
            ->assertSet('bannerStyle', 'danger')
            ->assertSee('Tahun ajaran aktif minimal satu.');

        $inactiveYear->refresh();
        $activeYear->refresh();

        $this->assertTrue($inactiveYear->is_active);
        $this->assertFalse($activeYear->is_active);
    }

    public function test_inactive_selected_institution_stays_available_on_staff_edit_form(): void
    {
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $institution->update(['is_active' => false]);

        $staff = StaffProfile::query()->create([
            'institution_id' => $institution->id,
            'full_name' => 'Staf Institusi Lama',
            'gender' => Gender::Male->value,
            'phone' => '081222222222',
            'employee_number' => 'STF-MD-002',
            'staff_type_id' => StaffType::query()->firstOrFail()->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(StaffForm::class, ['staffId' => $staff->id])
            ->assertSee($institution->name);
    }

    public function test_inactive_selected_classroom_stays_available_on_student_edit_form(): void
    {
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $gradeLevel = GradeLevel::query()->where('code', '7')->firstOrFail();
        $classroom = Classroom::query()->where('code', '7-a')->firstOrFail();
        $classroom->update(['is_active' => false]);

        $student = Student::query()->create([
            'institution_id' => $classroom->institution_id,
            'academic_year_id' => $academicYear->id,
            'grade_level_id' => $gradeLevel->id,
            'major_id' => null,
            'classroom_id' => $classroom->id,
            'full_name' => 'Siswa Kelas Lama',
            'gender' => Gender::Female->value,
            'phone' => '081333333333',
            'nis' => 'SIS-MD-001',
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(StudentForm::class, ['studentId' => $student->id])
            ->assertSee($classroom->name);
    }

    public function test_staff_master_data_seeder_does_not_override_or_delete_user_managed_records(): void
    {
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $institution->update(['name' => 'Nama Instansi Kustom']);

        StaffInstitution::query()->create([
            'code' => 'custom-campus',
            'name' => 'Kampus Baru',
            'sort_order' => 999,
            'is_active' => true,
        ]);

        $this->seed(StaffMasterDataSeeder::class);

        $this->assertDatabaseHas('staff_institutions', [
            'code' => 'school',
            'name' => 'Nama Instansi Kustom',
        ]);

        $this->assertDatabaseHas('staff_institutions', [
            'code' => 'custom-campus',
            'name' => 'Kampus Baru',
        ]);
    }
}
