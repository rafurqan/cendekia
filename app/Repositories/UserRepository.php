<?php

namespace App\Repositories;

use App\Models\User;
use App\Support\Results\PaginatedResult;
use App\Support\Results\SingleResult;

class UserRepository extends EloquentRepository
{
    public function paginateForManagement(
        string $search = '',
        string $status = '',
        string $role = '',
        int $page = 1,
        ?int $perPage = null,
    ): PaginatedResult {
        $query = User::query()
            ->with('profileable', 'roles')
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($userQuery) use ($search): void {
                    $userQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->when($role !== '', fn ($builder) => $builder->role($role))
            ->orderBy('name');

        return $this->paginate($query, $page, $perPage);
    }

    public function findById(string $id): SingleResult
    {
        return $this->single(
            User::query()->with('profileable', 'roles')->find($id)
        );
    }
}
