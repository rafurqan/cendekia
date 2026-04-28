@php
    $isAuthenticated = auth()->check();
    $primaryUrl = $isAuthenticated
        ? route('dashboard')
        : (\Illuminate\Support\Facades\Route::has('foundation.public.show') ? route('foundation.public.show') : url('/'));
    $primaryLabel = $isAuthenticated ? 'Kembali ke Dashboard' : 'Kembali ke Beranda';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Halaman Tidak Ditemukan - {{ config('app.name', 'Cendekia') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[linear-gradient(180deg,_#f8fdff_0%,_#eff7fb_36%,_#f8fcff_100%)] font-sans text-slate-900 antialiased">
        <div class="relative min-h-screen overflow-hidden">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[26rem] bg-[radial-gradient(circle_at_top_left,_rgba(14,116,144,0.22),_transparent_28%),radial-gradient(circle_at_top_right,_rgba(15,23,42,0.18),_transparent_24%),linear-gradient(135deg,_#0f2744_0%,_#124167_48%,_#0f7c96_100%)]"></div>

            <header class="relative z-10">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <div class="flex flex-col gap-4 rounded-[2rem] border border-white/15 bg-white/10 px-5 py-4 backdrop-blur md:flex-row md:items-center md:justify-between">
                        <div class="flex items-center gap-4">
                            <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl border border-white/20 bg-white/90 shadow-lg shadow-slate-900/10">
                                <span class="text-sm font-semibold tracking-[0.22em] text-slate-900">{{ str(config('app.name', 'Cendekia'))->substr(0, 2)->upper() }}</span>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-100">Cendekia</p>
                                <h1 class="mt-1 text-2xl font-semibold text-white">Halaman tidak ditemukan</h1>
                                <p class="mt-1 text-sm text-slate-100">Alamat yang diminta tidak tersedia.</p>
                            </div>
                        </div>

                        <a href="{{ $primaryUrl }}" class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                            {{ $primaryLabel }}
                        </a>
                    </div>
                </div>
            </header>

            <main class="relative z-10 mx-auto flex min-h-[calc(100vh-7rem)] max-w-7xl items-center px-4 pb-16 pt-6 sm:px-6 lg:px-8">
                <section class="grid w-full overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-lg shadow-sky-900/5 lg:grid-cols-[0.95fr_1.05fr]">
                    <div class="relative bg-cyan-50 px-6 py-10 sm:px-10 lg:py-14">
                        <div class="absolute right-8 top-8 h-28 w-28 rounded-full bg-emerald-100 blur-2xl"></div>
                        <div class="absolute bottom-8 left-8 h-32 w-32 rounded-full bg-cyan-100 blur-2xl"></div>

                        <div class="relative flex h-full min-h-[280px] flex-col justify-between">
                            <div>
                                <div class="inline-flex rounded-full bg-white/70 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700">
                                    Error 404
                                </div>

                                <div class="mt-8 text-[7rem] font-extrabold leading-none tracking-tight text-slate-900 sm:text-[9rem]">404</div>
                                <p class="mt-4 max-w-sm text-sm leading-6 text-slate-600">Link mungkin berubah, halaman belum dibuat, atau alamat URL yang diketik kurang tepat.</p>
                            </div>

                            <div class="mt-10 grid gap-3 sm:grid-cols-2">
                                <div class="rounded-2xl border border-cyan-200 bg-white/80 px-4 py-3">
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-cyan-700">Status</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-900">Tidak ditemukan</p>
                                </div>

                                <div class="rounded-2xl border border-emerald-200 bg-white/80 px-4 py-3">
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Saran</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-900">Cek URL kembali</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-10 sm:px-10 lg:py-14">
                        <div class="inline-flex rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-700">
                            Navigasi aman
                        </div>

                        <h2 class="mt-5 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Sepertinya halaman ini tidak tersedia.</h2>
                        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">
                            Sistem tidak menemukan halaman untuk alamat ini. Data Anda tetap aman. Silakan kembali ke halaman utama, atau gunakan tombol kembali untuk membuka halaman sebelumnya.
                        </p>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <a
                                href="{{ $primaryUrl }}"
                                class="inline-flex items-center justify-center rounded-2xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                            >
                                {{ $primaryLabel }}
                            </a>

                            <button
                                type="button"
                                onclick="window.history.length > 1 ? window.history.back() : window.location.assign('{{ $primaryUrl }}')"
                                class="inline-flex items-center justify-center rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                            >
                                Kembali Sebelumnya
                            </button>
                        </div>

                        <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4 text-sm text-slate-600">
                            <p class="font-semibold text-slate-900">Tips cepat</p>
                            <p class="mt-1">Jika membuka link dari pesan atau dokumen lama, coba masuk dari beranda lalu pilih menu yang tersedia.</p>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </body>
</html>
