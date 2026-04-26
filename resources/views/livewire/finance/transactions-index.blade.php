<div class="space-y-6">
    @php
        $tableLoadingTargets = 'institutionFilter,typeFilter,search,perPage,gotoPage,nextPage,previousPage';
    @endphp

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.stat-card label="Saldo Kas" :value="'Rp '.number_format($stats['cash_balance'], 0, ',', '.')" tone="emerald" />
        <x-admin.stat-card label="Jurnal" :value="number_format($stats['journal_count'])" />
        <x-admin.stat-card label="Masuk Bulan Ini" :value="'Rp '.number_format($stats['income_month'], 0, ',', '.')" tone="blue" />
        <x-admin.stat-card label="Keluar Bulan Ini" :value="'Rp '.number_format($stats['expense_month'], 0, ',', '.')" tone="amber" />
    </section>

    @if (session('status'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($canManageFinance)
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">Catat Transaksi</h3>
                <p class="mt-1 text-sm text-slate-500">Transaksi akan dicatat sebagai jurnal debit/kredit dan memperbarui saldo akun.</p>
            </div>

            <form wire:submit="save" class="grid gap-5 px-6 py-5 lg:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                    <select wire:model.live="form.institution_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                        @endforeach
                    </select>
                    @error('form.institution_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Jenis</label>
                    <select wire:model.live="form.type" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('form.type') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Tanggal</label>
                    <input type="date" wire:model="form.entry_date" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @error('form.entry_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Nominal</label>
                    <input type="number" min="1" wire:model="form.amount" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @error('form.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Akun Kas</label>
                    <select wire:model="form.cash_account_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($cashAccounts as $account)
                            <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('form.cash_account_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Akun Lawan</label>
                    <select wire:model="form.counterpart_account_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($counterpartAccounts as $account)
                            <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('form.counterpart_account_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Metode</label>
                    <input wire:model="form.payment_method" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500" placeholder="Tunai, Transfer, QRIS">
                    @error('form.payment_method') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Keterangan</label>
                    <input wire:model="form.description" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500" placeholder="Contoh: Pembelian ATK">
                    @error('form.description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-slate-700">Catatan</label>
                    <textarea wire:model="form.notes" rows="3" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                    @error('form.notes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-end gap-3 lg:col-span-2">
                    <button type="button" wire:click="resetForm" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Reset
                    </button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-70">
                        <span wire:loading.remove wire:target="save">Simpan Transaksi</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Jurnal dan Buku Kas</h3>
                    <p class="mt-1 text-sm text-slate-500">Semua pemasukan, pengeluaran, dan koreksi pembayaran tersimpan sebagai jurnal.</p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <select
                        wire:model.live="institutionFilter"
                        class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                        <option value="">Semua instansi</option>
                        @foreach ($institutionFilters as $institution)
                            <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                        @endforeach
                    </select>

                    <select
                        wire:model.live="typeFilter"
                        class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                        <option value="">Semua jenis</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari jurnal"
                        class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >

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
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Jurnal</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Jenis</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Debit/Kredit</th>
                                <th class="px-6 py-3 text-right font-semibold text-slate-600">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($entries as $entry)
                                <tr wire:key="finance-entry-{{ $entry->id }}">
                                    <td class="px-6 py-4 align-top text-slate-600">{{ $entry->entry_date?->format('d M Y') }}</td>
                                    <td class="px-6 py-4 align-top">
                                        <div class="font-medium text-slate-900">{{ $entry->description }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $entry->entry_number }} · {{ $entry->payment_method ?: '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-slate-600">{{ $entry->institution?->name ?? 'Umum' }}</td>
                                    <td class="px-6 py-4 align-top">
                                        <x-admin.status-badge :tone="$entry->type->value === 'expense' ? 'warning' : ($entry->type->value === 'reversal' ? 'danger' : 'success')">
                                            {{ $entry->type->label() }}
                                        </x-admin.status-badge>
                                    </td>
                                    <td class="px-6 py-4 align-top">
                                        <div class="space-y-1 text-xs text-slate-600">
                                            @foreach ($entry->lines as $line)
                                                <div class="flex min-w-64 items-center justify-between gap-4">
                                                    <span>{{ $line->account?->code }} - {{ $line->account?->name }}</span>
                                                    <span class="font-medium text-slate-900">
                                                        @if ((float) $line->debit > 0)
                                                            D Rp {{ number_format((float) $line->debit, 0, ',', '.') }}
                                                        @else
                                                            K Rp {{ number_format((float) $line->credit, 0, ',', '.') }}
                                                        @endif
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-right font-semibold text-slate-900">
                                        Rp {{ number_format((float) $entry->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                                        Belum ada jurnal keuangan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $entries->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="6" columns="6" class="shadow-none" />
            </div>
        </div>
    </section>
</div>
