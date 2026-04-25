<div class="space-y-6">
    @if (session('status'))
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900 shadow-sm">
            {{ session('status') }}
        </section>
    @endif

    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm font-medium text-slate-500">Total Tagihan</p><p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($stats['total']) }}</p><p class="mt-2 text-sm text-slate-500">Draft: {{ number_format($stats['draft']) }}</p></div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm"><p class="text-sm font-medium text-emerald-700">Lunas</p><p class="mt-3 text-3xl font-semibold text-emerald-900">{{ number_format($stats['paid']) }}</p><p class="mt-2 text-sm text-emerald-700">Terkumpul Rp {{ number_format($stats['collected'],0,',','.') }}</p></div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm"><p class="text-sm font-medium text-amber-700">Tunggakan/Parsial</p><p class="mt-3 text-3xl font-semibold text-amber-900">{{ number_format($stats['debt']) }}</p><p class="mt-2 text-sm text-amber-700">Sisa Rp {{ number_format($stats['remaining'],0,',','.') }}</p></div>
        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm"><p class="text-sm font-medium text-blue-700">Nominal Total</p><p class="mt-3 text-3xl font-semibold text-blue-900">Rp {{ number_format($stats['nominal'],0,',','.') }}</p><p class="mt-2 text-sm text-blue-700">Semua tagihan tercatat</p></div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Data Tagihan</h3>
                    <p class="mt-1 text-sm text-slate-500">Termasuk data tagihan, rekap pembayaran, dan tindak lanjut tunggakan.</p>
                </div>
                @can(\App\Enums\PermissionName::AdministrationInvoicesManage->value)
                    <x-admin.action-button type="button" variant="secondary" wire:click="create">Tambah Tagihan</x-admin.action-button>
                @endcan
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                @foreach (['all' => 'Semua', 'overdue' => 'Tunggakan', 'paid' => 'Lunas', 'draft' => 'Draft'] as $key => $label)
                    <button type="button" wire:click="$set('quickFilter', '{{ $key }}')"
                        class="inline-flex items-center rounded-full border px-3 py-1.5 text-xs font-medium transition {{ $quickFilter === $key ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="mt-4 grid gap-3 md:grid-cols-4">
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari judul / nomor"
                    class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <select wire:model.live="statusFilter" class="rounded-xl border-slate-300 text-sm shadow-sm"><option value="">Semua status</option>@foreach($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                <select wire:model.live="institutionFilter" class="rounded-xl border-slate-300 text-sm shadow-sm"><option value="">Semua instansi</option>@foreach($institutions as $institution)<option value="{{ $institution->id }}">{{ $institution->name }}</option>@endforeach</select>
                <select wire:model.live="perPage" class="rounded-xl border-slate-300 text-sm shadow-sm">@foreach($perPageOptions as $option)<option value="{{ $option }}">{{ $option }} / halaman</option>@endforeach</select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50"><tr><th class="px-6 py-3 text-left">Invoice</th><th class="px-6 py-3 text-left">Instansi</th><th class="px-6 py-3 text-left">Nominal</th><th class="px-6 py-3 text-left">Status</th><th class="px-6 py-3 text-left">Jatuh Tempo</th><th class="px-6 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($invoices as $invoice)
                        <tr>
                            <td class="px-6 py-4"><div class="font-medium text-slate-900">{{ $invoice->title }}</div><div class="text-xs text-slate-500">{{ $invoice->invoice_number }}</div></td>
                            <td class="px-6 py-4">{{ $invoice->institution?->name ?? '-' }}</td>
                            <td class="px-6 py-4"><div>Rp {{ number_format((float)$invoice->amount,0,',','.') }}</div><div class="text-xs text-slate-500">Terbayar Rp {{ number_format((float)$invoice->paid_amount,0,',','.') }}</div></td>
                            <td class="px-6 py-4">{{ $invoice->status?->label() ?? '-' }}</td>
                            <td class="px-6 py-4">{{ $invoice->due_date?->format('d M Y') ?? '-' }}</td>
                            <td class="px-6 py-4 text-right">
                                @can(\App\Enums\PermissionName::AdministrationInvoicesManage->value)
                                    <div class="flex justify-end gap-2">
                                        <x-admin.action-button type="button" size="sm" variant="subtle" wire:click="openPaymentForm('{{ $invoice->id }}')">Pembayaran</x-admin.action-button>
                                        <x-admin.action-button type="button" size="sm" variant="subtle" wire:click="edit('{{ $invoice->id }}')">Edit</x-admin.action-button>
                                        <x-admin.action-button type="button" size="sm" variant="danger-outline" wire:click="delete('{{ $invoice->id }}')">Hapus</x-admin.action-button>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada data tagihan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 px-6 py-4">{{ $invoices->links() }}</div>
    </section>

    @if($showForm)
        <x-admin.modal-shell :show="true" title="{{ $editingId ? 'Edit Tagihan' : 'Tambah Tagihan' }}" maxWidth="3xl" target="save" closeAction="$set('showForm', false)">
            <div class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2">
                    <div><label class="mb-2 block text-sm font-medium text-slate-700">Instansi</label><select wire:model="form.institution_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"><option value="">Pilih instansi</option>@foreach($institutions as $institution)<option value="{{ $institution->id }}">{{ $institution->name }}</option>@endforeach</select></div>
                    <div><label class="mb-2 block text-sm font-medium text-slate-700">Siswa</label><select wire:model="form.student_id" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"><option value="">Pilih siswa</option>@foreach($students as $student)<option value="{{ $student->id }}">{{ $student->full_name }}</option>@endforeach</select></div>
                    <div class="md:col-span-2"><label class="mb-2 block text-sm font-medium text-slate-700">Judul</label><input type="text" wire:model="form.title" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></div>
                    <div class="md:col-span-2"><label class="mb-2 block text-sm font-medium text-slate-700">Deskripsi</label><textarea wire:model="form.description" rows="3" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></textarea></div>
                    <div><label class="mb-2 block text-sm font-medium text-slate-700">Nominal</label><input type="number" min="0" wire:model="form.amount" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="mb-2 block text-sm font-medium text-slate-700">Terbayar</label><input type="number" min="0" wire:model="form.paid_amount" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="mb-2 block text-sm font-medium text-slate-700">Tanggal terbit</label><input type="date" wire:model="form.issued_date" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="mb-2 block text-sm font-medium text-slate-700">Jatuh tempo</label><input type="date" wire:model="form.due_date" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="mb-2 block text-sm font-medium text-slate-700">Status</label><select wire:model="form.status" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm">@foreach($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                    <div><label class="mb-2 block text-sm font-medium text-slate-700">Metode</label><input type="text" wire:model="form.payment_method" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></div>
                    <div class="md:col-span-2"><label class="mb-2 block text-sm font-medium text-slate-700">Catatan</label><textarea wire:model="form.notes" rows="3" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></textarea></div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-200 pt-4"><x-admin.action-button type="button" variant="outline" wire:click="$set('showForm', false)">Batal</x-admin.action-button><x-admin.loading-button type="button" target="save" wire:click="save">Simpan Tagihan</x-admin.loading-button></div>
            </div>
        </x-admin.modal-shell>
    @endif

    @if($showPaymentForm)
        <x-admin.modal-shell :show="true" title="Catat Pembayaran Tagihan" maxWidth="xl" target="savePayment" closeAction="$set('showPaymentForm', false)">
            <div class="space-y-4">
                <div><label class="mb-2 block text-sm font-medium text-slate-700">Nominal Terbayar</label><input type="number" min="0" wire:model="paymentForm.paid_amount" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></div>
                <div><label class="mb-2 block text-sm font-medium text-slate-700">Metode Pembayaran</label><input type="text" wire:model="paymentForm.payment_method" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></div>
                <div><label class="mb-2 block text-sm font-medium text-slate-700">Tanggal Bayar</label><input type="datetime-local" wire:model="paymentForm.paid_at" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></div>
                <div><label class="mb-2 block text-sm font-medium text-slate-700">Catatan</label><textarea wire:model="paymentForm.notes" rows="3" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm"></textarea></div>
                <div class="flex justify-end gap-2 border-t border-slate-200 pt-4"><x-admin.action-button type="button" variant="outline" wire:click="$set('showPaymentForm', false)">Batal</x-admin.action-button><x-admin.loading-button type="button" target="savePayment" wire:click="savePayment">Simpan Pembayaran</x-admin.loading-button></div>
            </div>
        </x-admin.modal-shell>
    @endif
</div>
