<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\Classroom;
use App\Models\GradeLevel;
use App\Models\StudentClassroomAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassPromotionService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function preview(string $sourcePeriodId, string $targetPeriodId): Collection
    {
        $sourcePeriod = AcademicPeriod::query()->findOrFail($sourcePeriodId);
        $targetPeriod = AcademicPeriod::query()->findOrFail($targetPeriodId);

        $this->ensureCompatiblePeriods($sourcePeriod, $targetPeriod);

        return StudentClassroomAssignment::query()
            ->with(['student', 'classroom.gradeLevel', 'classroom.major'])
            ->where('academic_period_id', $sourcePeriod->id)
            ->where('status', 'ACTIVE')
            ->orderBy('classroom_id')
            ->orderBy('student_id')
            ->get()
            ->map(function (StudentClassroomAssignment $enrollment) use ($targetPeriod): array {
                $targetClassroom = $this->defaultTargetClassroom($enrollment, $targetPeriod);

                return [
                    'source_enrollment_id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'student_name' => $enrollment->student?->full_name,
                    'source_classroom_id' => $enrollment->classroom_id,
                    'source_classroom_name' => $enrollment->classroom?->name,
                    'target_classroom_id' => $targetClassroom?->id,
                    'target_classroom_name' => $targetClassroom?->name,
                    'decision' => $targetClassroom instanceof Classroom ? 'PROMOTE' : 'GRADUATE',
                ];
            })
            ->values();
    }

    /**
     * @param  array<string, array<string, mixed>>  $decisions
     * @return array{promoted: int, repeated: int, graduated: int, skipped: int}
     */
    public function commit(string $sourcePeriodId, string $targetPeriodId, array $decisions = []): array
    {
        $previewRows = $this->preview($sourcePeriodId, $targetPeriodId);
        $targetPeriod = AcademicPeriod::query()->findOrFail($targetPeriodId);

        return DB::transaction(function () use ($previewRows, $decisions, $targetPeriod): array {
            $result = [
                'promoted' => 0,
                'repeated' => 0,
                'graduated' => 0,
                'skipped' => 0,
            ];

            foreach ($previewRows as $row) {
                $decisionInput = $decisions[$row['source_enrollment_id']] ?? [];
                $decision = strtoupper((string) ($decisionInput['decision'] ?? $row['decision']));

                if (! in_array($decision, ['PROMOTE', 'REPEAT', 'GRADUATE', 'SKIP'], true)) {
                    throw ValidationException::withMessages([
                        'decisions' => 'Keputusan promosi kelas tidak valid.',
                    ]);
                }

                if ($decision === 'SKIP') {
                    $result['skipped']++;

                    continue;
                }

                $sourceEnrollment = StudentClassroomAssignment::query()
                    ->with(['student', 'classroom'])
                    ->findOrFail($row['source_enrollment_id']);

                if ($decision === 'GRADUATE') {
                    $this->closeSourceEnrollment($sourceEnrollment, 'PROMOTED', $targetPeriod);
                    $result['graduated']++;

                    continue;
                }

                $targetClassroomId = (string) ($decisionInput['target_classroom_id'] ?? $row['target_classroom_id'] ?? '');
                $targetClassroom = Classroom::query()
                    ->whereKey($targetClassroomId)
                    ->where('academic_period_id', $targetPeriod->id)
                    ->first();

                if (! $targetClassroom instanceof Classroom) {
                    throw ValidationException::withMessages([
                        'target_classroom_id' => 'Kelas tujuan promosi tidak valid untuk periode target.',
                    ]);
                }

                $existingTarget = StudentClassroomAssignment::query()
                    ->where('previous_enrollment_id', $sourceEnrollment->id)
                    ->where('academic_period_id', $targetPeriod->id)
                    ->first();

                if ($existingTarget instanceof StudentClassroomAssignment) {
                    $result[$decision === 'REPEAT' ? 'repeated' : 'promoted']++;

                    continue;
                }

                $this->closeSourceEnrollment($sourceEnrollment, $decision === 'REPEAT' ? 'REPEATED' : 'PROMOTED', $targetPeriod);

                StudentClassroomAssignment::query()->create([
                    'student_id' => $sourceEnrollment->student_id,
                    'institution_id' => $targetClassroom->institution_id,
                    'academic_year_id' => $targetClassroom->academic_year_id,
                    'academic_period_id' => $targetClassroom->academic_period_id,
                    'classroom_id' => $targetClassroom->id,
                    'status' => 'ACTIVE',
                    'enrolled_at' => $targetPeriod->start_date->copy()->startOfDay(),
                    'ended_at_time' => $targetPeriod->end_date->copy()->endOfDay(),
                    'source' => 'PROMOTION',
                    'previous_enrollment_id' => $sourceEnrollment->id,
                    'started_at' => $targetPeriod->start_date,
                    'ended_at' => $targetPeriod->end_date,
                    'notes' => $decision === 'REPEAT' ? 'Tinggal kelas dari proses promosi.' : 'Naik kelas dari proses promosi.',
                    'is_active' => true,
                ]);

                $sourceEnrollment->student?->update([
                    'institution_id' => $targetClassroom->institution_id,
                    'academic_year_id' => $targetClassroom->academic_year_id,
                    'grade_level_id' => $targetClassroom->grade_level_id,
                    'major_id' => $targetClassroom->major_id,
                    'classroom_id' => $targetClassroom->id,
                ]);

                $result[$decision === 'REPEAT' ? 'repeated' : 'promoted']++;
            }

            return $result;
        });
    }

    protected function closeSourceEnrollment(StudentClassroomAssignment $sourceEnrollment, string $status, AcademicPeriod $targetPeriod): void
    {
        $sourceEnrollment->update([
            'status' => $status,
            'ended_at_time' => $targetPeriod->start_date->copy()->startOfDay()->subSecond(),
            'ended_at' => $targetPeriod->start_date->toDateString(),
            'is_active' => false,
        ]);
    }

    protected function defaultTargetClassroom(StudentClassroomAssignment $enrollment, AcademicPeriod $targetPeriod): ?Classroom
    {
        $sourceClassroom = $enrollment->classroom;
        $sourceGrade = $sourceClassroom?->gradeLevel;

        if (! $sourceClassroom || ! $sourceGrade) {
            return null;
        }

        $targetGradeId = GradeLevel::query()
            ->where('sort_order', '>', $sourceGrade->sort_order)
            ->orderBy('sort_order')
            ->value('id');

        if (! $targetGradeId) {
            return null;
        }

        return Classroom::query()
            ->where('institution_id', $sourceClassroom->institution_id)
            ->where('academic_period_id', $targetPeriod->id)
            ->where('grade_level_id', $targetGradeId)
            ->where(function (Builder $query) use ($sourceClassroom): void {
                $sourceClassroom->major_id
                    ? $query->where('major_id', $sourceClassroom->major_id)
                    : $query->whereNull('major_id');
            })
            ->withCount(['classroomAssignments as active_students_count' => fn (Builder $query) => $query->where('status', 'ACTIVE')])
            ->orderBy('active_students_count')
            ->orderBy('sort_order')
            ->first();
    }

    protected function ensureCompatiblePeriods(AcademicPeriod $sourcePeriod, AcademicPeriod $targetPeriod): void
    {
        if ($sourcePeriod->institution_id !== $targetPeriod->institution_id) {
            throw ValidationException::withMessages([
                'targetPeriodId' => 'Periode asal dan periode tujuan harus berada pada instansi yang sama.',
            ]);
        }

        if ($sourcePeriod->id === $targetPeriod->id) {
            throw ValidationException::withMessages([
                'targetPeriodId' => 'Periode tujuan harus berbeda dari periode asal.',
            ]);
        }
    }
}
