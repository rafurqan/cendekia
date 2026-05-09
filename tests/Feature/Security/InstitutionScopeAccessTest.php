<?php

namespace Tests\Feature\Security;

use App\Enums\Gender;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Livewire\Staff\Index as StaffIndex;
use App\Livewire\Students\Index as StudentIndex;
use App\Livewire\Teachers\Index as TeacherIndex;
use App\Models\StaffInstitution;
use App\Models\StaffProfile;
use App\Models\StaffType;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Database\Seeders\TeacherMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InstitutionScopeAccessTest extends TestCase
{
    use RefreshDatabase;

    protected StaffInstitution $school;

    protected StaffInstitution $boardingSchool;

    protected User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(TeacherMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);

        $this->school = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $this->boardingSchool = StaffInstitution::query()->where('code', 'boarding-school')->firstOrFail();
        $this->staffUser = $this->staffUserForInstitution($this->school);
    }

    public function test_staff_role_only_sees_own_institution_records_in_core_lists(): void
    {
        $student = $this->createStudent($this->school, 'Siswa Dalam Instansi', 'SCP-001');
        $otherStudent = $this->createStudent($this->boardingSchool, 'Siswa Luar Instansi', 'SCP-002');
        $teacher = $this->createTeacher($this->school, 'Guru Dalam Instansi', 'GCP-001');
        $otherTeacher = $this->createTeacher($this->boardingSchool, 'Guru Luar Instansi', 'GCP-002');
        $otherStaff = $this->createStaffProfile($this->boardingSchool, 'Staf Luar Instansi', 'SCP-STAFF-002');

        $this->actingAs($this->staffUser);

        Livewire::test(StudentIndex::class)
            ->assertSee($student->full_name)
            ->assertDontSee($otherStudent->full_name)
            ->set('institutionFilter', $this->boardingSchool->id)
            ->assertSee($student->full_name)
            ->assertDontSee($otherStudent->full_name);

        Livewire::test(TeacherIndex::class)
            ->assertSee($teacher->full_name)
            ->assertDontSee($otherTeacher->full_name)
            ->set('institutionFilter', $this->boardingSchool->id)
            ->assertSee($teacher->full_name)
            ->assertDontSee($otherTeacher->full_name);

        Livewire::test(StaffIndex::class)
            ->assertSee($this->staffUser->profileable->full_name)
            ->assertDontSee($otherStaff->full_name)
            ->set('institutionFilter', $this->boardingSchool->id)
            ->assertSee($this->staffUser->profileable->full_name)
            ->assertDontSee($otherStaff->full_name);
    }

    public function test_record_edit_routes_are_forbidden_for_cross_institution_records(): void
    {
        $this->staffUser->givePermissionTo([
            PermissionName::StudentsUpdate->value,
            PermissionName::TeachersUpdate->value,
            PermissionName::StaffUpdate->value,
        ]);

        $student = $this->createStudent($this->school, 'Siswa Boleh Edit', 'SCP-EDIT-001');
        $otherStudent = $this->createStudent($this->boardingSchool, 'Siswa Tidak Boleh Edit', 'SCP-EDIT-002');
        $teacher = $this->createTeacher($this->school, 'Guru Boleh Edit', 'GCP-EDIT-001');
        $otherTeacher = $this->createTeacher($this->boardingSchool, 'Guru Tidak Boleh Edit', 'GCP-EDIT-002');
        $otherStaff = $this->createStaffProfile($this->boardingSchool, 'Staf Tidak Boleh Edit', 'SCP-STAFF-EDIT-002');

        $this->actingAs($this->staffUser)
            ->get(route('students.edit', $student))
            ->assertOk();

        $this->actingAs($this->staffUser)
            ->get(route('students.edit', $otherStudent))
            ->assertForbidden();

        $this->actingAs($this->staffUser)
            ->get(route('teachers.edit', $teacher))
            ->assertOk();

        $this->actingAs($this->staffUser)
            ->get(route('teachers.edit', $otherTeacher))
            ->assertForbidden();

        $this->actingAs($this->staffUser)
            ->get(route('staff.edit', $this->staffUser->profileable))
            ->assertOk();

        $this->actingAs($this->staffUser)
            ->get(route('staff.edit', $otherStaff))
            ->assertForbidden();
    }

    protected function staffUserForInstitution(StaffInstitution $institution): User
    {
        $staff = $this->createStaffProfile($institution, 'Operator Dalam Instansi', 'SCP-STAFF-001');
        $user = User::factory()->create();
        $user->syncRoles([RoleName::Staff->value]);
        $user->profileable()->associate($staff);
        $user->save();

        return $user;
    }

    protected function createStudent(StaffInstitution $institution, string $name, string $nis): Student
    {
        return Student::query()->create([
            'institution_id' => $institution->id,
            'full_name' => $name,
            'gender' => Gender::Male->value,
            'phone' => '081111111111',
            'nis' => $nis,
            'status' => UserStatus::Active->value,
        ]);
    }

    protected function createTeacher(StaffInstitution $institution, string $name, string $employeeNumber): Teacher
    {
        return Teacher::query()->create([
            'institution_id' => $institution->id,
            'full_name' => $name,
            'gender' => Gender::Male->value,
            'phone' => '082222222222',
            'employee_number' => $employeeNumber,
            'teacher_type_id' => TeacherType::query()->firstOrFail()->id,
            'status' => UserStatus::Active->value,
        ]);
    }

    protected function createStaffProfile(StaffInstitution $institution, string $name, string $employeeNumber): StaffProfile
    {
        return StaffProfile::query()->create([
            'institution_id' => $institution->id,
            'full_name' => $name,
            'gender' => Gender::Male->value,
            'phone' => '083333333333',
            'employee_number' => $employeeNumber,
            'staff_type_id' => StaffType::query()->firstOrFail()->id,
            'status' => UserStatus::Active->value,
        ]);
    }
}
