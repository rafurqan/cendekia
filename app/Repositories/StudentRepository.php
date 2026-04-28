<?php

namespace App\Repositories;

use App\Models\Student;
use App\Support\Results\PaginatedResult;
use App\Support\Results\SingleResult;

class StudentRepository extends EloquentRepository
{
    public function paginateForManagement(
        string $search = '',
        string $status = '',
        string $institutionId = '',
        string $academicYearId = '',
        string $gradeLevelId = '',
        int $page = 1,
        ?int $perPage = null,
    ): PaginatedResult {
        $query = Student::query()
            ->with([
                'institution',
                'academicYear',
                'gradeLevel',
                'classroom',
                'major',
                'dormRoom',
                'memberCard',
                'tags',
                'classroomAssignments.classroom',
                'guardians.parentProfile.occupation',
                'user',
            ])
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($studentQuery) use ($search): void {
                    $studentQuery
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('nis', 'like', '%'.$search.'%')
                        ->orWhere('nisn', 'like', '%'.$search.'%')
                        ->orWhere('identity_number', 'like', '%'.$search.'%')
                        ->orWhere('kip_number', 'like', '%'.$search.'%')
                        ->orWhereHas('memberCard', fn ($cardQuery) => $cardQuery->where('card_number', 'like', '%'.$search.'%'));
                });
            })
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->when($institutionId !== '', fn ($builder) => $builder->where('institution_id', $institutionId))
            ->when($academicYearId !== '', fn ($builder) => $builder->where('academic_year_id', $academicYearId))
            ->when($gradeLevelId !== '', fn ($builder) => $builder->where('grade_level_id', $gradeLevelId))
            ->orderBy('full_name');

        return $this->paginate($query, $page, $perPage);
    }

    public function findById(string $id): SingleResult
    {
        return $this->single(
            Student::query()
                ->with([
                    'institution',
                    'academicYear',
                    'gradeLevel',
                    'classroom',
                    'major',
                    'dormRoom',
                    'memberCard',
                    'tags',
                    'classroomAssignments.classroom',
                    'guardians.parentProfile.occupation',
                    'user',
                ])
                ->find($id)
        );
    }
}
