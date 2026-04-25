<div class="space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-[linear-gradient(135deg,_rgba(255,255,255,1),_rgba(240,253,244,0.95))] p-6 shadow-sm">
        <div class="max-w-3xl">
            <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                Master Data Siswa
            </div>
            <h3 class="mt-4 text-2xl font-semibold text-slate-900">{{ $this->pageHeading() }}</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $this->pageDescription() }}</p>
        </div>
    </section>

    <section class="relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <x-admin.loading-overlay
            target="save"
            :message="$isEditing ? 'Menyimpan perubahan data siswa...' : 'Menyimpan data siswa baru...'"
        />

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Ada data yang perlu diperbaiki.</p>
                <ul class="mt-2 space-y-1 text-rose-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form wire:submit="save" @class(['space-y-6', 'mt-6' => $errors->any()])>
            @include('livewire.students.partials.form-fields')

            <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                Jika siswa ini memerlukan akun login, data aksesnya tetap dikelola dari modul <span class="font-semibold">Sistem → Pengguna</span>. Halaman ini fokus pada master data siswa dan relasi orang tua.
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                <a
                    href="{{ route('students.index') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    Kembali ke Daftar
                </a>

                <x-admin.loading-button target="save" :loading="$isEditing ? 'Menyimpan perubahan...' : 'Menyimpan data siswa...'">
                    {{ $isEditing ? 'Simpan Perubahan' : 'Simpan Data Siswa' }}
                </x-admin.loading-button>
            </div>
        </form>
    </section>
</div>
