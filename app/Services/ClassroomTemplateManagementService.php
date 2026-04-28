<?php

namespace App\Services;

use App\Models\AcademicSchedule;
use App\Models\ClassroomTemplate;
use App\Models\StudentClassroomAssignment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClassroomTemplateManagementService
{
    public function save(array $attributes, ?string $templateId = null): ClassroomTemplate
    {
        $template = $templateId
            ? ClassroomTemplate::query()->findOrFail($templateId)
            : new ClassroomTemplate;

        $template->fill([
            'institution_id' => $attributes['institution_id'],
            'grade_level_id' => $attributes['grade_level_id'],
            'major_id' => blank($attributes['major_id'] ?? null) ? null : $attributes['major_id'],
            'code' => Str::of((string) $attributes['code'])->trim()->toString(),
            'name' => Str::of((string) $attributes['name'])->squish()->toString(),
            'sort_order' => (int) ($attributes['sort_order'] ?? 0),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
        ]);

        $template->save();

        return $template->fresh(['institution', 'gradeLevel', 'major']);
    }

    public function toggleStatus(string $templateId): ClassroomTemplate
    {
        $template = ClassroomTemplate::query()->findOrFail($templateId);

        $template->update([
            'is_active' => ! $template->is_active,
        ]);

        return $template->fresh(['institution', 'gradeLevel', 'major']);
    }

    /**
     * @return array{can_delete: bool, total: int, usage: array<int, array{label: string, count: int}>, message: string}
     */
    public function deleteResolution(ClassroomTemplate $template): array
    {
        $usage = $this->usageSummary($template);
        $total = collect($usage)->sum('count');

        if ($total > 0) {
            return [
                'can_delete' => false,
                'total' => $total,
                'usage' => $usage,
                'message' => 'Master kelas ini sudah dipakai membentuk kelas tahun ajaran atau relasi akademik lain. Nonaktifkan saja jika tidak dipakai lagi.',
            ];
        }

        return [
            'can_delete' => true,
            'total' => 0,
            'usage' => [],
            'message' => 'Master kelas belum dipakai. Aman dihapus permanen.',
        ];
    }

    public function delete(string $templateId): void
    {
        $template = ClassroomTemplate::query()->find($templateId);

        if (! $template instanceof ClassroomTemplate) {
            throw (new ModelNotFoundException)->setModel(ClassroomTemplate::class, [$templateId]);
        }

        $resolution = $this->deleteResolution($template);

        if (! $resolution['can_delete']) {
            throw ValidationException::withMessages([
                'templateDelete' => $resolution['message'],
            ]);
        }

        $template->delete();
    }

    public function recordLabel(ClassroomTemplate $template): string
    {
        return $template->name;
    }

    public function recordMeta(ClassroomTemplate $template): string
    {
        return collect([
            $template->institution?->name,
            $template->gradeLevel?->name,
            $template->major?->name,
            $template->code,
        ])->filter()->implode(' · ');
    }

    /**
     * @return array<int, array{label: string, count: int}>
     */
    protected function usageSummary(ClassroomTemplate $template): array
    {
        $rows = [
            ['label' => 'Kelas Tahun Ajaran', 'count' => $template->classrooms()->count()],
            [
                'label' => 'Penempatan Siswa',
                'count' => StudentClassroomAssignment::query()
                    ->whereHas('classroom', fn ($query) => $query->where('classroom_template_id', $template->id))
                    ->count(),
            ],
            [
                'label' => 'Jadwal Pelajaran',
                'count' => AcademicSchedule::query()
                    ->whereHas('classroom', fn ($query) => $query->where('classroom_template_id', $template->id))
                    ->count(),
            ],
        ];

        return collect($rows)
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->values()
            ->all();
    }
}
