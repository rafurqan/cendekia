<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-900">
                Pembayaran PPDB
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Modul biaya pendaftaran, verifikasi pembayaran, dan integrasi kanal pembayaran akan disiapkan setelah alur web PPDB final.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <section class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                <div class="max-w-2xl">
                    <div class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-amber-700">
                        Tahap Berikutnya
                    </div>
                    <h3 class="mt-4 text-2xl font-semibold text-slate-900">Flow pembayaran PPDB belum diaktifkan pada iterasi ini.</h3>
                    <p class="mt-3 text-sm leading-6 text-slate-600">
                        Menu pembayaran sudah disiapkan sebagai jalur lanjutan. Setelah pengaturan web stabil, kita bisa lanjut menautkan gelombang, biaya daftar, publish invoice, dan status pelunasan pendaftar.
                    </p>

                    <a
                        href="{{ route('ppdb.web-settings') }}"
                        wire:navigate
                        class="mt-6 inline-flex items-center justify-center rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-emerald-200 hover:text-emerald-700"
                    >
                        Kembali ke Pengaturan Web
                    </a>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
