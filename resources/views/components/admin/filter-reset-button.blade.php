@props([
    'action' => 'resetFilters',
    'label' => 'Reset Filter',
])

<button
    type="button"
    wire:click="{{ $action }}"
    {{ $attributes->class('inline-flex h-10 w-full items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1 sm:w-auto') }}
>
    {{ $label }}
</button>
