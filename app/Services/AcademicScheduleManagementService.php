<?php

namespace App\Services;

use App\Models\AcademicAttendance;
use App\Models\AcademicSchedule;
use App\Models\AcademicSubject;
use App\Models\Classroom;
use App\Models\ScheduleEntry;
use App\Models\StaffInstitution;
use App\Models\Teacher;
use App\Support\Academic\LessonTimeCalculator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AcademicScheduleManagementService
{
    public function save(array $attributes, ?string $scheduleId = null): AcademicSchedule
    {
        return DB::transaction(function () use ($attributes, $scheduleId): AcademicSchedule {
            $schedule = $scheduleId
                ? AcademicSchedule::query()->findOrFail($scheduleId)
                : new AcademicSchedule;

            $classroom = Classroom::query()
                ->with(['institution', 'academicYear', 'gradeLevel', 'major'])
                ->findOrFail($attributes['classroom_id']);

            $subject = $this->resolveCompatibleSubject($classroom, (string) $attributes['academic_subject_id']);
            $teacherId = blank($attributes['teacher_id'] ?? null)
                ? null
                : (string) $attributes['teacher_id'];
            $attributes = $this->withComputedTimes($attributes, $classroom->institution);
            $startTime = $this->normalizeTime((string) $attributes['start_time']);
            $endTime = $this->normalizeTime((string) $attributes['end_time']);
            $dayOfWeek = (int) $attributes['day_of_week'];

            if ($teacherId !== null) {
                $this->ensureTeacherBelongsToInstitution($teacherId, (string) $classroom->institution_id);
            }

            $this->ensureNoClassroomConflict(
                classroomId: (string) $classroom->id,
                dayOfWeek: $dayOfWeek,
                startTime: $startTime,
                endTime: $endTime,
                ignoreScheduleId: $scheduleId,
            );

            $this->ensureNoTeacherConflict(
                teacherId: $teacherId,
                dayOfWeek: $dayOfWeek,
                startTime: $startTime,
                endTime: $endTime,
                ignoreScheduleId: $scheduleId,
            );

            $schedule->fill([
                'institution_id' => $classroom->institution_id,
                'academic_year_id' => $classroom->academic_year_id,
                'classroom_id' => $classroom->id,
                'academic_subject_id' => $subject->id,
                'teacher_id' => $teacherId,
                'day_of_week' => $dayOfWeek,
                'start_slot_number' => (int) ($attributes['start_slot_number'] ?? 1),
                'jp_count' => (int) ($attributes['jp_count'] ?? 1),
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room' => $this->nullableSquish($attributes['room'] ?? null),
                'notes' => $this->nullableTrim($attributes['notes'] ?? null),
                'sort_order' => (int) ($attributes['sort_order'] ?? 0),
                'is_active' => (bool) ($attributes['is_active'] ?? true),
            ]);

            $schedule->save();

            app(AcademicPlanningService::class)->syncScheduleEntryFromLegacy($schedule);

            return $schedule->fresh($this->relations());
        });
    }

    public function toggleStatus(string $scheduleId): AcademicSchedule
    {
        $schedule = AcademicSchedule::query()->findOrFail($scheduleId);

        $schedule->update([
            'is_active' => ! $schedule->is_active,
        ]);

        ScheduleEntry::query()
            ->where('legacy_academic_schedule_id', $schedule->id)
            ->update(['is_active' => (bool) $schedule->is_active]);

        return $schedule->fresh($this->relations());
    }

    /**
     * @return array{can_delete: bool, total: int, usage: array<int, array{label: string, count: int}>, message: string}
     */
    public function deleteResolution(AcademicSchedule $schedule): array
    {
        $usage = $this->usageSummary($schedule);
        $total = collect($usage)->sum('count');

        if ($total > 0) {
            return [
                'can_delete' => false,
                'total' => $total,
                'usage' => $usage,
                'message' => 'Jadwal ini sudah dipakai presensi guru mapel. Nonaktifkan saja jika tidak dipakai lagi.',
            ];
        }

        return [
            'can_delete' => true,
            'total' => 0,
            'usage' => [],
            'message' => 'Jadwal belum dipakai di presensi. Aman dihapus permanen.',
        ];
    }

    public function delete(string $scheduleId): void
    {
        $schedule = AcademicSchedule::query()->find($scheduleId);

        if (! $schedule instanceof AcademicSchedule) {
            throw (new ModelNotFoundException)->setModel(AcademicSchedule::class, [$scheduleId]);
        }

        $resolution = $this->deleteResolution($schedule);

        if (! $resolution['can_delete']) {
            throw ValidationException::withMessages([
                'scheduleDelete' => $resolution['message'],
            ]);
        }

        ScheduleEntry::query()
            ->where('legacy_academic_schedule_id', $schedule->id)
            ->delete();

        $schedule->delete();
    }

    public function recordLabel(AcademicSchedule $schedule): string
    {
        return collect([
            $schedule->subject?->name,
            $schedule->classroom?->name,
        ])->filter()->implode(' · ');
    }

    public function recordMeta(AcademicSchedule $schedule): string
    {
        return collect([
            $schedule->academicYear?->name,
            $schedule->day_of_week?->label(),
            $schedule->timeRange(),
            $schedule->teacher?->full_name,
            $schedule->institution?->name,
        ])->filter()->implode(' · ');
    }

    /**
     * @return array<int, array{label: string, count: int}>
     */
    protected function usageSummary(AcademicSchedule $schedule): array
    {
        $rows = [
            [
                'label' => 'Presensi Guru Mapel',
                'count' => AcademicAttendance::query()->where('academic_schedule_id', $schedule->id)->count(),
            ],
        ];

        return collect($rows)
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->values()
            ->all();
    }

    protected function resolveCompatibleSubject(Classroom $classroom, string $subjectId): AcademicSubject
    {
        $subject = AcademicSubject::query()->findOrFail($subjectId);

        $matchesInstitution = $subject->institution_id === $classroom->institution_id;
        $matchesGrade = $subject->grade_level_id === null || $subject->grade_level_id === $classroom->grade_level_id;
        $matchesMajor = $subject->major_id === null || $subject->major_id === $classroom->major_id;

        if ($matchesInstitution && $matchesGrade && $matchesMajor) {
            return $subject;
        }

        throw ValidationException::withMessages([
            'scheduleForm.academic_subject_id' => 'Mata pelajaran tidak sesuai dengan instansi atau struktur kelas terpilih.',
        ]);
    }

    protected function ensureTeacherBelongsToInstitution(string $teacherId, string $institutionId): void
    {
        $exists = Teacher::query()
            ->whereKey($teacherId)
            ->where('institution_id', $institutionId)
            ->exists();

        if ($exists) {
            return;
        }

        throw ValidationException::withMessages([
            'scheduleForm.teacher_id' => 'Guru tidak sesuai dengan instansi jadwal terpilih.',
        ]);
    }

    protected function ensureNoClassroomConflict(
        string $classroomId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?string $ignoreScheduleId = null,
    ): void {
        $query = AcademicSchedule::query()
            ->where('classroom_id', $classroomId)
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($ignoreScheduleId !== null) {
            $query->whereKeyNot($ignoreScheduleId);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'scheduleForm.start_time' => 'Kelas ini sudah memiliki jadwal lain yang bertabrakan pada hari dan jam tersebut.',
        ]);
    }

    protected function ensureNoTeacherConflict(
        ?string $teacherId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?string $ignoreScheduleId = null,
    ): void {
        if ($teacherId === null) {
            return;
        }

        $query = AcademicSchedule::query()
            ->where('teacher_id', $teacherId)
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($ignoreScheduleId !== null) {
            $query->whereKeyNot($ignoreScheduleId);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'scheduleForm.teacher_id' => 'Guru ini sudah terjadwal mengajar pada hari dan jam tersebut.',
        ]);
    }

    protected function normalizeTime(string $time): string
    {
        $normalized = Str::of($time)->trim()->toString();

        if (strlen($normalized) === 5) {
            return $normalized.':00';
        }

        return substr($normalized, 0, 8);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function withComputedTimes(array $attributes, StaffInstitution $institution): array
    {
        $startSlotNumber = (int) ($attributes['start_slot_number'] ?? 1);
        $jpCount = (int) ($attributes['jp_count'] ?? 1);
        $maxJp = max(1, (int) ($institution->jp_per_day_max ?? 10));

        if ($startSlotNumber < 1 || $jpCount < 1 || ($startSlotNumber + $jpCount - 1) > $maxJp) {
            throw ValidationException::withMessages([
                'scheduleForm.jp_count' => 'Jumlah JP melewati batas maksimal JP harian instansi.',
            ]);
        }

        $times = app(LessonTimeCalculator::class)->formattedRange($institution, $startSlotNumber, $jpCount);

        $attributes['start_time'] = $times['start_time'].':00';
        $attributes['end_time'] = $times['end_time'].':00';
        $attributes['start_slot_number'] = $startSlotNumber;
        $attributes['jp_count'] = $jpCount;

        return $attributes;
    }

    protected function nullableTrim(mixed $value): ?string
    {
        $normalized = Str::of((string) ($value ?? ''))->trim()->toString();

        return $normalized === '' ? null : $normalized;
    }

    protected function nullableSquish(mixed $value): ?string
    {
        $normalized = Str::of((string) ($value ?? ''))->squish()->toString();

        return $normalized === '' ? null : $normalized;
    }

    /**
     * @return array<int, string>
     */
    protected function relations(): array
    {
        return [
            'institution',
            'academicYear',
            'classroom.gradeLevel',
            'classroom.major',
            'subject',
            'teacher',
        ];
    }
}
