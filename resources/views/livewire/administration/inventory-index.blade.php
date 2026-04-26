<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,categoryFilter,perPage,gotoPage,nextPage,previousPage';
    @endphp

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach ($stats as $label => $value)
            <x-admin.stat-card :label="str($label)->replace('_', ' ')->title()->value()" :value="number_format($value)" />
        @endforeach
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Data Barang</h3>
                    <p class="mt-1 text-sm text-slate-500">Barang inventaris dan ringkas riwayat stok.</p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari barang"
                        class="rounded-xl border-slate-300 text-sm shadow-sm"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >

                    <select
                        wire:model.live="categoryFilter"
                        class="rounded-xl border-slate-300 text-sm shadow-sm"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                        <option value="">Semua kategori</option>
                        @foreach ($categoryFilters as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>

                    <x-admin.action-button type="button" variant="secondary" wire:click="createItem">
                        Tambah Barang
                    </x-admin.action-button>
                    <x-admin.action-button type="button" variant="outline" wire:click="createMovement">
                        Catat Stok
                    </x-admin.action-button>
                </div>
            </div>
        </div>

        <div class="relative">
            <div wire:loading.remove wire:target="{{ $tableLoadingTargets }}">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left">Barang</th>
                                <th class="px-6 py-3 text-left">Kategori</th>
                                <th class="px-6 py-3 text-left">Stok</th>
                                <th class="px-6 py-3 text-left">Lokasi</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($items as $item)
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-900">{{ $item->name }}</div>
                                        <div class="text-xs text-slate-500">{{ $item->barcode ?: '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4">{{ $item->category?->name ?? '-' }}</td>
                                    <td class="px-6 py-4">{{ $item->stock }}</td>
                                    <td class="px-6 py-4">{{ $item->location ?: '-' }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end gap-2">
                                            <x-admin.action-button type="button" size="sm" variant="subtle" wire:click="editItem('{{ $item->id }}')">
                                                Edit
                                            </x-admin.action-button>
                                            <x-admin.action-button type="button" size="sm" variant="danger-outline" wire:click="deleteItem('{{ $item->id }}')">
                                                Hapus
                                            </x-admin.action-button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                        Belum ada barang.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $items->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="5" columns="5" class="shadow-none" />
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">Riwayat stok terbaru</h3>
        <div class="mt-4 grid gap-3">
            @forelse ($movements as $movement)
                <div class="rounded-xl border border-slate-200 px-4 py-3 text-sm">
                    <span class="font-medium">{{ $movement->item?->name }}</span>
                    &middot; {{ $movement->type === 'in' ? 'Masuk' : 'Keluar' }} {{ $movement->quantity }}
                    &middot; {{ $movement->movement_date?->format('d M Y') }}
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada riwayat stok.</p>
            @endforelse
        </div>
    </section>

    @if ($showItemForm)
        <x-admin.modal-shell :show="true" title="Barang Inventaris" maxWidth="2xl">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium">Nama</label>
                    <input wire:model="itemForm.name" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Instansi</label>
                    <select wire:model="itemForm.institution_id" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">Umum</option>
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Kategori</label>
                    <select wire:model="itemForm.category_id" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">Tanpa kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <input wire:model="itemForm.barcode" placeholder="Barcode" class="rounded-xl border-slate-300 text-sm">
                <input wire:model="itemForm.location" placeholder="Lokasi" class="rounded-xl border-slate-300 text-sm">
                <input wire:model="itemForm.unit_price" type="number" placeholder="Harga" class="rounded-xl border-slate-300 text-sm">
                <input wire:model="itemForm.stock" type="number" placeholder="Stok" class="rounded-xl border-slate-300 text-sm">
                <textarea wire:model="itemForm.notes" rows="3" placeholder="Catatan" class="md:col-span-2 rounded-xl border-slate-300 text-sm"></textarea>

                <div class="md:col-span-2 flex justify-end gap-2 border-t pt-4">
                    <x-admin.action-button type="button" variant="outline" wire:click="$set('showItemForm', false)">
                        Batal
                    </x-admin.action-button>
                    <x-admin.loading-button type="button" target="saveItem" wire:click="saveItem">
                        Simpan Barang
                    </x-admin.loading-button>
                </div>
            </div>
        </x-admin.modal-shell>
    @endif

    @if ($showMovementForm)
        <x-admin.modal-shell :show="true" title="Catat Riwayat Stok" maxWidth="xl">
            <div class="space-y-4">
                <select wire:model="movementForm.inventory_item_id" class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="">Pilih barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>

                <input wire:model="movementForm.movement_date" type="date" class="w-full rounded-xl border-slate-300 text-sm">
                <select wire:model="movementForm.type" class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="in">Masuk</option>
                    <option value="out">Keluar</option>
                </select>
                <input wire:model="movementForm.quantity" type="number" min="1" class="w-full rounded-xl border-slate-300 text-sm">
                <textarea wire:model="movementForm.notes" rows="3" placeholder="Catatan" class="w-full rounded-xl border-slate-300 text-sm"></textarea>

                <div class="flex justify-end gap-2 border-t pt-4">
                    <x-admin.action-button type="button" variant="outline" wire:click="$set('showMovementForm', false)">
                        Batal
                    </x-admin.action-button>
                    <x-admin.loading-button type="button" target="saveMovement" wire:click="saveMovement">
                        Simpan Riwayat
                    </x-admin.loading-button>
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
