<?php

namespace Tests\Feature\Academic;

use App\Enums\Gender;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Livewire\Academic\ClassroomStudentAssignment;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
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

class ClassroomStudentAssignmentTest extends TestCase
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

    public function test_admin_can_open_classroom_student_assignment_page(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('academic.classes.students', $classroom))
            ->assertOk()
            ->assertSee('Penempatan Siswa')
            ->assertSee($classroom->name)
            ->assertSeeLivewire(ClassroomStudentAssignment::class);
    }

    public function test_admin_can_assign_students_to_classroom_year(): void
    {
        $targetClassroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $sourceClassroom = Classroom::query()
            ->where('institution_id', $targetClassroom->institution_id)
            ->where('code', '10-ips-1')
            ->firstOrFail();

        $student = Student::query()->create([
            'institution_id' => $sourceClassroom->institution_id,
            'academic_year_id' => $sourceClassroom->academic_year_id,
            'grade_level_id' => $sourceClassroom->grade_level_id,
            'major_id' => $sourceClassroom->major_id,
            'classroom_id' => $sourceClassroom->id,
            'full_name' => 'Siswa Pindah Kelas',
            'gender' => Gender::Male->value,
            'phone' => '081199990001',
            'nis' => 'SIS-MOVE-001',
            'status' => UserStatus::Active->value,
        ]);

        StudentClassroomAssignment::query()->create([
            'student_id' => $student->id,
            'institution_id' => $sourceClassroom->institution_id,
            'academic_year_id' => $sourceClassroom->academic_year_id,
            'classroom_id' => $sourceClassroom->id,
            'started_at' => $sourceClassroom->academicYear->start_date,
            'ended_at' => $sourceClassroom->academicYear->end_date,
            'notes' => 'Kelas asal.',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ClassroomStudentAssignment::class, ['classroomId' => $targetClassroom->id])
            ->assertSee('Siswa Pindah Kelas')
            ->set('selectedStudentIds', [$student->id])
            ->set('assignmentStartedAt', '2026-07-01')
            ->set('assignmentEndedAt', '2027-06-30')
            ->set('assignmentNotes', 'Pindah ke IPA.')
            ->call('assignSelected')
            ->assertHasNoErrors()
            ->assertSet('selectedStudentIds', []);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'academic_year_id' => $targetClassroom->academic_year_id,
            'grade_level_id' => $targetClassroom->grade_level_id,
            'major_id' => $targetClassroom->major_id,
            'classroom_id' => $targetClassroom->id,
        ]);

        $this->assertDatabaseHas('student_classroom_assignments', [
            'student_id' => $student->id,
            'classroom_id' => $sourceClassroom->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('student_classroom_assignments', [
            'student_id' => $student->id,
            'institution_id' => $targetClassroom->institution_id,
            'academic_year_id' => $targetClassroom->academic_year_id,
            'classroom_id' => $targetClassroom->id,
            'started_at' => '2026-07-01 00:00:00',
            'ended_at' => '2027-06-30 00:00:00',
            'notes' => 'Pindah ke IPA.',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_remove_student_from_classroom_year(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $student = Student::query()
            ->where('classroom_id', $classroom->id)
            ->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(ClassroomStudentAssignment::class, ['classroomId' => $classroom->id])
            ->call('confirmRemoveStudent', $student->id)
            ->assertSet('showRemoveModal', true)
            ->set('removeEndedAt', '2026-09-15')
            ->set('removeNotes', 'Keluar dari kelas aktif.')
            ->call('removeStudent')
            ->assertHasNoErrors()
            ->assertSet('showRemoveModal', false);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'academic_year_id' => $classroom->academic_year_id,
            'classroom_id' => null,
        ]);

        $this->assertDatabaseHas('student_classroom_assignments', [
            'student_id' => $student->id,
            'classroom_id' => $classroom->id,
            'ended_at' => '2026-09-15',
            'notes' => 'Keluar dari kelas aktif.',
            'is_active' => false,
        ]);
    }
}
