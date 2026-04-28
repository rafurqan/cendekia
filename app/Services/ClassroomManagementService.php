<?php

namespace App\Services;

use App\Models\AcademicAssignment;
use App\Models\AcademicAttendance;
use App\Models\AcademicReportCard;
use App\Models\AcademicSchedule;
use App\Models\Classroom;
use App\Models\ClassroomTemplate;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClassroomManagementService
{
    public function save(array $attributes, ?string $classroomId = null): Classroom
    {
        $classroom = $classroomId
            ? Classroom::query()->findOrFail($classroomId)
            : new Classroom;

        $template = ClassroomTemplate::query()->with(['institution', 'gradeLevel', 'major'])->findOrFail($attributes['classroom_template_id']);

        $classroom->fill([
            'institution_id' => $template->institution_id,
            'classroom_template_id' => $template->id,
            'academic_year_id' => $attributes['academic_year_id'],
            'grade_level_id' => $template->grade_level_id,
            'major_id' => $template->major_id,
            'code' => Str::of((string) $attributes['code'])->trim()->toString(),
            'name' => Str::of((string) $attributes['name'])->squish()->toString(),
            'sort_order' => (int) ($attributes['sort_order'] ?? 0),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
        ]);

        $classroom->save();

        return $classroom->fresh(['institution', 'template', 'academicYear', 'gradeLevel', 'major']);
    }

    public function toggleStatus(string $classroomId): Classroom
    {
        $classroom = Classroom::query()->findOrFail($classroomId);

        $classroom->update([
            'is_active' => ! $classroom->is_active,
        ]);

        return $classroom->fresh(['institution', 'template', 'academicYear', 'gradeLevel', 'major']);
    }

    /**
     * @return array{can_delete: bool, total: int, usage: array<int, array{label: string, count: int}>, message: string}
     */
    public function deleteResolution(Classroom $classroom): array
    {
        $usage = $this->usageSummary($classroom);
        $total = collect($usage)->sum('count');

        if ($total > 0) {
            return [
                'can_delete' => false,
                'total' => $total,
                'usage' => $usage,
                'message' => 'Kelas tahun ajaran ini sudah dipakai proses akademik. Nonaktifkan saja jika tidak dipakai lagi.',
            ];
        }

        return [
            'can_delete' => true,
            'total' => 0,
            'usage' => [],
            'message' => 'Kelas tahun ajaran belum dipakai. Aman dihapus permanen.',
        ];
    }

    public function delete(string $classroomId): void
    {
        $classroom = Classroom::query()->find($classroomId);

        if (! $classroom instanceof Classroom) {
            throw (new ModelNotFoundException)->setModel(Classroom::class, [$classroomId]);
        }

        $resolution = $this->deleteResolution($classroom);

        if (! $resolution['can_delete']) {
            throw ValidationException::withMessages([
                'instanceDelete' => $resolution['message'],
            ]);
        }

        $classroom->delete();
    }

    public function recordLabel(Classroom $classroom): string
    {
        return $classroom->name;
    }

    public function recordMeta(Classroom $classroom): string
    {
        return collect([
            $classroom->institution?->name,
            $classroom->academicYear?->name,
            $classroom->template?->name,
            $classroom->gradeLevel?->name,
            $classroom->major?->name,
            $classroom->code,
        ])->filter()->implode(' · ');
    }

    /**
     * @return array<int, array{label: string, count: int}>
     */
    protected function usageSummary(Classroom $classroom): array
    {
        $rows = [
            ['label' => 'Siswa Aktif', 'count' => Student::query()->where('classroom_id', $classroom->id)->count()],
            ['label' => 'Penempatan Siswa', 'count' => StudentClassroomAssignment::query()->where('classroom_id', $classroom->id)->count()],
            ['label' => 'Jadwal Pelajaran', 'count' => AcademicSchedule::query()->where('classroom_id', $classroom->id)->count()],
            ['label' => 'Presensi', 'count' => AcademicAttendance::query()->where('classroom_id', $classroom->id)->count()],
            ['label' => 'Tugas', 'count' => AcademicAssignment::query()->where('classroom_id', $classroom->id)->count()],
            ['label' => 'Rapor', 'count' => AcademicReportCard::query()->where('classroom_id', $classroom->id)->count()],
        ];

        return collect($rows)
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->values()
            ->all();
    }
}
