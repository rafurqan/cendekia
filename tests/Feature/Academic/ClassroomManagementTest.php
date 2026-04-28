<?php

namespace Tests\Feature\Academic;

use App\Enums\RoleName;
use App\Livewire\Academic\ClassIndex;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ClassroomTemplate;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\StaffInstitution;
use App\Models\User;
use Database\Seeders\AcademicModuleSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentDummySeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Database\Seeders\TeacherDummySeeder;
use Database\Seeders\TeacherMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClassroomManagementTest extends TestCase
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
        $this->seed(TeacherDummySeeder::class);
        $this->seed(StudentDummySeeder::class);
        $this->seed(AcademicModuleSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_admin_can_create_and_update_classroom_instance_from_class_page(): void
    {
        $template = ClassroomTemplate::query()->where('code', '7-a')->firstOrFail();
        $academicYear = AcademicYear::query()->where('name', '2025/2026')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(ClassIndex::class)
            ->call('setTab', 'instances')
            ->call('openCreateInstanceModal')
            ->assertSet('showInstanceFormModal', true)
            ->set('instanceForm.institution_id', $template->institution_id)
            ->set('instanceForm.academic_year_id', $academicYear->id)
            ->set('instanceForm.classroom_template_id', $template->id)
            ->set('instanceForm.code', '7-a')
            ->set('instanceForm.name', '7A 2025/2026')
            ->set('instanceForm.sort_order', 14)
            ->set('instanceForm.is_active', true)
            ->call('saveInstance')
            ->assertHasNoErrors()
            ->assertSet('showInstanceFormModal', false);

        $classroom = Classroom::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('classroom_template_id', $template->id)
            ->firstOrFail();

        $this->assertSame($template->grade_level_id, $classroom->grade_level_id);
        $this->assertSame($template->major_id, $classroom->major_id);

        Livewire::test(ClassIndex::class)
            ->call('setTab', 'instances')
            ->call('openEditInstanceModal', $classroom->id)
            ->assertSet('showInstanceFormModal', true)
            ->set('instanceForm.name', '7A Reguler 2025/2026')
            ->set('instanceForm.code', '7-a-reguler')
            ->set('instanceForm.sort_order', 18)
            ->call('saveInstance')
            ->assertHasNoErrors()
            ->assertSet('showInstanceFormModal', false);

        $this->assertDatabaseHas('classrooms', [
            'id' => $classroom->id,
            'name' => '7A Reguler 2025/2026',
            'code' => '7-a-reguler',
            'sort_order' => 18,
        ]);
    }

    public function test_used_classroom_instance_can_be_deactivated_but_not_deleted(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(ClassIndex::class)
            ->call('setTab', 'instances')
            ->call('toggleInstanceStatus', $classroom->id)
            ->assertHasNoErrors()
            ->assertSet('bannerStyle', 'success');

        $this->assertDatabaseHas('classrooms', [
            'id' => $classroom->id,
            'is_active' => false,
        ]);

        Livewire::test(ClassIndex::class)
            ->call('setTab', 'instances')
            ->call('confirmDeleteInstance', $classroom->id)
            ->assertSet('showInstanceDeleteModal', true)
            ->call('deleteInstance')
            ->assertHasErrors(['instanceDelete']);
    }

    public function test_unused_classroom_instance_can_be_deleted(): void
    {
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $academicYear = AcademicYear::query()->where('name', '2025/2026')->firstOrFail();
        $gradeLevel = GradeLevel::query()->where('code', '8')->firstOrFail();
        $major = Major::query()->where('code', 'language')->firstOrFail();
        $template = ClassroomTemplate::query()->create([
            'institution_id' => $institution->id,
            'grade_level_id' => $gradeLevel->id,
            'major_id' => $major->id,
            'code' => '8-bahasa-2',
            'name' => '8 Bahasa 2',
            'sort_order' => 60,
            'is_active' => true,
        ]);
        $classroom = Classroom::query()->create([
            'institution_id' => $institution->id,
            'classroom_template_id' => $template->id,
            'academic_year_id' => $academicYear->id,
            'grade_level_id' => $template->grade_level_id,
            'major_id' => $template->major_id,
            'code' => $template->code,
            'name' => $template->name,
            'sort_order' => $template->sort_order,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ClassIndex::class)
            ->call('setTab', 'instances')
            ->call('confirmDeleteInstance', $classroom->id)
            ->assertSet('showInstanceDeleteModal', true)
            ->call('deleteInstance')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('classrooms', [
            'id' => $classroom->id,
        ]);
    }
}
