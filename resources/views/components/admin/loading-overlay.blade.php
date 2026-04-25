@props([
    'target' => null,
    'message' => 'Memproses...',
    'viewport' => false,
])

@php
    $overlayClasses = (bool) $viewport
        ? 'fixed inset-0 z-[80] hidden items-center justify-center bg-white/70 p-6 backdrop-blur-sm'
        : 'absolute inset-0 z-20 hidden items-center justify-center rounded-[inherit] bg-white/80 p-6 backdrop-blur-sm';
@endphp

<div {{ $attributes->class($overlayClasses) }} wire:loading.flex @if ($target) wire:target="{{ $target }}" @endif>
    <div class="inline-flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm font-medium text-slate-700 shadow-xl">
        <svg class="h-5 w-5 animate-spin text-emerald-600" viewBox="0 0 24 24" fill="none">
            <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
            <path class="opacity-100" fill="currentColor" d="M22 12a10 10 0 0 0-10-10v3a7 7 0 0 1 7 7h3Z"></path>
        </svg>
        <span>{{ $message }}</span>
    </div>
</div>
