<?php

namespace App\Repositories;

use App\Models\StaffProfile;
use App\Support\Results\PaginatedResult;
use App\Support\Results\SingleResult;

class StaffProfileRepository extends EloquentRepository
{
    public function paginateForManagement(
        string $search = '',
        string $status = '',
        string $institutionId = '',
        string $staffTypeId = '',
        int $page = 1,
        ?int $perPage = null,
    ): PaginatedResult {
        $query = StaffProfile::query()
            ->with([
                'institution:id,name',
                'staffType:id,name',
                'memberCard:id,cardable_type,cardable_id,card_number',
                'user:id,email,profileable_type,profileable_id',
            ])
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($staffQuery) use ($search): void {
                    $staffQuery
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('employee_number', 'like', '%'.$search.'%')
                        ->orWhere('identity_number', 'like', '%'.$search.'%')
                        ->orWhereHas('memberCard', fn ($cardQuery) => $cardQuery->where('card_number', 'like', '%'.$search.'%'));
                });
            })
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->when($institutionId !== '', fn ($builder) => $builder->where('institution_id', $institutionId))
            ->when($staffTypeId !== '', fn ($builder) => $builder->where('staff_type_id', $staffTypeId))
            ->orderBy('full_name');

        return $this->paginate($query, $page, $perPage);
    }

    public function findById(string $id): SingleResult
    {
        return $this->single(
            StaffProfile::query()
                ->with(['institution', 'rankGroup', 'educationLevel', 'staffType', 'memberCard', 'user'])
                ->find($id)
        );
    }
}
