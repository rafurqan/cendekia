@props([
    'onLabel' => 'Ya',
    'offLabel' => 'Tidak',
    'checked' => null,
    'showLabel' => true,
])

@php
    $isChecked = is_null($checked) ? false : (bool) $checked;
@endphp

<label class="inline-flex cursor-pointer items-center gap-2 select-none">
    <span class="relative inline-flex h-6 w-11 items-center">
        <input type="checkbox" @checked($isChecked) {{ $attributes->class('peer sr-only') }}>
        <span class="absolute inset-0 rounded-full bg-slate-300 transition-colors duration-200 peer-checked:bg-emerald-600 peer-focus:ring-2 peer-focus:ring-emerald-200 peer-disabled:opacity-60"></span>
        <span class="absolute left-1 top-1 h-4 w-4 transform rounded-full bg-white transition-transform duration-200 ease-in-out peer-checked:translate-x-5"></span>
    </span>
    @if ($showLabel)
        <span @class([
            'min-w-[2.25rem] text-left text-xs font-medium text-slate-500 peer-checked:hidden peer-disabled:text-slate-400',
            'hidden' => $isChecked,
        ])>
            {{ $offLabel }}
        </span>
        <span @class([
            'min-w-[2.25rem] text-left text-xs font-medium text-emerald-700 peer-checked:inline peer-disabled:text-slate-400',
            'hidden' => ! $isChecked,
        ])>
            {{ $onLabel }}
        </span>
    @endif
</label>
