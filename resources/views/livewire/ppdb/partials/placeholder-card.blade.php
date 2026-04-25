@props([
    'title',
    'description',
])

<section class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm">
    <div class="mx-auto max-w-2xl">
        <div class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-slate-600">
            Segera Dilanjutkan
        </div>
        <h3 class="mt-4 text-2xl font-semibold text-slate-900">{{ $title }}</h3>
        <p class="mt-3 text-sm leading-6 text-slate-600">{{ $description }}</p>
    </div>
</section>
