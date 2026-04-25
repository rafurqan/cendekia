<div
    x-data="{ active: false, message: 'Sedang memproses formulir. Mohon tunggu...' }"
    x-on:cendekia:global-form-lock.window="
        active = true;
        message = $event.detail?.message || 'Sedang memproses formulir. Mohon tunggu...';
    "
    x-on:cendekia:global-form-unlock.window="active = false"
    x-show="active"
    x-cloak
    class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/30 p-6 backdrop-blur-sm"
    aria-live="assertive"
    aria-busy="true"
>
    <div class="w-full max-w-md rounded-[2rem] border border-slate-200 bg-white px-6 py-7 text-center shadow-2xl">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
            <svg class="h-8 w-8 animate-spin" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-100" fill="currentColor" d="M22 12a10 10 0 0 0-10-10v3a7 7 0 0 1 7 7h3Z"></path>
            </svg>
        </div>

        <h2 class="mt-5 text-lg font-semibold text-slate-900">Form Sedang Diproses</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600" x-text="message"></p>
        <p class="mt-4 text-xs leading-5 text-slate-500">
            Mohon tunggu sampai proses selesai. Untuk menjaga konsistensi data, interaksi lain sementara dikunci.
        </p>
    </div>
</div>
