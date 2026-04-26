<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Agenda" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Kegiatan" :value="number_format($stats['activities'])" tone="emerald" />
        <x-admin.stat-card label="Ujian" :value="number_format($stats['exams'])" tone="amber" />
        <x-admin.stat-card label="Libur" :value="number_format($stats['holidays'])" tone="blue" />
        <x-admin.stat-card label="Lokasi" :value="number_format($stats['locations'])" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Filter Kalender</h3>
                <p class="mt-1 text-sm text-slate-500">Pilih periode, instansi, tahun ajaran, dan kategori agenda.</p>
            </div>

            <button type="button" wire:click="resetFilters" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                Reset Filter
            </button>
        </div>

        <div class="grid gap-4 p-6 lg:grid-cols-5">
            <div>
                <label for="calendar-month" class="mb-2 block text-sm font-medium text-slate-700">Bulan</label>
                <select id="calendar-month" wire:model.live="month" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @foreach ($monthOptions as $monthValue => $monthLabel)
                        <option value="{{ $monthValue }}">{{ $monthLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="calendar-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun</label>
                <select id="calendar-year" wire:model.live="year" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @foreach ($yearOptions as $yearOption)
                        <option value="{{ $yearOption }}">{{ $yearOption }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="calendar-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                <select id="calendar-institution" wire:model.live="institutionFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua instansi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="calendar-academic-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                <select id="calendar-academic-year" wire:model.live="academicYearFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="calendar-category" class="mb-2 block text-sm font-medium text-slate-700">Kategori</label>
                <select id="calendar-category" wire:model.live="categoryFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua kategori</option>
                    @foreach ($categoryOptions as $category)
                        <option value="{{ $category->value }}">{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <h3 class="text-lg font-semibold text-slate-900">Daftar Agenda</h3>
            <p class="mt-1 text-sm text-slate-500">Urutan agenda mengikuti tanggal mulai.</p>
        </div>

        <div wire:loading.remove wire:target="month,year,institutionFilter,academicYearFilter,categoryFilter,resetFilters">
            <div class="divide-y divide-slate-100">
                @forelse ($eventRows as $event)
                    <div class="grid gap-4 px-6 py-5 md:grid-cols-[11rem_1fr_auto] md:items-center">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $event->starts_at->translatedFormat('d M Y') }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ $event->starts_at->format('H:i') }}{{ $event->ends_at ? ' - '.$event->ends_at->format('H:i') : '' }}</div>
                        </div>
                        <div>
                            <div class="font-semibold text-slate-900">{{ $event->title }}</div>
                            <div class="mt-1 text-sm text-slate-500">{{ $event->institution?->name ?? '-' }} · {{ $event->location ?? '-' }} · {{ $event->audience ?? '-' }}</div>
                        </div>
                        <x-admin.status-badge :tone="$event->category->tone()">{{ $event->category->label() }}</x-admin.status-badge>
                    </div>
                @empty
                    <p class="px-6 py-10 text-center text-sm text-slate-500">Belum ada agenda untuk filter ini.</p>
                @endforelse
            </div>
        </div>

        <div class="p-6" wire:loading.block wire:target="month,year,institutionFilter,academicYearFilter,categoryFilter,resetFilters">
            <x-admin.table-skeleton rows="5" columns="4" />
        </div>
    </section>
</div>
