<?php

namespace Tests\Unit\Support;

use App\Support\Results\PaginatedResult;
use App\Support\Results\SingleResult;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class QueryResultObjectsTest extends TestCase
{
    public function test_paginated_result_exposes_items_and_meta(): void
    {
        $paginator = new LengthAwarePaginator(
            items: new Collection(['row-1', 'row-2']),
            total: 25,
            perPage: 10,
            currentPage: 2,
        );

        $result = PaginatedResult::fromPaginator($paginator);

        $this->assertSame(['row-1', 'row-2'], $result->items()->all());
        $this->assertSame([
            'total' => 25,
            'per_page' => 10,
            'current_page' => 2,
            'last_page' => 3,
            'from' => 11,
            'to' => 12,
        ], $result->meta());
    }

    public function test_single_result_tracks_found_state(): void
    {
        $found = SingleResult::from(['id' => 1]);
        $missing = SingleResult::from(null);

        $this->assertTrue($found->found());
        $this->assertSame(['id' => 1], $found->data());
        $this->assertFalse($missing->found());
        $this->assertNull($missing->data());
    }
}
