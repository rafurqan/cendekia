<?php

namespace App\Repositories;

use App\Support\Pagination\PaginationDefaults;
use App\Support\Results\PaginatedResult;
use App\Support\Results\SingleResult;
use Illuminate\Database\Eloquent\Builder;

abstract class EloquentRepository
{
    protected function paginate(Builder $query, int $page, ?int $perPage = null): PaginatedResult
    {
        $paginator = $query->paginate(
            perPage: PaginationDefaults::sanitize($perPage),
            page: $page,
        );

        return PaginatedResult::fromPaginator($paginator);
    }

    protected function single(mixed $data): SingleResult
    {
        return SingleResult::from($data);
    }
}
