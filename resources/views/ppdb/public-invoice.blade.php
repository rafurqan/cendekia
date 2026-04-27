<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Invoice PPDB {{ $registration->invoice_number }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php
        $mediaDisk = (string) config('cendekia.storage.media_disk', 'public');
        $logoUrl = filled($registration->setting?->logo_path) ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($registration->setting->logo_path) : null;
        $paymentComponents = collect(data_get($registration->payment_snapshot, 'components', []));
        $remainingAmount = max(0, (int) $registration->payment_amount - (int) $registration->paid_amount);
        $canChangePaymentMethod = (int) $registration->paid_amount <= 0
            && $registration->payment_status === 'unpaid'
            && (int) $registration->payment_amount > 0;
    @endphp
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <div class="border-b border-slate-200 bg-white">
            <header class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo {{ $institution->name }}" class="h-full w-full object-cover">
                        @else
                            <span class="text-sm font-semibold text-slate-700">{{ str($institution->name)->substr(0, 2)->upper() }}</span>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-cyan-700">Invoice PPDB</p>
                        <h1 class="mt-1 text-xl font-semibold text-slate-950">{{ $institution->name }}</h1>
                    </div>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <a href="{{ route('foundation.public.show') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                        Profil Yayasan
                    </a>
                    <a href="{{ route('ppdb.public.status', ['institution' => $institution->code, 'registration_number' => $registration->registration_number]) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                        Cek Status
                    </a>
                    <a href="{{ route('ppdb.public.show', $institution->code) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                        Website PPDB
                    </a>
                </div>
            </header>
        </div>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            @if (session('ppdb_registration_success'))
                <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                    <div class="font-semibold">Pendaftaran berhasil dikirim.</div>
                    <div class="mt-1">Simpan nomor pendaftaran dan nomor invoice untuk pengecekan pembayaran.</div>
                </div>
            @endif

            @if (session('ppdb_invoice_status'))
                <div class="mb-6 rounded-2xl border border-cyan-200 bg-cyan-50 px-5 py-4 text-sm font-medium text-cyan-900">
                    {{ session('ppdb_invoice_status') }}
                </div>
            @endif

            @if ($errors->has('preferred_payment_method'))
                <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                    {{ $errors->first('preferred_payment_method') }}
                </div>
            @endif

            <section class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Nomor invoice</p>
                            <h2 class="mt-1 text-2xl font-semibold text-slate-950">{{ $registration->invoice_number }}</h2>
                            <p class="mt-2 text-sm text-slate-500">Nomor pendaftaran: <span class="font-medium text-slate-800">{{ $registration->registration_number }}</span></p>
                        </div>
                        <div class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-700">
                            {{ $registrationService->paymentStatusLabel($registration->payment_status) }}
                        </div>
                    </div>
                </div>

                <div class="grid gap-6 px-6 py-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                    <div class="space-y-6">
                        <section class="rounded-2xl border border-slate-200">
                            <div class="border-b border-slate-200 px-5 py-4">
                                <h3 class="text-base font-semibold text-slate-950">Data Pendaftar</h3>
                            </div>
                            <dl class="grid gap-4 px-5 py-5 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="font-medium text-slate-500">Nama</dt>
                                    <dd class="mt-1 text-slate-950">{{ $registration->applicant_name }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-slate-500">No HP</dt>
                                    <dd class="mt-1 text-slate-950">{{ $registration->applicant_phone ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-slate-500">Tahun ajaran</dt>
                                    <dd class="mt-1 text-slate-950">{{ $registration->academicYear?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-slate-500">Tanggal daftar</dt>
                                    <dd class="mt-1 text-slate-950">{{ $registration->submitted_at?->format('d M Y H:i') ?? '-' }}</dd>
                                </div>
                            </dl>
                        </section>

                        <section class="rounded-2xl border border-slate-200">
                            <div class="border-b border-slate-200 px-5 py-4">
                                <h3 class="text-base font-semibold text-slate-950">Komposisi Tagihan</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ data_get($registration->payment_snapshot, 'schedule_name', '-') }}</p>
                            </div>
                            <div class="divide-y divide-slate-100">
                                @forelse ($paymentComponents as $component)
                                    <div class="flex flex-col gap-2 px-5 py-4 text-sm sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <div class="font-medium text-slate-950">{{ $component['label'] ?? 'Biaya PPDB' }}</div>
                                            @if (filled($component['description'] ?? null))
                                                <div class="mt-1 text-xs text-slate-500">{{ $component['description'] }}</div>
                                            @endif
                                        </div>
                                        <div class="font-semibold text-slate-950">Rp {{ number_format((int) ($component['amount'] ?? 0), 0, ',', '.') }}</div>
                                    </div>
                                @empty
                                    <div class="px-5 py-4 text-sm text-slate-500">Tidak ada tagihan aktif pada invoice ini.</div>
                                @endforelse
                            </div>
                        </section>
                    </div>

                    <aside class="space-y-6">
                        <section class="rounded-2xl border border-cyan-200 bg-cyan-50 p-5">
                            <h3 class="text-base font-semibold text-cyan-950">Ringkasan Pembayaran</h3>
                            <dl class="mt-4 space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-cyan-700">Total tagihan</dt>
                                    <dd class="font-semibold text-cyan-950">Rp {{ number_format((int) $registration->payment_amount, 0, ',', '.') }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-cyan-700">Minimum bayar</dt>
                                    <dd class="font-semibold text-cyan-950">Rp {{ number_format((int) $registration->minimum_payment_amount, 0, ',', '.') }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-cyan-700">Sudah dibayar</dt>
                                    <dd class="font-semibold text-cyan-950">Rp {{ number_format((int) $registration->paid_amount, 0, ',', '.') }}</dd>
                                </div>
                                <div class="border-t border-cyan-200 pt-3">
                                    <div class="flex items-center justify-between gap-4">
                                        <dt class="font-semibold text-cyan-900">Sisa tagihan</dt>
                                        <dd class="text-lg font-semibold text-cyan-950">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</dd>
                                    </div>
                                </div>
                            </dl>
                        </section>

                        <section class="rounded-2xl border border-slate-200 bg-white p-5">
                            <h3 class="text-base font-semibold text-slate-950">Metode Pembayaran</h3>
                            <p class="mt-1 text-sm text-slate-500">Metode saat ini: <span class="font-medium text-slate-800">{{ $registration->preferred_payment_method ?: 'Belum dipilih' }}</span></p>

                            @if ($canChangePaymentMethod)
                                <form class="mt-4 space-y-4" method="POST" action="{{ route('ppdb.public.invoice.payment-method', ['institution' => $institution->code, 'registration' => $registration->invoice_number, 'key' => $accessKey]) }}">
                                    @csrf
                                    <input type="hidden" name="key" value="{{ $accessKey }}">
                                    <div>
                                        <label for="preferred-payment-method" class="mb-2 block text-sm font-medium text-slate-700">Pilih metode pembayaran</label>
                                        <select id="preferred-payment-method" name="preferred_payment_method" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            @foreach ($paymentMethodOptions as $methodValue => $methodLabel)
                                                <option value="{{ $methodValue }}" @selected(old('preferred_payment_method', $registration->preferred_payment_method) === $methodValue)>{{ $methodLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                                        Simpan Metode
                                    </button>
                                </form>
                            @else
                                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                                    Metode pembayaran tidak dapat diubah setelah pembayaran tercatat atau invoice tidak memiliki tagihan.
                                </div>
                            @endif
                        </section>
                    </aside>
                </div>
            </section>
        </main>
    </body>
</html>
