<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-4">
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

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-700">Perlu review</p>
            <p class="mt-3 text-3xl font-semibold text-amber-900">{{ number_format($stats['needs_review']) }}</p>
            <p class="mt-2 text-sm text-amber-700">Pendaftar baru atau masih perlu dilengkapi.</p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Daftar Pendaftar</h3>
                <p class="mt-1 text-sm text-slate-500">Halaman ini hanya menampilkan data yang sudah diisi calon siswa dari form PPDB sesuai setting instansi.</p>
            </div>

            <div class="mt-5 grid gap-3 lg:grid-cols-5">
                <x-admin.search-input
                    id="ppdb-registration-search"
                    label="Cari"
                    placeholder="Nomor pendaftaran, nama, email, no HP"
                    wire:model.live.debounce.300ms="search"
                    wire:loading.attr="disabled"
                    wire:target="search,institutionFilter,academicYearFilter,statusFilter,perPage,gotoPage,nextPage,previousPage"
                />

                <div>
                    <label for="ppdb-registration-institution-filter" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                    <select
                        id="ppdb-registration-institution-filter"
                        wire:model.live="institutionFilter"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="search,institutionFilter,academicYearFilter,statusFilter,perPage,gotoPage,nextPage,previousPage"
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
                        wire:target="search,institutionFilter,academicYearFilter,statusFilter,perPage,gotoPage,nextPage,previousPage"
                    >
                        <option value="">Semua tahun ajaran</option>
                        @foreach ($academicYears as $academicYear)
                            <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ppdb-registration-status-filter" class="mb-2 block text-sm font-medium text-slate-700">Status</label>
                    <select
                        id="ppdb-registration-status-filter"
                        wire:model.live="statusFilter"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="search,institutionFilter,academicYearFilter,statusFilter,perPage,gotoPage,nextPage,previousPage"
                    >
                        <option value="">Semua status</option>
                        @foreach ($statusOptions as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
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
                        wire:target="search,institutionFilter,academicYearFilter,statusFilter,perPage,gotoPage,nextPage,previousPage"
                    >
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="search,institutionFilter,academicYearFilter,statusFilter,perPage,gotoPage,nextPage,previousPage">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Pendaftaran</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Pendaftar</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Kontak</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Pembayaran</th>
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
                                    <td class="px-6 py-4 align-top">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                            {{ $registrationService->statusLabel($registration->status, $registration->setting) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-700">
                                        <div class="font-medium text-slate-900">Rp {{ number_format((int) $registration->payment_amount, 0, ',', '.') }}</div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $registrationService->paymentStatusLabel($registration->payment_status) }}
                                            @if ((int) $registration->payment_amount > (int) $registration->paid_amount)
                                                · sisa Rp {{ number_format(max(0, (int) $registration->payment_amount - (int) $registration->paid_amount), 0, ',', '.') }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-700">
                                        {{ $registration->submitted_at?->format('d M Y H:i') ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <x-admin.record-actions class="justify-end">
                                            <x-admin.record-action
                                                icon="view"
                                                label="Lihat Detail"
                                                wire:click="showDetails('{{ $registration->id }}')"
                                                title="Lihat detail pendaftar"
                                                aria-label="Lihat detail pendaftar {{ $registration->applicant_name }}"
                                            />
                                        </x-admin.record-actions>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center">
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

            <div class="p-6" wire:loading.block wire:target="search,institutionFilter,academicYearFilter,statusFilter,perPage,gotoPage,nextPage,previousPage">
                <x-admin.table-skeleton :rows="6" :columns="8" class="shadow-none" />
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
                @if (session('ppdb_applicants_status'))
                    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800">
                        {{ session('ppdb_applicants_status') }}
                    </div>
                @endif

                @if (session('ppdb_applicants_payment'))
                    <div class="mb-6 rounded-2xl border border-cyan-200 bg-cyan-50 px-5 py-4 text-sm font-medium text-cyan-800">
                        {{ session('ppdb_applicants_payment') }}
                    </div>
                @endif

                @if (session('ppdb_applicants_conversion'))
                    <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50 px-5 py-4 text-sm font-medium text-indigo-800">
                        {{ session('ppdb_applicants_conversion') }}
                    </div>
                @endif

                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                    <div class="font-semibold">{{ $selectedRegistration->registration_number }} · {{ $selectedRegistration->applicant_name }}</div>
                    <div class="mt-1 text-emerald-800">{{ $selectedRegistration->institution?->name ?? '-' }} · {{ $selectedRegistration->submitted_at?->format('d M Y H:i') ?? '-' }}</div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <div class="inline-flex rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-emerald-900">{{ $registrationService->statusLabel($selectedRegistration->status, $selectedRegistration->setting) }}</div>
                        <div class="inline-flex rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-emerald-900">{{ $registrationService->paymentStatusLabel($selectedRegistration->payment_status) }}</div>
                        @if ($selectedRegistration->student)
                            <div class="inline-flex rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-emerald-900">Sudah jadi siswa</div>
                        @endif
                    </div>
                </div>

                @if ($canUpdateStatus)
                    <form wire:submit="updateWorkflow" class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <div class="grid gap-4 lg:grid-cols-[260px_minmax(0,1fr)_auto] lg:items-start">
                            <div>
                                <label for="ppdb-selected-status" class="mb-2 block text-sm font-medium text-slate-700">Status pendaftaran</label>
                                <select
                                    id="ppdb-selected-status"
                                    wire:model="status"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    wire:loading.attr="disabled"
                                    wire:target="updateWorkflow"
                                >
                                    @foreach ($workflowStatusOptions as $statusValue => $statusLabel)
                                        <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                                    @endforeach
                                </select>
                                @error('status')
                                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ppdb-internal-notes" class="mb-2 block text-sm font-medium text-slate-700">Catatan internal</label>
                                <textarea
                                    id="ppdb-internal-notes"
                                    wire:model="internalNotes"
                                    rows="3"
                                    placeholder="Contoh: Berkas KK belum jelas, hubungi wali untuk upload ulang."
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    wire:loading.attr="disabled"
                                    wire:target="updateWorkflow"
                                ></textarea>
                                @error('internalNotes')
                                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                                @if ($selectedRegistration->reviewer)
                                    <p class="mt-2 text-xs text-slate-500">Terakhir direview oleh {{ $selectedRegistration->reviewer->name }} pada {{ $selectedRegistration->reviewed_at?->format('d M Y H:i') ?? '-' }}.</p>
                                @endif
                            </div>

                            <div class="lg:pt-7">
                                <button
                                    type="submit"
                                    class="inline-flex w-full items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-70 lg:w-auto"
                                    wire:loading.attr="disabled"
                                    wire:target="updateWorkflow"
                                >
                                    <span wire:loading.remove wire:target="updateWorkflow">Simpan Status</span>
                                    <span wire:loading wire:target="updateWorkflow">Menyimpan...</span>
                                </button>
                            </div>
                        </div>
                    </form>
                @else
                    <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4 text-sm text-slate-600">
                        Akun Anda hanya memiliki akses baca data pendaftar PPDB.
                    </div>
                @endif

                @php
                    $remainingPpdbPayment = max(0, (int) $selectedRegistration->payment_amount - (int) $selectedRegistration->paid_amount);
                    $selectedPaymentComponents = collect(data_get($selectedRegistration->payment_snapshot, 'components', []));
                @endphp
                <section class="mt-6 rounded-2xl border border-cyan-200 bg-cyan-50 p-5">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <h4 class="text-base font-semibold text-cyan-950">Ringkasan Pembayaran PPDB</h4>
                            <p class="mt-1 text-sm text-cyan-800">Nomor pendaftaran, tagihan, status bayar, dan komposisi biaya tersimpan sebagai snapshot saat form dikirim.</p>
                        </div>
                        <div class="inline-flex w-fit rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-cyan-900">
                            {{ $registrationService->paymentStatusLabel($selectedRegistration->payment_status) }}
                        </div>
                    </div>

                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-xl bg-white/70 px-4 py-3">
                            <dt class="font-medium text-cyan-700">Nomor pendaftaran</dt>
                            <dd class="mt-1 font-semibold text-cyan-950">{{ $selectedRegistration->registration_number }}</dd>
                        </div>
                        <div class="rounded-xl bg-white/70 px-4 py-3">
                            <dt class="font-medium text-cyan-700">Total tagihan</dt>
                            <dd class="mt-1 font-semibold text-cyan-950">Rp {{ number_format((int) $selectedRegistration->payment_amount, 0, ',', '.') }}</dd>
                        </div>
                        <div class="rounded-xl bg-white/70 px-4 py-3">
                            <dt class="font-medium text-cyan-700">Sudah dibayar</dt>
                            <dd class="mt-1 font-semibold text-cyan-950">Rp {{ number_format((int) $selectedRegistration->paid_amount, 0, ',', '.') }}</dd>
                        </div>
                        <div class="rounded-xl bg-white/70 px-4 py-3">
                            <dt class="font-medium text-cyan-700">Sisa tagihan</dt>
                            <dd class="mt-1 font-semibold text-cyan-950">Rp {{ number_format($remainingPpdbPayment, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,1fr)_260px]">
                        <div class="rounded-xl bg-white/70 p-4">
                            <div class="text-sm font-semibold text-cyan-950">Komposisi tagihan</div>
                            <div class="mt-3 space-y-2 text-sm">
                                @forelse ($selectedPaymentComponents as $component)
                                    <div class="flex flex-col gap-1 rounded-lg border border-cyan-100 bg-white px-3 py-2 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <div class="font-medium text-slate-900">{{ $component['label'] ?? 'Biaya PPDB' }}</div>
                                            @if (filled($component['description'] ?? null))
                                                <div class="mt-0.5 text-xs text-slate-500">{{ $component['description'] }}</div>
                                            @endif
                                        </div>
                                        <div class="font-semibold text-slate-900">Rp {{ number_format((int) ($component['amount'] ?? 0), 0, ',', '.') }}</div>
                                    </div>
                                @empty
                                    <p class="text-sm text-cyan-800">Belum ada komposisi biaya pada snapshot pendaftaran ini.</p>
                                @endforelse
                            </div>
                        </div>

                        <dl class="rounded-xl bg-white/70 p-4 text-sm">
                            <div>
                                <dt class="font-medium text-cyan-700">Gelombang</dt>
                                <dd class="mt-1 text-cyan-950">{{ data_get($selectedRegistration->payment_snapshot, 'schedule_name', '-') }}</dd>
                            </div>
                            <div class="mt-3">
                                <dt class="font-medium text-cyan-700">Jenis biaya</dt>
                                <dd class="mt-1 text-cyan-950">{{ data_get($selectedRegistration->payment_snapshot, 'billing_type_name', '-') }}</dd>
                            </div>
                            <div class="mt-3">
                                <dt class="font-medium text-cyan-700">Minimum bayar</dt>
                                <dd class="mt-1 text-cyan-950">Rp {{ number_format((int) $selectedRegistration->minimum_payment_amount, 0, ',', '.') }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                @if ($reRegistrationSummary && ($reRegistrationSummary['should_render'] ?? false))
                    @php
                        $reRegistrationComponents = collect($reRegistrationSummary['components'] ?? []);
                        $missingReRegistrationItems = collect($reRegistrationSummary['missing_items'] ?? []);
                    @endphp
                    <section class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <h4 class="text-base font-semibold text-emerald-950">Ringkasan Daftar Ulang</h4>
                                <p class="mt-1 text-sm text-emerald-800">{{ $reRegistrationSummary['description'] }}</p>
                            </div>
                            <div class="inline-flex w-fit rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-emerald-900">
                                {{ $reRegistrationSummary['state_label'] }}
                            </div>
                        </div>

                        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-xl bg-white/75 px-4 py-3">
                                <dt class="font-medium text-emerald-700">Jurusan</dt>
                                <dd class="mt-1 font-semibold text-emerald-950">{{ $reRegistrationSummary['major_name'] }}</dd>
                            </div>
                            <div class="rounded-xl bg-white/75 px-4 py-3">
                                <dt class="font-medium text-emerald-700">Total daftar ulang</dt>
                                <dd class="mt-1 font-semibold text-emerald-950">Rp {{ number_format((int) ($reRegistrationSummary['total_amount'] ?? 0), 0, ',', '.') }}</dd>
                            </div>
                            <div class="rounded-xl bg-white/75 px-4 py-3">
                                <dt class="font-medium text-emerald-700">Data wajib lengkap</dt>
                                <dd class="mt-1 font-semibold text-emerald-950">{{ (int) ($reRegistrationSummary['completed_count'] ?? 0) }} / {{ (int) ($reRegistrationSummary['total_required'] ?? 0) }}</dd>
                            </div>
                            <div class="rounded-xl bg-white/75 px-4 py-3">
                                <dt class="font-medium text-emerald-700">Kekurangan data</dt>
                                <dd class="mt-1 font-semibold text-emerald-950">{{ $missingReRegistrationItems->count() }} item</dd>
                            </div>
                        </dl>

                        <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1fr)_320px]">
                            <div class="rounded-xl bg-white/75 p-4">
                                <div class="text-sm font-semibold text-emerald-950">Komposisi biaya daftar ulang</div>
                                <div class="mt-3 space-y-2 text-sm">
                                    @forelse ($reRegistrationComponents as $component)
                                        <div class="flex flex-col gap-1 rounded-lg border border-emerald-100 bg-white px-3 py-2 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <div class="font-medium text-slate-900">{{ $component['label'] ?? 'Biaya Daftar Ulang' }}</div>
                                                @if (filled($component['description'] ?? null))
                                                    <div class="mt-0.5 text-xs text-slate-500">{{ $component['description'] }}</div>
                                                @endif
                                            </div>
                                            <div class="font-semibold text-slate-900">Rp {{ number_format((int) ($component['amount'] ?? 0), 0, ',', '.') }}</div>
                                        </div>
                                    @empty
                                        <p class="text-sm text-emerald-800">Belum ada komponen biaya daftar ulang yang dikonfigurasi.</p>
                                    @endforelse
                                </div>
                            </div>

                            <div class="rounded-xl bg-white/75 p-4">
                                <div class="text-sm font-semibold text-emerald-950">Data yang perlu dilengkapi</div>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @forelse ($missingReRegistrationItems->take(8) as $item)
                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">{{ $item['label'] }}</span>
                                    @empty
                                        <span class="text-sm text-emerald-800">Semua data wajib pada snapshot form sudah lengkap.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </section>
                @endif

                @if ($canValidatePayment || $canUpdate)
                <div class="mt-6 grid gap-6 xl:grid-cols-2">
                    @if ($canValidatePayment)
                    <form wire:submit="updatePayment" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h4 class="text-base font-semibold text-slate-900">Pembayaran PPDB</h4>
                        <p class="mt-1 text-sm text-slate-500">Catat pembayaran per transaksi. Saldo, status pembayaran, dan jurnal finance akan tersinkron otomatis.</p>

                        <div class="mt-4 grid gap-4 lg:grid-cols-2">
                            <div>
                                <label for="ppdb-payment-amount" class="mb-2 block text-sm font-medium text-slate-700">Nominal pembayaran</label>
                                <input id="ppdb-payment-amount" type="number" min="1" max="{{ $remainingPpdbPayment }}" wire:model="paymentForm.amount" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('paymentForm.amount')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="ppdb-payment-method" class="mb-2 block text-sm font-medium text-slate-700">Metode pembayaran</label>
                                <select id="ppdb-payment-method" wire:model="paymentForm.payment_method" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    @foreach ($paymentMethodOptions as $methodValue => $methodLabel)
                                        <option value="{{ $methodValue }}">{{ $methodLabel }}</option>
                                    @endforeach
                                </select>
                                @error('paymentForm.payment_method')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="ppdb-payment-date" class="mb-2 block text-sm font-medium text-slate-700">Tanggal pembayaran</label>
                                <input id="ppdb-payment-date" type="date" wire:model="paymentForm.paid_at" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('paymentForm.paid_at')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="ppdb-payment-notes" class="mb-2 block text-sm font-medium text-slate-700">Catatan</label>
                                <input id="ppdb-payment-notes" type="text" wire:model="paymentForm.notes" placeholder="Opsional" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('paymentForm.notes')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <button type="submit" @disabled($remainingPpdbPayment <= 0) class="mt-4 inline-flex items-center justify-center rounded-xl bg-cyan-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-cyan-700 disabled:cursor-not-allowed disabled:bg-slate-300" wire:loading.attr="disabled" wire:target="updatePayment">
                            <span wire:loading.remove wire:target="updatePayment">Catat Pembayaran</span>
                            <span wire:loading wire:target="updatePayment">Mencatat...</span>
                        </button>

                        <div class="mt-5 border-t border-slate-200 pt-4">
                            <h5 class="text-sm font-semibold text-slate-900">Histori pembayaran</h5>
                            <div class="mt-3 space-y-3">
                                @forelse ($selectedRegistration->payments->sortByDesc('paid_at') as $payment)
                                    <div class="rounded-xl border {{ $payment->voided_at ? 'border-rose-200 bg-rose-50' : 'border-slate-200 bg-slate-50' }} px-4 py-3 text-sm">
                                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <div class="font-semibold text-slate-900">{{ $payment->receipt_number }} · Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}</div>
                                                <div class="mt-1 text-slate-600">{{ $payment->paid_at?->format('d M Y') ?? '-' }} · {{ $payment->payment_method ?: 'Metode belum diisi' }}</div>
                                                @if ($payment->notes)
                                                    <div class="mt-1 text-slate-500">{{ $payment->notes }}</div>
                                                @endif
                                                @if ($payment->voided_at)
                                                    <div class="mt-2 text-rose-700">Dibatalkan: {{ $payment->void_reason }}</div>
                                                @endif
                                            </div>
                                            @if (! $payment->voided_at)
                                                <button type="button" wire:click="prepareVoidPayment('{{ $payment->id }}')" class="inline-flex items-center justify-center rounded-lg px-3 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-100">
                                                    Batalkan
                                                </button>
                                            @endif
                                        </div>

                                        @if ($voidPaymentId === $payment->id)
                                            <div class="mt-3 rounded-xl border border-rose-200 bg-white p-3">
                                                <label for="ppdb-void-reason-{{ $payment->id }}" class="mb-2 block text-sm font-medium text-slate-700">Alasan pembatalan</label>
                                                <textarea id="ppdb-void-reason-{{ $payment->id }}" wire:model="voidReason" rows="2" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-rose-500 focus:ring-rose-500"></textarea>
                                                @error('voidReason')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                                                <button type="button" wire:click="voidPayment" class="mt-3 inline-flex items-center justify-center rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-700" wire:loading.attr="disabled" wire:target="voidPayment">
                                                    <span wire:loading.remove wire:target="voidPayment">Konfirmasi Pembatalan</span>
                                                    <span wire:loading wire:target="voidPayment">Membatalkan...</span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-500">Belum ada pembayaran yang dicatat.</p>
                                @endforelse
                            </div>
                        </div>
                    </form>
                    @endif

                    @if ($canUpdate)
                    <form wire:submit="convertToStudent" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h4 class="text-base font-semibold text-slate-900">Konversi Jadi Siswa</h4>
                        <p class="mt-1 text-sm text-slate-500">Pendaftar yang diterima dan pembayarannya selesai bisa langsung dibentuk menjadi data siswa aktif dengan nomor kartu.</p>

                        @if ($selectedRegistration->student)
                            <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm text-emerald-900">
                                <div class="font-semibold">Sudah dikonversi menjadi siswa.</div>
                                <div class="mt-1">Siswa: {{ $selectedRegistration->student->full_name }}</div>
                                <div class="mt-1">NIS: {{ $selectedRegistration->student->nis ?: '-' }}</div>
                                <div class="mt-1">No kartu: {{ $selectedRegistration->student->memberCard?->card_number ?: '-' }}</div>
                            </div>
                        @else
                            <div class="mt-4">
                                <label for="ppdb-card-number" class="mb-2 block text-sm font-medium text-slate-700">Nomor kartu</label>
                                <input id="ppdb-card-number" type="text" wire:model="cardNumber" placeholder="Kosongkan untuk auto generate" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('cardNumber')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                                @error('conversion')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <button type="submit" class="mt-4 inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">Jadikan Siswa Aktif</button>
                        @endif
                    </form>
                    @endif
                </div>
                @endif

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
                                        $storedFileUrl = $isStoredFile
                                            ? route('ppdb.applicants.files.show', [
                                                'registration' => $selectedRegistration,
                                                'field' => $field['key'],
                                            ])
                                            : null;
                                        $displayValue = is_array($value) && array_key_exists('label', $value)
                                            ? $value['label']
                                            : (is_scalar($value) ? (string) $value : null);
                                        $isMoneyField = ($field['input_type'] ?? null) === 'money' && filled($displayValue);
                                    @endphp

                                    <div class="grid gap-3 px-5 py-4 lg:grid-cols-[240px_minmax(0,1fr)]">
                                        <div class="text-sm font-medium text-slate-700">{{ $field['label'] }}</div>
                                        <div class="text-sm text-slate-900">
                                            @if ($isStoredFile && $storedFileUrl)
                                                <a href="{{ $storedFileUrl }}" target="_blank" rel="noreferrer" class="inline-flex items-center rounded-xl bg-slate-900 px-3 py-2 text-sm font-medium text-white transition hover:bg-slate-800">
                                                    Buka {{ $value['original_name'] ?? 'File' }}
                                                </a>
                                            @elseif ($isMoneyField)
                                                <div>Rp {{ number_format((int) $displayValue, 0, ',', '.') }}</div>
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
