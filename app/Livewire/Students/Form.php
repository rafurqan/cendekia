<?php

namespace App\Livewire\Students;

use App\Enums\Gender;
use App\Enums\GuardianRelation;
use App\Enums\PermissionName;
use App\Enums\UserStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\DormRoom;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\MemberCard;
use App\Models\Occupation;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\StudentTag;
use App\Repositories\StudentRepository;
use App\Services\RecordAccessService;
use App\Services\StudentManagementService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Form extends Component
{
    use WithFileUploads;

    public ?string $studentId = null;

    public string $institutionId = '';

    public string $previousSchoolName = '';

    public string $previousSchoolNpsn = '';

    public string $nisn = '';

    public string $fullName = '';

    public string $kipNumber = '';

    public string $birthPlace = '';

    public string $identityNumber = '';

    public string $birthDate = '';

    public string $academicYearId = '';

    public string $gender = '';

    public string $gradeLevelId = '';

    public string $address = '';

    public string $classroomId = '';

    public string $email = '';

    public string $majorId = '';

    public string $phone = '';

    public string $dormRoomId = '';

    public string $nis = '';

    public string $cardNumber = '';

    public string $cardUid = '';

    public string $cardPin = '';

    public string $cardPinConfirmation = '';

    public array $selectedTagIds = [];

    public string $selectedTagId = '';

    public string $fatherName = '';

    public string $fatherIdentityNumber = '';

    public string $fatherOccupationId = '';

    public string $fatherPhone = '';

    public string $motherName = '';

    public string $motherIdentityNumber = '';

    public string $motherOccupationId = '';

    public string $motherPhone = '';

    public string $status = '';

    public ?TemporaryUploadedFile $photo = null;

    public ?string $existingPhotoPath = null;

    public bool $removePhoto = false;

    public ?string $memberCardId = null;

    public ?string $cardCheckState = null;

    public ?string $cardCheckMessage = null;

    public function mount(?string $studentId = null): void
    {
        $this->studentId = $studentId;

        if ($this->isEditing()) {
            Gate::authorize(PermissionName::StudentsUpdate->value);
            $this->fillFromExisting($this->studentId);

            return;
        }

        Gate::authorize(PermissionName::StudentsCreate->value);
        $this->resetForm();
    }

    public function render(): View
    {
        return view('livewire.students.form', [
            'institutions' => MasterDataSelectOptions::forQuery(StaffInstitution::query(), $this->institutionId),
            'academicYears' => MasterDataSelectOptions::forQuery(
                AcademicYear::query(),
                $this->academicYearId,
                [['start_date', 'desc']],
            ),
            'gradeLevels' => MasterDataSelectOptions::forQuery(GradeLevel::query(), $this->gradeLevelId),
            'majors' => MasterDataSelectOptions::forQuery(Major::query(), $this->majorId),
            'dormRooms' => MasterDataSelectOptions::forQuery(DormRoom::query(), $this->dormRoomId),
            'occupations' => MasterDataSelectOptions::forQuery(
                Occupation::query(),
                array_filter([$this->fatherOccupationId, $this->motherOccupationId]),
            ),
            'availableTags' => MasterDataSelectOptions::forQuery(
                StudentTag::query(),
                $this->selectedTagIds,
            ),
            'selectedTags' => $this->selectedTags(),
            'classrooms' => $this->availableClassrooms(),
            'genderOptions' => Gender::options(),
            'isEditing' => $this->isEditing(),
        ]);
    }

    public function save(): void
    {
        Gate::authorize($this->isEditing() ? PermissionName::StudentsUpdate->value : PermissionName::StudentsCreate->value);

        $validated = $this->validate($this->rules());
        $payload = $this->payloadFromValidated($validated);
        $payload['remove_photo'] = $this->removePhoto;

        if ($this->isEditing()) {
            $studentResult = app(StudentRepository::class)->findById($this->studentId);
            /** @var Student $student */
            $student = $studentResult->data() ?? abort(404);
            abort_unless(app(RecordAccessService::class)->canManageStudent(auth()->user(), $student), 403);

            app(StudentManagementService::class)->update($student, $payload);

            session()->flash('status', __('Data siswa berhasil diperbarui.'));
        } else {
            app(StudentManagementService::class)->create($payload);

            session()->flash('status', __('Data siswa baru berhasil dibuat.'));
        }

        $this->redirectRoute('students.index', navigate: true);
    }

    public function cancel(): void
    {
        $this->redirectRoute('students.index', navigate: true);
    }

    public function addTag(): void
    {
        if (blank($this->selectedTagId)) {
            return;
        }

        if (! in_array($this->selectedTagId, $this->selectedTagIds, true)) {
            $this->selectedTagIds[] = $this->selectedTagId;
        }

        $this->selectedTagId = '';
    }

    public function removeTag(string $tagId): void
    {
        $this->selectedTagIds = collect($this->selectedTagIds)
            ->reject(fn (string $selectedId): bool => $selectedId === $tagId)
            ->values()
            ->all();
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
            $this->cardCheckMessage = 'Nomor kartu ini sudah dipakai anggota lain.';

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

    public function updatingAcademicYearId(): void
    {
        $this->classroomId = '';
    }

    public function updatingInstitutionId(): void
    {
        $this->classroomId = '';
    }

    public function updatingGradeLevelId(): void
    {
        $this->classroomId = '';
    }

    public function updatingMajorId(): void
    {
        $this->classroomId = '';
    }

    public function pageHeading(): string
    {
        return $this->isEditing() ? 'Edit Data Siswa' : 'Tambah Data Siswa';
    }

    public function pageDescription(): string
    {
        return $this->isEditing()
            ? 'Perbarui data master siswa secara terpisah dari halaman daftar agar form tetap fokus dan lebih aman saat diedit.'
            : 'Isi data master siswa pada halaman khusus agar struktur anggota tetap rapi, konsisten, dan mudah dikembangkan ke modul akademik berikutnya.';
    }

    protected function isEditing(): bool
    {
        return filled($this->studentId);
    }

    protected function fillFromExisting(string $studentId): void
    {
        $studentResult = app(StudentRepository::class)->findById($studentId);
        /** @var Student $student */
        $student = $studentResult->data() ?? abort(404);
        abort_unless(app(RecordAccessService::class)->canManageStudent(auth()->user(), $student), 403);

        $this->institutionId = (string) ($student->institution_id ?? '');
        $this->previousSchoolName = (string) ($student->previous_school_name ?? '');
        $this->previousSchoolNpsn = (string) ($student->previous_school_npsn ?? '');
        $this->nisn = (string) ($student->nisn ?? '');
        $this->fullName = $student->full_name;
        $this->kipNumber = (string) ($student->kip_number ?? '');
        $this->birthPlace = (string) ($student->birth_place ?? '');
        $this->identityNumber = (string) ($student->identity_number ?? '');
        $this->birthDate = $student->birth_date?->format('Y-m-d') ?? '';
        $this->academicYearId = (string) ($student->academic_year_id ?? '');
        $this->gender = $student->gender?->value ?? '';
        $this->gradeLevelId = (string) ($student->grade_level_id ?? '');
        $this->address = (string) ($student->address ?? '');
        $this->classroomId = (string) ($student->classroom_id ?? '');
        $this->email = (string) ($student->email ?? '');
        $this->majorId = (string) ($student->major_id ?? '');
        $this->phone = (string) ($student->phone ?? '');
        $this->dormRoomId = (string) ($student->dorm_room_id ?? '');
        $this->nis = (string) ($student->nis ?? '');
        $this->memberCardId = $student->memberCard?->id;
        $this->cardNumber = (string) ($student->memberCard?->card_number ?? '');
        $this->cardUid = (string) ($student->memberCard?->card_uid ?? '');
        $this->cardPin = '';
        $this->cardPinConfirmation = '';
        $this->selectedTagIds = $student->tags->pluck('id')->all();
        $this->status = $student->status;
        $this->existingPhotoPath = $student->photo_path;

        $father = $student->guardians->firstWhere('relation', GuardianRelation::Father->value)?->parentProfile;
        $mother = $student->guardians->firstWhere('relation', GuardianRelation::Mother->value)?->parentProfile;

        $this->fatherName = (string) ($father?->full_name ?? '');
        $this->fatherIdentityNumber = (string) ($father?->identity_number ?? '');
        $this->fatherOccupationId = (string) ($father?->occupation_id ?? '');
        $this->fatherPhone = (string) ($father?->phone ?? '');
        $this->motherName = (string) ($mother?->full_name ?? '');
        $this->motherIdentityNumber = (string) ($mother?->identity_number ?? '');
        $this->motherOccupationId = (string) ($mother?->occupation_id ?? '');
        $this->motherPhone = (string) ($mother?->phone ?? '');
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
            'previousSchoolName' => ['nullable', 'string', 'max:255'],
            'previousSchoolNpsn' => ['nullable', 'string', 'max:30'],
            'nisn' => ['nullable', 'string', 'max:100', Rule::unique(Student::class, 'nisn')->ignore($this->studentId)],
            'fullName' => ['required', 'string', 'max:255'],
            'kipNumber' => ['nullable', 'string', 'max:100', Rule::unique(Student::class, 'kip_number')->ignore($this->studentId)],
            'birthPlace' => ['nullable', 'string', 'max:255'],
            'identityNumber' => ['nullable', 'string', 'max:50', Rule::unique(Student::class, 'identity_number')->ignore($this->studentId)],
            'birthDate' => ['nullable', 'date'],
            'academicYearId' => ['required', Rule::exists(AcademicYear::class, 'id')],
            'gender' => ['required', new Enum(Gender::class)],
            'gradeLevelId' => ['required', Rule::exists(GradeLevel::class, 'id')],
            'address' => ['nullable', 'string', 'max:1500'],
            'classroomId' => [
                'required',
                Rule::exists(Classroom::class, 'id'),
                Rule::in($this->availableClassrooms()->pluck('id')->all()),
            ],
            'email' => ['nullable', 'email', 'max:255', Rule::unique(Student::class, 'email')->ignore($this->studentId)],
            'majorId' => ['nullable', Rule::exists(Major::class, 'id')],
            'phone' => ['required', 'string', 'max:30'],
            'dormRoomId' => ['nullable', Rule::exists(DormRoom::class, 'id')],
            'nis' => ['required', 'string', 'max:100', Rule::unique(Student::class, 'nis')->ignore($this->studentId)],
            'cardNumber' => ['nullable', 'string', 'max:100', 'required_with:cardUid,cardPin', Rule::unique(MemberCard::class, 'card_number')->ignore($this->memberCardId)],
            'cardUid' => ['nullable', 'string', 'max:100', Rule::unique(MemberCard::class, 'card_uid')->ignore($this->memberCardId)],
            'cardPin' => ['nullable', 'string', 'digits_between:4,12', 'required_with:cardPinConfirmation'],
            'cardPinConfirmation' => ['nullable', 'string', 'required_with:cardPin', 'same:cardPin'],
            'selectedTagIds' => ['nullable', 'array'],
            'selectedTagIds.*' => [Rule::exists(StudentTag::class, 'id')],
            'fatherName' => ['nullable', 'string', 'max:255'],
            'fatherIdentityNumber' => ['nullable', 'string', 'max:50'],
            'fatherOccupationId' => ['nullable', Rule::exists(Occupation::class, 'id')],
            'fatherPhone' => ['nullable', 'string', 'max:30'],
            'motherName' => ['nullable', 'string', 'max:255'],
            'motherIdentityNumber' => ['nullable', 'string', 'max:50'],
            'motherOccupationId' => ['nullable', Rule::exists(Occupation::class, 'id')],
            'motherPhone' => ['nullable', 'string', 'max:30'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,heic,heif', 'max:10240'],
        ];
    }

    protected function resetForm(): void
    {
        $this->institutionId = '';
        $this->previousSchoolName = '';
        $this->previousSchoolNpsn = '';
        $this->nisn = '';
        $this->fullName = '';
        $this->kipNumber = '';
        $this->birthPlace = '';
        $this->identityNumber = '';
        $this->birthDate = '';
        $this->academicYearId = '';
        $this->gender = '';
        $this->gradeLevelId = '';
        $this->address = '';
        $this->classroomId = '';
        $this->email = '';
        $this->majorId = '';
        $this->phone = '';
        $this->dormRoomId = '';
        $this->nis = '';
        $this->cardNumber = '';
        $this->cardUid = '';
        $this->cardPin = '';
        $this->cardPinConfirmation = '';
        $this->selectedTagIds = [];
        $this->selectedTagId = '';
        $this->fatherName = '';
        $this->fatherIdentityNumber = '';
        $this->fatherOccupationId = '';
        $this->fatherPhone = '';
        $this->motherName = '';
        $this->motherIdentityNumber = '';
        $this->motherOccupationId = '';
        $this->motherPhone = '';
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
            'previous_school_name' => blank($validated['previousSchoolName']) ? null : $validated['previousSchoolName'],
            'previous_school_npsn' => blank($validated['previousSchoolNpsn']) ? null : $validated['previousSchoolNpsn'],
            'nisn' => blank($validated['nisn']) ? null : $validated['nisn'],
            'full_name' => $validated['fullName'],
            'kip_number' => blank($validated['kipNumber']) ? null : $validated['kipNumber'],
            'birth_place' => blank($validated['birthPlace']) ? null : $validated['birthPlace'],
            'identity_number' => blank($validated['identityNumber']) ? null : $validated['identityNumber'],
            'birth_date' => blank($validated['birthDate']) ? null : $validated['birthDate'],
            'academic_year_id' => $validated['academicYearId'],
            'gender' => $validated['gender'],
            'grade_level_id' => $validated['gradeLevelId'],
            'address' => blank($validated['address']) ? null : $validated['address'],
            'classroom_id' => $validated['classroomId'],
            'email' => blank($validated['email']) ? null : $validated['email'],
            'major_id' => blank($validated['majorId']) ? null : $validated['majorId'],
            'phone' => $validated['phone'],
            'dorm_room_id' => blank($validated['dormRoomId']) ? null : $validated['dormRoomId'],
            'nis' => $validated['nis'],
            'card_number' => blank($validated['cardNumber']) ? null : $validated['cardNumber'],
            'card_uid' => blank($validated['cardUid']) ? null : $validated['cardUid'],
            'card_pin' => blank($validated['cardPin']) ? null : $validated['cardPin'],
            'tag_ids' => $validated['selectedTagIds'] ?? [],
            'father_name' => blank($validated['fatherName']) ? null : $validated['fatherName'],
            'father_identity_number' => blank($validated['fatherIdentityNumber']) ? null : $validated['fatherIdentityNumber'],
            'father_occupation_id' => blank($validated['fatherOccupationId']) ? null : $validated['fatherOccupationId'],
            'father_phone' => blank($validated['fatherPhone']) ? null : $validated['fatherPhone'],
            'mother_name' => blank($validated['motherName']) ? null : $validated['motherName'],
            'mother_identity_number' => blank($validated['motherIdentityNumber']) ? null : $validated['motherIdentityNumber'],
            'mother_occupation_id' => blank($validated['motherOccupationId']) ? null : $validated['motherOccupationId'],
            'mother_phone' => blank($validated['motherPhone']) ? null : $validated['motherPhone'],
            'status' => $this->status,
            'photo' => $validated['photo'] ?? null,
        ];
    }

    /**
     * @return Collection<int, Classroom>
     */
    protected function availableClassrooms(): Collection
    {
        return MasterDataSelectOptions::forQuery(
            Classroom::query()
                ->when($this->institutionId !== '', fn ($query) => $query->where('institution_id', $this->institutionId))
                ->when($this->academicYearId !== '', fn ($query) => $query->where('academic_year_id', $this->academicYearId))
                ->when($this->gradeLevelId !== '', fn ($query) => $query->where('grade_level_id', $this->gradeLevelId))
                ->when($this->majorId !== '', fn ($query) => $query->where(function ($classroomQuery): void {
                    $classroomQuery
                        ->where('major_id', $this->majorId)
                        ->orWhereNull('major_id');
                })),
            $this->classroomId,
        );
    }

    /**
     * @return Collection<int, StudentTag>
     */
    protected function selectedTags(): Collection
    {
        if ($this->selectedTagIds === []) {
            return collect();
        }

        return StudentTag::query()
            ->whereIn('id', $this->selectedTagIds)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
