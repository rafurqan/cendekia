@props([
    'name' => 'User',
    'src' => null,
    'initials' => null,
    'textClass' => 'text-sm',
])

@php
    $resolvedInitials = $initials;

    if (blank($resolvedInitials)) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];

        $resolvedInitials = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }

    $resolvedInitials = $resolvedInitials !== '' ? $resolvedInitials : 'U';
@endphp

<div {{ $attributes->class('inline-flex items-center justify-center overflow-hidden bg-emerald-100 text-emerald-700') }}>
    @if ($src)
        <img src="{{ $src }}" alt="Foto profil {{ $name }}" class="h-full w-full object-cover">
    @else
        <span class="font-semibold {{ $textClass }}">{{ $resolvedInitials }}</span>
    @endif
</div>
