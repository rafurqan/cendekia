<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-900">
                Pembayaran PPDB
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Catat pembayaran pendaftaran, lihat histori, batalkan salah input, dan sinkronkan jurnal finance.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:ppdb.payments-index />
        </div>
    </div>
</x-app-layout>
