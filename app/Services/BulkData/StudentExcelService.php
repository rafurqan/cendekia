<?php

namespace App\Services\BulkData;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\MemberCard;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentManagementService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentExcelService extends BaseExcelDataService
{
    private const HEADERS = [
        'institution_code',
        'nis',
        'nisn',
        'full_name',
        'gender',
        'phone',
        'academic_year',
        'classroom_code',
        'email',
        'birth_place',
        'birth_date',
        'identity_number',
        'kip_number',
        'address',
        'card_number',
        'card_uid',
        'card_pin',
        'status',
    ];

    private const REQUIRED_HEADERS = [
        'institution_code',
        'nis',
        'full_name',
        'gender',
        'phone',
        'academic_year',
        'classroom_code',
    ];

    public function downloadTemplate(User $user): StreamedResponse
    {
        return $this->excel->download('template-import-siswa.xlsx', 'Template Siswa', self::HEADERS, [[
            'institution_code' => 'madrasah',
            'nis' => 'SIS-2026-0001',
            'nisn' => '0099887766',
            'full_name' => 'Nama Siswa',
            'gender' => 'female',
            'phone' => '081200000001',
            'academic_year' => '2026/2027',
            'classroom_code' => '7-a',
            'email' => 'siswa@example.sch.id',
            'birth_place' => 'Bandung',
            'birth_date' => '2011-02-15',
            'identity_number' => '',
            'kip_number' => '',
            'address' => 'Alamat siswa',
            'card_number' => 'CARD-SIS-0001',
            'card_uid' => '',
            'card_pin' => '123456',
            'status' => 'active',
        ]], $this->templateDropdowns($user));
    }

    public function downloadExport(User $user): StreamedResponse
    {
        $rows = $this->exportQuery($user)
            ->get()
            ->map(fn (Student $student): array => [
                'institution_code' => $student->institution?->code,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'full_name' => $student->full_name,
                'gender' => $student->gender?->value,
                'phone' => $student->phone,
                'academic_year' => $student->academicYear?->name,
                'classroom_code' => $student->classroom?->code,
                'email' => $student->email,
                'birth_place' => $student->birth_place,
                'birth_date' => $student->birth_date?->format('Y-m-d'),
                'identity_number' => $student->identity_number,
                'kip_number' => $student->kip_number,
                'address' => $student->address,
                'card_number' => $student->memberCard?->card_number,
                'card_uid' => $student->memberCard?->card_uid,
                'card_pin' => '',
                'status' => $student->status,
            ]);

        return $this->excel->download('export-siswa.xlsx', 'Data Siswa', self::HEADERS, $rows);
    }

