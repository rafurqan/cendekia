<div class="space-y-6">
    @if (! $student)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
            Jadwal siswa hanya tersedia untuk akun siswa atau halaman detail siswa yang valid.
        </section>
    @else
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                        Jadwal Siswa
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-emerald-950">{{ $student->full_name }}</h3>
                    <p class="mt-1 text-sm text-emerald-800">
                        {{ $enrollment?->classroom?->name ?? $student->classroom?->name ?? 'Kelas belum dipilih' }}
                        · {{ $enrollment?->academicPeriod?->code ?? $enrollment?->classroom?->academicPeriod?->code ?? 'Periode belum tersedia' }}
                        · {{ $enrollment?->academicPeriod?->curriculum?->name ?? $enrollment?->classroom?->academicPeriod?->curriculum?->name ?? 'Kurikulum belum tersedia' }}
                    </p>
                </div>

                <div class="w-full lg:w-72">
                    <label for="student-schedule-period" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-emerald-700">Periode Aktif</label>
                    <select id="student-schedule-period" wire:model.live="periodFilter" class="block h-10 w-full rounded-xl border-emerald-200 bg-white text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}">{{ $period->code }} · {{ $period->curriculum?->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Jadwal Pelajaran</h3>
                    <p class="mt-1 text-sm text-slate-500">Data dibaca dari penempatan kelas aktif siswa, pengampu mapel, dan schedule entry periode terpilih.</p>
                </div>

                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                    <button type="button" wire:click="setMode('weekly')" class="{{ $mode === 'weekly' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }} rounded-lg px-3 py-2 text-sm font-semibold transition">Mingguan</button>
                    <button type="button" wire:click="setMode('today')" class="{{ $mode === 'today' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }} rounded-lg px-3 py-2 text-sm font-semibold transition">Hari Ini</button>
                </div>
            </div>

            @if ($scheduleRows->isEmpty())
                <div class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center">
                    <h4 class="text-base font-semibold text-slate-900">Belum ada jadwal untuk periode ini</h4>
                    <p class="mx-auto mt-2 max-w-xl text-sm text-slate-500">Pastikan siswa sudah ditempatkan ke kelas periode aktif, mapel punya penawaran, pengampu sudah terbentuk, dan jadwal entry sudah dibuat.</p>
                </div>
            @elseif ($mode === 'today')
                <div class="mt-5 space-y-3">
                    @forelse ($todayRows as $entry)
                        <x-students.schedule-card :entry="$entry" />
                    @empty
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">Tidak ada jadwal hari ini.</div>
                    @endforelse
                </div>
            @else
                <div class="mt-5 grid gap-4 xl:grid-cols-2">
                    @foreach ($groupedSchedule as $day)
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <h4 class="text-sm font-semibold text-slate-900">{{ $day['label'] }}</h4>
                            <div class="mt-3 space-y-3">
                                @foreach ($day['rows'] as $entry)
                                    <x-students.schedule-card :entry="$entry" />
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
