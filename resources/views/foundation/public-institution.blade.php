<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $institutionProfile->hero_title ?: $institution->name }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @php
        $mediaDisk = (string) config('cendekia.storage.media_disk', 'public');
        $logoUrl = filled($institutionProfile->logo_path)
            ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($institutionProfile->logo_path)
            : (filled($setting->logo_path)
                ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($setting->logo_path)
                : null);
        $foundationLogoUrl = filled($foundationProfile->logo_path)
            ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($foundationProfile->logo_path)
            : null;
        $heroTitle = $institutionProfile->hero_title ?: ($institutionProfile->short_name ?: $institution->name);
        $heroDescription = $institutionProfile->hero_description ?:
            'Profil umum instansi ini menampilkan identitas lembaga, keunggulan utama, fasilitas, galeri, dan akses menuju website PPDB.';
        $programHighlights = collect($institutionProfile->program_highlights ?? [])
            ->filter()
            ->values();
        $facilityItems = collect($institutionProfile->facility_items ?? [])
            ->filter()
            ->values();
        $achievementItems = collect($institutionProfile->achievement_items ?? [])
            ->filter()
            ->values();
        $missionItems = collect($institutionProfile->mission_items ?? [])
            ->filter()
            ->values();
        $galleryUrls = collect($institutionProfile->gallery_paths ?? [])
            ->filter()
            ->map(
                fn (mixed $path): string => \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url((string) $path),
            )
            ->values();
        $principalLabel = collect([$institutionProfile->principal_name, $institutionProfile->principal_title])
            ->filter()
            ->implode(' / ');
        $contactPhone = preg_replace(
            '/\D+/',
            '',
            (string) ($institutionProfile->whatsapp_phone ?: $institutionProfile->phone ?: $setting->registration_contact_phone ?: $setting->school_phone),
        );
        $normalizedPhone = str_starts_with($contactPhone, '0') ? '62' . substr($contactPhone, 1) : $contactPhone;
        $whatsappUrl = filled($normalizedPhone) ? 'https://wa.me/' . $normalizedPhone : null;
        $ppdbIsActive = ($setting->ppdb_status ?? 'inactive') === 'active';
        $statusBadgeClasses = $ppdbIsActive
            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
            : 'border-amber-200 bg-amber-50 text-amber-800';
        $websiteLinks = collect([
            ['label' => 'Website Instansi', 'url' => $institutionProfile->website_url],
            ['label' => 'Google Maps', 'url' => $institutionProfile->maps_url],
            ['label' => 'Portal Yayasan', 'url' => route('foundation.public.show')],
        ])->filter(fn (array $link): bool => filled($link['url']))
            ->values();
        $ppdbUrl = route('ppdb.public.show', $institution->code);
        $registrationUrl = route('ppdb.public.register', $institution->code);
        $statusUrl = route('ppdb.public.status', $institution->code);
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
                                <img src="{{ $logoUrl }}" alt="Logo {{ $institution->name }}"
                                    class="h-full w-full object-cover">
                            @else
                                <span
                                    class="text-sm font-semibold tracking-[0.22em] text-slate-900">{{ str($institutionProfile->short_name ?: $institution->name)->substr(0, 2)->upper() }}</span>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-100">
                                {{ $institutionProfile->education_stage ?: 'Instansi Pendidikan' }}
                            </p>
                            <p class="mt-1 text-2xl font-semibold text-white">{{ $institution->name }}</p>
                            <p class="mt-1 text-sm text-slate-100">
                                {{ $institutionProfile->tagline ?: 'Profil instansi dalam ekosistem yayasan.' }}
                            </p>
                        </div>
                    </div>

                    <nav class="flex flex-wrap gap-2 text-sm font-medium text-white">
                        <a href="{{ route('foundation.public.show') }}"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Yayasan</a>
                        <a href="#beranda"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Beranda</a>
                        <a href="#profil"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Profil</a>
                        <a href="#keunggulan"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Keunggulan</a>
                        <a href="#galeri"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Galeri</a>
                        <a href="#kontak"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Kontak</a>
                        <a href="{{ $ppdbUrl }}"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Website
                            PPDB</a>
                    </nav>
                </div>
            </div>
        </header>

        <main class="relative z-10">
            <section id="beranda" class="mx-auto max-w-7xl px-4 pb-14 pt-8 sm:px-6 lg:px-8">
                <div class="grid gap-8 lg:grid-cols-[minmax(0,1.18fr)_380px] lg:items-start">
                    <div class="pt-6">
                        <span
                            class="inline-flex items-center rounded-full border border-cyan-200/40 bg-white/12 px-4 py-2 text-xs font-semibold uppercase tracking-[0.24em] text-cyan-100">
                            Profil Instansi
                        </span>

                        <h1
                            class="mt-6 max-w-4xl text-4xl font-semibold leading-tight text-white md:text-5xl lg:text-6xl">
                            {{ $heroTitle }}
                        </h1>

                        <p class="mt-5 max-w-3xl text-base leading-8 text-slate-100/90 md:text-lg">
                            {{ $heroDescription }}
                        </p>

                        <div class="mt-6 flex flex-wrap gap-3">
                            @if (filled($institutionProfile->education_stage))
                                <span
                                    class="inline-flex rounded-full border border-white/20 bg-white/12 px-4 py-2 text-sm font-semibold text-white">
                                    {{ $institutionProfile->education_stage }}
                                </span>
                            @endif

                            @if (filled($institutionProfile->accreditation))
                                <span
                                    class="inline-flex rounded-full border border-white/20 bg-white/12 px-4 py-2 text-sm font-semibold text-white">
                                    Akreditasi {{ $institutionProfile->accreditation }}
                                </span>
                            @endif

                            <span
                                class="inline-flex rounded-full border border-white/20 bg-white/12 px-4 py-2 text-sm font-semibold text-white">
                                {{ $ppdbIsActive ? 'PPDB Aktif' : 'PPDB Belum Aktif' }}
                            </span>
                        </div>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <a href="#profil"
                                class="inline-flex items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-sky-900 shadow-lg shadow-slate-900/10 transition hover:bg-cyan-50">
                                Lihat Profil Lengkap
                            </a>
                            <a href="{{ $ppdbUrl }}"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Website PPDB
                            </a>
                            <a href="{{ $registrationUrl }}"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Daftar
                            </a>
                            <a href="{{ $statusUrl }}"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Cek Status
                            </a>
                        </div>
                    </div>

                    <aside
                        class="rounded-[2rem] border border-white/15 bg-white/10 p-5 text-white shadow-2xl shadow-slate-950/20 backdrop-blur">
                        <div class="rounded-[1.75rem] bg-white px-5 py-6 text-slate-900">
                            <div class="flex items-center gap-4">
                                <div
                                    class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-3xl border border-slate-200 bg-slate-50">
                                    @if ($logoUrl)
                                        <img src="{{ $logoUrl }}" alt="Logo {{ $institution->name }}"
                                            class="h-full w-full object-cover">
                                    @else
                                        <span
                                            class="text-lg font-semibold tracking-[0.24em] text-slate-900">{{ str($institutionProfile->short_name ?: $institution->name)->substr(0, 2)->upper() }}</span>
                                    @endif
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-sky-700">Ringkasan
                                    </p>
                                    <h2 class="mt-1 text-2xl font-semibold">
                                        {{ $institutionProfile->short_name ?: $institution->name }}</h2>
                                    <p class="mt-2 text-sm text-slate-500">{{ $galleryUrls->count() }} foto galeri /
                                        {{ $programHighlights->count() }} program unggulan</p>
                                </div>
                            </div>

                            <dl class="mt-6 space-y-4 text-sm">
                                <div>
                                    <dt class="font-semibold text-slate-500">Pimpinan</dt>
                                    <dd class="mt-1 text-slate-900">{{ $principalLabel ?: 'Belum diisi' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Status PPDB</dt>
                                    <dd class="mt-2">
                                        <span
                                            class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $statusBadgeClasses }}">
                                            {{ $ppdbIsActive ? 'Aktif' : 'Tidak Aktif' }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Tahun Ajaran</dt>
                                    <dd class="mt-1 text-slate-900">{{ $setting->academicYear?->name ?? 'Belum dipilih' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Kontak</dt>
                                    <dd class="mt-1 text-slate-900">
                                        {{ $institutionProfile->phone ?: $setting->registration_contact_phone ?: $setting->school_phone ?: '-' }}
                                    </dd>
                                    <dd class="text-slate-600">{{ $institutionProfile->email ?: $setting->school_email ?: '-' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Alamat</dt>
                                    <dd class="mt-1 text-slate-900">
                                        {{ $institutionProfile->address ?: $setting->school_address ?: 'Alamat instansi belum diisi.' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </aside>
                </div>
            </section>

            <section id="profil" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1.1fr)_minmax(300px,0.9fr)]">
                    <article class="rounded-[2rem] border border-cyan-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-cyan-700">Profil Instansi</p>
                        <h2 class="mt-3 text-3xl font-semibold text-slate-900">{{ $institution->name }}</h2>
                        <p class="mt-5 text-base leading-8 text-slate-600">
                            {{ $institutionProfile->overview ?: 'Profil instansi belum diisi. Admin bisa melengkapinya melalui menu pengaturan profil instansi.' }}
                        </p>

                        @if ($websiteLinks->isNotEmpty())
                            <div class="mt-6 flex flex-wrap gap-3">
                                @foreach ($websiteLinks as $link)
                                    <a href="{{ $link['url'] }}" target="_blank" rel="noreferrer"
                                        class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                                        {{ $link['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </article>

                    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-1">
                        <article class="rounded-[1.75rem] border border-cyan-100 bg-white p-5 shadow-lg shadow-sky-900/5">
                            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-cyan-700">Program</p>
                            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ $programHighlights->count() }}</p>
                            <p class="mt-2 text-sm text-slate-500">Program unggulan yang sudah dipublikasikan.</p>
                        </article>

                        <article class="rounded-[1.75rem] border border-emerald-100 bg-white p-5 shadow-lg shadow-sky-900/5">
                            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-emerald-700">Fasilitas</p>
                            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ $facilityItems->count() }}</p>
                            <p class="mt-2 text-sm text-slate-500">Fasilitas utama yang ditampilkan untuk publik.</p>
                        </article>

                        <article class="rounded-[1.75rem] border border-sky-100 bg-white p-5 shadow-lg shadow-sky-900/5">
                            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-sky-700">Prestasi</p>
                            <p class="mt-3 text-3xl font-semibold text-slate-900">{{ $achievementItems->count() }}</p>
                            <p class="mt-2 text-sm text-slate-500">Capaian atau pengakuan yang sudah dipublikasikan.</p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-6 lg:grid-cols-2">
                    <article class="rounded-[2rem] border border-cyan-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-cyan-700">Visi</p>
                        <p class="mt-4 text-base leading-8 text-slate-600">
                            {{ $institutionProfile->vision ?: 'Visi instansi belum diisi.' }}
                        </p>
                    </article>

                    <article class="rounded-[2rem] border border-cyan-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-cyan-700">Misi</p>
                        @if ($missionItems->isNotEmpty())
                            <div class="mt-4 space-y-3">
                                @foreach ($missionItems as $item)
                                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        {{ $item }}
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div
                                class="mt-4 flex min-h-[180px] items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 text-center text-sm text-slate-500">
                                Misi instansi belum diisi.
                            </div>
                        @endif
                    </article>
                </div>
            </section>

            <section id="keunggulan" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-700">Keunggulan Instansi</p>
                    <h2 class="mt-3 text-3xl font-semibold text-slate-900">Program, Fasilitas, dan Prestasi</h2>
                </div>

                <div class="mt-10 grid gap-6 xl:grid-cols-3">
                    <article class="rounded-[2rem] border border-cyan-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-cyan-700">Program Unggulan</p>
                        @if ($programHighlights->isNotEmpty())
                            <div class="mt-5 flex flex-wrap gap-2">
                                @foreach ($programHighlights as $item)
                                    <span
                                        class="inline-flex rounded-full border border-cyan-100 bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-800">
                                        {{ $item }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <div
                                class="mt-5 flex min-h-[220px] items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 text-center text-sm text-slate-500">
                                Program unggulan belum diisi.
                            </div>
                        @endif
                    </article>

                    <article class="rounded-[2rem] border border-emerald-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-emerald-700">Fasilitas</p>
                        @if ($facilityItems->isNotEmpty())
                            <div class="mt-5 flex flex-wrap gap-2">
                                @foreach ($facilityItems as $item)
                                    <span
                                        class="inline-flex rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
                                        {{ $item }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <div
                                class="mt-5 flex min-h-[220px] items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 text-center text-sm text-slate-500">
                                Fasilitas belum diisi.
                            </div>
                        @endif
                    </article>

                    <article class="rounded-[2rem] border border-sky-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-sky-700">Prestasi</p>
                        @if ($achievementItems->isNotEmpty())
                            <div class="mt-5 space-y-3">
                                @foreach ($achievementItems as $item)
                                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        {{ $item }}
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div
                                class="mt-5 flex min-h-[220px] items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 text-center text-sm text-slate-500">
                                Prestasi belum diisi.
                            </div>
                        @endif
                    </article>
                </div>
            </section>

            <section id="galeri" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-700">Galeri Instansi</p>
                    <h2 class="mt-3 text-3xl font-semibold text-slate-900">Lingkungan dan Aktivitas {{ $institution->name }}</h2>
                </div>

                @if ($galleryUrls->isNotEmpty())
                    <div class="mt-10 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($galleryUrls as $url)
                            <div class="overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-lg shadow-sky-900/5">
                                <div class="aspect-[4/3] overflow-hidden bg-slate-100">
                                    <img src="{{ $url }}" alt="Galeri {{ $institution->name }}"
                                        class="h-full w-full object-cover">
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div
                        class="mt-10 flex min-h-[260px] items-center justify-center rounded-[2rem] border border-dashed border-slate-300 bg-white px-6 text-center text-sm text-slate-500 shadow-lg shadow-sky-900/5">
                        Galeri instansi belum diisi.
                    </div>
                @endif
            </section>

            <section id="kontak" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <article class="rounded-[2rem] border border-cyan-100 bg-white p-6 shadow-lg shadow-sky-900/5">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-cyan-700">Kontak & Lokasi</p>
                        <h2 class="mt-3 text-3xl font-semibold text-slate-900">Informasi Kontak Instansi</h2>

                        <dl class="mt-6 grid gap-5 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="font-semibold text-slate-500">Pimpinan</dt>
                                <dd class="mt-1 text-slate-900">{{ $principalLabel ?: 'Belum diisi' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-500">Kontak Instansi</dt>
                                <dd class="mt-1 text-slate-900">{{ $institutionProfile->phone ?: $setting->registration_contact_phone ?: $setting->school_phone ?: '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-500">Email</dt>
                                <dd class="mt-1 break-all text-slate-900">{{ $institutionProfile->email ?: $setting->school_email ?: '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-500">Tahun Ajaran PPDB</dt>
                                <dd class="mt-1 text-slate-900">{{ $setting->academicYear?->name ?? 'Belum dipilih' }}
                                </dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="font-semibold text-slate-500">Alamat</dt>
                                <dd class="mt-1 text-slate-900">
                                    {{ $institutionProfile->address ?: $setting->school_address ?: 'Alamat instansi belum diisi.' }}
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-6 flex flex-wrap gap-3">
                            @if ($whatsappUrl)
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noreferrer"
                                    class="inline-flex items-center justify-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">
                                    Hubungi via WhatsApp
                                </a>
                            @endif
                            @if (filled($institutionProfile->maps_url))
                                <a href="{{ $institutionProfile->maps_url }}" target="_blank" rel="noreferrer"
                                    class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Lihat Lokasi
                                </a>
                            @endif
                        </div>
                    </article>

                    <aside
                        class="overflow-hidden rounded-[2rem] bg-[linear-gradient(135deg,_#0f2744_0%,_#12647a_100%)] px-6 py-8 text-white shadow-2xl shadow-slate-950/20">
                        <p class="text-sm font-semibold uppercase tracking-[0.28em] text-cyan-100">Dalam Naungan</p>
                        <div class="mt-4 flex items-center gap-4">
                            <div
                                class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-3xl border border-white/20 bg-white/10">
                                @if ($foundationLogoUrl)
                                    <img src="{{ $foundationLogoUrl }}" alt="Logo {{ $foundationProfile->name }}"
                                        class="h-full w-full object-cover">
                                @else
                                    <span
                                        class="text-sm font-semibold tracking-[0.22em] text-white">{{ str($foundationProfile->short_name ?: $foundationProfile->name)->substr(0, 2)->upper() }}</span>
                                @endif
                            </div>
                            <div>
                                <p class="text-2xl font-semibold">{{ $foundationProfile->name }}</p>
                                <p class="mt-1 text-sm text-slate-100/90">
                                    {{ $foundationProfile->tagline ?: 'Portal yayasan dan instansi pendidikan terpusat.' }}
                                </p>
                            </div>
                        </div>

                        <p class="mt-6 text-sm leading-7 text-slate-100/90">
                            {{ $foundationProfile->address ?: 'Alamat yayasan belum diisi.' }}
                        </p>

                        <div class="mt-6 space-y-3">
                            <a href="{{ route('foundation.public.show') }}"
                                class="inline-flex w-full items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-sky-900 transition hover:bg-cyan-50">
                                Kembali ke Portal Yayasan
                            </a>
                            <a href="{{ $ppdbUrl }}"
                                class="inline-flex w-full items-center justify-center rounded-2xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Buka Website PPDB
                            </a>
                        </div>
                    </aside>
                </div>
            </section>

            <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden rounded-[2rem] bg-[linear-gradient(135deg,_#0f2744_0%,_#12647a_100%)] px-6 py-8 text-white shadow-2xl shadow-slate-950/20">
                    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-cyan-100">Akses PPDB</p>
                            <h2 class="mt-3 text-3xl font-semibold">Masuk ke alur pendaftaran {{ $institution->name }}</h2>
                            <p class="mt-4 max-w-3xl text-base leading-8 text-slate-100/90">
                                Setelah membaca profil instansi, calon siswa dan orang tua bisa langsung masuk ke website
                                PPDB untuk melihat jadwal, melakukan pendaftaran, atau mengecek status berkas.
                            </p>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row lg:flex-col">
                            <a href="{{ $ppdbUrl }}"
                                class="inline-flex items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-sky-900 transition hover:bg-cyan-50">
                                Website PPDB
                            </a>
                            <a href="{{ $registrationUrl }}"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Daftar Sekarang
                            </a>
                            <a href="{{ $statusUrl }}"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Cek Status
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="relative z-10 border-t border-slate-200/70 bg-[#0b1727] text-slate-200">
            <div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:grid-cols-3 lg:px-8">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-200">Instansi</p>
                    <p class="mt-3 text-xl font-semibold text-white">{{ $institution->name }}</p>
                    <p class="mt-3 text-sm leading-7 text-slate-300">
                        {{ $institutionProfile->tagline ?: 'Profil umum instansi dalam portal yayasan.' }}</p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-200">Kontak</p>
                    <p class="mt-3 text-sm text-slate-300">{{ $institutionProfile->phone ?: $setting->registration_contact_phone ?: '-' }}
                    </p>
                    <p class="mt-2 text-sm text-slate-300">{{ $institutionProfile->email ?: $setting->school_email ?: '-' }}
                    </p>
                    <p class="mt-2 text-sm text-slate-300">
                        {{ $institutionProfile->address ?: $setting->school_address ?: 'Alamat instansi belum diisi.' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-200">Yayasan</p>
                    <p class="mt-3 text-sm text-slate-300">{{ $foundationProfile->name }}</p>
                    <p class="mt-2 text-sm text-slate-300">{{ $foundationProfile->phone ?: '-' }}</p>
                    <p class="mt-2 text-sm text-slate-300">{{ $foundationProfile->email ?: '-' }}</p>
                </div>
            </div>
        </footer>
    </div>
</body>

</html>
