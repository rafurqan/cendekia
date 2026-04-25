<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Data Tagihan</h2>
            <p class="mt-1 text-sm text-slate-500">Daftar utama tagihan dan aksi pembayaran cepat.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:administration.invoices-index />
        </div>
    </div>
</x-app-layout>
