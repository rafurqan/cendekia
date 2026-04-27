<div class="space-y-6">
    @if (session('status'))
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900 shadow-sm">
            {{ session('status') }}
        </section>
    @endif

    @if ($bannerMessage !== '')
        <section class="rounded-2xl border px-5 py-4 text-sm shadow-sm {{ $bannerStyle === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $bannerMessage }}
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-[linear-gradient(135deg,_rgba(255,255,255,1),_rgba(240,253,244,0.92))] p-6 shadow-sm">
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_260px] lg:items-start">
            <div>
                <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">
                    {{ $currentSection['group'] }}
                </div>
                <h3 class="mt-4 text-2xl font-semibold text-slate-900">{{ $this->pageHeading() }}</h3>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">{{ $this->pageDescription() }}</p>

                @if ($isEditing && $recordLabel)
                    <div class="mt-5 rounded-2xl border border-slate-200 bg-white px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">{{ $recordLabel }}</p>
                        @if ($recordMeta !== '')
                            <p class="mt-1 text-sm text-slate-500">{{ $recordMeta }}</p>
                        @endif
                    </div>
                @endif
            </div>

            <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Aturan Hapus</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900">
                        {{ $deletePolicy === 'archive_only' ? 'Nonaktifkan, jangan hapus langsung' : 'Boleh hapus jika belum dipakai' }}
                    </p>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ $deletePolicy === 'archive_only' ? 'Section ini menjaga histori existing, jadi perubahan aman dilakukan lewat status aktif/nonaktif.' : 'Hapus permanen tetap dilakukan dari halaman daftar agar pemakaian record bisa dicek lebih dulu.' }}
                    </p>
                </div>

                <a
                    href="{{ $indexUrl }}"
                    wire:navigate
                    class="inline-flex w-full items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-emerald-200 hover:text-emerald-700"
                >
                    Kembali ke Daftar
                </a>
            </div>
        </div>

        <div class="mt-6 grid gap-3 md:grid-cols-3">
            @foreach ($this->flowSteps() as $step)
                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">{{ $this->flowTitle() }}</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900">{{ $step['title'] }}</p>
                    <p class="mt-1 text-sm leading-6 text-slate-500">{{ $step['description'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <x-admin.loading-overlay target="save" :message="$this->loadingMessage()" />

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
            <div class="grid gap-5 md:grid-cols-2">
                @foreach ($currentSection['fields'] as $field)
                    @php
                        $isTextarea = $field['type'] === 'textarea';
                        $isCheckbox = $field['type'] === 'checkbox';
                    @endphp

                    <div @class(['md:col-span-2' => $isTextarea || $isCheckbox])>
                        @if ($isCheckbox)
                            <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                <input
                                    type="checkbox"
                                    wire:model="form.{{ $field['name'] }}"
                                    class="mt-1 rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                                >
                                <span>
                                    <span class="block text-sm font-medium text-slate-900">{{ $field['label'] }}</span>
                                    <span class="mt-1 block text-xs text-slate-500">Nonaktifkan jika item tidak boleh dipakai lagi untuk input baru.</span>
                                </span>
                            </label>
                        @elseif ($isTextarea)
                            <label for="field-{{ $field['name'] }}" class="mb-2 block text-sm font-medium text-slate-700">
                                {{ $field['label'] }}@if ($field['required'] ?? false) * @endif
                            </label>
                            <textarea
                                id="field-{{ $field['name'] }}"
                                wire:model="form.{{ $field['name'] }}"
                                rows="5"
                                placeholder="{{ $field['placeholder'] ?? '' }}"
                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            ></textarea>
                        @elseif ($field['type'] === 'select')
                            <label for="field-{{ $field['name'] }}" class="mb-2 block text-sm font-medium text-slate-700">
                                {{ $field['label'] }}@if ($field['required'] ?? false) * @endif
                            </label>
                            <select
                                id="field-{{ $field['name'] }}"
                                wire:model.live="form.{{ $field['name'] }}"
                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                @foreach (($fieldOptions[$field['name']] ?? collect()) as $option)
                                    <option value="{{ $option->id }}">
                                        {{ $option->name ?? $option->title ?? $option->code ?? $option->id }}{{ ! $option->is_active ? ' (nonaktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <label for="field-{{ $field['name'] }}" class="mb-2 block text-sm font-medium text-slate-700">
                                {{ $field['label'] }}@if ($field['required'] ?? false) * @endif
                            </label>
                            <input
                                id="field-{{ $field['name'] }}"
                                type="{{ $field['type'] === 'number' ? 'number' : $field['type'] }}"
                                @if (isset($field['min'])) min="{{ $field['min'] }}" @endif
                                wire:model="form.{{ $field['name'] }}"
                                placeholder="{{ $field['placeholder'] ?? '' }}"
                                class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                        @endif

                        @error('form.'.$field['name'])
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                Penghapusan record tetap dilakukan dari halaman daftar lewat popup konfirmasi agar sistem bisa menampilkan pemakaian existing sebelum tindakan permanen dijalankan.
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                <a
                    href="{{ $indexUrl }}"
                    wire:navigate
                    class="inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    Kembali ke Daftar
                </a>

                <x-admin.loading-button target="save" :loading="$this->submitLoadingLabel()">
                    {{ $this->submitLabel() }}
                </x-admin.loading-button>
            </div>
        </form>
    </section>
</div>
