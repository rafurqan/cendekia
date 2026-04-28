<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicSubject;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\StaffInstitution;
use App\Services\AcademicSubjectManagementService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class SubjectIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $institutionFilter = '';

    public string $gradeLevelFilter = '';

    public string $majorFilter = '';

    public bool $canManage = false;

    public bool $showFormModal = false;

    public ?string $editingSubjectId = null;

    public array $subjectForm = [];

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public ?string $modalSubjectLabel = null;

    public string $modalSubjectMeta = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->initializePerPage();
        $this->canManage = Gate::allows(PermissionName::AcademicManage->value);
        $this->resetSubjectForm();
    }

    public function render(): View
    {
        $query = $this->subjectQuery();
        $statsCollection = (clone $query)->get();

        return view('livewire.academic.subject-index', [
            'canManage' => $this->canManage,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'gradeLevels' => GradeLevel::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'majors' => Major::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'stats' => [
                'total' => $statsCollection->count(),
                'active' => $statsCollection->where('is_active', true)->count(),
                'weekly_hours' => $statsCollection->where('is_active', true)->sum('weekly_hours'),
                'schedules' => $statsCollection->sum('schedules_count'),
                'institutions' => $statsCollection->pluck('institution_id')->filter()->unique()->count(),
                'grade_levels' => $statsCollection->pluck('grade_level_id')->filter()->unique()->count(),
            ],
            'subjectRows' => (clone $query)->paginate($this->perPage),
            'fieldOptions' => $this->fieldOptions(),
            'tableLoadingTargets' => $this->tableLoadingTargets(),
        ]);
    }

    public function openCreateSubjectModal(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingSubjectId = null;
        $this->resetSubjectForm();
        $this->subjectForm['institution_id'] = $this->institutionFilter;
        $this->subjectForm['grade_level_id'] = $this->gradeLevelFilter;
        $this->subjectForm['major_id'] = $this->majorFilter;
        $this->showFormModal = true;
        $this->resetErrorBag();
    }

    public function openEditSubjectModal(string $subjectId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingSubjectId = $subjectId;
        $this->fillSubjectFormFromRecord($this->resolveSubject($subjectId));
        $this->showFormModal = true;
        $this->resetErrorBag();
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->editingSubjectId = null;
        $this->resetSubjectForm();
        $this->resetErrorBag();
    }

    public function saveSubject(AcademicSubjectManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $validated = $this->validate($this->subjectRules(), [], $this->subjectValidationAttributes())['subjectForm'];
        $isEditing = filled($this->editingSubjectId);

        $service->save($validated, $this->editingSubjectId);

        $this->closeFormModal();
        $this->flashSuccess($isEditing
            ? 'Mata pelajaran berhasil diperbarui.'
            : 'Mata pelajaran baru berhasil ditambahkan.');
        $this->resetPage();
    }

    public function toggleSubjectStatus(string $subjectId, AcademicSubjectManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $updated = $service->toggleStatus($subjectId);

        $this->flashSuccess('Mata pelajaran berhasil '.($updated->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingInstitutionFilter(): void
    {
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

    public function resetFilters(): void
    {
        $this->search = '';
        $this->institutionFilter = '';
        $this->gradeLevelFilter = '';
        $this->majorFilter = '';
        $this->resetPage();
    }

    public function formModalTitle(): string
    {
        return filled($this->editingSubjectId)
            ? 'Edit Mata Pelajaran'
            : 'Tambah Mata Pelajaran';
    }

    public function formModalDescription(): string
    {
        return filled($this->editingSubjectId)
            ? 'Perbarui kode, cakupan instansi, tingkat, jurusan, atau JP mapel.'
            : 'Tambahkan mapel yang nanti dipakai saat menyusun jadwal pelajaran per kelas tahun ajaran.';
    }

    public function formSubmitLabel(): string
    {
        return filled($this->editingSubjectId)
            ? 'Simpan Perubahan'
            : 'Simpan Mata Pelajaran';
    }

    public function formSubmitLoadingLabel(): string
    {
        return filled($this->editingSubjectId)
            ? 'Menyimpan perubahan mata pelajaran...'
            : 'Menyimpan mata pelajaran baru...';
    }

    protected function subjectQuery(): Builder
    {
        return AcademicSubject::query()
            ->with(['institution', 'gradeLevel', 'major'])
            ->withCount('schedules')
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

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function subjectRules(): array
    {
        return [
            'subjectForm.institution_id' => ['nullable', Rule::exists(StaffInstitution::class, 'id')],
            'subjectForm.grade_level_id' => ['nullable', Rule::exists(GradeLevel::class, 'id')],
            'subjectForm.major_id' => ['nullable', Rule::exists(Major::class, 'id')],
            'subjectForm.code' => [
                'required',
                'string',
                'max:40',
                Rule::unique(AcademicSubject::class, 'code')
                    ->where(fn ($query) => $query->where('institution_id', $this->nullableFormValue('institution_id')))
                    ->ignore($this->editingSubjectId),
            ],
            'subjectForm.name' => ['required', 'string', 'max:255'],
            'subjectForm.weekly_hours' => ['nullable', 'integer', 'min:0', 'max:60'],
            'subjectForm.sort_order' => ['nullable', 'integer', 'min:0'],
            'subjectForm.is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function subjectValidationAttributes(): array
    {
        return [
            'subjectForm.institution_id' => 'instansi',
            'subjectForm.grade_level_id' => 'tingkat',
            'subjectForm.major_id' => 'jurusan',
            'subjectForm.code' => 'kode mata pelajaran',
            'subjectForm.name' => 'nama mata pelajaran',
            'subjectForm.weekly_hours' => 'jumlah JP',
            'subjectForm.sort_order' => 'urutan tampil',
            'subjectForm.is_active' => 'status aktif',
        ];
    }

    protected function resolveSubject(string $subjectId): AcademicSubject
    {
        return AcademicSubject::query()
            ->with(['institution', 'gradeLevel', 'major'])
            ->findOrFail($subjectId);
    }

    protected function fillSubjectFormFromRecord(AcademicSubject $subject): void
    {
        $this->subjectForm = [
            'institution_id' => (string) ($subject->institution_id ?? ''),
            'grade_level_id' => (string) ($subject->grade_level_id ?? ''),
            'major_id' => (string) ($subject->major_id ?? ''),
            'code' => (string) $subject->code,
            'name' => (string) $subject->name,
            'weekly_hours' => (int) $subject->weekly_hours,
            'sort_order' => (int) $subject->sort_order,
            'is_active' => (bool) $subject->is_active,
        ];

        $service = app(AcademicSubjectManagementService::class);
        $this->modalSubjectLabel = $service->recordLabel($subject);
        $this->modalSubjectMeta = $service->recordMeta($subject);
    }

    protected function resetSubjectForm(): void
    {
        $this->subjectForm = [
            'institution_id' => '',
            'grade_level_id' => '',
            'major_id' => '',
            'code' => '',
            'name' => '',
            'weekly_hours' => 0,
            'sort_order' => 0,
            'is_active' => true,
        ];

        $this->modalSubjectLabel = null;
        $this->modalSubjectMeta = '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function fieldOptions(): array
    {
        return [
            'institution_id' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->subjectForm['institution_id'] ?? null,
            ),
            'grade_level_id' => MasterDataSelectOptions::forQuery(
                GradeLevel::query(),
                $this->subjectForm['grade_level_id'] ?? null,
            ),
            'major_id' => MasterDataSelectOptions::forQuery(
                Major::query(),
                $this->subjectForm['major_id'] ?? null,
            ),
        ];
    }

    protected function tableLoadingTargets(): string
    {
        return 'search,institutionFilter,gradeLevelFilter,majorFilter,perPage,gotoPage,nextPage,previousPage,resetFilters';
    }

    protected function nullableFormValue(string $key): ?string
    {
        $value = (string) ($this->subjectForm[$key] ?? '');

        return $value === '' ? null : $value;
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }
}
