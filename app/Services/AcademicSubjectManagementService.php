<?php

namespace App\Services;

use App\Models\AcademicSubject;
use App\Models\SubjectOffering;

class AcademicSubjectManagementService
{
    public function save(array $attributes, ?string $subjectId = null): AcademicSubject
    {
        $subject = $subjectId
            ? AcademicSubject::query()->findOrFail($subjectId)
            : new AcademicSubject;

        $subject->fill([
            'institution_id' => $this->nullableString($attributes['institution_id'] ?? null),
            'grade_level_id' => $this->nullableString($attributes['grade_level_id'] ?? null),
            'major_id' => $this->nullableString($attributes['major_id'] ?? null),
            'code' => str($attributes['code'])->trim()->upper()->toString(),
            'name' => str($attributes['name'])->squish()->toString(),
            'category' => $attributes['category'] ?? 'WAJIB_NASIONAL',
            'description' => $this->nullableString($attributes['description'] ?? null),
            'weekly_hours' => (int) ($attributes['weekly_hours'] ?? 0),
            'sort_order' => (int) ($attributes['sort_order'] ?? 0),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
        ]);

        $subject->save();

        return $subject->fresh(['institution', 'gradeLevel', 'major']);
    }

    public function saveOffering(array $attributes, ?string $offeringId = null): SubjectOffering
    {
        $offering = $offeringId
            ? SubjectOffering::query()->findOrFail($offeringId)
            : new SubjectOffering;

        $offering->fill([
            'subject_id' => $attributes['subject_id'],
            'curriculum_id' => $attributes['curriculum_id'],
            'grade_level_id' => $attributes['grade_level_id'],
            'major_id' => $this->nullableString($attributes['major_id'] ?? null),
            'academic_period_id' => $this->nullableString($attributes['academic_period_id'] ?? null),
            'weekly_jp' => (int) ($attributes['weekly_jp'] ?? 0),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
        ]);

        $offering->save();

        return $offering->fresh(['subject', 'curriculum', 'gradeLevel', 'major', 'academicPeriod']);
    }

    public function toggleStatus(string $subjectId): AcademicSubject
    {
        $subject = AcademicSubject::query()->findOrFail($subjectId);

        $subject->update([
            'is_active' => ! $subject->is_active,
        ]);

        return $subject->fresh(['institution', 'gradeLevel', 'major']);
    }

    public function recordLabel(AcademicSubject $subject): string
    {
        return "{$subject->name} ({$subject->code})";
    }

    public function recordMeta(AcademicSubject $subject): string
    {
        return collect([
            $subject->institution?->name ?? 'Semua instansi',
            $subject->gradeLevel?->name ?? 'Semua tingkat',
            $subject->major?->name ?? 'Semua jurusan',
            number_format($subject->weekly_hours, 0, ',', '.').' JP',
        ])->implode(' · ');
    }

    protected function nullableString(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return blank($value) ? null : (string) $value;
    }
}
