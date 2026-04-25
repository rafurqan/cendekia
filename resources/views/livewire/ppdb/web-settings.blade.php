<div class="space-y-6">
    @if ($bannerMessage !== '')
        <section
            class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    @if (!$currentInstitution)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900 shadow-sm">
            Master instansi belum tersedia. Jalankan seeder `StaffMasterDataSeeder` lebih dulu sebelum pengaturan PPDB
            dipakai.
        </section>
    @else
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div>
                    <label for="ppdb-institution" class="mb-2 block text-sm font-medium text-slate-700">
                        Instansi <span class="text-rose-500">*</span>
                    </label>
                    <select id="ppdb-institution" wire:model.live="institutionId"
                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap gap-2">
                    <span
                        class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600">
                        Instansi aktif: {{ $currentInstitution->name }}
                    </span>
                    @php
                        $currentAcademicYear = $academicYears->firstWhere('id', $profileAcademicYearId);
                    @endphp
                    @if ($currentAcademicYear)
                        <span
                            class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-700">
                            Tahun ajaran: {{ $currentAcademicYear->name }}
                        </span>
                    @endif
                    @if (!$canUpdate)
                        <span
                            class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700">
                            Akses lihat saja
                        </span>
                    @endif
                </div>
            </div>

            <div class="mt-6 border-t border-slate-200 pt-5">
                <div class="flex flex-wrap gap-2">
                    @foreach ($tabs as $tab)
                        <button type="button" wire:click="switchTab('{{ $tab['key'] }}')"
                            class="inline-flex items-center rounded-xl border px-4 py-2 text-sm font-medium transition {{ $activePanel === 'settings' && $activeTab === $tab['key'] ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900' }}">
                            {{ $tab['label'] }}
                        </button>
                    @endforeach
                    <button type="button" wire:click="switchPanel('analytics')"
                        class="inline-flex items-center rounded-xl border px-4 py-2 text-sm font-medium transition {{ $activePanel === 'analytics' ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900' }}">
                        Analitik
                    </button>

                    @if ($previewUrl)
                        <a href="{{ $previewUrl }}" target="_blank" rel="noreferrer"
                            class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-medium text-blue-700 transition hover:bg-blue-100">
                            Kunjungi Website
                        </a>
                    @endif
                </div>

                <div class="mt-4 flex flex-wrap gap-2">

                </div>
            </div>
        </section>

        @if ($activePanel === 'analytics')
            <section class="space-y-6">
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <article
                        class="overflow-hidden rounded-3xl bg-gradient-to-br from-sky-700 via-cyan-700 to-sky-600 p-6 text-white shadow-lg shadow-cyan-900/10">
                        <p class="text-sm font-medium text-cyan-100">Pengunjung Hari Ini</p>
                        <p class="mt-4 text-4xl font-semibold tracking-tight">
                            {{ number_format((int) ($analyticsSummary['today_total'] ?? 0)) }}</p>
                        <p class="mt-2 text-sm text-cyan-100">Total kunjungan landing page PPDB hari ini.</p>
                    </article>

                    <article
                        class="overflow-hidden rounded-3xl bg-gradient-to-br from-violet-700 via-fuchsia-700 to-violet-600 p-6 text-white shadow-lg shadow-violet-900/10">
                        <p class="text-sm font-medium text-violet-100">Pengunjung Unik Hari Ini</p>
                        <p class="mt-4 text-4xl font-semibold tracking-tight">
                            {{ number_format((int) ($analyticsSummary['today_unique'] ?? 0)) }}</p>
                        <p class="mt-2 text-sm text-violet-100">Visitor unik berdasarkan kombinasi IP dan browser.</p>
                    </article>

                    <article
                        class="overflow-hidden rounded-3xl bg-gradient-to-br from-amber-400 via-yellow-400 to-orange-400 p-6 text-slate-900 shadow-lg shadow-amber-500/10">
                        <p class="text-sm font-medium text-amber-950/80">Pengunjung Bulan Ini</p>
                        <p class="mt-4 text-4xl font-semibold tracking-tight">
                            {{ number_format((int) ($analyticsSummary['month_total'] ?? 0)) }}</p>
                        <p class="mt-2 text-sm text-amber-950/70">Akumulasi kunjungan selama bulan berjalan.</p>
                    </article>

                    <article
                        class="overflow-hidden rounded-3xl bg-gradient-to-br from-rose-500 via-pink-500 to-rose-600 p-6 text-white shadow-lg shadow-rose-900/10">
                        <p class="text-sm font-medium text-rose-100">Pengunjung Unik Bulan Ini</p>
                        <p class="mt-4 text-4xl font-semibold tracking-tight">
                            {{ number_format((int) ($analyticsSummary['month_unique'] ?? 0)) }}</p>
                        <p class="mt-2 text-sm text-rose-100">Visitor unik yang datang selama bulan berjalan.</p>
                    </article>
                </div>

                <section class="relative rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <x-admin.loading-overlay viewport target="applyAnalyticsFilters" />

                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900">Tren Pengunjung</h3>
                                <p class="mt-1 text-sm text-slate-500">Pantau total kunjungan dan pengunjung unik
                                    halaman landing PPDB per hari.</p>
                            </div>

                            <form wire:submit="applyAnalyticsFilters"
                                class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                <div>
                                    <label for="analytics-start-date"
                                        class="mb-2 block text-sm font-medium text-slate-700">Mulai</label>
                                    <input id="analytics-start-date" type="date" wire:model="analyticsStartDate"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                </div>

                                <div>
                                    <label for="analytics-end-date"
                                        class="mb-2 block text-sm font-medium text-slate-700">Sampai</label>
                                    <input id="analytics-end-date" type="date" wire:model="analyticsEndDate"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                </div>

                                <x-admin.loading-button target="applyAnalyticsFilters">
                                    Filter
                                </x-admin.loading-button>
                            </form>
                        </div>
                    </div>

                    <div class="space-y-5 px-6 py-6">
                        <div class="flex flex-wrap items-center gap-4 text-sm text-slate-600">
                            <div class="inline-flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full bg-cyan-600"></span>
                                Total Pengunjung
                            </div>
                            <div class="inline-flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full bg-violet-500"></span>
                                Pengunjung Unik
                            </div>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                Rentang {{ $analyticsSummary['start_date'] ?? $analyticsStartDate }} s/d
                                {{ $analyticsSummary['end_date'] ?? $analyticsEndDate }}
                            </span>
                        </div>

                        <div class="overflow-x-auto rounded-3xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="min-w-[780px]">
                                <svg viewBox="0 0 {{ $analyticsChart['width'] }} {{ $analyticsChart['height'] }}"
                                    class="h-[280px] w-full">
                                    @foreach ($analyticsChart['grid_lines'] as $line)
                                        <line x1="28" y1="{{ $line['y'] }}"
                                            x2="{{ $analyticsChart['width'] - 28 }}" y2="{{ $line['y'] }}"
                                            stroke="#dbe4ee" stroke-dasharray="4 6" />
                                        <text x="0" y="{{ $line['y'] + 4 }}" fill="#94a3b8"
                                            font-size="11">{{ number_format($line['value']) }}</text>
                                    @endforeach

                                    @if ($analyticsChart['area_points'] !== '')
                                        <polygon points="{{ $analyticsChart['area_points'] }}"
                                            fill="rgba(8,145,178,0.12)"></polygon>
                                    @endif

                                    @if ($analyticsChart['total_points'] !== '')
                                        <polyline points="{{ $analyticsChart['total_points'] }}" fill="none"
                                            stroke="#0891b2" stroke-width="4" stroke-linecap="round"
                                            stroke-linejoin="round"></polyline>
                                    @endif

                                    @if ($analyticsChart['unique_points'] !== '')
                                        <polyline points="{{ $analyticsChart['unique_points'] }}" fill="none"
                                            stroke="#8b5cf6" stroke-width="4" stroke-linecap="round"
                                            stroke-linejoin="round"></polyline>
                                    @endif

                                    @foreach ($analyticsChart['points'] as $point)
                                        <circle cx="{{ $point['x'] }}" cy="{{ $point['total_y'] }}" r="4.5"
                                            fill="#0891b2"></circle>
                                        <circle cx="{{ $point['x'] }}" cy="{{ $point['unique_y'] }}" r="4.5"
                                            fill="#8b5cf6"></circle>
                                    @endforeach

                                    @foreach ($analyticsChart['labels'] as $label)
                                        <text x="{{ $label['x'] }}" y="{{ $analyticsChart['height'] - 10 }}"
                                            fill="#64748b" font-size="11"
                                            text-anchor="middle">{{ $label['label'] }}</text>
                                    @endforeach
                                </svg>
                            </div>
                        </div>
                    </div>
                </section>
            </section>
        @elseif ($activeTab === 'profil')
            <section class="relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <x-admin.loading-overlay viewport target="saveProfile,removeLogo" />

                <form wire:submit="saveProfile" class="grid gap-6 xl:grid-cols-[320px_minmax(0,1fr)]">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50/80 p-5">
                        <div class="flex flex-col items-center gap-4 text-center">
                            <div
                                class="flex h-40 w-40 items-center justify-center overflow-hidden rounded-[2rem] border border-slate-200 bg-white text-slate-300 shadow-sm">
                                @if ($this->logoPreviewUrl)
                                    <img src="{{ $this->logoPreviewUrl }}" alt="Preview logo PPDB"
                                        class="h-full w-full object-cover">
                                @else
                                    <svg class="h-16 w-16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15.75 6.75h.008v.008h-.008V6.75Zm-7.5 0h.008v.008H8.25V6.75Zm3.75 10.5c2.487 0 4.5-1.79 4.5-4s-2.013-4-4.5-4-4.5 1.79-4.5 4 2.013 4 4.5 4Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3.75 19.5h16.5A1.5 1.5 0 0 0 21.75 18V6A1.5 1.5 0 0 0 20.25 4.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Z" />
                                    </svg>
                                @endif
                            </div>

                            <div class="space-y-2">
                                <label for="ppdb-logo"
                                    class="inline-flex cursor-pointer items-center justify-center rounded-2xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                                    {{ $this->logoPreviewUrl ? 'Ganti Logo' : 'Pilih Logo' }}
                                </label>
                                <input id="ppdb-logo" type="file" wire:model.live="profileLogo" class="hidden"
                                    accept=".jpg,.jpeg,.png,.heic,.heif">
                                <p class="text-sm text-slate-500">Maksimum 10MB. Format: jpg, jpeg, png, heic, heif.
                                </p>

                                @if (($profileExistingLogoPath || $profileLogo) && $canUpdate)
                                    <x-admin.loading-button type="button" variant="danger" target="removeLogo"
                                        wire:click="removeLogo">
                                        Hapus Logo
                                    </x-admin.loading-button>
                                @endif

                                @error('profileLogo')
                                    <p class="text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <div class="grid gap-5 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <label for="ppdb-profile-title"
                                    class="mb-2 block text-sm font-medium text-slate-700">Judul Web <span
                                        class="text-rose-500">*</span></label>
                                <input id="ppdb-profile-title" type="text" wire:model="profileTitle"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('profileTitle')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label for="ppdb-profile-institution"
                                    class="mb-2 block text-sm font-medium text-slate-700">Nama Instansi</label>
                                <input id="ppdb-profile-institution" type="text"
                                    value="{{ $currentInstitution->name }}" readonly
                                    class="block w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-600 shadow-sm focus:border-slate-200 focus:ring-0">
                                <p class="mt-2 text-sm text-slate-500">Nama instansi mengikuti master instansi yang
                                    sedang dipilih di atas.</p>
                            </div>

                            <div>
                                <label for="ppdb-profile-phone"
                                    class="mb-2 block text-sm font-medium text-slate-700">No Telp Lembaga</label>
                                <input id="ppdb-profile-phone" type="text" wire:model="profilePhone"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('profilePhone')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ppdb-profile-email"
                                    class="mb-2 block text-sm font-medium text-slate-700">Email Lembaga</label>
                                <input id="ppdb-profile-email" type="email" wire:model="profileEmail"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('profileEmail')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label for="ppdb-profile-address"
                                    class="mb-2 block text-sm font-medium text-slate-700">Alamat Lembaga</label>
                                <textarea id="ppdb-profile-address" wire:model="profileAddress" rows="3"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                                @error('profileAddress')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ppdb-profile-contact-name"
                                    class="mb-2 block text-sm font-medium text-slate-700">Nama PIC Pendaftaran</label>
                                <input id="ppdb-profile-contact-name" type="text" wire:model="profileContactName"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('profileContactName')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ppdb-profile-contact-phone"
                                    class="mb-2 block text-sm font-medium text-slate-700">No Whatsapp PIC</label>
                                <input id="ppdb-profile-contact-phone" type="text"
                                    wire:model="profileContactPhone"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('profileContactPhone')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ppdb-profile-status"
                                    class="mb-2 block text-sm font-medium text-slate-700">Status PPDB <span
                                        class="text-rose-500">*</span></label>
                                <select id="ppdb-profile-status" wire:model="profileStatus"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    @foreach ($ppdbStatusOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('profileStatus')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ppdb-profile-academic-year"
                                    class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                                <select id="ppdb-profile-academic-year" wire:model="profileAcademicYearId"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    <option value="">Pilih tahun ajaran</option>
                                    @foreach ($academicYears as $academicYear)
                                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                                    @endforeach
                                </select>
                                @error('profileAcademicYearId')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ppdb-profile-sort-order"
                                    class="mb-2 block text-sm font-medium text-slate-700">Urutan PPDB <span
                                        class="text-rose-500">*</span></label>
                                <input id="ppdb-profile-sort-order" type="number" min="1"
                                    wire:model="profileSortOrder"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('profileSortOrder')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ppdb-profile-website"
                                    class="mb-2 block text-sm font-medium text-slate-700">URL Website PPDB</label>
                                <input id="ppdb-profile-website" type="url" wire:model="profileWebsiteUrl"
                                    placeholder="https://example.com/ppdb"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('profileWebsiteUrl')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        @if ($canUpdate)
                            <div class="mt-6 bg-white pb-6 pt-6">
                                <div class="mb-6 border-t border-slate-200"></div>
                                <div class="flex justify-end">
                                    <x-admin.loading-button target="saveProfile">
                                        Simpan Pengaturan
                                    </x-admin.loading-button>
                                </div>
                            </div>
                        @endif
                    </div>
                </form>
            </section>
        @elseif ($activeTab === 'beranda')
            <section class="space-y-4">
                <section class="relative rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <x-admin.loading-overlay viewport target="saveHomepageStepForm,saveHomepage,removeHomepageStep" />

                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900">Alur Pendaftaran</h3>
                                <p class="mt-1 text-sm text-slate-500">Setiap instansi memiliki daftar tahap sendiri.
                                    Urutan otomatis mengikuti susunan item yang tersimpan.</p>
                            </div>

                            @if ($canUpdate)
                                <x-admin.action-button type="button" variant="secondary"
                                    wire:click="startAddingHomepageStep">
                                    Tambah Tahapan
                                </x-admin.action-button>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-6 px-6 py-6">
                        <div class="overflow-x-auto rounded-2xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Urutan</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Nama</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Deskripsi</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Ilustrasi</th>
                                        <th class="px-6 py-3 text-center font-semibold text-slate-600">Tampilkan</th>
                                        <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @forelse ($homepageRows as $row)
                                        @php
                                            $actualIndex = collect($homepageSteps)->search(
                                                fn(array $candidate): bool => $candidate['id'] === $row['id'],
                                            );
                                        @endphp
                                        <tr wire:key="homepage-row-{{ $row['id'] }}">
                                            <td class="px-6 py-4">
                                                <span
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-xs font-semibold text-emerald-700">
                                                    {{ $row['order'] }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 font-medium text-slate-900">{{ $row['name'] }}</td>
                                            <td class="px-6 py-4 text-slate-600">{{ $row['description'] }}</td>
                                            <td class="px-6 py-4">
                                                @if (($row['illustration_type'] ?? 'none') === 'image' && filled($row['illustration_path'] ?? null))
                                                    <img src="{{ Storage::disk(config('cendekia.storage.media_disk', 'public'))->url($row['illustration_path']) }}"
                                                        alt="{{ $row['name'] }}"
                                                        class="h-12 w-12 rounded-xl border border-slate-200 object-cover">
                                                @elseif (($row['illustration_type'] ?? 'none') === 'lottie' && filled($row['lottie_url'] ?? null))
                                                    <x-admin.status-badge tone="info">URL
                                                        Lottie</x-admin.status-badge>
                                                @else
                                                    <x-admin.status-badge>Ikon</x-admin.status-badge>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                @if ($actualIndex !== false)
                                                    @if ($canUpdate)
                                                        <x-admin.toggle
                                                            :wire:model="'homepageSteps.'.$actualIndex.'.is_visible'"
                                                            :checked="(bool) ($homepageSteps[$actualIndex][
                                                                'is_visible'
                                                            ] ?? false)" on-label="Tampil" off-label="Sembunyi"
                                                            :show-label="false" />
                                                    @else
                                                        <x-admin.status-badge :tone="(bool) ($homepageSteps[$actualIndex]['is_visible'] ??
                                                            false)
                                                            ? 'success'
                                                            : 'neutral'">
                                                            {{ (bool) ($homepageSteps[$actualIndex]['is_visible'] ?? false) ? 'Tampil' : 'Sembunyi' }}
                                                        </x-admin.status-badge>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="flex justify-end gap-2">
                                                    @if ($canUpdate)
                                                        <x-admin.action-button type="button" variant="subtle"
                                                            size="sm"
                                                            wire:click="editHomepageStep('{{ $row['id'] }}')">Edit</x-admin.action-button>
                                                        <x-admin.action-button type="button" variant="danger-outline"
                                                            size="sm"
                                                            wire:click="removeHomepageStep('{{ $row['id'] }}')">Hapus</x-admin.action-button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-500">
                                                Belum ada tahapan alur pendaftaran.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if ($activeModal === 'homepage-step')
                            <x-admin.modal-shell
                                title="{{ $editingHomepageStepId !== '' ? 'Edit Tahapan' : 'Tambah Tahapan' }}"
                                description="Kelola satu tahap alur pendaftaran dalam popup agar daftar utama tetap fokus."
                                maxWidth="2xl" target="saveHomepageStepForm" closeAction="cancelHomepageStepForm">
                                <h4 class="text-base font-semibold text-slate-900">
                                    {{ $editingHomepageStepId !== '' ? 'Edit Tahapan' : 'Tambah Tahapan' }}</h4>
                                <div class="mt-4 space-y-4">
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Nama
                                            Tahapan</label>
                                        <input type="text" wire:model="homepageStepForm.name"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        @error('homepageStepForm.name')
                                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Deskripsi</label>
                                        <textarea wire:model="homepageStepForm.description" rows="4"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                                        @error('homepageStepForm.description')
                                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Jenis
                                            Ilustrasi</label>
                                        <select wire:model.live="homepageStepForm.illustration_type"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            <option value="none">Ikon Saja</option>
                                            <option value="image">Upload Gambar</option>
                                            <option value="lottie">URL Lottie</option>
                                        </select>
                                    </div>

                                    @if (($homepageStepForm['illustration_type'] ?? 'none') === 'image')
                                        <div class="space-y-3">
                                            <input type="file" wire:model.live="homepageStepIllustrationImage"
                                                accept=".jpg,.jpeg,.png,.webp"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            @error('homepageStepIllustrationImage')
                                                <p class="text-sm text-rose-600">{{ $message }}</p>
                                            @enderror
                                            @if ($this->homepageStepFormImagePreviewUrl)
                                                <img src="{{ $this->homepageStepFormImagePreviewUrl }}"
                                                    alt="Preview ilustrasi tahapan"
                                                    class="h-32 w-full rounded-2xl border border-slate-200 object-cover">
                                            @endif
                                        </div>
                                    @elseif (($homepageStepForm['illustration_type'] ?? 'none') === 'lottie')
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">URL
                                                Lottie</label>
                                            <input type="url" wire:model="homepageStepForm.lottie_url"
                                                placeholder="https://example.com/file.json"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            @error('homepageStepForm.lottie_url')
                                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    @else
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">Ikon
                                                Fallback</label>
                                            <input type="text" wire:model="homepageStepForm.icon"
                                                placeholder="clipboard"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        </div>
                                    @endif

                                    <div
                                        class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3">
                                        <div>
                                            <div class="text-sm font-medium text-slate-900">Tampilkan di Website</div>
                                            <p class="text-xs text-slate-500">Kontrol tampil item pada landing page
                                                publik.</p>
                                        </div>
                                        <x-admin.toggle wire:model="homepageStepForm.is_visible" on-label="Tampil"
                                            off-label="Sembunyi" />
                                    </div>

                                    @if ($canUpdate)
                                        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                            <x-admin.loading-button type="button" target="saveHomepageStepForm"
                                                wire:click="saveHomepageStepForm">
                                                {{ $editingHomepageStepId !== '' ? 'Perbarui Tahapan' : 'Tambah Tahapan' }}
                                            </x-admin.loading-button>
                                            <x-admin.action-button type="button" variant="outline"
                                                wire:click="cancelHomepageStepForm">Batal</x-admin.action-button>
                                        </div>
                                    @endif
                                </div>
                            </x-admin.modal-shell>
                        @endif
                    </div>

                    @if ($canUpdate)
                        <div class="mt-8 rounded-b-2xl bg-white px-6 pb-8 pt-6">
                            <div class="mb-6 border-t border-slate-200"></div>
                            <div class="flex justify-end">
                                <x-admin.loading-button type="button" target="saveHomepage"
                                    wire:click="saveHomepage">
                                    Simpan Pengaturan Beranda
                                </x-admin.loading-button>
                            </div>
                        </div>
                    @endif
                </section>
            </section>
        @elseif ($activeTab === 'jadwal')
            <section class="space-y-4">
                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4 text-sm text-blue-900 shadow-sm">
                    Kuota global akan dipakai untuk semua jalur. Jika memilih kuota per jalur, isi kuota masing-masing
                    jalur penerimaan yang aktif.
                </div>

                <section class="relative rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <x-admin.loading-overlay viewport target="saveScheduleForm,saveSchedules,removeSchedule" />

                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900">Daftar Jadwal PPDB</h3>
                                <p class="mt-1 text-sm text-slate-500">Gelombang, kuota, dan biaya pendaftaran dikelola
                                    per instansi.</p>
                            </div>

                            @if ($canUpdate)
                                <x-admin.action-button type="button" variant="secondary"
                                    wire:click="startAddingSchedule">
                                    Tambah Jadwal
                                </x-admin.action-button>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-6 px-6 py-6">
                        <div class="overflow-x-auto rounded-2xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Gelombang</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Kuota</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Jenis Tagihan</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Biaya</th>
                                        <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                        <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @forelse ($scheduleRows as $row)
                                        <tr wire:key="schedule-row-{{ $row['id'] }}">
                                            <td class="px-6 py-4 font-medium text-slate-900">{{ $row['name'] }}</td>
                                            <td class="px-6 py-4 text-slate-600">{{ $row['date_label'] }}</td>
                                            <td class="px-6 py-4 text-slate-600">{{ $row['quota_label'] }}</td>
                                            <td class="px-6 py-4 text-slate-600">{{ $row['billing_type_name'] }}</td>
                                            <td class="px-6 py-4 text-slate-600">{{ $row['fee_label'] }}</td>
                                            <td class="px-6 py-4">
                                                <x-admin.status-badge :tone="$row['status'] === 'active' ? 'success' : 'danger'">
                                                    {{ $row['status'] === 'active' ? 'Aktif' : 'Tidak Aktif' }}
                                                </x-admin.status-badge>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="flex justify-end gap-2">
                                                    @if ($canUpdate)
                                                        <x-admin.action-button type="button" variant="subtle"
                                                            size="sm"
                                                            wire:click="editSchedule('{{ $row['id'] }}')">Edit</x-admin.action-button>
                                                        <x-admin.action-button type="button" variant="danger-outline"
                                                            size="sm"
                                                            wire:click="removeSchedule('{{ $row['id'] }}')">Hapus</x-admin.action-button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-500">
                                                Belum ada jadwal PPDB.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if ($activeModal === 'schedule')
                            <x-admin.modal-shell
                                title="{{ $editingScheduleId !== '' ? 'Edit Jadwal' : 'Tambah Jadwal' }}"
                                description="Form create dan update jadwal PPDB dibuka dalam popup agar daftar gelombang tetap mudah discan."
                                maxWidth="4xl" target="saveScheduleForm" closeAction="cancelScheduleForm">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-base font-semibold text-slate-900">
                                        {{ $editingScheduleId !== '' ? 'Edit Jadwal' : 'Tambah Jadwal' }}</h4>
                                    @if ($canUpdate)
                                        <x-admin.action-button type="button" variant="subtle" size="sm"
                                            wire:click="startAddingSchedule">Reset Form</x-admin.action-button>
                                    @endif
                                </div>

                                <div class="mt-4 space-y-4">
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Gelombang</label>
                                        <input type="text" wire:model="scheduleForm.name"
                                            placeholder="Pendaftaran Gelombang 1"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        @error('scheduleForm.name')
                                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="grid gap-4 md:grid-cols-2">
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">Tanggal
                                                Mulai</label>
                                            <input type="date" wire:model="scheduleForm.start_date"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            @error('scheduleForm.start_date')
                                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">Tanggal
                                                Selesai</label>
                                            <input type="date" wire:model="scheduleForm.end_date"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            @error('scheduleForm.end_date')
                                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Tipe Kuota
                                            Penerimaan</label>
                                        <select wire:model.live="scheduleForm.quota_type"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            <option value="global">Global (Satu kuota untuk semua)</option>
                                            <option value="per_path">Per Jalur Penerimaan</option>
                                        </select>
                                    </div>

                                    @if (($scheduleForm['quota_type'] ?? 'global') === 'global')
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">Kuota
                                                Penerimaan</label>
                                            <input type="number" min="0"
                                                wire:model="scheduleForm.quota_total"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        </div>
                                    @else
                                        <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4">
                                            <div class="text-sm font-semibold text-slate-900">Kuota Per Jalur</div>
                                            @forelse (($scheduleForm['path_quotas'] ?? []) as $index => $quota)
                                                <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_120px]">
                                                    <div
                                                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                                        {{ $quota['admission_path_name'] }}
                                                    </div>
                                                    <input type="number" min="0"
                                                        wire:model="scheduleForm.path_quotas.{{ $index }}.quota"
                                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                                </div>
                                            @empty
                                                <p class="text-sm text-slate-500">Belum ada jalur penerimaan aktif.</p>
                                            @endforelse
                                        </div>
                                    @endif

                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Biaya untuk semua
                                            jurusan?</label>
                                        <select wire:model.live="scheduleForm.fee_scope"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            <option value="all_majors">Ya, satu biaya untuk semua jurusan</option>
                                            <option value="per_major">Tidak, isi biaya per jurusan</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Jenis
                                            Tagihan</label>
                                        <select wire:model="scheduleForm.billing_type_id"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            <option value="">Pilih Jenis Tagihan</option>
                                            @foreach ($feeTypeOptions as $option)
                                                <option value="{{ $option['value'] }}">{{ $option['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('scheduleForm.billing_type_id')
                                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Posisi Status
                                            Pembayaran</label>
                                        <select wire:model="scheduleForm.billing_status_position"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            @foreach ($billingStatusOptions as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="grid gap-4 md:grid-cols-3">
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">Biaya
                                                Pendaftaran</label>
                                            <input type="number" min="0" wire:model="scheduleForm.fee_amount"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        </div>
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">Harga
                                                Coret</label>
                                            <input type="number" min="0"
                                                wire:model="scheduleForm.original_fee_amount"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        </div>
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">Min.
                                                Pembayaran</label>
                                            <input type="number" min="0"
                                                wire:model="scheduleForm.minimum_payment"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        </div>
                                    </div>

                                    @if (($scheduleForm['fee_scope'] ?? 'all_majors') === 'per_major')
                                        <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4">
                                            <div class="text-sm font-semibold text-slate-900">Biaya Per Jurusan</div>
                                            @foreach ($scheduleForm['major_prices'] ?? [] as $index => $price)
                                                <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_140px]">
                                                    <div
                                                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                                        {{ $price['major_name'] }}
                                                    </div>
                                                    <input type="number" min="0"
                                                        wire:model="scheduleForm.major_prices.{{ $index }}.amount"
                                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Keterangan</label>
                                        <textarea wire:model="scheduleForm.notes" rows="3" placeholder="Isi angka 0 apabila biaya pendaftaran gratis"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                                    </div>

                                    <div class="grid gap-4 md:grid-cols-2">
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">Status</label>
                                            <select wire:model="scheduleForm.status"
                                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                                <option value="active">Aktif</option>
                                                <option value="inactive">Tidak Aktif</option>
                                            </select>
                                        </div>
                                        <div
                                            class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3">
                                            <div>
                                                <div class="text-sm font-medium text-slate-900">Tampilkan di Website
                                                </div>
                                                <p class="text-xs text-slate-500">Kontrol publish jadwal di landing
                                                    page.</p>
                                            </div>
                                            <x-admin.toggle wire:model="scheduleForm.is_public" on-label="Publik"
                                                off-label="Draft" />
                                        </div>
                                    </div>

                                    @if ($canUpdate)
                                        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                            <x-admin.loading-button type="button" target="saveScheduleForm"
                                                wire:click="saveScheduleForm">
                                                {{ $editingScheduleId !== '' ? 'Perbarui Jadwal' : 'Tambah Jadwal' }}
                                            </x-admin.loading-button>
                                            <x-admin.action-button type="button" variant="outline"
                                                wire:click="cancelScheduleForm">Batal</x-admin.action-button>
                                        </div>
                                    @endif
                                </div>
                            </x-admin.modal-shell>
                        @endif
                    </div>

                    @if ($canUpdate)
                        <div class="mt-8 rounded-b-2xl bg-white px-6 pb-8 pt-6">
                            <div class="mb-6 border-t border-slate-200"></div>
                            <div class="flex justify-end">
                                <x-admin.loading-button type="button" target="saveSchedules"
                                    wire:click="saveSchedules">
                                    Simpan Pengaturan Jadwal
                                </x-admin.loading-button>
                            </div>
                        </div>
                    @endif
                </section>
            </section>
        @elseif ($activeTab === 'status-kustom')
            <section class="relative rounded-2xl border border-slate-200 bg-white shadow-sm">
                <x-admin.loading-overlay viewport
                    target="saveCustomStatusForm,saveCustomStatuses,removeCustomStatus" />

                <div class="border-b border-slate-200 px-6 py-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Status Kustom</h3>
                            <p class="mt-1 text-sm text-slate-500">Tambahkan dan sisipkan urutan status sesuai
                                kebutuhan instansi.</p>
                        </div>

                        @if ($canUpdate)
                            <x-admin.action-button type="button" variant="secondary"
                                wire:click="startAddingCustomStatus">
                                Tambah Status
                            </x-admin.action-button>
                        @endif
                    </div>
                </div>

                <div class="grid gap-6 px-6 py-6">
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Instansi</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Nama Status</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Urutan</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Status</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Total Pendaftar</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Dibuat Pada</th>
                                    <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($customStatusRows as $row)
                                    <tr wire:key="custom-status-row-{{ $row['id'] }}">
                                        <td class="px-6 py-4 text-slate-700">{{ $row['institution_name'] }}</td>
                                        <td class="px-6 py-4 font-medium text-slate-900">{{ $row['name'] }}</td>
                                        <td class="px-6 py-4 text-slate-700">{{ $row['order'] }}</td>
                                        <td class="px-6 py-4">
                                            <x-admin.status-badge :tone="$row['status'] === 'active' ? 'success' : 'danger'">
                                                {{ $row['status'] === 'active' ? 'Aktif' : 'Tidak Aktif' }}
                                            </x-admin.status-badge>
                                        </td>
                                        <td class="px-6 py-4 text-slate-700">{{ $row['applicant_total'] }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ $row['created_at_label'] }}</td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex justify-end gap-2">
                                                @if ($canUpdate)
                                                    <x-admin.action-button type="button" variant="subtle"
                                                        size="sm"
                                                        wire:click="editCustomStatus('{{ $row['id'] }}')">Edit</x-admin.action-button>
                                                    <x-admin.action-button type="button" variant="danger-outline"
                                                        size="sm"
                                                        wire:click="removeCustomStatus('{{ $row['id'] }}')">Hapus</x-admin.action-button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-500">
                                            Belum ada status kustom.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($activeModal === 'custom-status')
                        <x-admin.modal-shell
                            title="{{ $editingCustomStatusId !== '' ? 'Edit Status' : 'Tambah Status' }}"
                            description="Form status dibuka dalam popup agar daftar urutan tetap fokus."
                            maxWidth="xl" target="saveCustomStatusForm" closeAction="cancelCustomStatusForm">
                            <h4 class="text-base font-semibold text-slate-900">
                                {{ $editingCustomStatusId !== '' ? 'Edit Status' : 'Tambah Status' }}</h4>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Nama Status</label>
                                    <input type="text" wire:model="customStatusForm.name"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    @error('customStatusForm.name')
                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Urutan</label>
                                    <input type="number" min="1" wire:model="customStatusForm.order"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    @error('customStatusForm.order')
                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div
                                    class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3">
                                    <div>
                                        <div class="text-sm font-medium text-slate-900">Status Aktif</div>
                                        <p class="text-xs text-slate-500">Status nonaktif tetap tersimpan tetapi tidak
                                            dipakai sebagai opsi aktif.</p>
                                    </div>
                                    <x-admin.toggle wire:model="customStatusForm.is_active" on-label="Aktif"
                                        off-label="Nonaktif" />
                                </div>

                                @if ($canUpdate)
                                    <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                        <x-admin.loading-button type="button" target="saveCustomStatusForm"
                                            wire:click="saveCustomStatusForm">
                                            {{ $editingCustomStatusId !== '' ? 'Perbarui Status' : 'Tambah Status' }}
                                        </x-admin.loading-button>
                                        <x-admin.action-button type="button" variant="outline"
                                            wire:click="cancelCustomStatusForm">Batal</x-admin.action-button>
                                    </div>
                                @endif
                            </div>
                        </x-admin.modal-shell>
                    @endif
                </div>

                @if ($canUpdate)
                    <div class="mt-8 rounded-b-2xl bg-white px-6 pb-8 pt-6">
                        <div class="mb-6 border-t border-slate-200"></div>
                        <div class="flex justify-end">
                            <x-admin.loading-button type="button" target="saveCustomStatuses"
                                wire:click="saveCustomStatuses">
                                Simpan Status Kustom
                            </x-admin.loading-button>
                        </div>
                    </div>
                @endif
            </section>
        @elseif ($activeTab === 'formulir-standar')
            <section class="relative rounded-2xl border border-slate-200 bg-white shadow-sm">
                <x-admin.loading-overlay viewport target="saveStandardForm" />

                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-900">Formulir Standar</h3>
                    <p class="mt-1 text-sm text-slate-500">Field bawaan yang akan muncul di form pendaftaran PPDB
                        publik. Tampilkan dan wajib dapat diatur per instansi.</p>
                </div>

                <div class="space-y-8 px-6 py-6">
                    @foreach ($standardFormSections as $sectionIndex => $section)
                        <section class="space-y-4" wire:key="standard-section-{{ $section['id'] }}">
                            <div>
                                <h4 class="text-base font-semibold text-slate-900">{{ $section['title'] }}</h4>
                                <p class="mt-1 text-sm text-slate-500">{{ $section['description'] }}</p>
                            </div>

                            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                                <table class="min-w-full divide-y divide-slate-200 text-sm">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Tampilkan</th>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Field</th>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Wajib</th>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Jalur</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        @foreach ($section['fields'] as $fieldIndex => $field)
                                            <tr wire:key="standard-field-{{ $field['key'] }}">
                                                <td class="px-6 py-4">
                                                    @if ($canUpdate)
                                                        <input type="checkbox"
                                                            wire:model="standardFormSections.{{ $sectionIndex }}.fields.{{ $fieldIndex }}.is_visible"
                                                            @checked((bool) ($field['is_visible'] ?? false))
                                                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
                                                    @else
                                                        <x-admin.status-badge :tone="(bool) ($field['is_visible'] ?? false)
                                                            ? 'success'
                                                            : 'neutral'">
                                                            {{ (bool) ($field['is_visible'] ?? false) ? 'Tampil' : 'Sembunyi' }}
                                                        </x-admin.status-badge>
                                                    @endif
                                                </td>
                                                <td class="px-6 py-4 font-medium text-slate-900">
                                                    {{ $field['label'] }}</td>
                                                <td class="px-6 py-4">
                                                    @if ($canUpdate)
                                                        <x-admin.toggle
                                                            :wire:model="'standardFormSections.'.$sectionIndex.'.fields.'.$fieldIndex.'.is_required'"
                                                            :checked="(bool) ($field['is_required'] ?? false)" on-label="Wajib" off-label="Opsional"
                                                            :show-label="false" />
                                                    @else
                                                        <x-admin.status-badge :tone="(bool) ($field['is_required'] ?? false)
                                                            ? 'success'
                                                            : 'neutral'">
                                                            {{ (bool) ($field['is_required'] ?? false) ? 'Wajib' : 'Opsional' }}
                                                        </x-admin.status-badge>
                                                    @endif
                                                </td>
                                                <td class="px-6 py-4">
                                                    <span
                                                        class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                                        {{ $field['admission_path'] }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endforeach
                </div>

                @if ($canUpdate)
                    <div class="mt-8 rounded-b-2xl bg-white px-6 pb-8 pt-6">
                        <div class="mb-6 border-t border-slate-200"></div>
                        <div class="flex justify-end">
                            <x-admin.loading-button type="button" target="saveStandardForm"
                                wire:click="saveStandardForm">
                                Simpan Formulir Standar
                            </x-admin.loading-button>
                        </div>
                    </div>
                @endif
            </section>
        @elseif ($activeTab === 'formulir-kustom')
            <section class="relative rounded-2xl border border-slate-200 bg-white shadow-sm">
                <x-admin.loading-overlay viewport target="saveCustomFormField,saveCustomForm,removeCustomFormField" />

                <div class="border-b border-slate-200 px-6 py-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Formulir Kustom</h3>
                            <p class="mt-1 text-sm text-slate-500">Tambahan field di luar formulir standar yang tampil
                                pada PPDB publik.</p>
                        </div>

                        @if ($canUpdate)
                            <x-admin.action-button type="button" variant="secondary"
                                wire:click="startAddingCustomFormField">
                                Tambah Field
                            </x-admin.action-button>
                        @endif
                    </div>
                </div>

                <div class="grid gap-6 px-6 py-6">
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Label</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Kategori</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Jenis Input</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Tampilkan</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Wajib</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Jalur</th>
                                    <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($customFormRows as $row)
                                    <tr wire:key="custom-field-row-{{ $row['id'] }}">
                                        <td class="px-6 py-4 font-medium text-slate-900">{{ $row['label'] }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ $row['category'] }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ $row['input_type'] }}</td>
                                        <td class="px-6 py-4">
                                            <x-admin.status-badge :tone="$row['is_visible'] ?? false ? 'success' : 'neutral'">
                                                {{ $row['is_visible'] ?? false ? 'Ya' : 'Tidak' }}
                                            </x-admin.status-badge>
                                        </td>
                                        <td class="px-6 py-4">
                                            <x-admin.status-badge :tone="$row['is_required'] ?? false ? 'success' : 'neutral'">
                                                {{ $row['is_required'] ?? false ? 'Ya' : 'Tidak' }}
                                            </x-admin.status-badge>
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ $row['admission_path'] }}</td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex justify-end gap-2">
                                                @if ($canUpdate)
                                                    <x-admin.action-button type="button" variant="subtle"
                                                        size="sm"
                                                        wire:click="editCustomFormField('{{ $row['id'] }}')">Edit</x-admin.action-button>
                                                    <x-admin.action-button type="button" variant="danger-outline"
                                                        size="sm"
                                                        wire:click="removeCustomFormField('{{ $row['id'] }}')">Hapus</x-admin.action-button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-500">
                                            Belum ada field kustom.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($activeModal === 'custom-field')
                        <x-admin.modal-shell
                            title="{{ $editingCustomFieldId !== '' ? 'Edit Field Kustom' : 'Tambah Field Kustom' }}"
                            description="Field create dan update dibuka dalam popup agar daftar field tetap ringkas."
                            maxWidth="2xl" target="saveCustomFormField" closeAction="cancelCustomFormField">
                            <h4 class="text-base font-semibold text-slate-900">
                                {{ $editingCustomFieldId !== '' ? 'Edit Field Kustom' : 'Tambah Field Kustom' }}</h4>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Label</label>
                                    <input type="text" wire:model="customFieldForm.label"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    @error('customFieldForm.label')
                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Kategori</label>
                                        <select wire:model="customFieldForm.category"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            @foreach ($customFieldCategoryOptions as $option)
                                                <option value="{{ $option }}">{{ $option }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Jenis
                                            Input</label>
                                        <select wire:model.live="customFieldForm.input_type"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            @foreach ($customFieldInputTypeOptions as $option)
                                                <option value="{{ $option }}">{{ $option }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Jalur
                                        Penerimaan</label>
                                    <input type="text" wire:model="customFieldForm.admission_path"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                </div>

                                @if (($customFieldForm['input_type'] ?? 'Teks') === 'Pilihan')
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Opsi
                                            Pilihan</label>
                                        <textarea wire:model="customFieldForm.options_text" rows="4" placeholder="Satu opsi per baris"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                                        @error('customFieldForm.options_text')
                                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif

                                <div class="grid gap-4 md:grid-cols-2">
                                    <div
                                        class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3">
                                        <div>
                                            <div class="text-sm font-medium text-slate-900">Tampilkan</div>
                                            <p class="text-xs text-slate-500">Field muncul di form publik.</p>
                                        </div>
                                        <x-admin.toggle wire:model="customFieldForm.is_visible" on-label="Tampil"
                                            off-label="Sembunyi" />
                                    </div>

                                    <div
                                        class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3">
                                        <div>
                                            <div class="text-sm font-medium text-slate-900">Wajib</div>
                                            <p class="text-xs text-slate-500">Field harus diisi pendaftar.</p>
                                        </div>
                                        <x-admin.toggle wire:model="customFieldForm.is_required" on-label="Wajib"
                                            off-label="Opsional" />
                                    </div>
                                </div>

                                @if ($canUpdate)
                                    <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                        <x-admin.loading-button type="button" target="saveCustomFormField"
                                            wire:click="saveCustomFormField">
                                            {{ $editingCustomFieldId !== '' ? 'Perbarui Field' : 'Tambah Field' }}
                                        </x-admin.loading-button>
                                        <x-admin.action-button type="button" variant="outline"
                                            wire:click="cancelCustomFormField">Batal</x-admin.action-button>
                                    </div>
                                @endif
                            </div>
                        </x-admin.modal-shell>
                    @endif
                </div>

                @if ($canUpdate)
                    <div class="mt-8 rounded-b-2xl bg-white px-6 pb-8 pt-6">
                        <div class="mb-6 border-t border-slate-200"></div>
                        <div class="flex justify-end">
                            <x-admin.loading-button type="button" target="saveCustomForm"
                                wire:click="saveCustomForm">
                                Simpan Formulir Kustom
                            </x-admin.loading-button>
                        </div>
                    </div>
                @endif
            </section>
        @elseif ($activeTab === 'program-khusus')
            <section class="relative rounded-2xl border border-slate-200 bg-white shadow-sm">
                <x-admin.loading-overlay viewport
                    target="saveAdmissionPathForm,saveEducationProgramForm,saveFeeTypeForm,saveSpecialPrograms,removeAdmissionPath,removeEducationProgram,removeFeeType" />

                <div class="grid gap-6 px-6 py-6 xl:grid-cols-2">
                    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-slate-900">Jalur Penerimaan</h3>
                                    <p class="mt-1 text-sm text-slate-500">Jalur yang akan dipakai di formulir PPDB dan
                                        jadwal berbasis kuota per jalur.</p>
                                </div>

                                @if ($canUpdate)
                                    <x-admin.action-button type="button" variant="secondary"
                                        wire:click="startAddingAdmissionPath">
                                        Tambah Jalur
                                    </x-admin.action-button>
                                @endif
                            </div>
                        </div>

                        <div class="px-6 py-6">
                            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                                <table class="min-w-full divide-y divide-slate-200 text-sm">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Nama</th>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Potongan</th>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Nominal</th>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Aktif</th>
                                            <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        @forelse ($admissionPathRows as $row)
                                            <tr wire:key="admission-path-row-{{ $row['id'] }}">
                                                <td class="px-6 py-4 font-medium text-slate-900">{{ $row['name'] }}
                                                </td>
                                                <td class="px-6 py-4 text-slate-600">{{ $row['discount_type'] }}</td>
                                                <td class="px-6 py-4 text-slate-600">
                                                    {{ number_format((int) ($row['amount'] ?? 0), 0, ',', '.') }}</td>
                                                <td class="px-6 py-4">
                                                    <x-admin.status-badge :tone="$row['is_active'] ?? false ? 'success' : 'neutral'">
                                                        {{ $row['is_active'] ?? false ? 'Ya' : 'Tidak' }}
                                                    </x-admin.status-badge>
                                                </td>
                                                <td class="px-6 py-4 text-right">
                                                    @if ($canUpdate)
                                                        <div class="flex justify-end gap-2">
                                                            <x-admin.action-button type="button" variant="subtle"
                                                                size="sm"
                                                                wire:click="editAdmissionPath('{{ $row['id'] }}')">Edit</x-admin.action-button>
                                                            <x-admin.action-button type="button"
                                                                variant="danger-outline" size="sm"
                                                                wire:click="removeAdmissionPath('{{ $row['id'] }}')">Hapus</x-admin.action-button>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5"
                                                    class="px-6 py-8 text-center text-sm text-slate-500">Belum ada
                                                    jalur penerimaan.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-slate-900">Sistem Pendidikan</h3>
                                    <p class="mt-1 text-sm text-slate-500">Master referensi sistem pendidikan yang
                                        muncul pada formulir standar PPDB.</p>
                                </div>

                                @if ($canUpdate)
                                    <x-admin.action-button type="button" variant="secondary"
                                        wire:click="startAddingEducationProgram">
                                        Tambah Program
                                    </x-admin.action-button>
                                @endif
                            </div>
                        </div>

                        <div class="px-6 py-6">
                            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                                <table class="min-w-full divide-y divide-slate-200 text-sm">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Nama Program
                                            </th>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Aktif</th>
                                            <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        @forelse ($educationProgramRows as $row)
                                            <tr wire:key="education-program-row-{{ $row['id'] }}">
                                                <td class="px-6 py-4 font-medium text-slate-900">{{ $row['name'] }}
                                                </td>
                                                <td class="px-6 py-4">
                                                    <x-admin.status-badge :tone="$row['is_active'] ?? false ? 'success' : 'neutral'">
                                                        {{ $row['is_active'] ?? false ? 'Ya' : 'Tidak' }}
                                                    </x-admin.status-badge>
                                                </td>
                                                <td class="px-6 py-4 text-right">
                                                    @if ($canUpdate)
                                                        <div class="flex justify-end gap-2">
                                                            <x-admin.action-button type="button" variant="subtle"
                                                                size="sm"
                                                                wire:click="editEducationProgram('{{ $row['id'] }}')">Edit</x-admin.action-button>
                                                            <x-admin.action-button type="button"
                                                                variant="danger-outline" size="sm"
                                                                wire:click="removeEducationProgram('{{ $row['id'] }}')">Hapus</x-admin.action-button>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3"
                                                    class="px-6 py-8 text-center text-sm text-slate-500">Belum ada
                                                    sistem pendidikan.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-slate-900">Jenis Tagihan</h3>
                                    <p class="mt-1 text-sm text-slate-500">Master jenis tagihan yang dipakai pada
                                        jadwal PPDB dan daftar ulang.</p>
                                </div>

                                @if ($canUpdate)
                                    <x-admin.action-button type="button" variant="secondary"
                                        wire:click="startAddingFeeType">
                                        Tambah Jenis Tagihan
                                    </x-admin.action-button>
                                @endif
                            </div>
                        </div>

                        <div class="px-6 py-6">
                            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                                <table class="min-w-full divide-y divide-slate-200 text-sm">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Nama</th>
                                            <th class="px-6 py-3 text-left font-semibold text-slate-600">Aktif</th>
                                            <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        @forelse ($feeTypeRows as $row)
                                            <tr wire:key="fee-type-row-{{ $row['id'] }}">
                                                <td class="px-6 py-4 font-medium text-slate-900">{{ $row['name'] }}
                                                </td>
                                                <td class="px-6 py-4">
                                                    <x-admin.status-badge :tone="$row['is_active'] ?? false ? 'success' : 'neutral'">
                                                        {{ $row['is_active'] ?? false ? 'Ya' : 'Tidak' }}
                                                    </x-admin.status-badge>
                                                </td>
                                                <td class="px-6 py-4 text-right">
                                                    @if ($canUpdate)
                                                        <div class="flex justify-end gap-2">
                                                            <x-admin.action-button type="button" variant="subtle"
                                                                size="sm"
                                                                wire:click="editFeeType('{{ $row['id'] }}')">Edit</x-admin.action-button>
                                                            <x-admin.action-button type="button"
                                                                variant="danger-outline" size="sm"
                                                                wire:click="removeFeeType('{{ $row['id'] }}')">Hapus</x-admin.action-button>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3"
                                                    class="px-6 py-8 text-center text-sm text-slate-500">Belum ada
                                                    jenis tagihan.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                </div>

                @if ($activeModal === 'admission-path')
                    <x-admin.modal-shell title="{{ $editingAdmissionPathId !== '' ? 'Edit Jalur' : 'Tambah Jalur' }}"
                        description="Form create dan update jalur penerimaan dibuka dalam popup." maxWidth="2xl"
                        target="saveAdmissionPathForm" closeAction="cancelAdmissionPath">
                        <div class="space-y-4">
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Nama Jalur</label>
                                    <input type="text" wire:model="admissionPathForm.name"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    @error('admissionPathForm.name')
                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Tipe Potongan</label>
                                    <select wire:model="admissionPathForm.discount_type"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        @foreach ($discountTypeOptions as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="grid gap-4 md:grid-cols-[140px_minmax(0,1fr)]">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Nominal</label>
                                    <input type="number" min="0" wire:model="admissionPathForm.amount"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                </div>
                                <div
                                    class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                                    <div>
                                        <div class="text-sm font-medium text-slate-900">Jalur Aktif</div>
                                        <p class="text-xs text-slate-500">Jalur aktif bisa dipakai pada jadwal dan
                                            formulir.</p>
                                    </div>
                                    <x-admin.toggle wire:model="admissionPathForm.is_active" on-label="Aktif"
                                        off-label="Nonaktif" />
                                </div>
                            </div>

                            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                <x-admin.loading-button type="button" target="saveAdmissionPathForm"
                                    wire:click="saveAdmissionPathForm">
                                    {{ $editingAdmissionPathId !== '' ? 'Perbarui Jalur' : 'Tambah Jalur' }}
                                </x-admin.loading-button>
                                <x-admin.action-button type="button" variant="outline"
                                    wire:click="cancelAdmissionPath">Batal</x-admin.action-button>
                            </div>
                        </div>
                    </x-admin.modal-shell>
                @endif

                @if ($activeModal === 'education-program')
                    <x-admin.modal-shell
                        title="{{ $editingEducationProgramId !== '' ? 'Edit Program' : 'Tambah Program' }}"
                        description="Form create dan update sistem pendidikan dibuka dalam popup." maxWidth="xl"
                        target="saveEducationProgramForm" closeAction="cancelEducationProgram">
                        <div class="space-y-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Nama Program</label>
                                <input type="text" wire:model="educationProgramForm.name"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('educationProgramForm.name')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div
                                class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                                <div>
                                    <div class="text-sm font-medium text-slate-900">Program Aktif</div>
                                    <p class="text-xs text-slate-500">Program aktif dapat dipilih pada form
                                        pendaftaran.</p>
                                </div>
                                <x-admin.toggle wire:model="educationProgramForm.is_active" on-label="Aktif"
                                    off-label="Nonaktif" />
                            </div>

                            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                <x-admin.loading-button type="button" target="saveEducationProgramForm"
                                    wire:click="saveEducationProgramForm">
                                    {{ $editingEducationProgramId !== '' ? 'Perbarui Program' : 'Tambah Program' }}
                                </x-admin.loading-button>
                                <x-admin.action-button type="button" variant="outline"
                                    wire:click="cancelEducationProgram">Batal</x-admin.action-button>
                            </div>
                        </div>
                    </x-admin.modal-shell>
                @endif

                @if ($activeModal === 'fee-type')
                    <x-admin.modal-shell
                        title="{{ $editingFeeTypeId !== '' ? 'Edit Jenis Tagihan' : 'Tambah Jenis Tagihan' }}"
                        description="Form create dan update jenis tagihan dibuka dalam popup." maxWidth="xl"
                        target="saveFeeTypeForm" closeAction="cancelFeeType">
                        <div class="space-y-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Nama Jenis Tagihan</label>
                                <input type="text" wire:model="feeTypeForm.name"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error('feeTypeForm.name')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div
                                class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                                <div>
                                    <div class="text-sm font-medium text-slate-900">Jenis Aktif</div>
                                    <p class="text-xs text-slate-500">Aktif berarti bisa dipilih pada jadwal atau
                                        daftar ulang.</p>
                                </div>
                                <x-admin.toggle wire:model="feeTypeForm.is_active" on-label="Aktif"
                                    off-label="Nonaktif" />
                            </div>

                            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                <x-admin.loading-button type="button" target="saveFeeTypeForm"
                                    wire:click="saveFeeTypeForm">
                                    {{ $editingFeeTypeId !== '' ? 'Perbarui Jenis' : 'Tambah Jenis' }}
                                </x-admin.loading-button>
                                <x-admin.action-button type="button" variant="outline"
                                    wire:click="cancelFeeType">Batal</x-admin.action-button>
                            </div>
                        </div>
                    </x-admin.modal-shell>
                @endif

                @if ($canUpdate)
                    <div class="mt-8 rounded-b-2xl bg-white px-6 pb-8 pt-6">
                        <div class="mb-6 border-t border-slate-200"></div>
                        <div class="flex justify-end">
                            <x-admin.loading-button type="button" target="saveSpecialPrograms"
                                wire:click="saveSpecialPrograms">
                                Simpan Program Khusus
                            </x-admin.loading-button>
                        </div>
                    </div>
                @endif
            </section>
        @elseif ($activeTab === 'persyaratan')
            <section class="relative rounded-2xl border border-slate-200 bg-white shadow-sm">
                <x-admin.loading-overlay viewport
                    target="saveRequirementBlockForm,saveRequirementSection,removeRequirementBlock" />

                <div class="border-b border-slate-200 px-6 py-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Konten Persyaratan</h3>
                            <p class="mt-1 text-sm text-slate-500">Susun konten fleksibel seperti artikel: bisa
                                beberapa blok teks dan gambar dalam satu urutan.</p>
                        </div>

                        @if ($canUpdate)
                            <div class="flex flex-wrap gap-2">
                                <x-admin.action-button type="button" variant="outline"
                                    wire:click="startAddingRequirementTextBlock">Tambah Blok
                                    Teks</x-admin.action-button>
                                <x-admin.action-button type="button" variant="secondary"
                                    wire:click="startAddingRequirementImageBlock">Tambah Blok
                                    Gambar</x-admin.action-button>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="grid gap-6 px-6 py-6">
                    @if ($activeModal === 'requirement-block')
                        <x-admin.modal-shell
                            title="{{ $editingRequirementBlockId !== '' ? 'Edit Blok' : 'Tambah Blok' }}"
                            description="Form blok persyaratan dibuka dalam popup." maxWidth="2xl"
                            target="saveRequirementBlockForm" closeAction="cancelRequirementBlockForm">
                            <h4 class="text-base font-semibold text-slate-900">
                                {{ $editingRequirementBlockId !== '' ? 'Edit Blok' : 'Tambah Blok' }}</h4>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Tipe Blok</label>
                                    <select wire:model.live="requirementBlockForm.type"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        <option value="text">Teks</option>
                                        <option value="image">Gambar</option>
                                    </select>
                                </div>

                                @if (($requirementBlockForm['type'] ?? 'text') === 'text')
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Konten
                                            Teks</label>
                                        <textarea wire:model="requirementBlockForm.content" rows="8"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                                        @error('requirementBlockForm.content')
                                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @else
                                    <div class="space-y-3">
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Upload
                                            Gambar</label>
                                        <input type="file" wire:model.live="requirementBlockImage"
                                            accept=".jpg,.jpeg,.png,.webp"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        @error('requirementBlockImage')
                                            <p class="text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                        @if ($this->requirementBlockImagePreviewUrl)
                                            <img src="{{ $this->requirementBlockImagePreviewUrl }}"
                                                alt="Preview blok persyaratan"
                                                class="w-full rounded-2xl border border-slate-200 object-cover">
                                        @endif
                                    </div>
                                @endif

                                @if ($canUpdate)
                                    <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                        <x-admin.loading-button type="button" target="saveRequirementBlockForm"
                                            wire:click="saveRequirementBlockForm">
                                            {{ $editingRequirementBlockId !== '' ? 'Perbarui Blok' : 'Tambah Blok' }}
                                        </x-admin.loading-button>
                                        <x-admin.action-button type="button" variant="outline"
                                            wire:click="cancelRequirementBlockForm">Batal</x-admin.action-button>
                                    </div>
                                @endif
                            </div>
                        </x-admin.modal-shell>
                    @endif

                    <div class="space-y-4">
                        @forelse ($requirementBlocks as $block)
                            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                                wire:key="requirement-block-{{ $block['id'] }}">
                                <div class="flex items-center justify-between gap-4">
                                    <x-admin.status-badge :tone="$block['type'] === 'image' ? 'info' : 'success'">
                                        {{ $block['type'] === 'image' ? 'Gambar' : 'Teks' }}
                                    </x-admin.status-badge>
                                    @if ($canUpdate)
                                        <div class="flex gap-2">
                                            <x-admin.action-button type="button" variant="subtle" size="sm"
                                                wire:click="editRequirementBlock('{{ $block['id'] }}')">Edit</x-admin.action-button>
                                            <x-admin.action-button type="button" variant="danger-outline"
                                                size="sm"
                                                wire:click="removeRequirementBlock('{{ $block['id'] }}')">Hapus</x-admin.action-button>
                                        </div>
                                    @endif
                                </div>

                                @if ($block['type'] === 'image' && filled($block['image_path'] ?? null))
                                    <img src="{{ Storage::disk(config('cendekia.storage.media_disk', 'public'))->url($block['image_path']) }}"
                                        alt="Blok persyaratan"
                                        class="mt-4 w-full rounded-2xl border border-slate-200 object-cover">
                                @else
                                    <div class="mt-4 whitespace-pre-line text-sm leading-7 text-slate-700">
                                        {{ $block['content'] }}</div>
                                @endif
                            </article>
                        @empty
                            <div
                                class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center text-sm text-slate-500">
                                Belum ada blok konten persyaratan.
                            </div>
                        @endforelse
                    </div>
                </div>

                @if ($canUpdate)
                    <div class="mt-8 rounded-b-2xl bg-white px-6 pb-8 pt-6">
                        <div class="mb-6 border-t border-slate-200"></div>
                        <div class="flex justify-end">
                            <x-admin.loading-button type="button" target="saveRequirementSection"
                                wire:click="saveRequirementSection">
                                Simpan Persyaratan
                            </x-admin.loading-button>
                        </div>
                    </div>
                @endif
            </section>
        @elseif ($activeTab === 'informasi')
            <section class="relative rounded-2xl border border-slate-200 bg-white shadow-sm">
                <x-admin.loading-overlay viewport
                    target="saveInformationBlockForm,saveInformationSection,removeInformationBlock" />

                <div class="border-b border-slate-200 px-6 py-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Konten Informasi</h3>
                            <p class="mt-1 text-sm text-slate-500">Struktur fleksibel seperti artikel. Cocok untuk
                                poster digital, teks gelombang, CTA, dan kombinasi konten lain.</p>
                        </div>

                        @if ($canUpdate)
                            <div class="flex flex-wrap gap-2">
                                <x-admin.action-button type="button" variant="outline"
                                    wire:click="startAddingInformationTextBlock">Tambah Blok
                                    Teks</x-admin.action-button>
                                <x-admin.action-button type="button" variant="secondary"
                                    wire:click="startAddingInformationImageBlock">Tambah Blok
                                    Gambar</x-admin.action-button>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="grid gap-6 px-6 py-6">
                    @if ($activeModal === 'information-block')
                        <x-admin.modal-shell
                            title="{{ $editingInformationBlockId !== '' ? 'Edit Blok' : 'Tambah Blok' }}"
                            description="Form blok informasi dibuka dalam popup." maxWidth="2xl"
                            target="saveInformationBlockForm" closeAction="cancelInformationBlockForm">
                            <h4 class="text-base font-semibold text-slate-900">
                                {{ $editingInformationBlockId !== '' ? 'Edit Blok' : 'Tambah Blok' }}</h4>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Tipe Blok</label>
                                    <select wire:model.live="informationBlockForm.type"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        <option value="text">Teks</option>
                                        <option value="image">Gambar</option>
                                    </select>
                                </div>

                                @if (($informationBlockForm['type'] ?? 'text') === 'text')
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Konten
                                            Teks</label>
                                        <textarea wire:model="informationBlockForm.content" rows="8"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                                        @error('informationBlockForm.content')
                                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @else
                                    <div class="space-y-3">
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Upload
                                            Gambar</label>
                                        <input type="file" wire:model.live="informationBlockImage"
                                            accept=".jpg,.jpeg,.png,.webp"
                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        @error('informationBlockImage')
                                            <p class="text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                        @if ($this->informationBlockImagePreviewUrl)
                                            <img src="{{ $this->informationBlockImagePreviewUrl }}"
                                                alt="Preview blok informasi"
                                                class="w-full rounded-2xl border border-slate-200 object-cover">
                                        @endif
                                    </div>
                                @endif

                                @if ($canUpdate)
                                    <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                        <x-admin.loading-button type="button" target="saveInformationBlockForm"
                                            wire:click="saveInformationBlockForm">
                                            {{ $editingInformationBlockId !== '' ? 'Perbarui Blok' : 'Tambah Blok' }}
                                        </x-admin.loading-button>
                                        <x-admin.action-button type="button" variant="outline"
                                            wire:click="cancelInformationBlockForm">Batal</x-admin.action-button>
                                    </div>
                                @endif
                            </div>
                        </x-admin.modal-shell>
                    @endif

                    <div class="space-y-4">
                        @forelse ($informationBlocks as $block)
                            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                                wire:key="information-block-{{ $block['id'] }}">
                                <div class="flex items-center justify-between gap-4">
                                    <x-admin.status-badge :tone="$block['type'] === 'image' ? 'info' : 'success'">
                                        {{ $block['type'] === 'image' ? 'Gambar' : 'Teks' }}
                                    </x-admin.status-badge>
                                    @if ($canUpdate)
                                        <div class="flex gap-2">
                                            <x-admin.action-button type="button" variant="subtle" size="sm"
                                                wire:click="editInformationBlock('{{ $block['id'] }}')">Edit</x-admin.action-button>
                                            <x-admin.action-button type="button" variant="danger-outline"
                                                size="sm"
                                                wire:click="removeInformationBlock('{{ $block['id'] }}')">Hapus</x-admin.action-button>
                                        </div>
                                    @endif
                                </div>

                                @if ($block['type'] === 'image' && filled($block['image_path'] ?? null))
                                    <img src="{{ Storage::disk(config('cendekia.storage.media_disk', 'public'))->url($block['image_path']) }}"
                                        alt="Blok informasi"
                                        class="mt-4 w-full rounded-2xl border border-slate-200 object-cover">
                                @else
                                    <div class="mt-4 whitespace-pre-line text-sm leading-7 text-slate-700">
                                        {{ $block['content'] }}</div>
                                @endif
                            </article>
                        @empty
                            <div
                                class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center text-sm text-slate-500">
                                Belum ada blok konten informasi.
                            </div>
                        @endforelse
                    </div>
                </div>

                @if ($canUpdate)
                    <div class="mt-8 rounded-b-2xl bg-white px-6 pb-8 pt-6">
                        <div class="mb-6 border-t border-slate-200"></div>
                        <div class="flex justify-end">
                            <x-admin.loading-button type="button" target="saveInformationSection"
                                wire:click="saveInformationSection">
                                Simpan Informasi
                            </x-admin.loading-button>
                        </div>
                    </div>
                @endif
            </section>
        @elseif ($activeTab === 'daftar-ulang')
            <section class="relative rounded-2xl border border-slate-200 bg-white shadow-sm">
                <x-admin.loading-overlay viewport
                    target="saveReRegistrationFeeForm,saveReRegistration,removeReRegistrationFee" />

                <div class="border-b border-slate-200 px-6 py-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Tagihan Daftar Ulang</h3>
                            <p class="mt-1 text-sm text-slate-500">Komponen tagihan daftar ulang mengambil referensi
                                jurusan dan jenis tagihan dari master.</p>
                        </div>

                        @if ($canUpdate)
                            <x-admin.action-button type="button" variant="secondary"
                                wire:click="startAddingReRegistrationFee">
                                Tambah Tagihan
                            </x-admin.action-button>
                        @endif
                    </div>
                </div>

                <div class="grid gap-6 px-6 py-6">
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Nama Jurusan</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Jenis Tagihan</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Jumlah Tagihan</th>
                                    <th class="px-6 py-3 text-left font-semibold text-slate-600">Catatan</th>
                                    <th class="px-6 py-3 text-right font-semibold text-slate-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($reRegistrationRows as $row)
                                    <tr wire:key="re-registration-row-{{ $row['id'] }}">
                                        <td class="px-6 py-4 font-medium text-slate-900">{{ $row['major_name'] }}
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">{{ $row['fee_type_name'] }}</td>
                                        <td class="px-6 py-4 text-slate-600">Rp
                                            {{ number_format((int) ($row['amount'] ?? 0), 0, ',', '.') }}</td>
                                        <td class="px-6 py-4 text-slate-600">{{ $row['notes'] ?: '-' }}</td>
                                        <td class="px-6 py-4 text-right">
                                            @if ($canUpdate)
                                                <div class="flex justify-end gap-2">
                                                    <x-admin.action-button type="button" variant="subtle"
                                                        size="sm"
                                                        wire:click="editReRegistrationFee('{{ $row['id'] }}')">Edit</x-admin.action-button>
                                                    <x-admin.action-button type="button" variant="danger-outline"
                                                        size="sm"
                                                        wire:click="removeReRegistrationFee('{{ $row['id'] }}')">Hapus</x-admin.action-button>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">
                                            Belum ada tagihan daftar ulang.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($activeModal === 're-registration-fee')
                        <x-admin.modal-shell
                            title="{{ $editingReRegistrationFeeId !== '' ? 'Edit Tagihan' : 'Tambah Tagihan' }}"
                            description="Form tagihan daftar ulang dibuka dalam popup." maxWidth="2xl"
                            target="saveReRegistrationFeeForm" closeAction="cancelReRegistrationFee">
                            <h4 class="text-base font-semibold text-slate-900">
                                {{ $editingReRegistrationFeeId !== '' ? 'Edit Tagihan' : 'Tambah Tagihan' }}</h4>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Jurusan</label>
                                    <select wire:model="reRegistrationFeeForm.major_id"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        <option value="">Umum / Semua Jurusan</option>
                                        @foreach ($majorOptions as $option)
                                            <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Jenis Tagihan</label>
                                    <select wire:model="reRegistrationFeeForm.fee_type_id"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        <option value="">Pilih Jenis Tagihan</option>
                                        @foreach ($feeTypeOptions as $option)
                                            <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                        @endforeach
                                    </select>
                                    @error('reRegistrationFeeForm.fee_type_id')
                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Jumlah
                                        Tagihan</label>
                                    <input type="number" min="0" wire:model="reRegistrationFeeForm.amount"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    @error('reRegistrationFeeForm.amount')
                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Catatan</label>
                                    <textarea wire:model="reRegistrationFeeForm.notes" rows="4"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                                </div>

                                @if ($canUpdate)
                                    <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                                        <x-admin.loading-button type="button" target="saveReRegistrationFeeForm"
                                            wire:click="saveReRegistrationFeeForm">
                                            {{ $editingReRegistrationFeeId !== '' ? 'Perbarui Tagihan' : 'Tambah Tagihan' }}
                                        </x-admin.loading-button>
                                        <x-admin.action-button type="button" variant="outline"
                                            wire:click="cancelReRegistrationFee">Batal</x-admin.action-button>
                                    </div>
                                @endif
                            </div>
                        </x-admin.modal-shell>
                    @endif
                </div>

                @if ($canUpdate)
                    <div class="mt-8 rounded-b-2xl bg-white px-6 pb-8 pt-6">
                        <div class="mb-6 border-t border-slate-200"></div>
                        <div class="flex justify-end">
                            <x-admin.loading-button type="button" target="saveReRegistration"
                                wire:click="saveReRegistration">
                                Simpan Daftar Ulang
                            </x-admin.loading-button>
                        </div>
                    </div>
                @endif
            </section>
        @endif
    @endif
</div>
