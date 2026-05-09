<?php

namespace Tests\Feature\Api;

use App\Enums\RoleName;
use App\Models\Classroom;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\User;
use App\Services\RecordAccessService;
use Database\Seeders\AcademicModuleSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffDummySeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentDummySeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Database\Seeders\TeacherDummySeeder;
use Database\Seeders\TeacherMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicScheduleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(TeacherMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);
        $this->seed(StaffDummySeeder::class);
        $this->seed(TeacherDummySeeder::class);
        $this->seed(StudentDummySeeder::class);
        $this->seed(AcademicModuleSeeder::class);
    }

    public function test_student_can_only_open_own_api_schedule(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $student = Student::query()->where('classroom_id', $classroom->id)->firstOrFail();
        $otherStudent = Student::query()
            ->where('id', '!=', $student->id)
            ->whereNotNull('classroom_id')
            ->firstOrFail();
        $user = $this->userForStudent($student);

        $this->assertTrue(app(RecordAccessService::class)->canViewStudent($user->fresh(), $student));

        $this->withToken($user->createToken('student-schedule-test')->plainTextToken)
            ->getJson("/api/v1/students/{$student->id}/schedule?period_id={$classroom->academic_period_id}")
            ->assertOk()
            ->assertJsonFragment(['name' => 'Matematika']);

        $this->withToken($user->createToken('student-schedule-denied-test')->plainTextToken)
            ->getJson("/api/v1/students/{$otherStudent->id}/schedule")
            ->assertForbidden();
    }

    public function test_staff_schedule_access_is_limited_to_own_institution(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $student = Student::query()->where('classroom_id', $classroom->id)->firstOrFail();
        $sameInstitutionStaff = StaffProfile::query()
            ->where('institution_id', $classroom->institution_id)
            ->firstOrFail();
        $otherInstitutionStaff = StaffProfile::query()
            ->where('institution_id', '!=', $classroom->institution_id)
            ->firstOrFail();

        $sameInstitutionUser = $this->userForStaff($sameInstitutionStaff);

        $this->withToken($sameInstitutionUser->createToken('staff-schedule-test')->plainTextToken)
            ->getJson("/api/v1/students/{$student->id}/schedule")
            ->assertOk();

        $otherInstitutionUser = $this->userForStaff($otherInstitutionStaff);

        $this->withToken($otherInstitutionUser->createToken('staff-schedule-denied-test')->plainTextToken)
            ->getJson("/api/v1/students/{$student->id}/schedule")
            ->assertForbidden();

        $this->actingAs($otherInstitutionUser)
            ->get(route('students.schedule.show', $student))
            ->assertForbidden();
    }

    public function test_schedule_api_validation_and_not_found_errors_are_safe(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $student = Student::query()->where('classroom_id', $classroom->id)->firstOrFail();
        $admin = User::factory()->create();
        $admin->syncRoles([RoleName::Admin->value]);

        $this->withToken($admin->createToken('schedule-validation-test')->plainTextToken)
            ->getJson("/api/v1/students/{$student->id}/schedule?period_id=periode-salah")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Validasi gagal.')
            ->assertJsonValidationErrors(['period_id']);

        $this->withToken($admin->createToken('schedule-not-found-test')->plainTextToken)
            ->getJson('/api/v1/students/data-tidak-ada/schedule')
            ->assertNotFound()
            ->assertJsonPath('message', 'Data atau endpoint tidak ditemukan.');
    }

    protected function userForStudent(Student $student): User
    {
        $user = User::factory()->create();
        $user->syncRoles([RoleName::Student->value]);
        $user->profileable()->associate($student);
        $user->save();

        return $user;
    }

    protected function userForStaff(StaffProfile $staffProfile): User
    {
        $user = User::factory()->create();
        $user->syncRoles([RoleName::Staff->value]);
        $user->profileable()->associate($staffProfile);
        $user->save();

        return $user;
    }
}