    /**
     * @return array{imported_count: int, failed_count: int, errors: array<int, string>}
     */
    public function import(UploadedFile $file, User $user): array
    {
        return $this->importRows($file, self::REQUIRED_HEADERS, function (array $row) use ($user): void {
            DB::transaction(function () use ($row, $user): void {
                $this->upsertStudent($row, $user);
            });
        });
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function upsertStudent(array $row, User $user): void
    {
        $nis = $this->value($row, 'nis');
        $existing = $nis !== ''
            ? Student::query()->with('memberCard')->where('nis', $nis)->first()
            : null;

        if ($existing instanceof Student && ! $this->access->canManageStudent($user, $existing)) {
            throw $this->importFileError('Anda tidak punya akses mengubah siswa dengan NIS '.$nis.'.');
        }

        $payload = $this->payload($row, $user, $existing);

        if ($existing instanceof Student) {
            app(StudentManagementService::class)->update($existing, $payload);

            return;
        }

        app(StudentManagementService::class)->create($payload);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function payload(array $row, User $user, ?Student $existing): array
    {
        $institution = $this->institution($row, $user);
        $academicYear = $this->academicYear($row);
        $classroom = $this->classroom($row, $institution, $academicYear);
        $status = $this->normalizeStatus($this->nullableValue($row, 'status'));
        $gender = $this->normalizeGender($this->nullableValue($row, 'gender'));
        $cardNumber = $this->nullableValue($row, 'card_number');
        $cardUid = $this->nullableValue($row, 'card_uid');
        $cardPin = $this->nullableValue($row, 'card_pin');

        if ($existing?->memberCard && $cardNumber === null) {
            $cardNumber = $existing->memberCard->card_number;
            $cardUid ??= $existing->memberCard->card_uid;
        }

        $data = [
            'institution_id' => $institution->id,
            'nis' => $this->value($row, 'nis'),
            'nisn' => $this->nullableValue($row, 'nisn'),
            'full_name' => $this->value($row, 'full_name'),
            'gender' => $gender,
            'phone' => $this->value($row, 'phone'),
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $classroom->id,
            'grade_level_id' => $classroom->grade_level_id,
            'major_id' => $classroom->major_id,
            'email' => $this->nullableValue($row, 'email'),
            'birth_place' => $this->nullableValue($row, 'birth_place'),
            'birth_date' => $this->nullableValue($row, 'birth_date'),
            'identity_number' => $this->nullableValue($row, 'identity_number'),
            'kip_number' => $this->nullableValue($row, 'kip_number'),
            'address' => $this->nullableValue($row, 'address'),
            'card_number' => $cardNumber,
            'card_uid' => $cardUid,
            'card_pin' => $cardPin,
            'status' => $status,
        ];

        Validator::make($data, [
            'institution_id' => ['required', Rule::exists(StaffInstitution::class, 'id')],
            'nis' => ['required', 'string', 'max:100', Rule::unique(Student::class, 'nis')->ignore($existing?->id)],
            'nisn' => ['nullable', 'string', 'max:100', Rule::unique(Student::class, 'nisn')->ignore($existing?->id)],
            'full_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'phone' => ['required', 'string', 'max:30'],
            'academic_year_id' => ['required', Rule::exists(AcademicYear::class, 'id')],
            'classroom_id' => ['required', Rule::exists(Classroom::class, 'id')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique(Student::class, 'email')->ignore($existing?->id)],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique(Student::class, 'identity_number')->ignore($existing?->id)],
            'kip_number' => ['nullable', 'string', 'max:100', Rule::unique(Student::class, 'kip_number')->ignore($existing?->id)],
            'address' => ['nullable', 'string', 'max:1500'],
            'card_number' => [
                'nullable',
                'string',
                'max:100',
                'required_with:card_uid,card_pin',
                Rule::unique(MemberCard::class, 'card_number')->ignore($existing?->memberCard?->id),
            ],
            'card_uid' => ['nullable', 'string', 'max:100', Rule::unique(MemberCard::class, 'card_uid')->ignore($existing?->memberCard?->id)],
            'card_pin' => ['nullable', 'string', 'digits_between:4,12'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
        ], attributes: [
            'institution_id' => 'instansi',
            'nis' => 'NIS',
            'nisn' => 'NISN',
            'full_name' => 'nama siswa',
            'academic_year_id' => 'tahun ajaran',
            'classroom_id' => 'kelas',
            'card_number' => 'nomor kartu',
            'card_uid' => 'UID kartu',
            'card_pin' => 'PIN kartu',
        ])->validate();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function institution(array $row, User $user): StaffInstitution
    {
        $code = $this->value($row, 'institution_code');
        $institution = StaffInstitution::query()->where('code', $code)->first();

        if (! $institution instanceof StaffInstitution) {
            throw $this->importFileError('Kode instansi '.$code.' tidak ditemukan.');
        }

        if (! $this->access->canAccessInstitution($user, $institution->id)) {
            throw $this->importFileError('Anda tidak punya akses ke instansi '.$code.'.');
        }

        return $institution;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function academicYear(array $row): AcademicYear
    {
        $name = $this->value($row, 'academic_year');
        $academicYear = AcademicYear::query()->where('name', $name)->first();

        if (! $academicYear instanceof AcademicYear) {
            throw $this->importFileError('Tahun ajaran '.$name.' tidak ditemukan.');
        }

        return $academicYear;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function classroom(array $row, StaffInstitution $institution, AcademicYear $academicYear): Classroom
    {
        $code = $this->value($row, 'classroom_code');
        $classroom = Classroom::query()
            ->where('institution_id', $institution->id)
            ->where('academic_year_id', $academicYear->id)
            ->where('code', $code)
            ->first();

        if (! $classroom instanceof Classroom) {
            throw $this->importFileError('Kelas '.$code.' untuk '.$institution->code.' tahun ajaran '.$academicYear->name.' tidak ditemukan.');
        }

        return $classroom;
    }

    protected function exportQuery(User $user)
    {
        return Student::query()
            ->with(['institution', 'academicYear', 'classroom', 'memberCard'])
            ->when(! $this->access->isPlatformAdmin($user), function ($query) use ($user): void {
                $query->where('institution_id', $this->access->userInstitutionId($user) ?? '__none__');
            })
            ->orderBy('full_name')
            ->orderBy('nis');
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function templateDropdowns(User $user): array
    {
        return [
            'institution_code' => $this->institutionCodes($user),
            'gender' => ['male', 'female'],
            'academic_year' => AcademicYear::query()
                ->orderByDesc('start_date')
                ->pluck('name')
                ->all(),
            'classroom_code' => Classroom::query()
                ->when(! $this->access->isPlatformAdmin($user), function ($query) use ($user): void {
                    $query->where('institution_id', $this->access->userInstitutionId($user) ?? '__none__');
                })
                ->orderBy('code')
                ->pluck('code')
                ->unique()
                ->values()
                ->all(),
            'status' => ['active', 'inactive', 'suspended'],
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function institutionCodes(User $user): array
    {
        return StaffInstitution::query()
            ->when(! $this->access->isPlatformAdmin($user), function ($query) use ($user): void {
                $query->whereKey($this->access->userInstitutionId($user) ?? '__none__');
            })
            ->active()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->pluck('code')
            ->all();
    }
}
