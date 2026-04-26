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
                    <h3 class="text-lg font-semibold text-slate-900">Pesan Whatsapp</h3>
                    <p class="mt-1 text-sm text-slate-500">Draft, antrian, dan status kirim pesan.</p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari penerima / no WA"
                        class="rounded-xl border-slate-300 text-sm shadow-sm"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >

                    <x-admin.action-button type="button" variant="secondary" wire:click="create">
                        Buat Pesan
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
                                <th class="px-6 py-3 text-left">Penerima</th>
                                <th class="px-6 py-3 text-left">No. WA</th>
                                <th class="px-6 py-3 text-left">Status</th>
                                <th class="px-6 py-3 text-left">Jadwal</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($messages as $message)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-slate-900">{{ $message->recipient_name ?: '-' }}</td>
                                    <td class="px-6 py-4">{{ $message->recipient_phone }}</td>
                                    <td class="px-6 py-4">{{ $message->status?->label() ?? '-' }}</td>
                                    <td class="px-6 py-4">{{ $message->scheduled_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end gap-2">
                                            <x-admin.action-button type="button" size="sm" variant="subtle" wire:click="edit('{{ $message->id }}')">
                                                Edit
                                            </x-admin.action-button>
                                            <x-admin.action-button type="button" size="sm" variant="danger-outline" wire:click="delete('{{ $message->id }}')">
                                                Hapus
                                            </x-admin.action-button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                        Belum ada pesan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $messages->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="5" columns="5" class="shadow-none" />
            </div>
        </div>
    </section>

    @if ($showForm)
        <x-admin.modal-shell :show="true" title="Pesan Whatsapp" maxWidth="2xl">
            <div class="space-y-4">
                <input wire:model="form.recipient_name" placeholder="Nama penerima" class="w-full rounded-xl border-slate-300 text-sm">
                <input wire:model="form.recipient_phone" placeholder="Nomor Whatsapp" class="w-full rounded-xl border-slate-300 text-sm">
                <textarea wire:model="form.message" rows="5" placeholder="Isi pesan" class="w-full rounded-xl border-slate-300 text-sm"></textarea>

                <div class="grid gap-4 md:grid-cols-2">
                    <select wire:model="form.status" class="rounded-xl border-slate-300 text-sm">
                        <option value="draft">Draft</option>
                        <option value="sent">Terkirim</option>
                        <option value="failed">Gagal</option>
                    </select>
                    <input wire:model="form.scheduled_at" type="datetime-local" class="rounded-xl border-slate-300 text-sm">
                </div>

                <div class="flex justify-end gap-2 border-t pt-4">
                    <x-admin.action-button type="button" variant="outline" wire:click="$set('showForm', false)">
                        Batal
                    </x-admin.action-button>
                    <x-admin.loading-button type="button" target="save" wire:click="save">
                        Simpan Pesan
                    </x-admin.loading-button>
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
