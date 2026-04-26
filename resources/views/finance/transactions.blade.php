<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Transaksi Keuangan</h2>
                <p class="mt-1 text-sm text-slate-500">Catat pemasukan, pengeluaran, dan lihat jurnal kas sekolah.</p>
            </div>

            <span class="inline-flex w-fit rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                Jurnal aktif
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:finance.transactions-index />
        </div>
    </div>
</x-app-layout>
