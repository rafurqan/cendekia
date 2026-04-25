<?php

namespace App\Repositories;

use App\Support\Results\PaginatedResult;
use Spatie\Permission\Models\Permission;

class PermissionRepository extends EloquentRepository
{
    public function paginateForCatalog(
        string $search = '',
        string $group = '',
        int $page = 1,
        ?int $perPage = null,
    ): PaginatedResult {
        $query = Permission::query()
            ->with('roles')
            ->withCount('roles')
            ->when($search !== '', fn ($builder) => $builder->where('name', 'like', '%'.$search.'%'))
            ->when($group !== '', fn ($builder) => $builder->where('name', 'like', $group.'.%'))
            ->orderBy('name');

        return $this->paginate($query, $page, $perPage);
    }
}
