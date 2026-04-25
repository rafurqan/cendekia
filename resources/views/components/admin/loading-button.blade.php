@props([
    'target' => null,
    'loading' => 'Memproses...',
    'variant' => 'primary',
    'type' => 'submit',
])

@php
    $classes = match ($variant) {
        'danger' => 'bg-rose-600 text-white hover:bg-rose-500 disabled:bg-rose-300',
        'outline' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 disabled:border-slate-200 disabled:text-slate-400',
        'secondary' => 'bg-slate-900 text-white hover:bg-slate-800 disabled:bg-slate-400',
        default => 'bg-emerald-600 text-white hover:bg-emerald-500 disabled:bg-emerald-300',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->class("inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-medium transition disabled:cursor-not-allowed $classes") }}
    wire:loading.attr="disabled"
    @if ($target) wire:target="{{ $target }}" @endif
>
    <span class="inline-flex items-center gap-2" wire:loading.remove @if ($target) wire:target="{{ $target }}" @endif>
        {{ trim($slot) !== '' ? $slot : 'Simpan' }}
    </span>

    <span class="hidden items-center gap-2" wire:loading.inline-flex @if ($target) wire:target="{{ $target }}" @endif>
        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
            <path class="opacity-90" fill="currentColor" d="M22 12a10 10 0 0 0-10-10v3a7 7 0 0 1 7 7h3Z"></path>
        </svg>
        <span>{{ $loading }}</span>
    </span>
</button>
