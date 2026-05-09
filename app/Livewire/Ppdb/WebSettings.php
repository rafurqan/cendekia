<?php

namespace App\Livewire\Ppdb;

use App\Enums\PermissionName;
use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\PpdbWebSetting;
use App\Models\StaffInstitution;
use App\Services\PpdbAnalyticsService;
use App\Services\PpdbWebSettingsService;
use App\Support\MasterData\MasterDataSelectOptions;
use App\Support\Ppdb\RichTextContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\FileNotPreviewableException;
use Livewire\WithFileUploads;

class WebSettings extends Component
{
    use WithFileUploads;

    protected const LOADING_TARGETS = [
        'applyAnalyticsFilters',
        'saveProfile',
        'removeLogo',
        'saveHomepageStepForm',
        'saveHomepage',
        'removeHomepageStep',
        'saveScheduleForm',
        'saveSchedules',
        'removeSchedule',
        'saveCustomStatusForm',
        'saveCustomStatuses',
        'removeCustomStatus',
        'saveStandardForm',
        'saveCustomFormField',
        'saveCustomForm',
        'removeCustomFormField',
        'saveAdmissionPathForm',
        'saveEducationProgramForm',
        'saveFeeTypeForm',
        'saveSpecialPrograms',
        'removeAdmissionPath',
        'removeEducationProgram',
        'removeFeeType',
        'saveRequirementBlockForm',
        'saveRequirementSection',
        'removeRequirementBlock',
        'saveInformationBlockForm',
        'saveInformationSection',
        'removeInformationBlock',
        'saveReRegistrationFeeForm',
        'saveReRegistration',
        'removeReRegistrationFee',
    ];

    public array $tabs = [
        ['key' => 'profil', 'label' => 'Profil'],
        ['key' => 'beranda', 'label' => 'Beranda'],
        ['key' => 'jadwal', 'label' => 'Jadwal'],
        ['key' => 'status-kustom', 'label' => 'Status Kustom'],
        ['key' => 'formulir-standar', 'label' => 'Formulir Standar'],
        ['key' => 'formulir-kustom', 'label' => 'Formulir Kustom'],
        ['key' => 'program-khusus', 'label' => 'Program Khusus'],
        ['key' => 'persyaratan', 'label' => 'Persyaratan'],
        ['key' => 'informasi', 'label' => 'Informasi'],
        ['key' => 'daftar-ulang', 'label' => 'Daftar Ulang'],
    ];

    public string $institutionId = '';

    public string $activeTab = 'profil';

    public string $activePanel = 'settings';

    public string $search = '';

    public int $perPage = 10;

    public bool $canUpdate = false;

    public string $activeModal = '';

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public string $analyticsStartDate = '';

    public string $analyticsEndDate = '';

    public array $analyticsSummary = [];

    public array $analyticsChart = [];

    public string $profileTitle = '';

    public string $profilePhone = '';

    public string $profileAddress = '';

    public string $profileEmail = '';

    public string $profileContactName = '';

    public string $profileContactPhone = '';

    public string $profileStatus = 'active';

    public string $profileAcademicYearId = '';

    public string $profileSortOrder = '1';

    public string $profileWebsiteUrl = '';

    public ?string $profileExistingLogoPath = null;

    public $profileLogo = null;

    public array $homepageSteps = [];

    public array $homepageStepForm = [];

    public string $editingHomepageStepId = '';

    public $homepageStepIllustrationImage = null;

    public array $scheduleItems = [];

    public array $scheduleForm = [];

    public string $editingScheduleId = '';

    public array $customStatuses = [];

    public array $customStatusForm = [];

    public string $editingCustomStatusId = '';

    public array $standardFormSections = [];

    public array $customFormSections = [];

    public array $customFieldForm = [];

    public string $editingCustomFieldId = '';

    public array $admissionPaths = [];

    public array $educationPrograms = [];

    public array $feeTypes = [];

    public array $admissionPathForm = [];

    public string $editingAdmissionPathId = '';

    public array $educationProgramForm = [];

    public string $editingEducationProgramId = '';

    public array $feeTypeForm = [];

    public string $editingFeeTypeId = '';

    public array $requirementBlocks = [];

    public array $requirementBlockForm = [];

    public string $editingRequirementBlockId = '';

    public $requirementBlockImage = null;

    public array $informationBlocks = [];

    public array $informationBlockForm = [];

    public string $editingInformationBlockId = '';

    public $informationBlockImage = null;

    public array $reRegistrationFees = [];

    public array $reRegistrationFeeForm = [];

