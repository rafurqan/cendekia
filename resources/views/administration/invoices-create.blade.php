<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Buat/Import Tagihan</h2>
            <p class="mt-1 text-sm text-slate-500">Buat draft tagihan baru sebelum diproses ke pembayaran.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:administration.invoice-create-index />
        </div>
    </div>
</x-app-layout>
