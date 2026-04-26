<?php

namespace App\Support\MasterData;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class MasterDataSelectOptions
{
    /**
     * @param  string|array<int, string>|null  $selectedIds
     * @param  array<int, array{0: string, 1: 'asc'|'desc'}>  $orderBy
     * @return Collection<int, object>
     */
    public static function forQuery(Builder $query, string|array|null $selectedIds = null, array $orderBy = [['sort_order', 'asc'], ['name', 'asc']]): Collection
    {
        $selected = collect(Arr::wrap($selectedIds))
            ->filter(fn (mixed $value): bool => filled($value))
            ->map(fn (mixed $value): string => (string) $value)
            ->values()
            ->all();

        $model = $query->getModel();
        $activeColumn = $model->qualifyColumn('is_active');
        $keyColumn = $model->qualifyColumn($model->getKeyName());

        $query->where(function (Builder $builder) use ($activeColumn, $keyColumn, $selected): void {
            $builder->where($activeColumn, true);

            if ($selected !== []) {
                $builder->orWhereIn($keyColumn, $selected);
            }
        });

        $query->orderByDesc('is_active');

        foreach ($orderBy as [$column, $direction]) {
            $query->orderBy($column, $direction);
        }

        return $query->get();
    }
}
