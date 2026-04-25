<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total pendaftar</p>
            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($stats['total']) }}</p>
            <p class="mt-2 text-sm text-slate-500">Seluruh submit form PPDB dari semua instansi.</p>
        </div>

        <div class="rounded-2xl border border-cyan-200 bg-cyan-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-cyan-700">Masuk hari ini</p>
            <p class="mt-3 text-3xl font-semibold text-cyan-900">{{ number_format($stats['today']) }}</p>
            <p class="mt-2 text-sm text-cyan-700">Pendaftar baru yang dikirim pada hari ini.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Instansi aktif</p>
            <p class="mt-3 text-3xl font-semibold text-emerald-900">{{ number_format($stats['institutions']) }}</p>
            <p class="mt-2 text-sm text-emerald-700">Jumlah instansi yang sudah menerima submit pendaftaran.</p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Daftar Pendaftar</h3>
                <p class="mt-1 text-sm text-slate-500">Halaman ini hanya menampilkan data yang sudah diisi calon siswa dari form PPDB sesuai setting instansi.</p>
            </div>

            <div class="mt-5 grid gap-3 lg:grid-cols-3">
                <div>
                    <label for="ppdb-registration-search" class="mb-2 block text-sm font-medium text-slate-700">Cari</label>
                    <input
                        id="ppdb-registration-search"
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Nomor pendaftaran, nama, email, no HP"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="search,institutionFilter,academicYearFilter,perPage,gotoPage,nextPage,previousPage"
                    >
                </div>

                <div>
                    <label for="ppdb-registration-institution-filter" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                    <select
                        id="ppdb-registration-institution-filter"
                        wire:model.live="institutionFilter"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="search,institutionFilter,academicYearFilter,perPage,gotoPage,nextPage,previousPage"
                    >
                        <option value="">Semua instansi</option>
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ppdb-registration-academic-year-filter" class="mb-2 block text-sm font-medium text-slate-700">Tahun ajaran</label>
                    <select
                        id="ppdb-registration-academic-year-filter"
                        wire:model.live="academicYearFilter"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="search,institutionFilter,academicYearFilter,perPage,gotoPage,nextPage,previousPage"
                    >
                        <option value="">Semua tahun ajaran</option>
                        @foreach ($academicYears as $academicYear)
                            <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ppdb-registration-per-page" class="mb-2 block text-sm font-medium text-slate-700">Per halaman</label>
                    <select
                        id="ppdb-registration-per-page"
                        wire:model.live="perPage"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="search,institutionFilter,academicYearFilter,perPage,gotoPage,nextPage,previousPage"
                    >
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="search,institutionFilter,academicYearFilter,perPage,gotoPage,nextPage,previousPage">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Pendaftaran</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Pendaftar</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Kontak</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Dikirim</th>
                                <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($registrationResult->items() as $registration)
                                <tr wire:key="ppdb-registration-row-{{ $registration->id }}">
                                    <td class="px-6 py-4 align-top">
                                        <div class="font-medium text-slate-900">{{ $registration->registration_number }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $registration->academicYear?->name ?? 'Tahun ajaran belum dipilih' }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top">
                                        <div class="font-medium text-slate-900">{{ $registration->applicant_name }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $registration->applicant_email ?: 'Email belum diisi' }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-700">
                                        {{ $registration->institution?->name ?? 'Instansi tidak ditemukan' }}
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-700">
                                        {{ $registration->applicant_phone ?: '-' }}
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-700">
                                        {{ $registration->submitted_at?->format('d M Y H:i') ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <button
                                            type="button"
                                            wire:click="showDetails('{{ $registration->id }}')"
                                            class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                                        >
                                            Lihat Detail
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm">
                                            <h4 class="text-base font-semibold text-slate-900">Belum ada pendaftar yang cocok</h4>
                                            <p class="mt-2 text-sm text-slate-500">Coba ubah filter atau tunggu sampai ada form PPDB yang dikirim oleh calon siswa.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Menampilkan {{ $registrationResult->from() ?? 0 }}-{{ $registrationResult->to() ?? 0 }}
                        dari {{ number_format($registrationResult->total()) }} pendaftar
                    </p>

                    {{ $registrationResult->paginator()->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="search,institutionFilter,academicYearFilter,perPage,gotoPage,nextPage,previousPage">
                <x-admin.table-skeleton :rows="6" :columns="6" class="shadow-none" />
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Detail Isian Pendaftar</h3>
                    <p class="mt-1 text-sm text-slate-500">Tampilan ini membaca snapshot form saat pendaftaran dikirim, jadi perbedaan antar instansi tetap bisa dilihat apa adanya.</p>
                </div>

                @if ($selectedRegistration)
                    <button
                        type="button"
                        wire:click="clearDetails"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:text-slate-900"
                    >
                        Tutup Detail
                    </button>
                @endif
            </div>
        </div>

        <div class="px-6 py-6">
            @if ($selectedRegistration)
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                    <div class="font-semibold">{{ $selectedRegistration->registration_number }} · {{ $selectedRegistration->applicant_name }}</div>
                    <div class="mt-1 text-emerald-800">{{ $selectedRegistration->institution?->name ?? '-' }} · {{ $selectedRegistration->submitted_at?->format('d M Y H:i') ?? '-' }}</div>
                </div>

                <div class="mt-6 space-y-6">
                    @foreach (data_get($selectedRegistration->form_schema_snapshot, 'sections', []) as $section)
                        <section class="rounded-2xl border border-slate-200">
                            <div class="border-b border-slate-200 px-5 py-4">
                                <h4 class="text-base font-semibold text-slate-900">{{ $section['title'] }}</h4>
                                @if (filled($section['description'] ?? null))
                                    <p class="mt-1 text-sm text-slate-500">{{ $section['description'] }}</p>
                                @endif
                            </div>

                            <div class="divide-y divide-slate-100">
                                @foreach ($section['fields'] as $field)
                                    @php
                                        $value = data_get($selectedRegistration->submitted_data, $field['key']);
                                        $isStoredFile = is_array($value) && filled($value['path'] ?? null);
                                        $storedFileUrl = $isStoredFile ? $registrationService->storedFileUrl($value) : null;
                                        $displayValue = is_array($value) && array_key_exists('label', $value)
                                            ? $value['label']
                                            : (is_scalar($value) ? (string) $value : null);
                                    @endphp

                                    <div class="grid gap-3 px-5 py-4 lg:grid-cols-[240px_minmax(0,1fr)]">
                                        <div class="text-sm font-medium text-slate-700">{{ $field['label'] }}</div>
                                        <div class="text-sm text-slate-900">
                                            @if ($isStoredFile && $storedFileUrl)
                                                <a href="{{ $storedFileUrl }}" target="_blank" rel="noreferrer" class="inline-flex items-center rounded-xl bg-slate-900 px-3 py-2 text-sm font-medium text-white transition hover:bg-slate-800">
                                                    Buka {{ $value['original_name'] ?? 'File' }}
                                                </a>
                                            @elseif (filled($displayValue))
                                                <div class="whitespace-pre-line">{{ $displayValue }}</div>
                                            @else
                                                <span class="text-slate-400">Tidak diisi</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                    <h4 class="text-base font-semibold text-slate-900">Belum ada detail yang dipilih</h4>
                    <p class="mt-2 text-sm text-slate-500">Klik tombol <span class="font-medium text-slate-700">Lihat Detail</span> pada salah satu pendaftar untuk menampilkan isi form yang sudah dikirim.</p>
                </div>
            @endif
        </div>
    </section>
</div>
