@php
    $homeUrl = url('/');
    $appName = config('app.name', 'Cendekia');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Layanan Data Tidak Tersedia - {{ $appName }}</title>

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
                                <span class="text-sm font-semibold tracking-[0.22em] text-slate-900">{{ str($appName)->substr(0, 2)->upper() }}</span>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-100">Cendekia</p>
                                <h1 class="mt-1 text-2xl font-semibold text-white">Layanan data tidak tersedia</h1>
                                <p class="mt-1 text-sm text-slate-100">Sistem belum bisa membaca data saat ini.</p>
                            </div>
                        </div>

                        <button
                            type="button"
                            onclick="window.location.reload()"
                            class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15 focus:outline-none focus:ring-2 focus:ring-white/60 focus:ring-offset-2 focus:ring-offset-cyan-950"
                        >
                            Coba Muat Ulang
                        </button>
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
                                <div class="inline-flex rounded-full bg-white/70 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-amber-700">
                                    Error {{ $statusCode ?? 503 }}
                                </div>

                                <div class="mt-8 text-[6.5rem] font-extrabold leading-none tracking-tight text-slate-900 sm:text-[8rem]">503</div>
                                <p class="mt-4 max-w-sm text-sm leading-6 text-slate-600">
                                    Koneksi data sedang bermasalah atau belum siap. Detail teknis disimpan di log sistem, bukan ditampilkan ke pengguna.
                                </p>
                            </div>

                            <div class="mt-10 grid gap-3 sm:grid-cols-2">
                                <div class="rounded-2xl border border-cyan-200 bg-white/80 px-4 py-3">
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-cyan-700">Status</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-900">Gangguan data</p>
                                </div>

                                <div class="rounded-2xl border border-emerald-200 bg-white/80 px-4 py-3">
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Saran</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-900">Coba lagi sebentar lagi</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-10 sm:px-10 lg:py-14">
                        <div class="inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-sm font-semibold text-amber-700">
                            Koneksi data terganggu
                        </div>

                        <h2 class="mt-5 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Sistem sedang mengalami gangguan koneksi data.</h2>
                        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">
                            {{ $message ?? 'Layanan data sedang tidak tersedia. Silakan coba beberapa saat lagi.' }}
                        </p>
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-500">
                            Tidak ada data teknis seperti query, nama database, host, atau stack trace yang ditampilkan pada halaman ini.
                        </p>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <button
                                type="button"
                                onclick="window.location.reload()"
                                class="inline-flex items-center justify-center rounded-2xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                            >
                                Coba Muat Ulang
                            </button>

                            <a
                                href="{{ $homeUrl }}"
                                class="inline-flex items-center justify-center rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                            >
                                Kembali ke Beranda
                            </a>
                        </div>

                        <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4 text-sm text-slate-600">
                            <p class="font-semibold text-slate-900">Untuk operator</p>
                            <p class="mt-1">Jika pesan ini terus muncul, cek status database dan log aplikasi. Pengguna cukup mencoba kembali setelah koneksi pulih.</p>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </body>
</html>
