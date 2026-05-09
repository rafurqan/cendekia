<?php

namespace Tests\Feature\Academic;

use App\Enums\AcademicWeekday;
use App\Enums\RoleName;
use App\Livewire\Academic\AcademicYearIndex;
use App\Models\AcademicPeriod;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\HomeroomAssignment;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TeachingAssignmentTeacher;
use App\Models\User;
use App\Services\AcademicPlanningService;
use App\Services\AcademicScheduleManagementService;
use App\Services\ClassPromotionService;
use Database\Seeders\AcademicModuleSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffDummySeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentDummySeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Database\Seeders\TeacherDummySeeder;
use Database\Seeders\TeacherMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AcademicPrdFlowTest extends TestCase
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
        $this->seed(StaffDummySeeder::class);
        $this->seed(TeacherDummySeeder::class);
        $this->seed(StudentDummySeeder::class);
        $this->seed(AcademicModuleSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_homeroom_and_lead_replacement_are_append_only(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $teacherLanguage = Teacher::query()->where('employee_number', 'GRU-2026-0002')->firstOrFail();
        $teacherMath = Teacher::query()->where('employee_number', 'GRU-2026-0001')->firstOrFail();
        $assignment = TeachingAssignment::query()
            ->where('classroom_id', $classroom->id)
            ->whereHas('subject', fn ($query) => $query->where('code', 'MTK'))
            ->firstOrFail();

        $planning = app(AcademicPlanningService::class);
        $planning->assignHomeroom($classroom, $teacherMath->id, 'PRIMARY', '2026-08-01', 'Pergantian wali kelas.');
        $planning->assignTeachingTeacher($assignment, $teacherLanguage->id, 'LEAD', '2026-08-01');

        $this->assertSame(1, HomeroomAssignment::query()
            ->where('classroom_id', $classroom->id)
            ->where('role', 'PRIMARY')
            ->where('status', 'ACTIVE')
            ->count());
        $this->assertDatabaseHas('homeroom_assignments', [
            'classroom_id' => $classroom->id,
            'teacher_id' => $teacherLanguage->id,
            'status' => 'REPLACED',
        ]);

        $this->assertSame(1, TeachingAssignmentTeacher::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->where('role', 'LEAD')
            ->where('status', 'ACTIVE')
            ->count());
        $this->assertDatabaseHas('teaching_assignment_teachers', [
            'teaching_assignment_id' => $assignment->id,
            'teacher_id' => $teacherMath->id,
            'role' => 'LEAD',
            'status' => 'ENDED',
        ]);
    }

    public function test_schedule_entry_conflicts_and_api_schedule_contracts_are_enforced(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $otherClassroom = Classroom::query()->where('code', '10-ips-1')->firstOrFail();
        $subject = AcademicSubject::query()->where('institution_id', $classroom->institution_id)->where('code', 'BIG')->firstOrFail();
        $teacher = Teacher::query()->where('employee_number', 'GRU-2026-0002')->firstOrFail();
        $student = Student::query()->where('classroom_id', $classroom->id)->firstOrFail();

        try {
            app(AcademicScheduleManagementService::class)->save([
                'classroom_id' => $otherClassroom->id,
                'academic_subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'day_of_week' => AcademicWeekday::Monday->value,
                'start_time' => '07:00',
                'end_time' => '08:30',
                'room' => 'Ruang 10 IPA 1',
                'notes' => null,
                'sort_order' => 90,
                'is_active' => true,
            ]);

            $this->fail('Room conflict should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('scheduleForm.room', $exception->errors());
        }

        $this->withToken($this->admin->createToken('academic-prd-schedule-test')->plainTextToken)
            ->getJson("/api/v1/students/{$student->id}/schedule?period_id={$classroom->academic_period_id}")
            ->assertOk()
            ->assertJsonFragment(['name' => 'Matematika']);
    }

    public function test_class_promotion_preview_and_commit_are_idempotent(): void
    {
        $sourceClassroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $targetClassroom = Classroom::query()->where('code', '11-ipa-1')->firstOrFail();
        $sourcePeriod = AcademicPeriod::query()->findOrFail($sourceClassroom->academic_period_id);
        $targetPeriod = AcademicPeriod::query()->findOrFail($targetClassroom->academic_period_id);
        $service = app(ClassPromotionService::class);

        $preview = $service->preview($sourcePeriod->id, $targetPeriod->id);

        $this->assertNotEmpty($preview);
        $this->assertContains($targetClassroom->id, $preview->pluck('target_classroom_id'));

        $service->commit($sourcePeriod->id, $targetPeriod->id);
        $service->commit($sourcePeriod->id, $targetPeriod->id);

        $sourceEnrollmentIds = $preview->pluck('source_enrollment_id');

        $this->assertSame(
            $sourceEnrollmentIds->count(),
            StudentClassroomAssignment::query()
                ->whereIn('previous_enrollment_id', $sourceEnrollmentIds)
                ->where('academic_period_id', $targetPeriod->id)
                ->count(),
        );
    }

    public function test_class_promotion_rejects_invalid_decision(): void
    {
        $sourceClassroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $targetClassroom = Classroom::query()->where('code', '11-ipa-1')->firstOrFail();
        $sourcePeriod = AcademicPeriod::query()->findOrFail($sourceClassroom->academic_period_id);
        $targetPeriod = AcademicPeriod::query()->findOrFail($targetClassroom->academic_period_id);
        $preview = app(ClassPromotionService::class)->preview($sourcePeriod->id, $targetPeriod->id);

        $this->expectException(ValidationException::class);

        app(ClassPromotionService::class)->commit($sourcePeriod->id, $targetPeriod->id, [
            $preview->first()['source_enrollment_id'] => [
                'decision' => 'PINDAH_TANPA_RULE',
                'target_classroom_id' => $targetClassroom->id,
            ],
        ]);
    }

    public function test_prd_academic_pages_are_available(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $teacher = Teacher::query()->where('employee_number', 'GRU-2026-0001')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('academic.years.index'))
            ->assertOk()
            ->assertSee('Tahun Ajaran');

        $this->actingAs($this->admin)
            ->get(route('academic.teaching-assignments.index'))
            ->assertOk()
            ->assertSee('Penugasan Guru');

        $this->actingAs($this->admin)
            ->get(route('academic.class-promotions.index'))
            ->assertOk()
            ->assertSee('Promosi Kelas');

        $this->actingAs($this->admin)
            ->get(route('academic.classes.show', $classroom))
            ->assertOk()
            ->assertSee('Detail Kelas');

        $this->actingAs($this->admin)
            ->get(route('teachers.schedule.show', $teacher))
            ->assertOk()
            ->assertSee('Jadwal Guru');
    }

    public function test_academic_year_list_shows_single_global_year_record_and_allows_multiple_active_preparation_years(): void
    {
        $institution = StaffInstitution::query()->where('code', 'boarding-school')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(AcademicYearIndex::class)
            ->assertSet('institutionFilter', '')
            ->assertSee('2026/2027')
            ->assertSee('2027/2028')
            ->call('openCreateYearModal')
            ->assertSet('showYearFormModal', true)
            ->set('yearForm.institution_id', $institution->id)
            ->set('yearForm.name', '2028/2029')
            ->set('yearForm.start_date', '2028-07-01')
            ->set('yearForm.end_date', '2029-06-30')
            ->set('yearForm.is_active', true)
            ->call('saveYear')
            ->assertHasNoErrors()
            ->assertSet('showYearFormModal', false)
            ->call('openCreateYearModal')
            ->set('yearForm.institution_id', $institution->id)
            ->set('yearForm.name', '2029/2030')
            ->set('yearForm.start_date', '2029-07-01')
            ->set('yearForm.end_date', '2030-06-30')
            ->set('yearForm.is_active', true)
            ->call('saveYear')
            ->assertHasNoErrors();

        $year = AcademicYear::query()
            ->where('name', '2028/2029')
            ->firstOrFail();

        $this->assertTrue($year->is_active);
        $this->assertNull($year->institution_id);
        $this->assertSame(1, AcademicYear::query()
            ->where('name', '2028/2029')
            ->count());
        $this->assertGreaterThanOrEqual(3, AcademicYear::query()
            ->whereIn('name', ['2026/2027', '2028/2029', '2029/2030'])
            ->where('is_active', true)
            ->count());
        $this->assertDatabaseHas('academic_years', [
            'name' => '2029/2030',
            'is_active' => true,
        ]);
        $this->assertSame(2, $year->academicTerms()->count());
        $this->assertSame(2, $year->academicPeriods()
            ->where('institution_id', $institution->id)
            ->count());

        $institution->update(['terms_per_year' => 4]);
        app(AcademicPlanningService::class)->ensureAcademicPeriods($institution, $year);

        $this->assertSame(['Ganjil', 'Genap'], $year->academicTerms()
            ->orderBy('sequence')
            ->pluck('name')
            ->all());
        $this->assertSame(2, $year->academicTerms()->count());
    }

    public function test_academic_year_delete_is_available_but_guarded_by_active_status_and_usage(): void
    {
        $institution = StaffInstitution::query()->where('code', 'boarding-school')->firstOrFail();
        $activeYear = AcademicYear::query()->where('is_active', true)->firstOrFail();
        $unusedYear = AcademicYear::query()->create([
            'institution_id' => null,
            'name' => '2030/2031',
            'start_date' => '2030-07-01',
            'end_date' => '2031-06-30',
            'is_active' => false,
        ]);

        app(AcademicPlanningService::class)->ensureAcademicPeriods($institution, $unusedYear);

        $this->actingAs($this->admin);

        Livewire::test(AcademicYearIndex::class)
            ->call('confirmDeleteYear', $activeYear->id)
            ->assertSet('showYearDeleteModal', true)
            ->call('deleteYear')
            ->assertHasErrors(['yearDelete']);

        Livewire::test(AcademicYearIndex::class)
            ->call('confirmDeleteYear', $unusedYear->id)
            ->assertSet('showYearDeleteModal', true)
            ->call('deleteYear')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('academic_years', [
            'id' => $unusedYear->id,
        ]);
    }
}
