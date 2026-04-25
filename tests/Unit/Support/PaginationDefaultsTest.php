<?php

namespace Tests\Unit\Support;

use App\Support\Pagination\PaginationDefaults;
use Tests\TestCase;

class PaginationDefaultsTest extends TestCase
{
    public function test_default_pagination_options_are_exposed(): void
    {
        $this->assertSame([10, 25, 50, 100], PaginationDefaults::options());
        $this->assertSame(10, PaginationDefaults::defaultPerPage());
    }

    public function test_sanitize_limits_invalid_or_excessive_values(): void
    {
        $this->assertSame(10, PaginationDefaults::sanitize(0));
        $this->assertSame(100, PaginationDefaults::sanitize(999));
        $this->assertSame(25, PaginationDefaults::sanitize(25));
    }
}