    public string $editingReRegistrationFeeId = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::PpdbView->value);

        $this->canUpdate = Gate::allows(PermissionName::PpdbUpdate->value);
        $this->analyticsStartDate = now()->subDays(30)->toDateString();
        $this->analyticsEndDate = now()->toDateString();

        $this->resetLocalForms();

        $institution = $this->institutions()->first();

        if ($institution) {
            $this->institutionId = $institution->id;
            $this->loadSetting();
        } else {
            $this->loadAnalyticsSummary();
        }
    }

    public function settingsLoadingTargets(): string
    {
        return implode(',', self::LOADING_TARGETS);
    }

    public function render(): View
    {
        $currentInstitution = $this->currentInstitution();

        return view('livewire.ppdb.web-settings', [
            'institutions' => $this->institutions(),
            'academicYears' => $this->academicYears(),
            'currentInstitution' => $currentInstitution,
            'previewUrl' => $currentInstitution ? route('ppdb.public.show', $currentInstitution->code) : null,
            'ppdbStatusOptions' => $this->ppdbStatusOptions(),
            'discountTypeOptions' => $this->discountTypeOptions(),
            'billingStatusOptions' => $this->billingStatusOptions(),
            'customFieldCategoryOptions' => $this->customFieldCategoryOptions(),
            'customFieldInputTypeOptions' => $this->customFieldInputTypeOptions(),
            'majorOptions' => $this->majorOptions(),
            'admissionPathOptions' => $this->activeAdmissionPathOptions(),
            'feeTypeOptions' => $this->activeFeeTypeOptions(),
            'perPageOptions' => $this->perPageOptions(),
            'homepageRows' => $this->homepageRows(),
            'scheduleRows' => $this->scheduleRows(),
            'customStatusRows' => $this->customStatusRows(),
            'customFormRows' => $this->customFormRows(),
            'admissionPathRows' => $this->admissionPathRows(),
            'educationProgramRows' => $this->educationProgramRows(),
            'feeTypeRows' => $this->feeTypeRows(),
            'reRegistrationRows' => $this->reRegistrationRows(),
        ]);
    }

    public function updatedInstitutionId(): void
    {
        $this->search = '';
        $this->loadSetting();
    }

    public function switchTab(string $tab): void
    {
        if (! collect($this->tabs)->pluck('key')->contains($tab)) {
            return;
        }

        $this->activeTab = $tab;
        $this->activePanel = 'settings';
        $this->search = '';
        $this->bannerMessage = '';
    }

    public function switchPanel(string $panel): void
    {
        $this->activePanel = $panel === 'analytics' ? 'analytics' : 'settings';

        if ($this->activePanel === 'analytics') {
            $this->loadAnalyticsSummary();
        }
    }

    public function applyAnalyticsFilters(): void
    {
        $this->loadAnalyticsSummary();
    }

    public function saveProfile(): void
    {
        $this->authorizeUpdate();

        $validated = $this->validate([
            'profileTitle' => ['required', 'string', 'max:255'],
            'profilePhone' => ['nullable', 'string', 'max:50'],
            'profileAddress' => ['nullable', 'string', 'max:1000'],
            'profileEmail' => ['nullable', 'email', 'max:255'],
            'profileContactName' => ['nullable', 'string', 'max:255'],
            'profileContactPhone' => ['nullable', 'string', 'max:50'],
            'profileStatus' => ['required', Rule::in(array_keys($this->ppdbStatusOptions()))],
            'profileAcademicYearId' => ['nullable', 'exists:academic_years,id'],
            'profileSortOrder' => ['required', 'integer', 'min:1'],
            'profileWebsiteUrl' => ['nullable', 'url', 'max:255'],
            'profileLogo' => ['nullable', 'image', 'max:10240'],
        ]);

        $setting = $this->currentSettingModel();

        if (! $setting) {
            return;
        }

        $this->settingsService()->saveProfile($setting, [
            'academic_year_id' => $validated['profileAcademicYearId'] ?: null,
            'site_title' => $validated['profileTitle'],
            'school_phone' => $validated['profilePhone'],
            'school_address' => $validated['profileAddress'],
            'school_email' => $validated['profileEmail'],
            'registration_contact_name' => $validated['profileContactName'],
            'registration_contact_phone' => $validated['profileContactPhone'],
            'ppdb_status' => $validated['profileStatus'],
            'sort_order' => (int) $validated['profileSortOrder'],
            'website_url' => $validated['profileWebsiteUrl'],
            'logo' => $this->profileLogo,
        ]);

        $this->profileLogo = null;
        $this->loadSetting();
        $this->flashSuccess('Profil PPDB per instansi berhasil disimpan.');
    }

    public function removeLogo(): void
    {
        $this->authorizeUpdate();

        if ($this->profileExistingLogoPath === null && $this->profileLogo === null) {
            return;
        }

        if ($this->profileExistingLogoPath !== null) {
            $setting = $this->currentSettingModel();

            if ($setting) {
                $this->settingsService()->saveProfile($setting, [
                    'remove_logo' => true,
                ]);
            }

            $this->loadSetting();
        }

        $this->profileLogo = null;
        $this->profileExistingLogoPath = null;
        $this->flashSuccess('Logo PPDB dihapus.');
    }

    public function startAddingHomepageStep(): void
    {
        $this->authorizeUpdate();
        $this->editingHomepageStepId = '';
        $this->homepageStepForm = $this->newHomepageStepForm();
        $this->homepageStepIllustrationImage = null;
        $this->openFormModal('homepage-step');
    }

    public function editHomepageStep(string $stepId): void
    {
        $this->authorizeUpdate();

        $step = collect($this->homepageSteps)->firstWhere('id', $stepId);

        if (! $step) {
            return;
        }

        $this->editingHomepageStepId = $stepId;
        $this->homepageStepForm = [
            'id' => (string) $step['id'],
            'order' => (int) ($step['order'] ?? 1),
            'name' => (string) $step['name'],
            'description' => (string) ($step['description'] ?? ''),
            'illustration_type' => (string) ($step['illustration_type'] ?? 'none'),
            'illustration_path' => $step['illustration_path'] ?? null,
            'lottie_url' => (string) ($step['lottie_url'] ?? ''),
            'icon' => (string) ($step['icon'] ?? 'clipboard'),
            'is_visible' => (bool) ($step['is_visible'] ?? true),
        ];
        $this->homepageStepIllustrationImage = null;
        $this->openFormModal('homepage-step');
    }

    public function cancelHomepageStepForm(): void
    {
        $this->editingHomepageStepId = '';
        $this->homepageStepForm = $this->newHomepageStepForm();
        $this->homepageStepIllustrationImage = null;
        $this->closeFormModal();
    }

    public function saveHomepageStepForm(): void
    {
        $this->authorizeUpdate();

        $validated = $this->validate([
            'homepageStepForm.name' => ['required', 'string', 'max:255'],
            'homepageStepForm.order' => ['required', 'integer', 'min:1'],
            'homepageStepForm.description' => ['nullable', 'string', 'max:1000'],
            'homepageStepForm.illustration_type' => ['required', Rule::in(['none', 'image', 'lottie'])],
            'homepageStepForm.lottie_url' => ['nullable', 'url', 'max:500'],
            'homepageStepForm.icon' => ['nullable', 'string', 'max:50'],
            'homepageStepForm.is_visible' => ['boolean'],
            'homepageStepIllustrationImage' => ['nullable', 'image', 'max:10240'],
        ]);

        $form = $validated['homepageStepForm'];
        $illustrationPath = $this->homepageStepForm['illustration_path'] ?? null;

        if ($form['illustration_type'] === 'image') {
            if ($this->homepageStepIllustrationImage instanceof UploadedFile) {
                $illustrationPath = $this->storeUploadedImage($this->homepageStepIllustrationImage, 'ppdb-homepage-steps');
            }

            if (blank($illustrationPath)) {
                $this->addError('homepageStepIllustrationImage', 'Unggah ilustrasi gambar terlebih dahulu.');

                return;
            }
        }

        if ($form['illustration_type'] === 'lottie' && blank($form['lottie_url'])) {
            $this->addError('homepageStepForm.lottie_url', 'URL Lottie wajib diisi.');

            return;
        }

        if ($form['illustration_type'] !== 'image') {
            $illustrationPath = null;
        }

        $step = [
            'id' => $this->editingHomepageStepId !== '' ? $this->editingHomepageStepId : (string) Str::uuid(),
            'name' => trim($form['name']),
            'description' => trim((string) ($form['description'] ?? '')),
            'illustration_type' => $form['illustration_type'],
            'illustration_path' => $illustrationPath,
            'lottie_url' => $form['illustration_type'] === 'lottie' ? trim((string) ($form['lottie_url'] ?? '')) : null,
            'icon' => trim((string) ($form['icon'] ?? 'clipboard')) ?: 'clipboard',
            'is_visible' => (bool) ($form['is_visible'] ?? false),
        ];

        $steps = collect($this->homepageSteps)
            ->reject(fn (array $item): bool => (string) $item['id'] === $step['id'])
            ->values()
            ->all();

        $insertAt = min(max((int) $form['order'], 1), count($steps) + 1) - 1;
        array_splice($steps, $insertAt, 0, [$step]);
        $this->homepageSteps = $this->reorderHomepageSteps($steps);
        $this->cancelHomepageStepForm();
    }

    public function removeHomepageStep(string $stepId): void
    {
        $this->authorizeUpdate();

        $this->homepageSteps = $this->reorderHomepageSteps(
            collect($this->homepageSteps)
                ->reject(fn (array $item): bool => (string) $item['id'] === $stepId)
                ->values()
                ->all(),
        );

        if ($this->editingHomepageStepId === $stepId) {
            $this->cancelHomepageStepForm();
        }
    }

    public function saveHomepage(): void
    {
        $this->homepageSteps = $this->reorderHomepageSteps(
            collect($this->homepageSteps)
                ->sortBy(fn (array $step): int => (int) ($step['order'] ?? 1))
                ->values()
                ->all(),
        );

        $this->saveSection(
            [
                'homepage_steps' => $this->homepageSteps,
            ],
            'ppdb.web-settings.homepage.updated',
            'Pengaturan beranda PPDB diperbarui.',
            'Pengaturan beranda berhasil disimpan.',
        );
    }

    public function startAddingSchedule(): void
    {
        $this->authorizeUpdate();
        $this->editingScheduleId = '';
        $this->scheduleForm = $this->newScheduleForm();
        $this->openFormModal('schedule');
    }

    public function editSchedule(string $scheduleId): void
    {
        $this->authorizeUpdate();

        $item = collect($this->scheduleItems)->firstWhere('id', $scheduleId);

        if (! $item) {
            return;
        }

        $this->editingScheduleId = $scheduleId;
        $this->scheduleForm = $this->mergeScheduleForm($item);
        $this->openFormModal('schedule');
    }

    public function cancelScheduleForm(): void
    {
        $this->editingScheduleId = '';
        $this->scheduleForm = $this->newScheduleForm();
        $this->closeFormModal();
    }

    public function saveScheduleForm(): void
    {
        $this->authorizeUpdate();

        $validated = $this->validate([
            'scheduleForm.name' => ['required', 'string', 'max:255'],
            'scheduleForm.start_date' => ['nullable', 'date'],
            'scheduleForm.end_date' => ['nullable', 'date'],
            'scheduleForm.quota_type' => ['required', Rule::in(['global', 'per_path'])],
            'scheduleForm.quota_total' => ['nullable', 'integer', 'min:0'],
            'scheduleForm.fee_scope' => ['required', Rule::in(['all_majors', 'per_major'])],
            'scheduleForm.billing_type_id' => ['nullable', 'string'],
            'scheduleForm.billing_status_position' => ['required', Rule::in(array_keys($this->billingStatusOptions()))],
            'scheduleForm.fee_amount' => ['nullable', 'integer', 'min:0'],
            'scheduleForm.original_fee_amount' => ['nullable', 'integer', 'min:0'],
            'scheduleForm.minimum_payment' => ['nullable', 'integer', 'min:0'],
            'scheduleForm.notes' => ['nullable', 'string', 'max:1000'],
            'scheduleForm.status' => ['required', Rule::in(['active', 'inactive'])],
            'scheduleForm.is_public' => ['boolean'],
        ]);

        $form = $validated['scheduleForm'];

        $item = [
            'id' => $this->editingScheduleId !== '' ? $this->editingScheduleId : (string) Str::uuid(),
            'name' => trim($form['name']),
            'start_date' => $form['start_date'] ?: null,
            'end_date' => $form['end_date'] ?: null,
            'quota_type' => $form['quota_type'],
            'quota_total' => (int) ($form['quota_total'] ?? 0),
            'path_quotas' => $form['quota_type'] === 'per_path'
                ? $this->normalizeSchedulePathQuotas((array) ($this->scheduleForm['path_quotas'] ?? []))
                : [],
            'fee_scope' => $form['fee_scope'],
            'billing_type_id' => blank($form['billing_type_id']) ? null : (string) $form['billing_type_id'],
            'billing_type_name' => $this->resolveFeeTypeName((string) ($form['billing_type_id'] ?? '')),
            'billing_status_position' => $form['billing_status_position'],
            'fee_amount' => (int) ($form['fee_amount'] ?? 0),
            'original_fee_amount' => (int) ($form['original_fee_amount'] ?? 0),
            'minimum_payment' => (int) ($form['minimum_payment'] ?? 0),
            'notes' => trim((string) ($form['notes'] ?? '')),
            'major_prices' => $form['fee_scope'] === 'per_major'
                ? $this->normalizeScheduleMajorPrices((array) ($this->scheduleForm['major_prices'] ?? []))
                : [],
            'status' => $form['status'],
            'is_public' => (bool) ($form['is_public'] ?? true),
        ];

        if ($item['billing_type_id'] === null) {
            $this->addError('scheduleForm.billing_type_id', 'Jenis tagihan perlu dipilih.');

            return;
        }

        $items = collect($this->scheduleItems)
            ->reject(fn (array $candidate): bool => (string) $candidate['id'] === $item['id'])
            ->values()
            ->all();

        $items[] = $item;
        $this->scheduleItems = array_values($items);
        $this->cancelScheduleForm();
    }

    public function removeSchedule(string $scheduleId): void
    {
        $this->authorizeUpdate();

        $this->scheduleItems = collect($this->scheduleItems)
            ->reject(fn (array $item): bool => (string) $item['id'] === $scheduleId)
            ->values()
            ->all();

        if ($this->editingScheduleId === $scheduleId) {
            $this->cancelScheduleForm();
        }
    }

    public function saveSchedules(): void
    {
        $this->saveSection(
            [
                'special_programs' => $this->specialProgramsPayload(),
                'schedule_items' => $this->scheduleItems,
            ],
            'ppdb.web-settings.schedules.updated',
            'Pengaturan jadwal PPDB diperbarui.',
            'Jadwal PPDB berhasil disimpan.',
        );
    }

    public function startAddingCustomStatus(): void
    {
        $this->authorizeUpdate();
        $this->editingCustomStatusId = '';
        $this->customStatusForm = $this->newCustomStatusForm();
        $this->openFormModal('custom-status');
    }

    public function editCustomStatus(string $statusId): void
    {
        $this->authorizeUpdate();

        $status = collect($this->customStatuses)->firstWhere('id', $statusId);

        if (! $status) {
            return;
        }

        $this->editingCustomStatusId = $statusId;
        $this->customStatusForm = [
            'id' => (string) $status['id'],
            'name' => (string) $status['name'],
            'order' => (int) ($status['order'] ?? 1),
            'is_active' => (bool) ($status['is_active'] ?? true),
            'applicant_total' => (int) ($status['applicant_total'] ?? 0),
            'created_at' => (string) ($status['created_at'] ?? now()->toIso8601String()),
        ];
        $this->openFormModal('custom-status');
    }

    public function cancelCustomStatusForm(): void
    {
        $this->editingCustomStatusId = '';
        $this->customStatusForm = $this->newCustomStatusForm();
        $this->closeFormModal();
    }

    public function saveCustomStatusForm(): void
    {
        $this->authorizeUpdate();

        $validated = $this->validate([
            'customStatusForm.name' => ['required', 'string', 'max:255'],
            'customStatusForm.order' => ['required', 'integer', 'min:1'],
            'customStatusForm.is_active' => ['boolean'],
        ]);

        $form = $validated['customStatusForm'];
        $remaining = collect($this->customStatuses)
            ->reject(fn (array $item): bool => (string) $item['id'] === $this->editingCustomStatusId)
            ->values()
            ->all();

        $insertAt = min(max((int) $form['order'], 1), count($remaining) + 1) - 1;
        $status = [
            'id' => $this->editingCustomStatusId !== '' ? $this->editingCustomStatusId : (string) Str::uuid(),
            'name' => trim($form['name']),
            'order' => $insertAt + 1,
            'is_active' => (bool) ($form['is_active'] ?? true),
            'applicant_total' => (int) ($this->customStatusForm['applicant_total'] ?? 0),
            'created_at' => (string) ($this->customStatusForm['created_at'] ?? now()->toIso8601String()),
        ];

        array_splice($remaining, $insertAt, 0, [$status]);
        $this->customStatuses = $this->reindexCustomStatuses($remaining);
        $this->cancelCustomStatusForm();
    }

    public function removeCustomStatus(string $statusId): void
    {
        $this->authorizeUpdate();

        $this->customStatuses = $this->reindexCustomStatuses(
            collect($this->customStatuses)
                ->reject(fn (array $item): bool => (string) $item['id'] === $statusId)
                ->values()
                ->all(),
        );

        if ($this->editingCustomStatusId === $statusId) {
            $this->cancelCustomStatusForm();
        }
    }

    public function saveCustomStatuses(): void
    {
        $this->saveSection(
            [
                'custom_statuses' => $this->customStatuses,
            ],
            'ppdb.web-settings.custom-statuses.updated',
            'Status kustom PPDB diperbarui.',
            'Status kustom berhasil disimpan.',
        );
    }

    public function saveStandardForm(): void
    {
        $this->saveSection(
            [
                'standard_form_sections' => $this->standardFormSections,
            ],
            'ppdb.web-settings.standard-form.updated',
            'Formulir standar PPDB diperbarui.',
            'Formulir standar berhasil disimpan.',
        );
    }

    public function startAddingCustomFormField(): void
    {
        $this->authorizeUpdate();
        $this->editingCustomFieldId = '';
        $this->customFieldForm = $this->newCustomFieldForm();
        $this->openFormModal('custom-field');
    }

    public function editCustomFormField(string $fieldId): void
    {
        $this->authorizeUpdate();

        $field = collect($this->customFormSections)->firstWhere('id', $fieldId);

        if (! $field) {
            return;
        }

        $this->editingCustomFieldId = $fieldId;
        $this->customFieldForm = [
            'id' => (string) $field['id'],
            'label' => (string) $field['label'],
            'category' => (string) ($field['category'] ?? 'Data Diri Calon Siswa'),
            'input_type' => (string) ($field['input_type'] ?? 'Teks'),
            'is_visible' => (bool) ($field['is_visible'] ?? true),
            'is_required' => (bool) ($field['is_required'] ?? false),
            'admission_path' => (string) ($field['admission_path'] ?? 'Semua'),
            'options_text' => collect($field['options'] ?? [])
                ->pluck('label')
                ->filter()
                ->implode("\n"),
        ];
        $this->openFormModal('custom-field');
    }

    public function cancelCustomFormField(): void
    {
        $this->editingCustomFieldId = '';
        $this->customFieldForm = $this->newCustomFieldForm();
        $this->closeFormModal();
    }

    public function saveCustomFormField(): void
    {
        $this->authorizeUpdate();

        $validated = $this->validate([
            'customFieldForm.label' => ['required', 'string', 'max:255'],
            'customFieldForm.category' => ['required', 'string', 'max:255'],
            'customFieldForm.input_type' => ['required', Rule::in($this->customFieldInputTypeOptions())],
            'customFieldForm.is_visible' => ['boolean'],
            'customFieldForm.is_required' => ['boolean'],
            'customFieldForm.admission_path' => ['nullable', 'string', 'max:255'],
            'customFieldForm.options_text' => ['nullable', 'string'],
        ]);

        $form = $validated['customFieldForm'];

        if ($form['input_type'] === 'Pilihan' && blank($form['options_text'] ?? '')) {
            $this->addError('customFieldForm.options_text', 'Isi minimal satu opsi untuk jenis input pilihan.');

            return;
        }

        $field = [
            'id' => $this->editingCustomFieldId !== '' ? $this->editingCustomFieldId : (string) Str::uuid(),
            'label' => trim($form['label']),
            'category' => trim($form['category']),
            'input_type' => $form['input_type'],
            'is_visible' => (bool) ($form['is_visible'] ?? true),
            'is_required' => (bool) ($form['is_required'] ?? false),
            'admission_path' => trim((string) ($form['admission_path'] ?? 'Semua')) ?: 'Semua',
            'options' => $form['input_type'] === 'Pilihan'
                ? $this->buildCustomFieldOptions((string) ($form['options_text'] ?? ''))
                : [],
        ];

        $this->customFormSections = collect($this->customFormSections)
            ->reject(fn (array $item): bool => (string) $item['id'] === $field['id'])
            ->push($field)
            ->values()
            ->all();

        $this->cancelCustomFormField();
    }

    public function removeCustomFormField(string $fieldId): void
    {
        $this->authorizeUpdate();

        $this->customFormSections = collect($this->customFormSections)
            ->reject(fn (array $field): bool => (string) $field['id'] === $fieldId)
            ->values()
            ->all();

        if ($this->editingCustomFieldId === $fieldId) {
            $this->cancelCustomFormField();
        }
    }

    public function saveCustomForm(): void
    {
        $this->saveSection(
            [
                'custom_form_sections' => $this->customFormSections,
            ],
            'ppdb.web-settings.custom-form.updated',
            'Formulir kustom PPDB diperbarui.',
            'Formulir kustom berhasil disimpan.',
        );
    }

    public function startAddingAdmissionPath(): void
    {
        $this->authorizeUpdate();
        $this->editingAdmissionPathId = '';
        $this->admissionPathForm = $this->newAdmissionPathForm();
        $this->openFormModal('admission-path');
    }

    public function editAdmissionPath(string $pathId): void
    {
        $this->authorizeUpdate();

        $path = collect($this->admissionPaths)->firstWhere('id', $pathId);

        if (! $path) {
            return;
        }

        $this->editingAdmissionPathId = $pathId;
        $this->admissionPathForm = [
            'id' => (string) $path['id'],
            'name' => (string) $path['name'],
            'discount_type' => (string) ($path['discount_type'] ?? 'nominal'),
            'amount' => (int) ($path['amount'] ?? 0),
            'is_active' => (bool) ($path['is_active'] ?? true),
        ];
        $this->openFormModal('admission-path');
    }

    public function cancelAdmissionPath(): void
    {
        $this->editingAdmissionPathId = '';
        $this->admissionPathForm = $this->newAdmissionPathForm();
        $this->closeFormModal();
    }

    public function saveAdmissionPathForm(): void
    {
        $this->authorizeUpdate();

        $validated = $this->validate([
            'admissionPathForm.name' => ['required', 'string', 'max:255'],
            'admissionPathForm.discount_type' => ['required', Rule::in(array_keys($this->discountTypeOptions()))],
            'admissionPathForm.amount' => ['nullable', 'integer', 'min:0'],
            'admissionPathForm.is_active' => ['boolean'],
        ]);

        $form = $validated['admissionPathForm'];
        $item = [
            'id' => $this->editingAdmissionPathId !== '' ? $this->editingAdmissionPathId : (string) Str::uuid(),
            'name' => trim($form['name']),
            'discount_type' => $form['discount_type'],
            'amount' => (int) ($form['amount'] ?? 0),
            'is_active' => (bool) ($form['is_active'] ?? true),
        ];

        $this->admissionPaths = collect($this->admissionPaths)
            ->reject(fn (array $candidate): bool => (string) $candidate['id'] === $item['id'])
            ->push($item)
            ->values()
            ->all();

        $this->cancelAdmissionPath();
    }

    public function removeAdmissionPath(string $pathId): void
    {
        $this->authorizeUpdate();

        $this->admissionPaths = collect($this->admissionPaths)
            ->reject(fn (array $path): bool => (string) $path['id'] === $pathId)
            ->values()
            ->all();

        if ($this->editingAdmissionPathId === $pathId) {
            $this->cancelAdmissionPath();
        }
    }

    public function startAddingEducationProgram(): void
    {
        $this->authorizeUpdate();
        $this->editingEducationProgramId = '';
        $this->educationProgramForm = $this->newEducationProgramForm();
        $this->openFormModal('education-program');
    }

    public function editEducationProgram(string $programId): void
    {
        $this->authorizeUpdate();

        $program = collect($this->educationPrograms)->firstWhere('id', $programId);

        if (! $program) {
            return;
        }

        $this->editingEducationProgramId = $programId;
        $this->educationProgramForm = [
            'id' => (string) $program['id'],
            'name' => (string) $program['name'],
            'is_active' => (bool) ($program['is_active'] ?? true),
        ];
        $this->openFormModal('education-program');
    }

    public function cancelEducationProgram(): void
    {
        $this->editingEducationProgramId = '';
        $this->educationProgramForm = $this->newEducationProgramForm();
        $this->closeFormModal();
    }

    public function saveEducationProgramForm(): void
    {
        $this->authorizeUpdate();

        $validated = $this->validate([
            'educationProgramForm.name' => ['required', 'string', 'max:255'],
            'educationProgramForm.is_active' => ['boolean'],
        ]);

        $form = $validated['educationProgramForm'];
        $item = [
            'id' => $this->editingEducationProgramId !== '' ? $this->editingEducationProgramId : (string) Str::uuid(),
            'name' => trim($form['name']),
            'is_active' => (bool) ($form['is_active'] ?? true),
        ];

        $this->educationPrograms = collect($this->educationPrograms)
            ->reject(fn (array $candidate): bool => (string) $candidate['id'] === $item['id'])
            ->push($item)
            ->values()
            ->all();

        $this->cancelEducationProgram();
    }

    public function removeEducationProgram(string $programId): void
    {
        $this->authorizeUpdate();

        $this->educationPrograms = collect($this->educationPrograms)
            ->reject(fn (array $program): bool => (string) $program['id'] === $programId)
            ->values()
            ->all();

        if ($this->editingEducationProgramId === $programId) {
            $this->cancelEducationProgram();
        }
    }

    public function startAddingFeeType(): void
    {
        $this->authorizeUpdate();
        $this->editingFeeTypeId = '';
        $this->feeTypeForm = $this->newFeeTypeForm();
        $this->openFormModal('fee-type');
    }

    public function editFeeType(string $feeTypeId): void
    {
        $this->authorizeUpdate();

        $feeType = collect($this->feeTypes)->firstWhere('id', $feeTypeId);

        if (! $feeType) {
            return;
        }

        $this->editingFeeTypeId = $feeTypeId;
        $this->feeTypeForm = [
            'id' => (string) $feeType['id'],
            'name' => (string) $feeType['name'],
            'is_active' => (bool) ($feeType['is_active'] ?? true),
        ];
        $this->openFormModal('fee-type');
    }

    public function cancelFeeType(): void
    {
        $this->editingFeeTypeId = '';
        $this->feeTypeForm = $this->newFeeTypeForm();
        $this->closeFormModal();
    }

    public function saveFeeTypeForm(): void
    {
        $this->authorizeUpdate();

        $validated = $this->validate([
            'feeTypeForm.name' => ['required', 'string', 'max:255'],
            'feeTypeForm.is_active' => ['boolean'],
        ]);

        $form = $validated['feeTypeForm'];
        $item = [
            'id' => $this->editingFeeTypeId !== '' ? $this->editingFeeTypeId : (string) Str::uuid(),
            'name' => trim($form['name']),
            'is_active' => (bool) ($form['is_active'] ?? true),
        ];

        $this->feeTypes = collect($this->feeTypes)
            ->reject(fn (array $candidate): bool => (string) $candidate['id'] === $item['id'])
            ->push($item)
            ->values()
            ->all();

        $this->cancelFeeType();
    }

    public function removeFeeType(string $feeTypeId): void
    {
        $this->authorizeUpdate();

        $this->feeTypes = collect($this->feeTypes)
            ->reject(fn (array $feeType): bool => (string) $feeType['id'] === $feeTypeId)
            ->values()
            ->all();

        if ($this->editingFeeTypeId === $feeTypeId) {
            $this->cancelFeeType();
        }
    }

    public function saveSpecialPrograms(): void
    {
        $this->saveSection(
            [
                'special_programs' => $this->specialProgramsPayload(),
            ],
            'ppdb.web-settings.special-programs.updated',
            'Program khusus PPDB diperbarui.',
            'Program khusus berhasil disimpan.',
        );
    }

    public function startAddingRequirementTextBlock(): void
    {
        $this->authorizeUpdate();
        $this->editingRequirementBlockId = '';
        $this->requirementBlockForm = $this->newContentBlockForm('text');
        $this->requirementBlockImage = null;
        $this->openFormModal('requirement-block');
    }

    public function startAddingRequirementImageBlock(): void
    {
        $this->authorizeUpdate();
        $this->editingRequirementBlockId = '';
        $this->requirementBlockForm = $this->newContentBlockForm('image');
        $this->requirementBlockImage = null;
        $this->openFormModal('requirement-block');
    }

    public function editRequirementBlock(string $blockId): void
    {
        $this->authorizeUpdate();

        $block = collect($this->requirementBlocks)->firstWhere('id', $blockId);

        if (! $block) {
            return;
        }

        $this->editingRequirementBlockId = $blockId;
        $this->requirementBlockForm = [
            'id' => (string) $block['id'],
            'type' => (string) $block['type'],
            'content' => (string) ($block['content'] ?? ''),
            'image_path' => $block['image_path'] ?? null,
        ];
        $this->requirementBlockImage = null;
        $this->openFormModal('requirement-block');
    }

    public function cancelRequirementBlockForm(): void
    {
        $this->editingRequirementBlockId = '';
        $this->requirementBlockForm = $this->newContentBlockForm('text');
        $this->requirementBlockImage = null;
        $this->closeFormModal();
    }

    public function saveRequirementBlockForm(): void
    {
        $this->authorizeUpdate();
        $this->saveContentBlockForm('requirement');
    }

    public function removeRequirementBlock(string $blockId): void
    {
        $this->authorizeUpdate();

        $this->requirementBlocks = collect($this->requirementBlocks)
            ->reject(fn (array $block): bool => (string) $block['id'] === $blockId)
            ->values()
            ->all();

        if ($this->editingRequirementBlockId === $blockId) {
            $this->cancelRequirementBlockForm();
        }
    }

    public function saveRequirementSection(): void
    {
        $this->saveSection(
            [
                'requirement_sections' => ['blocks' => $this->requirementBlocks],
            ],
            'ppdb.web-settings.requirements.updated',
            'Konten persyaratan PPDB diperbarui.',
            'Konten persyaratan berhasil disimpan.',
        );
    }

    public function startAddingInformationTextBlock(): void
    {
        $this->authorizeUpdate();
        $this->editingInformationBlockId = '';
        $this->informationBlockForm = $this->newContentBlockForm('text');
        $this->informationBlockImage = null;
        $this->openFormModal('information-block');
    }

    public function startAddingInformationImageBlock(): void
    {
        $this->authorizeUpdate();
        $this->editingInformationBlockId = '';
        $this->informationBlockForm = $this->newContentBlockForm('image');
        $this->informationBlockImage = null;
        $this->openFormModal('information-block');
    }

    public function editInformationBlock(string $blockId): void
    {
        $this->authorizeUpdate();

        $block = collect($this->informationBlocks)->firstWhere('id', $blockId);

        if (! $block) {
            return;
        }

        $this->editingInformationBlockId = $blockId;
        $this->informationBlockForm = [
            'id' => (string) $block['id'],
            'type' => (string) $block['type'],
            'content' => (string) ($block['content'] ?? ''),
            'image_path' => $block['image_path'] ?? null,
        ];
        $this->informationBlockImage = null;
        $this->openFormModal('information-block');
    }

    public function cancelInformationBlockForm(): void
    {
        $this->editingInformationBlockId = '';
        $this->informationBlockForm = $this->newContentBlockForm('text');
        $this->informationBlockImage = null;
        $this->closeFormModal();
    }

    public function saveInformationBlockForm(): void
    {
        $this->authorizeUpdate();
        $this->saveContentBlockForm('information');
    }

    public function removeInformationBlock(string $blockId): void
    {
        $this->authorizeUpdate();

        $this->informationBlocks = collect($this->informationBlocks)
            ->reject(fn (array $block): bool => (string) $block['id'] === $blockId)
            ->values()
            ->all();

        if ($this->editingInformationBlockId === $blockId) {
            $this->cancelInformationBlockForm();
        }
    }

    public function saveInformationSection(): void
    {
        $this->saveSection(
            [
                'information_sections' => ['blocks' => $this->informationBlocks],
            ],
            'ppdb.web-settings.information.updated',
            'Konten informasi PPDB diperbarui.',
            'Konten informasi berhasil disimpan.',
        );
    }

    public function startAddingReRegistrationFee(): void
    {
        $this->authorizeUpdate();
        $this->editingReRegistrationFeeId = '';
        $this->reRegistrationFeeForm = $this->newReRegistrationFeeForm();
        $this->openFormModal('re-registration-fee');
    }

    public function editReRegistrationFee(string $rowId): void
    {
        $this->authorizeUpdate();

        $row = collect($this->reRegistrationFees)->firstWhere('id', $rowId);

        if (! $row) {
            return;
        }

        $this->editingReRegistrationFeeId = $rowId;
        $this->reRegistrationFeeForm = [
            'id' => (string) $row['id'],
            'major_id' => (string) ($row['major_id'] ?? ''),
            'fee_type_id' => (string) ($row['fee_type_id'] ?? ''),
            'amount' => (int) ($row['amount'] ?? 0),
            'notes' => (string) ($row['notes'] ?? ''),
        ];
        $this->openFormModal('re-registration-fee');
    }

    public function cancelReRegistrationFee(): void
    {
        $this->editingReRegistrationFeeId = '';
        $this->reRegistrationFeeForm = $this->newReRegistrationFeeForm();
        $this->closeFormModal();
    }

    public function saveReRegistrationFeeForm(): void
    {
        $this->authorizeUpdate();

        $validated = $this->validate([
            'reRegistrationFeeForm.major_id' => ['nullable', 'string'],
            'reRegistrationFeeForm.fee_type_id' => ['required', 'string'],
            'reRegistrationFeeForm.amount' => ['required', 'integer', 'min:0'],
            'reRegistrationFeeForm.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $form = $validated['reRegistrationFeeForm'];
        $item = [
            'id' => $this->editingReRegistrationFeeId !== '' ? $this->editingReRegistrationFeeId : (string) Str::uuid(),
            'major_id' => blank($form['major_id']) ? null : (string) $form['major_id'],
            'major_name' => $this->resolveMajorName($form['major_id'] ?? null),
            'fee_type_id' => (string) $form['fee_type_id'],
            'fee_type_name' => $this->resolveFeeTypeName((string) $form['fee_type_id']),
            'amount' => (int) $form['amount'],
            'notes' => trim((string) ($form['notes'] ?? '')),
        ];

        $this->reRegistrationFees = collect($this->reRegistrationFees)
            ->reject(fn (array $candidate): bool => (string) $candidate['id'] === $item['id'])
            ->push($item)
            ->values()
            ->all();

        $this->cancelReRegistrationFee();
    }

    public function removeReRegistrationFee(string $rowId): void
    {
        $this->authorizeUpdate();

        $this->reRegistrationFees = collect($this->reRegistrationFees)
            ->reject(fn (array $row): bool => (string) $row['id'] === $rowId)
            ->values()
            ->all();

        if ($this->editingReRegistrationFeeId === $rowId) {
            $this->cancelReRegistrationFee();
        }
    }

    public function saveReRegistration(): void
    {
        $this->saveSection(
            [
                'special_programs' => $this->specialProgramsPayload(),
                're_registration_steps' => $this->reRegistrationFees,
            ],
            'ppdb.web-settings.re-registration.updated',
            'Tagihan daftar ulang PPDB diperbarui.',
            'Tagihan daftar ulang berhasil disimpan.',
        );
    }

    public function getLogoPreviewUrlProperty(): ?string
    {
        if ($previewUrl = $this->temporaryPreviewUrl($this->profileLogo)) {
            return $previewUrl;
        }

        if ($this->profileExistingLogoPath === null) {
            return null;
        }

        return Storage::disk($this->mediaDisk())->url($this->profileExistingLogoPath);
    }

    public function getHomepageStepFormImagePreviewUrlProperty(): ?string
    {
        if ($previewUrl = $this->temporaryPreviewUrl($this->homepageStepIllustrationImage)) {
            return $previewUrl;
        }

        $path = $this->homepageStepForm['illustration_path'] ?? null;

        return filled($path) ? Storage::disk($this->mediaDisk())->url((string) $path) : null;
    }

    public function getRequirementBlockImagePreviewUrlProperty(): ?string
    {
        if ($previewUrl = $this->temporaryPreviewUrl($this->requirementBlockImage)) {
            return $previewUrl;
        }

        $path = $this->requirementBlockForm['image_path'] ?? null;

        return filled($path) ? Storage::disk($this->mediaDisk())->url((string) $path) : null;
    }

    public function getInformationBlockImagePreviewUrlProperty(): ?string
    {
        if ($previewUrl = $this->temporaryPreviewUrl($this->informationBlockImage)) {
            return $previewUrl;
        }

        $path = $this->informationBlockForm['image_path'] ?? null;

        return filled($path) ? Storage::disk($this->mediaDisk())->url((string) $path) : null;
    }

    protected function temporaryPreviewUrl(mixed $file): ?string
    {
        if (! is_object($file) || ! method_exists($file, 'temporaryUrl')) {
            return null;
        }

        try {
            return $file->temporaryUrl();
        } catch (FileNotPreviewableException) {
            return null;
        }
    }

    protected function loadSetting(): void
    {
        $setting = $this->currentSettingModel();

        if (! $setting) {
            $this->resetStateForMissingInstitution();

            return;
        }

        $this->fillProfileFromSetting($setting);
        $this->homepageSteps = $this->normalizeHomepageStepsFromSetting($setting);
        $this->scheduleItems = $this->normalizeScheduleItemsFromSetting($setting);
        $this->customStatuses = $this->normalizeCustomStatusesFromSetting($setting);
        $this->standardFormSections = $this->normalizeStandardFormSectionsFromSetting($setting);
        $this->customFormSections = $this->normalizeCustomFormSectionsFromSetting($setting);
        $this->fillSpecialProgramsFromSetting($setting);
        $this->requirementBlocks = $this->normalizeContentBlocksFromSetting(data_get($setting->requirement_sections, 'blocks'), $setting->requirement_sections);
        $this->informationBlocks = $this->normalizeContentBlocksFromSetting(data_get($setting->information_sections, 'blocks'), $setting->information_sections);
        $this->reRegistrationFees = $this->normalizeReRegistrationRowsFromSetting($setting);
        $this->resetLocalForms();
        $this->loadAnalyticsSummary();
    }

    protected function fillProfileFromSetting(PpdbWebSetting $setting): void
    {
        $this->profileTitle = (string) ($setting->site_title ?? '');
        $this->profilePhone = (string) ($setting->school_phone ?? '');
        $this->profileAddress = (string) ($setting->school_address ?? '');
        $this->profileEmail = (string) ($setting->school_email ?? '');
        $this->profileContactName = (string) ($setting->registration_contact_name ?? '');
        $this->profileContactPhone = (string) ($setting->registration_contact_phone ?? '');
        $this->profileStatus = (string) ($setting->ppdb_status ?? 'active');
        $this->profileAcademicYearId = $setting->academic_year_id ?? '';
        $this->profileSortOrder = (string) ($setting->sort_order ?? 1);
        $this->profileWebsiteUrl = (string) ($setting->website_url ?? '');
        $this->profileExistingLogoPath = $setting->logo_path;
        $this->profileLogo = null;
    }

    protected function normalizeHomepageStepsFromSetting(PpdbWebSetting $setting): array
    {
        return collect($setting->homepage_steps ?? [])
            ->map(function (array $step, int $index): array {
                $illustrationType = (string) ($step['illustration_type'] ?? 'none');

                return [
                    'id' => (string) ($step['id'] ?? Str::uuid()),
                    'order' => (int) ($step['order'] ?? ($index + 1)),
                    'name' => (string) ($step['name'] ?? 'Tahap '.($index + 1)),
                    'description' => (string) ($step['description'] ?? ''),
                    'illustration_type' => in_array($illustrationType, ['none', 'image', 'lottie'], true) ? $illustrationType : 'none',
                    'illustration_path' => $step['illustration_path'] ?? null,
                    'lottie_url' => (string) ($step['lottie_url'] ?? ''),
                    'icon' => (string) ($step['icon'] ?? 'clipboard'),
                    'is_visible' => (bool) ($step['is_visible'] ?? false),
                ];
            })
            ->sortBy('order')
            ->values()
            ->all();
    }

    protected function normalizeScheduleItemsFromSetting(PpdbWebSetting $setting): array
    {
        return collect($setting->schedule_items ?? [])
            ->map(function (array $item): array {
                $item['quota_total'] = (int) ($item['quota_total'] ?? 0);
                $item['fee_amount'] = (int) ($item['fee_amount'] ?? ($item['price_amount'] ?? 0));
                $item['original_fee_amount'] = (int) ($item['original_fee_amount'] ?? ($item['price_original_amount'] ?? 0));
                $item['minimum_payment'] = (int) ($item['minimum_payment'] ?? ($item['fee_amount'] ?? 0));
                $item['quota_type'] = (string) ($item['quota_type'] ?? 'global');
                $item['fee_scope'] = (string) ($item['fee_scope'] ?? 'all_majors');
                $item['billing_status_position'] = (string) ($item['billing_status_position'] ?? 'after_registration');
                $item['status'] = (string) ($item['status'] ?? 'inactive');
                $item['is_public'] = (bool) ($item['is_public'] ?? true);
                $item['path_quotas'] = $this->mergeSchedulePathQuotas((array) ($item['path_quotas'] ?? []));
                $item['major_prices'] = $this->mergeScheduleMajorPrices((array) ($item['major_prices'] ?? []));

                return [
                    'id' => (string) ($item['id'] ?? Str::uuid()),
                    'name' => (string) ($item['name'] ?? 'Gelombang PPDB'),
                    'start_date' => $item['start_date'] ?? null,
                    'end_date' => $item['end_date'] ?? null,
                    'quota_type' => in_array($item['quota_type'], ['global', 'per_path'], true) ? $item['quota_type'] : 'global',
                    'quota_total' => (int) $item['quota_total'],
                    'path_quotas' => (array) $item['path_quotas'],
                    'fee_scope' => in_array($item['fee_scope'], ['all_majors', 'per_major'], true) ? $item['fee_scope'] : 'all_majors',
                    'billing_type_id' => $item['billing_type_id'] ?? null,
                    'billing_type_name' => (string) ($item['billing_type_name'] ?? ''),
                    'billing_status_position' => $item['billing_status_position'],
                    'fee_amount' => (int) $item['fee_amount'],
                    'original_fee_amount' => (int) $item['original_fee_amount'],
                    'minimum_payment' => (int) $item['minimum_payment'],
                    'notes' => (string) ($item['notes'] ?? ''),
                    'major_prices' => (array) $item['major_prices'],
                    'status' => $item['status'] === 'active' ? 'active' : 'inactive',
                    'is_public' => (bool) $item['is_public'],
                ];
            })
            ->values()
            ->all();
    }

    protected function normalizeCustomStatusesFromSetting(PpdbWebSetting $setting): array
    {
        return collect($setting->custom_statuses ?? [])
            ->map(function (array $status, int $index): array {
                return [
                    'id' => (string) ($status['id'] ?? Str::uuid()),
                    'name' => (string) ($status['name'] ?? 'Status '.($index + 1)),
                    'order' => (int) ($status['order'] ?? ($index + 1)),
                    'is_active' => (bool) ($status['is_active'] ?? (($status['status'] ?? 'active') === 'active')),
                    'applicant_total' => (int) ($status['applicant_total'] ?? 0),
                    'created_at' => (string) ($status['created_at'] ?? now()->toIso8601String()),
                ];
            })
            ->sortBy('order')
            ->values()
            ->all();
    }

    protected function normalizeStandardFormSectionsFromSetting(PpdbWebSetting $setting): array
    {
        return collect($setting->standard_form_sections ?? [])
            ->map(function (array $section): array {
                return [
                    'id' => (string) ($section['id'] ?? Str::uuid()),
                    'title' => (string) ($section['title'] ?? 'Bagian Formulir'),
                    'description' => (string) ($section['description'] ?? ''),
                    'fields' => collect($section['fields'] ?? [])
                        ->map(function (array $field): array {
                            return [
                                'key' => (string) ($field['key'] ?? Str::slug((string) ($field['label'] ?? 'field'))),
                                'label' => (string) ($field['label'] ?? 'Field'),
                                'is_visible' => (bool) ($field['is_visible'] ?? false),
                                'is_required' => (bool) ($field['is_required'] ?? false),
                                'admission_path' => (string) ($field['admission_path'] ?? 'Semua jalur'),
                            ];
                        })
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    protected function normalizeCustomFormSectionsFromSetting(PpdbWebSetting $setting): array
    {
        return collect($setting->custom_form_sections ?? [])
            ->map(function (array $field): array {
                return [
                    'id' => (string) ($field['id'] ?? Str::uuid()),
                    'label' => (string) ($field['label'] ?? 'Field Kustom'),
                    'category' => (string) ($field['category'] ?? 'Data Diri Calon Siswa'),
                    'input_type' => (string) ($field['input_type'] ?? 'Teks'),
                    'is_visible' => (bool) ($field['is_visible'] ?? false),
                    'is_required' => (bool) ($field['is_required'] ?? false),
                    'admission_path' => (string) ($field['admission_path'] ?? 'Semua'),
                    'options' => collect($field['options'] ?? [])
                        ->map(fn (array $option): array => [
                            'value' => (string) ($option['value'] ?? Str::slug((string) ($option['label'] ?? 'opsi'))),
                            'label' => (string) ($option['label'] ?? $option['value'] ?? 'Opsi'),
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    protected function fillSpecialProgramsFromSetting(PpdbWebSetting $setting): void
    {
        $this->admissionPaths = collect(data_get($setting->special_programs, 'admission_paths', []))
            ->map(function (array $path): array {
                return [
                    'id' => (string) ($path['id'] ?? Str::uuid()),
                    'name' => (string) ($path['name'] ?? 'Jalur Penerimaan'),
                    'discount_type' => (string) ($path['discount_type'] ?? 'nominal'),
                    'amount' => (int) ($path['amount'] ?? 0),
                    'is_active' => (bool) ($path['is_active'] ?? true),
                ];
            })
            ->values()
            ->all();

        $this->educationPrograms = collect(data_get($setting->special_programs, 'education_programs', []))
            ->map(function (array $program): array {
                return [
                    'id' => (string) ($program['id'] ?? Str::uuid()),
                    'name' => (string) ($program['name'] ?? 'Program'),
                    'is_active' => (bool) ($program['is_active'] ?? true),
                ];
            })
            ->values()
            ->all();

        $this->feeTypes = collect(data_get($setting->special_programs, 'fee_types', []))
            ->map(function (array $feeType): array {
                return [
                    'id' => (string) ($feeType['id'] ?? Str::uuid()),
                    'name' => (string) ($feeType['name'] ?? 'Jenis Tagihan'),
                    'is_active' => (bool) ($feeType['is_active'] ?? true),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeContentBlocksFromSetting(mixed $blocks, mixed $legacySection): array
    {
        $rows = collect(is_array($blocks) ? $blocks : [])
            ->map(function (array $block): array {
                return [
                    'id' => (string) ($block['id'] ?? Str::uuid()),
                    'type' => (string) ($block['type'] ?? 'text'),
                    'content' => RichTextContent::forEditor((string) ($block['content'] ?? '')),
                    'image_path' => $block['image_path'] ?? null,
                ];
            })
            ->values()
            ->all();

        if (count($rows) === 1 && ($rows[0]['type'] ?? 'text') === 'text') {
            $content = trim((string) ($rows[0]['content'] ?? ''));

            if (str_starts_with($content, 'Tambahkan ')) {
                return [];
            }
        }

        if ($rows !== []) {
            return $rows;
        }

        $legacy = is_array($legacySection) ? $legacySection : [];
        $fallback = [];

        if (filled($legacy['description'] ?? null)) {
            $fallback[] = [
                'id' => (string) Str::uuid(),
                'type' => 'text',
                'content' => RichTextContent::forEditor((string) $legacy['description']),
                'image_path' => null,
            ];
        }

        if (filled($legacy['poster_path'] ?? null)) {
            $fallback[] = [
                'id' => (string) Str::uuid(),
                'type' => 'image',
                'content' => '',
                'image_path' => (string) $legacy['poster_path'],
            ];
        }

        return $fallback;
    }

    protected function normalizeReRegistrationRowsFromSetting(PpdbWebSetting $setting): array
    {
        return collect($setting->re_registration_steps ?? [])
            ->map(function (array $step): array {
                return [
                    'id' => (string) ($step['id'] ?? Str::uuid()),
                    'major_id' => $step['major_id'] ?? null,
                    'major_name' => (string) ($step['major_name'] ?? 'Umum'),
                    'fee_type_id' => $step['fee_type_id'] ?? null,
                    'fee_type_name' => (string) ($step['fee_type_name'] ?? ($step['fee_type'] ?? 'Jenis Tagihan')),
                    'amount' => (int) ($step['amount'] ?? 0),
                    'notes' => (string) ($step['notes'] ?? ''),
                ];
            })
            ->values()
            ->all();
    }

    protected function saveContentBlockForm(string $scope): void
    {
        $formKey = $scope.'BlockForm';
        $imageKey = $scope.'BlockImage';
        $editingKey = 'editing'.Str::studly($scope).'BlockId';
        $blocksKey = $scope.'Blocks';

        $validated = $this->validate([
            $formKey.'.type' => ['required', Rule::in(['text', 'image'])],
            $formKey.'.content' => ['nullable', 'string', 'max:20000'],
            $imageKey => ['nullable', 'image', 'max:10240'],
        ]);

        $form = $validated[$formKey];
        $imagePath = data_get($this->{$formKey}, 'image_path');
        $content = $form['type'] === 'text'
            ? RichTextContent::fromEditor((string) ($form['content'] ?? ''))
            : '';

        if ($form['type'] === 'text' && RichTextContent::isBlank($content)) {
            $this->addError($formKey.'.content', 'Isi teks konten terlebih dahulu.');

            return;
        }

        if ($form['type'] === 'image') {
            $file = $this->{$imageKey};

            if ($file instanceof UploadedFile) {
                $imagePath = $this->storeUploadedImage($file, 'ppdb-content-blocks');
            }

            if (blank($imagePath)) {
                $this->addError($imageKey, 'Unggah gambar terlebih dahulu.');

                return;
            }
        }

        if ($form['type'] !== 'image') {
            $imagePath = null;
        }

        $block = [
            'id' => $this->{$editingKey} !== '' ? $this->{$editingKey} : (string) Str::uuid(),
            'type' => $form['type'],
            'content' => $content,
            'image_path' => $imagePath,
        ];

        $this->{$blocksKey} = collect($this->{$blocksKey})
            ->reject(fn (array $candidate): bool => (string) $candidate['id'] === $block['id'])
            ->push($block)
            ->values()
            ->all();

        $this->{$editingKey} = '';
        $this->{$formKey} = $this->newContentBlockForm('text');
        $this->{$imageKey} = null;
    }

    protected function saveSection(array $attributes, string $eventName, string $description, string $message): void
    {
        $this->authorizeUpdate();

        $setting = $this->currentSettingModel();

        if (! $setting) {
            return;
        }

        $this->settingsService()->saveCollections($setting, $attributes, $eventName, $description);
        $this->loadSetting();
        $this->flashSuccess($message);
    }

    protected function loadAnalyticsSummary(): void
    {
        $setting = $this->currentSettingModel();

        if (! $setting) {
            $this->analyticsSummary = [
                'today_total' => 0,
                'today_unique' => 0,
                'month_total' => 0,
                'month_unique' => 0,
                'start_date' => $this->analyticsStartDate,
                'end_date' => $this->analyticsEndDate,
                'trend' => [],
            ];
            $this->analyticsChart = $this->emptyAnalyticsChart();

            return;
        }

        $this->analyticsSummary = $this->analyticsService()->summary(
            $setting,
            $this->analyticsStartDate,
            $this->analyticsEndDate,
        );
        $this->analyticsChart = $this->buildAnalyticsChart((array) ($this->analyticsSummary['trend'] ?? []));
    }

    /**
     * @param  array<int, array<string, mixed>>  $trend
     * @return array<string, mixed>
     */
    protected function buildAnalyticsChart(array $trend): array
    {
        if ($trend === []) {
            return $this->emptyAnalyticsChart();
        }

        $width = 940;
        $height = 280;
        $paddingLeft = 28;
        $paddingRight = 28;
        $paddingTop = 16;
        $paddingBottom = 32;
        $plotWidth = $width - $paddingLeft - $paddingRight;
        $plotHeight = $height - $paddingTop - $paddingBottom;
        $count = max(count($trend), 1);
        $maxValue = max(
            1,
            collect($trend)->max('total') ?: 0,
            collect($trend)->max('unique') ?: 0,
        );

        $points = collect($trend)->values()->map(function (array $row, int $index) use ($count, $paddingLeft, $plotWidth, $paddingTop, $plotHeight, $maxValue): array {
            $x = $count === 1
                ? $paddingLeft + ($plotWidth / 2)
                : $paddingLeft + (($plotWidth / ($count - 1)) * $index);

            return [
                'x' => round($x, 2),
                'total_y' => round($paddingTop + ($plotHeight * (1 - (((int) $row['total']) / $maxValue))), 2),
                'unique_y' => round($paddingTop + ($plotHeight * (1 - (((int) $row['unique']) / $maxValue))), 2),
                'label' => (string) ($row['label'] ?? $row['date']),
            ];
        })->all();

        $bottom = $height - $paddingBottom;
        $firstPoint = $points[0];
        $lastPoint = $points[count($points) - 1];
        $totalPolyline = collect($points)->map(fn (array $point): string => $point['x'].','.$point['total_y'])->implode(' ');
        $uniquePolyline = collect($points)->map(fn (array $point): string => $point['x'].','.$point['unique_y'])->implode(' ');
        $areaPolyline = collect($points)->map(fn (array $point): string => $point['x'].','.$point['total_y'])->implode(' ');

        return [
            'width' => $width,
            'height' => $height,
            'grid_lines' => collect(range(0, 4))
                ->map(function (int $index) use ($paddingTop, $plotHeight, $maxValue): array {
                    $ratio = $index / 4;

                    return [
                        'y' => round($paddingTop + ($plotHeight * $ratio), 2),
                        'value' => (int) round($maxValue * (1 - $ratio)),
                    ];
                })
                ->all(),
            'points' => $points,
            'labels' => $points,
            'total_points' => $totalPolyline,
            'unique_points' => $uniquePolyline,
            'area_points' => $firstPoint['x'].','.$bottom.' '.$areaPolyline.' '.$lastPoint['x'].','.$bottom,
        ];
    }

    protected function emptyAnalyticsChart(): array
    {
        return [
            'width' => 940,
            'height' => 280,
            'grid_lines' => [],
            'points' => [],
            'labels' => [],
            'total_points' => '',
            'unique_points' => '',
            'area_points' => '',
        ];
    }

    protected function homepageRows(): array
    {
        return $this->limitRows(
            collect($this->homepageSteps)
                ->filter(fn (array $step): bool => $this->matchesSearch([$step['name'] ?? '', $step['description'] ?? '', $step['illustration_type'] ?? '']))
                ->sortBy('order')
                ->values()
                ->all(),
        );
    }

    protected function scheduleRows(): array
    {
        return $this->limitRows(
            collect($this->scheduleItems)
                ->filter(fn (array $item): bool => $this->matchesSearch([$item['name'] ?? '', $item['billing_type_name'] ?? '', $item['notes'] ?? '']))
                ->map(function (array $item): array {
                    $pathSummary = collect($item['path_quotas'] ?? [])
                        ->filter(fn (array $quota): bool => (int) ($quota['quota'] ?? 0) > 0)
                        ->map(fn (array $quota): string => ($quota['admission_path_name'] ?? 'Jalur').' ('.number_format((int) ($quota['quota'] ?? 0)).')')
                        ->implode(', ');

                    $majorSummary = collect($item['major_prices'] ?? [])
                        ->filter(fn (array $price): bool => (int) ($price['amount'] ?? 0) > 0)
                        ->map(fn (array $price): string => ($price['major_name'] ?? 'Jurusan').' (Rp '.number_format((int) ($price['amount'] ?? 0), 0, ',', '.').')')
                        ->implode(', ');

                    return [
                        'id' => $item['id'],
                        'name' => $item['name'],
                        'date_label' => $this->dateRangeLabel($item['start_date'] ?? null, $item['end_date'] ?? null),
                        'quota_label' => $item['quota_type'] === 'per_path'
                            ? ($pathSummary !== '' ? $pathSummary : 'Per jalur belum diisi')
                            : number_format((int) ($item['quota_total'] ?? 0)),
                        'fee_label' => $item['fee_scope'] === 'per_major'
                            ? ($majorSummary !== '' ? $majorSummary : 'Biaya per jurusan belum diisi')
                            : 'Rp '.number_format((int) ($item['fee_amount'] ?? 0), 0, ',', '.'),
                        'billing_type_name' => $item['billing_type_name'] ?? '-',
                        'status' => $item['status'] ?? 'inactive',
                        'is_public' => (bool) ($item['is_public'] ?? true),
                    ];
                })
                ->values()
                ->all(),
        );
    }

    protected function customStatusRows(): array
    {
        $institutionName = $this->currentInstitution()?->name ?? '-';

        return $this->limitRows(
            collect($this->customStatuses)
                ->filter(fn (array $status): bool => $this->matchesSearch([$institutionName, $status['name'] ?? '']))
                ->sortBy('order')
                ->map(function (array $status) use ($institutionName): array {
                    return [
                        'id' => $status['id'],
                        'institution_name' => $institutionName,
                        'name' => $status['name'],
                        'order' => (int) ($status['order'] ?? 1),
                        'status' => (bool) ($status['is_active'] ?? true) ? 'active' : 'inactive',
                        'applicant_total' => (int) ($status['applicant_total'] ?? 0),
                        'created_at_label' => filled($status['created_at'] ?? null)
                            ? Carbon::parse((string) $status['created_at'])->translatedFormat('l, d F Y H:i')
                            : '-',
                    ];
                })
                ->values()
                ->all(),
        );
    }

    protected function customFormRows(): array
    {
        return $this->limitRows(
            collect($this->customFormSections)
                ->filter(fn (array $field): bool => $this->matchesSearch([$field['label'] ?? '', $field['category'] ?? '', $field['input_type'] ?? '']))
                ->values()
                ->all(),
        );
    }

    protected function admissionPathRows(): array
    {
        return $this->limitRows(
            collect($this->admissionPaths)
                ->filter(fn (array $path): bool => $this->matchesSearch([$path['name'] ?? '', $path['discount_type'] ?? '']))
                ->values()
                ->all(),
        );
    }

    protected function educationProgramRows(): array
    {
        return $this->limitRows(
            collect($this->educationPrograms)
                ->filter(fn (array $program): bool => $this->matchesSearch([$program['name'] ?? '']))
                ->values()
                ->all(),
        );
    }

    protected function feeTypeRows(): array
    {
        return $this->limitRows(
            collect($this->feeTypes)
                ->filter(fn (array $feeType): bool => $this->matchesSearch([$feeType['name'] ?? '']))
                ->values()
                ->all(),
        );
    }

    protected function reRegistrationRows(): array
    {
        return $this->limitRows(
            collect($this->reRegistrationFees)
                ->filter(fn (array $row): bool => $this->matchesSearch([$row['major_name'] ?? '', $row['fee_type_name'] ?? '', $row['notes'] ?? '']))
                ->values()
                ->all(),
        );
    }

    protected function limitRows(array $rows): array
    {
        return collect($rows)
            ->take($this->perPage)
            ->values()
            ->all();
    }

    protected function matchesSearch(array $values): bool
    {
        $search = Str::lower(trim($this->search));

        if ($search === '') {
            return true;
        }

        $haystack = collect($values)
            ->map(function (mixed $value): string {
                if (is_scalar($value) || $value === null) {
                    return (string) $value;
                }

                return '';
            })
            ->implode(' ');

        return str_contains(Str::lower($haystack), $search);
    }

    protected function resetLocalForms(): void
    {
        $this->activeModal = '';
        $this->homepageStepForm = $this->newHomepageStepForm();
        $this->homepageStepIllustrationImage = null;
        $this->editingHomepageStepId = '';

        $this->scheduleForm = $this->newScheduleForm();
        $this->editingScheduleId = '';

        $this->customStatusForm = $this->newCustomStatusForm();
        $this->editingCustomStatusId = '';

        $this->customFieldForm = $this->newCustomFieldForm();
        $this->editingCustomFieldId = '';

        $this->admissionPathForm = $this->newAdmissionPathForm();
        $this->editingAdmissionPathId = '';

        $this->educationProgramForm = $this->newEducationProgramForm();
        $this->editingEducationProgramId = '';

        $this->feeTypeForm = $this->newFeeTypeForm();
        $this->editingFeeTypeId = '';

        $this->requirementBlockForm = $this->newContentBlockForm('text');
        $this->editingRequirementBlockId = '';
        $this->requirementBlockImage = null;

        $this->informationBlockForm = $this->newContentBlockForm('text');
        $this->editingInformationBlockId = '';
        $this->informationBlockImage = null;

        $this->reRegistrationFeeForm = $this->newReRegistrationFeeForm();
        $this->editingReRegistrationFeeId = '';
    }

    protected function openFormModal(string $modal): void
    {
        $this->activeModal = $modal;
    }

    protected function closeFormModal(): void
    {
        $this->activeModal = '';
    }

    protected function resetStateForMissingInstitution(): void
    {
        $this->profileTitle = '';
        $this->profilePhone = '';
        $this->profileAddress = '';
        $this->profileEmail = '';
        $this->profileContactName = '';
        $this->profileContactPhone = '';
        $this->profileStatus = 'active';
        $this->profileAcademicYearId = '';
        $this->profileSortOrder = '1';
        $this->profileWebsiteUrl = '';
        $this->profileExistingLogoPath = null;
        $this->profileLogo = null;
        $this->homepageSteps = [];
        $this->scheduleItems = [];
        $this->customStatuses = [];
        $this->standardFormSections = [];
        $this->customFormSections = [];
        $this->admissionPaths = [];
        $this->educationPrograms = [];
        $this->feeTypes = [];
        $this->requirementBlocks = [];
        $this->informationBlocks = [];
        $this->reRegistrationFees = [];
        $this->resetLocalForms();
    }

    protected function newHomepageStepForm(): array
    {
        return [
            'id' => '',
            'order' => max(count($this->homepageSteps) + 1, 1),
            'name' => '',
            'description' => '',
            'illustration_type' => 'none',
            'illustration_path' => null,
            'lottie_url' => '',
            'icon' => 'clipboard',
            'is_visible' => true,
        ];
    }

    protected function newScheduleForm(): array
    {
        return [
            'id' => '',
            'name' => '',
            'start_date' => '',
            'end_date' => '',
            'quota_type' => 'global',
            'quota_total' => 0,
            'path_quotas' => $this->mergeSchedulePathQuotas([]),
            'fee_scope' => 'all_majors',
            'billing_type_id' => '',
            'billing_status_position' => 'after_registration',
            'fee_amount' => 0,
            'original_fee_amount' => 0,
            'minimum_payment' => 0,
            'notes' => '',
            'major_prices' => $this->mergeScheduleMajorPrices([]),
            'status' => 'active',
            'is_public' => true,
        ];
    }

    protected function mergeScheduleForm(array $item): array
    {
        return [
            'id' => (string) ($item['id'] ?? ''),
            'name' => (string) ($item['name'] ?? ''),
            'start_date' => (string) ($item['start_date'] ?? ''),
            'end_date' => (string) ($item['end_date'] ?? ''),
            'quota_type' => (string) ($item['quota_type'] ?? 'global'),
            'quota_total' => (int) ($item['quota_total'] ?? 0),
            'path_quotas' => $this->mergeSchedulePathQuotas((array) ($item['path_quotas'] ?? [])),
            'fee_scope' => (string) ($item['fee_scope'] ?? 'all_majors'),
            'billing_type_id' => (string) ($item['billing_type_id'] ?? ''),
            'billing_status_position' => (string) ($item['billing_status_position'] ?? 'after_registration'),
            'fee_amount' => (int) ($item['fee_amount'] ?? 0),
            'original_fee_amount' => (int) ($item['original_fee_amount'] ?? 0),
            'minimum_payment' => (int) ($item['minimum_payment'] ?? 0),
            'notes' => (string) ($item['notes'] ?? ''),
            'major_prices' => $this->mergeScheduleMajorPrices((array) ($item['major_prices'] ?? [])),
            'status' => (string) ($item['status'] ?? 'active'),
            'is_public' => (bool) ($item['is_public'] ?? true),
        ];
    }

    protected function newCustomStatusForm(): array
    {
        return [
            'id' => '',
            'name' => '',
            'order' => max(count($this->customStatuses) + 1, 1),
            'is_active' => true,
            'applicant_total' => 0,
            'created_at' => now()->toIso8601String(),
        ];
    }

    protected function newCustomFieldForm(): array
    {
        return [
            'id' => '',
            'label' => '',
            'category' => 'Data Diri Calon Siswa',
            'input_type' => 'Teks',
            'is_visible' => true,
            'is_required' => false,
            'admission_path' => 'Semua',
            'options_text' => '',
        ];
    }

    protected function newAdmissionPathForm(): array
    {
        return [
            'id' => '',
            'name' => '',
            'discount_type' => 'nominal',
            'amount' => 0,
            'is_active' => true,
        ];
    }

    protected function newEducationProgramForm(): array
    {
        return [
            'id' => '',
            'name' => '',
            'is_active' => true,
        ];
    }

    protected function newFeeTypeForm(): array
    {
        return [
            'id' => '',
            'name' => '',
            'is_active' => true,
        ];
    }

    protected function newContentBlockForm(string $type): array
    {
        return [
            'id' => '',
            'type' => $type,
            'content' => '',
            'image_path' => null,
        ];
    }

    protected function newReRegistrationFeeForm(): array
    {
        return [
            'id' => '',
            'major_id' => '',
            'fee_type_id' => '',
            'amount' => 0,
            'notes' => '',
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     * @return array<int, array<string, mixed>>
     */
    protected function reorderHomepageSteps(array $steps): array
    {
        return collect($steps)
            ->values()
            ->map(function (array $step, int $index): array {
                $step['order'] = $index + 1;

                return $step;
            })
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function reindexCustomStatuses(array $items): array
    {
        return collect($items)
            ->values()
            ->map(function (array $status, int $index): array {
                $status['order'] = $index + 1;

                return $status;
            })
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $existing
     * @return array<int, array<string, mixed>>
     */
    protected function mergeSchedulePathQuotas(array $existing): array
    {
        $existingById = collect($existing)
            ->filter(fn (array $row): bool => filled($row['admission_path_id'] ?? null))
            ->keyBy(fn (array $row): string => (string) $row['admission_path_id']);

        return collect($this->admissionPaths)
            ->filter(fn (array $path): bool => (bool) ($path['is_active'] ?? false))
            ->map(function (array $path) use ($existingById): array {
                $match = $existingById->get((string) $path['id'], []);

                return [
                    'admission_path_id' => (string) $path['id'],
                    'admission_path_name' => (string) $path['name'],
                    'quota' => (int) ($match['quota'] ?? 0),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $existing
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeSchedulePathQuotas(array $existing): array
    {
        return collect($this->mergeSchedulePathQuotas($existing))
            ->map(function (array $row) use ($existing): array {
                $match = collect($existing)->firstWhere('admission_path_id', $row['admission_path_id']);
                $row['quota'] = (int) data_get($match, 'quota', $row['quota']);

                return $row;
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $existing
     * @return array<int, array<string, mixed>>
     */
    protected function mergeScheduleMajorPrices(array $existing): array
    {
        $existingById = collect($existing)
            ->filter(fn (array $row): bool => filled($row['major_id'] ?? null))
            ->keyBy(fn (array $row): string => (string) $row['major_id']);

        return $this->majors()
            ->map(function (Major $major) use ($existingById): array {
                $match = $existingById->get($major->id, []);

                return [
                    'major_id' => $major->id,
                    'major_name' => $major->name,
                    'amount' => (int) ($match['amount'] ?? 0),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $existing
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeScheduleMajorPrices(array $existing): array
    {
        return collect($this->mergeScheduleMajorPrices($existing))
            ->map(function (array $row) use ($existing): array {
                $match = collect($existing)->firstWhere('major_id', $row['major_id']);
                $row['amount'] = (int) data_get($match, 'amount', $row['amount']);

                return $row;
            })
            ->values()
            ->all();
    }

    protected function dateRangeLabel(?string $startDate, ?string $endDate): string
    {
        if (blank($startDate) && blank($endDate)) {
            return '-';
        }

        if (filled($startDate) && filled($endDate)) {
            return Carbon::parse($startDate)->translatedFormat('d M Y').' s/d '.Carbon::parse($endDate)->translatedFormat('d M Y');
        }

        return filled($startDate)
            ? Carbon::parse($startDate)->translatedFormat('d M Y')
            : Carbon::parse((string) $endDate)->translatedFormat('d M Y');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function buildCustomFieldOptions(string $optionsText): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $optionsText) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->map(fn (string $label): array => [
                'value' => Str::slug($label),
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    protected function resolveFeeTypeName(?string $feeTypeId): string
    {
        $match = collect($this->feeTypes)->firstWhere('id', $feeTypeId);

        return (string) ($match['name'] ?? 'Jenis Tagihan');
    }

    protected function resolveMajorName(?string $majorId): string
    {
        if (blank($majorId)) {
            return 'Umum';
        }

        $major = $this->majors()->firstWhere('id', $majorId);

        return $major?->name ?? 'Jurusan';
    }

    /**
     * @return array<int, string>
     */
    protected function selectedMajorIds(): array
    {
        return collect([
            $this->reRegistrationFeeForm['major_id'] ?? null,
            collect($this->reRegistrationFees)->pluck('major_id')->all(),
            collect($this->scheduleForm['major_prices'] ?? [])->pluck('major_id')->all(),
            collect($this->scheduleItems)
                ->flatMap(fn (array $item): array => collect($item['major_prices'] ?? [])->pluck('major_id')->all())
                ->all(),
        ])
            ->flatten()
            ->filter(fn (mixed $value): bool => filled($value))
            ->map(fn (mixed $value): string => (string) $value)
            ->unique()
            ->values()
            ->all();
    }

    protected function storeUploadedImage(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, $this->mediaDisk());
    }

    protected function currentInstitution(): ?StaffInstitution
    {
        if ($this->institutionId === '') {
            return null;
        }

        return $this->institutions()->firstWhere('id', $this->institutionId);
    }

    protected function currentSettingModel(): ?PpdbWebSetting
    {
        $institution = $this->currentInstitution();

        if (! $institution) {
            return null;
        }

        return $this->settingsService()->forInstitution($institution);
    }

    /**
     * @return Collection<int, StaffInstitution>
     */
    protected function institutions(): Collection
    {
        return StaffInstitution::query()
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, AcademicYear>
     */
    protected function academicYears(): Collection
    {
        return AcademicYear::query()
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();
    }

    /**
     * @return Collection<int, Major>
     */
    protected function majors(): Collection
    {
        return MasterDataSelectOptions::forQuery(
            Major::query(),
            $this->selectedMajorIds(),
        );
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function majorOptions(): array
    {
        return $this->majors()
            ->map(fn (Major $major): array => [
                'value' => $major->id,
                'label' => $major->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function activeAdmissionPathOptions(): array
    {
        return collect($this->admissionPaths)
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
    protected function activeFeeTypeOptions(): array
    {
        return collect($this->feeTypes)
            ->filter(fn (array $feeType): bool => (bool) ($feeType['is_active'] ?? false))
            ->map(fn (array $feeType): array => [
                'value' => (string) $feeType['id'],
                'label' => (string) $feeType['name'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected function ppdbStatusOptions(): array
    {
        return [
            'active' => 'Aktif',
            'inactive' => 'Tidak Aktif',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function discountTypeOptions(): array
    {
        return [
            'nominal' => 'Nominal',
            'percent' => 'Persentase',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function billingStatusOptions(): array
    {
        return [
            'after_registration' => 'Setelah Pendaftaran',
            'before_selection' => 'Sebelum Seleksi',
            'after_selection' => 'Setelah Seleksi',
            'before_re_registration' => 'Sebelum Daftar Ulang',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function customFieldCategoryOptions(): array
    {
        return [
            'Data Diri Calon Siswa',
            'Data Pendidikan',
            'Data Kesehatan',
            'Data Orang Tua',
            'Data Dokumen/File',
            'Informasi Tambahan',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function customFieldInputTypeOptions(): array
    {
        return ['Teks', 'Paragraf', 'Angka', 'Uang', 'Tanggal', 'File', 'Pilihan'];
    }

    /**
     * @return array<int, int>
     */
    protected function perPageOptions(): array
    {
        return [10, 25, 50];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function specialProgramsPayload(): array
    {
        return [
            'admission_paths' => $this->admissionPaths,
            'education_programs' => $this->educationPrograms,
            'fee_types' => $this->feeTypes,
        ];
    }

    protected function settingsService(): PpdbWebSettingsService
    {
        return app(PpdbWebSettingsService::class);
    }

    protected function analyticsService(): PpdbAnalyticsService
    {
        return app(PpdbAnalyticsService::class);
    }

    protected function mediaDisk(): string
    {
        return (string) config('cendekia.storage.media_disk', 'public');
    }

    protected function authorizeUpdate(): void
    {
        Gate::authorize(PermissionName::PpdbUpdate->value);
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }
}
