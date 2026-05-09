<?php

namespace App\Repositories;

use App\Models\AuditLog;
use App\Support\Results\PaginatedResult;
use Illuminate\Support\Collection;

class AuditLogRepository extends EloquentRepository
{
    public function paginateForIndex(
        string $search = '',
        string $category = '',
        int $page = 1,
        ?int $perPage = null,
    ): PaginatedResult {
        $query = AuditLog::query()
            ->with('actor')
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($auditQuery) use ($search): void {
                    $auditQuery
                        ->where('event_name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhere('subject_label', 'like', '%'.$search.'%');
                });
            })
            ->when($category !== '', fn ($builder) => $builder->where('category', $category))
            ->orderByDesc('happened_at');

        return $this->paginate($query, $page, $perPage);
    }

    /**
     * @return Collection<int, string>
     */
    public function categoryOptions(): Collection
    {
        return AuditLog::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values();
    }
}
