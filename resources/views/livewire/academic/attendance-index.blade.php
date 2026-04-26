<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        <x-admin.stat-card label="Total Presensi" :value="number_format($stats['total'])" />
        <x-admin.stat-card label="Hadir" :value="number_format($stats['present'])" tone="emerald" />
        <x-admin.stat-card label="Terlambat" :value="number_format($stats['late'])" tone="amber" />
        <x-admin.stat-card label="Alfa" :value="number_format($stats['absent'])" />
        <x-admin.stat-card label="Waktu Mengajar" :value="number_format($stats['minutes']).' menit'" tone="blue" />
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Filter {{ $activeLabel }}</h3>
                <p class="mt-1 text-sm text-slate-500">Gunakan filter periode, instansi, tahun ajaran, dan kelas untuk membaca rekap yang relevan.</p>
            </div>
        </div>

        <div class="grid gap-4 p-6 lg:grid-cols-5">
            <div>
                <label for="academic-attendance-month" class="mb-2 block text-sm font-medium text-slate-700">Bulan</label>
                <select id="academic-attendance-month" wire:model.live="month" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @foreach ($monthOptions as $monthValue => $monthLabel)
                        <option value="{{ $monthValue }}">{{ $monthLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-attendance-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun</label>
                <select id="academic-attendance-year" wire:model.live="year" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    @foreach ($yearOptions as $yearOption)
                        <option value="{{ $yearOption }}">{{ $yearOption }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-attendance-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi</label>
                <select id="academic-attendance-institution" wire:model.live="institutionFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua instansi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-attendance-year-filter" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                <select id="academic-attendance-year-filter" wire:model.live="academicYearFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="academic-attendance-classroom" class="mb-2 block text-sm font-medium text-slate-700">Kelas</label>
                <select id="academic-attendance-classroom" wire:model.live="classroomFilter" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <h3 class="text-lg font-semibold text-slate-900">{{ $activeLabel }}</h3>
            <p class="mt-1 text-sm text-slate-500">{{ $activeDescription }}</p>
        </div>

        <div wire:loading.remove wire:target="month,year,institutionFilter,academicYearFilter,classroomFilter">
            @if ($activeTab === 'subjects')
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Guru</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">No Kartu</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Mapel</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Sesi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Total Waktu</th>
                                @foreach ($statusColumns as $status)
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">{{ $status->label() }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($subjectTeacherRows as $row)
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-900">{{ $row['name'] }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $row['institution'] }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['card_number'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['subjects'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ number_format($row['sessions']) }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ number_format($row['minutes']) }} menit</td>
                                    @foreach ($statusColumns as $status)
                                        <td class="px-6 py-4 text-slate-600">{{ number_format($row['counts'][$status->value] ?? 0) }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 5 + count($statusColumns) }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada data guru mapel untuk filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif ($activeTab === 'staff')
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Nama</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Tipe</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">No Kartu</th>
                                @foreach ($statusColumns as $status)
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">{{ $status->label() }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($staffRows as $row)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-slate-900">{{ $row['name'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['type'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['institution'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['card_number'] }}</td>
                                    @foreach ($statusColumns as $status)
                                        <td class="px-6 py-4 text-slate-600">{{ number_format($row['counts'][$status->value] ?? 0) }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 4 + count($statusColumns) }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada data guru atau staf untuk filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Nama</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">No Kartu</th>
                                <th class="px-6 py-3 text-left font-semibold text-slate-600">Kelas</th>
                                @foreach ($statusColumns as $status)
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">{{ $status->label() }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($studentRows as $row)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-slate-900">{{ $row['name'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['institution'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['card_number'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['classroom'] }}</td>
                                    @foreach ($statusColumns as $status)
                                        <td class="px-6 py-4 text-slate-600">{{ number_format($row['counts'][$status->value] ?? 0) }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 4 + count($statusColumns) }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada data siswa untuk filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="p-6" wire:loading.block wire:target="month,year,institutionFilter,academicYearFilter,classroomFilter">
            <x-admin.table-skeleton rows="5" columns="8" />
        </div>
    </section>
</div>
