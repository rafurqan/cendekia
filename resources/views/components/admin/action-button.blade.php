@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'bg-slate-900 text-white hover:bg-slate-800',
        'outline' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
        'danger-outline' => 'border border-rose-200 bg-white text-rose-700 hover:bg-rose-50',
        'subtle' => 'text-slate-700 hover:bg-slate-100',
        default => 'bg-emerald-600 text-white hover:bg-emerald-500',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-3 py-2 text-sm',
        'xs' => 'px-3 py-2 text-xs',
        default => 'px-4 py-2.5 text-sm',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->class("inline-flex items-center justify-center rounded-xl font-medium transition disabled:cursor-not-allowed disabled:opacity-60 {$variantClasses} {$sizeClasses}") }}
>
    {{ $slot }}
</button>
