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
        string $status = '',
        int $page = 1,
        ?int $perPage = null,
    ): PaginatedResult {
        $query = PpdbRegistration::query()
            ->with([
                'institution',
                'setting',
                'academicYear',
                'student.memberCard',
                'payments',
            ])
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($registrationQuery) use ($search): void {
                    $registrationQuery
                        ->where('registration_number', 'like', '%'.$search.'%')
                        ->orWhere('invoice_number', 'like', '%'.$search.'%')
                        ->orWhere('applicant_name', 'like', '%'.$search.'%')
                        ->orWhere('applicant_email', 'like', '%'.$search.'%')
                        ->orWhere('applicant_phone', 'like', '%'.$search.'%');
                });
            })
            ->when($institutionId !== '', fn ($builder) => $builder->where('institution_id', $institutionId))
            ->when($academicYearId !== '', fn ($builder) => $builder->where('academic_year_id', $academicYearId))
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->orderByDesc('submitted_at');

        return $this->paginate($query, $page, $perPage);
    }

    public function findById(string $id): SingleResult
    {
        return $this->single(
            PpdbRegistration::query()
                ->with([
                    'institution',
                    'setting',
                    'academicYear',
                    'reviewer',
                    'student.memberCard',
                    'converter',
                    'payments.recorder',
                    'payments.voider',
                ])
                ->find($id)
        );
    }
}
