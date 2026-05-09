@props([
    'variant' => 'default',
    'icon' => null,
    'label' => null,
    'type' => 'button',
    'href' => null,
    'navigate' => false,
])

@php
    $variantClasses = match ($variant) {
        'danger' => 'text-rose-600 hover:bg-rose-600 hover:text-white focus:ring-rose-500',
        'primary' => 'text-emerald-700 hover:bg-white hover:text-emerald-800 focus:ring-emerald-500',
        default => 'text-slate-600 hover:bg-white hover:text-slate-950 focus:ring-emerald-500',
    };
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        @if ($navigate) wire:navigate @endif
        {{ $attributes->class("flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold transition hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-1 {$variantClasses}") }}
    >
@else
    <button
        type="{{ $type }}"
        {{ $attributes->class("flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold transition hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-1 {$variantClasses}") }}
    >
@endif
    @if ($icon === 'edit')
        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path d="m13.586 3.586 2.828 2.828-8.486 8.486-3.182.354.354-3.182 8.486-8.486Z" />
            <path d="M15 2.172a2 2 0 0 1 2.828 2.828l-.707.707-2.828-2.828.707-.707Z" />
            <path d="M4 17a1 1 0 0 1 1-1h10a1 1 0 1 1 0 2H5a1 1 0 0 1-1-1Z" />
        </svg>
    @elseif ($icon === 'trash')
        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M8.75 2A1.75 1.75 0 0 0 7 3.75V4H4.25a.75.75 0 0 0 0 1.5h.3l.86 10.32A2.25 2.25 0 0 0 7.66 18h4.68a2.25 2.25 0 0 0 2.25-2.18l.86-10.32h.3a.75.75 0 0 0 0-1.5H13v-.25A1.75 1.75 0 0 0 11.25 2h-2.5ZM8.5 4v-.25a.25.25 0 0 1 .25-.25h2.5a.25.25 0 0 1 .25.25V4h-3Zm.25 4a.75.75 0 0 1 .75.75v5a.75.75 0 0 1-1.5 0v-5A.75.75 0 0 1 8.75 8Zm3.25.75a.75.75 0 0 0-1.5 0v5a.75.75 0 0 0 1.5 0v-5Z" clip-rule="evenodd" />
        </svg>
    @elseif ($icon === 'view')
        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path d="M10 4.5c-4.2 0-7.2 3.35-8.25 5.5C2.8 12.15 5.8 15.5 10 15.5s7.2-3.35 8.25-5.5C17.2 7.85 14.2 4.5 10 4.5Zm0 8a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5Z" />
        </svg>
    @endif

    {{ $label ?? $slot }}

@if ($href)
    </a>
@else
    </button>
@endif
