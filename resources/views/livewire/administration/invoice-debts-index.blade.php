<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,perPage,gotoPage,nextPage,previousPage';
    @endphp

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach ($stats as $label => $value)
            <x-admin.stat-card :label="str($label)->replace('_', ' ')->title()->value()" :value="$label === 'remaining' ? 'Rp '.number_format($value, 0, ',', '.') : number_format($value)" />
        @endforeach
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Daftar Tunggakan</h3>
                    <p class="mt-1 text-sm text-slate-500">Tagihan overdue atau baru terbayar sebagian.</p>
                </div>

                <x-admin.search-input
                    id="invoice-debt-search"
                    label="Cari"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari tunggakan"
                    wire:loading.attr="disabled"
                    wire:target="{{ $tableLoadingTargets }}"
                />
            </div>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="{{ $tableLoadingTargets }}">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left">Invoice</th>
                                <th class="px-6 py-3 text-left">Nominal</th>
                                <th class="px-6 py-3 text-left">Terbayar</th>
                                <th class="px-6 py-3 text-left">Sisa</th>
                                <th class="px-6 py-3 text-left">Jatuh Tempo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($debts as $debt)
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-900">{{ $debt->title }}</div>
                                        <div class="text-xs text-slate-500">{{ $debt->invoice_number }}</div>
                                    </td>
                                    <td class="px-6 py-4">Rp {{ number_format((float) $debt->amount, 0, ',', '.') }}</td>
                                    <td class="px-6 py-4">Rp {{ number_format((float) $debt->paid_amount, 0, ',', '.') }}</td>
                                    <td class="px-6 py-4">Rp {{ number_format(max(0, (float) $debt->amount - (float) $debt->paid_amount), 0, ',', '.') }}</td>
                                    <td class="px-6 py-4">{{ $debt->due_date?->format('d M Y') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                        Tidak ada tunggakan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $debts->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="5" columns="5" class="shadow-none" />
            </div>
        </div>
    </section>
</div>
