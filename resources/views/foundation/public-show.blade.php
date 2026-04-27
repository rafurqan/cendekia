<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $profile->name }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @php
        $mediaDisk = (string) config('cendekia.storage.media_disk', 'public');
        $logoUrl = filled($profile->logo_path)
            ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($profile->logo_path)
            : null;
        $contactPhone = preg_replace('/\D+/', '', (string) ($profile->whatsapp_phone ?: $profile->phone));
        $normalizedPhone = str_starts_with($contactPhone, '0') ? '62' . substr($contactPhone, 1) : $contactPhone;
        $whatsappUrl = filled($normalizedPhone) ? 'https://wa.me/' . $normalizedPhone : null;
        $institutionCount = $institutionProfiles->count();
        $activePpdbCount = $institutionProfiles
            ->filter(fn(array $row): bool => ($row['setting']->ppdb_status ?? 'inactive') === 'active')
            ->count();
        $heroTitle = $profile->hero_title ?: $profile->name;
        $heroDescription =
            $profile->hero_description ?:
            'Portal utama yayasan untuk melihat profil lembaga, unit pendidikan, dan akses PPDB tiap instansi.';
        $missionItems = collect($profile->mission_items ?? [])
            ->filter()
            ->values();
        $chairpersonLabel = collect([$profile->chairperson_name, $profile->chairperson_title])
            ->filter()
            ->implode(' / ');
        $foundationLinks = collect([
            ['label' => 'Website', 'url' => $profile->website_url],
            ['label' => 'Lokasi', 'url' => $profile->maps_url],
            ['label' => 'Instagram', 'url' => $profile->instagram_url],
            ['label' => 'Facebook', 'url' => $profile->facebook_url],
            ['label' => 'YouTube', 'url' => $profile->youtube_url],
        ])->filter(fn (array $link): bool => filled($link['url']))
            ->values();
    @endphp
</head>

