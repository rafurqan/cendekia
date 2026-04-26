<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php
        $breadcrumbs = \App\Support\AdminBreadcrumbs::forRoute(request()->route()?->getName());
    @endphp
    <body class="bg-[radial-gradient(circle_at_top_left,_rgba(16,185,129,0.08),_transparent_28%),linear-gradient(180deg,_#f8fafc_0%,_#eef2f7_100%)] font-sans antialiased">
        <x-admin.global-loading-lock />

        <div class="min-h-screen">
            <livewire:layout.navigation />

            <div class="min-h-screen pt-16 lg:pl-44 lg:pt-0">
                @if (isset($header))
                    <header class="sticky top-16 z-40 border-b border-slate-200/80 bg-white/95 shadow-sm backdrop-blur supports-[backdrop-filter]:bg-white/85 lg:top-0">
                        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                            <x-admin.breadcrumbs :items="$breadcrumbs" />
                            {{ $header }}
                        </div>
                    </header>
                @endif

                <main>
                    @if (session('status'))
                        <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                            <div
                                x-data="{ visible: true }"
                                x-show="visible"
                                x-init="setTimeout(() => visible = false, 4500)"
                                class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm"
                            >
                                {{ session('status') }}
                            </div>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                            <div
                                x-data="{ visible: true }"
                                x-show="visible"
                                x-init="setTimeout(() => visible = false, 6500)"
                                class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm"
                            >
                                {{ session('error') }}
                            </div>
                        </div>
                    @endif

                    @if (auth()->check() && auth()->user()->must_change_password)
                        <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                            <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-900 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-semibold">Password sementara masih aktif.</p>
                                    <p class="mt-1 text-amber-800">Ini hanya pengingat keamanan. Kamu tetap bisa lanjut kerja, tapi sebaiknya ganti password dari halaman profil.</p>
                                </div>
                                <a
                                    href="{{ route('profile') }}"
                                    wire:navigate
                                    class="inline-flex items-center justify-center rounded-2xl border border-amber-300 bg-white px-4 py-2 font-medium text-amber-900 transition hover:border-amber-400"
                                >
                                    Buka Profil
                                </a>
                            </div>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
