<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Pendaftaran PPDB {{ $institution->name }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php
        $mediaDisk = (string) config('cendekia.storage.media_disk', 'public');
        $logoUrl = filled($setting->logo_path) ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($setting->logo_path) : null;
        $formStepCount = count($formSections);
    @endphp
    <body class="min-h-screen bg-[linear-gradient(180deg,_#f8fdff_0%,_#eff7fb_36%,_#f8fcff_100%)] font-sans text-slate-900 antialiased">
        <div class="relative overflow-hidden">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[26rem] bg-[radial-gradient(circle_at_top_left,_rgba(14,116,144,0.22),_transparent_28%),radial-gradient(circle_at_top_right,_rgba(15,23,42,0.18),_transparent_24%),linear-gradient(135deg,_#0f2744_0%,_#124167_48%,_#0f7c96_100%)]"></div>

            <header class="relative z-10">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <div class="flex flex-col gap-4 rounded-[2rem] border border-white/15 bg-white/10 px-5 py-4 backdrop-blur md:flex-row md:items-center md:justify-between">
                        <div class="flex items-center gap-4">
                            <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl border border-white/20 bg-white/90 shadow-lg shadow-slate-900/10">
                                @if ($logoUrl)
                                    <img src="{{ $logoUrl }}" alt="Logo {{ $institution->name }}" class="h-full w-full object-cover">
                                @else
                                    <span class="text-sm font-semibold tracking-[0.22em] text-slate-900">{{ str($institution->name)->substr(0, 2)->upper() }}</span>
                                @endif
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-100">Form Pendaftaran PPDB</p>
                                <h1 class="mt-1 text-2xl font-semibold text-white">{{ $institution->name }}</h1>
                                <p class="mt-1 text-sm text-slate-100">{{ $setting->academicYear?->name ?? 'Tahun ajaran aktif' }}</p>
                            </div>
                        </div>

                        <a href="{{ route('ppdb.public.show', $institution->code) }}" class="inline-flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                            Kembali ke Website PPDB
                        </a>
                    </div>
                </div>
            </header>

            <main class="relative z-10 mx-auto max-w-7xl px-4 pb-16 pt-6 sm:px-6 lg:px-8">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <section class="rounded-[2rem] border border-slate-200 bg-white shadow-lg shadow-sky-900/5">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <h2 class="text-2xl font-semibold text-slate-900">Isi Form Pendaftaran</h2>
                            <p class="mt-2 text-sm leading-6 text-slate-500">Lengkapi data pendaftaran secara bertahap. Pastikan informasi yang diisi sesuai dokumen resmi dan nomor kontak yang aktif.</p>
                        </div>

                        <div class="px-6 py-6">
                            @if (session('ppdb_registration_success'))
                                <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                                    <div class="font-semibold">Pendaftaran berhasil dikirim.</div>
                                    <div class="mt-1">Nomor pendaftaran: <span class="font-semibold">{{ data_get(session('ppdb_registration_success'), 'registration_number') }}</span></div>
                                    <div class="mt-1">Nama pendaftar: {{ data_get(session('ppdb_registration_success'), 'applicant_name') }}</div>
                                </div>
                            @endif

                            @if ($errors->has('registration'))
                                <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                                    {{ $errors->first('registration') }}
                                </div>
                            @endif

                            @if (! $isRegistrationOpen)
                                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                                    Status PPDB untuk instansi ini belum aktif. Form pendaftaran belum dapat dikirim.
                                </div>
                            @endif

                            <form action="{{ route('ppdb.public.register.store', $institution->code) }}" method="POST" enctype="multipart/form-data" class="mt-6 space-y-8" data-ppdb-wizard-form>
                                @csrf
                                <div class="hidden" aria-hidden="true">
                                    <label for="company-website">Company website</label>
                                    <input id="company-website" type="text" name="company_website" value="" tabindex="-1" autocomplete="off">
                                </div>

                                <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
                                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700">Langkah <span data-current-step>1</span> dari {{ $formStepCount }}</p>
                                            <h3 class="mt-1 text-lg font-semibold text-slate-900" data-current-step-title>{{ $formSections[0]['title'] ?? 'Pendaftaran' }}</h3>
                                        </div>
                                        <div class="rounded-full bg-white px-3 py-1.5 text-sm font-medium text-slate-600 shadow-sm">
                                            <span data-completed-step>0</span> selesai
                                        </div>
                                    </div>

                                    <ol class="mt-4 grid gap-2 md:grid-cols-2 xl:grid-cols-3" data-wizard-steps>
                                        @foreach ($formSections as $stepIndex => $section)
                                            <li>
                                                <button
                                                    type="button"
                                                    class="flex w-full items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-3 text-left text-sm transition hover:border-emerald-300"
                                                    data-wizard-step-button
                                                    data-step-index="{{ $stepIndex }}"
                                                >
                                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600" data-step-number>{{ $stepIndex + 1 }}</span>
                                                    <span class="min-w-0">
                                                        <span class="block truncate font-semibold text-slate-800">{{ $section['title'] }}</span>
                                                        <span class="block text-xs text-slate-500">Langkah {{ $stepIndex + 1 }}</span>
                                                    </span>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>

                                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 hidden" data-step-error>
                                    Lengkapi field wajib pada langkah ini sebelum melanjutkan.
                                </div>

                                @foreach ($formSections as $stepIndex => $section)
                                    <section class="rounded-2xl border border-slate-200" data-wizard-panel data-step-index="{{ $stepIndex }}" data-step-title="{{ $section['title'] }}">
                                        <div class="border-b border-slate-200 px-5 py-4">
                                            <h3 class="text-lg font-semibold text-slate-900">{{ $section['title'] }}</h3>
                                            @if (filled($section['description'] ?? null))
                                                <p class="mt-1 text-sm text-slate-500">{{ $section['description'] }}</p>
                                            @endif
                                        </div>

                                        <div class="grid gap-5 px-5 py-5 lg:grid-cols-2">
                                            @foreach ($section['fields'] as $field)
                                                @php
                                                    $fieldOldValue = old('values.'.$field['key'], $field['key'] === 'filled_by' ? 'self' : '');
                                                    $isConditionallyVisible = is_array($field['visibility_when'] ?? null);
                                                    $isConditionallyRequired = is_array($field['required_when'] ?? null);
                                                @endphp
                                                <div
                                                    class="{{ in_array($field['input_type'], ['textarea'], true) ? 'lg:col-span-2' : '' }}"
                                                    data-field-wrapper
                                                    @if ($isConditionallyVisible)
                                                        data-visible-when-field="{{ $field['visibility_when']['field'] }}"
                                                        data-visible-when-value="{{ $field['visibility_when']['value'] }}"
                                                    @endif
                                                >
                                                    <label for="field-{{ $field['key'] }}" class="mb-2 block text-sm font-medium text-slate-700">
                                                        {{ $field['label'] }}
                                                        @if ($field['required'] || $isConditionallyRequired)
                                                            <span class="text-rose-500">*</span>
                                                        @endif
                                                    </label>

                                                    @if ($field['input_type'] === 'textarea')
                                                        <textarea
                                                            id="field-{{ $field['key'] }}"
                                                            name="values[{{ $field['key'] }}]"
                                                            rows="4"
                                                            data-field-key="{{ $field['key'] }}"
                                                            data-required="{{ $field['required'] ? 'true' : 'false' }}"
                                                            @if ($isConditionallyRequired)
                                                                data-required-when-field="{{ $field['required_when']['field'] }}"
                                                                data-required-when-value="{{ $field['required_when']['value'] }}"
                                                            @endif
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >{{ $fieldOldValue }}</textarea>
                                                    @elseif ($field['input_type'] === 'select')
                                                        <select
                                                            id="field-{{ $field['key'] }}"
                                                            name="values[{{ $field['key'] }}]"
                                                            data-field-key="{{ $field['key'] }}"
                                                            data-required="{{ $field['required'] ? 'true' : 'false' }}"
                                                            @if ($isConditionallyRequired)
                                                                data-required-when-field="{{ $field['required_when']['field'] }}"
                                                                data-required-when-value="{{ $field['required_when']['value'] }}"
                                                            @endif
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >
                                                            <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                                            @foreach ($field['options'] as $option)
                                                                <option value="{{ $option['value'] }}" @selected($fieldOldValue == $option['value'])>{{ $option['label'] }}</option>
                                                            @endforeach
                                                        </select>
                                                    @elseif ($field['input_type'] === 'region_select')
                                                        <select
                                                            id="field-{{ $field['key'] }}"
                                                            name="values[{{ $field['key'] }}]"
                                                            data-field-key="{{ $field['key'] }}"
                                                            data-region-select="{{ $field['region_level'] ?? '' }}"
                                                            data-old-value="{{ $fieldOldValue }}"
                                                            data-required="{{ $field['required'] ? 'true' : 'false' }}"
                                                            @if ($isConditionallyRequired)
                                                                data-required-when-field="{{ $field['required_when']['field'] }}"
                                                                data-required-when-value="{{ $field['required_when']['value'] }}"
                                                            @endif
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >
                                                            <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                                            @if (filled($fieldOldValue))
                                                                <option value="{{ $fieldOldValue }}" selected>{{ $fieldOldValue }}</option>
                                                            @endif
                                                        </select>
                                                    @elseif ($field['input_type'] === 'file')
                                                        <input
                                                            id="field-{{ $field['key'] }}"
                                                            type="file"
                                                            name="uploads[{{ $field['key'] }}]"
                                                            data-field-key="{{ $field['key'] }}"
                                                            data-required="{{ $field['required'] ? 'true' : 'false' }}"
                                                            @if ($isConditionallyRequired)
                                                                data-required-when-field="{{ $field['required_when']['field'] }}"
                                                                data-required-when-value="{{ $field['required_when']['value'] }}"
                                                            @endif
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >
                                                    @elseif ($field['input_type'] === 'money')
                                                        <input
                                                            id="field-{{ $field['key'] }}"
                                                            type="text"
                                                            inputmode="numeric"
                                                            name="values[{{ $field['key'] }}]"
                                                            value="{{ $fieldOldValue }}"
                                                            placeholder="Rp 0"
                                                            data-field-key="{{ $field['key'] }}"
                                                            data-required="{{ $field['required'] ? 'true' : 'false' }}"
                                                            @if ($isConditionallyRequired)
                                                                data-required-when-field="{{ $field['required_when']['field'] }}"
                                                                data-required-when-value="{{ $field['required_when']['value'] }}"
                                                            @endif
                                                            data-currency-input="rupiah"
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >
                                                    @else
                                                        <input
                                                            id="field-{{ $field['key'] }}"
                                                            type="{{ $field['input_type'] }}"
                                                            name="values[{{ $field['key'] }}]"
                                                            value="{{ $fieldOldValue }}"
                                                            data-field-key="{{ $field['key'] }}"
                                                            data-required="{{ $field['required'] ? 'true' : 'false' }}"
                                                            @if ($isConditionallyRequired)
                                                                data-required-when-field="{{ $field['required_when']['field'] }}"
                                                                data-required-when-value="{{ $field['required_when']['value'] }}"
                                                            @endif
                                                            class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >
                                                    @endif

                                                    @error('values.'.$field['key'])
                                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                                    @enderror

                                                    @error('uploads.'.$field['key'])
                                                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                            @endforeach
                                        </div>
                                    </section>
                                @endforeach

                                <div class="flex flex-col gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between" data-wizard-navigation>
                                    <p class="text-sm text-slate-500">Periksa kembali data sebelum mengirim pendaftaran.</p>

                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                        <button
                                            type="button"
                                            class="hidden items-center justify-center rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                                            data-prev-step
                                        >
                                            Sebelumnya
                                        </button>
                                        <button
                                            type="button"
                                            class="hidden items-center justify-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:bg-slate-300"
                                            data-next-step
                                        >
                                            Lanjutkan
                                        </button>
                                        <button
                                            type="submit"
                                            @disabled(! $isRegistrationOpen)
                                            class="inline-flex items-center justify-center rounded-2xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-900/10 transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:bg-slate-300"
                                            data-submit-button
                                        >
                                            Kirim Pendaftaran
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>

                    <aside class="space-y-6">
                        <section class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-lg shadow-sky-900/5">
                            <h3 class="text-lg font-semibold text-slate-900">Ringkasan Instansi</h3>
                            <dl class="mt-5 space-y-4 text-sm">
                                <div>
                                    <dt class="font-semibold text-slate-500">Instansi</dt>
                                    <dd class="mt-1 text-slate-900">{{ $institution->name }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Tahun Ajaran</dt>
                                    <dd class="mt-1 text-slate-900">{{ $setting->academicYear?->name ?? 'Belum dipilih' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">PIC Pendaftaran</dt>
                                    <dd class="mt-1 text-slate-900">{{ $setting->registration_contact_name ?: 'Panitia PPDB' }}</dd>
                                    <dd class="text-slate-600">{{ $setting->registration_contact_phone ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Email</dt>
                                    <dd class="mt-1 text-slate-900">{{ $setting->school_email ?: '-' }}</dd>
                                </div>
                            </dl>
                        </section>

                        <section class="rounded-[2rem] border border-emerald-200 bg-emerald-50 p-6 shadow-sm">
                            <h3 class="text-lg font-semibold text-emerald-900">Ringkasan Biaya PPDB</h3>
                            <dl class="mt-4 space-y-3 text-sm">
                                <div>
                                    <dt class="font-semibold text-emerald-700">Gelombang aktif</dt>
                                    <dd class="mt-1 text-emerald-900">{{ data_get($paymentPreview, 'schedule_name', '-') }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-emerald-700">Jenis biaya</dt>
                                    <dd class="mt-1 text-emerald-900">{{ data_get($paymentPreview, 'billing_type_name', 'Biaya Pendaftaran') }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-emerald-700">Nominal</dt>
                                    <dd class="mt-1 text-emerald-900">Rp {{ number_format((int) data_get($paymentPreview, 'amount', 0)) }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-emerald-700">Minimum pembayaran</dt>
                                    <dd class="mt-1 text-emerald-900">Rp {{ number_format((int) data_get($paymentPreview, 'minimum_payment', 0)) }}</dd>
                                </div>
                                @if (filled(data_get($paymentPreview, 'notes')))
                                    <div>
                                        <dt class="font-semibold text-emerald-700">Catatan</dt>
                                        <dd class="mt-1 text-emerald-900">{{ data_get($paymentPreview, 'notes') }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </section>

                        <section class="rounded-[2rem] border border-cyan-200 bg-cyan-50 p-6 shadow-sm">
                            <h3 class="text-lg font-semibold text-cyan-900">Catatan</h3>
                            <p class="mt-3 text-sm leading-6 text-cyan-800">Siapkan dokumen identitas, nomor kontak aktif, dan berkas pendukung sebelum mengirim pendaftaran.</p>
                        </section>
                    </aside>
                </div>
            </main>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const formatter = new Intl.NumberFormat('id-ID');
                const formatCurrencyInput = (input) => {
                    const digits = input.value.replace(/\D/g, '');
                    input.value = digits === '' ? '' : `Rp ${formatter.format(Number(digits))}`;
                };

                document.querySelectorAll('[data-currency-input="rupiah"]').forEach((input) => {
                    formatCurrencyInput(input);
                    input.addEventListener('input', () => formatCurrencyInput(input));
                });

                const form = document.querySelector('[data-ppdb-wizard-form]');

                if (!form) {
                    return;
                }

                const panels = Array.from(form.querySelectorAll('[data-wizard-panel]'));
                const stepButtons = Array.from(form.querySelectorAll('[data-wizard-step-button]'));
                const prevButton = form.querySelector('[data-prev-step]');
                const nextButton = form.querySelector('[data-next-step]');
                const submitButton = form.querySelector('[data-submit-button]');
                const currentStepText = form.querySelector('[data-current-step]');
                const completedStepText = form.querySelector('[data-completed-step]');
                const currentStepTitle = form.querySelector('[data-current-step-title]');
                const stepError = form.querySelector('[data-step-error]');
                let activeStep = 0;

                const fieldValue = (key) => {
                    const control = form.querySelector(`[data-field-key="${key}"]`);

                    return control ? control.value : '';
                };

                const updateConditionalFields = () => {
                    form.querySelectorAll('[data-field-wrapper]').forEach((wrapper) => {
                        const field = wrapper.dataset.visibleWhenField;
                        const value = wrapper.dataset.visibleWhenValue;
                        const shouldShow = !field || fieldValue(field) === value;

                        wrapper.classList.toggle('hidden', !shouldShow);
                        wrapper.querySelectorAll('input, select, textarea').forEach((control) => {
                            control.disabled = !shouldShow;
                        });
                    });
                };

                const controlIsRequired = (control) => {
                    if (control.dataset.required === 'true') {
                        return true;
                    }

                    const field = control.dataset.requiredWhenField;
                    const value = control.dataset.requiredWhenValue;

                    return field && fieldValue(field) === value;
                };

                const controlIsFilled = (control) => {
                    if (control.type === 'file') {
                        return control.files.length > 0;
                    }

                    return control.value.trim() !== '';
                };

                const clearStepError = () => {
                    stepError?.classList.add('hidden');
                    form.querySelectorAll('.border-rose-400').forEach((control) => {
                        control.classList.remove('border-rose-400');
                    });
                };

                const validateCurrentPanel = () => {
                    clearStepError();
                    const panel = panels[activeStep];
                    const controls = Array.from(panel.querySelectorAll('[data-field-key]'))
                        .filter((control) => !control.disabled && controlIsRequired(control));
                    const firstEmpty = controls.find((control) => !controlIsFilled(control));

                    if (!firstEmpty) {
                        return true;
                    }

                    firstEmpty.classList.add('border-rose-400');
                    stepError?.classList.remove('hidden');
                    firstEmpty.focus({ preventScroll: true });
                    firstEmpty.scrollIntoView({ behavior: 'smooth', block: 'center' });

                    return false;
                };

                const showStep = (nextStep) => {
                    activeStep = Math.max(0, Math.min(nextStep, panels.length - 1));
                    clearStepError();
                    updateConditionalFields();

                    panels.forEach((panel, index) => {
                        panel.classList.toggle('hidden', index !== activeStep);
                    });

                    stepButtons.forEach((button, index) => {
                        const number = button.querySelector('[data-step-number]');
                        const isActive = index === activeStep;
                        const isDone = index < activeStep;

                        button.classList.toggle('border-emerald-300', isActive || isDone);
                        button.classList.toggle('bg-emerald-50', isActive);
                        button.classList.toggle('bg-white', !isActive);
                        number?.classList.toggle('bg-emerald-700', isActive || isDone);
                        number?.classList.toggle('text-white', isActive || isDone);
                        number?.classList.toggle('bg-slate-100', !(isActive || isDone));
                        number?.classList.toggle('text-slate-600', !(isActive || isDone));
                    });

                    if (currentStepText) {
                        currentStepText.textContent = String(activeStep + 1);
                    }

                    if (completedStepText) {
                        completedStepText.textContent = String(activeStep);
                    }

                    if (currentStepTitle) {
                        currentStepTitle.textContent = panels[activeStep]?.dataset.stepTitle || 'Pendaftaran';
                    }

                    if (prevButton) {
                        prevButton.classList.remove('hidden');
                        prevButton.classList.add('inline-flex');
                        prevButton.disabled = activeStep === 0;
                    }

                    nextButton?.classList.toggle('hidden', activeStep === panels.length - 1);
                    nextButton?.classList.toggle('inline-flex', activeStep !== panels.length - 1);
                    submitButton?.classList.toggle('hidden', activeStep !== panels.length - 1);
                };

                form.addEventListener('change', (event) => {
                    if (event.target instanceof HTMLInputElement || event.target instanceof HTMLSelectElement || event.target instanceof HTMLTextAreaElement) {
                        updateConditionalFields();
                    }
                });

                nextButton?.addEventListener('click', () => {
                    if (validateCurrentPanel()) {
                        showStep(activeStep + 1);
                    }
                });

                prevButton?.addEventListener('click', () => showStep(activeStep - 1));

                stepButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        const targetStep = Number(button.dataset.stepIndex || '0');

                        if (targetStep <= activeStep) {
                            showStep(targetStep);

                            return;
                        }

                        if (targetStep === activeStep + 1 && validateCurrentPanel()) {
                            showStep(targetStep);
                        }
                    });
                });

                const regionSelects = {
                    province: form.querySelector('[data-region-select="province"]'),
                    regency: form.querySelector('[data-region-select="regency"]'),
                    district: form.querySelector('[data-region-select="district"]'),
                    village: form.querySelector('[data-region-select="village"]'),
                };
                const regionBaseUrl = 'https://emsifa.github.io/api-wilayah-indonesia/api';

                const setRegionOptions = (select, items, placeholder) => {
                    if (!select) {
                        return;
                    }

                    const previousValue = select.dataset.oldValue || select.value;
                    select.innerHTML = '';
                    select.append(new Option(placeholder, ''));

                    items.forEach((item) => {
                        const option = new Option(item.name, item.name);
                        option.dataset.regionId = item.id;
                        select.append(option);
                    });

                    if (previousValue) {
                        select.value = previousValue;
                    }
                };

                const resetRegionChildren = (...levels) => {
                    levels.forEach((level) => {
                        const select = regionSelects[level];

                        if (select) {
                            setRegionOptions(select, [], `Pilih ${select.closest('[data-field-wrapper]')?.querySelector('label')?.textContent.trim().replace('*', '').trim().toLowerCase() || 'wilayah'}`);
                        }
                    });
                };

                const selectedRegionId = (select) => select?.selectedOptions?.[0]?.dataset.regionId || '';

                const loadRegionOptions = async (level, endpoint, placeholder) => {
                    const select = regionSelects[level];

                    if (!select) {
                        return;
                    }

                    select.disabled = true;

                    try {
                        const response = await fetch(`${regionBaseUrl}/${endpoint}`, {
                            headers: { Accept: 'application/json' },
                        });

                        if (!response.ok) {
                            throw new Error('Wilayah tidak tersedia');
                        }

                        setRegionOptions(select, await response.json(), placeholder);
                    } catch (error) {
                        setRegionOptions(select, [], placeholder);
                    } finally {
                        select.disabled = select.closest('[data-field-wrapper]')?.classList.contains('hidden') || false;
                    }
                };

                if (regionSelects.province) {
                    loadRegionOptions('province', 'provinces.json', 'Pilih provinsi');

                    regionSelects.province.addEventListener('change', () => {
                        resetRegionChildren('regency', 'district', 'village');
                        const provinceId = selectedRegionId(regionSelects.province);

                        if (provinceId) {
                            loadRegionOptions('regency', `regencies/${provinceId}.json`, 'Pilih kabupaten/kota');
                        }
                    });

                    regionSelects.regency?.addEventListener('change', () => {
                        resetRegionChildren('district', 'village');
                        const regencyId = selectedRegionId(regionSelects.regency);

                        if (regencyId) {
                            loadRegionOptions('district', `districts/${regencyId}.json`, 'Pilih kecamatan');
                        }
                    });

                    regionSelects.district?.addEventListener('change', () => {
                        resetRegionChildren('village');
                        const districtId = selectedRegionId(regionSelects.district);

                        if (districtId) {
                            loadRegionOptions('village', `villages/${districtId}.json`, 'Pilih kelurahan/desa');
                        }
                    });
                }

                showStep(0);
            });
        </script>
    </body>
</html>
