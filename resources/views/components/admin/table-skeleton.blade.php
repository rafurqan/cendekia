@props([
    'rows' => 6,
    'columns' => 6,
])

<div {{ $attributes->class('animate-pulse rounded-2xl border border-slate-200 bg-white shadow-sm') }}>
    <div class="border-b border-slate-200 bg-slate-50 px-6 py-4">
        <div class="grid gap-4" style="grid-template-columns: repeat({{ $columns }}, minmax(0, 1fr));">
            @for ($column = 0; $column < $columns; $column++)
                <div @class([
                    'h-4 rounded-full bg-slate-200',
                    'ml-auto w-16' => $column === $columns - 1,
                    'w-24' => $column !== $columns - 1,
                ])></div>
            @endfor
        </div>
    </div>

    <div class="divide-y divide-slate-100 px-6">
        @for ($row = 0; $row < $rows; $row++)
            <div class="grid gap-4 py-4" style="grid-template-columns: repeat({{ $columns }}, minmax(0, 1fr));">
                @for ($column = 0; $column < $columns; $column++)
                    <div class="space-y-2">
                        <div @class([
                            'h-4 rounded-full bg-slate-200',
                            'w-4/5' => $column === 0,
                            'w-3/4' => $column !== 0,
                        ])></div>
                        @if ($column === 0)
                            <div class="h-3 rounded-full bg-slate-100 w-2/3"></div>
                        @endif
                    </div>
                @endfor
            </div>
        @endfor
    </div>
</div>
