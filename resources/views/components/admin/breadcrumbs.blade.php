@props([
    'items' => [],
])

@if (count($items) > 0)
    <nav {{ $attributes->class('mb-3') }} aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
            @foreach ($items as $item)
                <li class="flex items-center gap-2">
                    @if (! $loop->first)
                        <svg class="h-4 w-4 text-slate-300" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 0 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    @endif

                    @if ($item['url'])
                        <a href="{{ $item['url'] }}" wire:navigate class="font-medium text-slate-500 transition hover:text-emerald-700">
                            {{ $item['label'] }}
                        </a>
                    @else
                        <span class="font-semibold text-slate-800">{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
