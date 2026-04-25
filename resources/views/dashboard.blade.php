<x-app-layout>
    <x-slot name="header">
        <div class="space-y-1">
            <h2 class="text-xl font-semibold leading-tight text-slate-900">
                {{ __('Ruang Kendali') }}
            </h2>
            <p class="text-sm text-slate-500">
                {{ __('Ringkasan modul, status akun, dan fondasi inti yang sedang membentuk Cendekia.') }}
            </p>
        </div>
    </x-slot>

    @php
        $modules = \App\Support\AdminNavigation::modules(auth()->user(), request()->route()?->getName());
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(320px,1fr)]">
                <section class="rounded-[2rem] border border-slate-200 bg-white/85 p-7 shadow-sm backdrop-blur">
                    <p class="text-sm font-medium text-emerald-700">{{ __('Core foundation aktif') }}</p>
                    <h3 class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">{{ auth()->user()->name }}</h3>
                    <p class="mt-4 max-w-2xl text-sm leading-7 text-slate-600">
                        {{ __('Fondasi inti sekarang sudah mencakup signin web, auth API dengan refresh token rotation, user-role-permission management, polymorphic identity link, dan audit trail ringan berbasis event.') }}
                    </p>

                    <div class="mt-8 grid gap-4 md:grid-cols-3">
                        <div class="rounded-3xl border border-emerald-200 bg-emerald-50 p-5">
                            <p class="text-sm font-medium text-emerald-700">Auth</p>
                            <p class="mt-2 text-base font-semibold text-emerald-900">Session + Token</p>
                            <p class="mt-2 text-sm text-emerald-700">Web tetap session-based, API pakai access token dan refresh token.</p>
                        </div>

                        <div class="rounded-3xl border border-blue-200 bg-blue-50 p-5">
                            <p class="text-sm font-medium text-blue-700">Identity</p>
                            <p class="mt-2 text-base font-semibold text-blue-900">Polymorphic User Link</p>
                            <p class="mt-2 text-sm text-blue-700">User sekarang bisa terhubung ke siswa, guru, staf, atau orang tua.</p>
                        </div>

                        <div class="rounded-3xl border border-amber-200 bg-amber-50 p-5">
                            <p class="text-sm font-medium text-amber-700">Audit</p>
                            <p class="mt-2 text-base font-semibold text-amber-900">Lean Event Trail</p>
                            <p class="mt-2 text-sm text-amber-700">Log dan event dipisah, tanpa menyimpan file, image, atau base64 di audit.</p>
                        </div>
                    </div>
                </section>

                <section class="rounded-[2rem] border border-slate-200 bg-white/85 p-6 shadow-sm backdrop-blur">
                    <h3 class="text-base font-semibold text-slate-900">{{ __('Status Akun') }}</h3>

                    <dl class="mt-5 space-y-4 text-sm">
                        <div>
                            <dt class="text-slate-500">{{ __('Role aktif') }}</dt>
                            <dd class="mt-1 font-medium text-slate-900">
                                {{ str(auth()->user()->getRoleNames()->first() ?? 'belum_diatur')->replace('_', ' ')->title() }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">{{ __('Status user') }}</dt>
                            <dd class="mt-1 font-medium text-slate-900">
                                {{ str(auth()->user()->status->value)->replace('_', ' ')->title() }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">{{ __('Identitas terhubung') }}</dt>
                            <dd class="mt-1 font-medium text-slate-900">
                                {{ auth()->user()->identityType()?->label() ?? __('Belum ditautkan') }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">{{ __('Login terakhir') }}</dt>
                            <dd class="mt-1 font-medium text-slate-900">
                                {{ auth()->user()->last_login_at?->timezone(config('app.timezone'))->format('d M Y H:i') ?? __('Baru saja login pertama kali') }}
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            <section class="mt-6 rounded-[2rem] border border-slate-200 bg-white/85 p-6 shadow-sm backdrop-blur">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">{{ __('Peta Modul') }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ __('Sidebar sekarang mengikuti modul utama sistem. Fitur yang belum aktif tetap ditampilkan sebagai arah kerja berikutnya.') }}</p>
                    </div>
                    <a
                        href="{{ route('profile') }}"
                        class="inline-flex items-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        {{ __('Kelola Profil') }}
                    </a>
                </div>

                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    @foreach ($modules as $module)
                        <div class="rounded-3xl border border-slate-200 bg-slate-50/80 p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-sm">
                                    <x-admin.icon :name="$module['icon']" class="h-5 w-5" />
                                </div>
                                <span class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-500 shadow-sm">
                                    {{ count($module['features']) }} fitur
                                </span>
                            </div>

                            <h4 class="mt-4 text-base font-semibold text-slate-900">{{ $module['label'] }}</h4>
                            <p class="mt-2 text-sm leading-6 text-slate-500">{{ $module['summary'] }}</p>

                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach (collect($module['features'])->take(3) as $feature)
                                    <span class="inline-flex rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-600 shadow-sm">
                                        {{ $feature['label'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
