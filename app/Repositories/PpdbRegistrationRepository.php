<?php

namespace App\Repositories;

use App\Models\PpdbRegistration;
use App\Support\Results\PaginatedResult;
use App\Support\Results\SingleResult;

class PpdbRegistrationRepository extends EloquentRepository
{
    public function paginateForManagement(
        string $search = '',
        string $institutionId = '',
        string $academicYearId = '',
        int $page = 1,
        ?int $perPage = null,
    ): PaginatedResult {
        $query = PpdbRegistration::query()
            ->with([
                'institution',
                'academicYear',
            ])
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($registrationQuery) use ($search): void {
                    $registrationQuery
                        ->where('registration_number', 'like', '%'.$search.'%')
                        ->orWhere('applicant_name', 'like', '%'.$search.'%')
                        ->orWhere('applicant_email', 'like', '%'.$search.'%')
                        ->orWhere('applicant_phone', 'like', '%'.$search.'%');
                });
            })
            ->when($institutionId !== '', fn ($builder) => $builder->where('institution_id', $institutionId))
            ->when($academicYearId !== '', fn ($builder) => $builder->where('academic_year_id', $academicYearId))
            ->orderByDesc('submitted_at');

        return $this->paginate($query, $page, $perPage);
    }

    public function findById(string $id): SingleResult
    {
        return $this->single(
            PpdbRegistration::query()
                ->with([
                    'institution',
                    'academicYear',
                ])
                ->find($id)
        );
    }
}
