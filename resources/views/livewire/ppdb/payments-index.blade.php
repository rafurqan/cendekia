<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total pendaftar</p>
            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($stats['total']) }}</p>
            <p class="mt-2 text-sm text-slate-500">Pendaftar yang memiliki snapshot tagihan PPDB.</p>
        </div>

        <div class="rounded-2xl border border-cyan-200 bg-cyan-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-cyan-700">Total tagihan</p>
            <p class="mt-3 text-2xl font-semibold text-cyan-900">Rp {{ number_format($stats['total_amount']) }}</p>
            <p class="mt-2 text-sm text-cyan-700">Akumulasi tagihan dari gelombang aktif saat submit.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Sudah dibayar</p>
            <p class="mt-3 text-2xl font-semibold text-emerald-900">Rp {{ number_format($stats['paid_amount']) }}</p>
            <p class="mt-2 text-sm text-emerald-700">{{ number_format($stats['paid_count']) }} pendaftaran lunas/gratis.</p>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-700">Sisa tagihan</p>
            <p class="mt-3 text-2xl font-semibold text-amber-900">Rp {{ number_format($stats['remaining_amount']) }}</p>
            <p class="mt-2 text-sm text-amber-700">{{ number_format($stats['unpaid_count']) }} belum lunas.</p>
        </div>
    </section>

    @if (session('ppdb_payments_status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800">
            {{ session('ppdb_payments_status') }}
        </div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Pembayaran Pendaftar</h3>
                    <p class="mt-1 text-sm text-slate-500">Pilih pendaftar untuk mencatat pembayaran baru, melihat histori, atau membatalkan pembayaran yang salah input.</p>
                </div>

                <a href="{{ route('ppdb.applicants.index') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                    Data Pendaftar
                </a>
            </div>

            <div class="mt-5 grid gap-3 lg:grid-cols-5">
                <x-admin.search-input
                    id="ppdb-payment-search"
                    label="Cari"
                    placeholder="Nomor, nama, email, no HP"
                    wire:model.live.debounce.300ms="search"
                />

                <div>
                    <label for="ppdb-payment-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                    <select id="ppdb-payment-institution" wire:model.live="institutionFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua instansi</option>
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ppdb-payment-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun ajaran</label>
                    <select id="ppdb-payment-year" wire:model.live="academicYearFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua tahun ajaran</option>
                        @foreach ($academicYears as $academicYear)
                            <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ppdb-payment-status" class="mb-2 block text-sm font-medium text-slate-700">Status bayar</label>
                    <select id="ppdb-payment-status" wire:model.live="paymentStatusFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua status</option>
                        @foreach ($paymentStatusOptions as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ppdb-payment-per-page" class="mb-2 block text-sm font-medium text-slate-700">Per halaman</label>
                    <select id="ppdb-payment-per-page" wire:model.live="perPage" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="search,institutionFilter,academicYearFilter,paymentStatusFilter,perPage,gotoPage,nextPage,previousPage">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Pendaftar</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Tagihan</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Dibayar</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($registrations as $registration)
                                <tr wire:key="ppdb-payment-row-{{ $registration->id }}">
                                    <td class="px-6 py-4 align-top">
                                        <div class="font-medium text-slate-900">{{ $registration->applicant_name }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $registration->registration_number }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-700">
                                        {{ $registration->institution?->name ?? '-' }}
                                        <div class="mt-1 text-xs text-slate-500">{{ $registration->academicYear?->name ?? 'Tahun ajaran belum dipilih' }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-700">
                                        Rp {{ number_format($registration->payment_amount) }}
                                        <div class="mt-1 text-xs text-slate-500">{{ data_get($registration->payment_snapshot, 'schedule_name', '-') }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-700">
                                        Rp {{ number_format($registration->paid_amount) }}
                                        <div class="mt-1 text-xs text-slate-500">Sisa Rp {{ number_format(max(0, (int) $registration->payment_amount - (int) $registration->paid_amount)) }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                            {{ $registrationService->paymentStatusLabel($registration->payment_status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <x-admin.record-actions class="justify-end">
                                            <x-admin.record-action
                                                icon="view"
                                                label="Kelola Pembayaran"
                                                wire:click="selectRegistration('{{ $registration->id }}')"
                                                title="Kelola pembayaran pendaftar"
                                                aria-label="Kelola pembayaran pendaftar {{ $registration->applicant_name }}"
                                            />
                                        </x-admin.record-actions>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada pendaftar PPDB yang cocok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Menampilkan {{ $registrations->firstItem() ?? 0 }}-{{ $registrations->lastItem() ?? 0 }}
                        dari {{ number_format($registrations->total()) }} pendaftar
                    </p>

                    {{ $registrations->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="search,institutionFilter,academicYearFilter,paymentStatusFilter,perPage,gotoPage,nextPage,previousPage">
                <x-admin.table-skeleton :rows="6" :columns="6" class="shadow-none" />
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Kelola Pembayaran</h3>
                    <p class="mt-1 text-sm text-slate-500">Pembayaran aktif akan masuk ke kas dan pendapatan PPDB di finance. Pembatalan membuat jurnal pembalik.</p>
                </div>

                @if ($selectedRegistration)
                    <button type="button" wire:click="clearSelection" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                        Tutup
                    </button>
                @endif
            </div>
        </div>

        <div class="px-6 py-6">
            @if ($selectedRegistration)
                @php
                    $remainingPpdbPayment = max(0, (int) $selectedRegistration->payment_amount - (int) $selectedRegistration->paid_amount);
                    $selectedPaymentComponents = collect(data_get($selectedRegistration->payment_snapshot, 'components', []));
                @endphp

                <div class="rounded-2xl border border-cyan-200 bg-cyan-50 px-5 py-4 text-sm text-cyan-900">
                    <div class="font-semibold">{{ $selectedRegistration->registration_number }} · {{ $selectedRegistration->applicant_name }}</div>
                    <div class="mt-1 text-cyan-800">{{ $selectedRegistration->institution?->name ?? '-' }} · {{ data_get($selectedRegistration->payment_snapshot, 'schedule_name', '-') }}</div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <span class="inline-flex rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-cyan-900">{{ $registrationService->paymentStatusLabel($selectedRegistration->payment_status) }}</span>
                        <span class="inline-flex rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-cyan-900">Tagihan Rp {{ number_format((int) $selectedRegistration->payment_amount, 0, ',', '.') }}</span>
                        <span class="inline-flex rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-cyan-900">Sisa Rp {{ number_format($remainingPpdbPayment, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="mt-5 grid gap-6 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
                    @if ($canValidatePayment)
                        <form wire:submit="recordPayment" class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <h4 class="text-base font-semibold text-slate-900">Catat Pembayaran</h4>
                            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="font-medium text-slate-500">Tagihan</dt>
                                    <dd class="mt-1 text-slate-900">Rp {{ number_format((int) $selectedRegistration->payment_amount, 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-slate-500">Sisa</dt>
                                    <dd class="mt-1 text-slate-900">Rp {{ number_format($remainingPpdbPayment, 0, ',', '.') }}</dd>
                                </div>
                            </dl>

                            <div class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
                                <div class="text-sm font-semibold text-slate-900">Komposisi tagihan</div>
                                <div class="mt-3 space-y-2 text-sm">
                                    @forelse ($selectedPaymentComponents as $component)
                                        <div class="flex flex-col gap-1 rounded-lg bg-slate-50 px-3 py-2 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <div class="font-medium text-slate-900">{{ $component['label'] ?? 'Biaya PPDB' }}</div>
                                                @if (filled($component['description'] ?? null))
                                                    <div class="mt-0.5 text-xs text-slate-500">{{ $component['description'] }}</div>
                                                @endif
                                            </div>
                                            <div class="font-semibold text-slate-900">Rp {{ number_format((int) ($component['amount'] ?? 0), 0, ',', '.') }}</div>
                                        </div>
                                    @empty
                                        <p class="text-sm text-slate-500">Belum ada komposisi biaya pada snapshot pendaftaran ini.</p>
                                    @endforelse
                                </div>
                            </div>

                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="ppdb-payment-form-amount" class="mb-2 block text-sm font-medium text-slate-700">Nominal pembayaran</label>
                                    <input id="ppdb-payment-form-amount" type="number" min="1" max="{{ $remainingPpdbPayment }}" wire:model="paymentForm.amount" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    @error('paymentForm.amount')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label for="ppdb-payment-form-method" class="mb-2 block text-sm font-medium text-slate-700">Metode pembayaran</label>
                                    <select id="ppdb-payment-form-method" wire:model="paymentForm.payment_method" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        @foreach ($paymentMethodOptions as $methodValue => $methodLabel)
                                            <option value="{{ $methodValue }}">{{ $methodLabel }}</option>
                                        @endforeach
                                    </select>
                                    @error('paymentForm.payment_method')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label for="ppdb-payment-form-date" class="mb-2 block text-sm font-medium text-slate-700">Tanggal pembayaran</label>
                                    <input id="ppdb-payment-form-date" type="date" wire:model="paymentForm.paid_at" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    @error('paymentForm.paid_at')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label for="ppdb-payment-form-notes" class="mb-2 block text-sm font-medium text-slate-700">Catatan</label>
                                    <textarea id="ppdb-payment-form-notes" wire:model="paymentForm.notes" rows="3" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                                    @error('paymentForm.notes')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <button type="submit" @disabled($remainingPpdbPayment <= 0) class="mt-4 inline-flex items-center justify-center rounded-xl bg-cyan-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-cyan-700 disabled:cursor-not-allowed disabled:bg-slate-300" wire:loading.attr="disabled" wire:target="recordPayment">
                                <span wire:loading.remove wire:target="recordPayment">Catat Pembayaran</span>
                                <span wire:loading wire:target="recordPayment">Mencatat...</span>
                            </button>
                        </form>
                    @else
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <div class="text-sm text-slate-600">Akun Anda hanya memiliki akses baca pembayaran PPDB.</div>
                            <div class="mt-4 text-sm font-semibold text-slate-900">Komposisi tagihan</div>
                            <div class="mt-3 space-y-2 text-sm">
                                @forelse ($selectedPaymentComponents as $component)
                                    <div class="flex flex-col gap-1 rounded-lg bg-white px-3 py-2 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <div class="font-medium text-slate-900">{{ $component['label'] ?? 'Biaya PPDB' }}</div>
                                            @if (filled($component['description'] ?? null))
                                                <div class="mt-0.5 text-xs text-slate-500">{{ $component['description'] }}</div>
                                            @endif
                                        </div>
                                        <div class="font-semibold text-slate-900">Rp {{ number_format((int) ($component['amount'] ?? 0), 0, ',', '.') }}</div>
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-500">Belum ada komposisi biaya pada snapshot pendaftaran ini.</p>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <h4 class="text-base font-semibold text-slate-900">Histori Pembayaran</h4>
                        <div class="mt-4 space-y-3">
                            @forelse ($selectedRegistration->payments->sortByDesc('paid_at') as $payment)
                                <div class="rounded-xl border {{ $payment->voided_at ? 'border-rose-200 bg-rose-50' : 'border-slate-200 bg-slate-50' }} px-4 py-3 text-sm">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <div class="font-semibold text-slate-900">{{ $payment->receipt_number }} · Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}</div>
                                            <div class="mt-1 text-slate-600">{{ $payment->paid_at?->format('d M Y') ?? '-' }} · {{ $payment->payment_method ?: 'Metode belum diisi' }}</div>
                                            @if ($payment->recorder)
                                                <div class="mt-1 text-xs text-slate-500">Dicatat oleh {{ $payment->recorder->name }}</div>
                                            @endif
                                            @if ($payment->voided_at)
                                                <div class="mt-2 text-rose-700">Dibatalkan: {{ $payment->void_reason }}</div>
                                            @endif
                                        </div>

                    @if ($canValidatePayment && ! $payment->voided_at)
                                            <button type="button" wire:click="prepareVoidPayment('{{ $payment->id }}')" class="inline-flex items-center justify-center rounded-lg px-3 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-100">
                                                Batalkan
                                            </button>
                                        @endif
                                    </div>

                                    @if ($voidPaymentId === $payment->id)
                                        <div class="mt-3 rounded-xl border border-rose-200 bg-white p-3">
                                            <label for="ppdb-payment-void-{{ $payment->id }}" class="mb-2 block text-sm font-medium text-slate-700">Alasan pembatalan</label>
                                            <textarea id="ppdb-payment-void-{{ $payment->id }}" wire:model="voidReason" rows="2" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-rose-500 focus:ring-rose-500"></textarea>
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
                </div>
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center">
                    <h4 class="text-base font-semibold text-slate-900">Pilih pendaftar untuk mengelola pembayaran</h4>
                    <p class="mt-2 text-sm text-slate-500">Gunakan tombol Kelola pada tabel di atas untuk membuka form pembayaran dan histori.</p>
                </div>
            @endif
        </div>
    </section>
</div>
