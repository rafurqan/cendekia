<?php

namespace Tests\Feature\Academic;

use App\Enums\AcademicAttendanceScope;
use App\Enums\AcademicAttendanceStatus;
use App\Enums\AcademicEventCategory;
use App\Enums\AcademicWeekday;
use App\Enums\RoleName;
use App\Livewire\Academic\ActivityAttendanceIndex;
use App\Livewire\Academic\AssignmentIndex;
use App\Livewire\Academic\AttendanceEntry;
use App\Livewire\Academic\AttendanceIndex;
use App\Livewire\Academic\CalendarIndex;
use App\Livewire\Academic\ClassIndex;
use App\Livewire\Academic\Overview;
use App\Livewire\Academic\ReportCardIndex;
use App\Livewire\Academic\ScheduleIndex;
use App\Livewire\Academic\SubjectIndex;
use App\Livewire\Students\Schedule as StudentSchedule;
use App\Models\AcademicAttendance;
use App\Models\AcademicReportCard;
use App\Models\AcademicSchedule;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ClassroomTemplate;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\StaffInstitution;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\SubjectOffering;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\AcademicModuleSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffDummySeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentDummySeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Database\Seeders\TeacherDummySeeder;
use Database\Seeders\TeacherMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcademicModuleTest extends TestCase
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

    public function test_authorized_user_can_open_academic_pages(): void
    {
        $this->actingAs($this->admin)
            ->get(route('academic.index'))
            ->assertOk()
            ->assertSee('Ringkasan Akademik')
            ->assertSeeLivewire(Overview::class);

        $this->actingAs($this->admin)
            ->get(route('academic.classes.index'))
            ->assertOk()
            ->assertSee('Kelas')
            ->assertSeeLivewire(ClassIndex::class);

        $this->actingAs($this->admin)
            ->get(route('academic.subjects.index'))
            ->assertOk()
            ->assertSee('Mata Pelajaran')
            ->assertSeeLivewire(SubjectIndex::class);

        $this->actingAs($this->admin)
            ->get(route('academic.attendances.index'))
            ->assertRedirect(route('academic.attendances.students'));

        $this->actingAs($this->admin)
            ->get(route('academic.attendances.students'))
            ->assertOk()
            ->assertSee('Rekap Presensi Siswa')
            ->assertSeeLivewire(AttendanceIndex::class);

        $this->actingAs($this->admin)
            ->get(route('academic.attendances.staff'))
            ->assertOk()
            ->assertSee('Rekap Presensi Guru &amp; Staf', false)
            ->assertSeeLivewire(AttendanceIndex::class);

        $this->actingAs($this->admin)
            ->get(route('academic.attendances.subjects'))
            ->assertOk()
            ->assertSee('Rekap Guru Mapel')
            ->assertSeeLivewire(AttendanceIndex::class);

        $this->actingAs($this->admin)
            ->get(route('academic.attendances.entry'))
            ->assertOk()
            ->assertSee('Input Presensi')
            ->assertSeeLivewire(AttendanceEntry::class);

        $this->actingAs($this->admin)
            ->get(route('academic.schedules.index'))
            ->assertOk()
            ->assertSee('Jadwal Pelajaran')
            ->assertSeeLivewire(ScheduleIndex::class);

        $this->actingAs($this->admin)
            ->get(route('academic.activity-attendances.index'))
            ->assertOk()
            ->assertSee('Presensi Kegiatan')
            ->assertSeeLivewire(ActivityAttendanceIndex::class);

        $this->actingAs($this->admin)
            ->get(route('academic.assignments.index'))
            ->assertOk()
            ->assertSee('Tugas')
            ->assertSeeLivewire(AssignmentIndex::class);

        $this->actingAs($this->admin)
            ->get(route('academic.calendar.index'))
            ->assertOk()
            ->assertSee('Kalender Akademik')
            ->assertSeeLivewire(CalendarIndex::class);

        $this->actingAs($this->admin)
            ->get(route('academic.report-cards.index'))
            ->assertOk()
            ->assertSee('Rapor Siswa')
            ->assertSeeLivewire(ReportCardIndex::class);

        $student = Student::query()->where('nis', 'SIS-2026-0002')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('students.schedule.show', $student))
            ->assertOk()
            ->assertSee('Jadwal Siswa')
            ->assertSeeLivewire(StudentSchedule::class);
    }

    public function test_academic_attendance_submenus_open_dedicated_pages(): void
    {
        $this->actingAs($this->admin)
            ->get(route('academic.attendances.staff'))
            ->assertOk()
            ->assertSee('Rekap presensi harian guru dan staf untuk periode terpilih.');

        $this->actingAs($this->admin)
            ->get(route('academic.attendances.subjects'))
            ->assertOk()
            ->assertSee('Rekap sesi mengajar dan durasi per guru mata pelajaran.');

        $this->actingAs($this->admin)
            ->get(route('academic.attendances.entry', ['mode' => 'subjects']))
            ->assertOk()
            ->assertSee('Pilih jadwal mapel untuk mencatat sesi mengajar guru.');
    }

    public function test_academic_overview_shows_class_subject_and_teacher_attendance_summary(): void
    {
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $classroom = Classroom::query()
            ->with('institution')
            ->where('code', '10-ipa-1')
            ->where('academic_year_id', $academicYear->id)
            ->firstOrFail();
        $institution = $classroom->institution()->firstOrFail();
        $subject = AcademicSubject::query()->where('code', 'MTK')->firstOrFail();
        $teacher = Teacher::query()->firstOrFail();

        AcademicAttendance::query()->create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $classroom->id,
            'academic_subject_id' => $subject->id,
            'scope' => AcademicAttendanceScope::SubjectTeacher->value,
            'attendable_type' => $teacher->getMorphClass(),
            'attendable_id' => $teacher->id,
            'attendance_date' => now()->format('Y-m-d'),
            'status' => AcademicAttendanceStatus::Present->value,
            'minutes' => 90,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Overview::class)
            ->assertSee('2026/2027')
            ->assertSee('10 IPA 1')
            ->assertSee('Matematika')
            ->assertSee($teacher->full_name)
            ->assertSee('90 menit');
    }

    public function test_class_and_subject_pages_show_dedicated_data(): void
    {
        $template = ClassroomTemplate::query()->where('code', '10-ipa-1')->firstOrFail();
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $subject = AcademicSubject::query()->where('code', 'MTK')->firstOrFail();
        $sdInstitution = StaffInstitution::query()->where('code', 'school')->firstOrFail();

        AcademicSubject::query()->create([
            'institution_id' => $sdInstitution->id,
            'grade_level_id' => null,
            'major_id' => null,
            'code' => 'ZZZ-SD',
            'name' => 'Zoologi Lokal',
            'category' => 'MULOK',
            'weekly_hours' => 2,
            'sort_order' => 999,
            'is_active' => false,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ClassIndex::class)
            ->assertSee('Master kelas per instansi')
            ->assertSee($template->name)
            ->call('setTab', 'instances')
            ->assertSee($classroom->name)
            ->assertSee('2026/2027')
            ->assertSee('Atur Siswa')
            ->assertSee('Penempatan siswa per kelas tahun ajaran')
            ->assertSee('Atur Penempatan Siswa')
            ->assertSee('Atur siswa')
            ->assertSee('Tambah Jadwal');

        Livewire::test(SubjectIndex::class)
            ->assertSee('Daftar Mata Pelajaran')
            ->assertSee('Cari mata pelajaran')
            ->assertSee('Per halaman')
            ->assertSee('Tambah Mata Pelajaran')
            ->assertSee($subject->name)
            ->assertSee($subject->code)
            ->assertSeeInOrder(['Zoologi Lokal', 'SD Primanus', 'Bahasa Indonesia'])
            ->call('setTab', 'offerings')
            ->assertSee('Daftar Penawaran Mapel')
            ->assertSee('Kurikulum Merdeka')
            ->assertSee('JP/Minggu');
    }

    public function test_admin_can_create_academic_subject_from_subject_page(): void
    {
        $institution = StaffInstitution::query()->where('code', 'boarding-school')->firstOrFail();
        $gradeLevel = GradeLevel::query()->where('code', '10')->firstOrFail();
        $major = Major::query()->where('code', 'science')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(SubjectIndex::class)
            ->call('openCreateSubjectModal')
            ->set('subjectForm.institution_id', (string) $institution->id)
            ->set('subjectForm.grade_level_id', (string) $gradeLevel->id)
            ->set('subjectForm.major_id', (string) $major->id)
            ->set('subjectForm.code', 'eko')
            ->set('subjectForm.name', 'Ekonomi')
            ->set('subjectForm.weekly_hours', 3)
            ->set('subjectForm.sort_order', 9)
            ->call('saveSubject')
            ->assertHasNoErrors()
            ->assertSee('Mata pelajaran baru berhasil ditambahkan.');

        $this->assertDatabaseHas('academic_subjects', [
            'institution_id' => $institution->id,
            'grade_level_id' => $gradeLevel->id,
            'major_id' => $major->id,
            'code' => 'EKO',
            'name' => 'Ekonomi',
            'category' => 'WAJIB_NASIONAL',
            'weekly_hours' => 3,
            'sort_order' => 9,
            'is_active' => true,
        ]);
    }

    public function test_student_schedule_uses_subject_offering_teaching_assignment_and_schedule_entry_flow(): void
    {
        $student = Student::query()->where('nis', 'SIS-2026-0002')->firstOrFail();
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $subject = AcademicSubject::query()->where('code', 'MTK')->firstOrFail();

        $this->assertDatabaseHas('subject_offerings', [
            'subject_id' => $subject->id,
            'grade_level_id' => $classroom->grade_level_id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('teaching_assignments', [
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'academic_period_id' => $classroom->academic_period_id,
        ]);
        $this->assertDatabaseHas('schedule_entries', [
            'classroom_id' => $classroom->id,
            'academic_period_id' => $classroom->academic_period_id,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(StudentSchedule::class, ['student' => $student])
            ->assertSee('Jadwal Siswa')
            ->assertSee('10 IPA 1')
            ->assertSee('Matematika')
            ->assertSee('Muhammad Iqbal')
            ->assertSee('Ruang 10 IPA 1');

        $this->assertTrue(
            SubjectOffering::query()
                ->where('subject_id', $subject->id)
                ->where('curriculum_id', $classroom->academicPeriod->curriculum_id)
                ->exists(),
        );
    }

    public function test_attendance_page_separates_student_staff_and_subject_teacher_recaps(): void
    {
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $classroom = Classroom::query()
            ->with('institution')
            ->where('code', '10-ipa-1')
            ->where('academic_year_id', $academicYear->id)
            ->firstOrFail();
        $institution = $classroom->institution()->firstOrFail();
        $subject = AcademicSubject::query()->where('code', 'MTK')->firstOrFail();
        $student = Student::query()->where('classroom_id', $classroom->id)->firstOrFail();
        $staff = StaffProfile::query()->firstOrFail();
        $teacher = Teacher::query()->firstOrFail();

        AcademicAttendance::query()->create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $classroom->id,
            'scope' => AcademicAttendanceScope::DailyStudent->value,
            'attendable_type' => $student->getMorphClass(),
            'attendable_id' => $student->id,
            'attendance_date' => now()->format('Y-m-d'),
            'status' => AcademicAttendanceStatus::Present->value,
            'minutes' => 0,
        ]);

        AcademicAttendance::query()->create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'scope' => AcademicAttendanceScope::DailyStaff->value,
            'attendable_type' => $staff->getMorphClass(),
            'attendable_id' => $staff->id,
            'attendance_date' => now()->format('Y-m-d'),
            'status' => AcademicAttendanceStatus::Late->value,
            'minutes' => 0,
        ]);

        AcademicAttendance::query()->create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $classroom->id,
            'academic_subject_id' => $subject->id,
            'scope' => AcademicAttendanceScope::SubjectTeacher->value,
            'attendable_type' => $teacher->getMorphClass(),
            'attendable_id' => $teacher->id,
            'attendance_date' => now()->format('Y-m-d'),
            'status' => AcademicAttendanceStatus::Present->value,
            'minutes' => 120,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(AttendanceIndex::class, ['type' => 'students'])
            ->assertSee('Rekap Siswa')
            ->assertSee($student->full_name)
            ->assertSee('10 IPA 1');

        Livewire::test(AttendanceIndex::class, ['type' => 'staff'])
            ->assertSee('Rekap Guru &amp; Staf', false)
            ->assertSee($staff->full_name)
            ->assertSee('Staf');

        Livewire::test(AttendanceIndex::class, ['type' => 'subjects'])
            ->assertSee('Rekap Guru Mapel')
            ->assertSee($teacher->full_name)
            ->assertSee('Matematika')
            ->assertSee('120 menit');
    }

    public function test_schedule_page_shows_weekly_schedule_and_filters_by_day_and_teacher(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $subject = AcademicSubject::query()->where('code', 'MTK')->firstOrFail();
        $teacher = Teacher::query()->where('employee_number', 'GRU-2026-0001')->firstOrFail();

        $this->assertDatabaseHas('academic_schedules', [
            'classroom_id' => $classroom->id,
            'academic_subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => AcademicWeekday::Monday->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ScheduleIndex::class)
            ->assertSee('Daftar Jadwal Mingguan')
            ->assertSee('Cari jadwal')
            ->assertSee('10 IPA 1')
            ->assertSee('Matematika')
            ->assertSee($teacher->full_name)
            ->set('search', 'Matematika')
            ->assertSee('Matematika')
            ->assertDontSee('Bahasa Indonesia')
            ->set('search', '')
            ->set('dayFilter', (string) AcademicWeekday::Monday->value)
            ->assertSee('Senin')
            ->set('teacherFilter', $teacher->id)
            ->assertSee('Matematika')
            ->assertDontSee('Bahasa Indonesia');
    }

    public function test_remaining_ocr_academic_pages_show_dedicated_data(): void
    {
        $reportCard = AcademicReportCard::query()->with('student')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(CalendarIndex::class)
            ->assertSee('Upacara dan Pembinaan Senin')
            ->assertSee('Lapangan Sekolah')
            ->set('month', '09')
            ->set('categoryFilter', AcademicEventCategory::Exam->value)
            ->assertSee('Penilaian Tengah Semester')
            ->assertDontSee('Upacara dan Pembinaan Senin');

        Livewire::test(ActivityAttendanceIndex::class)
            ->assertSee('Upacara dan Pembinaan Senin')
            ->assertSee('Lapangan Sekolah')
            ->assertSee('Siswa dan guru');

        Livewire::test(AssignmentIndex::class)
            ->assertSee('Latihan Persamaan Linear')
            ->assertSee('Matematika')
            ->assertSee('Dibagikan');

        Livewire::test(ReportCardIndex::class)
            ->assertSee('Semester 1')
            ->assertSee($reportCard->student->full_name)
            ->assertSee('Diterbitkan');
    }

    public function test_staff_with_view_only_permission_cannot_open_attendance_entry(): void
    {
        $staffUser = User::factory()->create();
        $staffUser->syncRoles([RoleName::Staff->value]);

        $this->actingAs($staffUser)
            ->get(route('academic.attendances.entry'))
            ->assertForbidden();
    }

    public function test_admin_can_save_student_daily_attendance_from_entry_page(): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();
        $student = Student::query()->where('classroom_id', $classroom->id)->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(AttendanceEntry::class)
            ->set('classroomFilter', $classroom->id)
            ->set("statuses.student_{$student->id}", AcademicAttendanceStatus::Late->value)
            ->set("notes.student_{$student->id}", 'Datang setelah bel masuk.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('academic_attendances', [
            'scope' => AcademicAttendanceScope::DailyStudent->value,
            'attendable_type' => $student->getMorphClass(),
            'attendable_id' => $student->id,
            'classroom_id' => $classroom->id,
            'status' => AcademicAttendanceStatus::Late->value,
            'notes' => 'Datang setelah bel masuk.',
        ]);
    }

    public function test_admin_can_save_subject_teacher_attendance_from_schedule(): void
    {
        $schedule = AcademicSchedule::query()
            ->with(['teacher', 'subject', 'classroom'])
            ->whereNotNull('teacher_id')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->firstOrFail();
        $attendanceDate = now()->startOfWeek()->addDays($schedule->day_of_week->value - 1)->format('Y-m-d');

        $this->actingAs($this->admin);

        Livewire::test(AttendanceEntry::class)
            ->call('setMode', 'subjects')
            ->set('attendanceDate', $attendanceDate)
            ->set('scheduleFilter', $schedule->id)
            ->set("statuses.schedule_{$schedule->id}", AcademicAttendanceStatus::Present->value)
            ->set("minutes.schedule_{$schedule->id}", 85)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('academic_attendances', [
            'scope' => AcademicAttendanceScope::SubjectTeacher->value,
            'attendable_type' => $schedule->teacher->getMorphClass(),
            'attendable_id' => $schedule->teacher_id,
            'classroom_id' => $schedule->classroom_id,
            'academic_subject_id' => $schedule->academic_subject_id,
            'academic_schedule_id' => $schedule->id,
            'status' => AcademicAttendanceStatus::Present->value,
            'minutes' => 85,
        ]);
    }
}
