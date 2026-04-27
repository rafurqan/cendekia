<div class="space-y-6">
    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    <section class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Website utama</p>
            <p class="mt-3 text-lg font-semibold text-slate-900">Profil yayasan</p>
            <p class="mt-2 text-sm text-slate-500">Menjadi landing utama sebelum pengunjung masuk ke PPDB per instansi.</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">Instansi aktif</p>
            <p class="mt-3 text-3xl font-semibold text-emerald-900">{{ number_format($activeInstitutionCount, 0, ',', '.') }}</p>
            <p class="mt-2 text-sm text-emerald-700">Unit pendidikan yang tampil di website yayasan.</p>
        </div>

        <div class="rounded-2xl border border-cyan-200 bg-cyan-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-cyan-700">PPDB aktif</p>
            <p class="mt-3 text-3xl font-semibold text-cyan-900">{{ number_format($activePpdbCount, 0, ',', '.') }}</p>
            <p class="mt-2 text-sm text-cyan-700">Instansi yang saat ini sudah membuka jalur PPDB publik.</p>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.1fr)_360px]">
        <section class="relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <x-admin.loading-overlay target="{{ $this->loadingTargets() }}" message="Menyimpan profil yayasan..." />

            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Identitas Yayasan</h3>
                    <p class="mt-1 text-sm text-slate-500">Konten ini dipakai oleh halaman utama publik yayasan dan menjadi pintu masuk ke seluruh instansi.</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ $publicUrl }}" target="_blank" rel="noreferrer" class="inline-flex items-center rounded-xl border border-cyan-200 bg-cyan-50 px-4 py-2 text-sm font-medium text-cyan-800 transition hover:bg-cyan-100">
                        Lihat Website Yayasan
                    </a>
                    <a href="{{ route('settings.institution-profile') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                        Buka Profil Instansi
                    </a>
                    @if (! $canUpdate)
                        <span class="inline-flex items-center rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-800">
                            Akses lihat saja
                        </span>
                    @endif
                </div>
            </div>

            <form wire:submit="save" class="mt-6 space-y-6">
                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="foundation-name" class="mb-2 block text-sm font-medium text-slate-700">Nama yayasan *</label>
                        <input id="foundation-name" type="text" wire:model="name" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('name')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-short-name" class="mb-2 block text-sm font-medium text-slate-700">Nama singkat</label>
                        <input id="foundation-short-name" type="text" wire:model="shortName" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('shortName')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-established-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun berdiri</label>
                        <input id="foundation-established-year" type="text" wire:model="establishedYear" placeholder="Contoh: 2005" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('establishedYear')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="foundation-tagline" class="mb-2 block text-sm font-medium text-slate-700">Tagline</label>
                        <input id="foundation-tagline" type="text" wire:model="tagline" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('tagline')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-hero-title" class="mb-2 block text-sm font-medium text-slate-700">Judul hero</label>
                        <input id="foundation-hero-title" type="text" wire:model="heroTitle" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('heroTitle')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-website-url" class="mb-2 block text-sm font-medium text-slate-700">Website eksternal</label>
                        <input id="foundation-website-url" type="url" wire:model="websiteUrl" placeholder="https://..." class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('websiteUrl')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="foundation-hero-description" class="mb-2 block text-sm font-medium text-slate-700">Deskripsi hero</label>
                        <textarea id="foundation-hero-description" wire:model="heroDescription" rows="4" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                        @error('heroDescription')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="foundation-about" class="mb-2 block text-sm font-medium text-slate-700">Profil yayasan</label>
                        <textarea id="foundation-about" wire:model="about" rows="5" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                        @error('about')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-chairperson-name" class="mb-2 block text-sm font-medium text-slate-700">Nama ketua yayasan</label>
                        <input id="foundation-chairperson-name" type="text" wire:model="chairpersonName" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('chairpersonName')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-chairperson-title" class="mb-2 block text-sm font-medium text-slate-700">Jabatan ketua yayasan</label>
                        <input id="foundation-chairperson-title" type="text" wire:model="chairpersonTitle" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('chairpersonTitle')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-vision" class="mb-2 block text-sm font-medium text-slate-700">Visi</label>
                        <textarea id="foundation-vision" wire:model="vision" rows="5" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                        @error('vision')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-mission" class="mb-2 block text-sm font-medium text-slate-700">Misi</label>
                        <textarea id="foundation-mission" wire:model="missionItemsText" rows="5" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                        <p class="mt-2 text-xs text-slate-500">Satu baris untuk satu poin misi.</p>
                        @error('missionItemsText')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="foundation-address" class="mb-2 block text-sm font-medium text-slate-700">Alamat</label>
                        <textarea id="foundation-address" wire:model="address" rows="4" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                        @error('address')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-phone" class="mb-2 block text-sm font-medium text-slate-700">Telepon</label>
                        <input id="foundation-phone" type="text" wire:model="phone" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('phone')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-whatsapp-phone" class="mb-2 block text-sm font-medium text-slate-700">Nomor WhatsApp</label>
                        <input id="foundation-whatsapp-phone" type="text" wire:model="whatsappPhone" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('whatsappPhone')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="foundation-email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
                        <input id="foundation-email" type="email" wire:model="email" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('email')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-office-hours" class="mb-2 block text-sm font-medium text-slate-700">Jam layanan</label>
                        <input id="foundation-office-hours" type="text" wire:model="officeHours" placeholder="Senin-Jumat 08.00-16.00" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('officeHours')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-maps-url" class="mb-2 block text-sm font-medium text-slate-700">Tautan Google Maps</label>
                        <input id="foundation-maps-url" type="url" wire:model="mapsUrl" placeholder="https://maps.google.com/..." class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('mapsUrl')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-instagram-url" class="mb-2 block text-sm font-medium text-slate-700">Instagram</label>
                        <input id="foundation-instagram-url" type="url" wire:model="instagramUrl" placeholder="https://instagram.com/..." class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('instagramUrl')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="foundation-facebook-url" class="mb-2 block text-sm font-medium text-slate-700">Facebook</label>
                        <input id="foundation-facebook-url" type="url" wire:model="facebookUrl" placeholder="https://facebook.com/..." class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('facebookUrl')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="foundation-youtube-url" class="mb-2 block text-sm font-medium text-slate-700">YouTube</label>
                        <input id="foundation-youtube-url" type="url" wire:model="youtubeUrl" placeholder="https://youtube.com/..." class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('youtubeUrl')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <h4 class="text-sm font-semibold text-slate-900">Logo yayasan</h4>
                            <p class="mt-1 text-sm text-slate-500">Dipakai di header website utama yayasan.</p>
                        </div>

                        @if ($existingLogoPath)
                            <div class="flex items-center gap-3">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk(config('cendekia.storage.media_disk', 'public'))->url($existingLogoPath) }}" alt="Logo yayasan" class="h-16 w-16 rounded-2xl border border-slate-200 bg-white object-cover">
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

                @if ($canUpdate)
                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5">
                        <x-admin.loading-button target="save" loading="Menyimpan profil yayasan...">
                            Simpan Profil Yayasan
                        </x-admin.loading-button>
                    </div>
                @endif
            </form>
        </section>

        <aside class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">Instansi di Bawah Yayasan</h3>
                <p class="mt-1 text-sm text-slate-500">Pratinjau unit pendidikan yang akan tampil pada website utama.</p>

                <div class="mt-5 space-y-3">
                    @forelse ($institutionProfiles as $row)
                        @php
                            $institution = $row['institution'];
                            $setting = $row['setting'];
                        @endphp
                        <article class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $institution->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $setting->site_title ?: 'Profil PPDB belum diatur' }}</p>
                                </div>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $institution->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $institution->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="mt-3 space-y-1 text-sm text-slate-600">
                                <p>{{ $setting->academicYear?->name ?? 'Tahun ajaran belum dipilih' }}</p>
                                <p>{{ $setting->school_phone ?: 'Kontak instansi belum diisi' }}</p>
                                <p>{{ $setting->school_address ?: 'Alamat instansi belum diisi' }}</p>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <a href="{{ route('ppdb.public.show', $institution->code) }}" target="_blank" rel="noreferrer" class="inline-flex items-center rounded-lg border border-cyan-200 bg-cyan-50 px-3 py-2 text-xs font-semibold text-cyan-800 transition hover:bg-cyan-100">
                                    Website PPDB
                                </a>
                                <a href="{{ route('ppdb.public.register', $institution->code) }}" target="_blank" rel="noreferrer" class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100">
                                    Form Pendaftaran
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                            Belum ada instansi yang bisa ditampilkan.
                        </div>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>
</div>
