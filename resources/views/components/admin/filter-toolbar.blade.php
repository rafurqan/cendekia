@props([
    'filtersClass' => 'grid-cols-2 md:grid-cols-3 xl:grid-cols-5',
    'actionsClass' => 'sm:grid-cols-2',
    'marginClass' => 'mt-5',
])

<div {{ $attributes->class($marginClass.' rounded-2xl border border-slate-200 bg-slate-50/70 p-4') }}>
    @isset($search)
        <div class="grid gap-3">
            {{ $search }}
        </div>
    @endisset

    @isset($filters)
        <div class="mt-3 grid gap-3 {{ $filtersClass }}">
            {{ $filters }}
        </div>
    @endisset

    @isset($actions)
        <div class="mt-3 grid gap-3 {{ $actionsClass }}">
            {{ $actions }}
        </div>
    @endisset

    {{ $slot }}
</div>
