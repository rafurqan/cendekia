<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Pendaftaran PPDB {{ $institution->name }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php
        $mediaDisk = (string) config('cendekia.storage.media_disk', 'public');
        $logoUrl = filled($setting->logo_path) ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($setting->logo_path) : null;
    @endphp
    <body class="min-h-screen bg-[linear-gradient(180deg,_#f8fdff_0%,_#eff7fb_36%,_#f8fcff_100%)] font-sans text-slate-900 antialiased">
        <div class="relative overflow-hidden">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[26rem] bg-[radial-gradient(circle_at_top_left,_rgba(14,116,144,0.22),_transparent_28%),radial-gradient(circle_at_top_right,_rgba(15,23,42,0.18),_transparent_24%),linear-gradient(135deg,_#0f2744_0%,_#124167_48%,_#0f7c96_100%)]"></div>

            <header class="relative z-10">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <div class="flex flex-col gap-4 rounded-[2rem] border border-white/15 bg-white/10 px-5 py-4 backdrop-blur md:flex-row md:items-center md:justify-between">
                        <div class="flex items-center gap-4">
                            <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl border border-white/20 bg-white/90 shadow-lg shadow-slate-900/10">
                                @if ($logoUrl)
                                    <img src="{{ $logoUrl }}" alt="Logo {{ $institution->name }}" class="h-full w-full object-cover">
                                @else
                                    <span class="text-sm font-semibold tracking-[0.22em] text-slate-900">{{ str($institution->name)->substr(0, 2)->upper() }}</span>
                                @endif
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-100">Form Pendaftaran PPDB</p>
                                <h1 class="mt-1 text-2xl font-semibold text-white">{{ $institution->name }}</h1>
                                <p class="mt-1 text-sm text-slate-100">{{ $setting->academicYear?->name ?? 'Tahun ajaran aktif' }}</p>
                            </div>
                        </div>

                        <a href="{{ route('ppdb.public.show', $institution->code) }}" class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                            Kembali ke Website PPDB
                        </a>
                    </div>
                </div>
            </header>

            <main class="relative z-10 mx-auto max-w-7xl px-4 pb-16 pt-6 sm:px-6 lg:px-8">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <section class="rounded-[2rem] border border-slate-200 bg-white shadow-lg shadow-sky-900/5">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <h2 class="text-2xl font-semibold text-slate-900">Isi Form Pendaftaran</h2>
                            <p class="mt-2 text-sm leading-6 text-slate-500">Form ini disusun berdasarkan setting PPDB untuk instansi <span class="font-semibold text-slate-700">{{ $institution->name }}</span>. Field yang tampil bisa berbeda dengan instansi lain.</p>
                        </div>

                        <div class="px-6 py-6">
                            @if (session('ppdb_registration_success'))
                                <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                                    <div class="font-semibold">Pendaftaran berhasil dikirim.</div>
                                    <div class="mt-1">Nomor pendaftaran: <span class="font-semibold">{{ data_get(session('ppdb_registration_success'), 'registration_number') }}</span></div>
                                    <div class="mt-1">Nama pendaftar: {{ data_get(session('ppdb_registration_success'), 'applicant_name') }}</div>
                                </div>
                            @endif

                            @if ($errors->has('registration'))
                                <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                                    {{ $errors->first('registration') }}
                                </div>
                            @endif

                            @if (! $isRegistrationOpen)
                                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                                    Status PPDB untuk instansi ini belum aktif. Form pendaftaran belum dapat dikirim.
                                </div>
                            @endif

                            <form action="{{ route('ppdb.public.register.store', $institution->code) }}" method="POST" enctype="multipart/form-data" class="mt-6 space-y-8">
                                @csrf

                                @foreach ($formSections as $section)
                                    <section class="rounded-2xl border border-slate-200">
                                        <div class="border-b border-slate-200 px-5 py-4">
                                            <h3 class="text-lg font-semibold text-slate-900">{{ $section['title'] }}</h3>
                                            @if (filled($section['description'] ?? null))
                                                <p class="mt-1 text-sm text-slate-500">{{ $section['description'] }}</p>
                                            @endif
                                        </div>

                                        <div class="grid gap-5 px-5 py-5 lg:grid-cols-2">
                                            @foreach ($section['fields'] as $field)
                                                <div class="{{ $field['input_type'] === 'textarea' ? 'lg:col-span-2' : '' }}">
                                                    <label for="field-{{ $field['key'] }}" class="mb-2 block text-sm font-medium text-slate-700">
                                                        {{ $field['label'] }}
                                                        @if ($field['required'])
                                                            <span class="text-rose-500">*</span>
                                                        @endif
                                                    </label>

                                                    @if ($field['input_type'] === 'textarea')
                                                        <textarea
                                                            id="field-{{ $field['key'] }}"
                                                            name="values[{{ $field['key'] }}]"
                                                            rows="4"
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >{{ old('values.'.$field['key']) }}</textarea>
                                                    @elseif ($field['input_type'] === 'select')
                                                        <select
                                                            id="field-{{ $field['key'] }}"
                                                            name="values[{{ $field['key'] }}]"
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >
                                                            <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                                            @foreach ($field['options'] as $option)
                                                                <option value="{{ $option['value'] }}" @selected(old('values.'.$field['key']) == $option['value'])>{{ $option['label'] }}</option>
                                                            @endforeach
                                                        </select>
                                                    @elseif ($field['input_type'] === 'file')
                                                        <input
                                                            id="field-{{ $field['key'] }}"
                                                            type="file"
                                                            name="uploads[{{ $field['key'] }}]"
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >
                                                    @else
                                                        <input
                                                            id="field-{{ $field['key'] }}"
                                                            type="{{ $field['input_type'] }}"
                                                            name="values[{{ $field['key'] }}]"
                                                            value="{{ old('values.'.$field['key']) }}"
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >
                                                    @endif

                                                    @error('values.'.$field['key'])
                                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                                    @enderror

                                                    @error('uploads.'.$field['key'])
                                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                            @endforeach
                                        </div>
                                    </section>
                                @endforeach

                                <div class="flex flex-col gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-sm text-slate-500">Pastikan semua data diisi sesuai dokumen dan setting instansi yang dipilih.</p>

                                    <button
                                        type="submit"
                                        @disabled(! $isRegistrationOpen)
                                        class="inline-flex items-center justify-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:bg-slate-300"
                                    >
                                        Kirim Pendaftaran
                                    </button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <aside class="space-y-6">
                        <section class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-lg shadow-sky-900/5">
                            <h3 class="text-lg font-semibold text-slate-900">Ringkasan Instansi</h3>
                            <dl class="mt-5 space-y-4 text-sm">
                                <div>
                                    <dt class="font-semibold text-slate-500">Instansi</dt>
                                    <dd class="mt-1 text-slate-900">{{ $institution->name }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Tahun Ajaran</dt>
                                    <dd class="mt-1 text-slate-900">{{ $setting->academicYear?->name ?? 'Belum dipilih' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">PIC Pendaftaran</dt>
                                    <dd class="mt-1 text-slate-900">{{ $setting->registration_contact_name ?: 'Panitia PPDB' }}</dd>
                                    <dd class="text-slate-600">{{ $setting->registration_contact_phone ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Email</dt>
                                    <dd class="mt-1 text-slate-900">{{ $setting->school_email ?: '-' }}</dd>
                                </div>
                            </dl>
                        </section>

                        <section class="rounded-[2rem] border border-emerald-200 bg-emerald-50 p-6 shadow-sm">
                            <h3 class="text-lg font-semibold text-emerald-900">Ringkasan Biaya PPDB</h3>
                            <dl class="mt-4 space-y-3 text-sm">
                                <div>
                                    <dt class="font-semibold text-emerald-700">Gelombang aktif</dt>
                                    <dd class="mt-1 text-emerald-900">{{ data_get($paymentPreview, 'schedule_name', '-') }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-emerald-700">Jenis biaya</dt>
                                    <dd class="mt-1 text-emerald-900">{{ data_get($paymentPreview, 'billing_type_name', 'Biaya Pendaftaran') }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-emerald-700">Nominal</dt>
                                    <dd class="mt-1 text-emerald-900">Rp {{ number_format((int) data_get($paymentPreview, 'amount', 0)) }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-emerald-700">Minimum pembayaran</dt>
                                    <dd class="mt-1 text-emerald-900">Rp {{ number_format((int) data_get($paymentPreview, 'minimum_payment', 0)) }}</dd>
                                </div>
                                @if (filled(data_get($paymentPreview, 'notes')))
                                    <div>
                                        <dt class="font-semibold text-emerald-700">Catatan</dt>
                                        <dd class="mt-1 text-emerald-900">{{ data_get($paymentPreview, 'notes') }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </section>

                        <section class="rounded-[2rem] border border-cyan-200 bg-cyan-50 p-6 shadow-sm">
                            <h3 class="text-lg font-semibold text-cyan-900">Catatan</h3>
                            <p class="mt-3 text-sm leading-6 text-cyan-800">Form ini mengikuti setting PPDB per instansi. Jika field yang Anda lihat berbeda dengan instansi lain, itu memang menyesuaikan konfigurasi masing-masing sekolah.</p>
                        </section>
                    </aside>
                </div>
            </main>
        </div>
    </body>
</html>
