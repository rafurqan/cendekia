<div class="grid gap-6 xl:grid-cols-[1.25fr_1fr]">
    <section class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">Buat Tagihan Baru</h3>
                <p class="mt-1 text-sm text-slate-500">Pakai form manual untuk penerbitan cepat per siswa atau per instansi.</p>
            </div>
            <div class="p-6">
                @if (session('status'))
                    <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium">Instansi</label>
                        <select wire:model="form.institution_id" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">Pilih instansi</option>
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                            @endforeach
                        </select>
                        @error('form.institution_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">Siswa</label>
                        <select wire:model="form.student_id" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">Opsional</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->full_name }}</option>
                            @endforeach
                        </select>
                        @error('form.student_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium">Judul</label>
                        <input wire:model="form.title" class="w-full rounded-xl border-slate-300 text-sm">
                        @error('form.title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium">Deskripsi</label>
                        <textarea wire:model="form.description" rows="3" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                        @error('form.description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">Nominal</label>
                        <input wire:model="form.amount" type="number" min="0" class="w-full rounded-xl border-slate-300 text-sm">
                        @error('form.amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">Nominal Terbayar</label>
                        <input wire:model="form.paid_amount" type="number" min="0" class="w-full rounded-xl border-slate-300 text-sm">
                        @error('form.paid_amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">Tanggal Terbit</label>
                        <input wire:model="form.issued_date" type="date" class="w-full rounded-xl border-slate-300 text-sm">
                        @error('form.issued_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">Tanggal Jatuh Tempo</label>
                        <input wire:model="form.due_date" type="date" class="w-full rounded-xl border-slate-300 text-sm">
                        @error('form.due_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">Status</label>
                        <select wire:model="form.status" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="draft">Draft</option>
                            <option value="published">Terbit</option>
                            <option value="partial">Sebagian</option>
                            <option value="paid">Lunas</option>
                        </select>
                        @error('form.status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">Metode Pembayaran</label>
                        <input wire:model="form.payment_method" class="w-full rounded-xl border-slate-300 text-sm" placeholder="Opsional">
                        @error('form.payment_method') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium">Catatan</label>
                        <textarea wire:model="form.notes" rows="3" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                        @error('form.notes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2 flex justify-end border-t pt-4">
                        <x-admin.loading-button type="button" target="save" wire:click="save">Buat Tagihan</x-admin.loading-button>
                    </div>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Import Tagihan CSV</h3>
                        <p class="mt-1 text-sm text-slate-500">Format file kompatibel Excel: <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">institution_code,student_nis,title,amount,due_date,issued_date,description</code></p>
                    </div>

                    <a href="{{ route('administration.invoices.template') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                        Unduh Template
                    </a>
                </div>
            </div>
            <div class="space-y-5 p-6">
                @if (session('import-status'))
                    <div class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                        {{ session('import-status') }}
                    </div>
                @endif

                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Isi <span class="font-medium">institution_code</span> sesuai kode instansi. Referensi siswa bisa pakai <span class="font-medium">student_nis</span>, atau nanti diperluas ke NISN/nama jika dibutuhkan.
                </div>

                <div class="grid gap-4 lg:grid-cols-[0.8fr_1.2fr]">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <label class="mb-2 block text-sm font-medium text-slate-800">Upload File CSV</label>
                        <input wire:model="importFile" type="file" accept=".csv,text/csv,text/plain" class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-slate-700">
                        @error('importFile') <p class="mt-2 text-xs text-rose-600">{{ $message }}</p> @enderror

                        <div class="mt-4 flex flex-wrap gap-2">
                            <x-admin.loading-button type="button" target="previewImportFile" wire:click="previewImportFile" variant="secondary">Preview File</x-admin.loading-button>
                            <x-admin.loading-button type="button" target="importUploadedCsv" wire:click="importUploadedCsv">Import File</x-admin.loading-button>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">CSV Tagihan Manual</label>
                        <textarea wire:model="importCsv" rows="8" class="w-full rounded-2xl border-slate-300 font-mono text-xs"></textarea>
                        @error('importCsv') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                    <div>
                        <div class="font-medium text-slate-900">Baris siap import: {{ $importReadyCount }}</div>
                        <div>Preview tidak akan menyimpan data. Klik import setelah seluruh baris valid.</div>
                    </div>
                    <div class="flex gap-3">
                        <x-admin.loading-button type="button" target="previewImport" wire:click="previewImport">Preview CSV</x-admin.loading-button>
                        <x-admin.loading-button type="button" target="importCsv" wire:click="importCsv">Import Tagihan</x-admin.loading-button>
                    </div>
                </div>

                @if ($importErrors !== [])
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        <div class="font-medium text-rose-900">Error umum CSV</div>
                        <ul class="mt-2 space-y-1">
                            @foreach ($importErrors as $error)
                                <li>- {{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($importPreview !== [])
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Baris</th>
                                    <th class="px-4 py-3">Instansi</th>
                                    <th class="px-4 py-3">Siswa</th>
                                    <th class="px-4 py-3">Tagihan</th>
                                    <th class="px-4 py-3">Nominal</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($importPreview as $row)
                                    <tr>
                                        <td class="px-4 py-3 align-top text-slate-500">{{ $row['row_number'] }}</td>
                                        <td class="px-4 py-3 align-top">
                                            <div class="font-medium text-slate-900">{{ $row['institution_name'] ?: $row['institution_code'] }}</div>
                                            <div class="text-xs text-slate-500">{{ $row['institution_code'] }}</div>
                                        </td>
                                        <td class="px-4 py-3 align-top">
                                            <div class="font-medium text-slate-900">{{ $row['student_name'] ?: '-' }}</div>
                                            <div class="text-xs text-slate-500">{{ $row['student_reference'] ?: 'Tanpa siswa spesifik' }}</div>
                                        </td>
                                        <td class="px-4 py-3 align-top">
                                            <div class="font-medium text-slate-900">{{ $row['title'] }}</div>
                                            <div class="text-xs text-slate-500">Jatuh tempo {{ $row['due_date'] ?: '-' }}</div>
                                        </td>
                                        <td class="px-4 py-3 align-top text-slate-700">Rp {{ number_format((float) $row['amount'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 align-top">
                                            @if ($row['ready'])
                                                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700">Siap import</span>
                                            @else
                                                <div class="space-y-1">
                                                    <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-xs font-medium text-rose-700">Perlu perbaikan</span>
                                                    @foreach ($row['errors'] as $error)
                                                        <div class="text-xs text-rose-600">{{ $error }}</div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">Tagihan Terbaru</h3>
        <div class="mt-4 space-y-3">
            @forelse ($recentInvoices as $invoice)
                <div class="rounded-xl border border-slate-200 px-4 py-3 text-sm">
                    <div class="font-medium text-slate-900">{{ $invoice->title }}</div>
                    <div class="text-slate-500">{{ $invoice->invoice_number }} · Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada tagihan.</p>
            @endforelse
        </div>
    </section>
</div>
