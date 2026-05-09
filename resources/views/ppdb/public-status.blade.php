<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Cek Status PPDB {{ $institution->name }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php
        $mediaDisk = (string) config('cendekia.storage.media_disk', 'public');
        $logoUrl = filled($setting->logo_path) ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($setting->logo_path) : null;
        $remainingAmount = $registration ? max(0, (int) $registration->payment_amount - (int) $registration->paid_amount) : 0;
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
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-cyan-700">Status PPDB</p>
                        <h1 class="mt-1 text-xl font-semibold text-slate-950">{{ $institution->name }}</h1>
                    </div>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <a href="{{ route('foundation.public.show') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                        Profil Yayasan
                    </a>
                    <a href="{{ route('ppdb.public.show', $institution->code) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:text-slate-900">
                        Website PPDB
                    </a>
                    <a href="{{ route('ppdb.public.register', $institution->code) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                        Pendaftaran
                    </a>
                </div>
            </header>
        </div>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-700">Cek Status Pendaftaran</p>
                        <h2 class="mt-2 text-2xl font-semibold text-slate-950">Pantau alur pendaftaran PPDB</h2>
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-500">Masukkan nomor pendaftaran dan kode akses dari invoice agar status tidak bisa dibuka oleh pihak lain.</p>
                    </div>

                    <form method="GET" action="{{ route('ppdb.public.status', $institution->code) }}" class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <label for="registration-number" class="mb-2 block text-sm font-medium text-slate-700">Nomor pendaftaran</label>
                        <div class="flex flex-col gap-2">
                            <input id="registration-number" name="registration_number" type="text" value="{{ old('registration_number', $registrationNumber) }}" placeholder="Contoh: PPDB-2026-0001" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <label for="access-key" class="sr-only">Kode akses</label>
                            <input id="access-key" name="access_key" type="text" value="" placeholder="Kode akses dari invoice" autocomplete="off" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                                Cek
                            </button>
                        </div>
                        @error('registration_number')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('access_key')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </form>
                </div>
            </section>

            @if ($registrationNumber !== '' && ! $registration)
                <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                    Nomor pendaftaran tidak ditemukan pada instansi ini. Periksa kembali nomor pendaftaran yang diterima saat submit.
                </div>
            @endif

            @if ($registration)
                <section class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <p class="text-sm font-medium text-slate-500">Nomor pendaftaran</p>
                            <h2 class="mt-1 text-2xl font-semibold text-slate-950">{{ $registration->registration_number }}</h2>
                            <p class="mt-2 text-sm text-slate-500">{{ $registration->applicant_name }} · {{ $registration->academicYear?->name ?? 'Tahun ajaran belum dipilih' }}</p>
                        </div>

                        <div class="px-6 py-6">
                            <h3 class="text-base font-semibold text-slate-950">Alur Pendaftaran</h3>
                            <div class="mt-5 space-y-4">
                                @foreach ($timeline as $step)
                                    @php
                                        $state = (string) ($step['state'] ?? 'pending');
                                        $stateClasses = match ($state) {
                                            'done' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                                            'current' => 'border-cyan-200 bg-cyan-50 text-cyan-950',
                                            'blocked' => 'border-amber-200 bg-amber-50 text-amber-950',
                                            'failed' => 'border-rose-200 bg-rose-50 text-rose-950',
                                            default => 'border-slate-200 bg-slate-50 text-slate-700',
                                        };
                                        $dotClasses = match ($state) {
                                            'done' => 'bg-emerald-600',
                                            'current' => 'bg-cyan-600',
                                            'blocked' => 'bg-amber-500',
                                            'failed' => 'bg-rose-600',
                                            default => 'bg-slate-300',
                                        };
                                        $stateLabel = match ($state) {
                                            'done' => 'Selesai',
                                            'current' => 'Berjalan',
                                            'blocked' => 'Perlu tindakan',
                                            'failed' => 'Berhenti',
                                            default => 'Menunggu',
                                        };
                                    @endphp
                                    <article class="rounded-2xl border px-4 py-4 {{ $stateClasses }}">
                                        <div class="flex gap-3">
                                            <span class="mt-1 h-3 w-3 shrink-0 rounded-full {{ $dotClasses }}"></span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                                    <div>
                                                        <p class="text-xs font-semibold uppercase tracking-[0.16em] opacity-70">{{ $step['title'] }}</p>
                                                        <h4 class="mt-1 text-base font-semibold">{{ $step['label'] }}</h4>
                                                    </div>
                                                    <span class="inline-flex w-fit rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold">{{ $stateLabel }}</span>
                                                </div>
                                                <p class="mt-2 text-sm leading-6 opacity-80">{{ $step['description'] }}</p>
                                                @if (filled($step['meta'] ?? null))
                                                    <p class="mt-2 text-xs font-medium opacity-70">{{ $step['meta'] }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <aside class="space-y-6">
                        <section class="rounded-3xl border border-cyan-200 bg-cyan-50 p-5 shadow-sm">
                            <h3 class="text-base font-semibold text-cyan-950">Ringkasan Pembayaran</h3>
                            <dl class="mt-4 space-y-3 text-sm">
                                <div>
                                    <dt class="font-medium text-cyan-700">Nomor invoice</dt>
                                    <dd class="mt-1 font-semibold text-cyan-950">{{ $registration->invoice_number ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-cyan-700">Status pembayaran</dt>
                                    <dd class="mt-1 font-semibold text-cyan-950">{{ $registrationService->paymentStatusLabel($registration->payment_status) }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-cyan-700">Metode pembayaran</dt>
                                    <dd class="mt-1 font-semibold text-cyan-950">{{ $registration->preferred_payment_method ?: '-' }}</dd>
                                </div>
                                <div class="border-t border-cyan-200 pt-3">
                                    <dt class="font-medium text-cyan-700">Total tagihan</dt>
                                    <dd class="mt-1 font-semibold text-cyan-950">Rp {{ number_format((int) $registration->payment_amount, 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-cyan-700">Sudah dibayar</dt>
                                    <dd class="mt-1 font-semibold text-cyan-950">Rp {{ number_format((int) $registration->paid_amount, 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-cyan-700">Sisa tagihan</dt>
                                    <dd class="mt-1 font-semibold text-cyan-950">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</dd>
                                </div>
                            </dl>
                        </section>

                        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h3 class="text-base font-semibold text-slate-950">Tahap Pendaftaran</h3>
                            <dl class="mt-4 space-y-3 text-sm">
                                <div>
                                    <dt class="font-medium text-slate-500">Tahap saat ini</dt>
                                    <dd class="mt-1 font-semibold text-slate-950">{{ $registrationService->statusLabel($registration->status, $registration->setting) }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-slate-500">Terakhir diperbarui</dt>
                                    <dd class="mt-1 text-slate-800">{{ $registration->reviewed_at?->format('d M Y H:i') ?? $registration->updated_at?->format('d M Y H:i') ?? '-' }}</dd>
                                </div>
                            </dl>
                        </section>

                        @if ($reRegistrationSummary && ($reRegistrationSummary['should_render'] ?? false))
                            @php
                                $reRegistrationComponents = collect($reRegistrationSummary['components'] ?? []);
                                $missingReRegistrationItems = collect($reRegistrationSummary['missing_items'] ?? []);
                            @endphp
                            <section class="rounded-3xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-emerald-950">Daftar Ulang</h3>
                                        <p class="mt-1 text-sm leading-6 text-emerald-800">{{ $reRegistrationSummary['description'] }}</p>
                                    </div>
                                    <span class="inline-flex w-fit rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-emerald-900">
                                        {{ $reRegistrationSummary['state_label'] }}
                                    </span>
                                </div>

                                <dl class="mt-4 grid gap-3 text-sm">
                                    <div class="rounded-xl bg-white/75 px-4 py-3">
                                        <dt class="font-medium text-emerald-700">Perkiraan tagihan daftar ulang</dt>
                                        <dd class="mt-1 text-lg font-semibold text-emerald-950">Rp {{ number_format((int) ($reRegistrationSummary['total_amount'] ?? 0), 0, ',', '.') }}</dd>
                                        <p class="mt-1 text-xs text-emerald-700">{{ $reRegistrationSummary['major_name'] }}</p>
                                    </div>
                                </dl>

                                <div class="mt-4 space-y-2 text-sm">
                                    <div class="font-semibold text-emerald-950">Komposisi biaya</div>
                                    @forelse ($reRegistrationComponents as $component)
                                        <div class="rounded-xl border border-emerald-100 bg-white px-3 py-2">
                                            <div class="flex items-start justify-between gap-3">
                                                <div>
                                                    <div class="font-medium text-slate-900">{{ $component['label'] ?? 'Biaya Daftar Ulang' }}</div>
                                                    @if (filled($component['description'] ?? null))
                                                        <div class="mt-0.5 text-xs text-slate-500">{{ $component['description'] }}</div>
                                                    @endif
                                                </div>
                                                <div class="shrink-0 font-semibold text-slate-900">Rp {{ number_format((int) ($component['amount'] ?? 0), 0, ',', '.') }}</div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-emerald-800">Biaya daftar ulang belum dikonfigurasi oleh panitia.</p>
                                    @endforelse
                                </div>

                                <div class="mt-4 rounded-xl border border-emerald-100 bg-white px-4 py-3 text-sm">
                                    <div class="font-semibold text-slate-900">Kelengkapan data wajib</div>
                                    <p class="mt-1 text-slate-600">
                                        {{ (int) ($reRegistrationSummary['completed_count'] ?? 0) }} dari {{ (int) ($reRegistrationSummary['total_required'] ?? 0) }} data wajib sudah lengkap.
                                    </p>
                                    @if ($missingReRegistrationItems->isNotEmpty())
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            @foreach ($missingReRegistrationItems->take(6) as $item)
                                                <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">{{ $item['label'] }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                @if (filled($reRegistrationSummary['contact_name'] ?? null) || filled($reRegistrationSummary['contact_phone'] ?? null))
                                    <p class="mt-4 text-sm text-emerald-800">
                                        Hubungi {{ $reRegistrationSummary['contact_name'] ?: 'panitia PPDB' }}{{ filled($reRegistrationSummary['contact_phone'] ?? null) ? ' di '.$reRegistrationSummary['contact_phone'] : '' }} untuk instruksi pembayaran dan verifikasi daftar ulang.
                                    </p>
                                @endif
                            </section>
                        @endif
                    </aside>
                </section>
            @endif
        </main>
    </body>
</html>
