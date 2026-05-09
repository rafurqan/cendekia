@php
    $appName = config('app.name', 'Cendekia');
    $statusCode = $statusCode ?? 500;
    $statusLabel = $statusLabel ?? 'Gangguan Sistem';
    $title = $title ?? 'Sistem sedang mengalami gangguan.';
    $description = $description ?? 'Silakan coba beberapa saat lagi.';
    $homeUrl = url('/');
    $homeLabel = 'Kembali ke Beranda';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $statusLabel }} - {{ $appName }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[linear-gradient(180deg,_#f8fdff_0%,_#eff7fb_36%,_#f8fcff_100%)] font-sans text-slate-900 antialiased">
        <main class="relative flex min-h-screen items-center overflow-hidden px-4 py-10 sm:px-6 lg:px-8">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[24rem] bg-[radial-gradient(circle_at_top_left,_rgba(14,116,144,0.2),_transparent_28%),linear-gradient(135deg,_#0f2744_0%,_#124167_50%,_#0f7c96_100%)]"></div>
            <section class="relative mx-auto grid w-full max-w-5xl overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-lg shadow-sky-900/5 lg:grid-cols-[0.9fr_1.1fr]">
                <div class="relative bg-cyan-50 px-6 py-10 sm:px-10">
                    <div class="absolute right-8 top-8 h-28 w-28 rounded-full bg-emerald-100 blur-2xl"></div>
                    <div class="relative">
                        <div class="inline-flex rounded-full bg-white/80 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-cyan-700">
                            Error {{ $statusCode }}
                        </div>
                        <div class="mt-8 text-[6rem] font-extrabold leading-none tracking-tight text-slate-900 sm:text-[8rem]">{{ $statusCode }}</div>
                        <p class="mt-4 max-w-sm text-sm leading-6 text-slate-600">{{ $statusLabel }}</p>
                    </div>
                </div>

                <div class="px-6 py-10 sm:px-10">
                    <div class="inline-flex rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-700">
                        Cendekia
                    </div>

                    <h1 class="mt-5 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">{{ $title }}</h1>
                    <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">{{ $description }}</p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ $homeUrl }}" class="inline-flex items-center justify-center rounded-2xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                            {{ $homeLabel }}
                        </a>

                        <button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                            Muat Ulang
                        </button>
                    </div>

                    <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4 text-sm text-slate-600">
                        <p class="font-semibold text-slate-900">Catatan</p>
                        <p class="mt-1">Detail teknis tidak ditampilkan ke pengguna. Jika masalah berulang, cek log aplikasi dari sisi operator.</p>
                    </div>
                </div>
            </section>
        </main>
    </body>
</html>
