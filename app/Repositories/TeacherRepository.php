<?php

namespace App\Repositories;

use App\Models\Teacher;
use App\Support\Results\PaginatedResult;
use App\Support\Results\SingleResult;

class TeacherRepository extends EloquentRepository
{
    public function paginateForManagement(
        string $search = '',
        string $status = '',
        string $institutionId = '',
        string $teacherTypeId = '',
        int $page = 1,
        ?int $perPage = null,
    ): PaginatedResult {
        $query = Teacher::query()
            ->with([
                'institution:id,name',
                'teacherType:id,name',
                'memberCard:id,cardable_type,cardable_id,card_number',
                'user:id,email,profileable_type,profileable_id',
            ])
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($teacherQuery) use ($search): void {
                    $teacherQuery
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('employee_number', 'like', '%'.$search.'%')
                        ->orWhere('identity_number', 'like', '%'.$search.'%')
                        ->orWhere('nuptk', 'like', '%'.$search.'%')
                        ->orWhereHas('memberCard', fn ($cardQuery) => $cardQuery->where('card_number', 'like', '%'.$search.'%'));
                });
            })
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->when($institutionId !== '', fn ($builder) => $builder->where('institution_id', $institutionId))
            ->when($teacherTypeId !== '', fn ($builder) => $builder->where('teacher_type_id', $teacherTypeId))
            ->orderBy('full_name');

        return $this->paginate($query, $page, $perPage);
    }

    public function findById(string $id): SingleResult
    {
        return $this->single(
            Teacher::query()
                ->with(['institution', 'rankGroup', 'educationLevel', 'teacherType', 'memberCard', 'user'])
                ->find($id)
        );
    }
}
