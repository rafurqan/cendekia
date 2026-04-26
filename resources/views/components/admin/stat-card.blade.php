@props([
    'label',
    'value',
    'helper' => null,
    'tone' => 'slate',
])

@php
    $styles = [
        'slate' => [
            'card' => 'border-slate-200 bg-white',
            'label' => 'text-slate-500',
            'value' => 'text-slate-900',
            'helper' => 'text-slate-500',
        ],
        'emerald' => [
            'card' => 'border-emerald-200 bg-emerald-50',
            'label' => 'text-emerald-700',
            'value' => 'text-emerald-950',
            'helper' => 'text-emerald-700',
        ],
        'amber' => [
            'card' => 'border-amber-200 bg-amber-50',
            'label' => 'text-amber-700',
            'value' => 'text-amber-950',
            'helper' => 'text-amber-700',
        ],
        'blue' => [
            'card' => 'border-blue-200 bg-blue-50',
            'label' => 'text-blue-700',
            'value' => 'text-blue-950',
            'helper' => 'text-blue-700',
        ],
    ];

    $style = $styles[$tone] ?? $styles['slate'];
@endphp

<div {{ $attributes->class(['flex min-h-20 items-center justify-between gap-3 rounded-lg border px-4 py-3 shadow-sm', $style['card']]) }}>
    <div class="min-w-0">
        <p class="{{ $style['label'] }} text-xs font-semibold uppercase">{{ $label }}</p>

        @if (filled($helper))
            <p class="{{ $style['helper'] }} mt-1 text-xs leading-5">{{ $helper }}</p>
        @endif
    </div>

    <p class="{{ $style['value'] }} max-w-[58%] break-words text-right text-2xl font-semibold leading-tight">
        {{ $value }}
    </p>
</div>
