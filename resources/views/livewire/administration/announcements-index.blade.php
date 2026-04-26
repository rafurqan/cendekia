<div class="space-y-6">
    @php
        $tableLoadingTargets = 'search,statusFilter,perPage,gotoPage,nextPage,previousPage';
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
                    <h3 class="text-lg font-semibold text-slate-900">Pengumuman</h3>
                    <p class="mt-1 text-sm text-slate-500">Publikasi pengumuman internal, eksternal, dan template.</p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari judul"
                        class="rounded-xl border-slate-300 text-sm shadow-sm"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >

                    <select
                        wire:model.live="statusFilter"
                        class="rounded-xl border-slate-300 text-sm shadow-sm"
                        wire:loading.attr="disabled"
                        wire:target="{{ $tableLoadingTargets }}"
                    >
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <x-admin.action-button type="button" variant="secondary" wire:click="create">
                        Tambah Pengumuman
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
                                <th class="px-6 py-3 text-left">Judul</th>
                                <th class="px-6 py-3 text-left">Status</th>
                                <th class="px-6 py-3 text-left">Prioritas</th>
                                <th class="px-6 py-3 text-left">Instansi</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($announcements as $announcement)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-slate-900">{{ $announcement->title }}</td>
                                    <td class="px-6 py-4">{{ $announcement->status?->label() ?? '-' }}</td>
                                    <td class="px-6 py-4">{{ ucfirst($announcement->priority) }}</td>
                                    <td class="px-6 py-4">{{ $announcement->institution?->name ?? '-' }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end gap-2">
                                            <x-admin.action-button type="button" size="sm" variant="subtle" wire:click="edit('{{ $announcement->id }}')">
                                                Edit
                                            </x-admin.action-button>
                                            <x-admin.action-button type="button" size="sm" variant="danger-outline" wire:click="delete('{{ $announcement->id }}')">
                                                Hapus
                                            </x-admin.action-button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                        Belum ada pengumuman.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $announcements->links() }}
                </div>
            </div>

            <div class="p-6" wire:loading.block wire:target="{{ $tableLoadingTargets }}">
                <x-admin.table-skeleton rows="5" columns="5" class="shadow-none" />
            </div>
        </div>
    </section>

    @if ($showForm)
        <x-admin.modal-shell :show="true" title="Pengumuman" maxWidth="3xl">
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
                    <label class="mb-2 block text-sm font-medium">Template</label>
                    <select wire:model="form.template_id" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">Tanpa template</option>
                        @foreach ($templates as $template)
                            <option value="{{ $template->id }}">{{ $template->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium">Judul</label>
                    <input wire:model="form.title" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium">Isi</label>
                    <textarea wire:model="form.body" rows="5" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Status</label>
                    <select wire:model="form.status" class="w-full rounded-xl border-slate-300 text-sm">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Prioritas</label>
                    <select wire:model="form.priority" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="normal">Normal</option>
                        <option value="high">Tinggi</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium">Target penerima</label>
                    <select wire:model="form.recipient_type" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="all">Semua</option>
                        <option value="staff">Staf</option>
                        <option value="students">Siswa</option>
                        <option value="teachers">Guru</option>
                    </select>
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 border-t pt-4">
                    <x-admin.action-button type="button" variant="outline" wire:click="$set('showForm', false)">
                        Batal
                    </x-admin.action-button>
                    <x-admin.loading-button type="button" target="save" wire:click="save">
                        Simpan Pengumuman
                    </x-admin.loading-button>
                </div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
