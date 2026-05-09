@props([
    'label' => 'Aksi',
    'align' => 'right',
])

@php
    $alignmentClasses = $align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right';
@endphp

<div {{ $attributes->class('relative flex') }} x-data="{ open: false }" @click.outside="open = false" @close.stop="open = false">
    <button
        type="button"
        class="inline-flex h-9 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
        @click="open = ! open"
        :aria-expanded="open.toString()"
    >
        <span>{{ $label }}</span>
        <svg class="h-3.5 w-3.5 transition" :class="{ 'rotate-180': open }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
        </svg>
    </button>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute {{ $alignmentClasses }} top-full z-50 mt-2 min-w-44 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg"
        style="display: none;"
        @click="open = false"
    >
        {{ $slot }}
    </div>
</div>
