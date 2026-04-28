<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,perPage,gotoPage,nextPage,previousPage';
    @endphp

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Transaksi Aktif" :value="number_format($stats['records'])" />
        <x-admin.stat-card label="Dibatalkan" :value="number_format($stats['voided'])" tone="amber" />
        <x-admin.stat-card label="Lunas" :value="number_format($stats['paid_full'])" tone="emerald" />
        <x-admin.stat-card label="Sebagian" :value="number_format($stats['paid_partial'])" tone="blue" />
        <x-admin.stat-card label="Nominal Aktif" :value="'Rp '.number_format($stats['nominal'], 0, ',', '.')" tone="emerald" />
    </section>

    @if (session('status'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Laporan Pembayaran</h3>
                    <p class="mt-1 text-sm text-slate-500">Riwayat pembayaran aktif dan yang dibatalkan tetap tampil sebagai audit.</p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <x-admin.search-input
                        id="invoice-payment-search"
                        label="Cari"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari invoice, metode, catatan"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    />

                    <select
                        wire:model.live="perPage"
                        class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}">{{ $option }} baris</option>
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
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Invoice</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Siswa/Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Pembayaran</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Metode</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Audit</th>
                                @if ($canManagePayments)
                                    <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($payments as $payment)
                                <tr @class(['bg-amber-50/50' => filled($payment->voided_at)]) wire:key="invoice-payment-{{ $payment->id }}">
                                    <td class="px-6 py-4 align-top">
                                        <div class="font-medium text-slate-900">{{ $payment->invoice?->title ?? '-' }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $payment->invoice?->invoice_number ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top">
                                        <div class="text-slate-900">{{ $payment->invoice?->student?->full_name ?? 'Tanpa siswa spesifik' }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $payment->invoice?->institution?->name ?? 'Umum' }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top font-semibold text-slate-900">
                                        Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-600">{{ $payment->payment_method ?: '-' }}</td>
                                    <td class="px-6 py-4 align-top text-slate-600">{{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="px-6 py-4 align-top">
                                        @if (filled($payment->voided_at))
                                            <x-admin.status-badge tone="warning">Dibatalkan</x-admin.status-badge>
                                        @else
                                            <x-admin.status-badge tone="success">Aktif</x-admin.status-badge>
                                        @endif

                                        <div class="mt-2 text-xs text-slate-500">
                                            Tagihan: {{ $payment->invoice?->status?->label() ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-xs text-slate-500">
                                        <div>Dicatat: {{ $payment->recorder?->name ?? '-' }}</div>
                                        @if (filled($payment->voided_at))
                                            <div class="mt-1 text-amber-700">Batal: {{ $payment->voided_at?->format('d M Y H:i') }}</div>
                                            <div class="mt-1 max-w-xs text-slate-600">{{ $payment->void_reason }}</div>
                                        @endif
                                    </td>
                                    @if ($canManagePayments)
                                        <td class="px-6 py-4 align-top text-right">
                                            @if (blank($payment->voided_at))
                                                <x-admin.record-actions class="justify-end">
                                                    <x-admin.record-action
                                                        variant="danger"
                                                        icon="trash"
                                                        label="Batalkan"
                                                        wire:click="confirmVoidPayment('{{ $payment->id }}')"
                                                    />
                                                </x-admin.record-actions>
                                            @else
                                                <span class="text-xs text-slate-400">Terkunci</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canManagePayments ? 8 : 7 }}" class="px-6 py-12 text-center text-sm text-slate-500">
                                        Belum ada pembayaran.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $payments->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="6" :columns="$canManagePayments ? 8 : 7" class="shadow-none" />
            </div>
        </div>
    </section>

    @if ($showVoidModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 px-4 py-6">
            <section class="w-full max-w-lg rounded-2xl bg-white shadow-xl">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-900">Batalkan Pembayaran</h3>
                    <p class="mt-1 text-sm text-slate-500">Riwayat pembayaran tidak dihapus. Nominal tagihan akan dikoreksi dan alasan tersimpan di audit.</p>
                </div>

                <div class="space-y-4 px-6 py-5">
                    <div>
                        <label for="void-reason" class="mb-2 block text-sm font-medium text-slate-700">Alasan pembatalan</label>
                        <textarea
                            id="void-reason"
                            wire:model="voidReason"
                            rows="4"
                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            placeholder="Contoh: pembayaran tercatat ganda"
                        ></textarea>
                        @error('voidReason')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 px-6 py-4">
                    <button type="button" wire:click="cancelVoidPayment" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="voidPayment"
                        wire:loading.attr="disabled"
                        wire:target="voidPayment"
                        class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <span wire:loading.remove wire:target="voidPayment">Batalkan Pembayaran</span>
                        <span wire:loading wire:target="voidPayment">Memproses...</span>
                    </button>
                </div>
            </section>
        </div>
    @endif
</div>
