@props([
    'id',
    'label' => 'Cari',
    'placeholder' => 'Cari data...',
    'containerClass' => '',
])

@php
    $style = trim(($attributes->get('style') ?? '')." background-image: url('data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 20 20%22 fill=%22%2394a3b8%22%3E%3Cpath fill-rule=%22evenodd%22 d=%22M9 3.5a5.5 5.5 0 1 0 3.473 9.764l2.631 2.632a.75.75 0 1 0 1.061-1.061l-2.632-2.631A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z%22 clip-rule=%22evenodd%22/%3E%3C/svg%3E'); background-position: right 1rem center; background-repeat: no-repeat; background-size: 1rem 1rem;");
@endphp

<div class="{{ trim('w-full '.$containerClass) }}">
    <label for="{{ $id }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</label>
    <input
        id="{{ $id }}"
        type="text"
        placeholder="{{ $placeholder }}"
        {{ $attributes->except(['style'])->class('block h-11 w-full rounded-xl border-slate-300 bg-white pl-4 pr-12 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500') }}
        style="{{ $style }}"
    >
</div>
