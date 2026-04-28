<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ClassroomTemplate;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\StaffInstitution;
use App\Services\ClassroomManagementService;
use App\Services\ClassroomTemplateManagementService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ClassIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    #[Url(as: 'tab', except: 'templates')]
    public string $tab = 'templates';

    public string $institutionFilter = '';

    public string $search = '';

    public string $gradeLevelFilter = '';

    public string $majorFilter = '';

    public string $academicYearFilter = '';

    public string $assignmentShortcutClassroomId = '';

    public bool $canManage = false;

    public bool $showTemplateFormModal = false;

    public ?string $editingTemplateId = null;

    public array $templateForm = [];

    public bool $showInstanceFormModal = false;

    public ?string $editingInstanceId = null;

    public array $instanceForm = [];

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public ?string $modalTemplateLabel = null;

    public string $modalTemplateMeta = '';

    public ?string $modalClassroomLabel = null;

    public string $modalClassroomMeta = '';

    public bool $showDeleteModal = false;

    public ?string $deleteTemplateId = null;

    public ?string $deleteTemplateLabel = null;

    public array $deleteResolution = [];

    public bool $showInstanceDeleteModal = false;

    public ?string $deleteClassroomId = null;

    public ?string $deleteClassroomLabel = null;

    public array $instanceDeleteResolution = [];

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->initializePerPage();
        $this->canManage = Gate::allows(PermissionName::AcademicManage->value);
        $this->tab = array_key_exists($this->tab, $this->tabs()) ? $this->tab : 'templates';
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->resetTemplateForm();
        $this->resetInstanceForm();
    }

    public function render(): View
    {
        $templateQuery = $this->templateQuery();
        $instanceQuery = $this->instanceQuery();
        $templateRows = $this->tab === 'templates'
            ? $templateQuery->paginate($this->perPage)
            : null;
        $instanceRows = $this->tab === 'instances'
            ? $instanceQuery->paginate($this->perPage)
            : null;
        $stats = $this->tab === 'templates'
            ? $this->templateStats((clone $templateQuery)->get())
            : $this->instanceStats((clone $instanceQuery)->get());

        return view('livewire.academic.class-index', [
            'tabs' => $this->tabs(),
            'canManage' => $this->canManage,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'gradeLevels' => GradeLevel::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'majors' => Major::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'stats' => $stats,
            'templateRows' => $templateRows,
            'classroomRows' => $instanceRows,
            'templateFieldOptions' => $this->templateFieldOptions(),
            'instanceFieldOptions' => $this->instanceFieldOptions(),
            'instanceTemplateOptions' => $this->instanceTemplateOptions(),
            'assignmentClassroomOptions' => $this->assignmentClassroomOptions(),
            'selectedInstanceTemplate' => $this->selectedInstanceTemplate(),
            'tableLoadingTargets' => $this->tableLoadingTargets(),
        ]);
    }

    public function setTab(string $tab): void
    {
        if (! array_key_exists($tab, $this->tabs())) {
            return;
        }

        $this->tab = $tab;
        $this->resetPage();
    }

    public function openCreateTemplateModal(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingTemplateId = null;
        $this->resetTemplateForm();
        $this->showTemplateFormModal = true;
        $this->resetErrorBag();
    }

    public function openEditTemplateModal(string $templateId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingTemplateId = $templateId;
        $this->fillTemplateFormFromRecord($this->resolveTemplate($templateId));
        $this->showTemplateFormModal = true;
        $this->resetErrorBag();
    }

    public function closeTemplateFormModal(): void
    {
        $this->showTemplateFormModal = false;
        $this->editingTemplateId = null;
        $this->resetTemplateForm();
        $this->resetErrorBag();
    }

    public function openCreateInstanceModal(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingInstanceId = null;
        $this->resetInstanceForm();
        $this->instanceForm['institution_id'] = $this->institutionFilter;
        $this->instanceForm['academic_year_id'] = $this->academicYearFilter !== ''
            ? $this->academicYearFilter
            : (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->showInstanceFormModal = true;
        $this->resetErrorBag();
    }

    public function openEditInstanceModal(string $classroomId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingInstanceId = $classroomId;
        $this->fillInstanceFormFromRecord($this->resolveClassroom($classroomId));
        $this->showInstanceFormModal = true;
        $this->resetErrorBag();
    }

    public function closeInstanceFormModal(): void
    {
        $this->showInstanceFormModal = false;
        $this->editingInstanceId = null;
        $this->resetInstanceForm();
        $this->resetErrorBag();
    }

    public function saveTemplate(ClassroomTemplateManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $validated = $this->validate($this->templateRules(), [], $this->templateValidationAttributes())['templateForm'];
        $isEditing = filled($this->editingTemplateId);

        $service->save($validated, $this->editingTemplateId);

        $this->closeTemplateFormModal();
        $this->flashSuccess($isEditing
            ? 'Master kelas berhasil diperbarui.'
            : 'Master kelas baru berhasil ditambahkan.');
        $this->resetPage();
    }

    public function saveInstance(ClassroomManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->lockInstanceContextDuringEdit();

        $validated = $this->validate(
            $this->instanceRules(),
            $this->instanceValidationMessages(),
            $this->instanceValidationAttributes(),
        )['instanceForm'];
        $isEditing = filled($this->editingInstanceId);

        $service->save($validated, $this->editingInstanceId);

        $this->closeInstanceFormModal();
        $this->flashSuccess($isEditing
            ? 'Kelas tahun ajaran berhasil diperbarui.'
            : 'Kelas tahun ajaran baru berhasil dibentuk.');
        $this->resetPage();
    }

    public function toggleTemplateStatus(string $templateId, ClassroomTemplateManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $updated = $service->toggleStatus($templateId);

        $this->flashSuccess('Master kelas berhasil '.($updated->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function toggleInstanceStatus(string $classroomId, ClassroomManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $updated = $service->toggleStatus($classroomId);

        $this->flashSuccess('Kelas tahun ajaran berhasil '.($updated->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function confirmDeleteTemplate(string $templateId, ClassroomTemplateManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $template = $this->resolveTemplate($templateId);

        $this->deleteTemplateId = $templateId;
        $this->deleteTemplateLabel = $service->recordLabel($template);
        $this->deleteResolution = $service->deleteResolution($template);
        $this->showDeleteModal = true;
        $this->resetErrorBag('templateDelete');
    }

    public function confirmDeleteInstance(string $classroomId, ClassroomManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $classroom = $this->resolveClassroom($classroomId);

        $this->deleteClassroomId = $classroomId;
        $this->deleteClassroomLabel = $service->recordLabel($classroom);
        $this->instanceDeleteResolution = $service->deleteResolution($classroom);
        $this->showInstanceDeleteModal = true;
        $this->resetErrorBag('instanceDelete');
    }

    public function cancelDeleteTemplate(): void
    {
        $this->showDeleteModal = false;
        $this->deleteTemplateId = null;
        $this->deleteTemplateLabel = null;
        $this->deleteResolution = [];
        $this->resetErrorBag('templateDelete');
    }

    public function cancelDeleteInstance(): void
    {
        $this->showInstanceDeleteModal = false;
        $this->deleteClassroomId = null;
        $this->deleteClassroomLabel = null;
        $this->instanceDeleteResolution = [];
        $this->resetErrorBag('instanceDelete');
    }

    public function deleteTemplate(ClassroomTemplateManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        try {
            $service->delete((string) $this->deleteTemplateId);
        } catch (ValidationException $exception) {
            $this->flashError($this->firstValidationMessage($exception, 'Master kelas tidak bisa dihapus.'));

            throw $exception;
        }

        $this->flashSuccess('Master kelas berhasil dihapus.');
        $this->cancelDeleteTemplate();
        $this->resetPage();
    }

    public function deleteInstance(ClassroomManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        try {
            $service->delete((string) $this->deleteClassroomId);
        } catch (ValidationException $exception) {
            $this->flashError($this->firstValidationMessage($exception, 'Kelas tahun ajaran tidak bisa dihapus.'));

            throw $exception;
        }

        $this->flashSuccess('Kelas tahun ajaran berhasil dihapus.');
        $this->cancelDeleteInstance();
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingInstitutionFilter(): void
    {
        $this->assignmentShortcutClassroomId = '';
        $this->resetPage();
    }

    public function updatingGradeLevelFilter(): void
    {
        $this->resetPage();
    }

    public function updatingMajorFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAcademicYearFilter(): void
    {
        $this->assignmentShortcutClassroomId = '';
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedInstanceFormInstitutionId(string $institutionId): void
    {
        if (filled($this->editingInstanceId)) {
            return;
        }

        $this->instanceForm['institution_id'] = $institutionId;
        $this->instanceForm['classroom_template_id'] = '';
        $this->instanceForm['code'] = '';
        $this->instanceForm['name'] = '';
        $this->instanceForm['sort_order'] = 0;
    }

    public function updatedInstanceFormClassroomTemplateId(string $templateId): void
    {
        if (filled($this->editingInstanceId) || $templateId === '') {
            return;
        }

        $template = ClassroomTemplate::query()->find($templateId);

        if (! $template instanceof ClassroomTemplate) {
            return;
        }

        $this->instanceForm['institution_id'] = (string) $template->institution_id;
        $this->instanceForm['code'] = (string) $template->code;
        $this->instanceForm['name'] = (string) $template->name;
        $this->instanceForm['sort_order'] = (int) $template->sort_order;
    }

    public function resetFilters(): void
    {
        $this->institutionFilter = '';
        $this->search = '';
        $this->gradeLevelFilter = '';
        $this->majorFilter = '';

        if ($this->tab === 'templates') {
            $this->resetPage();

            return;
        }

        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->resetPage();
    }

    public function formModalTitle(): string
    {
        return filled($this->editingTemplateId)
            ? 'Edit Master Kelas'
            : 'Tambah Master Kelas';
    }

    public function formModalDescription(): string
    {
        return filled($this->editingTemplateId)
            ? 'Perbarui master kelas instansi tanpa menyentuh kelas tahun ajaran yang sudah terbentuk.'
            : 'Tambahkan master kelas per instansi. Kelas tahun ajaran akan dibentuk dari master ini pada langkah berikutnya.';
    }

    public function formSubmitLabel(): string
    {
        return filled($this->editingTemplateId)
            ? 'Simpan Perubahan'
            : 'Simpan Master Kelas';
    }

    public function formSubmitLoadingLabel(): string
    {
        return filled($this->editingTemplateId)
            ? 'Menyimpan perubahan master kelas...'
            : 'Menyimpan master kelas baru...';
    }

    public function instanceFormModalTitle(): string
    {
        return filled($this->editingInstanceId)
            ? 'Edit Kelas Tahun Ajaran'
            : 'Tambah Kelas Tahun Ajaran';
    }

    public function instanceFormModalDescription(): string
    {
        return filled($this->editingInstanceId)
            ? 'Perbarui nama, kode, urutan, atau status kelas operasional tanpa mengubah relasi tahun ajaran dan master kelas.'
            : 'Bentuk kelas operasional dari master kelas instansi untuk satu tahun ajaran tertentu.';
    }

    public function instanceFormSubmitLabel(): string
    {
        return filled($this->editingInstanceId)
            ? 'Simpan Perubahan'
            : 'Simpan Kelas';
    }

    public function instanceFormSubmitLoadingLabel(): string
    {
        return filled($this->editingInstanceId)
            ? 'Menyimpan perubahan kelas tahun ajaran...'
            : 'Membentuk kelas tahun ajaran...';
    }

    /**
     * @return array<string, string>
     */
    protected function tabs(): array
    {
        return [
            'templates' => 'Master Kelas Instansi',
            'instances' => 'Kelas Tahun Ajaran',
        ];
    }

    protected function templateQuery(): Builder
    {
        return ClassroomTemplate::query()
            ->with(['institution', 'gradeLevel', 'major'])
            ->withCount([
                'classrooms',
                'classrooms as active_instances_count' => fn (Builder $query) => $query->where('is_active', true),
            ])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->gradeLevelFilter !== '', fn (Builder $query) => $query->where('grade_level_id', $this->gradeLevelFilter))
            ->when($this->majorFilter !== '', fn (Builder $query) => $query->where('major_id', $this->majorFilter))
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $searchQuery): void {
                    $searchQuery
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('code', 'like', '%'.$this->search.'%');
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    protected function instanceQuery(): Builder
    {
        return Classroom::query()
            ->with(['institution', 'template', 'academicYear', 'gradeLevel', 'major'])
            ->withCount([
                'classroomAssignments as students_count' => fn (Builder $query) => $query->where('is_active', true),
                'schedules as schedules_count' => fn (Builder $query) => $query->where('is_active', true),
            ])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->when($this->gradeLevelFilter !== '', fn (Builder $query) => $query->where('grade_level_id', $this->gradeLevelFilter))
            ->when($this->majorFilter !== '', fn (Builder $query) => $query->where('major_id', $this->majorFilter))
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $searchQuery): void {
                    $searchQuery
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('code', 'like', '%'.$this->search.'%')
                        ->orWhereHas('template', function (Builder $templateQuery): void {
                            $templateQuery
                                ->where('name', 'like', '%'.$this->search.'%')
                                ->orWhere('code', 'like', '%'.$this->search.'%');
                        });
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * @param  Collection<int, ClassroomTemplate>  $templates
     * @return array<string, int>
     */
    protected function templateStats($templates): array
    {
        return [
            'total' => $templates->count(),
            'institutions' => $templates->pluck('institution_id')->filter()->unique()->count(),
            'grade_levels' => $templates->pluck('grade_level_id')->filter()->unique()->count(),
            'active' => $templates->where('is_active', true)->count(),
            'used' => $templates->where('classrooms_count', '>', 0)->count(),
        ];
    }

    /**
     * @param  Collection<int, Classroom>  $classrooms
     * @return array<string, int>
     */
    protected function instanceStats($classrooms): array
    {
        return [
            'total' => $classrooms->count(),
            'active' => $classrooms->where('is_active', true)->count(),
            'students' => $classrooms->sum('students_count'),
            'schedules' => $classrooms->sum('schedules_count'),
            'institutions' => $classrooms->pluck('institution_id')->filter()->unique()->count(),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function templateRules(): array
    {
        return [
            'templateForm.institution_id' => ['required', Rule::exists(StaffInstitution::class, 'id')],
            'templateForm.grade_level_id' => ['required', Rule::exists(GradeLevel::class, 'id')],
            'templateForm.major_id' => ['nullable', Rule::exists(Major::class, 'id')],
            'templateForm.code' => [
                'required',
                'string',
                'max:100',
                Rule::unique(ClassroomTemplate::class, 'code')
                    ->where(fn ($query) => $query->where('institution_id', $this->templateForm['institution_id'] ?? null))
                    ->ignore($this->editingTemplateId),
            ],
            'templateForm.name' => ['required', 'string', 'max:255'],
            'templateForm.sort_order' => ['nullable', 'integer', 'min:0'],
            'templateForm.is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function templateValidationAttributes(): array
    {
        return [
            'templateForm.institution_id' => 'instansi',
            'templateForm.grade_level_id' => 'tingkat',
            'templateForm.major_id' => 'jurusan',
            'templateForm.code' => 'kode master kelas',
            'templateForm.name' => 'nama master kelas',
            'templateForm.sort_order' => 'urutan tampil',
            'templateForm.is_active' => 'status aktif',
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function instanceRules(): array
    {
        return [
            'instanceForm.institution_id' => ['required', Rule::exists(StaffInstitution::class, 'id')],
            'instanceForm.academic_year_id' => ['required', Rule::exists(AcademicYear::class, 'id')],
            'instanceForm.classroom_template_id' => [
                'required',
                Rule::exists(ClassroomTemplate::class, 'id')
                    ->where(fn ($query) => $query->where('institution_id', $this->instanceForm['institution_id'] ?? null)),
                Rule::unique(Classroom::class, 'classroom_template_id')
                    ->where(fn ($query) => $query->where('academic_year_id', $this->instanceForm['academic_year_id'] ?? null))
                    ->ignore($this->editingInstanceId),
            ],
            'instanceForm.code' => [
                'required',
                'string',
                'max:100',
                Rule::unique(Classroom::class, 'code')
                    ->where(function ($query): void {
                        $query
                            ->where('institution_id', $this->instanceForm['institution_id'] ?? null)
                            ->where('academic_year_id', $this->instanceForm['academic_year_id'] ?? null);
                    })
                    ->ignore($this->editingInstanceId),
            ],
            'instanceForm.name' => ['required', 'string', 'max:255'],
            'instanceForm.sort_order' => ['nullable', 'integer', 'min:0'],
            'instanceForm.is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function instanceValidationMessages(): array
    {
        return [
            'instanceForm.classroom_template_id.unique' => 'Master kelas ini sudah dipakai pada tahun ajaran tersebut.',
            'instanceForm.code.unique' => 'Kode kelas ini sudah dipakai pada instansi dan tahun ajaran tersebut.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function instanceValidationAttributes(): array
    {
        return [
            'instanceForm.institution_id' => 'instansi',
            'instanceForm.academic_year_id' => 'tahun ajaran',
            'instanceForm.classroom_template_id' => 'master kelas',
            'instanceForm.code' => 'kode kelas',
            'instanceForm.name' => 'nama kelas',
            'instanceForm.sort_order' => 'urutan tampil',
            'instanceForm.is_active' => 'status aktif',
        ];
    }

    protected function resolveTemplate(string $templateId): ClassroomTemplate
    {
        return ClassroomTemplate::query()
            ->with(['institution', 'gradeLevel', 'major'])
            ->findOrFail($templateId);
    }

    protected function resolveClassroom(string $classroomId): Classroom
    {
        return Classroom::query()
            ->with(['institution', 'template', 'academicYear', 'gradeLevel', 'major'])
            ->findOrFail($classroomId);
    }

    protected function fillTemplateFormFromRecord(ClassroomTemplate $template): void
    {
        $this->templateForm = [
            'institution_id' => (string) $template->institution_id,
            'grade_level_id' => (string) $template->grade_level_id,
            'major_id' => (string) ($template->major_id ?? ''),
            'code' => (string) $template->code,
            'name' => (string) $template->name,
            'sort_order' => (int) $template->sort_order,
            'is_active' => (bool) $template->is_active,
        ];

        $service = app(ClassroomTemplateManagementService::class);
        $this->modalTemplateLabel = $service->recordLabel($template);
        $this->modalTemplateMeta = $service->recordMeta($template);
    }

    protected function fillInstanceFormFromRecord(Classroom $classroom): void
    {
        $this->instanceForm = [
            'institution_id' => (string) $classroom->institution_id,
            'academic_year_id' => (string) $classroom->academic_year_id,
            'classroom_template_id' => (string) $classroom->classroom_template_id,
            'code' => (string) $classroom->code,
            'name' => (string) $classroom->name,
            'sort_order' => (int) $classroom->sort_order,
            'is_active' => (bool) $classroom->is_active,
        ];

        $service = app(ClassroomManagementService::class);
        $this->modalClassroomLabel = $service->recordLabel($classroom);
        $this->modalClassroomMeta = $service->recordMeta($classroom);
    }

    protected function resetTemplateForm(): void
    {
        $this->templateForm = [
            'institution_id' => '',
            'grade_level_id' => '',
            'major_id' => '',
            'code' => '',
            'name' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];

        $this->modalTemplateLabel = null;
        $this->modalTemplateMeta = '';
    }

    protected function resetInstanceForm(): void
    {
        $this->instanceForm = [
            'institution_id' => '',
            'academic_year_id' => (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? ''),
            'classroom_template_id' => '',
            'code' => '',
            'name' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];

        $this->modalClassroomLabel = null;
        $this->modalClassroomMeta = '';
    }

    /**
     * @return array<string, Collection<int, object>>
     */
    protected function templateFieldOptions(): array
    {
        return [
            'institution_id' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->templateForm['institution_id'] ?? null,
            ),
            'grade_level_id' => MasterDataSelectOptions::forQuery(
                GradeLevel::query(),
                $this->templateForm['grade_level_id'] ?? null,
            ),
            'major_id' => MasterDataSelectOptions::forQuery(
                Major::query(),
                $this->templateForm['major_id'] ?? null,
            ),
        ];
    }

    /**
     * @return array<string, Collection<int, object>>
     */
    protected function instanceFieldOptions(): array
    {
        return [
            'institution_id' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->instanceForm['institution_id'] ?? null,
            ),
            'academic_year_id' => MasterDataSelectOptions::forQuery(
                AcademicYear::query(),
                $this->instanceForm['academic_year_id'] ?? null,
                [['start_date', 'desc']],
            ),
        ];
    }

    /**
     * @return Collection<int, ClassroomTemplate>
     */
    protected function instanceTemplateOptions(): Collection
    {
        $institutionId = (string) ($this->instanceForm['institution_id'] ?? '');
        $selectedTemplateId = (string) ($this->instanceForm['classroom_template_id'] ?? '');

        if ($institutionId === '') {
            return collect();
        }

        return ClassroomTemplate::query()
            ->with(['gradeLevel', 'major'])
            ->where('institution_id', $institutionId)
            ->where(function (Builder $query) use ($selectedTemplateId): void {
                $query->where('is_active', true);

                if ($selectedTemplateId !== '') {
                    $query->orWhere('id', $selectedTemplateId);
                }
            })
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    protected function assignmentClassroomOptions(): Collection
    {
        if ($this->tab !== 'instances') {
            return collect();
        }

        return Classroom::query()
            ->with(['academicYear', 'gradeLevel', 'major'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    protected function selectedInstanceTemplate(): ?ClassroomTemplate
    {
        $templateId = (string) ($this->instanceForm['classroom_template_id'] ?? '');

        if ($templateId === '') {
            return null;
        }

        return ClassroomTemplate::query()
            ->with(['institution', 'gradeLevel', 'major'])
            ->find($templateId);
    }

    protected function tableLoadingTargets(): string
    {
        if ($this->tab === 'templates') {
            return 'setTab,search,institutionFilter,gradeLevelFilter,majorFilter,perPage,gotoPage,nextPage,previousPage,resetFilters';
        }

        return 'setTab,search,institutionFilter,academicYearFilter,gradeLevelFilter,majorFilter,perPage,gotoPage,nextPage,previousPage,resetFilters';
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }

    protected function flashError(string $message): void
    {
        $this->bannerStyle = 'danger';
        $this->bannerMessage = $message;
    }

    protected function firstValidationMessage(ValidationException $exception, string $fallback): string
    {
        return collect($exception->errors())
            ->flatten()
            ->map(fn ($message): string => (string) $message)
            ->first() ?? $fallback;
    }

    protected function lockInstanceContextDuringEdit(): void
    {
        if (blank($this->editingInstanceId)) {
            return;
        }

        $classroom = $this->resolveClassroom((string) $this->editingInstanceId);

        $this->instanceForm['institution_id'] = (string) $classroom->institution_id;
        $this->instanceForm['academic_year_id'] = (string) $classroom->academic_year_id;
        $this->instanceForm['classroom_template_id'] = (string) $classroom->classroom_template_id;
    }
}
