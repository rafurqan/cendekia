<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Saldo Kas" :value="'Rp '.number_format($stats['cash_balance'], 0, ',', '.')" tone="emerald" />
        <x-admin.stat-card label="Jurnal" :value="number_format($stats['journal_count'])" />
        <x-admin.stat-card label="Nominal" :value="'Rp '.number_format($stats['nominal'], 0, ',', '.')" tone="blue" />
        <x-admin.stat-card label="Terbayar" :value="'Rp '.number_format($stats['paid'], 0, ',', '.')" tone="emerald" />
        <x-admin.stat-card label="Sisa" :value="'Rp '.number_format($stats['remaining'], 0, ',', '.')" tone="amber" />
    </section>

    <section class="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">Rekap Per Instansi</h3>
                <p class="mt-1 text-sm text-slate-500">Nominal dan pembayaran dari tagihan administrasi.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Tagihan</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Nominal</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Terbayar</th>
                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Sisa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($institutionRows as $row)
                            <tr>
                                <td class="px-6 py-4 font-medium text-slate-900">{{ $row['name'] }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ number_format($row['invoices']) }}</td>
                                <td class="px-6 py-4 text-slate-600">Rp {{ number_format($row['nominal'], 0, ',', '.') }}</td>
                                <td class="px-6 py-4 text-slate-600">Rp {{ number_format($row['paid'], 0, ',', '.') }}</td>
                                <td class="px-6 py-4 text-slate-600">Rp {{ number_format($row['remaining'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">Status Tagihan</h3>
                <p class="mt-1 text-sm text-slate-500">Distribusi status untuk tindak lanjut cepat.</p>
            </div>

            <div class="space-y-3 p-6">
                @foreach ($statusRows as $row)
                    <div class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3">
                        <x-admin.status-badge :tone="$row['tone']">{{ $row['label'] }}</x-admin.status-badge>
                        <span class="text-lg font-semibold text-slate-900">{{ number_format($row['count']) }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">Jurnal Terbaru</h3>
                <p class="mt-1 text-sm text-slate-500">Transaksi kas dan koreksi pembayaran yang sudah tercatat.</p>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($recentJournals as $entry)
                    <div class="px-6 py-4 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="font-medium text-slate-900">{{ $entry->description }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $entry->institution?->name ?? 'Umum' }} · {{ $entry->entry_date?->format('d M Y') }}</div>
                            </div>
                            <div class="shrink-0 text-right font-semibold text-slate-900">
                                Rp {{ number_format((float) $entry->amount, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-10 text-center text-sm text-slate-500">Belum ada jurnal tercatat.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">Pembayaran Terbaru</h3>
                <p class="mt-1 text-sm text-slate-500">Data diambil dari pembayaran tagihan administrasi.</p>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($recentPayments as $payment)
                    <div class="px-6 py-4 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="font-medium text-slate-900">{{ $payment->invoice?->title ?? '-' }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $payment->invoice?->institution?->name ?? 'Umum' }} · {{ $payment->invoice?->student?->full_name ?? 'Tanpa siswa spesifik' }}</div>
                            </div>
                            <div class="shrink-0 text-right font-semibold text-emerald-700">
                                Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-10 text-center text-sm text-slate-500">Belum ada pembayaran tercatat.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">Donasi Aktif</h3>
                <p class="mt-1 text-sm text-slate-500">Program donasi dibaca sebagai referensi pemasukan non-tagihan.</p>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($activeDonations as $program)
                    <div class="px-6 py-4 text-sm">
                        <div class="font-medium text-slate-900">{{ $program->title }}</div>
                        <div class="mt-1 text-xs text-slate-500">{{ $program->institution?->name ?? 'Semua instansi' }}</div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                            @php
                                $progress = (float) $program->target_amount > 0
                                    ? min(100, ((float) $program->collected_amount / (float) $program->target_amount) * 100)
                                    : 0;
                            @endphp
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $progress }}%"></div>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                            <span>Rp {{ number_format((float) $program->collected_amount, 0, ',', '.') }}</span>
                            <span>Target Rp {{ number_format((float) $program->target_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-10 text-center text-sm text-slate-500">Belum ada program donasi aktif.</p>
                @endforelse
            </div>
        </section>
    </section>
</div>
