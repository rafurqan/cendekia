<div class="space-y-6">
    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    @if ($institutions->isEmpty())
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900 shadow-sm">
            Master instansi belum tersedia. Jalankan seeder `StaffMasterDataSeeder` lebih dulu sebelum pengaturan profil instansi dipakai.
        </section>
    @else
        <section class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Ruang lingkup</p>
                <p class="mt-3 text-lg font-semibold text-slate-900">Profil umum instansi</p>
                <p class="mt-2 text-sm text-slate-500">Dipakai untuk informasi lembaga, di luar alur dan konten PPDB.</p>
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
                <p class="text-sm font-medium text-emerald-700">Instansi aktif</p>
                <p class="mt-3 text-3xl font-semibold text-emerald-900">{{ number_format($activeInstitutionCount, 0, ',', '.') }}</p>
                <p class="mt-2 text-sm text-emerald-700">Unit pendidikan yang bisa diatur profil umumnya.</p>
            </div>

            <div class="rounded-2xl border border-cyan-200 bg-cyan-50 p-5 shadow-sm">
                <p class="text-sm font-medium text-cyan-700">Keterkaitan</p>
                <p class="mt-3 text-lg font-semibold text-cyan-900">Terpisah dari PPDB</p>
                <p class="mt-2 text-sm text-cyan-700">PPDB tetap dikelola di menu pengaturan web per instansi.</p>
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.1fr)_360px]">
            <section class="relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <x-admin.loading-overlay target="{{ $this->loadingTargets() }}" message="Menyimpan profil instansi..." />

                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Identitas Instansi</h3>
                        <p class="mt-1 text-sm text-slate-500">Atur informasi umum instansi yang nanti dipakai pada portal yayasan dan kebutuhan profil publik lainnya.</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a href="{{ $publicFoundationUrl }}" target="_blank" rel="noreferrer" class="inline-flex items-center rounded-xl border border-cyan-200 bg-cyan-50 px-4 py-2 text-sm font-medium text-cyan-800 transition hover:bg-cyan-100">
                            Lihat Portal Yayasan
                        </a>
                        @if ($publicInstitutionUrl)
                            <a href="{{ $publicInstitutionUrl }}" target="_blank" rel="noreferrer" class="inline-flex items-center rounded-xl border border-sky-200 bg-sky-50 px-4 py-2 text-sm font-medium text-sky-800 transition hover:bg-sky-100">
                                Lihat Profil Instansi
                            </a>
                        @endif
                        @if ($publicPpdbUrl)
                            <a href="{{ $publicPpdbUrl }}" target="_blank" rel="noreferrer" class="inline-flex items-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-800 transition hover:bg-emerald-100">
                                Lihat Website PPDB
                            </a>
                        @endif
                    </div>
                </div>

                <form wire:submit="save" class="mt-6 space-y-6">
                    <div>
                        <label for="institution-selector" class="mb-2 block text-sm font-medium text-slate-700">Instansi *</label>
                        <select id="institution-selector" wire:model.live="institutionId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="institution-short-name" class="mb-2 block text-sm font-medium text-slate-700">Nama singkat</label>
                            <input id="institution-short-name" type="text" wire:model="shortName" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('shortName')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-education-stage" class="mb-2 block text-sm font-medium text-slate-700">Jenjang pendidikan</label>
                            <input id="institution-education-stage" type="text" wire:model="educationStage" placeholder="SD / SMP / SMA" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('educationStage')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="institution-tagline" class="mb-2 block text-sm font-medium text-slate-700">Tagline</label>
                            <input id="institution-tagline" type="text" wire:model="tagline" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('tagline')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-hero-title" class="mb-2 block text-sm font-medium text-slate-700">Judul hero</label>
                            <input id="institution-hero-title" type="text" wire:model="heroTitle" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('heroTitle')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-accreditation" class="mb-2 block text-sm font-medium text-slate-700">Akreditasi</label>
                            <input id="institution-accreditation" type="text" wire:model="accreditation" placeholder="A / Unggul / dst." class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('accreditation')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="institution-hero-description" class="mb-2 block text-sm font-medium text-slate-700">Deskripsi hero</label>
                            <textarea id="institution-hero-description" wire:model="heroDescription" rows="4" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                            @error('heroDescription')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="institution-overview" class="mb-2 block text-sm font-medium text-slate-700">Profil instansi</label>
                            <textarea id="institution-overview" wire:model="overview" rows="5" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                            @error('overview')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-vision" class="mb-2 block text-sm font-medium text-slate-700">Visi</label>
                            <textarea id="institution-vision" wire:model="vision" rows="5" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                            @error('vision')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-mission" class="mb-2 block text-sm font-medium text-slate-700">Misi</label>
                            <textarea id="institution-mission" wire:model="missionItemsText" rows="5" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                            <p class="mt-2 text-xs text-slate-500">Satu baris untuk satu poin misi.</p>
                            @error('missionItemsText')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="institution-program-highlights" class="mb-2 block text-sm font-medium text-slate-700">Program unggulan</label>
                            <textarea id="institution-program-highlights" wire:model="programHighlightsText" rows="4" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                            <p class="mt-2 text-xs text-slate-500">Satu baris untuk satu program atau keunggulan utama.</p>
                            @error('programHighlightsText')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-facility-items" class="mb-2 block text-sm font-medium text-slate-700">Fasilitas</label>
                            <textarea id="institution-facility-items" wire:model="facilityItemsText" rows="4" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                            <p class="mt-2 text-xs text-slate-500">Satu baris untuk satu fasilitas utama yang ingin ditampilkan di portal yayasan.</p>
                            @error('facilityItemsText')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-achievement-items" class="mb-2 block text-sm font-medium text-slate-700">Prestasi</label>
                            <textarea id="institution-achievement-items" wire:model="achievementItemsText" rows="4" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                            <p class="mt-2 text-xs text-slate-500">Satu baris untuk satu capaian, prestasi, atau pengakuan instansi.</p>
                            @error('achievementItemsText')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="institution-principal-name" class="mb-2 block text-sm font-medium text-slate-700">Nama pimpinan</label>
                            <input id="institution-principal-name" type="text" wire:model="principalName" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('principalName')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-principal-title" class="mb-2 block text-sm font-medium text-slate-700">Jabatan pimpinan</label>
                            <input id="institution-principal-title" type="text" wire:model="principalTitle" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('principalTitle')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="institution-address" class="mb-2 block text-sm font-medium text-slate-700">Alamat</label>
                            <textarea id="institution-address" wire:model="address" rows="4" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                            @error('address')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-phone" class="mb-2 block text-sm font-medium text-slate-700">Telepon</label>
                            <input id="institution-phone" type="text" wire:model="phone" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('phone')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-whatsapp" class="mb-2 block text-sm font-medium text-slate-700">Nomor WhatsApp</label>
                            <input id="institution-whatsapp" type="text" wire:model="whatsappPhone" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('whatsappPhone')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
                            <input id="institution-email" type="email" wire:model="email" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('email')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="institution-website-url" class="mb-2 block text-sm font-medium text-slate-700">Website</label>
                            <input id="institution-website-url" type="url" wire:model="websiteUrl" placeholder="https://..." class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('websiteUrl')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="institution-maps-url" class="mb-2 block text-sm font-medium text-slate-700">Tautan Google Maps</label>
                            <input id="institution-maps-url" type="url" wire:model="mapsUrl" placeholder="https://maps.google.com/..." class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('mapsUrl')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <h4 class="text-sm font-semibold text-slate-900">Logo instansi</h4>
                                <p class="mt-1 text-sm text-slate-500">Dipakai untuk kebutuhan profil umum instansi.</p>
                            </div>

                            @if ($existingLogoPath)
                                <div class="flex items-center gap-3">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk(config('cendekia.storage.media_disk', 'public'))->url($existingLogoPath) }}" alt="Logo instansi" class="h-16 w-16 rounded-2xl border border-slate-200 bg-white object-cover">
                                    @if ($canUpdate)
                                        <x-admin.loading-button type="button" variant="danger" target="removeLogo" loading="Menghapus logo..." wire:click="removeLogo">
                                            Hapus Logo
                                        </x-admin.loading-button>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="mt-4">
                            <input type="file" wire:model="logo" accept="image/*" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm file:mr-4 file:rounded-lg file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-slate-800">
                            @error('logo')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <h4 class="text-sm font-semibold text-slate-900">Galeri instansi</h4>
                                <p class="mt-1 text-sm text-slate-500">Tambahkan foto lingkungan, kegiatan, atau fasilitas utama untuk memperkaya portal yayasan.</p>
                            </div>

                            <div class="rounded-xl border border-cyan-200 bg-cyan-50 px-3 py-2 text-xs font-medium text-cyan-800">
                                {{ count($existingGalleryPaths) }} foto tersimpan
                            </div>
                        </div>

                        @if ($existingGalleryPaths !== [])
                            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($existingGalleryPaths as $index => $path)
                                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                        <div class="aspect-[4/3] overflow-hidden bg-slate-100">
                                            <img
                                                src="{{ \Illuminate\Support\Facades\Storage::disk(config('cendekia.storage.media_disk', 'public'))->url($path) }}"
                                                alt="Galeri instansi {{ $currentInstitution?->name ?? '' }}"
                                                class="h-full w-full object-cover"
                                            >
                                        </div>

                                        @if ($canUpdate)
                                            <div class="border-t border-slate-200 p-3">
                                                <x-admin.loading-button
                                                    type="button"
                                                    variant="danger"
                                                    target="removeGalleryImage"
                                                    loading="Menghapus foto..."
                                                    wire:click="removeGalleryImage({{ $index }})"
                                                    class="w-full justify-center"
                                                >
                                                    Hapus Foto
                                                </x-admin.loading-button>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-4">
                            <input type="file" wire:model="gallery" accept="image/*" multiple class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm file:mr-4 file:rounded-lg file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-slate-800">
                            <p class="mt-2 text-xs text-slate-500">Bisa pilih beberapa foto sekaligus. Foto baru akan ditambahkan saat profil instansi disimpan.</p>
                            @error('gallery')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                            @error('gallery.*')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($gallery !== [])
                            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($gallery as $upload)
                                    @php
                                        $previewUrl = null;

                                        try {
                                            $previewUrl = $upload->temporaryUrl();
                                        } catch (\Livewire\Features\SupportFileUploads\FileNotPreviewableException) {
                                            $previewUrl = null;
                                        }
                                    @endphp
                                    <div class="overflow-hidden rounded-2xl border border-dashed border-emerald-300 bg-white shadow-sm">
                                        <div class="aspect-[4/3] overflow-hidden bg-slate-100">
                                            @if ($previewUrl)
                                                <img
                                                    src="{{ $previewUrl }}"
                                                    alt="Preview foto baru"
                                                    class="h-full w-full object-cover"
                                                >
                                            @else
                                                <div class="flex h-full items-center justify-center px-4 text-center text-sm font-medium text-slate-500">
                                                    File belum bisa dipratinjau.
                                                </div>
                                            @endif
                                        </div>
                                        <div class="border-t border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800">
                                            Foto baru, belum disimpan
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($canUpdate)
                        <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                            <x-admin.loading-button target="save" loading="Menyimpan profil instansi...">
                                Simpan Profil Instansi
                            </x-admin.loading-button>
                        </div>
                    @endif
                </form>
            </section>

            <aside class="space-y-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Ringkasan Instansi</h3>
                    <p class="mt-1 text-sm text-slate-500">Pratinjau informasi umum instansi yang sedang dipilih.</p>

                    @if ($currentInstitution)
                        <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $currentInstitution->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $educationStage ?: 'Jenjang belum diisi' }}</p>
                                </div>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $currentInstitution->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $currentInstitution->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="mt-4 space-y-2 text-sm text-slate-600">
                                <p>{{ $tagline ?: 'Tagline belum diisi' }}</p>
                                <p>{{ $principalName ?: 'Nama pimpinan belum diisi' }}{{ $principalTitle ? ' · '.$principalTitle : '' }}</p>
                                <p>{{ $phone ?: 'Kontak instansi belum diisi' }}</p>
                                <p>{{ $email ?: 'Email instansi belum diisi' }}</p>
                                <p>{{ count($existingGalleryPaths) }} foto galeri tersimpan</p>
                            </div>
                        </div>
                    @endif
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Konteks PPDB</h3>
                    <p class="mt-1 text-sm text-slate-500">Info ini tetap terpisah, tetapi berguna sebagai referensi saat mengatur profil umum instansi.</p>

                    @if ($currentPpdbSetting)
                        <dl class="mt-5 space-y-3 text-sm">
                            <div>
                                <dt class="font-medium text-slate-500">Website PPDB</dt>
                                <dd class="mt-1 text-slate-900">{{ $currentPpdbSetting->site_title ?: 'Belum diisi' }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-slate-500">Status PPDB</dt>
                                <dd class="mt-1 text-slate-900">{{ $currentPpdbSetting->ppdb_status === 'active' ? 'Aktif' : 'Tidak aktif' }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-slate-500">Kontak PPDB</dt>
                                <dd class="mt-1 text-slate-900">{{ $currentPpdbSetting->registration_contact_name ?: 'Panitia PPDB' }}</dd>
                                <dd class="text-slate-600">{{ $currentPpdbSetting->registration_contact_phone ?: '-' }}</dd>
                            </div>
                        </dl>
                    @endif
                </section>
            </aside>
        </div>
    @endif
</div>
