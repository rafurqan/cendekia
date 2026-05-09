<?php

namespace Database\Seeders;

use App\Enums\AcademicAssignmentStatus;
use App\Enums\AcademicAttendanceScope;
use App\Enums\AcademicAttendanceStatus;
use App\Enums\AcademicEventCategory;
use App\Enums\AcademicReportStatus;
use App\Enums\AcademicWeekday;
use App\Models\AcademicAssignment;
use App\Models\AcademicAttendance;
use App\Models\AcademicEvent;
use App\Models\AcademicReportCard;
use App\Models\AcademicSchedule;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\AcademicPlanningService;
use Illuminate\Database\Seeder;

class AcademicModuleSeeder extends Seeder
{
    public function run(): void
    {
        $planning = app(AcademicPlanningService::class);
        $this->seedCurriculumAndPeriods($planning);
        $this->syncClassroomPeriods($planning);
        $this->syncStudentEnrollmentPeriods();

        $classroom = Classroom::query()
            ->where('code', '10-ipa-1')
            ->whereHas('institution', fn ($query) => $query->where('code', 'boarding-school'))
            ->first();
        $institution = $classroom?->institution ?? StaffInstitution::query()->where('code', 'boarding-school')->first();
        $gradeLevel = GradeLevel::query()->where('code', '10')->first();
        $scienceMajor = Major::query()->where('code', 'science')->first();

        foreach ($this->subjects($institution?->id, $gradeLevel?->id, $scienceMajor?->id) as $subject) {
            AcademicSubject::query()->updateOrCreate(
                [
                    'institution_id' => $subject['institution_id'],
                    'code' => $subject['code'],
                ],
                $subject,
            );
        }

        $this->seedOfferingsAndTeachingAssignments($planning);
        $this->seedSchedules($institution?->id, $planning);
        $this->seedHomerooms($planning);
        $this->seedRemainingFoundation($institution?->id);
    }

    protected function seedCurriculumAndPeriods(AcademicPlanningService $planning): void
    {
        $curriculum = $planning->ensureDefaultCurriculums();

        $settings = [
            'school' => [
                'level' => 'SD',
                'has_majors' => false,
                'jp_duration_minutes' => 35,
                'lesson_start_time' => '07:00:00',
                'lesson_breaks' => [
                    ['start_time' => '09:20', 'end_time' => '09:40'],
                    ['start_time' => '11:25', 'end_time' => '12:00'],
                ],
                'jp_per_day_max' => 8,
            ],
            'madrasah' => [
                'level' => 'SMP',
                'has_majors' => false,
                'jp_duration_minutes' => 40,
                'lesson_start_time' => '07:00:00',
                'lesson_breaks' => [
                    ['start_time' => '09:00', 'end_time' => '09:20'],
                    ['start_time' => '11:20', 'end_time' => '12:00'],
                ],
                'jp_per_day_max' => 9,
            ],
            'boarding-school' => [
                'level' => 'SMA',
                'has_majors' => true,
                'jp_duration_minutes' => 45,
                'lesson_start_time' => '07:00:00',
                'lesson_breaks' => [
                    ['start_time' => '08:30', 'end_time' => '08:45'],
                    ['start_time' => '11:45', 'end_time' => '12:30'],
                ],
                'jp_per_day_max' => 10,
            ],
        ];

        StaffInstitution::query()->get()->each(function (StaffInstitution $institution) use ($planning, $curriculum, $settings): void {
            $planning->configureInstitution($institution, [
                ...($settings[$institution->code] ?? []),
                'academic_term_mode' => 'SEMESTER',
                'terms_per_year' => 2,
                'default_curriculum_id' => $curriculum->id,
                'school_days' => ['MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'],
            ]);

            $planning->ensureAcademicPeriodsForInstitution($institution);
        });
    }

    protected function syncClassroomPeriods(AcademicPlanningService $planning): void
    {
        Classroom::query()
            ->with(['institution', 'academicYear'])
            ->get()
            ->each(fn (Classroom $classroom) => $planning->ensureClassroomPeriod($classroom));
    }

