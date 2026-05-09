<?php

namespace App\Services\BulkData;

use App\Models\MemberCard;
use App\Models\StaffInstitution;
use App\Models\Teacher;
use App\Models\TeacherType;
use App\Models\User;
use App\Services\TeacherManagementService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherExcelService extends BaseExcelDataService
{
    private const HEADERS = [
        'institution_code',
        'employee_number',
        'full_name',
        'gender',
        'phone',
        'teacher_type_code',
        'email',
        'birth_place',
        'birth_date',
        'start_date',
        'identity_number',
        'nuptk',
        'address',
        'card_number',
        'card_uid',
        'card_pin',
        'status',
    ];

    private const REQUIRED_HEADERS = [
        'institution_code',
        'employee_number',
        'full_name',
        'gender',
        'phone',
        'teacher_type_code',
    ];

    public function downloadTemplate(User $user): StreamedResponse
    {
        return $this->excel->download('template-import-guru.xlsx', 'Template Guru', self::HEADERS, [[
            'institution_code' => 'school',
            'employee_number' => 'GRU-2026-0001',
            'full_name' => 'Nama Guru',
            'gender' => 'male',
            'phone' => '081200000002',
            'teacher_type_code' => 'subject-teacher',
            'email' => 'guru@example.sch.id',
            'birth_place' => 'Jakarta',
            'birth_date' => '1990-01-15',
            'start_date' => '2026-07-01',
            'identity_number' => '',
            'nuptk' => '',
            'address' => 'Alamat guru',
            'card_number' => 'CARD-GRU-0001',
            'card_uid' => '',
            'card_pin' => '123456',
            'status' => 'active',
        ]], $this->templateDropdowns($user));
    }

    public function downloadExport(User $user): StreamedResponse
    {
        $rows = $this->exportQuery($user)
            ->get()
            ->map(fn (Teacher $teacher): array => [
                'institution_code' => $teacher->institution?->code,
                'employee_number' => $teacher->employee_number,
                'full_name' => $teacher->full_name,
                'gender' => $teacher->gender?->value,
                'phone' => $teacher->phone,
                'teacher_type_code' => $teacher->teacherType?->code,
                'email' => $teacher->email,
                'birth_place' => $teacher->birth_place,
                'birth_date' => $teacher->birth_date?->format('Y-m-d'),
                'start_date' => $teacher->start_date?->format('Y-m-d'),
                'identity_number' => $teacher->identity_number,
                'nuptk' => $teacher->nuptk,
                'address' => $teacher->address,
                'card_number' => $teacher->memberCard?->card_number,
                'card_uid' => $teacher->memberCard?->card_uid,
                'card_pin' => '',
                'status' => $teacher->status,
            ]);

        return $this->excel->download('export-guru.xlsx', 'Data Guru', self::HEADERS, $rows);
    }

    /**
     * @return array{imported_count: int, failed_count: int, errors: array<int, string>}
     */
    public function import(UploadedFile $file, User $user): array
    {
        return $this->importRows($file, self::REQUIRED_HEADERS, function (array $row) use ($user): void {
            DB::transaction(function () use ($row, $user): void {
                $this->upsertTeacher($row, $user);
            });
        });
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function upsertTeacher(array $row, User $user): void
    {
        $employeeNumber = $this->value($row, 'employee_number');
        $existing = $employeeNumber !== ''
            ? Teacher::query()->with('memberCard')->where('employee_number', $employeeNumber)->first()
            : null;

        if ($existing instanceof Teacher && ! $this->access->canManageTeacher($user, $existing)) {
            throw $this->importFileError('Anda tidak punya akses mengubah guru dengan nomor induk '.$employeeNumber.'.');
        }

        $payload = $this->payload($row, $user, $existing);

        if ($existing instanceof Teacher) {
            app(TeacherManagementService::class)->update($existing, $payload);

            return;
        }

        app(TeacherManagementService::class)->create($payload);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function payload(array $row, User $user, ?Teacher $existing): array
    {
        $institution = $this->institution($row, $user);
        $teacherType = $this->teacherType($row);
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
            'employee_number' => $this->value($row, 'employee_number'),
            'full_name' => $this->value($row, 'full_name'),
            'gender' => $gender,
            'phone' => $this->value($row, 'phone'),
            'teacher_type_id' => $teacherType->id,
            'email' => $this->nullableValue($row, 'email'),
            'birth_place' => $this->nullableValue($row, 'birth_place'),
            'birth_date' => $this->nullableValue($row, 'birth_date'),
            'start_date' => $this->nullableValue($row, 'start_date'),
            'identity_number' => $this->nullableValue($row, 'identity_number'),
            'nuptk' => $this->nullableValue($row, 'nuptk'),
            'address' => $this->nullableValue($row, 'address'),
            'card_number' => $cardNumber,
            'card_uid' => $cardUid,
            'card_pin' => $cardPin,
            'status' => $status,
        ];

        Validator::make($data, [
            'institution_id' => ['required', Rule::exists(StaffInstitution::class, 'id')],
            'employee_number' => ['required', 'string', 'max:100', Rule::unique(Teacher::class, 'employee_number')->ignore($existing?->id)],
            'full_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'phone' => ['required', 'string', 'max:30'],
            'teacher_type_id' => ['required', Rule::exists(TeacherType::class, 'id')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique(Teacher::class, 'email')->ignore($existing?->id)],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique(Teacher::class, 'identity_number')->ignore($existing?->id)],
            'nuptk' => ['nullable', 'string', 'max:100', Rule::unique(Teacher::class, 'nuptk')->ignore($existing?->id)],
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
            'employee_number' => 'nomor induk guru',
            'full_name' => 'nama guru',
            'teacher_type_id' => 'jenis guru',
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
    protected function teacherType(array $row): TeacherType
    {
        $code = $this->value($row, 'teacher_type_code');
        $teacherType = TeacherType::query()->where('code', $code)->first();

        if (! $teacherType instanceof TeacherType) {
            throw $this->importFileError('Kode jenis guru '.$code.' tidak ditemukan.');
        }

        return $teacherType;
    }

    protected function exportQuery(User $user)
    {
        return Teacher::query()
            ->with(['institution', 'teacherType', 'memberCard'])
            ->when(! $this->access->isPlatformAdmin($user), function ($query) use ($user): void {
                $query->where('institution_id', $this->access->userInstitutionId($user) ?? '__none__');
            })
            ->orderBy('full_name')
            ->orderBy('employee_number');
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function templateDropdowns(User $user): array
    {
        return [
            'institution_code' => $this->institutionCodes($user),
            'gender' => ['male', 'female'],
            'teacher_type_code' => TeacherType::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code')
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
