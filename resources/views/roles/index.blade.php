<x-app-layout>
    <x-slot name="header">
        <div class="space-y-1">
            <h2 class="text-xl font-semibold leading-tight text-slate-900">
                {{ __('Manajemen Role') }}
            </h2>
            <p class="text-sm text-slate-500">
                {{ __('Atur role yang akan dipakai oleh user dan modul-modul berikutnya.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:roles.index />
        </div>
    </div>
</x-app-layout>
