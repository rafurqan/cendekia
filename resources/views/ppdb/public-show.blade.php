<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $setting->site_title }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php
        $mediaDisk = (string) config('cendekia.storage.media_disk', 'public');
        $logoUrl = filled($setting->logo_path)
            ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($setting->logo_path)
            : null;
        $steps = collect($setting->homepage_steps ?? [])
            ->where('is_visible', true)
            ->sortBy('order')
            ->values();
        $scheduleItems = collect($setting->schedule_items ?? [])
            ->where('is_public', true)
            ->values();
        $shouldRenderContentBlock = function (array $block): bool {
            if (($block['type'] ?? 'text') === 'image') {
                return filled($block['image_path'] ?? null);
            }

            $content = (string) ($block['content'] ?? '');
            $plainText = trim(strip_tags(\App\Support\Ppdb\RichTextContent::render($content)));

            return !\App\Support\Ppdb\RichTextContent::isBlank($content) && !str_starts_with($plainText, 'Tambahkan ');
        };
        $requirementBlocks = collect(data_get($setting->requirement_sections, 'blocks', []))
            ->filter($shouldRenderContentBlock)
            ->values();
        $informationBlocks = collect(data_get($setting->information_sections, 'blocks', []))
            ->filter($shouldRenderContentBlock)
            ->values();
        $hasLottieStep = $steps->contains(
            fn(array $step): bool => ($step['illustration_type'] ?? 'none') === 'lottie' &&
                filled($step['lottie_url'] ?? null),
        );
        $contactPhone = preg_replace(
            '/\D+/',
            '',
            (string) ($setting->registration_contact_phone ?: $setting->school_phone),
        );
        $normalizedPhone = str_starts_with($contactPhone, '0') ? '62' . substr($contactPhone, 1) : $contactPhone;
        $whatsappUrl = filled($normalizedPhone) ? 'https://wa.me/' . $normalizedPhone : null;
        $registrationUrl = route('ppdb.public.register', $institution->code);
        $statusUrl = route('ppdb.public.status', $institution->code);
    @endphp

    @if ($hasLottieStep)
        <script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script>
    @endif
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
                                    class="text-sm font-semibold tracking-[0.22em] text-slate-900">{{ str($institution->name)->substr(0, 2)->upper() }}</span>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-100">PPDB
                                {{ $institution->name }}</p>
                            <p class="mt-1 text-sm text-slate-100">
                                {{ $setting->academicYear?->name ?? 'Tahun ajaran aktif' }}</p>
                        </div>
                    </div>

                    <nav class="flex flex-wrap gap-2 text-sm font-medium text-white">
                        <a href="{{ route('foundation.public.show') }}"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Yayasan</a>
                        <a href="#beranda"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Beranda</a>
                        <a href="{{ $registrationUrl }}"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Pendaftaran</a>
                        <a href="{{ $statusUrl }}"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Cek
                            Status</a>
                        <a href="#jadwal"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Jadwal &
                            Biaya</a>
                        <a href="#persyaratan"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Persyaratan</a>
                        <a href="#informasi"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Informasi</a>
                        <a href="#diterima"
                            class="rounded-full border border-white/20 px-4 py-2 transition hover:bg-white/10">Siswa
                            Diterima</a>
                    </nav>
                </div>
            </div>
        </header>

        <main class="relative z-10">
            <section id="beranda" class="mx-auto max-w-7xl px-4 pb-14 pt-8 sm:px-6 lg:px-8">
                <div class="grid gap-8 lg:grid-cols-[minmax(0,1.2fr)_380px] lg:items-start">
                    <div class="pt-6">
                        <span
                            class="inline-flex items-center rounded-full border border-cyan-200/40 bg-white/12 px-4 py-2 text-xs font-semibold uppercase tracking-[0.24em] text-cyan-100">
                            Sistem Penerimaan Peserta Didik Baru
                        </span>

                        <h1
                            class="mt-6 max-w-4xl text-4xl font-semibold leading-tight text-white md:text-5xl lg:text-6xl">
                            {{ $setting->site_title }}
                        </h1>

                        <p class="mt-5 max-w-3xl text-base leading-8 text-slate-100/90 md:text-lg">
                            Website PPDB ini mengikuti konfigurasi instansi {{ $institution->name }}, termasuk alur
                            pendaftaran, jadwal gelombang, dan konten informasi yang disiapkan panitia.
                        </p>

                        @if ($setting->ppdb_status !== 'active')
                            <div
                                class="mt-6 max-w-2xl rounded-2xl border border-amber-200/60 bg-amber-50/95 px-4 py-3 text-sm text-amber-900 shadow-sm">
                                Status PPDB saat ini belum aktif. Informasi pada halaman ini tetap dapat dibaca sebagai
                                referensi.
                            </div>
                        @endif

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            @if ($setting->ppdb_status === 'active')
                                <a href="{{ $registrationUrl }}"
                                    class="inline-flex items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-sky-900 shadow-lg shadow-slate-900/10 transition hover:bg-cyan-50">
                                    Daftar Sekarang
                                </a>
                            @endif
                            <a href="{{ $statusUrl }}"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Cek Status Pendaftaran
                            </a>
                            @if ($whatsappUrl)
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noreferrer"
                                    class="inline-flex items-center justify-center rounded-2xl {{ $setting->ppdb_status === 'active' ? 'border border-white/25 bg-white/10 text-white hover:bg-white/15' : 'bg-white text-sky-900 shadow-lg shadow-slate-900/10 hover:bg-cyan-50' }} px-5 py-3 text-sm font-semibold transition">
                                    Hubungi Panitia
                                </a>
                            @endif
                            <a href="#jadwal"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Lihat Jadwal Gelombang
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
                                            class="text-lg font-semibold tracking-[0.24em] text-slate-900">{{ str($institution->name)->substr(0, 2)->upper() }}</span>
                                    @endif
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-sky-700">Instansi
                                    </p>
                                    <h2 class="mt-1 text-2xl font-semibold">{{ $institution->name }}</h2>
                                    <p class="mt-2 text-sm text-slate-500">
                                        {{ $setting->academicYear?->name ?? 'Tahun ajaran aktif' }}</p>
                                </div>
                            </div>

                            <dl class="mt-6 space-y-4 text-sm">
                                <div>
                                    <dt class="font-semibold text-slate-500">Kontak PIC</dt>
                                    <dd class="mt-1 text-slate-900">
                                        {{ $setting->registration_contact_name ?: 'Panitia PPDB' }}</dd>
                                    <dd class="text-slate-600">{{ $setting->registration_contact_phone ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Email Lembaga</dt>
                                    <dd class="mt-1 text-slate-900">{{ $setting->school_email ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Alamat</dt>
                                    <dd class="mt-1 text-slate-900">
                                        {{ $setting->school_address ?: 'Alamat lembaga belum diisi.' }}</dd>
                                </div>
                            </dl>
                        </div>
                    </aside>
                </div>
            </section>

            <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-700">Alur Pendaftaran</p>
                    <h2 class="mt-3 text-3xl font-semibold text-slate-900">Langkah yang Perlu Diikuti Calon Siswa</h2>
                </div>

                <div class="mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-5">
                    @foreach ($steps as $step)
                        <article
                            class="group relative overflow-hidden rounded-[2rem] border border-white bg-white p-5 shadow-lg shadow-sky-900/5 transition hover:-translate-y-1 hover:shadow-xl">
                            <div
                                class="absolute -right-12 -top-12 h-28 w-28 rounded-full bg-cyan-50 transition group-hover:bg-cyan-100">
                            </div>
                            <div class="relative">
                                <div
                                    class="flex h-20 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                                    @if (($step['illustration_type'] ?? 'none') === 'image' && filled($step['illustration_path'] ?? null))
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($step['illustration_path']) }}"
                                            alt="{{ $step['name'] }}" class="h-full w-full object-cover">
                                    @elseif (($step['illustration_type'] ?? 'none') === 'lottie' && filled($step['lottie_url'] ?? null))
                                        <lottie-player src="{{ $step['lottie_url'] }}" background="transparent"
                                            speed="1" style="width: 100%; height: 100%;" loop
                                            autoplay></lottie-player>
                                    @else
                                        <span
                                            class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-900 text-white shadow-lg shadow-sky-900/20">
                                            @switch($step['icon'] ?? '')
                                                @case('wallet')
                                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.8">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M3 7.5A2.5 2.5 0 0 1 5.5 5h11A2.5 2.5 0 0 1 19 7.5v9A2.5 2.5 0 0 1 16.5 19h-11A2.5 2.5 0 0 1 3 16.5v-9Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M16 12h4.5v3H16a1.5 1.5 0 0 1 0-3Z" />
                                                    </svg>
                                                @break

                                                @case('search')
                                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.8">
                                                        <circle cx="11" cy="11" r="6" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="m20 20-3.5-3.5" />
                                                    </svg>
                                                @break

                                                @case('megaphone')
                                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.8">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M3 11v2a2 2 0 0 0 2 2h2l5 4V5l-5 4H5a2 2 0 0 0-2 2Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M16 8.5a4.5 4.5 0 0 1 0 7" />
                                                    </svg>
                                                @break

                                                @case('badge')
                                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.8">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M12 3l2.4 4.86L20 8.7l-4 3.9.94 5.48L12 15.7l-4.94 2.38L8 12.6l-4-3.9 5.6-.84L12 3Z" />
                                                    </svg>
                                                @break

                                                @default
                                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.8">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M8 4h8l3 3v11a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M8 12h8M8 16h5" />
                                                    </svg>
                                            @endswitch
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-6 flex items-center gap-3">
                                    <span
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-cyan-100 text-xs font-semibold text-cyan-700">{{ $step['order'] }}</span>
                                    <h3 class="text-lg font-semibold text-slate-900">{{ $step['name'] }}</h3>
                                </div>
                                <p class="mt-4 text-sm leading-7 text-slate-600">{{ $step['description'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <section id="jadwal" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-700">Jadwal dan Biaya</p>
                    <h2 class="mt-3 text-3xl font-semibold text-slate-900">Gelombang Pendaftaran yang Sedang atau Akan
                        Berjalan</h2>
                </div>

                <div class="mt-10 space-y-5">
                    @forelse ($scheduleItems as $item)
                        <article
                            class="overflow-hidden rounded-[2rem] border border-cyan-100 bg-white shadow-lg shadow-sky-900/5">
                            <div class="grid gap-6 px-6 py-6 md:grid-cols-[minmax(0,1fr)_280px] md:items-start">
                                <div>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <h3 class="text-xl font-semibold text-slate-900">{{ $item['name'] }}</h3>
                                        <span
                                            class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ ($item['status'] ?? '') === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                            {{ ($item['status'] ?? '') === 'active' ? 'Aktif' : 'Tidak Aktif' }}
                                        </span>
                                    </div>

                                    <div class="mt-4 grid gap-3 text-sm text-slate-600 md:grid-cols-2">
                                        <div>
                                            <span class="font-semibold text-slate-900">Tanggal:</span>
                                            {{ filled($item['start_date'] ?? null) && filled($item['end_date'] ?? null) ? \Illuminate\Support\Carbon::parse($item['start_date'])->translatedFormat('d M Y') . ' s/d ' . \Illuminate\Support\Carbon::parse($item['end_date'])->translatedFormat('d M Y') : '-' }}
                                        </div>
                                        <div>
                                            <span class="font-semibold text-slate-900">Jenis Tagihan:</span>
                                            {{ $item['billing_type_name'] ?? '-' }}
                                        </div>
                                        <div>
                                            <span class="font-semibold text-slate-900">Posisi Pembayaran:</span>
                                            {{ match ($item['billing_status_position'] ?? 'after_registration') {
                                                'before_selection' => 'Sebelum Seleksi',
                                                'after_selection' => 'Setelah Seleksi',
                                                'before_re_registration' => 'Sebelum Daftar Ulang',
                                                default => 'Setelah Pendaftaran',
                                            } }}
                                        </div>
                                        <div>
                                            <span class="font-semibold text-slate-900">Min. Pembayaran:</span>
                                            Rp {{ number_format((int) ($item['minimum_payment'] ?? 0), 0, ',', '.') }}
                                        </div>
                                    </div>

                                    @if (($item['quota_type'] ?? 'global') === 'per_path')
                                        <div class="mt-4">
                                            <p class="text-sm font-semibold text-slate-900">Kuota Per Jalur</p>
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                @foreach ($item['path_quotas'] ?? [] as $quota)
                                                    <span
                                                        class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                                                        {{ $quota['admission_path_name'] }}:
                                                        {{ number_format((int) ($quota['quota'] ?? 0)) }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <p class="mt-4 text-sm text-slate-600">
                                            <span class="font-semibold text-slate-900">Kuota Penerimaan:</span>
                                            {{ number_format((int) ($item['quota_total'] ?? 0)) }}
                                        </p>
                                    @endif

                                    @if (($item['fee_scope'] ?? 'all_majors') === 'per_major')
                                        <div class="mt-4">
                                            <p class="text-sm font-semibold text-slate-900">Biaya Per Jurusan</p>
                                            <div class="mt-2 grid gap-2 md:grid-cols-2">
                                                @foreach ($item['major_prices'] ?? [] as $price)
                                                    @if ((int) ($price['amount'] ?? 0) > 0)
                                                        <div
                                                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                                            {{ $price['major_name'] }}: Rp
                                                            {{ number_format((int) ($price['amount'] ?? 0), 0, ',', '.') }}
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if (filled($item['notes'] ?? null))
                                        <p class="mt-4 text-sm text-slate-600">
                                            <span class="font-semibold text-slate-900">Catatan:</span>
                                            {{ $item['notes'] }}
                                        </p>
                                    @endif
                                </div>

                                <div
                                    class="rounded-[1.75rem] bg-[linear-gradient(180deg,_#0e7ca1_0%,_#0f3b63_100%)] px-5 py-6 text-center text-white shadow-lg shadow-sky-900/15">
                                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-cyan-100">Biaya
                                        Pendaftaran</p>
                                    <p class="mt-4 text-4xl font-semibold">Rp
                                        {{ number_format((int) ($item['fee_amount'] ?? 0), 0, ',', '.') }}</p>
                                    @if ((int) ($item['original_fee_amount'] ?? 0) > 0)
                                        <p class="mt-2 text-sm text-cyan-100/80 line-through">Rp
                                            {{ number_format((int) ($item['original_fee_amount'] ?? 0), 0, ',', '.') }}
                                        </p>
                                    @endif

                                    @if (($item['status'] ?? '') === 'active')
                                        <a href="{{ $registrationUrl }}"
                                            class="mt-5 inline-flex items-center justify-center rounded-xl bg-white px-4 py-2 text-sm font-semibold text-sky-900 transition hover:bg-cyan-50">
                                            Daftar
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div
                            class="flex min-h-[220px] items-center justify-center rounded-[2rem] border border-dashed border-slate-300 bg-white px-6 text-center text-sm text-slate-500 shadow-lg shadow-sky-900/5">
                            Belum ada jadwal gelombang yang dipublikasikan oleh admin.
                        </div>
                    @endforelse
                </div>
            </section>

            <section id="persyaratan" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-700">Persyaratan</p>
                    <h2 class="mt-3 text-3xl font-semibold text-slate-900">Konten Persyaratan Pendaftaran</h2>
                </div>

                <div
                    class="mt-10 space-y-5 rounded-[2rem] border border-cyan-100 bg-white p-5 shadow-lg shadow-sky-900/5">
                    @forelse ($requirementBlocks as $block)
                        @if (($block['type'] ?? 'text') === 'image' && filled($block['image_path'] ?? null))
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($block['image_path']) }}"
                                alt="Persyaratan {{ $institution->name }}"
                                class="mx-auto w-full max-w-5xl rounded-[1.5rem] border border-slate-200 bg-slate-50 object-cover">
                        @else
                            <div class="ppdb-rich-content mx-auto max-w-4xl text-base leading-8 text-slate-700">
                                {!! \App\Support\Ppdb\RichTextContent::render($block['content'] ?? '') !!}
                            </div>
                        @endif
                    @empty
                        <div
                            class="flex min-h-[240px] items-center justify-center rounded-[1.5rem] border border-dashed border-slate-300 bg-slate-50 px-6 text-center text-sm text-slate-500">
                            Konten persyaratan belum diisi oleh admin.
                        </div>
                    @endforelse
                </div>
            </section>

            <section id="informasi" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-700">Informasi</p>
                    <h2 class="mt-3 text-3xl font-semibold text-slate-900">Konten Informasi Pendaftaran</h2>
                </div>

                <div
                    class="mt-10 space-y-5 rounded-[2rem] border border-cyan-100 bg-white p-5 shadow-lg shadow-sky-900/5">
                    @forelse ($informationBlocks as $block)
                        @if (($block['type'] ?? 'text') === 'image' && filled($block['image_path'] ?? null))
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($block['image_path']) }}"
                                alt="Informasi {{ $institution->name }}"
                                class="mx-auto w-full max-w-5xl rounded-[1.5rem] border border-slate-200 bg-slate-50 object-cover">
                        @else
                            <div class="ppdb-rich-content mx-auto max-w-4xl text-base leading-8 text-slate-700">
                                {!! \App\Support\Ppdb\RichTextContent::render($block['content'] ?? '') !!}
                            </div>
                        @endif
                    @empty
                        <div
                            class="flex min-h-[240px] items-center justify-center rounded-[1.5rem] border border-dashed border-slate-300 bg-slate-50 px-6 text-center text-sm text-slate-500">
                            Konten informasi belum diisi oleh admin.
                        </div>
                    @endforelse
                </div>
            </section>

            <section id="diterima" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-700">Siswa Diterima</p>
                    <h2 class="mt-3 text-3xl font-semibold text-slate-900">Daftar Peserta yang Sudah Menjadi Siswa</h2>
                    <p class="mx-auto mt-4 max-w-3xl text-base leading-8 text-slate-600">Tabel berikut menampilkan data
                        siswa aktif pada tahun ajaran {{ $setting->academicYear?->name ?? 'berjalan' }} untuk referensi
                        publik.</p>
                </div>

                <div
                    class="mt-10 overflow-hidden rounded-[2rem] border border-cyan-100 bg-white shadow-lg shadow-sky-900/5">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-4 text-left font-semibold text-slate-600">No</th>
                                    <th class="px-6 py-4 text-left font-semibold text-slate-600">Nama</th>
                                    <th class="px-6 py-4 text-left font-semibold text-slate-600">NISN</th>
                                    <th class="px-6 py-4 text-left font-semibold text-slate-600">Asal Sekolah</th>
                                    <th class="px-6 py-4 text-left font-semibold text-slate-600">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($acceptedStudents as $student)
                                    <tr>
                                        <td class="px-6 py-4 text-slate-500">{{ $loop->iteration }}</td>
                                        <td class="px-6 py-4 font-medium text-slate-900">{{ $student->full_name }}
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">
                                            {{ \Illuminate\Support\Str::mask((string) $student->nisn, '*', 0, max(strlen((string) $student->nisn) - 4, 0)) }}
                                        </td>
                                        <td class="px-6 py-4 text-slate-600">
                                            {{ $student->previous_school_name ?: '-' }}</td>
                                        <td class="px-6 py-4">
                                            <span
                                                class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                                Diterima
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">
                                            Belum ada data siswa yang dapat ditampilkan pada halaman publik.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden rounded-[2rem] bg-[linear-gradient(135deg,_#0f2744_0%,_#12647a_100%)] px-6 py-8 text-white shadow-2xl shadow-slate-950/20">
                    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-cyan-100">Daftar Sekarang
                            </p>
                            <h2 class="mt-3 text-3xl font-semibold">Siap Melanjutkan Pendaftaran di
                                {{ $institution->name }}?</h2>
                            <p class="mt-4 max-w-3xl text-base leading-8 text-slate-100/90">
                                Hubungi panitia PPDB untuk memastikan gelombang aktif, dokumen yang perlu disiapkan, dan
                                langkah daftar ulang setelah dinyatakan diterima.
                            </p>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row lg:flex-col">
                            @if ($whatsappUrl)
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noreferrer"
                                    class="inline-flex items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-sky-900 transition hover:bg-cyan-50">
                                    Chat via WhatsApp
                                </a>
                            @endif

                            <a href="#beranda"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                                Kembali ke Atas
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
                        {{ $setting->school_address ?: 'Alamat lembaga belum diisi.' }}</p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-200">Kontak Panitia</p>
                    <p class="mt-3 text-sm text-slate-300">{{ $setting->registration_contact_name ?: 'Panitia PPDB' }}
                    </p>
                    <p class="mt-2 text-sm text-slate-300">{{ $setting->registration_contact_phone ?: '-' }}</p>
                    <p class="mt-2 text-sm text-slate-300">{{ $setting->school_email ?: '-' }}</p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-200">Tahun Ajaran</p>
                    <p class="mt-3 text-sm text-slate-300">{{ $setting->academicYear?->name ?? 'Belum dipilih' }}</p>
                    <p class="mt-2 text-sm text-slate-300">Status PPDB:
                        {{ $setting->ppdb_status === 'active' ? 'Aktif' : 'Tidak Aktif' }}</p>
                </div>
            </div>
        </footer>
    </div>
</body>

</html>
