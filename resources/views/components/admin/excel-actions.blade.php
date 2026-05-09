@props([
    'title' => 'Import/export Excel',
    'description' => 'Gunakan template Excel agar struktur kolom konsisten saat import data awal.',
    'templateHref',
    'exportHref',
    'importAction',
    'inputId',
    'canImport' => true,
])

<div {{ $attributes->class('rounded-2xl border border-slate-200 bg-white p-4 shadow-sm') }}>
    <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
        <div class="flex min-w-0 items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-emerald-100 bg-emerald-50 text-emerald-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M7 3h7l4 4v14H7V3Z" stroke-linejoin="round" />
                    <path d="M14 3v5h4M9.5 13h5M9.5 16h5" stroke-linecap="round" />
                </svg>
            </div>

            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-900">{{ $title }}</p>
                <p class="mt-1 max-w-3xl text-sm leading-5 text-slate-500">{{ $description }}</p>
            </div>
        </div>

        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-end">
            <div class="inline-flex w-full rounded-xl border border-slate-200 bg-slate-50 p-1 shadow-inner sm:w-auto">
                <a
                    href="{{ $templateHref }}"
                    class="inline-flex h-9 flex-1 items-center justify-center gap-2 rounded-lg px-3 text-sm font-semibold text-slate-700 transition hover:bg-white hover:text-emerald-800 hover:shadow-sm sm:flex-none"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M4.75 3A1.75 1.75 0 0 0 3 4.75v10.5C3 16.216 3.784 17 4.75 17h10.5A1.75 1.75 0 0 0 17 15.25V7.5L12.5 3H4.75Zm7.25 1.5L15.5 8H12V4.5ZM6.75 10h6.5a.75.75 0 0 1 0 1.5h-6.5a.75.75 0 0 1 0-1.5Zm0 3h4.5a.75.75 0 0 1 0 1.5h-4.5a.75.75 0 0 1 0-1.5Z" />
                    </svg>
                    Template
                </a>

                <a
                    href="{{ $exportHref }}"
                    class="inline-flex h-9 flex-1 items-center justify-center gap-2 rounded-lg px-3 text-sm font-semibold text-slate-700 transition hover:bg-white hover:text-emerald-800 hover:shadow-sm sm:flex-none"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M10.75 3.75a.75.75 0 0 0-1.5 0v6.69L7.03 8.22a.75.75 0 0 0-1.06 1.06l3.5 3.5a.75.75 0 0 0 1.06 0l3.5-3.5a.75.75 0 1 0-1.06-1.06l-2.22 2.22V3.75Z" />
                        <path d="M4.5 13.75a.75.75 0 0 1 .75.75v.75h9.5v-.75a.75.75 0 0 1 1.5 0v.75A1.75 1.75 0 0 1 14.5 17h-9a1.75 1.75 0 0 1-1.75-1.75v-.75a.75.75 0 0 1 .75-.75Z" />
                    </svg>
                    Export
                </a>
            </div>

            @if ($canImport)
                <form
                    method="POST"
                    action="{{ $importAction }}"
                    enctype="multipart/form-data"
                    x-data="{ fileName: '' }"
                    class="flex min-w-0 flex-col gap-2 sm:flex-row sm:items-center"
                >
                    @csrf

                    <input
                        id="{{ $inputId }}"
                        name="import_file"
                        type="file"
                        accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                        required
                        x-on:change="fileName = $event.target.files[0]?.name || ''"
                        class="sr-only"
                    >

                    <label
                        for="{{ $inputId }}"
                        class="inline-flex h-10 min-w-0 cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-white px-3.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50/40 hover:text-emerald-800 sm:w-52"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M10.75 12.25a.75.75 0 0 1-1.5 0V5.56L7.03 7.78a.75.75 0 0 1-1.06-1.06l3.5-3.5a.75.75 0 0 1 1.06 0l3.5 3.5a.75.75 0 0 1-1.06 1.06l-2.22-2.22v6.69Z" />
                            <path d="M4.5 13.75a.75.75 0 0 1 .75.75v.75h9.5v-.75a.75.75 0 0 1 1.5 0v.75A1.75 1.75 0 0 1 14.5 17h-9a1.75 1.75 0 0 1-1.75-1.75v-.75a.75.75 0 0 1 .75-.75Z" />
                        </svg>
                        <span class="min-w-0 truncate" x-text="fileName || 'Pilih file .xlsx'">Pilih file .xlsx</span>
                    </label>

                    <button
                        type="submit"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                    >
                        Import
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
