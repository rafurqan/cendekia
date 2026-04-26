<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,perPage,gotoPage,nextPage,previousPage';
    @endphp

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach ($stats as $label => $value)
            <x-admin.stat-card :label="str($label)->replace('_', ' ')->title()->value()" :value="is_numeric($value) ? number_format($value) : $value" />
        @endforeach
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Program Donasi</h3>
                    <p class="mt-1 text-sm text-slate-500">Pencatatan program, target, nominal, dan hasil terkumpul.</p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari program"
                        class="rounded-xl border-slate-300 text-sm shadow-sm"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >

                    <x-admin.action-button type="button" variant="secondary" wire:click="create">
                        Tambah Program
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
                                <th class="px-6 py-3 text-left">Program</th>
                                <th class="px-6 py-3 text-left">Target</th>
                                <th class="px-6 py-3 text-left">Terkumpul</th>
                                <th class="px-6 py-3 text-left">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($programs as $program)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-slate-900">{{ $program->title }}</td>
                                    <td class="px-6 py-4">Rp {{ number_format((float) $program->target_amount, 0, ',', '.') }}</td>
                                    <td class="px-6 py-4">Rp {{ number_format((float) $program->collected_amount, 0, ',', '.') }}</td>
                                    <td class="px-6 py-4">{{ $program->status?->label() ?? '-' }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end gap-2">
                                            <x-admin.action-button type="button" size="sm" variant="subtle" wire:click="edit('{{ $program->id }}')">
                                                Edit
                                            </x-admin.action-button>
                                            <x-admin.action-button type="button" size="sm" variant="danger-outline" wire:click="delete('{{ $program->id }}')">
                                                Hapus
                                            </x-admin.action-button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                        Belum ada program donasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $programs->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="5" columns="5" class="shadow-none" />
            </div>
        </div>
    </section>

    @if ($showForm)
        <x-admin.modal-shell :show="true" title="Program Donasi" maxWidth="3xl">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium">Instansi</label>
                    <select wire:model="form.institution_id" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">Semua instansi</option>
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Status</label>
                    <select wire:model="form.status" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="draft">Draft</option>
                        <option value="active">Aktif</option>
                        <option value="archived">Arsip</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium">Judul</label>
                    <input wire:model="form.title" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium">Deskripsi</label>
                    <textarea wire:model="form.description" rows="4" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                </div>

                <input wire:model="form.target_amount" type="number" placeholder="Target" class="rounded-xl border-slate-300 text-sm">
                <input wire:model="form.collected_amount" type="number" placeholder="Terkumpul" class="rounded-xl border-slate-300 text-sm">
                <input wire:model="form.start_date" type="date" class="rounded-xl border-slate-300 text-sm">
                <input wire:model="form.end_date" type="date" class="rounded-xl border-slate-300 text-sm">

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium">Opsi nominal (pisahkan koma)</label>
                    <input wire:model="form.nominal_options" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 border-t pt-4">
                    <x-admin.action-button type="button" variant="outline" wire:click="$set('showForm', false)">
                        Batal
                    </x-admin.action-button>
                    <x-admin.loading-button type="button" target="save" wire:click="save">
                        Simpan Program
                    </x-admin.loading-button>
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
