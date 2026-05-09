<?php

namespace App\Livewire\Staff;

use App\Enums\Gender;
use App\Enums\PermissionName;
use App\Enums\UserStatus;
use App\Models\EducationLevel;
use App\Models\MemberCard;
use App\Models\RankGroup;
use App\Models\StaffInstitution;
use App\Models\StaffProfile;
use App\Models\StaffType;
use App\Repositories\StaffProfileRepository;
use App\Services\RecordAccessService;
use App\Services\StaffManagementService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Form extends Component
{
    use WithFileUploads;

    public ?string $staffId = null;

    public string $institutionId = '';

    public string $identityNumber = '';

    public string $fullName = '';

    public string $startDate = '';

    public string $birthPlace = '';

    public string $rankGroupId = '';

    public string $birthDate = '';

    public string $structuralPosition = '';

    public string $gender = '';

    public string $functionalPosition = '';

    public string $address = '';

    public string $educationLevelId = '';

    public string $email = '';

    public string $nuptk = '';

    public string $phone = '';

    public string $staffTypeId = '';

    public string $employeeNumber = '';

    public string $cardNumber = '';

    public string $cardUid = '';

    public string $status = '';

    public ?TemporaryUploadedFile $photo = null;

    public ?string $existingPhotoPath = null;

    public bool $removePhoto = false;

    public ?string $memberCardId = null;

    public ?string $cardCheckState = null;

    public ?string $cardCheckMessage = null;

    public function mount(?string $staffId = null): void
    {
        $this->staffId = $staffId;

        if ($this->isEditing()) {
            Gate::authorize(PermissionName::StaffUpdate->value);
            $this->fillFromExisting($this->staffId);

            return;
        }

        Gate::authorize(PermissionName::StaffCreate->value);
        $this->resetForm();
    }

    public function render(): View
    {
        return view('livewire.staff.form', [
            'institutions' => MasterDataSelectOptions::forQuery(StaffInstitution::query(), $this->institutionId),
            'rankGroups' => MasterDataSelectOptions::forQuery(RankGroup::query(), $this->rankGroupId),
            'educationLevels' => MasterDataSelectOptions::forQuery(EducationLevel::query(), $this->educationLevelId),
            'staffTypes' => MasterDataSelectOptions::forQuery(StaffType::query(), $this->staffTypeId),
            'genderOptions' => Gender::options(),
            'statusOptions' => [
                UserStatus::Active->value => 'Aktif',
                UserStatus::Inactive->value => 'Tidak aktif',
                UserStatus::Suspended->value => 'Ditangguhkan',
            ],
            'isEditing' => $this->isEditing(),
        ]);
    }

    public function save(): void
    {
        Gate::authorize($this->isEditing() ? PermissionName::StaffUpdate->value : PermissionName::StaffCreate->value);

        $validated = $this->validate($this->rules());
        $payload = $this->payloadFromValidated($validated);
        $payload['remove_photo'] = $this->removePhoto;

        if ($this->isEditing()) {
            $staffResult = app(StaffProfileRepository::class)->findById($this->staffId);
            /** @var StaffProfile $staff */
            $staff = $staffResult->data() ?? abort(404);
            abort_unless(app(RecordAccessService::class)->canManageStaffProfile(auth()->user(), $staff), 403);

            app(StaffManagementService::class)->update($staff, $payload);

            session()->flash('status', __('Data staf berhasil diperbarui.'));
        } else {
            app(StaffManagementService::class)->create($payload);

            session()->flash('status', __('Data staf baru berhasil dibuat.'));
        }

        $this->redirectRoute('staff.index', navigate: true);
    }

    public function cancel(): void
    {
        $this->redirectRoute('staff.index', navigate: true);
    }

    public function checkCardNumber(): void
    {
        if (blank($this->cardNumber)) {
            $this->cardCheckState = 'warning';
            $this->cardCheckMessage = 'Masukkan nomor kartu terlebih dahulu.';

            return;
        }

        $exists = MemberCard::query()
            ->when($this->memberCardId, fn ($query) => $query->whereKeyNot($this->memberCardId))
            ->where('card_number', $this->cardNumber)
            ->exists();

        if ($exists) {
            $this->cardCheckState = 'error';
            $this->cardCheckMessage = 'Nomor kartu ini sudah dipakai profil staf lain.';

            return;
        }

        $this->cardCheckState = 'success';
        $this->cardCheckMessage = 'Nomor kartu tersedia dan siap ditautkan.';
    }

    public function removeCurrentPhoto(): void
    {
        $this->removePhoto = true;
        $this->photo = null;
        $this->existingPhotoPath = null;
    }

    public function updatingCardNumber(): void
    {
        $this->cardCheckState = null;
        $this->cardCheckMessage = null;
    }

    public function pageHeading(): string
    {
        return $this->isEditing() ? 'Edit Data Staf' : 'Tambah Data Staf';
    }

    public function pageDescription(): string
    {
        return $this->isEditing()
            ? 'Perbarui master data staf secara terpisah dari halaman daftar agar form lebih fokus dan aman saat diedit.'
            : 'Isi data master staf pada halaman khusus agar proses input lebih rapi, fokus, dan siap dipakai ulang untuk modul lain.';
    }

    protected function isEditing(): bool
    {
        return filled($this->staffId);
    }

    protected function fillFromExisting(string $staffId): void
    {
        $staffResult = app(StaffProfileRepository::class)->findById($staffId);
        /** @var StaffProfile $staff */
        $staff = $staffResult->data() ?? abort(404);
        abort_unless(app(RecordAccessService::class)->canManageStaffProfile(auth()->user(), $staff), 403);

        $this->institutionId = (string) ($staff->institution_id ?? '');
        $this->identityNumber = (string) ($staff->identity_number ?? '');
        $this->fullName = $staff->full_name;
        $this->startDate = $staff->start_date?->format('Y-m-d') ?? '';
        $this->birthPlace = (string) ($staff->birth_place ?? '');
        $this->rankGroupId = (string) ($staff->rank_group_id ?? '');
        $this->birthDate = $staff->birth_date?->format('Y-m-d') ?? '';
        $this->structuralPosition = (string) ($staff->structural_position ?? '');
        $this->gender = $staff->gender?->value ?? '';
        $this->functionalPosition = (string) ($staff->functional_position ?? '');
        $this->address = (string) ($staff->address ?? '');
        $this->educationLevelId = (string) ($staff->education_level_id ?? '');
        $this->email = (string) ($staff->email ?? '');
        $this->nuptk = (string) ($staff->nuptk ?? '');
        $this->phone = (string) ($staff->phone ?? '');
        $this->staffTypeId = (string) ($staff->staff_type_id ?? '');
        $this->employeeNumber = (string) ($staff->employee_number ?? '');
        $this->memberCardId = $staff->memberCard?->id;
        $this->cardNumber = (string) ($staff->memberCard?->card_number ?? '');
        $this->cardUid = (string) ($staff->memberCard?->card_uid ?? '');
        $this->status = $staff->status;
        $this->existingPhotoPath = $staff->photo_path;
        $this->photo = null;
        $this->removePhoto = false;
        $this->cardCheckState = null;
        $this->cardCheckMessage = null;
        $this->resetErrorBag();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'institutionId' => ['required', Rule::exists(StaffInstitution::class, 'id'), $this->institutionAccessRule()],
            'identityNumber' => ['nullable', 'string', 'max:50', Rule::unique(StaffProfile::class, 'identity_number')->ignore($this->staffId)],
            'fullName' => ['required', 'string', 'max:255'],
            'startDate' => ['nullable', 'date'],
            'birthPlace' => ['nullable', 'string', 'max:255'],
            'rankGroupId' => ['nullable', Rule::exists(RankGroup::class, 'id')],
            'birthDate' => ['nullable', 'date'],
            'structuralPosition' => ['nullable', 'string', 'max:255'],
            'gender' => ['required', new Enum(Gender::class)],
            'functionalPosition' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1500'],
            'educationLevelId' => ['nullable', Rule::exists(EducationLevel::class, 'id')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique(StaffProfile::class, 'email')->ignore($this->staffId)],
            'nuptk' => ['nullable', 'string', 'max:100', Rule::unique(StaffProfile::class, 'nuptk')->ignore($this->staffId)],
            'phone' => ['required', 'string', 'max:30'],
            'staffTypeId' => ['required', Rule::exists(StaffType::class, 'id')],
            'employeeNumber' => ['required', 'string', 'max:100', Rule::unique(StaffProfile::class, 'employee_number')->ignore($this->staffId)],
            'cardNumber' => ['nullable', 'string', 'max:100', 'required_with:cardUid', Rule::unique(MemberCard::class, 'card_number')->ignore($this->memberCardId)],
            'cardUid' => ['nullable', 'string', 'max:100', Rule::unique(MemberCard::class, 'card_uid')->ignore($this->memberCardId)],
            'status' => ['required', new Enum(UserStatus::class)],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,heic,heif', 'max:10240'],
        ];
    }

    protected function resetForm(): void
    {
        $this->staffId = null;
        $this->institutionId = '';
        $this->identityNumber = '';
        $this->fullName = '';
        $this->startDate = '';
        $this->birthPlace = '';
        $this->rankGroupId = '';
        $this->birthDate = '';
        $this->structuralPosition = '';
        $this->gender = '';
        $this->functionalPosition = '';
        $this->address = '';
        $this->educationLevelId = '';
        $this->email = '';
        $this->nuptk = '';
        $this->phone = '';
        $this->staffTypeId = '';
        $this->employeeNumber = '';
        $this->cardNumber = '';
        $this->cardUid = '';
        $this->status = UserStatus::Active->value;
        $this->photo = null;
        $this->existingPhotoPath = null;
        $this->removePhoto = false;
        $this->memberCardId = null;
        $this->cardCheckState = null;
        $this->cardCheckMessage = null;
        $this->resetErrorBag();
    }

    protected function institutionAccessRule(): callable
    {
        return function (string $attribute, mixed $value, callable $fail): void {
            if (! app(RecordAccessService::class)->canAccessInstitution(auth()->user(), filled($value) ? (string) $value : null)) {
                $fail('Instansi tidak valid untuk akun Anda.');
            }
        };
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function payloadFromValidated(array $validated): array
    {
        return [
            'institution_id' => $validated['institutionId'],
            'identity_number' => $validated['identityNumber'] ?: null,
            'full_name' => $validated['fullName'],
            'start_date' => $validated['startDate'] ?: null,
            'birth_place' => $validated['birthPlace'] ?: null,
            'rank_group_id' => $validated['rankGroupId'] ?: null,
            'birth_date' => $validated['birthDate'] ?: null,
            'structural_position' => $validated['structuralPosition'] ?: null,
            'gender' => $validated['gender'],
            'functional_position' => $validated['functionalPosition'] ?: null,
            'address' => $validated['address'] ?: null,
            'education_level_id' => $validated['educationLevelId'] ?: null,
            'email' => $validated['email'] ?: null,
            'nuptk' => $validated['nuptk'] ?: null,
            'phone' => $validated['phone'],
            'staff_type_id' => $validated['staffTypeId'],
            'employee_number' => $validated['employeeNumber'],
            'card_number' => blank($validated['cardNumber']) ? null : $validated['cardNumber'],
            'card_uid' => blank($validated['cardUid']) ? null : $validated['cardUid'],
            'status' => $validated['status'],
            'photo' => $validated['photo'] ?? null,
        ];
    }
}
