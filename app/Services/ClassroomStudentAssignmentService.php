<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClassroomStudentAssignmentService
{
    /**
     * @param  array<int, string>  $studentIds
     */
    public function assignStudents(
        Classroom $classroom,
        array $studentIds,
        string $startedAt,
        ?string $endedAt = null,
        ?string $notes = null,
    ): int {
        $classroom = $classroom->loadMissing(['academicYear', 'academicPeriod', 'gradeLevel', 'major']);
        $studentIds = collect($studentIds)->filter()->unique()->values()->all();

        if ($studentIds === []) {
            throw ValidationException::withMessages([
                'selectedStudentIds' => 'Pilih minimal satu siswa.',
            ]);
        }

        $students = Student::query()
            ->whereIn('id', $studentIds)
            ->where('institution_id', $classroom->institution_id)
            ->get();

        if ($students->count() !== count($studentIds)) {
            throw ValidationException::withMessages([
                'selectedStudentIds' => 'Semua siswa harus berasal dari instansi kelas yang sama.',
            ]);
        }

        $activeCount = StudentClassroomAssignment::query()
            ->where('classroom_id', $classroom->id)
            ->where('academic_period_id', $classroom->academic_period_id)
            ->where('status', 'ACTIVE')
            ->count();

        if ($classroom->capacity > 0 && ($activeCount + $students->count()) > $classroom->capacity) {
            throw ValidationException::withMessages([
                'selectedStudentIds' => 'Kapasitas kelas tidak cukup untuk jumlah siswa yang dipilih.',
            ]);
        }

        $startedDate = Carbon::parse($startedAt)->toDateString();
        $endedDate = blank($endedAt) ? null : Carbon::parse((string) $endedAt)->toDateString();
        $assignmentNotes = $this->nullableSquish($notes) ?? 'Penempatan dari halaman kelas tahun ajaran.';

        return DB::transaction(function () use ($classroom, $students, $startedDate, $endedDate, $assignmentNotes): int {
            foreach ($students as $student) {
                $student->update([
                    'academic_year_id' => $classroom->academic_year_id,
                    'grade_level_id' => $classroom->grade_level_id,
                    'classroom_id' => $classroom->id,
                    'major_id' => $classroom->major_id,
                ]);

                StudentClassroomAssignment::query()
                    ->where('student_id', $student->id)
                    ->where(function ($query): void {
                        $query->where('is_active', true)->orWhere('status', 'ACTIVE');
                    })
                    ->where(function ($query) use ($classroom, $startedDate): void {
                        $query
                            ->where('academic_period_id', '!=', $classroom->academic_period_id)
                            ->orWhere('academic_year_id', '!=', $classroom->academic_year_id)
                            ->orWhere('classroom_id', '!=', $classroom->id)
                            ->orWhere('started_at', '!=', $startedDate);
                    })
                    ->update([
                        'is_active' => false,
                        'status' => 'MOVED',
                        'ended_at' => $startedDate,
                        'ended_at_time' => Carbon::parse($startedDate)->startOfDay(),
                    ]);

                StudentClassroomAssignment::query()->updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'academic_year_id' => $classroom->academic_year_id,
                        'academic_period_id' => $classroom->academic_period_id,
                        'classroom_id' => $classroom->id,
                        'started_at' => $startedDate,
                    ],
                    [
                        'institution_id' => $classroom->institution_id,
                        'ended_at' => $endedDate,
                        'status' => 'ACTIVE',
                        'enrolled_at' => Carbon::parse($startedDate)->startOfDay(),
                        'ended_at_time' => $endedDate ? Carbon::parse($endedDate)->endOfDay() : null,
                        'source' => 'MANUAL',
                        'notes' => $assignmentNotes,
                        'is_active' => true,
                    ],
                );
            }

            return $students->count();
        });
    }

    public function removeStudent(
        Classroom $classroom,
        string $studentId,
        ?string $endedAt = null,
        ?string $notes = null,
    ): Student {
        $student = Student::query()
            ->whereKey($studentId)
            ->where('institution_id', $classroom->institution_id)
            ->firstOrFail();

        if ($student->academic_year_id !== $classroom->academic_year_id || $student->classroom_id !== $classroom->id) {
            throw ValidationException::withMessages([
                'removeStudent' => 'Siswa ini tidak sedang aktif di kelas tahun ajaran tersebut.',
            ]);
        }

        $endedDate = blank($endedAt) ? now()->toDateString() : Carbon::parse((string) $endedAt)->toDateString();
        $assignmentNotes = $this->nullableSquish($notes);

        return DB::transaction(function () use ($classroom, $student, $endedDate, $assignmentNotes): Student {
            $updates = [
                'is_active' => false,
                'status' => 'WITHDRAWN',
                'ended_at' => $endedDate,
                'ended_at_time' => Carbon::parse($endedDate)->endOfDay(),
            ];

            if ($assignmentNotes !== null) {
                $updates['notes'] = $assignmentNotes;
            }

            StudentClassroomAssignment::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $classroom->academic_year_id)
                ->where('academic_period_id', $classroom->academic_period_id)
                ->where('classroom_id', $classroom->id)
                ->where(function ($query): void {
                    $query->where('is_active', true)->orWhere('status', 'ACTIVE');
                })
                ->update($updates);

            $student->update([
                'classroom_id' => null,
            ]);

            return $student->fresh(['institution', 'academicYear', 'gradeLevel', 'classroom', 'major']);
        });
    }

    protected function nullableSquish(?string $value): ?string
    {
        $normalized = Str::of((string) ($value ?? ''))->squish()->toString();

        return $normalized === '' ? null : $normalized;
    }
}
