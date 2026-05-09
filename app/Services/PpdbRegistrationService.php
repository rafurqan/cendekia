<?php

namespace App\Services;

use App\Enums\Gender;
use App\Enums\UserStatus;
use App\Events\ActivityOccurred;
use App\Models\Classroom;
use App\Models\EducationLevel;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\MemberCard;
use App\Models\Occupation;
use App\Models\PpdbRegistration;
use App\Models\PpdbRegistrationPayment;
use App\Models\PpdbWebSetting;
use App\Models\Student;
use App\Support\Ppdb\PpdbFormOptionCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PpdbRegistrationService
{
    /**
     * @return array<string, string>
     */
    public function statusOptions(): array
    {
        return [
            'new' => 'Baru',
            'needs_revision' => 'Perlu Dilengkapi',
            'verified' => 'Diverifikasi',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
            'withdrawn' => 'Mundur',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function terminalStatusOptions(): array
    {
        return [
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
            'withdrawn' => 'Mundur',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function managementStatusOptions(): array
    {
        $options = [];

        PpdbWebSetting::query()
            ->get(['homepage_steps', 'custom_statuses'])
            ->each(function (PpdbWebSetting $setting) use (&$options): void {
                foreach ($this->customWorkflowStatusOptions($setting) as $value => $label) {
                    $options[$value] ??= $label;
                }

                foreach ($this->homepageWorkflowStatusOptions($setting) as $value => $label) {
                    $options[$value] ??= $label;
                }
            });

        return [
            ...($options === [] ? $this->statusOptions() : $options),
            ...$this->terminalStatusOptions(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function workflowStatusOptions(?PpdbWebSetting $setting = null): array
    {
        $customStatuses = $this->customWorkflowStatusOptions($setting);
        $homepageStatuses = $this->homepageWorkflowStatusOptions($setting);
        $workflowStatuses = [
            ...$customStatuses,
            ...$homepageStatuses,
        ];

        if ($workflowStatuses === []) {
            return $this->statusOptions();
        }

        return [
            ...$workflowStatuses,
            ...$this->terminalStatusOptions(),
        ];
    }

    public function statusLabel(?string $status, ?PpdbWebSetting $setting = null): string
    {
        return $this->workflowStatusOptions($setting)[$status ?? '']
            ?? $this->managementStatusOptions()[$status ?? '']
            ?? $this->statusOptions()[$status ?? '']
            ?? 'Status tidak dikenal';
    }

    public function initialWorkflowStatus(PpdbWebSetting $setting): string
    {
        return array_key_first($this->customWorkflowStatusOptions($setting))
            ?? array_key_first($this->homepageWorkflowStatusOptions($setting))
            ?? 'new';
    }

    /**
     * @return array<string, string>
     */
    public function paymentStatusOptions(): array
    {
        return [
            'unpaid' => 'Belum Dibayar',
            'partial' => 'Dibayar Sebagian',
            'paid' => 'Lunas',
            'free' => 'Gratis',
        ];
    }

    public function paymentStatusLabel(?string $status): string
    {
        return $this->paymentStatusOptions()[$status ?? ''] ?? 'Status pembayaran tidak dikenal';
    }

    /**
     * @return array<string, string>
     */
    public function paymentMethodOptions(): array
    {
        return [
            'Tunai' => 'Tunai',
            'QRIS' => 'QRIS',
            'Transfer' => 'Transfer Bank',
            'Virtual Account' => 'Virtual Account',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function publicPaymentMethodOptions(): array
    {
        return [
            'Tunai' => 'Tunai',
            'QRIS' => 'QRIS',
        ];
    }

    /**
     * @return array{sections: array<int, array<string, mixed>>, fields: array<string, array<string, mixed>>}
     */
    public function buildPublicForm(PpdbWebSetting $setting): array
    {
        $sections = collect()
            ->push($this->submitterSection())
            ->merge($this->standardSections($setting));

        $sections = $this->mergeCoreIdentitySection($sections);
        $sections = $this->mergeCustomSections($sections, $setting)
            ->push($this->paymentSection())
            ->filter(fn (array $section): bool => count($section['fields']) > 0)
            ->values();

        return [
            'sections' => $sections->all(),
            'fields' => $sections
                ->flatMap(fn (array $section): Collection => collect($section['fields']))
                ->mapWithKeys(fn (array $field): array => [$field['key'] => $field])
                ->all(),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $sections
     * @return Collection<int, array<string, mixed>>
     */
    protected function mergeCoreIdentitySection(Collection $sections): Collection
    {
        $coreSection = $this->coreSection();

        foreach ($sections as $index => $section) {
            if ((string) ($section['id'] ?? '') !== 'form-data-diri') {
                continue;
            }

            $section['title'] = $coreSection['title'];
            $section['description'] = 'Lengkapi identitas dan informasi calon siswa sesuai dokumen resmi.';
            $section['fields'] = array_merge($coreSection['fields'], $section['fields']);
            $items = $sections->values()->all();
            array_splice($items, (int) $index, 1);
            array_splice($items, 1, 0, [$section]);

            return collect($items);
        }

        $items = $sections->values()->all();
        array_splice($items, 1, 0, [$coreSection]);

        return collect($items);
    }

    public function registrationIsOpen(PpdbWebSetting $setting): bool
    {
        return $setting->ppdb_status === 'active';
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, UploadedFile|array<int, UploadedFile>|null>  $uploads
     */
    public function register(PpdbWebSetting $setting, array $values, array $uploads = []): PpdbRegistration
    {
        if (! $this->registrationIsOpen($setting)) {
            throw ValidationException::withMessages([
                'registration' => 'Pendaftaran PPDB untuk instansi ini belum dibuka.',
            ]);
        }

        $form = $this->buildPublicForm($setting);
        [$validatedValues, $validatedUploads] = $this->validateSubmission($form['fields'], $values, $uploads);

        return DB::transaction(function () use ($setting, $form, $validatedValues, $validatedUploads): PpdbRegistration {
            $registrationNumber = $this->nextRegistrationNumber($setting);
            $invoiceNumber = $this->nextInvoiceNumber($setting);
            $submittedData = [];

            foreach ($form['fields'] as $field) {
                $key = $field['key'];

                if ($field['input_type'] === 'file') {
                    $file = $validatedUploads[$key] ?? null;

                    if ($file instanceof UploadedFile) {
                        $submittedData[$key] = $this->storeUpload($setting, $field, $file, $registrationNumber);
                    }

                    continue;
                }

                $submittedData[$key] = $this->normalizeStoredValue(
                    $field,
                    Arr::get($validatedValues, $key),
                );
            }

            $paymentSnapshot = $this->paymentSnapshotForSubmission($setting, $submittedData);
            $preferredPaymentMethod = $this->preferredPaymentMethodFromSubmittedData($submittedData);

            $registration = PpdbRegistration::query()->create([
                'institution_id' => $setting->institution_id,
                'ppdb_web_setting_id' => $setting->id,
                'academic_year_id' => $setting->academic_year_id,
                'registration_number' => $registrationNumber,
                'invoice_number' => $invoiceNumber,
                'invoice_access_token' => Str::random(48),
                'applicant_name' => (string) ($validatedValues['full_name'] ?? 'Pendaftar PPDB'),
                'applicant_email' => filled($validatedValues['email'] ?? null) ? (string) $validatedValues['email'] : null,
                'applicant_phone' => filled($validatedValues['phone'] ?? null) ? (string) $validatedValues['phone'] : null,
                'status' => $this->initialWorkflowStatus($setting),
                'payment_snapshot' => $paymentSnapshot,
                'payment_status' => $paymentSnapshot['amount'] <= 0 ? 'free' : 'unpaid',
                'preferred_payment_method' => $preferredPaymentMethod,
                'payment_amount' => $paymentSnapshot['amount'],
                'minimum_payment_amount' => $paymentSnapshot['minimum_payment'],
                'paid_amount' => 0,
                'submitted_data' => $submittedData,
                'form_schema_snapshot' => [
                    'sections' => $form['sections'],
                ],
                'submitted_at' => now(),
            ]);

            event(new ActivityOccurred(
                eventName: 'ppdb.registrations.submitted',
                category: 'members',
                description: 'Pendaftaran PPDB publik dikirim.',
                subject: $registration,
                changes: [
                    'status' => $registration->status,
                    'payment_status' => $registration->payment_status,
                    'payment_amount' => $registration->payment_amount,
                    'preferred_payment_method' => $registration->preferred_payment_method,
                ],
                context: [
                    'institution_id' => $registration->institution_id,
                    'academic_year_id' => $registration->academic_year_id,
                    'registration_number' => $registration->registration_number,
                    'invoice_number' => $registration->invoice_number,
                ],
            ));

            return $registration;
        });
    }

    /**
     * @param  array<string, mixed>  $submittedData
     * @return array<string, mixed>
     */
    public function paymentSnapshotForSubmission(PpdbWebSetting $setting, array $submittedData): array
    {
        $majorId = (string) data_get($submittedData, 'jurusan.value', data_get($submittedData, 'jurusan', ''));

        $schedule = collect($setting->schedule_items ?? [])
            ->filter(fn (array $item): bool => ($item['status'] ?? 'inactive') === 'active' && (bool) ($item['is_public'] ?? true))
            ->sortBy(fn (array $item): string => (string) ($item['start_date'] ?? '9999-12-31'))
            ->first(function (array $item): bool {
                $today = today();
                $startDate = blank($item['start_date'] ?? null) ? null : Carbon::parse((string) $item['start_date'])->startOfDay();
                $endDate = blank($item['end_date'] ?? null) ? null : Carbon::parse((string) $item['end_date'])->endOfDay();

                return (! $startDate || $today->greaterThanOrEqualTo($startDate))
                    && (! $endDate || $today->lessThanOrEqualTo($endDate));
            }) ?? collect($setting->schedule_items ?? [])
            ->filter(fn (array $item): bool => ($item['status'] ?? 'inactive') === 'active' && (bool) ($item['is_public'] ?? true))
            ->sortBy(fn (array $item): string => (string) ($item['start_date'] ?? '9999-12-31'))
            ->first();

        if (! $schedule) {
            return [
                'schedule_id' => null,
                'schedule_name' => 'Belum ada gelombang aktif',
                'billing_type_id' => null,
                'billing_type_name' => 'Biaya Pendaftaran',
                'amount' => 0,
                'original_amount' => 0,
                'minimum_payment' => 0,
                'fee_scope' => 'all_majors',
                'components' => [],
                'notes' => 'Belum ada setting jadwal/biaya aktif saat pendaftaran dikirim.',
            ];
        }

        $amount = (int) ($schedule['fee_amount'] ?? 0);
        $selectedMajorName = null;

        if (($schedule['fee_scope'] ?? 'all_majors') === 'per_major' && filled($majorId)) {
            $majorPrice = collect($schedule['major_prices'] ?? [])
                ->first(fn (array $price): bool => (string) ($price['major_id'] ?? '') === $majorId);

            if ($majorPrice) {
                $amount = (int) ($majorPrice['amount'] ?? $amount);
                $selectedMajorName = (string) ($majorPrice['major_name'] ?? '');
            }
        }

        $components = $this->paymentComponentsForSchedule($schedule, max(0, $amount), $selectedMajorName);

        return [
            'schedule_id' => (string) ($schedule['id'] ?? ''),
            'schedule_name' => (string) ($schedule['name'] ?? 'Gelombang PPDB'),
            'billing_type_id' => blank($schedule['billing_type_id'] ?? null) ? null : (string) $schedule['billing_type_id'],
            'billing_type_name' => (string) ($schedule['billing_type_name'] ?? 'Biaya Pendaftaran'),
            'amount' => max(0, $amount),
            'original_amount' => max(0, (int) ($schedule['original_fee_amount'] ?? 0)),
            'minimum_payment' => max(0, (int) ($schedule['minimum_payment'] ?? 0)),
            'fee_scope' => (string) ($schedule['fee_scope'] ?? 'all_majors'),
            'components' => $components,
            'notes' => trim((string) ($schedule['notes'] ?? '')),
        ];
    }

    public function updatePreferredPaymentMethod(PpdbRegistration $registration, string $paymentMethod): PpdbRegistration
    {
        $validated = Validator::make([
            'preferred_payment_method' => $paymentMethod,
        ], [
            'preferred_payment_method' => ['required', Rule::in(array_keys($this->publicPaymentMethodOptions()))],
        ], attributes: [
            'preferred_payment_method' => 'metode pembayaran',
        ])->validate();

        if ((int) $registration->paid_amount > 0 || in_array($registration->payment_status, ['paid', 'free'], true)) {
            throw ValidationException::withMessages([
                'preferred_payment_method' => 'Metode pembayaran tidak dapat diubah setelah pembayaran tercatat.',
            ]);
        }

        $registration->forceFill([
            'preferred_payment_method' => $validated['preferred_payment_method'],
        ])->save();

        event(new ActivityOccurred(
            eventName: 'ppdb.registrations.payment-method.updated',
            category: 'members',
            description: 'Metode pembayaran invoice PPDB diperbarui.',
            actor: Auth::user(),
            subject: $registration->fresh(),
            changes: [
                'preferred_payment_method' => $validated['preferred_payment_method'],
            ],
            context: [
                'registration_number' => $registration->registration_number,
                'invoice_number' => $registration->invoice_number,
                'institution_id' => $registration->institution_id,
            ],
        ));

        return $registration->fresh(['institution', 'academicYear', 'payments']);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function publicTrackingTimeline(PpdbRegistration $registration): array
    {
        $registration->loadMissing(['setting', 'payments']);

        $definitions = $this->homepageTrackingDefinitions($registration->setting);

        if ($definitions === []) {
            return $this->legacyTrackingTimeline($registration);
        }

        $paymentAmount = (int) $registration->payment_amount;
        $paidAmount = (int) $registration->paid_amount;
        $remainingAmount = max(0, $paymentAmount - $paidAmount);
        $paymentIsComplete = $paymentAmount <= 0 || in_array($registration->payment_status, ['paid', 'free'], true);
        $paymentIsStarted = $paidAmount > 0 || $paymentIsComplete;
        $paymentIndex = collect($definitions)->search(fn (array $definition): bool => $definition['kind'] === 'payment');
        $currentStatus = (string) $registration->status;
        $currentIndex = $this->trackingIndexForStatus($currentStatus, $definitions);

        if ($paymentIndex !== false && ! $paymentIsComplete) {
            $currentIndex = $paymentIndex;
        } elseif ($paymentIndex !== false && $paymentIsComplete && $currentIndex !== false && $currentIndex <= $paymentIndex) {
            $currentIndex = min($paymentIndex + 1, count($definitions) - 1);
        }

        $terminalStatus = $this->terminalStatusOptions()[$currentStatus] ?? null;
        $lastIndex = count($definitions) - 1;

        return collect($definitions)
            ->map(function (array $definition, int $index) use ($registration, $remainingAmount, $paymentAmount, $paymentIsComplete, $paymentIsStarted, $paymentIndex, $currentIndex, $currentStatus, $terminalStatus, $lastIndex): array {
                $state = $this->trackingState($index, $currentIndex, $currentStatus, $terminalStatus, $lastIndex);
                $label = $definition['label'];
                $description = $definition['description'];
                $meta = null;

                if ($definition['kind'] === 'registration') {
                    $state = 'done';
                    $meta = $registration->submitted_at?->format('d M Y H:i');
                }

                if ($definition['kind'] === 'payment') {
                    $state = match (true) {
                        $paymentIsComplete => 'done',
                        $paymentIsStarted => 'current',
                        $paymentAmount > 0 => 'current',
                        default => 'pending',
                    };
                    $label = $this->paymentStatusLabel($registration->payment_status);
                    $description = $this->paymentTrackingDescription($registration, $remainingAmount);
                    $meta = $registration->invoice_number;
                }

                if ($paymentIndex !== false && $index > $paymentIndex && ! $paymentIsComplete) {
                    $state = 'pending';
                }

                if ($terminalStatus !== null && $index === $lastIndex) {
                    $label = $terminalStatus;
                    $description = match ($currentStatus) {
                        'accepted' => 'Pendaftar dinyatakan diterima sebagai calon siswa.',
                        'rejected' => 'Pendaftar belum dinyatakan diterima pada proses PPDB ini.',
                        'withdrawn' => 'Pendaftaran tidak dilanjutkan oleh pendaftar atau panitia.',
                        default => $description,
                    };
                }

                return [
                    'key' => 'homepage-'.$definition['value'],
                    'title' => $definition['title'],
                    'label' => $label,
                    'description' => $description,
                    'state' => $state,
                    'meta' => $meta,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function reRegistrationSummary(PpdbRegistration $registration): array
    {
        $registration->loadMissing(['setting', 'student']);

        $setting = $registration->setting;
        $majorId = $this->registrationMajorId($registration);
        $majorName = $this->registrationMajorName($registration);
        $components = $this->reRegistrationFeeComponents($setting, $majorId, $majorName);
        $completionItems = $this->reRegistrationCompletionItems($registration);
        $missingItems = collect($completionItems)
            ->filter(fn (array $item): bool => ! (bool) ($item['is_complete'] ?? false))
            ->values()
            ->all();
        $state = $this->reRegistrationState($registration);
        $hasConfiguredStep = $this->hasReRegistrationHomepageStep($setting);

        return [
            'should_render' => $hasConfiguredStep || $components !== [] || $completionItems !== [],
            'state' => $state,
            'state_label' => $this->reRegistrationStateLabel($state),
            'description' => $this->reRegistrationStateDescription($state),
            'major_name' => $majorName ?: 'Umum / semua jurusan',
            'components' => $components,
            'total_amount' => collect($components)->sum(fn (array $component): int => (int) ($component['amount'] ?? 0)),
            'completion_items' => $completionItems,
            'missing_items' => $missingItems,
            'completed_count' => count($completionItems) - count($missingItems),
            'total_required' => count($completionItems),
            'contact_name' => $setting?->registration_contact_name,
            'contact_phone' => $setting?->registration_contact_phone,
        ];
    }

    protected function registrationMajorId(PpdbRegistration $registration): ?string
    {
        $majorId = data_get($registration->submitted_data, 'jurusan.value', data_get($registration->submitted_data, 'jurusan'));

        return filled($majorId) ? (string) $majorId : null;
    }

    protected function registrationMajorName(PpdbRegistration $registration): ?string
    {
        $majorName = data_get($registration->submitted_data, 'jurusan.label');

        if (filled($majorName)) {
            return (string) $majorName;
        }

        $majorId = $this->registrationMajorId($registration);

        if (blank($majorId)) {
            return null;
        }

        return Major::query()->whereKey($majorId)->value('name');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function reRegistrationFeeComponents(?PpdbWebSetting $setting, ?string $majorId, ?string $majorName): array
    {
        if (! $setting) {
            return [];
        }

        return collect($setting->re_registration_steps ?? [])
            ->filter(function (array $step) use ($majorId): bool {
                $stepMajorId = blank($step['major_id'] ?? null) ? null : (string) $step['major_id'];

                return $stepMajorId === null || (filled($majorId) && $stepMajorId === $majorId);
            })
            ->map(function (array $step) use ($majorName): array {
                $stepMajorId = blank($step['major_id'] ?? null) ? null : (string) $step['major_id'];
                $resolvedMajorName = $stepMajorId === null
                    ? 'Semua jurusan'
                    : (string) ($step['major_name'] ?? $majorName ?? 'Jurusan terpilih');
                $notes = trim((string) ($step['notes'] ?? ''));
                $descriptionParts = array_filter([
                    'Jurusan: '.$resolvedMajorName,
                    $notes !== '' ? $notes : null,
                ]);

                return [
                    'key' => (string) ($step['id'] ?? Str::uuid()),
                    'label' => (string) ($step['fee_type_name'] ?? 'Biaya Daftar Ulang'),
                    'description' => implode(' · ', $descriptionParts),
                    'amount' => max(0, (int) ($step['amount'] ?? 0)),
                    'notes' => $notes,
                    'major_name' => $resolvedMajorName,
                ];
            })
            ->filter(fn (array $component): bool => filled($component['label']) && (int) $component['amount'] >= 0)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function reRegistrationCompletionItems(PpdbRegistration $registration): array
    {
        return collect(data_get($registration->form_schema_snapshot, 'sections', []))
            ->flatMap(fn (array $section): array => collect($section['fields'] ?? [])
                ->map(fn (array $field): array => [
                    ...$field,
                    'section_title' => (string) ($section['title'] ?? 'Data Pendaftaran'),
                ])
                ->all())
            ->filter(fn (array $field): bool => $this->fieldIsRequiredForRegistration($field, $registration))
            ->reject(fn (array $field): bool => $this->fieldIsOperationalForReRegistration($field))
            ->map(function (array $field) use ($registration): array {
                $key = (string) ($field['key'] ?? '');
                $valueExists = array_key_exists($key, $registration->submitted_data ?? []);
                $value = data_get($registration->submitted_data, $key);

                return [
                    'key' => $key,
                    'label' => (string) ($field['label'] ?? Str::headline(str_replace(['-', '_'], ' ', $key))),
                    'section_title' => (string) ($field['section_title'] ?? 'Data Pendaftaran'),
                    'is_complete' => $this->submittedValueIsComplete($value, $valueExists),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $field
     */
    protected function fieldIsRequiredForRegistration(array $field, PpdbRegistration $registration): bool
    {
        if ((bool) ($field['required'] ?? false)) {
            return true;
        }

        $requiredWhen = $field['required_when'] ?? null;

        if (! is_array($requiredWhen)) {
            return false;
        }

        $targetField = (string) ($requiredWhen['field'] ?? '');
        $expectedValue = (string) ($requiredWhen['value'] ?? '');
        $actualValue = data_get($registration->submitted_data, $targetField.'.value', data_get($registration->submitted_data, $targetField));

        return $targetField !== '' && (string) $actualValue === $expectedValue;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    protected function fieldIsOperationalForReRegistration(array $field): bool
    {
        $key = (string) ($field['key'] ?? '');

        return $key === ''
            || in_array($key, ['filled_by', 'preferred_payment_method'], true)
            || Str::startsWith($key, 'submitter_');
    }

    protected function submittedValueIsComplete(mixed $value, bool $valueExists): bool
    {
        if (! $valueExists || $value === null) {
            return false;
        }

        if (is_array($value)) {
            return filled($value['path'] ?? null)
                || filled($value['value'] ?? null)
                || filled($value['label'] ?? null)
                || collect($value)->contains(fn (mixed $item): bool => filled($item));
        }

        return is_bool($value) || is_numeric($value) || filled($value);
    }

    protected function reRegistrationState(PpdbRegistration $registration): string
    {
        if (in_array($registration->status, ['rejected', 'withdrawn'], true)) {
            return 'closed';
        }

        if ($registration->student_id || $registration->converted_at) {
            return 'completed';
        }

        if ($registration->status === 'accepted' || $this->registrationIsOnReRegistrationStep($registration)) {
            return 'open';
        }

        return 'waiting';
    }

    protected function registrationIsOnReRegistrationStep(PpdbRegistration $registration): bool
    {
        if (! $registration->setting) {
            return false;
        }

        return collect($registration->setting->homepage_steps ?? [])
            ->filter(fn (array $step): bool => $this->homepageStepIsActive($step) && $this->homepageStepIsReRegistration($step))
            ->contains(fn (array $step): bool => $this->homepageWorkflowStatusValue($step) === $registration->status);
    }

    protected function reRegistrationStateLabel(string $state): string
    {
        return match ($state) {
            'open' => 'Daftar ulang dibuka',
            'completed' => 'Daftar ulang selesai',
            'closed' => 'Tidak dilanjutkan',
            default => 'Menunggu hasil penerimaan',
        };
    }

    protected function reRegistrationStateDescription(string $state): string
    {
        return match ($state) {
            'open' => 'Pendaftar sudah dapat menyiapkan biaya dan kelengkapan data daftar ulang sesuai instruksi panitia.',
            'completed' => 'Pendaftar sudah dikonversi menjadi siswa aktif.',
            'closed' => 'Proses daftar ulang tidak dibuka karena pendaftaran tidak dilanjutkan.',
            default => 'Daftar ulang dibuka setelah pendaftar dinyatakan diterima atau dipindahkan ke tahap daftar ulang.',
        };
    }

    protected function hasReRegistrationHomepageStep(?PpdbWebSetting $setting): bool
    {
        if (! $setting) {
            return false;
        }

        return collect($setting->homepage_steps ?? [])
            ->contains(fn (array $step): bool => $this->homepageStepIsActive($step) && $this->homepageStepIsReRegistration($step));
    }

    public function recordPayment(PpdbRegistration $registration, array $attributes): PpdbRegistrationPayment
    {
        $validated = Validator::make($attributes, [
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], attributes: [
            'amount' => 'nominal pembayaran',
            'payment_method' => 'metode pembayaran',
            'paid_at' => 'tanggal pembayaran',
            'notes' => 'catatan pembayaran',
        ])->validate();

        return DB::transaction(function () use ($registration, $validated): PpdbRegistrationPayment {
            $registration = PpdbRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $billingAmount = (int) $registration->payment_amount;

            if ($billingAmount <= 0) {
                throw ValidationException::withMessages([
                    'paymentForm.amount' => 'Pendaftaran ini tidak memiliki tagihan PPDB.',
                ]);
            }

            $currentPaidAmount = (int) $registration->activePayments()->sum('amount');
            $remainingAmount = max(0, $billingAmount - $currentPaidAmount);
            $paymentAmount = (int) $validated['amount'];

            if ($paymentAmount > $remainingAmount) {
                throw ValidationException::withMessages([
                    'paymentForm.amount' => 'Nominal pembayaran tidak boleh melebihi sisa tagihan.',
                ]);
            }

            $payment = $registration->payments()->create([
                'receipt_number' => $this->generateReceiptNumber(),
                'amount' => $paymentAmount,
                'payment_method' => $this->nullIfBlank($validated['payment_method'] ?? null),
                'paid_at' => $this->nullIfBlank($validated['paid_at'] ?? null) ?? now(),
                'notes' => $this->nullIfBlank($validated['notes'] ?? null),
                'recorded_by' => Auth::id(),
            ]);

            $this->syncPaymentSummary($registration);
            app(FinanceService::class)->recordPpdbRegistrationPayment($payment);

            event(new ActivityOccurred(
                eventName: 'ppdb.registration-payments.recorded',
                category: 'members',
                description: 'Pembayaran PPDB dicatat.',
                actor: Auth::user(),
                subject: $payment,
                changes: [
                    'amount' => $payment->amount,
                    'payment_method' => $payment->payment_method,
                    'paid_at' => $payment->paid_at?->toDateTimeString(),
                ],
                context: [
                    'registration_id' => $registration->id,
                    'registration_number' => $registration->registration_number,
                    'institution_id' => $registration->institution_id,
                ],
            ));

            return $payment->fresh(['registration.institution', 'recorder']);
        });
    }

    public function voidPayment(PpdbRegistrationPayment $payment, string $reason): PpdbRegistrationPayment
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'voidReason' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        if ($payment->voided_at !== null) {
            throw ValidationException::withMessages([
                'voidReason' => 'Pembayaran ini sudah dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($payment, $reason): PpdbRegistrationPayment {
            $payment = PpdbRegistrationPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->voided_at !== null) {
                throw ValidationException::withMessages([
                    'voidReason' => 'Pembayaran ini sudah dibatalkan.',
                ]);
            }

            $registration = PpdbRegistration::query()->lockForUpdate()->findOrFail($payment->ppdb_registration_id);

            $payment->forceFill([
                'voided_at' => now(),
                'void_reason' => $reason,
                'voided_by' => Auth::id(),
            ])->save();

            $this->syncPaymentSummary($registration);
            app(FinanceService::class)->recordPpdbRegistrationPaymentVoid($payment);

            event(new ActivityOccurred(
                eventName: 'ppdb.registration-payments.voided',
                category: 'members',
                description: 'Pembayaran PPDB dibatalkan.',
                actor: Auth::user(),
                subject: $payment,
                changes: [
                    'voided_at' => $payment->voided_at?->toDateTimeString(),
                    'void_reason' => $payment->void_reason,
                ],
                context: [
                    'registration_id' => $registration->id,
                    'registration_number' => $registration->registration_number,
                    'institution_id' => $registration->institution_id,
                ],
            ));

            return $payment->fresh(['registration.institution', 'recorder', 'voider']);
        });
    }

    public function syncPaymentSummary(PpdbRegistration $registration): PpdbRegistration
    {
        $registration = PpdbRegistration::query()->lockForUpdate()->findOrFail($registration->id);
        $billingAmount = (int) $registration->payment_amount;

        if ($billingAmount <= 0) {
            $registration->forceFill([
                'payment_status' => 'free',
                'paid_amount' => 0,
                'paid_at' => null,
            ])->save();

            return $registration->fresh(['institution', 'academicYear', 'student.memberCard', 'payments']);
        }

        $paidAmount = (int) $registration->activePayments()->sum('amount');
        $latestPaidAt = $registration->activePayments()->max('paid_at');

        $paymentStatus = match (true) {
            $paidAmount <= 0 => 'unpaid',
            $paidAmount >= $billingAmount => 'paid',
            default => 'partial',
        };

        $registration->forceFill([
            'payment_status' => $paymentStatus,
            'paid_amount' => min($paidAmount, $billingAmount),
            'paid_at' => $paymentStatus === 'paid' ? $latestPaidAt : null,
        ])->save();

        return $registration->fresh(['institution', 'academicYear', 'student.memberCard', 'payments']);
    }

    public function convertToStudent(PpdbRegistration $registration, ?string $cardNumber = null): PpdbRegistration
    {
        if ($registration->student_id) {
            return $registration->fresh(['student.memberCard']);
        }

        if (! in_array($registration->status, ['accepted', 'verified'], true)) {
            throw ValidationException::withMessages([
                'conversion' => 'Pendaftar harus berstatus Diterima atau Diverifikasi sebelum dijadikan siswa.',
            ]);
        }

        if (! in_array($registration->payment_status, ['paid', 'free'], true)) {
            throw ValidationException::withMessages([
                'conversion' => 'Pembayaran PPDB harus Lunas atau Gratis sebelum pendaftar dijadikan siswa.',
            ]);
        }

        return DB::transaction(function () use ($registration, $cardNumber): PpdbRegistration {
            $student = app(StudentManagementService::class)->create($this->studentAttributesFromRegistration(
                $registration,
                $cardNumber ?: $this->nextCardNumber($registration),
            ));

            $registration->forceFill([
                'student_id' => $student->id,
                'converted_at' => now(),
                'converted_by' => auth()->id(),
                'status' => 'accepted',
            ])->save();

            $freshRegistration = $registration->fresh(['student.memberCard', 'converter']);

            event(new ActivityOccurred(
                eventName: 'ppdb.registrations.converted-to-student',
                category: 'members',
                description: 'Pendaftar PPDB dikonversi menjadi siswa aktif.',
                actor: Auth::user(),
                subject: $freshRegistration,
                changes: [
                    'student_id' => $student->id,
                    'status' => $freshRegistration->status,
                    'converted_at' => $freshRegistration->converted_at?->toDateTimeString(),
                ],
                context: [
                    'institution_id' => $freshRegistration->institution_id,
                    'registration_number' => $freshRegistration->registration_number,
                ],
            ));

            return $freshRegistration;
        });
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $values
     * @param  array<string, UploadedFile|array<int, UploadedFile>|null>  $uploads
     * @return array{0: array<string, mixed>, 1: array<string, UploadedFile|array<int, UploadedFile>|null>}
     */
    protected function validateSubmission(array $fields, array $values, array $uploads): array
    {
        $values = $this->normalizeMoneyValuesBeforeValidation($fields, $values);

        $rules = [];
        $attributes = [];

        foreach ($fields as $field) {
            $key = (string) $field['key'];
            $attributes[$field['input_type'] === 'file' ? 'uploads.'.$key : 'values.'.$key] = $field['label'];

            if ($field['input_type'] === 'file') {
                $rules['uploads.'.$key] = array_filter([
                    $field['required'] ? 'required' : 'nullable',
                    'file',
                    'mimes:pdf,jpg,jpeg,png,webp',
                    'max:10240',
                ]);

                continue;
            }

            $rules['values.'.$key] = array_merge(
                [$this->requiredRuleForField($field, $values)],
                $this->validationRulesForField($field),
            );
        }

        $validated = Validator::make(
            [
                'values' => $values,
                'uploads' => $uploads,
            ],
            $rules,
            [],
            $attributes,
        )->validate();

        return [
            Arr::wrap($validated['values'] ?? []),
            Arr::wrap($validated['uploads'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, ValidationRule|string>
     */
    protected function validationRulesForField(array $field): array
    {
        return match ($field['input_type']) {
            'email' => ['string', 'email', 'max:255'],
            'date' => ['date'],
            'number' => ['numeric'],
            'money' => ['integer', 'min:0'],
            'region_select' => ['string', 'max:100'],
            'select' => [
                'string',
                Rule::in(collect($field['options'] ?? [])->pluck('value')->filter()->all()),
            ],
            'textarea' => ['string', 'max:3000'],
            default => ['string', 'max:255'],
        };
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $values
     */
    protected function requiredRuleForField(array $field, array $values): ValidationRule|string
    {
        $requiredWhen = $field['required_when'] ?? null;

        if (is_array($requiredWhen)) {
            return Rule::requiredIf(
                (string) ($values[(string) ($requiredWhen['field'] ?? '')] ?? '') === (string) ($requiredWhen['value'] ?? ''),
            );
        }

        return $field['required'] ? 'required' : 'nullable';
    }

    /**
     * @param  array<string, mixed>  $field
     */
    protected function normalizeStoredValue(array $field, mixed $value): mixed
    {
        if (blank($value)) {
            return null;
        }

        if ($field['input_type'] === 'select' && filled($field['options'] ?? [])) {
            $option = collect($field['options'])
                ->first(fn (array $candidate): bool => (string) $candidate['value'] === (string) $value);

            return [
                'value' => (string) $value,
                'label' => $option['label'] ?? (string) $value,
            ];
        }

        if ($field['input_type'] === 'money') {
            return $this->normalizeMoneyValue($value);
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, string|int|null>
     */
    protected function storeUpload(PpdbWebSetting $setting, array $field, UploadedFile $file, string $registrationNumber): array
    {
        $path = $file->store($this->ppdbUploadDirectory($setting, $field, $registrationNumber), [
            'disk' => $this->ppdbUploadDisk(),
            'visibility' => 'private',
        ]);

        return [
            'path' => $path,
            'disk' => $this->ppdbUploadDisk(),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'label' => $field['label'],
            'visibility' => 'private',
        ];
    }

    protected function nextRegistrationNumber(PpdbWebSetting $setting): string
    {
        $year = (string) ($setting->academicYear?->start_date?->format('Y') ?: Carbon::now()->format('Y'));

        $sequence = PpdbRegistration::query()
            ->whereYear('submitted_at', (int) $year)
            ->count() + 1;

        return 'PPDB-'.$year.'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    protected function nextInvoiceNumber(PpdbWebSetting $setting): string
    {
        $year = (string) ($setting->academicYear?->start_date?->format('Y') ?: Carbon::now()->format('Y'));

        $sequence = PpdbRegistration::query()
            ->whereYear('submitted_at', (int) $year)
            ->count() + 1;

        return 'INV-PPDB-'.$year.'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    protected function generateReceiptNumber(): string
    {
        return 'PPDB-PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    /**
     * @param  array<string, mixed>  $schedule
     * @return array<int, array{key: string, label: string, description: string|null, amount: int}>
     */
    protected function paymentComponentsForSchedule(array $schedule, int $amount, ?string $selectedMajorName): array
    {
        if ($amount <= 0) {
            return [];
        }

        $descriptionParts = array_filter([
            filled($schedule['name'] ?? null) ? 'Gelombang: '.(string) $schedule['name'] : null,
            filled($selectedMajorName) ? 'Jurusan: '.$selectedMajorName : null,
        ]);

        return [[
            'key' => 'registration_fee',
            'label' => (string) ($schedule['billing_type_name'] ?? 'Biaya Pendaftaran'),
            'description' => $descriptionParts === [] ? null : implode(' · ', $descriptionParts),
            'amount' => $amount,
        ]];
    }

    protected function paymentTrackingDescription(PpdbRegistration $registration, int $remainingAmount): string
    {
        if ((int) $registration->payment_amount <= 0 || $registration->payment_status === 'free') {
            return 'Pendaftaran ini tidak memiliki tagihan pembayaran.';
        }

        if ($registration->payment_status === 'paid') {
            return 'Pembayaran sudah lunas dan pendaftar dapat mengikuti tahap penerimaan berikutnya.';
        }

        if ($registration->payment_status === 'partial') {
            return 'Pembayaran sudah tercatat sebagian. Sisa tagihan Rp '.number_format($remainingAmount, 0, ',', '.').'.';
        }

        return 'Invoice sudah tersedia. Pembayaran belum tercatat oleh panitia.';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function legacyTrackingTimeline(PpdbRegistration $registration): array
    {
        $paymentAmount = (int) $registration->payment_amount;
        $paidAmount = (int) $registration->paid_amount;
        $remainingAmount = max(0, $paymentAmount - $paidAmount);
        $paymentIsComplete = $paymentAmount <= 0 || in_array($registration->payment_status, ['paid', 'free'], true);
        $paymentIsStarted = $paidAmount > 0 || $paymentIsComplete;

        return [
            [
                'key' => 'registration',
                'title' => 'Pendaftaran',
                'label' => 'Form pendaftaran diterima',
                'description' => 'Data pendaftaran sudah masuk ke sistem panitia.',
                'state' => 'done',
                'meta' => $registration->submitted_at?->format('d M Y H:i'),
            ],
            [
                'key' => 'payment',
                'title' => 'Pembayaran',
                'label' => $this->paymentStatusLabel($registration->payment_status),
                'description' => $this->paymentTrackingDescription($registration, $remainingAmount),
                'state' => match (true) {
                    $paymentIsComplete => 'done',
                    $paymentIsStarted => 'current',
                    $paymentAmount > 0 => 'current',
                    default => 'pending',
                },
                'meta' => $registration->invoice_number,
            ],
            ...$this->admissionTrackingSteps($registration, $paymentIsComplete),
        ];
    }

    /**
     * @return array<int, array{value: string, title: string, label: string, description: string, kind: string}>
     */
    protected function homepageTrackingDefinitions(?PpdbWebSetting $setting): array
    {
        if (! $setting) {
            return [];
        }

        return collect($setting->homepage_steps ?? [])
            ->filter(fn (array $step): bool => $this->homepageStepIsActive($step))
            ->sortBy(fn (array $step): int => (int) ($step['order'] ?? 1))
            ->values()
            ->map(function (array $step): array {
                $name = (string) ($step['name'] ?? 'Tahap Pendaftaran');
                $description = trim((string) ($step['description'] ?? ''));

                return [
                    'value' => $this->homepageWorkflowStatusValue($step),
                    'title' => $name,
                    'label' => $name,
                    'description' => $description !== '' ? $description : 'Tahap ini mengikuti alur pendaftaran yang ditentukan panitia.',
                    'kind' => $this->homepageStepKind($step),
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $definitions
     */
    protected function trackingIndexForStatus(string $status, array $definitions): int|false
    {
        $directIndex = collect($definitions)->search(fn (array $definition): bool => $definition['value'] === $status);

        if ($directIndex !== false) {
            return $directIndex;
        }

        if ($status === 'new') {
            $registrationIndex = collect($definitions)->search(fn (array $definition): bool => $definition['kind'] === 'registration');

            return $registrationIndex !== false ? $registrationIndex : 0;
        }

        if (in_array($status, ['needs_revision', 'verified'], true)) {
            $admissionIndex = collect($definitions)->search(fn (array $definition): bool => in_array($definition['kind'], ['admission', 'result'], true));

            return $admissionIndex !== false ? $admissionIndex : max(0, count($definitions) - 1);
        }

        if (array_key_exists($status, $this->terminalStatusOptions())) {
            return max(0, count($definitions) - 1);
        }

        return false;
    }

    protected function trackingState(int $index, int|false $currentIndex, string $currentStatus, ?string $terminalStatus, int $lastIndex): string
    {
        if ($terminalStatus !== null) {
            return match (true) {
                $index < $lastIndex => 'done',
                $currentStatus === 'accepted' => 'done',
                default => 'failed',
            };
        }

        if ($currentIndex === false) {
            return 'pending';
        }

        return match (true) {
            $index < $currentIndex => 'done',
            $index === $currentIndex => 'current',
            default => 'pending',
        };
    }

    /**
     * @param  array<string, mixed>  $step
     */
    protected function homepageStepKind(array $step): string
    {
        $text = Str::of(($step['id'] ?? '').' '.($step['name'] ?? ''))->lower();

        if (Str::contains($text, ['bayar', 'pembayaran', 'invoice'])) {
            return 'payment';
        }

        if ($this->homepageStepIsReRegistration($step)) {
            return 're_registration';
        }

        if (Str::contains($text, ['daftar ulang', 'pengumuman', 'hasil', 'diterima'])) {
            return 'result';
        }

        if (Str::contains($text, ['pendaftaran', 'registrasi'])) {
            return 'registration';
        }

        return 'admission';
    }

    /**
     * @param  array<string, mixed>  $step
     */
    protected function homepageStepIsReRegistration(array $step): bool
    {
        $text = Str::of(($step['id'] ?? '').' '.($step['name'] ?? ''))->lower();

        return Str::contains($text, ['daftar ulang', 'registrasi ulang']);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function admissionTrackingSteps(PpdbRegistration $registration, bool $paymentIsComplete): array
    {
        $definitions = $this->admissionStatusDefinitions($registration->setting);
        $currentStatus = (string) $registration->status;
        $currentIndex = collect($definitions)->search(fn (array $definition): bool => $definition['value'] === $currentStatus);
        $paymentBlocksInitialReview = ! $paymentIsComplete && $currentStatus === 'new';

        return collect($definitions)
            ->map(function (array $definition, int $index) use ($currentIndex, $currentStatus, $paymentBlocksInitialReview): array {
                $state = 'pending';

                if (! $paymentBlocksInitialReview && $currentIndex !== false) {
                    $state = match (true) {
                        $index < $currentIndex => 'done',
                        $index === $currentIndex && in_array($currentStatus, ['rejected', 'withdrawn'], true) => 'failed',
                        $index === $currentIndex && $currentStatus === 'needs_revision' => 'blocked',
                        $index === $currentIndex && $currentStatus === 'accepted' => 'done',
                        $index === $currentIndex => 'current',
                        default => 'pending',
                    };
                }

                return [
                    'key' => 'admission-'.$definition['value'],
                    'title' => $definition['title'],
                    'label' => $definition['label'],
                    'description' => $definition['description'],
                    'state' => $state,
                    'meta' => null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, title: string, label: string, description: string}>
     */
    protected function admissionStatusDefinitions(?PpdbWebSetting $setting): array
    {
        $definitions = [
            [
                'value' => 'new',
                'title' => 'Review Awal',
                'label' => 'Menunggu review panitia',
                'description' => 'Panitia akan mengecek data pendaftaran yang sudah dikirim.',
            ],
            [
                'value' => 'needs_revision',
                'title' => 'Perbaikan Data',
                'label' => 'Perlu dilengkapi',
                'description' => 'Ada data atau dokumen yang perlu dilengkapi sesuai arahan panitia.',
            ],
            [
                'value' => 'verified',
                'title' => 'Verifikasi Berkas',
                'label' => 'Berkas diverifikasi',
                'description' => 'Data pendaftar sudah lolos pengecekan awal panitia.',
            ],
        ];

        foreach ($this->customWorkflowStatusOptions($setting) as $value => $label) {
            $definitions[] = [
                'value' => $value,
                'title' => $label,
                'label' => $label,
                'description' => 'Tahap penerimaan sesuai pengaturan PPDB instansi.',
            ];
        }

        return [
            ...$definitions,
            [
                'value' => 'accepted',
                'title' => 'Hasil Penerimaan',
                'label' => 'Diterima',
                'description' => 'Pendaftar dinyatakan diterima sebagai calon siswa.',
            ],
            [
                'value' => 'rejected',
                'title' => 'Hasil Penerimaan',
                'label' => 'Tidak diterima',
                'description' => 'Pendaftar belum dinyatakan diterima pada proses PPDB ini.',
            ],
            [
                'value' => 'withdrawn',
                'title' => 'Pengunduran Diri',
                'label' => 'Mengundurkan diri',
                'description' => 'Pendaftaran tidak dilanjutkan oleh pendaftar atau panitia.',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function homepageWorkflowStatusOptions(?PpdbWebSetting $setting): array
    {
        if (! $setting) {
            return [];
        }

        return collect($setting->homepage_steps ?? [])
            ->filter(fn (array $step): bool => $this->homepageStepIsActive($step))
            ->sortBy(fn (array $step): int => (int) ($step['order'] ?? 1))
            ->mapWithKeys(fn (array $step): array => [
                $this->homepageWorkflowStatusValue($step) => (string) ($step['name'] ?? 'Tahap Pendaftaran'),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $step
     */
    protected function homepageStepIsActive(array $step): bool
    {
        return (bool) ($step['is_active'] ?? ($step['is_visible'] ?? true));
    }

    /**
     * @param  array<string, mixed>  $step
     */
    public function homepageWorkflowStatusValue(array $step): string
    {
        $id = Str::slug((string) ($step['id'] ?? ''), '_');
        $source = $id !== '' ? $id : Str::slug((string) ($step['name'] ?? 'tahap'), '_');

        return Str::lower('flow_'.substr($source, 0, 27));
    }

    /**
     * @return array<string, string>
     */
    protected function customWorkflowStatusOptions(?PpdbWebSetting $setting): array
    {
        if (! $setting) {
            return [];
        }

        return collect($setting->custom_statuses ?? [])
            ->filter(fn (array $status): bool => (bool) ($status['is_active'] ?? true))
            ->sortBy(fn (array $status): int => (int) ($status['order'] ?? 1))
            ->mapWithKeys(fn (array $status): array => [
                $this->customWorkflowStatusValue($status) => (string) ($status['name'] ?? 'Tahap Penerimaan'),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $status
     */
    public function customWorkflowStatusValue(array $status): string
    {
        $id = preg_replace('/[^A-Za-z0-9]+/', '', (string) ($status['id'] ?? ''));
        $source = $id !== '' ? $id : Str::slug((string) ($status['name'] ?? 'status'), '_');

        return Str::lower('custom_'.substr($source, 0, 24));
    }

    protected function nullIfBlank(mixed $value): mixed
    {
        return blank($value) ? null : $value;
    }

    /**
     * @return array<string, mixed>
     */
    protected function coreSection(): array
    {
        return [
            'id' => 'data-pokok',
            'title' => 'Data Diri Calon Siswa',
            'description' => 'Lengkapi identitas calon siswa sesuai dokumen resmi.',
            'fields' => [
                $this->field('full_name', 'Nama Lengkap', 'text', true),
                $this->field('birth_place', 'Tempat Lahir', 'text', true),
                $this->field('birth_date', 'Tanggal Lahir', 'date', true),
                $this->field('gender', 'Jenis Kelamin', 'select', true, [
                    'options' => collect(Gender::options())
                        ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                        ->values()
                        ->all(),
                ]),
                $this->field('phone', 'No HP', 'text', true),
                $this->field('address', 'Alamat', 'textarea', true),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function submitterSection(): array
    {
        $guardianRequired = [
            'field' => 'filled_by',
            'value' => 'guardian',
        ];

        return [
            'id' => 'data-pengisi',
            'title' => 'Pengisi Formulir',
            'description' => 'Tentukan pihak yang mengisi formulir. Data kontak pengisi diperlukan jika pendaftaran diwakilkan oleh orang tua atau wali.',
            'fields' => [
                $this->field('filled_by', 'Formulir ini diisi oleh', 'select', true, [
                    'options' => [
                        ['value' => 'self', 'label' => 'Calon siswa sendiri'],
                        ['value' => 'guardian', 'label' => 'Orang tua atau wali'],
                    ],
                ]),
                $this->field('submitter_name', 'Nama Pengisi', 'text', false, [
                    'required_when' => $guardianRequired,
                    'visibility_when' => $guardianRequired,
                ]),
                $this->field('submitter_phone', 'Nomor HP Pengisi', 'text', false, [
                    'required_when' => $guardianRequired,
                    'visibility_when' => $guardianRequired,
                ]),
                $this->field('submitter_address', 'Alamat Pengisi', 'textarea', false, [
                    'required_when' => $guardianRequired,
                    'visibility_when' => $guardianRequired,
                ]),
                $this->field('submitter_province', 'Provinsi', 'region_select', false, [
                    'region_level' => 'province',
                    'visibility_when' => $guardianRequired,
                ]),
                $this->field('submitter_regency', 'Kabupaten/Kota', 'region_select', false, [
                    'region_level' => 'regency',
                    'visibility_when' => $guardianRequired,
                ]),
                $this->field('submitter_district', 'Kecamatan', 'region_select', false, [
                    'region_level' => 'district',
                    'visibility_when' => $guardianRequired,
                ]),
                $this->field('submitter_village', 'Kelurahan/Desa', 'region_select', false, [
                    'region_level' => 'village',
                    'visibility_when' => $guardianRequired,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function paymentSection(): array
    {
        return [
            'id' => 'pembayaran',
            'title' => 'Pembayaran',
            'description' => 'Pilih metode pembayaran awal untuk tagihan PPDB. Metode ini masih dapat diubah dari halaman invoice selama pembayaran belum tercatat.',
            'fields' => [
                $this->field('preferred_payment_method', 'Metode Pembayaran', 'select', true, [
                    'options' => collect($this->publicPaymentMethodOptions())
                        ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                        ->values()
                        ->all(),
                ]),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $submittedData
     */
    protected function preferredPaymentMethodFromSubmittedData(array $submittedData): string
    {
        $value = data_get($submittedData, 'preferred_payment_method.value', data_get($submittedData, 'preferred_payment_method'));

        if (array_key_exists((string) $value, $this->publicPaymentMethodOptions())) {
            return (string) $value;
        }

        return 'Tunai';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function standardSections(PpdbWebSetting $setting): array
    {
        return collect($setting->standard_form_sections ?? [])
            ->map(function (array $section) use ($setting): array {
                $fields = collect($section['fields'] ?? [])
                    ->filter(fn (array $field): bool => (bool) ($field['is_visible'] ?? false))
                    ->map(fn (array $field): array => $this->mapStandardField($setting, $section, $field))
                    ->values()
                    ->all();

                return [
                    'id' => $section['id'],
                    'title' => $section['title'],
                    'description' => $this->publicSectionDescription((string) $section['id'], (string) ($section['description'] ?? '')),
                    'fields' => $fields,
                ];
            })
            ->filter(fn (array $section): bool => count($section['fields']) > 0)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $sections
     * @return Collection<int, array<string, mixed>>
     */
    protected function mergeCustomSections(Collection $sections, PpdbWebSetting $setting): Collection
    {
        collect($setting->custom_form_sections ?? [])
            ->filter(fn (array $field): bool => (bool) ($field['is_visible'] ?? false))
            ->groupBy(fn (array $field): string => (string) ($field['category'] ?? 'Informasi Tambahan'))
            ->each(function (Collection $fields, string $category) use ($sections): void {
                $mappedFields = $fields
                    ->map(fn (array $field): array => $this->mapCustomField($field))
                    ->values()
                    ->all();

                $targetIndex = $this->customCategorySectionIndex($sections, $category);

                if ($targetIndex !== null) {
                    $targetSection = $sections->get($targetIndex);
                    $targetSection['fields'] = array_merge($targetSection['fields'], $mappedFields);
                    $sections->put($targetIndex, $targetSection);

                    return;
                }

                $sections->push([
                    'id' => 'custom-'.Str::slug($category),
                    'title' => $category,
                    'description' => 'Lengkapi informasi tambahan yang diminta oleh panitia PPDB.',
                    'fields' => $mappedFields,
                ]);
            });

        return $sections->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $sections
     */
    protected function customCategorySectionIndex(Collection $sections, string $category): ?int
    {
        $targetSectionId = $this->standardSectionIdForCustomCategory($category);

        if ($targetSectionId !== null) {
            foreach ($sections as $index => $section) {
                if ((string) ($section['id'] ?? '') === $targetSectionId) {
                    return (int) $index;
                }
            }
        }

        $categoryKey = $this->normalizedFormSectionName($category);

        foreach ($sections as $index => $section) {
            if ($this->normalizedFormSectionName((string) ($section['title'] ?? '')) === $categoryKey) {
                return (int) $index;
            }
        }

        return null;
    }

    protected function standardSectionIdForCustomCategory(string $category): ?string
    {
        return match (Str::slug($category)) {
            'data-pendidikan',
            'form-data-pendidikan',
            'formulir-data-pendidikan' => 'form-data-pendidikan',
            'data-diri-calon-siswa',
            'data-diri-siswa',
            'form-data-diri-calon-siswa',
            'formulir-data-diri-calon-siswa',
            'formulir-data-diri-siswa' => 'form-data-diri',
            'data-kesehatan',
            'form-data-kesehatan',
            'formulir-data-kesehatan' => 'form-kesehatan',
            'data-orang-tua',
            'form-data-orang-tua',
            'formulir-data-orang-tua' => 'form-orang-tua',
            'dokumen',
            'form-dokumen',
            'formulir-dokumen' => 'form-dokumen',
            default => null,
        };
    }

    protected function normalizedFormSectionName(string $value): string
    {
        return Str::slug($value);
    }

    /**
     * @param  array<string, mixed>  $section
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    protected function mapStandardField(PpdbWebSetting $setting, array $section, array $field): array
    {
        $key = (string) $field['key'];
        $inputType = match ($key) {
            'jurusan',
            'jalur-penerimaan',
            'sistem-pendidikan',
            'moda-transportasi',
            'kewarganegaraan',
            'agama',
            'status-orang-tua',
            'bahasa-keseharian',
            'status-tinggal',
            'disabilitas',
            'tes-buta-warna',
            'golongan-darah',
            'pendidikan-ayah',
            'pekerjaan-ayah',
            'status-pernikahan-ayah',
            'agama-ayah',
            'kewarganegaraan-ayah',
            'pendidikan-ibu',
            'pekerjaan-ibu',
            'status-pernikahan-ibu',
            'agama-ibu',
            'kewarganegaraan-ibu' => 'select',
            'penghasilan-orang-tua' => 'money',
            'jumlah-saudara', 'jarak-ke-sekolah', 'tinggi-badan', 'berat-badan' => 'number',
            'email' => 'email',
            'pas-foto', 'kartu-keluarga', 'ijazah-keterangan-lulus' => 'file',
            'riwayat-kesehatan', 'address' => 'textarea',
            default => 'text',
        };

        $options = match ($key) {
            'jurusan' => $this->majorOptions(),
            'jalur-penerimaan' => $this->admissionPathOptions($setting),
            'sistem-pendidikan' => $this->educationProgramOptions($setting),
            'moda-transportasi' => PpdbFormOptionCatalog::transportationModes(),
            'kewarganegaraan', 'kewarganegaraan-ayah', 'kewarganegaraan-ibu' => PpdbFormOptionCatalog::nationalities(),
            'agama', 'agama-ayah', 'agama-ibu' => PpdbFormOptionCatalog::religions(),
            'status-orang-tua' => PpdbFormOptionCatalog::parentStatuses(),
            'bahasa-keseharian' => PpdbFormOptionCatalog::dailyLanguages(),
            'status-tinggal' => PpdbFormOptionCatalog::livingStatuses(),
            'disabilitas' => PpdbFormOptionCatalog::disabilities(),
            'tes-buta-warna' => PpdbFormOptionCatalog::colorBlindStatuses(),
            'golongan-darah' => PpdbFormOptionCatalog::bloodTypes(),
            'pendidikan-ayah', 'pendidikan-ibu' => $this->educationLevelOptions(),
            'pekerjaan-ayah', 'pekerjaan-ibu' => $this->occupationOptions(),
            'status-pernikahan-ayah', 'status-pernikahan-ibu' => PpdbFormOptionCatalog::parentMaritalStatuses(),
            default => [],
        };

        return $this->field(
            $key,
            (string) $field['label'],
            $inputType,
            (bool) ($field['is_required'] ?? false),
            [
                'options' => $options,
                'section_id' => $section['id'],
                'section_title' => $section['title'],
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    protected function mapCustomField(array $field): array
    {
        $inputType = match ((string) ($field['input_type'] ?? 'Teks')) {
            'Paragraf' => 'textarea',
            'Angka' => 'number',
            'Uang' => 'money',
            'Tanggal' => 'date',
            'File' => 'file',
            'Pilihan' => 'select',
            default => 'text',
        };

        return $this->field(
            'custom_'.(string) $field['id'],
            (string) $field['label'],
            $inputType,
            (bool) ($field['is_required'] ?? false),
            [
                'section_title' => $field['category'] ?? 'Informasi Tambahan',
                'options' => $inputType === 'select'
                    ? collect($field['options'] ?? [])
                        ->map(fn (array $option): array => [
                            'value' => (string) ($option['value'] ?? ''),
                            'label' => (string) ($option['label'] ?? $option['value'] ?? ''),
                        ])
                        ->filter(fn (array $option): bool => filled($option['value']) && filled($option['label']))
                        ->values()
                        ->all()
                    : [],
            ],
        );
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function majorOptions(): array
    {
        return Major::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Major $major): array => [
                'value' => $major->id,
                'label' => $major->name,
            ])
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function admissionPathOptions(PpdbWebSetting $setting): array
    {
        return collect(data_get($setting->special_programs, 'admission_paths', []))
            ->filter(fn (array $path): bool => (bool) ($path['is_active'] ?? false))
            ->map(fn (array $path): array => [
                'value' => (string) $path['id'],
                'label' => (string) $path['name'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function educationProgramOptions(PpdbWebSetting $setting): array
    {
        return collect(data_get($setting->special_programs, 'education_programs', []))
            ->filter(fn (array $program): bool => (bool) ($program['is_active'] ?? false))
            ->map(fn (array $program): array => [
                'value' => (string) $program['id'],
                'label' => (string) $program['name'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function educationLevelOptions(): array
    {
        return EducationLevel::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (EducationLevel $educationLevel): array => [
                'value' => $educationLevel->id,
                'label' => $educationLevel->name,
            ])
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function occupationOptions(): array
    {
        return Occupation::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Occupation $occupation): array => [
                'value' => $occupation->id,
                'label' => $occupation->name,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function field(
        string $key,
        string $label,
        string $inputType,
        bool $required,
        array $extra = [],
    ): array {
        return array_merge([
            'key' => $key,
            'label' => $label,
            'input_type' => $inputType,
            'required' => $required,
            'options' => [],
            'required_when' => null,
            'visibility_when' => null,
        ], $extra);
    }

    protected function publicSectionDescription(string $sectionId, string $fallback): string
    {
        return match ($sectionId) {
            'form-data-pendidikan' => 'Pilih tujuan pendaftaran dan program pendidikan yang sesuai.',
            'form-data-diri' => 'Lengkapi data tambahan calon siswa sesuai kondisi saat ini.',
            'form-kesehatan' => 'Isi informasi kesehatan agar sekolah dapat menyiapkan layanan yang tepat.',
            'form-orang-tua' => 'Lengkapi data orang tua atau wali yang dapat dihubungi panitia.',
            'form-dokumen' => 'Unggah dokumen yang diminta dalam format yang jelas dan mudah dibaca.',
            default => $fallback,
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function studentAttributesFromRegistration(PpdbRegistration $registration, string $cardNumber): array
    {
        $submitted = $registration->submitted_data ?? [];
        $majorId = data_get($submitted, 'jurusan.value');
        $academicYearId = $registration->academic_year_id;
        $gradeLevelId = GradeLevel::query()->orderBy('sort_order')->value('id');
        $classroomId = $this->resolveClassroomId($academicYearId, $gradeLevelId, $majorId);

        return [
            'institution_id' => $registration->institution_id,
            'previous_school_name' => data_get($submitted, 'asal-sekolah') ?: null,
            'previous_school_npsn' => data_get($submitted, 'npsn') ?: null,
            'identity_number' => data_get($submitted, 'nik-kia') ?: null,
            'kip_number' => data_get($submitted, 'kip') ?: null,
            'full_name' => $registration->applicant_name,
            'birth_place' => data_get($submitted, 'birth_place'),
            'birth_date' => data_get($submitted, 'birth_date'),
            'gender' => data_get($submitted, 'gender.value', data_get($submitted, 'gender')),
            'address' => data_get($submitted, 'address'),
            'email' => $registration->applicant_email,
            'phone' => $registration->applicant_phone,
            'nis' => $this->nextStudentNumber('nis'),
            'nisn' => data_get($submitted, 'nisn') ?: $this->nextStudentNumber('nisn'),
            'academic_year_id' => $academicYearId,
            'grade_level_id' => $gradeLevelId,
            'classroom_id' => $classroomId,
            'major_id' => $majorId ?: null,
            'dorm_room_id' => null,
            'status' => UserStatus::Active->value,
            'card_number' => $cardNumber,
            'card_uid' => null,
            'father_name' => data_get($submitted, 'nama-ayah'),
            'father_identity_number' => data_get($submitted, 'nik-ayah'),
            'father_phone' => data_get($submitted, 'hp-ayah'),
            'father_occupation_id' => $this->occupationIdFromSubmittedValue(data_get($submitted, 'pekerjaan-ayah')),
            'mother_name' => data_get($submitted, 'nama-ibu'),
            'mother_identity_number' => data_get($submitted, 'nik-ibu'),
            'mother_phone' => data_get($submitted, 'hp-ibu'),
            'mother_occupation_id' => $this->occupationIdFromSubmittedValue(data_get($submitted, 'pekerjaan-ibu')),
            'tag_ids' => [],
        ];
    }

    protected function resolveClassroomId(?string $academicYearId, ?string $gradeLevelId, ?string $majorId): ?string
    {
        return Classroom::query()
            ->when($academicYearId, fn ($builder) => $builder->where('academic_year_id', $academicYearId))
            ->when($gradeLevelId, fn ($builder) => $builder->where('grade_level_id', $gradeLevelId))
            ->when($majorId, function ($builder) use ($majorId): void {
                $builder->where(function ($classroomQuery) use ($majorId): void {
                    $classroomQuery->where('major_id', $majorId)->orWhereNull('major_id');
                });
            })
            ->orderByRaw('CASE WHEN major_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sort_order')
            ->value('id');
    }

    protected function occupationIdFromSubmittedValue(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $id = is_array($value) ? data_get($value, 'value') : $value;

        if (filled($id) && Occupation::query()->whereKey((string) $id)->exists()) {
            return (string) $id;
        }

        $label = is_array($value) ? data_get($value, 'label') : $value;
        $text = Str::lower(trim((string) $label));

        return Occupation::query()
            ->get(['id', 'name'])
            ->first(fn ($occupation): bool => Str::contains($text, Str::lower($occupation->name)) || Str::contains(Str::lower($occupation->name), $text))?->id;
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function normalizeMoneyValuesBeforeValidation(array $fields, array $values): array
    {
        foreach ($fields as $field) {
            if (($field['input_type'] ?? null) !== 'money') {
                continue;
            }

            $key = (string) $field['key'];

            if (array_key_exists($key, $values)) {
                $values[$key] = $this->normalizeMoneyValue($values[$key]);
            }
        }

        return $values;
    }

    protected function normalizeMoneyValue(mixed $value): ?int
    {
        if (blank($value)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits === '' ? null : (int) $digits;
    }

    protected function nextStudentNumber(string $field): string
    {
        $sequence = Student::query()->count() + 1;

        return str_pad((string) $sequence, $field === 'nisn' ? 10 : 6, '0', STR_PAD_LEFT);
    }

    protected function nextCardNumber(PpdbRegistration $registration): string
    {
        $prefix = '10'.Carbon::now()->format('ymd');
        $sequence = MemberCard::query()->count() + 1;

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }

    protected function ppdbUploadDisk(): string
    {
        return (string) config('cendekia.storage.ppdb_upload_disk', config('cendekia.storage.document_disk', 'minio'));
    }

    /**
     * @param  array<string, mixed>  $field
     */
    protected function ppdbUploadDirectory(PpdbWebSetting $setting, array $field, string $registrationNumber): string
    {
        $setting->loadMissing(['institution', 'academicYear']);

        $institutionSegment = Str::slug((string) ($setting->institution?->code ?: $setting->institution_id));
        $academicYearSegment = Str::slug(str_replace('/', '-', (string) ($setting->academicYear?->name ?: now()->format('Y'))));
        $fieldSegment = Str::slug((string) ($field['key'] ?? $field['label'] ?? 'dokumen'));

        return implode('/', [
            'documents',
            'ppdb',
            $institutionSegment !== '' ? $institutionSegment : 'unknown-institution',
            $academicYearSegment !== '' ? $academicYearSegment : now()->format('Y'),
            $registrationNumber,
            $fieldSegment !== '' ? $fieldSegment : 'dokumen',
        ]);
    }
}
