<?php

namespace App\Support\Pagination;

class PaginationDefaults
{
    public static function defaultPerPage(): int
    {
        return self::sanitize(config('cendekia.pagination.default_per_page', 10));
    }

    /**
     * @return array<int, int>
     */
    public static function options(): array
    {
        $options = config('cendekia.pagination.per_page_options', [10, 25, 50, 100]);

        return collect($options)
            ->map(fn (mixed $value): int => (int) $value)
            ->filter(fn (int $value): bool => $value > 0 && $value <= self::maxPerPage())
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    public static function sanitize(?int $perPage): int
    {
        if (! $perPage || $perPage < 1) {
            return self::defaultOption();
        }

        return min($perPage, self::maxPerPage());
    }

    public static function maxPerPage(): int
    {
        return max(1, (int) config('cendekia.pagination.max_per_page', 100));
    }

    protected static function defaultOption(): int
    {
        $default = (int) config('cendekia.pagination.default_per_page', 10);

        if ($default > 0 && $default <= self::maxPerPage()) {
            return $default;
        }

        return 10;
    }
}