    protected function syncStudentEnrollmentPeriods(): void
    {
        StudentClassroomAssignment::query()
            ->with('classroom')
            ->get()
            ->each(function (StudentClassroomAssignment $assignment): void {
                $periodId = $assignment->classroom?->academic_period_id;

                if (! $periodId) {
                    return;
                }

                $assignment->update([
                    'academic_period_id' => $periodId,
                    'status' => 'ACTIVE',
                    'enrolled_at' => $assignment->started_at?->startOfDay(),
                    'ended_at_time' => $assignment->ended_at?->endOfDay(),
                    'source' => 'MANUAL',
                    'is_active' => true,
                ]);
            });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function subjects(?string $institutionId, ?string $gradeLevelId, ?string $scienceMajorId): array
    {
        return [
            [
                'institution_id' => $institutionId,
                'grade_level_id' => null,
                'major_id' => null,
                'code' => 'BIN',
                'name' => 'Bahasa Indonesia',
                'category' => 'WAJIB_NASIONAL',
                'description' => 'Bahasa Indonesia sebagai mapel wajib nasional.',
                'weekly_hours' => 4,
                'sort_order' => 10,
                'is_active' => true,
            ],
            [
                'institution_id' => $institutionId,
                'grade_level_id' => null,
                'major_id' => null,
                'code' => 'MTK',
                'name' => 'Matematika',
                'category' => 'WAJIB_NASIONAL',
                'description' => 'Matematika sebagai mapel wajib nasional.',
                'weekly_hours' => 5,
                'sort_order' => 20,
                'is_active' => true,
            ],
            [
                'institution_id' => $institutionId,
                'grade_level_id' => $gradeLevelId,
                'major_id' => $scienceMajorId,
                'code' => 'IPA',
                'name' => 'Ilmu Pengetahuan Alam',
                'category' => 'WAJIB_PEMINATAN',
                'description' => 'Mapel peminatan IPA untuk kelas sains.',
                'weekly_hours' => 5,
                'sort_order' => 30,
                'is_active' => true,
            ],
            [
                'institution_id' => $institutionId,
                'grade_level_id' => null,
                'major_id' => null,
                'code' => 'BIG',
                'name' => 'Bahasa Inggris',
                'category' => 'WAJIB_NASIONAL',
                'description' => 'Bahasa Inggris sebagai mapel wajib sekolah.',
                'weekly_hours' => 3,
                'sort_order' => 40,
                'is_active' => true,
            ],
        ];
    }

    protected function seedOfferingsAndTeachingAssignments(AcademicPlanningService $planning): void
    {
        Classroom::query()
            ->with(['institution', 'academicYear', 'gradeLevel', 'major'])
            ->get()
            ->each(function (Classroom $classroom) use ($planning): void {
                $subjects = AcademicSubject::query()
                    ->where('institution_id', $classroom->institution_id)
                    ->where(function ($query) use ($classroom): void {
                        $query->whereNull('grade_level_id')->orWhere('grade_level_id', $classroom->grade_level_id);
                    })
                    ->where(function ($query) use ($classroom): void {
                        $query->whereNull('major_id')->orWhere('major_id', $classroom->major_id);
                    })
                    ->where('is_active', true)
                    ->get();

                foreach ($subjects as $subject) {
                    $offering = $planning->ensureSubjectOffering($subject, $classroom);
                    $planning->ensureTeachingAssignment($classroom, $subject, $offering);
                }
            });
    }

    protected function seedSchedules(?string $institutionId, AcademicPlanningService $planning): void
    {
        $references = [
            'academic_year_id' => AcademicYear::query()->where('name', '2026/2027')->value('id'),
            'classroom_id' => Classroom::query()
                ->where('institution_id', $institutionId)
                ->where('academic_year_id', AcademicYear::query()->where('name', '2026/2027')->value('id'))
                ->where('code', '10-ipa-1')
                ->value('id'),
            'teacher_math_id' => Teacher::query()->where('employee_number', 'GRU-2026-0001')->value('id'),
            'teacher_language_id' => Teacher::query()->where('employee_number', 'GRU-2026-0002')->value('id'),
            'subject_mtk_id' => AcademicSubject::query()->where('institution_id', $institutionId)->where('code', 'MTK')->value('id'),
            'subject_bin_id' => AcademicSubject::query()->where('institution_id', $institutionId)->where('code', 'BIN')->value('id'),
            'subject_ipa_id' => AcademicSubject::query()->where('institution_id', $institutionId)->where('code', 'IPA')->value('id'),
            'subject_big_id' => AcademicSubject::query()->where('institution_id', $institutionId)->where('code', 'BIG')->value('id'),
        ];

        if (collect($references)->contains(null)) {
            return;
        }

        foreach ($this->schedules($institutionId, $references) as $schedule) {
            $legacySchedule = AcademicSchedule::query()->updateOrCreate(
                [
                    'academic_year_id' => $schedule['academic_year_id'],
                    'classroom_id' => $schedule['classroom_id'],
                    'day_of_week' => $schedule['day_of_week'],
                    'start_time' => $schedule['start_time'],
                    'academic_subject_id' => $schedule['academic_subject_id'],
                ],
                $schedule,
            );

            $planning->syncScheduleEntryFromLegacy($legacySchedule);
        }

        $mathAssignment = TeachingAssignment::query()
            ->where('classroom_id', $references['classroom_id'])
            ->where('subject_id', $references['subject_mtk_id'])
            ->first();

        if ($mathAssignment) {
            $planning->assignTeachingTeacher(
                assignment: $mathAssignment,
                teacherId: $references['teacher_language_id'],
                role: 'CO_TEACHER',
                startDate: '2026-07-01',
                weeklyJpShare: 1,
            );
        }
    }

    protected function seedHomerooms(AcademicPlanningService $planning): void
    {
        $classroom = Classroom::query()->where('code', '10-ipa-1')->first();
        $teacher = Teacher::query()->where('employee_number', 'GRU-2026-0002')->first();

        if (! $classroom || ! $teacher) {
            return;
        }

        $planning->assignHomeroom(
            classroom: $classroom,
            teacherId: $teacher->id,
            role: 'PRIMARY',
            startDate: $classroom->academicPeriod?->start_date?->toDateString() ?? '2026-07-01',
            notes: 'Wali kelas utama dari seeder akademik.',
        );
    }

    protected function seedRemainingFoundation(?string $institutionId): void
    {
        $references = [
            'academic_year_id' => AcademicYear::query()->where('name', '2026/2027')->value('id'),
            'classroom_id' => Classroom::query()
                ->where('institution_id', $institutionId)
                ->where('academic_year_id', AcademicYear::query()->where('name', '2026/2027')->value('id'))
                ->where('code', '10-ipa-1')
                ->value('id'),
            'teacher_math_id' => Teacher::query()->where('employee_number', 'GRU-2026-0001')->value('id'),
            'teacher_language_id' => Teacher::query()->where('employee_number', 'GRU-2026-0002')->value('id'),
            'subject_mtk_id' => AcademicSubject::query()->where('institution_id', $institutionId)->where('code', 'MTK')->value('id'),
            'subject_bin_id' => AcademicSubject::query()->where('institution_id', $institutionId)->where('code', 'BIN')->value('id'),
        ];

        if (collect($references)->contains(null)) {
            return;
        }

        $event = AcademicEvent::query()->updateOrCreate(
            [
                'academic_year_id' => $references['academic_year_id'],
                'title' => 'Upacara dan Pembinaan Senin',
                'starts_at' => '2026-07-20 07:00:00',
            ],
            [
                'institution_id' => $institutionId,
                'category' => AcademicEventCategory::Activity->value,
                'ends_at' => '2026-07-20 08:00:00',
                'location' => 'Lapangan Sekolah',
                'audience' => 'Siswa dan guru',
                'description' => 'Kegiatan rutin awal pekan.',
                'sort_order' => 10,
                'is_active' => true,
            ],
        );

        AcademicEvent::query()->updateOrCreate(
            [
                'academic_year_id' => $references['academic_year_id'],
                'title' => 'Penilaian Tengah Semester',
                'starts_at' => '2026-09-14 07:00:00',
            ],
            [
                'institution_id' => $institutionId,
                'category' => AcademicEventCategory::Exam->value,
                'ends_at' => '2026-09-19 12:00:00',
                'location' => 'Ruang Kelas',
                'audience' => 'Siswa',
                'description' => 'Jadwal ujian tengah semester.',
                'sort_order' => 20,
                'is_active' => true,
            ],
        );

        foreach ($this->assignments($institutionId, $references) as $assignment) {
            AcademicAssignment::query()->updateOrCreate(
                [
                    'academic_year_id' => $assignment['academic_year_id'],
                    'classroom_id' => $assignment['classroom_id'],
                    'academic_subject_id' => $assignment['academic_subject_id'],
                    'title' => $assignment['title'],
                ],
                $assignment,
            );
        }

        $students = Student::query()
            ->where('classroom_id', $references['classroom_id'])
            ->orderBy('full_name')
            ->limit(3)
            ->get();

        foreach ($students as $index => $student) {
            AcademicAttendance::query()->updateOrCreate(
                [
                    'scope' => AcademicAttendanceScope::ActivityStudent->value,
                    'academic_event_id' => $event->id,
                    'attendable_type' => $student->getMorphClass(),
                    'attendable_id' => $student->id,
                    'attendance_date' => '2026-07-20',
                ],
                [
                    'institution_id' => $student->institution_id,
                    'academic_year_id' => $student->academic_year_id,
                    'classroom_id' => $student->classroom_id,
                    'status' => $index === 0 ? AcademicAttendanceStatus::Present->value : AcademicAttendanceStatus::Late->value,
                    'minutes' => 0,
                    'notes' => $index === 0 ? null : 'Datang setelah kegiatan dimulai.',
                ],
            );

            AcademicReportCard::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_year_id' => $references['academic_year_id'],
                    'term' => 'Semester 1',
                ],
                [
                    'institution_id' => $student->institution_id,
                    'classroom_id' => $student->classroom_id,
                    'homeroom_teacher_id' => $references['teacher_language_id'],
                    'status' => $index === 0 ? AcademicReportStatus::Published->value : AcademicReportStatus::Reviewed->value,
                    'average_score' => 86 - $index,
                    'attendance_summary' => [
                        'present' => 18 - $index,
                        'late' => $index,
                        'sick' => 0,
                        'permit' => 1,
                        'absent' => 0,
                    ],
                    'notes' => 'Fondasi rapor akademik awal.',
                    'published_at' => $index === 0 ? '2026-12-20 09:00:00' : null,
                ],
            );
        }
    }

    /**
     * @param  array<string, string>  $references
     * @return array<int, array<string, mixed>>
     */
    protected function schedules(?string $institutionId, array $references): array
    {
        return [
            [
                'institution_id' => $institutionId,
                'academic_year_id' => $references['academic_year_id'],
                'classroom_id' => $references['classroom_id'],
                'academic_subject_id' => $references['subject_mtk_id'],
                'teacher_id' => $references['teacher_math_id'],
                'day_of_week' => AcademicWeekday::Monday->value,
                'start_slot_number' => 1,
                'jp_count' => 2,
                'start_time' => '07:00',
                'end_time' => '08:30',
                'room' => 'Ruang 10 IPA 1',
                'notes' => 'Sesi reguler kelas.',
                'sort_order' => 10,
                'is_active' => true,
            ],
            [
                'institution_id' => $institutionId,
                'academic_year_id' => $references['academic_year_id'],
                'classroom_id' => $references['classroom_id'],
                'academic_subject_id' => $references['subject_bin_id'],
                'teacher_id' => $references['teacher_language_id'],
                'day_of_week' => AcademicWeekday::Monday->value,
                'start_slot_number' => 3,
                'jp_count' => 2,
                'start_time' => '08:30',
                'end_time' => '10:00',
                'room' => 'Ruang 10 IPA 1',
                'notes' => 'Sesi reguler kelas.',
                'sort_order' => 20,
                'is_active' => true,
            ],
            [
                'institution_id' => $institutionId,
                'academic_year_id' => $references['academic_year_id'],
                'classroom_id' => $references['classroom_id'],
                'academic_subject_id' => $references['subject_ipa_id'],
                'teacher_id' => $references['teacher_math_id'],
                'day_of_week' => AcademicWeekday::Tuesday->value,
                'start_slot_number' => 1,
                'jp_count' => 2,
                'start_time' => '07:00',
                'end_time' => '08:30',
                'room' => 'Laboratorium IPA',
                'notes' => 'Sesi reguler kelas.',
                'sort_order' => 30,
                'is_active' => true,
            ],
            [
                'institution_id' => $institutionId,
                'academic_year_id' => $references['academic_year_id'],
                'classroom_id' => $references['classroom_id'],
                'academic_subject_id' => $references['subject_big_id'],
                'teacher_id' => $references['teacher_language_id'],
                'day_of_week' => AcademicWeekday::Wednesday->value,
                'start_slot_number' => 5,
                'jp_count' => 2,
                'start_time' => '10:00',
                'end_time' => '11:30',
                'room' => 'Ruang Bahasa',
                'notes' => 'Sesi reguler kelas.',
                'sort_order' => 40,
                'is_active' => true,
            ],
        ];
    }

    /**
     * @param  array<string, string>  $references
     * @return array<int, array<string, mixed>>
     */
    protected function assignments(?string $institutionId, array $references): array
    {
        return [
            [
                'institution_id' => $institutionId,
                'academic_year_id' => $references['academic_year_id'],
                'classroom_id' => $references['classroom_id'],
                'academic_subject_id' => $references['subject_mtk_id'],
                'teacher_id' => $references['teacher_math_id'],
                'title' => 'Latihan Persamaan Linear',
                'assigned_at' => '2026-07-21',
                'due_at' => '2026-07-28 23:59:00',
                'status' => AcademicAssignmentStatus::Assigned->value,
                'max_score' => 100,
                'submission_count' => 24,
                'notes' => 'Tugas latihan Bab 1.',
                'is_active' => true,
            ],
            [
                'institution_id' => $institutionId,
                'academic_year_id' => $references['academic_year_id'],
                'classroom_id' => $references['classroom_id'],
                'academic_subject_id' => $references['subject_bin_id'],
                'teacher_id' => $references['teacher_language_id'],
                'title' => 'Analisis Teks Eksposisi',
                'assigned_at' => '2026-07-22',
                'due_at' => '2026-07-29 23:59:00',
                'status' => AcademicAssignmentStatus::Reviewing->value,
                'max_score' => 100,
                'submission_count' => 22,
                'notes' => 'Dikumpulkan melalui kelas.',
                'is_active' => true,
            ],
        ];
    }
}
