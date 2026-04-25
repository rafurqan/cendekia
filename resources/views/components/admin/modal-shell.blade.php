@props([
    'title',
    'description' => null,
    'maxWidth' => '3xl',
    'target' => null,
    'message' => 'Memproses...',
    'closeAction' => null,
])

@php
    $maxWidthClass = [
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        '4xl' => 'max-w-4xl',
    ][$maxWidth] ?? 'max-w-3xl';
@endphp

<div class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6">
    <div class="fixed inset-0 bg-slate-900/55"></div>

    <div class="relative flex min-h-full items-center justify-center">
        <div class="relative w-full {{ $maxWidthClass }} rounded-3xl bg-white shadow-2xl">
            @if ($target)
                <x-admin.loading-overlay :target="$target" :message="$message" />
            @endif

            <div class="border-b border-slate-200 bg-[linear-gradient(135deg,_rgba(255,255,255,1),_rgba(240,253,244,0.95))] px-6 py-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="max-w-3xl">
                        <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                            Form Pengaturan
                        </div>
                        <h3 class="mt-4 text-xl font-semibold text-slate-900">{{ $title }}</h3>

                        @if (filled($description))
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $description }}</p>
                        @endif
                    </div>

                    @if (filled($closeAction))
                        <button
                            type="button"
                            wire:click="{{ $closeAction }}"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-500 transition hover:border-slate-300 hover:text-slate-700"
                        >
                            <span class="sr-only">Tutup</span>
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M4.22 4.22a.75.75 0 0 1 1.06 0L10 8.94l4.72-4.72a.75.75 0 1 1 1.06 1.06L11.06 10l4.72 4.72a.75.75 0 1 1-1.06 1.06L10 11.06l-4.72 4.72a.75.75 0 1 1-1.06-1.06L8.94 10 4.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    @endif
                </div>
            </div>

            <div class="px-6 py-5">
                @if ($errors->any())
                    <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold">Ada data yang perlu diperbaiki.</p>
                        <ul class="mt-2 space-y-1 text-rose-700">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </div>
    </div>
</div>
