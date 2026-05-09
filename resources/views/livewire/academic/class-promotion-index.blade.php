<div class="space-y-6">
    @if ($bannerMessage !== '')
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ $bannerMessage }}
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <h3 class="text-lg font-semibold text-slate-900">Promosi Kelas</h3>
                <p class="mt-1 text-sm text-slate-500">Buat preview kenaikan kelas tanpa side effect, review keputusan per siswa, lalu commit idempotent agar rerun tidak menggandakan enrollment.</p>
            </div>

            <div class="grid w-full gap-3 md:grid-cols-2 lg:max-w-3xl">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Periode Asal</label>
                    <select wire:model.live="sourcePeriodId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Pilih periode asal</option>
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}">{{ $period->institution?->name }} · {{ $period->code }}</option>
                        @endforeach
                    </select>
                    @error('sourcePeriodId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Periode Tujuan</label>
                    <select wire:model.live="targetPeriodId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Pilih periode tujuan</option>
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}">{{ $period->institution?->name }} · {{ $period->code }}</option>
                        @endforeach
                    </select>
                    @error('targetPeriodId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <x-admin.loading-button type="button" target="preview" wire:click="preview" variant="outline">Preview</x-admin.loading-button>
            <x-admin.loading-button type="button" target="commit" wire:click="commit" variant="secondary">Jalankan Promosi</x-admin.loading-button>
        </div>
    </div>

    @if ($result !== [])
        <div class="grid gap-3 sm:grid-cols-4">
            <x-admin.stat-card label="Naik" :value="number_format($result['promoted'] ?? 0)" />
            <x-admin.stat-card label="Tinggal" :value="number_format($result['repeated'] ?? 0)" />
            <x-admin.stat-card label="Lulus" :value="number_format($result['graduated'] ?? 0)" />
            <x-admin.stat-card label="Skip" :value="number_format($result['skipped'] ?? 0)" />
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3 text-left font-semibold">Siswa</th>
                    <th class="px-5 py-3 text-left font-semibold">Kelas Asal</th>
                    <th class="px-5 py-3 text-left font-semibold">Keputusan</th>
                    <th class="px-5 py-3 text-left font-semibold">Kelas Tujuan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($previewRows as $row)
                    <tr>
                        <td class="px-5 py-4 font-semibold text-slate-900">{{ $row['student_name'] }}</td>
                        <td class="px-5 py-4 text-slate-600">{{ $row['source_classroom_name'] }}</td>
                        <td class="px-5 py-4">
                            <select wire:model="decisions.{{ $row['source_enrollment_id'] }}.decision" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="PROMOTE">PROMOTE</option>
                                <option value="REPEAT">REPEAT</option>
                                <option value="GRADUATE">GRADUATE</option>
                                <option value="SKIP">SKIP</option>
                            </select>
                        </td>
                        <td class="px-5 py-4">
                            <select wire:model="decisions.{{ $row['source_enrollment_id'] }}.target_classroom_id" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Tanpa kelas tujuan</option>
                                @foreach ($targetClassrooms as $classroom)
                                    <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                            <div class="mt-1 text-xs text-slate-500">Default: {{ $row['target_classroom_name'] ?? 'Lulus/tidak ada kelas target' }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-center text-slate-500">Klik preview untuk menampilkan proposal promosi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
