<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\AcademicSchedule;
use App\Models\AcademicSubject;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Curriculum;
use App\Models\HomeroomAssignment;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Models\StaffInstitution;
use App\Models\SubjectOffering;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TeachingAssignmentTeacher;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AcademicPlanningService
{
    public function ensureDefaultCurriculums(): Curriculum
    {
        Curriculum::query()->updateOrCreate(
            ['code' => 'K13'],
            [
                'name' => 'Kurikulum 2013',
                'description' => 'Kurikulum nasional sebelum Kurikulum Merdeka.',
                'effective_year' => 2013,
                'is_active' => true,
            ],
        );

        return Curriculum::query()->updateOrCreate(
            ['code' => 'KURMER'],
            [
                'name' => 'Kurikulum Merdeka',
                'description' => 'Kurikulum Merdeka untuk periode akademik aktif.',
                'effective_year' => 2022,
                'is_active' => true,
            ],
        );
    }

    public function configureInstitution(StaffInstitution $institution, array $attributes = []): StaffInstitution
    {
        $curriculum = $attributes['default_curriculum_id'] ?? $this->ensureDefaultCurriculums()->id;

        $institution->fill([
            'level' => $attributes['level'] ?? $institution->level ?? 'SMA',
            'academic_term_mode' => $attributes['academic_term_mode'] ?? $institution->academic_term_mode ?? 'SEMESTER',
            'terms_per_year' => (int) ($attributes['terms_per_year'] ?? $institution->terms_per_year ?? 2),
            'has_majors' => (bool) ($attributes['has_majors'] ?? $institution->has_majors ?? false),
            'default_curriculum_id' => $curriculum,
            'jp_duration_minutes' => (int) ($attributes['jp_duration_minutes'] ?? $institution->jp_duration_minutes ?? 45),
            'lesson_start_time' => $attributes['lesson_start_time'] ?? $institution->lesson_start_time ?? '07:00:00',
            'lesson_breaks' => $attributes['lesson_breaks'] ?? $institution->lesson_breaks ?? [],
            'jp_per_day_max' => (int) ($attributes['jp_per_day_max'] ?? $institution->jp_per_day_max ?? 10),
            'school_days' => $attributes['school_days'] ?? $institution->school_days ?? ['MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'],
        ]);

        $institution->save();

        return $institution->fresh('defaultCurriculum');
    }

    public function ensureAcademicPeriodsForInstitution(StaffInstitution $institution, ?AcademicYear $academicYear = null): Collection
    {
        $this->configureInstitution($institution);

        $years = AcademicYear::query()
            ->when($academicYear instanceof AcademicYear, fn (Builder $query) => $query->whereKey($academicYear->id))
            ->orderBy('start_date')
            ->get();

        return $years
            ->flatMap(fn (AcademicYear $year): Collection => $this->ensureAcademicPeriods($institution, $year))
            ->values();
    }

    public function ensureAcademicPeriods(StaffInstitution $institution, AcademicYear $academicYear): Collection
    {
        $this->configureInstitution($institution);
        $terms = $this->ensureTerms($academicYear);

        if ($institution->academic_term_mode === 'YEARLY') {
            $period = $this->firstOrCreatePeriod(
                institution: $institution,
                academicYear: $academicYear,
                academicTerm: null,
                code: $academicYear->name,
                startDate: $academicYear->start_date->toDateString(),
                endDate: $academicYear->end_date->toDateString(),
                isActive: (bool) $academicYear->is_active,
            );

            return collect([$period]);
        }

        return $terms
            ->map(function (AcademicTerm $term) use ($institution, $academicYear): AcademicPeriod {
                return $this->firstOrCreatePeriod(
                    institution: $institution,
                    academicYear: $academicYear,
                    academicTerm: $term,
                    code: $academicYear->name.'-'.$term->name,
                    startDate: $term->start_date->toDateString(),
                    endDate: $term->end_date->toDateString(),
                    isActive: (bool) ($academicYear->is_active && $term->is_active),
                );
            })
            ->values();
    }

    public function ensureClassroomPeriod(Classroom $classroom): AcademicPeriod
    {
        if (filled($classroom->academic_period_id)) {
            return AcademicPeriod::query()->findOrFail($classroom->academic_period_id);
        }

        $classroom->loadMissing(['institution', 'academicYear']);

        $period = $this->ensureAcademicPeriods($classroom->institution, $classroom->academicYear)
            ->first(fn (AcademicPeriod $period): bool => (bool) $period->is_active)
            ?? $this->ensureAcademicPeriods($classroom->institution, $classroom->academicYear)->first();

        if (! $period instanceof AcademicPeriod) {
            throw ValidationException::withMessages([
                'academic_period_id' => 'Periode akademik untuk kelas belum tersedia.',
            ]);
        }

        $classroom->forceFill(['academic_period_id' => $period->id])->save();

        return $period;
    }

    public function ensureSubjectOffering(AcademicSubject $subject, Classroom $classroom, ?AcademicPeriod $period = null): SubjectOffering
    {
        $period ??= $this->ensureClassroomPeriod($classroom);

        $gradeLevelId = (string) ($subject->grade_level_id ?: $classroom->grade_level_id);
        $majorId = $subject->major_id ?: null;

        $offering = SubjectOffering::query()
            ->where('subject_id', $subject->id)
            ->where('curriculum_id', $period->curriculum_id)
            ->where('grade_level_id', $gradeLevelId)
            ->where(function (Builder $query) use ($majorId): void {
                $majorId ? $query->where('major_id', $majorId) : $query->whereNull('major_id');
            })
            ->whereNull('academic_period_id')
            ->first();

        if ($offering instanceof SubjectOffering) {
            return $offering;
        }

        return SubjectOffering::query()->create([
            'subject_id' => $subject->id,
            'curriculum_id' => $period->curriculum_id,
            'grade_level_id' => $gradeLevelId,
            'major_id' => $majorId,
            'academic_period_id' => null,
            'weekly_jp' => (int) $subject->weekly_hours,
            'is_active' => true,
        ]);
    }

    public function resolveSubjectOffering(AcademicSubject $subject, Classroom $classroom, ?AcademicPeriod $period = null): SubjectOffering
    {
        $period ??= $this->ensureClassroomPeriod($classroom);

        $offering = SubjectOffering::query()
            ->where('subject_id', $subject->id)
            ->where('curriculum_id', $period->curriculum_id)
            ->where('grade_level_id', $classroom->grade_level_id)
            ->where(function (Builder $query) use ($classroom): void {
                $query->whereNull('major_id');

                if ($classroom->major_id !== null) {
                    $query->orWhere('major_id', $classroom->major_id);
                }
            })
            ->where(function (Builder $query) use ($period): void {
                $query->whereNull('academic_period_id')
                    ->orWhere('academic_period_id', $period->id);
            })
            ->where('is_active', true)
            ->orderByDesc('academic_period_id')
            ->first();

        if ($offering instanceof SubjectOffering) {
            return $offering;
        }

        throw ValidationException::withMessages([
            'scheduleForm.academic_subject_id' => 'Mata pelajaran ini belum memiliki penawaran untuk kurikulum, periode, tingkat, dan jurusan kelas terpilih.',
        ]);
    }

    public function ensureTeachingAssignment(Classroom $classroom, AcademicSubject $subject, ?SubjectOffering $offering = null): TeachingAssignment
    {
        $period = $this->ensureClassroomPeriod($classroom);
        $offering ??= $this->ensureSubjectOffering($subject, $classroom, $period);

        return TeachingAssignment::query()->updateOrCreate(
            [
                'classroom_id' => $classroom->id,
                'subject_id' => $subject->id,
                'academic_period_id' => $period->id,
            ],
            [
                'subject_offering_id' => $offering->id,
                'weekly_jp_override' => null,
                'is_active' => true,
            ],
        );
    }

    public function assignLeadTeacher(TeachingAssignment $assignment, ?string $teacherId, ?string $startDate = null): void
    {
        if (blank($teacherId)) {
            return;
        }

        $this->assignTeachingTeacher($assignment, (string) $teacherId, 'LEAD', $startDate);
    }

    public function assignTeachingTeacher(
        TeachingAssignment $assignment,
        string $teacherId,
        string $role = 'LEAD',
        ?string $startDate = null,
        ?int $weeklyJpShare = null,
    ): TeachingAssignmentTeacher {
        $assignment->loadMissing('classroom');
        $this->ensureTeacherBelongsToInstitution($teacherId, (string) $assignment->classroom?->institution_id, 'teacher_id');

        $role = strtoupper($role);
        $startDate ??= now()->toDateString();

        $currentLead = TeachingAssignmentTeacher::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->where('role', 'LEAD')
            ->where('status', 'ACTIVE')
            ->first();

        if ($role === 'LEAD' && $currentLead instanceof TeachingAssignmentTeacher && $currentLead->teacher_id === $teacherId) {
            return $currentLead;
        }

        return DB::transaction(function () use ($assignment, $teacherId, $role, $startDate, $weeklyJpShare, $currentLead): TeachingAssignmentTeacher {
            if ($role === 'LEAD' && $currentLead instanceof TeachingAssignmentTeacher) {
                $currentLead->update([
                    'status' => 'ENDED',
                    'end_date' => $startDate,
                ]);
            }

            $existing = TeachingAssignmentTeacher::query()
                ->where('teaching_assignment_id', $assignment->id)
                ->where('teacher_id', $teacherId)
                ->where('role', $role)
                ->where('status', 'ACTIVE')
                ->first();

            if ($existing instanceof TeachingAssignmentTeacher) {
                return $existing;
            }

            return TeachingAssignmentTeacher::query()->create([
                'teaching_assignment_id' => $assignment->id,
                'teacher_id' => $teacherId,
                'role' => $role,
                'start_date' => $startDate,
                'end_date' => null,
                'status' => 'ACTIVE',
                'weekly_jp_share' => $weeklyJpShare,
            ]);
        });
    }

    public function assignHomeroom(
        Classroom $classroom,
        string $teacherId,
        string $role = 'PRIMARY',
        ?string $startDate = null,
        ?string $notes = null,
    ): HomeroomAssignment {
        $this->ensureTeacherBelongsToInstitution($teacherId, (string) $classroom->institution_id, 'homeroom_teacher_id');

        $role = strtoupper($role);
        $startDate ??= now()->toDateString();

        return DB::transaction(function () use ($classroom, $teacherId, $role, $startDate, $notes): HomeroomAssignment {
            $currentPrimary = HomeroomAssignment::query()
                ->where('classroom_id', $classroom->id)
                ->where('role', 'PRIMARY')
                ->where('status', 'ACTIVE')
                ->first();

            if ($role === 'PRIMARY' && $currentPrimary instanceof HomeroomAssignment) {
                if ($currentPrimary->teacher_id === $teacherId) {
                    return $currentPrimary;
                }

                $currentPrimary->update([
                    'status' => 'REPLACED',
                    'end_date' => $startDate,
                ]);
            }

            return HomeroomAssignment::query()->create([
                'classroom_id' => $classroom->id,
                'teacher_id' => $teacherId,
                'role' => $role,
                'start_date' => $startDate,
                'end_date' => null,
                'status' => 'ACTIVE',
                'notes' => $notes,
            ]);
        });
    }

    public function syncScheduleEntryFromLegacy(AcademicSchedule $schedule): ScheduleEntry
    {
        $schedule->loadMissing(['classroom.institution', 'classroom.academicYear', 'subject', 'teacher']);

        $period = $this->ensureClassroomPeriod($schedule->classroom);
        $offering = $this->resolveSubjectOffering($schedule->subject, $schedule->classroom, $period);
        $assignment = $this->ensureTeachingAssignment($schedule->classroom, $schedule->subject, $offering);
        $this->assignLeadTeacher($assignment, $schedule->teacher_id, $period->start_date->toDateString());

        $timeSlot = $this->ensureTimeSlotFromLegacySchedule($schedule);
        $room = $this->ensureRoomFromLegacySchedule($schedule);
        $this->ensureScheduleEntryAllowed($period, $schedule->classroom, $assignment, $timeSlot, $room, $schedule->id);

        return ScheduleEntry::query()->updateOrCreate(
            ['legacy_academic_schedule_id' => $schedule->id],
            [
                'academic_period_id' => $period->id,
                'classroom_id' => $schedule->classroom_id,
                'teaching_assignment_id' => $assignment->id,
                'time_slot_id' => $timeSlot->id,
                'room_id' => $room?->id,
                'is_active' => (bool) $schedule->is_active,
            ],
        );
    }

    public function ensureScheduleEntryAllowed(
        AcademicPeriod $period,
        Classroom $classroom,
        TeachingAssignment $assignment,
        TimeSlot $timeSlot,
        ?Room $room = null,
        ?string $ignoreLegacyScheduleId = null,
    ): void {
        $classConflict = ScheduleEntry::query()
            ->where('academic_period_id', $period->id)
            ->where('classroom_id', $classroom->id)
            ->where('time_slot_id', $timeSlot->id)
            ->when($ignoreLegacyScheduleId !== null, fn (Builder $query) => $this->ignoreLegacySchedule($query, $ignoreLegacyScheduleId))
            ->exists();

        if ($classConflict) {
            throw ValidationException::withMessages([
                'scheduleForm.start_time' => 'Kelas ini sudah memiliki jadwal pada slot waktu yang sama.',
            ]);
        }

        if ($room instanceof Room) {
            $roomConflict = ScheduleEntry::query()
                ->where('academic_period_id', $period->id)
                ->where('room_id', $room->id)
                ->where('time_slot_id', $timeSlot->id)
                ->when($ignoreLegacyScheduleId !== null, fn (Builder $query) => $this->ignoreLegacySchedule($query, $ignoreLegacyScheduleId))
                ->exists();

            if ($roomConflict) {
                throw ValidationException::withMessages([
                    'scheduleForm.room' => 'Ruang ini sudah dipakai pada slot waktu yang sama.',
                ]);
            }
        }

        $leadTeacherIds = TeachingAssignmentTeacher::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->where('role', 'LEAD')
            ->where('status', 'ACTIVE')
            ->pluck('teacher_id');

        if ($leadTeacherIds->isNotEmpty()) {
            $teacherConflict = ScheduleEntry::query()
                ->where('academic_period_id', $period->id)
                ->where('time_slot_id', $timeSlot->id)
                ->when($ignoreLegacyScheduleId !== null, fn (Builder $query) => $this->ignoreLegacySchedule($query, $ignoreLegacyScheduleId))
                ->whereHas('teachingAssignment.teachers', function (Builder $query) use ($leadTeacherIds): void {
                    $query
                        ->whereIn('teacher_id', $leadTeacherIds)
                        ->where('role', 'LEAD')
                        ->where('status', 'ACTIVE');
                })
                ->exists();

            if ($teacherConflict) {
                throw ValidationException::withMessages([
                    'scheduleForm.teacher_id' => 'Guru utama assignment ini sudah memiliki jadwal pada slot waktu yang sama.',
                ]);
            }
        }

        $existingCount = ScheduleEntry::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->where('is_active', true)
            ->when($ignoreLegacyScheduleId !== null, fn (Builder $query) => $this->ignoreLegacySchedule($query, $ignoreLegacyScheduleId))
            ->count();
        $weeklyQuota = $assignment->weeklyJp();

        if ($weeklyQuota > 0 && $existingCount >= $weeklyQuota) {
            throw ValidationException::withMessages([
                'scheduleForm.academic_subject_id' => 'Jumlah slot jadwal mapel ini sudah mencapai JP per minggu.',
            ]);
        }
    }

    public function subjectOptionsForClassroom(Classroom $classroom, ?string $selectedSubjectId = null): Collection
    {
        $period = $this->existingClassroomPeriod($classroom);

        if (! $period instanceof AcademicPeriod) {
            return collect();
        }

        $offerings = SubjectOffering::query()
            ->with(['subject.gradeLevel', 'subject.major', 'gradeLevel', 'major'])
            ->where('curriculum_id', $period->curriculum_id)
            ->where('grade_level_id', $classroom->grade_level_id)
            ->where(function (Builder $query) use ($classroom): void {
                $query->whereNull('major_id');

                if ($classroom->major_id !== null) {
                    $query->orWhere('major_id', $classroom->major_id);
                }
            })
            ->where(function (Builder $query) use ($period): void {
                $query->whereNull('academic_period_id')
                    ->orWhere('academic_period_id', $period->id);
            })
            ->where('is_active', true)
            ->orderByDesc('academic_period_id')
            ->get()
            ->unique('subject_id')
            ->values();

        $subjects = $offerings->pluck('subject')->filter()->values();

        if ($selectedSubjectId) {
            $selected = AcademicSubject::query()->find($selectedSubjectId);

            if ($selected instanceof AcademicSubject && $subjects->where('id', $selected->id)->isEmpty()) {
                $subjects->push($selected);
            }
        }

        return $subjects->sortBy([['sort_order', 'asc'], ['name', 'asc']])->values();
    }

    protected function existingClassroomPeriod(Classroom $classroom): ?AcademicPeriod
    {
        if (filled($classroom->academic_period_id)) {
            return AcademicPeriod::query()->find($classroom->academic_period_id);
        }

        $classroom->loadMissing(['institution', 'academicYear']);

        if (! $classroom->institution || ! $classroom->academicYear) {
            return null;
        }

        return AcademicPeriod::query()
            ->where('institution_id', $classroom->institution_id)
            ->where('academic_year_id', $classroom->academic_year_id)
            ->orderByDesc('is_active')
            ->orderBy('start_date')
            ->first();
    }

    public function ensureRoomFromLegacySchedule(AcademicSchedule $schedule): ?Room
    {
        if (blank($schedule->room)) {
            return null;
        }

        $code = Str::of($schedule->room)->slug()->limit(60, '')->toString();

        return Room::query()->updateOrCreate(
            [
                'institution_id' => $schedule->institution_id,
                'code' => $code,
            ],
            [
                'name' => $schedule->room,
                'capacity' => $schedule->classroom?->capacity ?? 36,
                'type' => str_contains(strtolower((string) $schedule->room), 'lab') ? 'LAB_IPA' : 'KELAS',
                'is_active' => true,
            ],
        );
    }

    public function ensureTimeSlotFromLegacySchedule(AcademicSchedule $schedule): TimeSlot
    {
        $dayCode = $this->legacyDayCode((int) ($schedule->day_of_week?->value ?? $schedule->day_of_week));
        $startTime = substr((string) $schedule->start_time, 0, 5);
        $endTime = substr((string) $schedule->end_time, 0, 5);

        $slotNumber = (int) ($schedule->start_slot_number ?: 0);
        $existing = TimeSlot::query()
            ->where('institution_id', $schedule->institution_id)
            ->where('day_of_week', $dayCode)
            ->when(
                $slotNumber > 0,
                fn (Builder $query) => $query->where('slot_number', $slotNumber),
                fn (Builder $query) => $query->where('start_time', $startTime)->where('end_time', $endTime),
            )
            ->first();

        if ($existing instanceof TimeSlot) {
            $existing->update([
                'start_time' => $startTime,
                'end_time' => $endTime,
                'is_break' => false,
                'is_active' => true,
            ]);

            return $existing;
        }

        $slotNumber = $slotNumber > 0 ? $slotNumber : ((int) TimeSlot::query()
            ->where('institution_id', $schedule->institution_id)
            ->where('day_of_week', $dayCode)
            ->max('slot_number')) + 1;

        return TimeSlot::query()->create([
            'institution_id' => $schedule->institution_id,
            'day_of_week' => $dayCode,
            'slot_number' => $slotNumber,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'is_break' => false,
            'is_active' => true,
        ]);
    }

    public function legacyDayCode(int $day): string
    {
        return match ($day) {
            1 => 'MON',
            2 => 'TUE',
            3 => 'WED',
            4 => 'THU',
            5 => 'FRI',
            6 => 'SAT',
            7 => 'SUN',
            default => 'MON',
        };
    }

    public function dayLabel(string $dayCode): string
    {
        return match ($dayCode) {
            'MON' => 'Senin',
            'TUE' => 'Selasa',
            'WED' => 'Rabu',
            'THU' => 'Kamis',
            'FRI' => 'Jumat',
            'SAT' => 'Sabtu',
            'SUN' => 'Ahad',
            default => $dayCode,
        };
    }

    protected function ensureTeacherBelongsToInstitution(string $teacherId, string $institutionId, string $field): void
    {
        $exists = Teacher::query()
            ->whereKey($teacherId)
            ->where('institution_id', $institutionId)
            ->exists();

        if ($exists) {
            return;
        }

        throw ValidationException::withMessages([
            $field => 'Guru tidak sesuai dengan instansi kelas.',
        ]);
    }

    protected function ignoreLegacySchedule(Builder $query, string $legacyScheduleId): Builder
    {
        return $query->where(function (Builder $query) use ($legacyScheduleId): void {
            $query
                ->whereNull('legacy_academic_schedule_id')
                ->orWhere('legacy_academic_schedule_id', '!=', $legacyScheduleId);
        });
    }

    protected function ensureTerms(AcademicYear $academicYear): Collection
    {
        $termsPerYear = 2;
        $start = $academicYear->start_date->copy();
        $end = $academicYear->end_date->copy();
        $days = max(1, $start->diffInDays($end) + 1);
        $termLength = (int) ceil($days / $termsPerYear);

        return collect(range(1, $termsPerYear))->map(function (int $sequence) use ($academicYear, $start, $end, $termLength, $termsPerYear): AcademicTerm {
            $termStart = $start->copy()->addDays(($sequence - 1) * $termLength);
            $termEnd = $sequence === $termsPerYear
                ? $end
                : $termStart->copy()->addDays($termLength - 1)->min($end);

            return AcademicTerm::query()->updateOrCreate(
                [
                    'academic_year_id' => $academicYear->id,
                    'sequence' => $sequence,
                ],
                [
                    'name' => $sequence === 1 ? 'Ganjil' : 'Genap',
                    'start_date' => $termStart->toDateString(),
                    'end_date' => $termEnd->toDateString(),
                    'is_active' => $academicYear->is_active && $sequence === 1,
                ],
            );
        });
    }

    protected function firstOrCreatePeriod(
        StaffInstitution $institution,
        AcademicYear $academicYear,
        ?AcademicTerm $academicTerm,
        string $code,
        string $startDate,
        string $endDate,
        bool $isActive,
    ): AcademicPeriod {
        $existingPeriod = AcademicPeriod::query()
            ->where('institution_id', $institution->id)
            ->where('code', $code)
            ->first();

        if ($existingPeriod?->is_active) {
            $isActive = true;
        } elseif ($isActive) {
            $isActive = ! AcademicPeriod::query()
                ->where('institution_id', $institution->id)
                ->where('is_active', true)
                ->exists();
        }

        return AcademicPeriod::query()->updateOrCreate(
            [
                'institution_id' => $institution->id,
                'code' => $code,
            ],
            [
                'academic_year_id' => $academicYear->id,
                'academic_term_id' => $academicTerm?->id,
                'curriculum_id' => $institution->default_curriculum_id ?: $this->ensureDefaultCurriculums()->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'is_active' => $isActive,
            ],
        );
    }
}
