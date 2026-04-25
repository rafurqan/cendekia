<?php

namespace App\Services;

use App\Enums\Gender;
use App\Models\Major;
use App\Models\PpdbRegistration;
use App\Models\PpdbWebSetting;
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

            return PpdbRegistration::query()->create([
                'institution_id' => $setting->institution_id,
                'ppdb_web_setting_id' => $setting->id,
                'academic_year_id' => $setting->academic_year_id,
                'registration_number' => $this->nextRegistrationNumber($setting),
                'applicant_name' => (string) ($validatedValues['full_name'] ?? 'Pendaftar PPDB'),
                'applicant_email' => filled($validatedValues['email'] ?? null) ? (string) $validatedValues['email'] : null,
                'applicant_phone' => filled($validatedValues['phone'] ?? null) ? (string) $validatedValues['phone'] : null,
                'submitted_data' => $submittedData,
                'form_schema_snapshot' => [
                    'sections' => $form['sections'],
                ],
                'submitted_at' => now(),
            ]);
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
