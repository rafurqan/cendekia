<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,categoryFilter,perPage,gotoPage,nextPage,previousPage';
        $exportUrl = route('audit-logs.export', array_filter([
            'search' => $search,
            'category' => $categoryFilter,
        ], fn ($value) => filled($value)));
    @endphp

    <section class="rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4 shadow-sm">
        <h3 class="text-base font-semibold text-blue-900">Best practice yang dipakai</h3>
        <p class="mt-2 text-sm leading-6 text-blue-800">
            Event dipakai sebagai sinyal internal aplikasi, sedangkan yang dipersist ke database hanya audit log yang sudah disanitasi. File, base64, dan payload besar tidak ikut disimpan.
        </p>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Riwayat Audit</h3>
                    <p class="mt-1 text-sm text-slate-500">Pantau aktivitas auth, perubahan user, dan perubahan role dari satu tempat.</p>
                </div>

                <a
                    href="{{ $exportUrl }}"
                    class="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-100"
                    wire:loading.class="pointer-events-none opacity-50"
                    wire:target="{{ $tableLoadingTargets }}"
                >
                    Download CSV
                </a>
            </div>

            <div class="mt-5 grid gap-3 lg:grid-cols-[minmax(0,1fr)_180px_160px]">
                <x-admin.search-input
                    id="audit-search"
                    label="Cari aktivitas"
                    placeholder="Contoh: users.created, login"
                    wire:model.live.debounce.300ms="search"
                    wire:loading.attr="disabled"
                    wire:target="{{ $tableLoadingTargets }}"
                />

                <div>
                    <label for="audit-category" class="mb-2 block text-sm font-medium text-slate-700">Kategori</label>
                    <select
                        id="audit-category"
                        wire:model.live="categoryFilter"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                        <option value="">Semua kategori</option>
                        @foreach ($categoryOptions as $category)
                            <option value="{{ $category }}">{{ str($category)->title() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="audit-per-page" class="mb-2 block text-sm font-medium text-slate-700">Per halaman</label>
                    <select
                        id="audit-per-page"
                        wire:model.live="perPage"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="{{ $tableLoadingTargets }}">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Waktu</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Event</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Aktor</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Subjek</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Ringkasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($auditLogResult->items() as $log)
                                <tr wire:key="audit-log-row-{{ $log->id }}" class="align-top">
                                    <td class="px-6 py-4 text-slate-500">
                                        {{ $log->happened_at?->timezone(config('app.timezone'))->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-900">{{ $log->event_name }}</div>
                                        <div class="mt-1 text-xs uppercase tracking-[0.18em] text-slate-500">{{ $log->category }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">
                                        {{ $log->actor?->name ?? 'System' }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">
                                        {{ $log->subject_label ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-slate-800">{{ $log->description }}</div>
                                        @if (! empty($log->changes))
                                            <div class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-500">
                                                {{ json_encode($log->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm">
                                            <h4 class="text-base font-semibold text-slate-900">Audit log belum ditemukan</h4>
                                            <p class="mt-2 text-sm text-slate-500">Coba ubah pencarian atau filter kategori untuk melihat aktivitas yang sudah direkam.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Menampilkan {{ $auditLogResult->from() ?? 0 }}-{{ $auditLogResult->to() ?? 0 }}
                        dari {{ number_format($auditLogResult->total()) }} log
                    </p>

                    {{ $auditLogResult->paginator()->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton :rows="6" :columns="5" class="shadow-none" />
            </div>
        </div>
    </section>
</div>
