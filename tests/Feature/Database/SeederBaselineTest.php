<?php

namespace Tests\Feature\Database;

use App\Enums\RoleName;
use App\Models\AcademicAssignment;
use App\Models\AcademicEvent;
use App\Models\AcademicReportCard;
use App\Models\AcademicSchedule;
use App\Models\AcademicSubject;
use App\Models\MemberCard;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Support\RbacRegistry;
use Database\Seeders\AcademicModuleSeeder;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffDummySeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentDummySeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Database\Seeders\TeacherDummySeeder;
use Database\Seeders\TeacherMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeederBaselineTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_and_admin_seeders_create_the_core_baseline(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(TeacherMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);
        $this->seed(AdminUserSeeder::class);
        $this->seed(StaffDummySeeder::class);
        $this->seed(TeacherDummySeeder::class);
        $this->seed(StudentDummySeeder::class);
        $this->seed(AcademicModuleSeeder::class);

        $this->assertDatabaseHas('roles', [
            'name' => RoleName::SuperAdmin->value,
            'guard_name' => 'web',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@cendekia.local',
        ]);

        $superAdminRole = Role::query()->where('name', RoleName::SuperAdmin->value)->firstOrFail();
        $adminRole = Role::query()->where('name', RoleName::Admin->value)->firstOrFail();
        $seededAdmin = User::query()->where('email', 'admin@cendekia.local')->firstOrFail();

        foreach (RbacRegistry::permissions() as $permission) {
            $this->assertTrue($superAdminRole->hasPermissionTo($permission));
            $this->assertTrue($adminRole->hasPermissionTo($permission));
        }

        $this->assertTrue($seededAdmin->hasRole(RoleName::SuperAdmin->value));
        $this->assertInstanceOf(StaffProfile::class, $seededAdmin->fresh('profileable')->profileable);
        $this->assertSame('STF-ADM-0001', $seededAdmin->profileable->employee_number);
        $this->assertSame('admin@cendekia.local', $seededAdmin->profileable->email);

        $this->assertGreaterThanOrEqual(5, StaffProfile::query()->count());
        $this->assertGreaterThanOrEqual(3, Teacher::query()->count());
        $this->assertGreaterThanOrEqual(2, Student::query()->count());
        $this->assertGreaterThanOrEqual(4, AcademicSubject::query()->count());
        $this->assertGreaterThanOrEqual(4, AcademicSchedule::query()->count());
        $this->assertGreaterThanOrEqual(2, AcademicEvent::query()->count());
        $this->assertGreaterThanOrEqual(2, AcademicAssignment::query()->count());
        $this->assertGreaterThanOrEqual(1, AcademicReportCard::query()->count());
        $this->assertGreaterThanOrEqual(10, MemberCard::query()->count());
        $this->assertDatabaseHas('teacher_types', [
            'code' => 'subject-teacher',
            'name' => 'Guru Mata Pelajaran',
        ]);
        $this->assertDatabaseHas('academic_years', [
            'name' => '2026/2027',
        ]);
        $this->assertDatabaseHas('student_tags', [
            'code' => 'beasiswa',
            'name' => 'Beasiswa',
        ]);
        $this->assertDatabaseHas('classrooms', [
            'code' => '10-ipa-1',
            'name' => '10 IPA 1',
        ]);
        $this->assertDatabaseHas('classroom_templates', [
            'code' => '10-ipa-1',
            'name' => '10 IPA 1',
        ]);
        $this->assertDatabaseHas('student_classroom_assignments', [
            'notes' => 'Sinkron dari StudentDummySeeder.',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('academic_subjects', [
            'code' => 'MTK',
            'name' => 'Matematika',
        ]);
        $this->assertDatabaseHas('academic_schedules', [
            'day_of_week' => 1,
            'room' => 'Ruang 10 IPA 1',
        ]);
        $this->assertDatabaseHas('academic_events', [
            'title' => 'Upacara dan Pembinaan Senin',
            'category' => 'activity',
        ]);
        $this->assertDatabaseHas('academic_assignments', [
            'title' => 'Latihan Persamaan Linear',
            'status' => 'assigned',
        ]);
        $this->assertDatabaseHas('academic_report_cards', [
            'term' => 'Semester 1',
            'status' => 'published',
        ]);
        $this->assertDatabaseHas('staff_profiles', [
            'employee_number' => 'STF-2026-0002',
            'email' => 'ahmad.fauzi@cendekia.local',
        ]);
        $this->assertDatabaseHas('teachers', [
            'employee_number' => 'GRU-2026-0001',
            'email' => 'muhammad.iqbal@cendekia.local',
        ]);
        $this->assertDatabaseHas('students', [
            'nis' => 'SIS-2026-0001',
            'full_name' => 'Alya Putri Ramadhani',
        ]);
        $this->assertDatabaseHas('member_cards', [
            'card_number' => '400082938481',
        ]);

        $studentCard = MemberCard::query()->where('card_number', '400082938481')->firstOrFail();
        $teacherCard = MemberCard::query()->where('card_number', '200082938481')->firstOrFail();
        $studentUser = User::query()->where('email', 'alya.putri@cendekia.local')->firstOrFail();
        $teacherUser = User::query()->where('email', 'muhammad.iqbal@cendekia.local')->firstOrFail();

        $this->assertTrue(Hash::check(env('SEED_MOBILE_PIN', '123456'), (string) $studentCard->pin_hash));
        $this->assertTrue(Hash::check(env('SEED_MOBILE_PIN', '123456'), (string) $teacherCard->pin_hash));
        $this->assertTrue($studentUser->hasRole(RoleName::Student->value));
        $this->assertTrue($teacherUser->hasRole(RoleName::Teacher->value));
    }
}
