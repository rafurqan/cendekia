<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-900">
                Pembayaran PPDB
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Ringkasan pembayaran pendaftaran yang diambil dari setting gelombang/biaya PPDB dan diverifikasi dari Data Pendaftar.
            </p>
        </div>
    </x-slot>

    @php
        $registrations = \App\Models\PpdbRegistration::query()
            ->with(['institution', 'academicYear'])
            ->latest('submitted_at')
            ->limit(12)
            ->get();
        $paymentService = app(\App\Services\PpdbRegistrationService::class);
        $totalAmount = \App\Models\PpdbRegistration::query()->sum('payment_amount');
        $paidAmount = \App\Models\PpdbRegistration::query()->sum('paid_amount');
        $unpaidCount = \App\Models\PpdbRegistration::query()->where('payment_status', 'unpaid')->count();
        $paidCount = \App\Models\PpdbRegistration::query()->whereIn('payment_status', ['paid', 'free'])->count();
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="grid gap-4 md:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Total tagihan</p>
                    <p class="mt-3 text-2xl font-semibold text-slate-900">Rp {{ number_format($totalAmount) }}</p>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
                    <p class="text-sm font-medium text-emerald-700">Sudah dibayar</p>
                    <p class="mt-3 text-2xl font-semibold text-emerald-900">Rp {{ number_format($paidAmount) }}</p>
                </div>
                <div class="rounded-2xl border border-cyan-200 bg-cyan-50 p-5 shadow-sm">
                    <p class="text-sm font-medium text-cyan-700">Selesai</p>
                    <p class="mt-3 text-2xl font-semibold text-cyan-900">{{ number_format($paidCount) }}</p>
                </div>
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
                    <p class="text-sm font-medium text-amber-700">Belum bayar</p>
                    <p class="mt-3 text-2xl font-semibold text-amber-900">{{ number_format($unpaidCount) }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Pembayaran Terbaru</h3>
                        <p class="mt-1 text-sm text-slate-500">Verifikasi pembayaran dan konversi siswa dilakukan dari halaman Data Pendaftar agar data formulir, status, dan siswa tetap satu alur.</p>
                    </div>
                    <a href="{{ route('ppdb.applicants.index') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                        Buka Data Pendaftar
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Pendaftar</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Gelombang</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Tagihan</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Dibayar</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($registrations as $registration)
                                <tr>
                                    <td class="px-6 py-4 align-top">
                                        <div class="font-medium text-slate-900">{{ $registration->applicant_name }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $registration->registration_number }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-700">{{ $registration->institution?->name ?? '-' }}</td>
                                    <td class="px-6 py-4 align-top text-slate-700">{{ data_get($registration->payment_snapshot, 'schedule_name', '-') }}</td>
                                    <td class="px-6 py-4 align-top text-slate-700">Rp {{ number_format($registration->payment_amount) }}</td>
                                    <td class="px-6 py-4 align-top text-slate-700">Rp {{ number_format($registration->paid_amount) }}</td>
                                    <td class="px-6 py-4 align-top">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                            {{ $paymentService->paymentStatusLabel($registration->payment_status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada pembayaran PPDB.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
