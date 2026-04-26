<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,perPage,gotoPage,nextPage,previousPage';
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
                    <h3 class="text-lg font-semibold text-slate-900">Daftar Buku Tamu</h3>
                    <p class="mt-1 text-sm text-slate-500">Pencatatan tamu dan kunjungan harian.</p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari tamu / keperluan"
                        class="rounded-xl border-slate-300 text-sm shadow-sm"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >

                    <x-admin.action-button type="button" variant="secondary" wire:click="create">
                        Tambah Kunjungan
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
                                <th class="px-6 py-3 text-left">Tanggal</th>
                                <th class="px-6 py-3 text-left">PIC</th>
                                <th class="px-6 py-3 text-left">Keperluan</th>
                                <th class="px-6 py-3 text-left">Jumlah</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($guestBooks as $guestBook)
                                <tr>
                                    <td class="px-6 py-4">{{ $guestBook->visit_date?->format('d M Y') }}</td>
                                    <td class="px-6 py-4 font-medium text-slate-900">{{ $guestBook->pic_name }}</td>
                                    <td class="px-6 py-4">{{ $guestBook->purpose }}</td>
                                    <td class="px-6 py-4">{{ $guestBook->guest_count }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end gap-2">
                                            <x-admin.action-button type="button" size="sm" variant="subtle" wire:click="edit('{{ $guestBook->id }}')">
                                                Edit
                                            </x-admin.action-button>
                                            <x-admin.action-button type="button" size="sm" variant="danger-outline" wire:click="delete('{{ $guestBook->id }}')">
                                                Hapus
                                            </x-admin.action-button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                        Belum ada kunjungan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $guestBooks->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="5" columns="5" class="shadow-none" />
            </div>
        </div>
    </section>

    @if ($showForm)
        <x-admin.modal-shell :show="true" title="Buku Tamu" maxWidth="2xl">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium">Instansi</label>
                    <select wire:model="form.institution_id" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">Umum</option>
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Tanggal</label>
                    <input wire:model="form.visit_date" type="date" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <input wire:model="form.pic_name" placeholder="Nama PIC" class="rounded-xl border-slate-300 text-sm">
                <input wire:model="form.phone" placeholder="No. telepon" class="rounded-xl border-slate-300 text-sm">
                <input wire:model="form.institution_origin" placeholder="Asal instansi" class="rounded-xl border-slate-300 text-sm">
                <input wire:model="form.guest_count" type="number" min="1" placeholder="Jumlah tamu" class="rounded-xl border-slate-300 text-sm">

                <div class="md:col-span-2">
                    <input wire:model="form.purpose" placeholder="Keperluan" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div class="md:col-span-2">
                    <textarea wire:model="form.notes" rows="3" placeholder="Catatan" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 border-t pt-4">
                    <x-admin.action-button type="button" variant="outline" wire:click="$set('showForm', false)">
                        Batal
                    </x-admin.action-button>
                    <x-admin.loading-button type="button" target="save" wire:click="save">
                        Simpan Buku Tamu
                    </x-admin.loading-button>
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
