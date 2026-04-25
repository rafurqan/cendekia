<?php

namespace App\Services;

use App\Enums\Gender;
use App\Enums\UserStatus;
use App\Models\Classroom;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\MemberCard;
use App\Models\Occupation;
use App\Models\PpdbRegistration;
use App\Models\PpdbWebSetting;
use App\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    public function statusLabel(?string $status): string
    {
        return $this->statusOptions()[$status ?? ''] ?? 'Status tidak dikenal';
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
     * @return array{sections: array<int, array<string, mixed>>, fields: array<string, array<string, mixed>>}
     */
    public function buildPublicForm(PpdbWebSetting $setting): array
    {
        $sections = collect()
            ->push($this->coreSection())
            ->merge($this->standardSections($setting))
            ->merge($this->customSections($setting))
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
            $submittedData = [];

            foreach ($form['fields'] as $field) {
                $key = $field['key'];

                if ($field['input_type'] === 'file') {
                    $file = $validatedUploads[$key] ?? null;

                    if ($file instanceof UploadedFile) {
                        $submittedData[$key] = $this->storeUpload($setting, $field, $file);
                    }

                    continue;
                }

                $submittedData[$key] = $this->normalizeStoredValue(
                    $field,
                    Arr::get($validatedValues, $key),
                );
            }

            $paymentSnapshot = $this->paymentSnapshotForSubmission($setting, $submittedData);

            return PpdbRegistration::query()->create([
                'institution_id' => $setting->institution_id,
                'ppdb_web_setting_id' => $setting->id,
                'academic_year_id' => $setting->academic_year_id,
                'registration_number' => $this->nextRegistrationNumber($setting),
                'applicant_name' => (string) ($validatedValues['full_name'] ?? 'Pendaftar PPDB'),
                'applicant_email' => filled($validatedValues['email'] ?? null) ? (string) $validatedValues['email'] : null,
                'applicant_phone' => filled($validatedValues['phone'] ?? null) ? (string) $validatedValues['phone'] : null,
                'status' => 'new',
                'payment_snapshot' => $paymentSnapshot,
                'payment_status' => $paymentSnapshot['amount'] <= 0 ? 'free' : 'unpaid',
                'payment_amount' => $paymentSnapshot['amount'],
                'minimum_payment_amount' => $paymentSnapshot['minimum_payment'],
                'paid_amount' => 0,
                'submitted_data' => $submittedData,
                'form_schema_snapshot' => [
                    'sections' => $form['sections'],
                ],
                'submitted_at' => now(),
            ]);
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
                'notes' => 'Belum ada setting jadwal/biaya aktif saat pendaftaran dikirim.',
            ];
        }

        $amount = (int) ($schedule['fee_amount'] ?? 0);

        if (($schedule['fee_scope'] ?? 'all_majors') === 'per_major' && filled($majorId)) {
            $majorPrice = collect($schedule['major_prices'] ?? [])
                ->first(fn (array $price): bool => (string) ($price['major_id'] ?? '') === $majorId);

            if ($majorPrice) {
                $amount = (int) ($majorPrice['amount'] ?? $amount);
            }
        }

        return [
            'schedule_id' => (string) ($schedule['id'] ?? ''),
            'schedule_name' => (string) ($schedule['name'] ?? 'Gelombang PPDB'),
            'billing_type_id' => blank($schedule['billing_type_id'] ?? null) ? null : (string) $schedule['billing_type_id'],
            'billing_type_name' => (string) ($schedule['billing_type_name'] ?? 'Biaya Pendaftaran'),
            'amount' => max(0, $amount),
            'original_amount' => max(0, (int) ($schedule['original_fee_amount'] ?? 0)),
            'minimum_payment' => max(0, (int) ($schedule['minimum_payment'] ?? 0)),
            'fee_scope' => (string) ($schedule['fee_scope'] ?? 'all_majors'),
            'notes' => trim((string) ($schedule['notes'] ?? '')),
        ];
    }

    public function markPayment(PpdbRegistration $registration, string $paymentStatus, int $paidAmount): PpdbRegistration
    {
        Validator::make([
            'payment_status' => $paymentStatus,
            'paid_amount' => $paidAmount,
        ], [
            'payment_status' => ['required', 'string', Rule::in(array_keys($this->paymentStatusOptions()))],
            'paid_amount' => ['required', 'integer', 'min:0'],
        ])->validate();

        $registration->forceFill([
            'payment_status' => $paymentStatus,
            'paid_amount' => $paymentStatus === 'free' ? 0 : $paidAmount,
            'paid_at' => in_array($paymentStatus, ['paid', 'free'], true) ? now() : null,
        ])->save();

        return $registration->fresh(['institution', 'academicYear', 'student.memberCard']);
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

            return $registration->fresh(['student.memberCard', 'converter']);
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
        $rules = [];
        $attributes = [];

        foreach ($fields as $field) {
            $key = (string) $field['key'];
            $attributes[$field['input_type'] === 'file' ? 'uploads.'.$key : 'values.'.$key] = $field['label'];

            if ($field['input_type'] === 'file') {
                $rules['uploads.'.$key] = array_filter([
                    $field['required'] ? 'required' : 'nullable',
                    'file',
                    'max:10240',
                ]);

                continue;
            }

            $rules['values.'.$key] = array_merge(
                [$field['required'] ? 'required' : 'nullable'],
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

        return $value;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, string|int|null>
     */
    protected function storeUpload(PpdbWebSetting $setting, array $field, UploadedFile $file): array
    {
        $path = $file->store(
            'ppdb-registrations/'.$setting->institution_id,
            $this->mediaDisk(),
        );

        return [
            'path' => $path,
            'disk' => $this->mediaDisk(),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'label' => $field['label'],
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

    /**
     * @return array<string, mixed>
     */
    protected function coreSection(): array
    {
        return [
            'id' => 'data-pokok',
            'title' => 'Data Pokok Pendaftar',
            'description' => 'Data dasar calon siswa yang selalu diminta pada pendaftaran PPDB.',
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
                    'description' => $section['description'] ?? null,
                    'fields' => $fields,
                ];
            })
            ->filter(fn (array $section): bool => count($section['fields']) > 0)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function customSections(PpdbWebSetting $setting): array
    {
        return collect($setting->custom_form_sections ?? [])
            ->filter(fn (array $field): bool => (bool) ($field['is_visible'] ?? false))
            ->groupBy(fn (array $field): string => (string) ($field['category'] ?? 'Informasi Tambahan'))
            ->map(function (Collection $fields, string $category): array {
                return [
                    'id' => 'custom-'.Str::slug($category),
                    'title' => $category,
                    'description' => 'Field tambahan yang disiapkan khusus untuk kebutuhan instansi.',
                    'fields' => $fields
                        ->map(fn (array $field): array => $this->mapCustomField($field))
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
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
            'jurusan', 'jalur-penerimaan', 'sistem-pendidikan' => 'select',
            'email' => 'email',
            'pas-foto', 'kartu-keluarga', 'ijazah-keterangan-lulus' => 'file',
            'riwayat-kesehatan', 'address' => 'textarea',
            default => 'text',
        };

        $options = match ($key) {
            'jurusan' => $this->majorOptions(),
            'jalur-penerimaan' => $this->admissionPathOptions($setting),
            'sistem-pendidikan' => $this->educationProgramOptions($setting),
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
        ], $extra);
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
            'father_occupation_id' => $this->occupationIdFromText(data_get($submitted, 'pekerjaan-ayah')),
            'mother_name' => data_get($submitted, 'nama-ibu'),
            'mother_identity_number' => data_get($submitted, 'nik-ibu'),
            'mother_phone' => data_get($submitted, 'hp-ibu'),
            'mother_occupation_id' => $this->occupationIdFromText(data_get($submitted, 'pekerjaan-ibu')),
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

    protected function occupationIdFromText(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $text = Str::lower(trim((string) $value));

        return Occupation::query()
            ->get(['id', 'name'])
            ->first(fn ($occupation): bool => Str::contains($text, Str::lower($occupation->name)) || Str::contains(Str::lower($occupation->name), $text))?->id;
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

    protected function mediaDisk(): string
    {
        return (string) config('cendekia.storage.media_disk', 'public');
    }

    public function storedFileUrl(?array $fileMeta): ?string
    {
        $path = data_get($fileMeta, 'path');

        if (blank($path)) {
            return null;
        }

        return Storage::disk((string) data_get($fileMeta, 'disk', $this->mediaDisk()))->url((string) $path);
    }
}
