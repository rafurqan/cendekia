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
use App\Models\Teacher;
use Illuminate\Database\Seeder;

class AcademicModuleSeeder extends Seeder
{
    public function run(): void
    {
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

        $this->seedSchedules($institution?->id);
        $this->seedRemainingFoundation($institution?->id);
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
                'weekly_hours' => 3,
                'sort_order' => 40,
                'is_active' => true,
            ],
        ];
    }

    protected function seedSchedules(?string $institutionId): void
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
            AcademicSchedule::query()->updateOrCreate(
                [
                    'academic_year_id' => $schedule['academic_year_id'],
                    'classroom_id' => $schedule['classroom_id'],
                    'day_of_week' => $schedule['day_of_week'],
                    'start_time' => $schedule['start_time'],
                    'academic_subject_id' => $schedule['academic_subject_id'],
                ],
                $schedule,
            );
        }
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
                'start_time' => '08:45',
                'end_time' => '10:15',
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
                'start_time' => '10:30',
                'end_time' => '12:00',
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
