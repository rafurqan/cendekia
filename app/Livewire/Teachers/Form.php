<?php

namespace App\Livewire\Teachers;

use App\Enums\Gender;
use App\Enums\PermissionName;
use App\Enums\UserStatus;
use App\Models\EducationLevel;
use App\Models\MemberCard;
use App\Models\RankGroup;
use App\Models\StaffInstitution;
use App\Models\Teacher;
use App\Models\TeacherType;
use App\Repositories\TeacherRepository;
use App\Services\RecordAccessService;
use App\Services\TeacherManagementService;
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

    public ?string $teacherId = null;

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

    public string $teacherTypeId = '';

    public string $employeeNumber = '';

    public string $cardNumber = '';

    public string $cardUid = '';

    public string $cardPin = '';

    public string $cardPinConfirmation = '';

    public string $status = '';

    public ?TemporaryUploadedFile $photo = null;

    public ?string $existingPhotoPath = null;

    public bool $removePhoto = false;

    public ?string $memberCardId = null;

    public ?string $cardCheckState = null;

    public ?string $cardCheckMessage = null;

    public function mount(?string $teacherId = null): void
    {
        $this->teacherId = $teacherId;

        if ($this->isEditing()) {
            Gate::authorize(PermissionName::TeachersUpdate->value);
            $this->fillFromExisting($this->teacherId);

            return;
        }

        Gate::authorize(PermissionName::TeachersCreate->value);
        $this->resetForm();
    }

    public function render(): View
    {
        return view('livewire.teachers.form', [
            'institutions' => MasterDataSelectOptions::forQuery(StaffInstitution::query(), $this->institutionId),
            'rankGroups' => MasterDataSelectOptions::forQuery(RankGroup::query(), $this->rankGroupId),
            'educationLevels' => MasterDataSelectOptions::forQuery(EducationLevel::query(), $this->educationLevelId),
            'teacherTypes' => MasterDataSelectOptions::forQuery(TeacherType::query(), $this->teacherTypeId),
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
        Gate::authorize($this->isEditing() ? PermissionName::TeachersUpdate->value : PermissionName::TeachersCreate->value);

        $validated = $this->validate($this->rules());
        $payload = $this->payloadFromValidated($validated);
        $payload['remove_photo'] = $this->removePhoto;

        if ($this->isEditing()) {
            $teacherResult = app(TeacherRepository::class)->findById($this->teacherId);
            /** @var Teacher $teacher */
            $teacher = $teacherResult->data() ?? abort(404);
            abort_unless(app(RecordAccessService::class)->canManageTeacher(auth()->user(), $teacher), 403);

            app(TeacherManagementService::class)->update($teacher, $payload);

            session()->flash('status', __('Data guru berhasil diperbarui.'));
        } else {
            app(TeacherManagementService::class)->create($payload);

            session()->flash('status', __('Data guru baru berhasil dibuat.'));
        }

        $this->redirectRoute('teachers.index', navigate: true);
    }

    public function cancel(): void
    {
        $this->redirectRoute('teachers.index', navigate: true);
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
            $this->cardCheckMessage = 'Nomor kartu ini sudah dipakai profil guru lain.';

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
        return $this->isEditing() ? 'Edit Data Guru' : 'Tambah Data Guru';
    }

    public function pageDescription(): string
    {
        return $this->isEditing()
            ? 'Perbarui master data guru secara terpisah dari halaman daftar agar form lebih fokus dan aman saat diedit.'
            : 'Isi data master guru pada halaman khusus agar proses input lebih rapi, fokus, dan siap dipakai ulang untuk modul lain.';
    }

    protected function isEditing(): bool
    {
        return filled($this->teacherId);
    }

    protected function fillFromExisting(string $teacherId): void
    {
        $teacherResult = app(TeacherRepository::class)->findById($teacherId);
        /** @var Teacher $teacher */
        $teacher = $teacherResult->data() ?? abort(404);
        abort_unless(app(RecordAccessService::class)->canManageTeacher(auth()->user(), $teacher), 403);

        $this->institutionId = (string) ($teacher->institution_id ?? '');
        $this->identityNumber = (string) ($teacher->identity_number ?? '');
        $this->fullName = $teacher->full_name;
        $this->startDate = $teacher->start_date?->format('Y-m-d') ?? '';
        $this->birthPlace = (string) ($teacher->birth_place ?? '');
        $this->rankGroupId = (string) ($teacher->rank_group_id ?? '');
        $this->birthDate = $teacher->birth_date?->format('Y-m-d') ?? '';
        $this->structuralPosition = (string) ($teacher->structural_position ?? '');
        $this->gender = $teacher->gender?->value ?? '';
        $this->functionalPosition = (string) ($teacher->functional_position ?? '');
        $this->address = (string) ($teacher->address ?? '');
        $this->educationLevelId = (string) ($teacher->education_level_id ?? '');
        $this->email = (string) ($teacher->email ?? '');
        $this->nuptk = (string) ($teacher->nuptk ?? '');
        $this->phone = (string) ($teacher->phone ?? '');
        $this->teacherTypeId = (string) ($teacher->teacher_type_id ?? '');
        $this->employeeNumber = (string) ($teacher->employee_number ?? '');
        $this->memberCardId = $teacher->memberCard?->id;
        $this->cardNumber = (string) ($teacher->memberCard?->card_number ?? '');
        $this->cardUid = (string) ($teacher->memberCard?->card_uid ?? '');
        $this->cardPin = '';
        $this->cardPinConfirmation = '';
        $this->status = $teacher->status;
        $this->existingPhotoPath = $teacher->photo_path;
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
            'identityNumber' => ['nullable', 'string', 'max:50', Rule::unique(Teacher::class, 'identity_number')->ignore($this->teacherId)],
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
            'email' => ['nullable', 'email', 'max:255', Rule::unique(Teacher::class, 'email')->ignore($this->teacherId)],
            'nuptk' => ['nullable', 'string', 'max:100', Rule::unique(Teacher::class, 'nuptk')->ignore($this->teacherId)],
            'phone' => ['required', 'string', 'max:30'],
            'teacherTypeId' => ['required', Rule::exists(TeacherType::class, 'id')],
            'employeeNumber' => ['required', 'string', 'max:100', Rule::unique(Teacher::class, 'employee_number')->ignore($this->teacherId)],
            'cardNumber' => ['nullable', 'string', 'max:100', 'required_with:cardUid,cardPin', Rule::unique(MemberCard::class, 'card_number')->ignore($this->memberCardId)],
            'cardUid' => ['nullable', 'string', 'max:100', Rule::unique(MemberCard::class, 'card_uid')->ignore($this->memberCardId)],
            'cardPin' => ['nullable', 'string', 'digits_between:4,12', 'required_with:cardPinConfirmation'],
            'cardPinConfirmation' => ['nullable', 'string', 'required_with:cardPin', 'same:cardPin'],
            'status' => ['required', new Enum(UserStatus::class)],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,heic,heif', 'max:10240'],
        ];
    }

    protected function resetForm(): void
    {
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
        $this->teacherTypeId = '';
        $this->employeeNumber = '';
        $this->cardNumber = '';
        $this->cardUid = '';
        $this->cardPin = '';
        $this->cardPinConfirmation = '';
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
            'identity_number' => blank($validated['identityNumber']) ? null : $validated['identityNumber'],
            'full_name' => $validated['fullName'],
            'start_date' => blank($validated['startDate']) ? null : $validated['startDate'],
            'birth_place' => blank($validated['birthPlace']) ? null : $validated['birthPlace'],
            'rank_group_id' => blank($validated['rankGroupId']) ? null : $validated['rankGroupId'],
            'birth_date' => blank($validated['birthDate']) ? null : $validated['birthDate'],
            'structural_position' => blank($validated['structuralPosition']) ? null : $validated['structuralPosition'],
            'gender' => $validated['gender'],
            'functional_position' => blank($validated['functionalPosition']) ? null : $validated['functionalPosition'],
            'address' => blank($validated['address']) ? null : $validated['address'],
            'education_level_id' => blank($validated['educationLevelId']) ? null : $validated['educationLevelId'],
            'email' => blank($validated['email']) ? null : $validated['email'],
            'nuptk' => blank($validated['nuptk']) ? null : $validated['nuptk'],
            'phone' => $validated['phone'],
            'teacher_type_id' => $validated['teacherTypeId'],
            'employee_number' => $validated['employeeNumber'],
            'card_number' => blank($validated['cardNumber']) ? null : $validated['cardNumber'],
            'card_uid' => blank($validated['cardUid']) ? null : $validated['cardUid'],
            'card_pin' => blank($validated['cardPin']) ? null : $validated['cardPin'],
            'status' => $validated['status'],
            'photo' => $validated['photo'] ?? null,
        ];
    }
}
