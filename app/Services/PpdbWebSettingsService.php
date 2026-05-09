<?php

namespace App\Services;

use App\Events\ActivityOccurred;
use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\PpdbWebSetting;
use App\Models\StaffInstitution;
use App\Support\Ppdb\PpdbWebSettingDefaults;
use App\Support\Ppdb\RichTextContent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PpdbWebSettingsService
{
    public function forInstitutionOrDefault(StaffInstitution $institution): PpdbWebSetting
    {
        $setting = PpdbWebSetting::query()
            ->where('institution_id', $institution->id)
            ->first();

        if ($setting instanceof PpdbWebSetting) {
            return $setting->fresh(['institution', 'academicYear']);
        }

        return new PpdbWebSetting([
            'institution_id' => $institution->id,
            ...PpdbWebSettingDefaults::make($institution, $this->activeAcademicYear()),
        ]);
    }

    public function forInstitution(StaffInstitution $institution): PpdbWebSetting
    {
        $setting = PpdbWebSetting::query()->firstOrCreate(
            ['institution_id' => $institution->id],
            PpdbWebSettingDefaults::make($institution, $this->activeAcademicYear()),
        );

        if (blank($setting->academic_year_id) && $this->activeAcademicYear()) {
            $setting->update([
                'academic_year_id' => $this->activeAcademicYear()?->id,
            ]);
        }

        return $setting->fresh(['institution', 'academicYear']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveProfile(PpdbWebSetting $setting, array $attributes): PpdbWebSetting
    {
        return DB::transaction(function () use ($setting, $attributes): PpdbWebSetting {
            $updates = Arr::only($attributes, [
                'academic_year_id',
                'site_title',
                'school_phone',
                'school_address',
                'school_email',
                'registration_contact_name',
                'registration_contact_phone',
                'ppdb_status',
                'sort_order',
                'website_url',
            ]);

            if (($attributes['remove_logo'] ?? false) && filled($setting->logo_path)) {
                Storage::disk($this->mediaDisk())->delete($setting->logo_path);
                $updates['logo_path'] = null;
            }

            if (($attributes['logo'] ?? null) instanceof UploadedFile) {
                if (filled($setting->logo_path)) {
                    Storage::disk($this->mediaDisk())->delete($setting->logo_path);
                }

                $updates['logo_path'] = $attributes['logo']->store('ppdb-logos', $this->mediaDisk());
            }

            $setting->update($updates);

            event(new ActivityOccurred(
                eventName: 'ppdb.web-settings.profile.updated',
                category: 'members',
                description: 'Pengaturan profil PPDB diperbarui.',
                actor: Auth::user(),
                subject: $setting->fresh(),
                changes: Arr::except($updates, ['logo_path']),
                context: [
                    'institution_id' => $setting->institution_id,
                ],
            ));

            return $setting->fresh(['institution', 'academicYear']);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveCollections(
        PpdbWebSetting $setting,
        array $attributes,
        string $eventName,
        string $description,
    ): PpdbWebSetting {
        return DB::transaction(function () use ($setting, $attributes, $eventName, $description): PpdbWebSetting {
            $updates = [];

            if (array_key_exists('homepage_use_template', $attributes)) {
                $updates['homepage_use_template'] = (bool) $attributes['homepage_use_template'];
            }

            if (array_key_exists('homepage_steps', $attributes)) {
                $updates['homepage_steps'] = $this->normalizeHomepageSteps(
                    $setting,
                    (array) $attributes['homepage_steps'],
                );
            }

            if (array_key_exists('schedule_items', $attributes)) {
                $updates['schedule_items'] = $this->normalizeScheduleItems(
                    (array) $attributes['schedule_items'],
                    (array) data_get($attributes, 'special_programs.fee_types', data_get($setting->special_programs, 'fee_types', [])),
                    (array) data_get($attributes, 'special_programs.admission_paths', data_get($setting->special_programs, 'admission_paths', [])),
                );
            }

            if (array_key_exists('custom_statuses', $attributes)) {
                $updates['custom_statuses'] = $this->normalizeCustomStatuses((array) $attributes['custom_statuses']);
            }

            if (array_key_exists('standard_form_sections', $attributes)) {
                $updates['standard_form_sections'] = $this->normalizeStandardFormSections((array) $attributes['standard_form_sections']);
            }

            if (array_key_exists('custom_form_sections', $attributes)) {
                $updates['custom_form_sections'] = $this->normalizeCustomFormSections((array) $attributes['custom_form_sections']);
            }

            if (array_key_exists('special_programs', $attributes)) {
                $updates['special_programs'] = $this->normalizeSpecialPrograms((array) $attributes['special_programs']);
            }

            if (array_key_exists('requirement_sections', $attributes)) {
                $updates['requirement_sections'] = $this->normalizeContentSection(
                    $setting,
                    'requirement_sections',
                    (array) $attributes['requirement_sections'],
                );
            }

            if (array_key_exists('information_sections', $attributes)) {
                $updates['information_sections'] = $this->normalizeContentSection(
                    $setting,
                    'information_sections',
                    (array) $attributes['information_sections'],
                );
            }

            if (array_key_exists('re_registration_steps', $attributes)) {
                $updates['re_registration_steps'] = $this->normalizeReRegistrationSteps(
                    (array) $attributes['re_registration_steps'],
                    (array) data_get($updates, 'special_programs.fee_types', data_get($setting->special_programs, 'fee_types', [])),
                );
            }

            $setting->update($updates);

            event(new ActivityOccurred(
                eventName: $eventName,
                category: 'members',
                description: $description,
                actor: Auth::user(),
                subject: $setting->fresh(),
                changes: $updates,
                context: [
                    'institution_id' => $setting->institution_id,
                ],
            ));

            return $setting->fresh(['institution', 'academicYear']);
        });
    }

    protected function mediaDisk(): string
    {
        return (string) config('cendekia.storage.media_disk', 'public');
    }

    protected function activeAcademicYear(): ?AcademicYear
    {
        return AcademicYear::query()
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->first();
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeHomepageSteps(PpdbWebSetting $setting, array $steps): array
    {
        $normalized = collect($steps)
            ->map(function (array $step, int $index): array {
                $illustrationPath = blank($step['illustration_path'] ?? null)
                    ? null
                    : (string) $step['illustration_path'];
                $lottieUrl = blank($step['lottie_url'] ?? null)
                    ? null
                    : (string) $step['lottie_url'];
                $illustrationType = (string) ($step['illustration_type'] ?? 'none');

                if ($illustrationType === 'image' && blank($illustrationPath)) {
                    $illustrationType = 'none';
                }

                if ($illustrationType === 'lottie' && blank($lottieUrl)) {
                    $illustrationType = 'none';
                }

                return [
                    'id' => (string) ($step['id'] ?? Str::uuid()),
                    'order' => $index + 1,
                    'name' => trim((string) ($step['name'] ?? 'Tahap '.($index + 1))),
                    'description' => trim((string) ($step['description'] ?? '')),
                    'illustration_type' => $illustrationType,
                    'illustration_path' => $illustrationType === 'image' ? $illustrationPath : null,
                    'lottie_url' => $illustrationType === 'lottie' ? $lottieUrl : null,
                    'icon' => trim((string) ($step['icon'] ?? 'clipboard')),
                    'is_visible' => (bool) ($step['is_visible'] ?? false),
                ];
            })
            ->filter(fn (array $step): bool => filled($step['name']))
            ->values()
            ->all();

        $this->deleteRemovedPaths(
            collect($setting->homepage_steps ?? [])->pluck('illustration_path')->filter()->all(),
            collect($normalized)->pluck('illustration_path')->filter()->all(),
        );

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $feeTypes
     * @param  array<int, array<string, mixed>>  $admissionPaths
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeScheduleItems(array $items, array $feeTypes, array $admissionPaths): array
    {
        $activePaths = collect($admissionPaths)
            ->filter(fn (array $path): bool => (bool) ($path['is_active'] ?? false))
            ->keyBy(fn (array $path): string => (string) $path['id']);

        $majors = $this->majorLookup();

        return collect($items)
            ->map(function (array $item) use ($feeTypes, $activePaths, $majors): array {
                $quotaType = (string) ($item['quota_type'] ?? 'global');
                $pathQuotas = $quotaType === 'per_path'
                    ? collect($item['path_quotas'] ?? [])
                        ->map(function (array $quota) use ($activePaths): array {
                            $pathId = (string) ($quota['admission_path_id'] ?? '');
                            $path = $activePaths->get($pathId);

                            return [
                                'admission_path_id' => $pathId,
                                'admission_path_name' => (string) ($path['name'] ?? ($quota['admission_path_name'] ?? 'Jalur Penerimaan')),
                                'quota' => max(0, (int) ($quota['quota'] ?? 0)),
                            ];
                        })
                        ->filter(fn (array $quota): bool => filled($quota['admission_path_id']))
                        ->values()
                        ->all()
                    : [];

                $feeScope = (string) ($item['fee_scope'] ?? 'all_majors');
                $majorPrices = $feeScope === 'per_major'
                    ? collect($item['major_prices'] ?? [])
                        ->map(function (array $price) use ($majors): array {
                            $majorId = (string) ($price['major_id'] ?? '');
                            $major = $majors->get($majorId);

                            return [
                                'major_id' => $majorId,
                                'major_name' => (string) ($major['name'] ?? ($price['major_name'] ?? 'Jurusan')),
                                'amount' => max(0, (int) ($price['amount'] ?? 0)),
                            ];
                        })
                        ->filter(fn (array $price): bool => filled($price['major_id']))
                        ->values()
                        ->all()
                    : [];

                $billingTypeId = blank($item['billing_type_id'] ?? null)
                    ? null
                    : (string) $item['billing_type_id'];

                return [
                    'id' => (string) ($item['id'] ?? Str::uuid()),
                    'name' => trim((string) ($item['name'] ?? 'Gelombang PPDB')),
                    'start_date' => blank($item['start_date'] ?? null) ? null : (string) $item['start_date'],
                    'end_date' => blank($item['end_date'] ?? null) ? null : (string) $item['end_date'],
                    'quota_type' => in_array($quotaType, ['global', 'per_path'], true) ? $quotaType : 'global',
                    'quota_total' => max(0, (int) ($item['quota_total'] ?? 0)),
                    'path_quotas' => $pathQuotas,
                    'fee_scope' => in_array($feeScope, ['all_majors', 'per_major'], true) ? $feeScope : 'all_majors',
                    'billing_type_id' => $billingTypeId,
                    'billing_type_name' => $this->resolveFeeTypeName($feeTypes, $billingTypeId, (string) ($item['billing_type_name'] ?? '')),
                    'billing_status_position' => filled($item['billing_status_position'] ?? null)
                        ? (string) $item['billing_status_position']
                        : 'after_registration',
                    'fee_amount' => max(0, (int) ($item['fee_amount'] ?? 0)),
                    'original_fee_amount' => max(0, (int) ($item['original_fee_amount'] ?? 0)),
                    'minimum_payment' => max(0, (int) ($item['minimum_payment'] ?? 0)),
                    'notes' => trim((string) ($item['notes'] ?? '')),
                    'major_prices' => $majorPrices,
                    'status' => (string) ($item['status'] ?? 'inactive') === 'active' ? 'active' : 'inactive',
                    'is_public' => (bool) ($item['is_public'] ?? true),
                ];
            })
            ->filter(fn (array $item): bool => filled($item['name']))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $statuses
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeCustomStatuses(array $statuses): array
    {
        return collect($statuses)
            ->sortBy(fn (array $status): int => max(1, (int) ($status['order'] ?? 1)))
            ->values()
            ->map(function (array $status, int $index): array {
                return [
                    'id' => (string) ($status['id'] ?? Str::uuid()),
                    'name' => trim((string) ($status['name'] ?? 'Status Baru')),
                    'order' => $index + 1,
                    'is_active' => (bool) ($status['is_active'] ?? ($status['status'] ?? 'active') === 'active'),
                    'applicant_total' => max(0, (int) ($status['applicant_total'] ?? 0)),
                    'created_at' => filled($status['created_at'] ?? null)
                        ? (string) $status['created_at']
                        : now()->toIso8601String(),
                ];
            })
            ->filter(fn (array $status): bool => filled($status['name']))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeStandardFormSections(array $sections): array
    {
        return collect($sections)
            ->map(function (array $section, int $sectionIndex): array {
                return [
                    'id' => (string) ($section['id'] ?? 'section-'.($sectionIndex + 1)),
                    'title' => trim((string) ($section['title'] ?? 'Bagian '.($sectionIndex + 1))),
                    'description' => trim((string) ($section['description'] ?? '')),
                    'fields' => collect($section['fields'] ?? [])
                        ->map(function (array $field, int $fieldIndex): array {
                            return [
                                'key' => (string) ($field['key'] ?? 'field-'.($fieldIndex + 1)),
                                'label' => trim((string) ($field['label'] ?? 'Field '.($fieldIndex + 1))),
                                'is_visible' => (bool) ($field['is_visible'] ?? false),
                                'is_required' => (bool) ($field['is_required'] ?? false),
                                'admission_path' => trim((string) ($field['admission_path'] ?? 'Semua jalur')),
                            ];
                        })
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeCustomFormSections(array $fields): array
    {
        return collect($fields)
            ->map(function (array $field): array {
                $inputType = trim((string) ($field['input_type'] ?? 'Teks'));
                $options = $inputType === 'Pilihan'
                    ? $this->normalizeCustomFieldOptions($field)
                    : [];

                return [
                    'id' => (string) ($field['id'] ?? Str::uuid()),
                    'label' => trim((string) ($field['label'] ?? 'Field Kustom')),
                    'category' => trim((string) ($field['category'] ?? 'Data Diri Calon Siswa')),
                    'input_type' => $inputType,
                    'is_visible' => (bool) ($field['is_visible'] ?? false),
                    'is_required' => (bool) ($field['is_required'] ?? false),
                    'admission_path' => trim((string) ($field['admission_path'] ?? 'Semua')),
                    'options' => $options,
                ];
            })
            ->filter(fn (array $field): bool => filled($field['label']))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $programs
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function normalizeSpecialPrograms(array $programs): array
    {
        return [
            'admission_paths' => collect($programs['admission_paths'] ?? [])
                ->map(function (array $path): array {
                    return [
                        'id' => (string) ($path['id'] ?? Str::uuid()),
                        'name' => trim((string) ($path['name'] ?? 'Jalur Penerimaan')),
                        'discount_type' => trim((string) ($path['discount_type'] ?? 'nominal')),
                        'amount' => max(0, (int) ($path['amount'] ?? 0)),
                        'is_active' => (bool) ($path['is_active'] ?? true),
                    ];
                })
                ->filter(fn (array $path): bool => filled($path['name']))
                ->values()
                ->all(),
            'education_programs' => collect($programs['education_programs'] ?? [])
                ->map(function (array $program): array {
                    return [
                        'id' => (string) ($program['id'] ?? Str::uuid()),
                        'name' => trim((string) ($program['name'] ?? 'Program')),
                        'is_active' => (bool) ($program['is_active'] ?? true),
                    ];
                })
                ->filter(fn (array $program): bool => filled($program['name']))
                ->values()
                ->all(),
            'fee_types' => collect($programs['fee_types'] ?? [])
                ->map(function (array $feeType): array {
                    return [
                        'id' => (string) ($feeType['id'] ?? Str::uuid()),
                        'name' => trim((string) ($feeType['name'] ?? 'Jenis Tagihan')),
                        'is_active' => (bool) ($feeType['is_active'] ?? true),
                    ];
                })
                ->filter(fn (array $feeType): bool => filled($feeType['name']))
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    protected function normalizeContentSection(
        PpdbWebSetting $setting,
        string $attribute,
        array $section,
    ): array {
        $normalizedBlocks = collect($section['blocks'] ?? [])
            ->map(function (array $block): array {
                $type = (string) ($block['type'] ?? 'text');
                $normalizedType = in_array($type, ['text', 'image'], true) ? $type : 'text';

                return [
                    'id' => (string) ($block['id'] ?? Str::uuid()),
                    'type' => $normalizedType,
                    'content' => $normalizedType === 'text' ? RichTextContent::fromEditor((string) ($block['content'] ?? '')) : '',
                    'image_path' => blank($block['image_path'] ?? null) ? null : (string) $block['image_path'],
                ];
            })
            ->filter(function (array $block): bool {
                if ($block['type'] === 'image') {
                    return filled($block['image_path']);
                }

                return ! RichTextContent::isBlank((string) $block['content']);
            })
            ->values()
            ->all();

        $this->deleteRemovedPaths(
            collect(data_get($setting->{$attribute}, 'blocks', []))->pluck('image_path')->filter()->all(),
            collect($normalizedBlocks)->pluck('image_path')->filter()->all(),
        );

        return [
            'blocks' => $normalizedBlocks,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     * @param  array<int, array<string, mixed>>  $feeTypes
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeReRegistrationSteps(array $steps, array $feeTypes): array
    {
        $majors = $this->majorLookup();

        return collect($steps)
            ->map(function (array $step) use ($feeTypes, $majors): array {
                $majorId = blank($step['major_id'] ?? null) ? null : (string) $step['major_id'];
                $billingTypeId = blank($step['fee_type_id'] ?? null) ? null : (string) $step['fee_type_id'];

                return [
                    'id' => (string) ($step['id'] ?? Str::uuid()),
                    'major_id' => $majorId,
                    'major_name' => $this->resolveMajorName($majors, $majorId, (string) ($step['major_name'] ?? '')),
                    'fee_type_id' => $billingTypeId,
                    'fee_type_name' => $this->resolveFeeTypeName($feeTypes, $billingTypeId, (string) ($step['fee_type_name'] ?? ($step['fee_type'] ?? ''))),
                    'amount' => max(0, (int) ($step['amount'] ?? 0)),
                    'notes' => trim((string) ($step['notes'] ?? '')),
                ];
            })
            ->filter(fn (array $step): bool => filled($step['fee_type_name']))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, array{value: string, label: string}>
     */
    protected function normalizeCustomFieldOptions(array $field): array
    {
        $candidates = $field['options'] ?? $field['option_values'] ?? $field['options_text'] ?? [];

        $options = collect(is_array($candidates) ? $candidates : preg_split('/\r\n|\r|\n|,/', (string) $candidates))
            ->map(function (mixed $option): array {
                if (is_array($option)) {
                    $label = trim((string) ($option['label'] ?? $option['value'] ?? ''));
                    $value = trim((string) ($option['value'] ?? Str::slug($label)));

                    return [
                        'value' => $value,
                        'label' => $label,
                    ];
                }

                $label = trim((string) $option);

                return [
                    'value' => Str::slug($label),
                    'label' => $label,
                ];
            })
            ->filter(fn (array $option): bool => filled($option['label']) && filled($option['value']))
            ->values()
            ->all();

        return $options;
    }

    /**
     * @return Collection<string, array{id: string, name: string}>
     */
    protected function majorLookup()
    {
        return Major::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Major $major): array => [
                $major->id => [
                    'id' => $major->id,
                    'name' => $major->name,
                ],
            ]);
    }

    /**
     * @param  array<int, string>  $existingPaths
     * @param  array<int, string>  $keptPaths
     */
    protected function deleteRemovedPaths(array $existingPaths, array $keptPaths): void
    {
        collect($existingPaths)
            ->diff($keptPaths)
            ->filter()
            ->each(fn (string $path) => Storage::disk($this->mediaDisk())->delete($path));
    }

    /**
     * @param  array<int, array<string, mixed>>  $feeTypes
     */
    protected function resolveFeeTypeName(array $feeTypes, ?string $feeTypeId, string $fallback): string
    {
        if (filled($feeTypeId)) {
            $matched = collect($feeTypes)
                ->first(fn (array $feeType): bool => (string) ($feeType['id'] ?? '') === $feeTypeId);

            if ($matched) {
                return (string) ($matched['name'] ?? $fallback);
            }
        }

        if (filled($fallback)) {
            return trim($fallback);
        }

        return 'Jenis Tagihan';
    }

    /**
     * @param  Collection<string, array{id: string, name: string}>  $majors
     */
    protected function resolveMajorName($majors, ?string $majorId, string $fallback): string
    {
        if (filled($majorId) && $majors->has($majorId)) {
            return (string) data_get($majors->get($majorId), 'name', $fallback);
        }

        if (filled($fallback)) {
            return trim($fallback);
        }

        return 'Jurusan';
    }
}
