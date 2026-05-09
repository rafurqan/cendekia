<?php

namespace App\Services\BulkData;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ClassroomTemplate;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\StaffInstitution;
use App\Models\User;
use App\Services\ClassroomManagementService;
use App\Services\ClassroomTemplateManagementService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassroomExcelService extends BaseExcelDataService
{
    private const TYPE_TEMPLATES = 'templates';

    private const TYPE_INSTANCES = 'instances';

    private const TEMPLATE_HEADERS = [
        'institution_code',
        'grade_level_code',
        'major_code',
        'code',
        'name',
        'sort_order',
        'is_active',
    ];

    private const TEMPLATE_REQUIRED_HEADERS = [
        'institution_code',
        'grade_level_code',
        'code',
        'name',
    ];

    private const INSTANCE_HEADERS = [
        'institution_code',
        'academic_year',
        'classroom_template_code',
        'code',
        'name',
        'sort_order',
        'is_active',
    ];

    private const INSTANCE_REQUIRED_HEADERS = [
        'institution_code',
        'academic_year',
        'classroom_template_code',
        'code',
        'name',
    ];

    public function downloadTemplate(string $type, User $user): StreamedResponse
    {
        return $this->isTemplateType($type)
            ? $this->excel->download('template-import-master-kelas.xlsx', 'Template Master Kelas', self::TEMPLATE_HEADERS, [[
                'institution_code' => 'madrasah',
                'grade_level_code' => '7',
                'major_code' => '',
                'code' => '7-a',
                'name' => '7A',
                'sort_order' => '10',
                'is_active' => 'active',
            ]], $this->templateDropdowns($user))
            : $this->excel->download('template-import-kelas-tahun-ajaran.xlsx', 'Template Kelas Tahun Ajaran', self::INSTANCE_HEADERS, [[
                'institution_code' => 'madrasah',
                'academic_year' => '2026/2027',
                'classroom_template_code' => '7-a',
                'code' => '7-a',
                'name' => '7A',
                'sort_order' => '10',
                'is_active' => 'active',
            ]], $this->instanceDropdowns($user));
    }

    public function downloadExport(string $type, User $user): StreamedResponse
    {
        if ($this->isTemplateType($type)) {
            $rows = $this->templateExportQuery($user)
                ->get()
                ->map(fn (ClassroomTemplate $template): array => [
                    'institution_code' => $template->institution?->code,
                    'grade_level_code' => $template->gradeLevel?->code,
                    'major_code' => $template->major?->code,
                    'code' => $template->code,
                    'name' => $template->name,
                    'sort_order' => $template->sort_order,
                    'is_active' => $template->is_active ? 'active' : 'inactive',
                ]);

            return $this->excel->download('export-master-kelas.xlsx', 'Master Kelas', self::TEMPLATE_HEADERS, $rows);
        }

        $rows = $this->instanceExportQuery($user)
            ->get()
            ->map(fn (Classroom $classroom): array => [
                'institution_code' => $classroom->institution?->code,
                'academic_year' => $classroom->academicYear?->name,
                'classroom_template_code' => $classroom->template?->code,
                'code' => $classroom->code,
                'name' => $classroom->name,
                'sort_order' => $classroom->sort_order,
                'is_active' => $classroom->is_active ? 'active' : 'inactive',
            ]);

        return $this->excel->download('export-kelas-tahun-ajaran.xlsx', 'Kelas Tahun Ajaran', self::INSTANCE_HEADERS, $rows);
    }

    /**
     * @return array{imported_count: int, failed_count: int, errors: array<int, string>}
     */
    public function import(UploadedFile $file, string $type, User $user): array
    {
        if ($this->isTemplateType($type)) {
            return $this->importRows($file, self::TEMPLATE_REQUIRED_HEADERS, function (array $row) use ($user): void {
                DB::transaction(function () use ($row, $user): void {
                    $this->upsertTemplate($row, $user);
                });
            });
        }

        return $this->importRows($file, self::INSTANCE_REQUIRED_HEADERS, function (array $row) use ($user): void {
            DB::transaction(function () use ($row, $user): void {
                $this->upsertInstance($row, $user);
            });
        });
    }

    protected function isTemplateType(string $type): bool
    {
        return match ($type) {
            self::TYPE_TEMPLATES => true,
            self::TYPE_INSTANCES => false,
            default => throw $this->importFileError('Tipe Excel kelas tidak valid. Gunakan templates atau instances.'),
        };
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function upsertTemplate(array $row, User $user): void
    {
        $institution = $this->institution($row, $user);
        $code = $this->value($row, 'code');
        $existing = ClassroomTemplate::query()
            ->where('institution_id', $institution->id)
            ->where('code', $code)
            ->first();

        $payload = $this->templatePayload($row, $institution, $existing);

        app(ClassroomTemplateManagementService::class)->save($payload, $existing?->id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function upsertInstance(array $row, User $user): void
    {
        $institution = $this->institution($row, $user);
        $academicYear = $this->academicYear($row);
        $template = $this->classroomTemplate($row, $institution);
        $existing = Classroom::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('classroom_template_id', $template->id)
            ->first();

        $payload = $this->instancePayload($row, $institution, $academicYear, $template, $existing);

        app(ClassroomManagementService::class)->save($payload, $existing?->id);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function templatePayload(array $row, StaffInstitution $institution, ?ClassroomTemplate $existing): array
    {
        $gradeLevel = $this->gradeLevel($row);
        $major = $this->major($row);
        $data = [
            'institution_id' => $institution->id,
            'grade_level_id' => $gradeLevel->id,
            'major_id' => $major?->id,
            'code' => $this->value($row, 'code'),
            'name' => $this->value($row, 'name'),
            'sort_order' => (int) ($this->nullableValue($row, 'sort_order') ?? 0),
            'is_active' => $this->normalizeBoolean($this->nullableValue($row, 'is_active')),
        ];

        Validator::make($data, [
            'institution_id' => ['required', Rule::exists(StaffInstitution::class, 'id')],
            'grade_level_id' => ['required', Rule::exists(GradeLevel::class, 'id')],
            'major_id' => ['nullable', Rule::exists(Major::class, 'id')],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique(ClassroomTemplate::class, 'code')
                    ->where(fn ($query) => $query->where('institution_id', $institution->id))
                    ->ignore($existing?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ], attributes: [
            'institution_id' => 'instansi',
            'grade_level_id' => 'tingkat',
            'major_id' => 'jurusan',
            'code' => 'kode master kelas',
            'name' => 'nama master kelas',
        ])->validate();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function instancePayload(
        array $row,
        StaffInstitution $institution,
        AcademicYear $academicYear,
        ClassroomTemplate $template,
        ?Classroom $existing,
    ): array {
        $data = [
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'classroom_template_id' => $template->id,
            'code' => $this->value($row, 'code'),
            'name' => $this->value($row, 'name'),
            'sort_order' => (int) ($this->nullableValue($row, 'sort_order') ?? 0),
            'is_active' => $this->normalizeBoolean($this->nullableValue($row, 'is_active')),
        ];

        Validator::make($data, [
            'institution_id' => ['required', Rule::exists(StaffInstitution::class, 'id')],
            'academic_year_id' => ['required', Rule::exists(AcademicYear::class, 'id')],
            'classroom_template_id' => [
                'required',
                Rule::exists(ClassroomTemplate::class, 'id')->where(fn ($query) => $query->where('institution_id', $institution->id)),
                Rule::unique(Classroom::class, 'classroom_template_id')
                    ->where(fn ($query) => $query->where('academic_year_id', $academicYear->id))
                    ->ignore($existing?->id),
            ],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique(Classroom::class, 'code')
                    ->where(function ($query) use ($institution, $academicYear): void {
                        $query
                            ->where('institution_id', $institution->id)
                            ->where('academic_year_id', $academicYear->id);
                    })
                    ->ignore($existing?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ], attributes: [
            'institution_id' => 'instansi',
            'academic_year_id' => 'tahun ajaran',
            'classroom_template_id' => 'master kelas',
            'code' => 'kode kelas',
            'name' => 'nama kelas',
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

        if (! $this->access->canManageInstitution($user, $institution->id)) {
            throw $this->importFileError('Anda tidak punya akses mengelola instansi '.$code.'.');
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
    protected function classroomTemplate(array $row, StaffInstitution $institution): ClassroomTemplate
    {
        $code = $this->value($row, 'classroom_template_code');
        $template = ClassroomTemplate::query()
            ->where('institution_id', $institution->id)
            ->where('code', $code)
            ->first();

        if (! $template instanceof ClassroomTemplate) {
            throw $this->importFileError('Master kelas '.$code.' untuk instansi '.$institution->code.' tidak ditemukan.');
        }

        return $template;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function gradeLevel(array $row): GradeLevel
    {
        $code = $this->value($row, 'grade_level_code');
        $gradeLevel = GradeLevel::query()->where('code', $code)->first();

        if (! $gradeLevel instanceof GradeLevel) {
            throw $this->importFileError('Kode tingkat '.$code.' tidak ditemukan.');
        }

        return $gradeLevel;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function major(array $row): ?Major
    {
        $code = $this->nullableValue($row, 'major_code');

        if ($code === null) {
            return null;
        }

        $major = Major::query()->where('code', $code)->first();

        if (! $major instanceof Major) {
            throw $this->importFileError('Kode jurusan '.$code.' tidak ditemukan.');
        }

        return $major;
    }

    protected function templateExportQuery(User $user)
    {
        return ClassroomTemplate::query()
            ->with(['institution', 'gradeLevel', 'major'])
            ->when(! $this->access->isPlatformAdmin($user), function ($query) use ($user): void {
                $query->where('institution_id', $this->access->userInstitutionId($user) ?? '__none__');
            })
            ->orderBy('institution_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    protected function instanceExportQuery(User $user)
    {
        return Classroom::query()
            ->with(['institution', 'academicYear', 'template'])
            ->when(! $this->access->isPlatformAdmin($user), function ($query) use ($user): void {
                $query->where('institution_id', $this->access->userInstitutionId($user) ?? '__none__');
            })
            ->orderBy('institution_id')
            ->orderBy('academic_year_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function templateDropdowns(User $user): array
    {
        return [
            'institution_code' => $this->institutionCodes($user),
            'grade_level_code' => GradeLevel::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code')
                ->all(),
            'major_code' => Major::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code')
                ->all(),
            'is_active' => ['active', 'inactive'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function instanceDropdowns(User $user): array
    {
        return [
            'institution_code' => $this->institutionCodes($user),
            'academic_year' => AcademicYear::query()
                ->orderByDesc('start_date')
                ->pluck('name')
                ->all(),
            'classroom_template_code' => ClassroomTemplate::query()
                ->when(! $this->access->isPlatformAdmin($user), function ($query) use ($user): void {
                    $query->where('institution_id', $this->access->userInstitutionId($user) ?? '__none__');
                })
                ->active()
                ->orderBy('code')
                ->pluck('code')
                ->unique()
                ->values()
                ->all(),
            'is_active' => ['active', 'inactive'],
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
