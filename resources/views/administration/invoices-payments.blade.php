<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Laporan Pembayaran</h2>
            <p class="mt-1 text-sm text-slate-500">Rekam pembayaran yang sudah masuk dari seluruh tagihan.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:administration.invoice-payments-index />
        </div>
    </div>
</x-app-layout>