<body
    class="min-h-screen bg-[linear-gradient(180deg,_#f8fdff_0%,_#eff7fb_36%,_#f8fcff_100%)] font-sans text-slate-900 antialiased">
    <div class="relative overflow-hidden">
        <div
            class="pointer-events-none absolute inset-x-0 top-0 h-[34rem] bg-[radial-gradient(circle_at_top_left,_rgba(14,116,144,0.22),_transparent_28%),radial-gradient(circle_at_top_right,_rgba(15,23,42,0.18),_transparent_24%),linear-gradient(135deg,_#0f2744_0%,_#124167_48%,_#0f7c96_100%)]">
        </div>
        <div class="pointer-events-none absolute -right-28 top-20 h-72 w-72 rounded-full border-[26px] border-white/80">
        </div>
        <div class="pointer-events-none absolute -left-20 top-[34rem] h-52 w-52 rounded-full bg-cyan-100/70 blur-3xl">
        </div>
        <div class="pointer-events-none absolute right-0 top-[58rem] h-72 w-72 rounded-full bg-sky-100/70 blur-3xl">
        </div>

        <header class="relative z-10">
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <div
                    class="flex flex-col gap-4 rounded-[2rem] border border-white/15 bg-white/10 px-5 py-4 backdrop-blur md:flex-row md:items-center md:justify-between">
                    <div class="flex items-center gap-4">
                        <div
                            class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl border border-white/20 bg-white/90 shadow-lg shadow-slate-900/10">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="Logo {{ $profile->name }}"
                                    class="h-full w-full object-cover">
                            @else
                                <span
                                    class="text-sm font-semibold tracking-[0.22em] text-slate-900">{{ str($profile->short_name ?: $profile->name)->substr(0, 2)->upper() }}</span>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-100">Yayasan</p>
                            <p class="mt-1 text-2xl font-semibold text-white">{{ $profile->name }}</p>
                            <p class="mt-1 text-sm text-slate-100">
                                {{ $profile->tagline ?: 'Informasi yayasan dan seluruh instansi pendidikan dalam satu portal.' }}
                            </p>
                        </div>
                    </div>

                    <nav class="flex flex-wrap gap-2 text-sm font-medium text-white">
                        <a href="#beranda"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Beranda</a>
                        <a href="#profil"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Profil</a>
                        <a href="#instansi"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Instansi</a>
                        <a href="#kontak"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Kontak</a>
                        <a href="{{ route('login') }}"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Masuk
                            Admin</a>
                    </nav>
                </div>
            </div>
        </header>

        <main class="relative z-10">
            <section id="beranda" class="mx-auto max-w-7xl px-4 pb-14 pt-8 sm:px-6 lg:px-8">
                <div class="grid gap-8 lg:grid-cols-[minmax(0,1.15fr)_380px] lg:items-start">
                    <div class="pt-6">
                        <span
                            class="inline-flex items-center rounded-full border border-cyan-200/40 bg-white/12 px-4 py-2 text-xs font-semibold uppercase tracking-[0.24em] text-cyan-100">
                            Portal Utama Yayasan
                        </span>

                        <h1
                            class="mt-6 max-w-4xl text-4xl font-semibold leading-tight text-white md:text-5xl lg:text-6xl">
                            {{ $heroTitle }}
                        </h1>

                        <p class="mt-5 max-w-3xl text-base leading-8 text-slate-100/90 md:text-lg">
                            {{ $heroDescription }}
                        </p>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <a href="#instansi"
                                class="inline-flex items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-sky-900 shadow-lg shadow-slate-900/10 transition hover:bg-cyan-50">
                                Lihat Instansi
                            </a>
                            <a href="#profil"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Profil Yayasan
                            </a>
                            @if ($whatsappUrl)
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noreferrer"
                                    class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                    WhatsApp Yayasan
                                </a>
                            @endif
                        </div>
                    </div>

                    <aside
                        class="rounded-[2rem] border border-white/15 bg-white/10 p-5 text-white shadow-2xl shadow-slate-950/20 backdrop-blur">
                        <div class="rounded-[1.75rem] bg-white px-5 py-6 text-slate-900">
                            <div class="flex items-center gap-4">
                                <div
                                    class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-3xl border border-slate-200 bg-slate-50">
                                    @if ($logoUrl)
                                        <img src="{{ $logoUrl }}" alt="Logo {{ $profile->name }}"
                                            class="h-full w-full object-cover">
                                    @else
                                        <span
                                            class="text-lg font-semibold tracking-[0.24em] text-slate-900">{{ str($profile->short_name ?: $profile->name)->substr(0, 2)->upper() }}</span>
                                    @endif
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-sky-700">Ringkasan
                                    </p>
                                    <h2 class="mt-1 text-2xl font-semibold">
                                        {{ $profile->short_name ?: $profile->name }}</h2>
                                    <p class="mt-2 text-sm text-slate-500">{{ $institutionCount }} instansi aktif /
                                        {{ $activePpdbCount }} PPDB aktif</p>
                                </div>
                            </div>

                            <dl class="mt-6 space-y-4 text-sm">
                                <div>
                                    <dt class="font-semibold text-slate-500">Alamat Yayasan</dt>
                                    <dd class="mt-1 text-slate-900">
                                        {{ $profile->address ?: 'Alamat yayasan belum diisi.' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Kontak</dt>
                                    <dd class="mt-1 text-slate-900">{{ $profile->phone ?: '-' }}</dd>
                                    <dd class="text-slate-600">{{ $profile->email ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Pimpinan Yayasan</dt>
                                    <dd class="mt-1 text-slate-900">{{ $chairpersonLabel ?: 'Belum diisi' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Jam Layanan</dt>
                                    <dd class="mt-1 text-slate-900">{{ $profile->office_hours ?: 'Belum diisi' }}</dd>
                                </div>
                                @if (filled($profile->website_url))
                                    <div>
                                        <dt class="font-semibold text-slate-500">Website</dt>
                                        <dd class="mt-1 break-all text-slate-900">{{ $profile->website_url }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    </aside>
                </div>
            </section>

            <section id="profil" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-700">Profil Yayasan</p>
                    <h2 class="mt-3 text-3xl font-semibold text-slate-900">Informasi Utama Yayasan</h2>
                </div>

                <div class="mt-8 grid gap-4 md:grid-cols-3">
                    <article class="rounded-[1.75rem] border border-cyan-100 bg-white p-5 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-cyan-700">Didirikan</p>
                        <p class="mt-3 text-2xl font-semibold text-slate-900">
                            {{ $profile->established_year ?: 'Belum diisi' }}</p>
                        <p class="mt-2 text-sm text-slate-500">Tahun berdiri yayasan yang tampil di portal utama.</p>
                    </article>

                    <article class="rounded-[1.75rem] border border-cyan-100 bg-white p-5 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-emerald-700">Pimpinan</p>
                        <p class="mt-3 text-2xl font-semibold text-slate-900">{{ $chairpersonLabel ?: 'Belum diisi' }}
                        </p>
                        <p class="mt-2 text-sm text-slate-500">Nama ketua atau pimpinan yayasan yang sedang aktif.</p>
                    </article>

                    <article class="rounded-[1.75rem] border border-cyan-100 bg-white p-5 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-sky-700">Jam Layanan</p>
                        <p class="mt-3 text-2xl font-semibold text-slate-900">{{ $profile->office_hours ?: 'Belum diisi' }}
                        </p>
                        <p class="mt-2 text-sm text-slate-500">Jam operasional yang bisa dipakai sebagai acuan kontak.</p>
                    </article>
                </div>

                <div class="mt-10 grid gap-6 lg:grid-cols-[minmax(0,1.2fr)_minmax(320px,0.8fr)]">
                    <article class="rounded-[2rem] border border-cyan-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-cyan-700">Tentang</p>
                        <h3 class="mt-3 text-3xl font-semibold text-slate-900">
                            {{ $profile->short_name ?: $profile->name }}</h3>
                        <p class="mt-5 text-base leading-8 text-slate-600">
                            {{ $profile->about ?: 'Profil yayasan belum diisi. Lengkapi dari menu sistem agar portal utama menampilkan informasi lembaga secara lebih utuh.' }}
                        </p>
                    </article>

                    <div class="space-y-6">
                        <article class="rounded-[2rem] border border-cyan-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-emerald-700">Visi</p>
                            <p class="mt-4 text-base leading-8 text-slate-600">
                                {{ $profile->vision ?: 'Visi yayasan belum diisi.' }}
                            </p>
                        </article>

                        <article class="rounded-[2rem] border border-cyan-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-sky-700">Misi</p>
                            <div class="mt-4 space-y-3">
                                @forelse ($missionItems as $item)
                                    <div class="flex gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                                        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-500"></span>
                                        <p class="text-sm leading-6 text-slate-700">{{ $item }}</p>
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-500">Misi yayasan belum diisi.</p>
                                @endforelse
                            </div>
                        </article>

                        @if ($foundationLinks->isNotEmpty())
                            <article
                                class="rounded-[2rem] border border-cyan-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-700">Tautan Publik
                                </p>
                                <div class="mt-4 flex flex-wrap gap-3">
                                    @foreach ($foundationLinks as $link)
                                        <a href="{{ $link['url'] }}" target="_blank" rel="noreferrer"
                                            class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                                            {{ $link['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </article>
                        @endif
                    </div>
                </div>
            </section>

            <section id="instansi" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-700">Unit Pendidikan</p>
                    <h2 class="mt-3 text-3xl font-semibold text-slate-900">Instansi di Bawah
                        {{ $profile->short_name ?: $profile->name }}</h2>
                    <p class="mx-auto mt-4 max-w-3xl text-base leading-8 text-slate-600">
                        Dari halaman ini pengunjung bisa langsung masuk ke website PPDB instansi, membuka formulir
                        pendaftaran, atau mengecek status pendaftaran yang sudah berjalan.
                    </p>
                </div>

                <div class="mt-10 grid gap-5 lg:grid-cols-3">
                    @forelse ($institutionProfiles as $row)
                        @php
                            $institution = $row['institution'];
                            $institutionProfile = $row['institutionProfile'];
                            $setting = $row['setting'];
                            $institutionLogoUrl = filled($institutionProfile->logo_path)
                                ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($institutionProfile->logo_path)
                                : null;
                            $statusTone =
                                $setting->ppdb_status === 'active'
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-amber-100 text-amber-700';
                            $statusLabel = $setting->ppdb_status === 'active' ? 'PPDB Aktif' : 'PPDB Belum Aktif';
                            $contactLabel = $setting->registration_contact_name ?: 'Panitia PPDB';
                            $programHighlights = collect($institutionProfile->program_highlights ?? [])
                                ->filter()
                                ->values();
                            $facilityItems = collect($institutionProfile->facility_items ?? [])
                                ->filter()
                                ->values();
                            $achievementItems = collect($institutionProfile->achievement_items ?? [])
                                ->filter()
                                ->values();
                            $galleryUrls = collect($institutionProfile->gallery_paths ?? [])
                                ->map(fn (mixed $path): string => (string) $path)
                                ->filter()
                                ->values()
                                ->map(fn (string $path): string => \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($path))
                                ->values();
                            $principalLabel = collect([$institutionProfile->principal_name, $institutionProfile->principal_title])
                                ->filter()
                                ->implode(' / ');
                            $institutionContact = collect([$institutionProfile->phone, $institutionProfile->email])
                                ->filter()
                                ->implode(' / ');
                            $institutionAddress = $institutionProfile->address ?: $setting->school_address ?: 'Alamat instansi belum diisi.';
                            $overview = $institutionProfile->overview ?: $institutionProfile->hero_description ?: 'Profil umum instansi belum diisi.';
                        @endphp
                        <article
                            class="group relative overflow-hidden rounded-[2rem] border border-white bg-white p-5 shadow-lg shadow-sky-900/5 transition hover:-translate-y-1 hover:shadow-xl">
                            <div
                                class="absolute -right-12 -top-12 h-28 w-28 rounded-full bg-cyan-50 transition group-hover:bg-cyan-100">
                            </div>
                            <div class="relative">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex items-start gap-4">
                                        <div
                                            class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                                            @if ($institutionLogoUrl)
                                                <img src="{{ $institutionLogoUrl }}" alt="Logo {{ $institution->name }}"
                                                    class="h-full w-full object-cover">
                                            @else
                                                <span
                                                    class="text-sm font-semibold tracking-[0.2em] text-slate-700">{{ str($institutionProfile->short_name ?: $institution->name)->substr(0, 2)->upper() }}</span>
                                            @endif
                                        </div>

                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-slate-400">
                                                {{ $institutionProfile->education_stage ?: 'Instansi Pendidikan' }}</p>
                                            <h3 class="mt-2 text-2xl font-semibold text-slate-900">
                                                {{ $institutionProfile->short_name ?: $institution->name }}</h3>
                                            @if (
                                                filled($institutionProfile->short_name) &&
                                                    $institutionProfile->short_name !== $institution->name)
                                                <p class="mt-2 text-sm text-slate-500">{{ $institution->name }}</p>
                                            @endif
                                            <p class="mt-2 text-sm text-slate-600">
                                                {{ $institutionProfile->tagline ?: 'Profil umum instansi belum diisi.' }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex flex-col items-end gap-2">
                                        @if (filled($institutionProfile->accreditation))
                                            <span
                                                class="inline-flex rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-700">
                                                Akreditasi {{ $institutionProfile->accreditation }}
                                            </span>
                                        @endif
                                        <span
                                            class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusTone }}">
                                            {{ $statusLabel }}
                                        </span>
                                    </div>
                                </div>

                                <p class="mt-5 text-sm leading-7 text-slate-600">
                                    {{ str($overview)->limit(220) }}
                                </p>

                                @if ($galleryUrls->isNotEmpty())
                                    <div class="mt-5">
                                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Galeri Instansi</p>
                                        <div class="mt-3 grid gap-3 {{ $galleryUrls->count() > 1 ? 'sm:grid-cols-[minmax(0,1fr)_88px]' : '' }}">
                                            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 shadow-sm">
                                                <div class="aspect-[16/10] overflow-hidden">
                                                    <img
                                                        src="{{ $galleryUrls->first() }}"
                                                        alt="Foto {{ $institution->name }}"
                                                        class="h-full w-full object-cover"
                                                    >
                                                </div>
                                            </div>

                                            @if ($galleryUrls->count() > 1)
                                                <div class="grid gap-3">
                                                    @foreach ($galleryUrls->slice(1, 2) as $url)
                                                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 shadow-sm">
                                                            <div class="aspect-[4/3] overflow-hidden">
                                                                <img
                                                                    src="{{ $url }}"
                                                                    alt="Galeri {{ $institution->name }}"
                                                                    class="h-full w-full object-cover"
                                                                >
                                                            </div>
                                                        </div>
                                                    @endforeach

                                                    @if ($galleryUrls->count() > 3)
                                                        <div class="flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600">
                                                            +{{ $galleryUrls->count() - 3 }} foto
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                @if ($programHighlights->isNotEmpty())
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @foreach ($programHighlights as $highlight)
                                            <span
                                                class="inline-flex rounded-full border border-cyan-100 bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-800">
                                                {{ $highlight }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($facilityItems->isNotEmpty())
                                    <div class="mt-5">
                                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Fasilitas</p>
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            @foreach ($facilityItems as $item)
                                                <span
                                                    class="inline-flex rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
                                                    {{ $item }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if ($achievementItems->isNotEmpty())
                                    <div class="mt-5">
                                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Prestasi</p>
                                        <div class="mt-3 space-y-2">
                                            @foreach ($achievementItems as $item)
                                                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                                    {{ $item }}
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="font-semibold text-slate-500">Pimpinan</dt>
                                        <dd class="mt-1 text-slate-900">{{ $principalLabel ?: 'Belum diisi' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-semibold text-slate-500">Kontak Instansi</dt>
                                        <dd class="mt-1 text-slate-900">{{ $institutionContact ?: 'Belum diisi' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-semibold text-slate-500">Tahun Ajaran PPDB</dt>
                                        <dd class="mt-1 text-slate-900">
                                            {{ $setting->academicYear?->name ?? 'Belum dipilih' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-semibold text-slate-500">Kontak PPDB</dt>
                                        <dd class="mt-1 text-slate-900">{{ $contactLabel }}</dd>
                                        <dd class="text-slate-600">
                                            {{ $setting->registration_contact_phone ?: $setting->school_phone ?: '-' }}
                                        </dd>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <dt class="font-semibold text-slate-500">Alamat Instansi</dt>
                                        <dd class="mt-1 text-slate-900">
                                            {{ $institutionAddress }}</dd>
                                    </div>
                                </dl>

                                @if (filled($institutionProfile->website_url) || filled($institutionProfile->maps_url))
                                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                                        @if (filled($institutionProfile->website_url))
                                            <a href="{{ $institutionProfile->website_url }}" target="_blank"
                                                rel="noreferrer"
                                                class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                                                Website Instansi
                                            </a>
                                        @endif
                                        @if (filled($institutionProfile->maps_url))
                                            <a href="{{ $institutionProfile->maps_url }}" target="_blank"
                                                rel="noreferrer"
                                                class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                                Lihat Lokasi
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-3 flex flex-col gap-3">
                                    <a href="{{ route('foundation.public.institution', $institution->code) }}"
                                        class="inline-flex items-center justify-center rounded-2xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">
                                        Profil Instansi
                                    </a>
                                    <a href="{{ route('ppdb.public.show', $institution->code) }}"
                                        class="inline-flex items-center justify-center rounded-2xl border border-cyan-200 bg-cyan-50 px-4 py-3 text-sm font-semibold text-cyan-800 transition hover:bg-cyan-100">
                                        Website PPDB
                                    </a>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <a href="{{ route('ppdb.public.register', $institution->code) }}"
                                            class="inline-flex items-center justify-center rounded-2xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">
                                            Daftar
                                        </a>
                                        <a href="{{ route('ppdb.public.status', $institution->code) }}"
                                            class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                            Cek Status
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div
                            class="flex min-h-[220px] items-center justify-center rounded-[2rem] border border-dashed border-slate-300 bg-white px-6 text-center text-sm text-slate-500 shadow-lg shadow-sky-900/5 lg:col-span-3">
                            Belum ada instansi aktif yang ditampilkan pada portal yayasan.
                        </div>
                    @endforelse
                </div>
            </section>

            <section id="kontak" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden rounded-[2rem] bg-[linear-gradient(135deg,_#0f2744_0%,_#12647a_100%)] px-6 py-8 text-white shadow-2xl shadow-slate-950/20">
                    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-cyan-100">Kontak Yayasan
                            </p>
                            <h2 class="mt-3 text-3xl font-semibold">{{ $profile->name }}</h2>
                            <p class="mt-4 max-w-3xl text-base leading-8 text-slate-100/90">
                                {{ $profile->address ?: 'Alamat yayasan belum diisi.' }}
                            </p>
                            <div class="mt-4 space-y-1 text-sm text-slate-100/90">
                                <p>{{ $profile->phone ?: '-' }}</p>
                                <p>{{ $profile->email ?: '-' }}</p>
                                <p>{{ $profile->office_hours ?: 'Jam layanan belum diisi.' }}</p>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row lg:flex-col">
                            @if ($whatsappUrl)
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noreferrer"
                                    class="inline-flex items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-sky-900 transition hover:bg-cyan-50">
                                    Chat via WhatsApp
                                </a>
                            @endif
                            @if (filled($profile->maps_url))
                                <a href="{{ $profile->maps_url }}" target="_blank" rel="noreferrer"
                                    class="inline-flex items-center justify-center rounded-2xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                    Lihat Lokasi
                                </a>
                            @endif
                            <a href="#instansi"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Pilih Instansi
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="relative z-10 border-t border-slate-200/70 bg-[#0b1727] text-slate-200">
            <div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:grid-cols-3 lg:px-8">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-200">Yayasan</p>
                    <p class="mt-3 text-xl font-semibold text-white">{{ $profile->name }}</p>
                    <p class="mt-3 text-sm leading-7 text-slate-300">
                        {{ $profile->tagline ?: 'Informasi yayasan dan instansi pendidikan terpusat.' }}</p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-200">Instansi Aktif</p>
                    <div class="mt-3 space-y-2 text-sm text-slate-300">
                        @forelse ($institutionProfiles as $row)
                            <p>{{ $row['institution']->name }}</p>
                        @empty
                            <p>Belum ada instansi aktif.</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-200">Kontak</p>
                    <p class="mt-3 text-sm text-slate-300">{{ $profile->phone ?: '-' }}</p>
                    <p class="mt-2 text-sm text-slate-300">{{ $profile->email ?: '-' }}</p>
                    <p class="mt-2 text-sm text-slate-300">{{ $profile->office_hours ?: 'Jam layanan belum diisi.' }}
                    </p>
                    <p class="mt-2 text-sm text-slate-300">{{ $profile->address ?: 'Alamat yayasan belum diisi.' }}
                    </p>
                </div>
            </div>
        </footer>
    </div>
</body>

</html>
