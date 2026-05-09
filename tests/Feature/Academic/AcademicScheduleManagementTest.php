<?php

namespace Tests\Feature\Academic;

use App\Enums\AcademicAttendanceScope;
use App\Enums\AcademicAttendanceStatus;
use App\Enums\AcademicWeekday;
use App\Enums\RoleName;
use App\Livewire\Academic\ScheduleIndex;
use App\Models\AcademicAttendance;
use App\Models\AcademicSchedule;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Teacher;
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

class AcademicScheduleManagementTest extends TestCase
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

    public function test_admin_can_create_and_update_schedule_from_schedule_page(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $teacherLanguage = Teacher::query()->where('employee_number', 'GRU-2026-0002')->firstOrFail();
        $teacherMath = Teacher::query()->where('employee_number', 'GRU-2026-0001')->firstOrFail();
        $subjectEnglish = AcademicSubject::query()->where('institution_id', $classroom->institution_id)->where('code', 'BIG')->firstOrFail();
        $subjectIndonesian = AcademicSubject::query()->where('institution_id', $classroom->institution_id)->where('code', 'BIN')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(ScheduleIndex::class)
            ->call('openScheduleConfigModal', $classroom->institution_id)
            ->assertSet('showScheduleConfigModal', true)
            ->set('scheduleConfigForm.lesson_start_time', '08:00')
            ->set('scheduleConfigForm.jp_duration_minutes', 30)
            ->set('scheduleConfigForm.jp_per_day_max', 10)
            ->set('scheduleConfigForm.breaks.0.start_time', '09:00')
            ->set('scheduleConfigForm.breaks.0.end_time', '09:15')
            ->set('scheduleConfigForm.breaks.1.start_time', '10:30')
            ->set('scheduleConfigForm.breaks.1.end_time', '10:45')
            ->call('saveScheduleConfig')
            ->assertHasNoErrors()
            ->assertSet('showScheduleConfigModal', false);

        $classroom->institution->refresh();
        $this->assertSame([
            ['start_time' => '09:00', 'end_time' => '09:15'],
            ['start_time' => '10:30', 'end_time' => '10:45'],
        ], $classroom->institution->lesson_breaks);

        Livewire::test(ScheduleIndex::class)
            ->call('openCreateScheduleModal')
            ->assertSet('showFormModal', true)
            ->set('scheduleForm.institution_id', $classroom->institution_id)
            ->set('scheduleForm.academic_year_id', $academicYear->id)
            ->set('scheduleForm.classroom_id', $classroom->id)
            ->set('scheduleForm.academic_subject_id', $subjectEnglish->id)
            ->set('scheduleForm.teacher_id', $teacherLanguage->id)
            ->set('scheduleForm.day_of_week', (string) AcademicWeekday::Thursday->value)
            ->set('scheduleForm.start_slot_number', 1)
            ->set('scheduleForm.jp_count', 2)
            ->set('scheduleForm.room', 'Ruang Multimedia')
            ->set('scheduleForm.notes', 'Sesi tambahan bahasa.')
            ->set('scheduleForm.sort_order', 55)
            ->set('scheduleForm.is_active', true)
            ->call('saveSchedule')
            ->assertHasNoErrors()
            ->assertSet('showFormModal', false);

        $schedule = AcademicSchedule::query()
            ->where('classroom_id', $classroom->id)
            ->where('day_of_week', AcademicWeekday::Thursday->value)
            ->where('start_time', '08:00:00')
            ->firstOrFail();

        Livewire::test(ScheduleIndex::class)
            ->call('openEditScheduleModal', $schedule->id)
            ->assertSet('showFormModal', true)
            ->set('scheduleForm.academic_subject_id', $subjectIndonesian->id)
            ->set('scheduleForm.teacher_id', $teacherMath->id)
            ->set('scheduleForm.day_of_week', (string) AcademicWeekday::Friday->value)
            ->set('scheduleForm.start_slot_number', 1)
            ->set('scheduleForm.jp_count', 3)
            ->set('scheduleForm.room', 'Ruang Literasi')
            ->set('scheduleForm.notes', 'Sesi diperbarui untuk jadwal tetap.')
            ->set('scheduleForm.sort_order', 65)
            ->call('saveSchedule')
            ->assertHasNoErrors()
            ->assertSet('showFormModal', false);

        $this->assertDatabaseHas('academic_schedules', [
            'id' => $schedule->id,
            'institution_id' => $classroom->institution_id,
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $classroom->id,
            'academic_subject_id' => $subjectIndonesian->id,
            'teacher_id' => $teacherMath->id,
            'day_of_week' => AcademicWeekday::Friday->value,
            'start_slot_number' => 1,
            'jp_count' => 3,
            'start_time' => '08:00:00',
            'end_time' => '09:45:00',
            'room' => 'Ruang Literasi',
            'notes' => 'Sesi diperbarui untuk jadwal tetap.',
            'sort_order' => 65,
        ]);
    }

    public function test_schedule_create_form_opens_from_classroom_year_context(): void
    {
        $classroom = Classroom::query()
            ->with(['institution', 'academicYear'])
            ->where('code', '10-ipa-1')
            ->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::withQueryParams([
            'institution' => $classroom->institution_id,
            'year' => $classroom->academic_year_id,
            'classroom' => $classroom->id,
            'create' => '1',
        ])
            ->test(ScheduleIndex::class)
            ->assertSet('showFormModal', true)
            ->assertSet('openCreateForm', false)
            ->assertSet('scheduleForm.institution_id', (string) $classroom->institution_id)
            ->assertSet('scheduleForm.academic_year_id', (string) $classroom->academic_year_id)
            ->assertSet('scheduleForm.classroom_id', (string) $classroom->id)
            ->assertSee('Konteks aktif: '.$classroom->name)
            ->assertSee('Mata Pelajaran');
    }

    public function test_schedule_form_populates_subject_and_teacher_options_after_classroom_is_selected(): void
    {
        $classroom = Classroom::query()
            ->with(['institution', 'academicYear'])
            ->where('code', '10-ipa-1')
            ->firstOrFail();
        $subject = AcademicSubject::query()
            ->where('institution_id', $classroom->institution_id)
            ->where('code', 'MTK')
            ->firstOrFail();
        $teacher = Teacher::query()
            ->where('institution_id', $classroom->institution_id)
            ->where('employee_number', 'GRU-2026-0001')
            ->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(ScheduleIndex::class)
            ->call('openCreateScheduleModal')
            ->assertSet('showFormModal', true)
            ->assertSee($classroom->name)
            ->set('scheduleForm.classroom_id', $classroom->id)
            ->assertSet('scheduleForm.institution_id', (string) $classroom->institution_id)
            ->assertSet('scheduleForm.academic_year_id', (string) $classroom->academic_year_id)
            ->assertSee($subject->name)
            ->assertSee($teacher->full_name);
    }

    public function test_used_schedule_can_be_deactivated_but_not_deleted(): void
    {
        $schedule = AcademicSchedule::query()
            ->with('teacher')
            ->whereNotNull('teacher_id')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->firstOrFail();

        AcademicAttendance::query()->create([
            'institution_id' => $schedule->institution_id,
            'academic_year_id' => $schedule->academic_year_id,
            'classroom_id' => $schedule->classroom_id,
            'academic_subject_id' => $schedule->academic_subject_id,
            'academic_schedule_id' => $schedule->id,
            'scope' => AcademicAttendanceScope::SubjectTeacher->value,
            'attendable_type' => $schedule->teacher->getMorphClass(),
            'attendable_id' => $schedule->teacher_id,
            'attendance_date' => '2026-07-21',
            'status' => AcademicAttendanceStatus::Present->value,
            'minutes' => 90,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ScheduleIndex::class)
            ->call('toggleScheduleStatus', $schedule->id)
            ->assertHasNoErrors()
            ->assertSet('bannerStyle', 'success');

        $this->assertDatabaseHas('academic_schedules', [
            'id' => $schedule->id,
            'is_active' => false,
        ]);

        Livewire::test(ScheduleIndex::class)
            ->call('confirmDeleteSchedule', $schedule->id)
            ->assertSet('showDeleteModal', true)
            ->call('deleteSchedule')
            ->assertHasErrors(['scheduleDelete']);
    }

    public function test_unused_schedule_can_be_deleted(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $teacher = Teacher::query()->where('employee_number', 'GRU-2026-0002')->firstOrFail();
        $subject = AcademicSubject::query()->where('institution_id', $classroom->institution_id)->where('code', 'BIG')->firstOrFail();

        $schedule = AcademicSchedule::query()->create([
            'institution_id' => $classroom->institution_id,
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $classroom->id,
            'academic_subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => AcademicWeekday::Saturday->value,
            'start_time' => '07:00',
            'end_time' => '08:30',
            'room' => 'Ruang Kreatif',
            'notes' => 'Belum dipakai di operasional.',
            'sort_order' => 80,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ScheduleIndex::class)
            ->call('confirmDeleteSchedule', $schedule->id)
            ->assertSet('showDeleteModal', true)
            ->call('deleteSchedule')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('academic_schedules', [
            'id' => $schedule->id,
        ]);
    }
}
