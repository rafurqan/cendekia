<?php

namespace App\Repositories;

use App\Support\Results\PaginatedResult;
use App\Support\Results\SingleResult;
use Spatie\Permission\Models\Role;

class RoleRepository extends EloquentRepository
{
    public function paginateForManagement(
        string $search = '',
        int $page = 1,
        ?int $perPage = null,
    ): PaginatedResult {
        $query = Role::query()
            ->with('permissions')
            ->withCount('permissions')
            ->when($search !== '', fn ($builder) => $builder->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name');

        return $this->paginate($query, $page, $perPage);
    }

    public function findByName(string $name): SingleResult
    {
        return $this->single(
            Role::query()->with('permissions')->where('name', $name)->first()
        );
    }
}
