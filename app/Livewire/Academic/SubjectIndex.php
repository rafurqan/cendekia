<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicPeriod;
use App\Models\AcademicSubject;
use App\Models\Curriculum;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\StaffInstitution;
use App\Models\SubjectOffering;
use App\Services\AcademicSubjectManagementService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class SubjectIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $tab = 'subjects';

    public string $search = '';

    public string $institutionFilter = '';

    public string $gradeLevelFilter = '';

    public string $majorFilter = '';

    public string $curriculumFilter = '';

    public string $periodFilter = '';

    public bool $canManage = false;

    public bool $showFormModal = false;

    public ?string $editingSubjectId = null;

    public array $subjectForm = [];

    public bool $showOfferingFormModal = false;

    public ?string $editingOfferingId = null;

    public array $offeringForm = [];

    public array $copyOfferingForm = [];

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public ?string $modalSubjectLabel = null;

    public string $modalSubjectMeta = '';

    public ?string $modalOfferingLabel = null;

    public string $modalOfferingMeta = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->initializePerPage();
        $this->canManage = Gate::allows(PermissionName::AcademicManage->value);
        $this->curriculumFilter = (string) (Curriculum::query()->where('code', 'KURMER')->value('id') ?? Curriculum::query()->value('id') ?? '');
        $this->resetSubjectForm();
        $this->resetOfferingForm();
        $this->resetCopyOfferingForm();
    }

    public function render(): View
    {
        $subjectQuery = $this->subjectQuery();
        $offeringQuery = $this->offeringQuery();

        return view('livewire.academic.subject-index', [
            'canManage' => $this->canManage,
            'tabs' => $this->tabs(),
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'gradeLevels' => GradeLevel::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'majors' => Major::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'curriculums' => Curriculum::query()->where('is_active', true)->orderBy('effective_year')->orderBy('name')->get(),
            'academicPeriods' => AcademicPeriod::query()->with(['institution', 'academicYear', 'academicTerm', 'curriculum'])->orderByDesc('start_date')->get(),
            'stats' => $this->stats($subjectQuery, $offeringQuery),
            'subjectRows' => $this->tab === 'subjects' ? (clone $subjectQuery)->paginate($this->perPage) : null,
            'offeringRows' => $this->tab === 'offerings' ? (clone $offeringQuery)->paginate($this->perPage) : null,
            'fieldOptions' => $this->fieldOptions(),
            'categoryOptions' => $this->categoryOptions(),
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

    public function openCreateOfferingModal(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingOfferingId = null;
        $this->resetOfferingForm();
        $this->offeringForm['curriculum_id'] = $this->curriculumFilter !== ''
            ? $this->curriculumFilter
            : (string) (Curriculum::query()->where('code', 'KURMER')->value('id') ?? Curriculum::query()->value('id') ?? '');
        $this->offeringForm['grade_level_id'] = $this->gradeLevelFilter;
        $this->offeringForm['major_id'] = $this->majorFilter;
        $this->offeringForm['academic_period_id'] = $this->periodFilter;
        $this->showOfferingFormModal = true;
        $this->resetErrorBag();
    }

    public function openEditOfferingModal(string $offeringId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingOfferingId = $offeringId;
        $this->fillOfferingFormFromRecord($this->resolveOffering($offeringId));
        $this->showOfferingFormModal = true;
        $this->resetErrorBag();
    }

    public function closeOfferingFormModal(): void
    {
        $this->showOfferingFormModal = false;
        $this->editingOfferingId = null;
        $this->resetOfferingForm();
        $this->resetErrorBag();
    }

    public function saveOffering(AcademicSubjectManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $validated = $this->validate($this->offeringRules(), [], $this->offeringValidationAttributes())['offeringForm'];
        $this->ensureOfferingIsUnique($validated);
        $isEditing = filled($this->editingOfferingId);

        $service->saveOffering($validated, $this->editingOfferingId);

        $this->closeOfferingFormModal();
        $this->flashSuccess($isEditing
            ? 'Penawaran mata pelajaran berhasil diperbarui.'
            : 'Penawaran mata pelajaran berhasil ditambahkan.');
        $this->setTab('offerings');
    }

    public function toggleOfferingStatus(string $offeringId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $offering = SubjectOffering::query()->findOrFail($offeringId);
        $offering->update(['is_active' => ! $offering->is_active]);

        $this->flashSuccess('Penawaran mata pelajaran berhasil '.($offering->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function copyOfferings(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $validated = $this->validate([
            'copyOfferingForm.source_curriculum_id' => ['required', 'uuid', 'exists:curriculums,id', 'different:copyOfferingForm.target_curriculum_id'],
            'copyOfferingForm.target_curriculum_id' => ['required', 'uuid', 'exists:curriculums,id'],
        ], [], [
            'copyOfferingForm.source_curriculum_id' => 'kurikulum sumber',
            'copyOfferingForm.target_curriculum_id' => 'kurikulum tujuan',
        ])['copyOfferingForm'];

        $sourceOfferings = SubjectOffering::query()
            ->where('curriculum_id', $validated['source_curriculum_id'])
            ->whereNull('academic_period_id')
            ->get();

        foreach ($sourceOfferings as $offering) {
            SubjectOffering::query()->updateOrCreate(
                [
                    'subject_id' => $offering->subject_id,
                    'curriculum_id' => $validated['target_curriculum_id'],
                    'grade_level_id' => $offering->grade_level_id,
                    'major_id' => $offering->major_id,
                    'academic_period_id' => null,
                ],
                [
                    'weekly_jp' => $offering->weekly_jp,
                    'is_active' => true,
                ],
            );
        }

        $this->flashSuccess(number_format($sourceOfferings->count(), 0, ',', '.').' penawaran berhasil disalin ke kurikulum tujuan.');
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

    public function updatingCurriculumFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPeriodFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->institutionFilter = '';
        $this->gradeLevelFilter = '';
        $this->majorFilter = '';
        $this->curriculumFilter = (string) (Curriculum::query()->where('code', 'KURMER')->value('id') ?? Curriculum::query()->value('id') ?? '');
        $this->periodFilter = '';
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
            ? 'Perbarui master mapel. Cakupan kurikulum dan JP/minggu diatur pada tab Penawaran.'
            : 'Tambahkan master mapel per instansi. Setelah itu buat penawaran kurikulum agar mapel bisa dipakai pada kelas dan jadwal.';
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

    public function offeringFormModalTitle(): string
    {
        return filled($this->editingOfferingId)
            ? 'Edit Penawaran Mapel'
            : 'Tambah Penawaran Mapel';
    }

    public function offeringFormSubmitLabel(): string
    {
        return filled($this->editingOfferingId)
            ? 'Simpan Penawaran'
            : 'Tambah Penawaran';
    }

    public function offeringFormSubmitLoadingLabel(): string
    {
        return filled($this->editingOfferingId)
            ? 'Menyimpan perubahan penawaran...'
            : 'Menyimpan penawaran mapel...';
    }

    protected function subjectQuery(): Builder
    {
        return AcademicSubject::query()
            ->select('academic_subjects.*')
            ->leftJoin('staff_institutions', 'staff_institutions.id', '=', 'academic_subjects.institution_id')
            ->with(['institution', 'gradeLevel', 'major'])
            ->withCount(['schedules', 'offerings'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('academic_subjects.institution_id', $this->institutionFilter))
            ->when($this->gradeLevelFilter !== '', fn (Builder $query) => $query->where('academic_subjects.grade_level_id', $this->gradeLevelFilter))
            ->when($this->majorFilter !== '', fn (Builder $query) => $query->where('academic_subjects.major_id', $this->majorFilter))
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $searchQuery): void {
                    $searchQuery
                        ->where('academic_subjects.name', 'like', '%'.$this->search.'%')
                        ->orWhere('academic_subjects.code', 'like', '%'.$this->search.'%')
                        ->orWhere('academic_subjects.category', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('staff_institutions.name')
            ->orderBy('academic_subjects.name')
            ->orderBy('academic_subjects.code');
    }

    protected function offeringQuery(): Builder
    {
        return SubjectOffering::query()
            ->select('subject_offerings.*')
            ->leftJoin('academic_subjects', 'academic_subjects.id', '=', 'subject_offerings.subject_id')
            ->leftJoin('staff_institutions', 'staff_institutions.id', '=', 'academic_subjects.institution_id')
            ->with(['subject.institution', 'curriculum', 'gradeLevel', 'major', 'academicPeriod.academicYear', 'academicPeriod.academicTerm'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->whereHas('subject', fn (Builder $subjectQuery) => $subjectQuery->where('institution_id', $this->institutionFilter)))
            ->when($this->gradeLevelFilter !== '', fn (Builder $query) => $query->where('subject_offerings.grade_level_id', $this->gradeLevelFilter))
            ->when($this->majorFilter !== '', fn (Builder $query) => $query->where('subject_offerings.major_id', $this->majorFilter))
            ->when($this->curriculumFilter !== '', fn (Builder $query) => $query->where('subject_offerings.curriculum_id', $this->curriculumFilter))
            ->when($this->periodFilter !== '', fn (Builder $query) => $query->where('subject_offerings.academic_period_id', $this->periodFilter))
            ->when($this->search !== '', function (Builder $query): void {
                $query->whereHas('subject', function (Builder $subjectQuery): void {
                    $subjectQuery
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('code', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('staff_institutions.name')
            ->orderBy('academic_subjects.name')
            ->orderBy('subject_offerings.weekly_jp');
    }

    /**
     * @return array{total: int, active: int, weekly_hours: int, offerings: int, curriculums: int}
     */
    protected function stats(Builder $subjectQuery, Builder $offeringQuery): array
    {
        return [
            'total' => (clone $subjectQuery)->count(),
            'active' => (clone $subjectQuery)->where('academic_subjects.is_active', true)->count(),
            'weekly_hours' => (int) (clone $subjectQuery)->where('academic_subjects.is_active', true)->sum('academic_subjects.weekly_hours'),
            'offerings' => (clone $offeringQuery)->count(),
            'curriculums' => (clone $offeringQuery)
                ->whereNotNull('subject_offerings.curriculum_id')
                ->distinct('subject_offerings.curriculum_id')
                ->count('subject_offerings.curriculum_id'),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function subjectRules(): array
    {
        return [
            'subjectForm.institution_id' => ['required', Rule::exists(StaffInstitution::class, 'id')],
            'subjectForm.grade_level_id' => ['nullable', Rule::exists(GradeLevel::class, 'id')],
            'subjectForm.major_id' => ['nullable', Rule::exists(Major::class, 'id')],
            'subjectForm.code' => [
                'required',
                'string',
                'max:40',
                Rule::unique(AcademicSubject::class, 'code')
                    ->where(fn ($query) => $query->where('institution_id', $this->nullableSubjectFormValue('institution_id')))
                    ->ignore($this->editingSubjectId),
            ],
            'subjectForm.name' => ['required', 'string', 'max:255'],
            'subjectForm.category' => ['required', Rule::in(array_keys($this->categoryOptions()))],
            'subjectForm.description' => ['nullable', 'string', 'max:2000'],
            'subjectForm.weekly_hours' => ['nullable', 'integer', 'min:0', 'max:60'],
            'subjectForm.sort_order' => ['nullable', 'integer', 'min:0'],
            'subjectForm.is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function offeringRules(): array
    {
        return [
            'offeringForm.subject_id' => ['required', Rule::exists(AcademicSubject::class, 'id')],
            'offeringForm.curriculum_id' => ['required', Rule::exists(Curriculum::class, 'id')],
            'offeringForm.grade_level_id' => ['required', Rule::exists(GradeLevel::class, 'id')],
            'offeringForm.major_id' => ['nullable', Rule::exists(Major::class, 'id')],
            'offeringForm.academic_period_id' => ['nullable', Rule::exists(AcademicPeriod::class, 'id')],
            'offeringForm.weekly_jp' => ['required', 'integer', 'min:1', 'max:60'],
            'offeringForm.is_active' => ['boolean'],
        ];
    }

    protected function ensureOfferingIsUnique(array $attributes): void
    {
        $exists = SubjectOffering::query()
            ->where('subject_id', $attributes['subject_id'])
            ->where('curriculum_id', $attributes['curriculum_id'])
            ->where('grade_level_id', $attributes['grade_level_id'])
            ->where(function (Builder $query) use ($attributes): void {
                filled($attributes['major_id'] ?? null)
                    ? $query->where('major_id', $attributes['major_id'])
                    : $query->whereNull('major_id');
            })
            ->where(function (Builder $query) use ($attributes): void {
                filled($attributes['academic_period_id'] ?? null)
                    ? $query->where('academic_period_id', $attributes['academic_period_id'])
                    : $query->whereNull('academic_period_id');
            })
            ->when(filled($this->editingOfferingId), fn (Builder $query) => $query->whereKeyNot($this->editingOfferingId))
            ->exists();

        if (! $exists) {
            return;
        }

        throw ValidationException::withMessages([
            'offeringForm.subject_id' => 'Penawaran untuk kombinasi mapel, kurikulum, tingkat, jurusan, dan periode ini sudah ada.',
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function subjectValidationAttributes(): array
    {
        return [
            'subjectForm.institution_id' => 'instansi',
            'subjectForm.grade_level_id' => 'tingkat default',
            'subjectForm.major_id' => 'jurusan default',
            'subjectForm.code' => 'kode mata pelajaran',
            'subjectForm.name' => 'nama mata pelajaran',
            'subjectForm.category' => 'kategori',
            'subjectForm.description' => 'deskripsi',
            'subjectForm.weekly_hours' => 'default JP',
            'subjectForm.sort_order' => 'urutan tampil',
            'subjectForm.is_active' => 'status aktif',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function offeringValidationAttributes(): array
    {
        return [
            'offeringForm.subject_id' => 'mata pelajaran',
            'offeringForm.curriculum_id' => 'kurikulum',
            'offeringForm.grade_level_id' => 'tingkat',
            'offeringForm.major_id' => 'jurusan',
            'offeringForm.academic_period_id' => 'periode akademik',
            'offeringForm.weekly_jp' => 'JP per minggu',
            'offeringForm.is_active' => 'status aktif',
        ];
    }

    protected function resolveSubject(string $subjectId): AcademicSubject
    {
        return AcademicSubject::query()
            ->with(['institution', 'gradeLevel', 'major'])
            ->findOrFail($subjectId);
    }

    protected function resolveOffering(string $offeringId): SubjectOffering
    {
        return SubjectOffering::query()
            ->with(['subject', 'curriculum', 'gradeLevel', 'major', 'academicPeriod'])
            ->findOrFail($offeringId);
    }

    protected function fillSubjectFormFromRecord(AcademicSubject $subject): void
    {
        $this->subjectForm = [
            'institution_id' => (string) ($subject->institution_id ?? ''),
            'grade_level_id' => (string) ($subject->grade_level_id ?? ''),
            'major_id' => (string) ($subject->major_id ?? ''),
            'code' => (string) $subject->code,
            'name' => (string) $subject->name,
            'category' => (string) ($subject->category ?? 'WAJIB_NASIONAL'),
            'description' => (string) ($subject->description ?? ''),
            'weekly_hours' => (int) $subject->weekly_hours,
            'sort_order' => (int) $subject->sort_order,
            'is_active' => (bool) $subject->is_active,
        ];

        $service = app(AcademicSubjectManagementService::class);
        $this->modalSubjectLabel = $service->recordLabel($subject);
        $this->modalSubjectMeta = $service->recordMeta($subject);
    }

    protected function fillOfferingFormFromRecord(SubjectOffering $offering): void
    {
        $this->offeringForm = [
            'subject_id' => (string) $offering->subject_id,
            'curriculum_id' => (string) $offering->curriculum_id,
            'grade_level_id' => (string) $offering->grade_level_id,
            'major_id' => (string) ($offering->major_id ?? ''),
            'academic_period_id' => (string) ($offering->academic_period_id ?? ''),
            'weekly_jp' => (int) $offering->weekly_jp,
            'is_active' => (bool) $offering->is_active,
        ];

        $this->modalOfferingLabel = $offering->subject?->name;
        $this->modalOfferingMeta = collect([
            $offering->curriculum?->name,
            $offering->gradeLevel?->name,
            $offering->major?->name ?? 'Semua jurusan',
            $offering->academicPeriod?->code ?? 'Semua periode',
        ])->filter()->implode(' · ');
    }

    protected function resetSubjectForm(): void
    {
        $this->subjectForm = [
            'institution_id' => '',
            'grade_level_id' => '',
            'major_id' => '',
            'code' => '',
            'name' => '',
            'category' => 'WAJIB_NASIONAL',
            'description' => '',
            'weekly_hours' => 0,
            'sort_order' => 0,
            'is_active' => true,
        ];

        $this->modalSubjectLabel = null;
        $this->modalSubjectMeta = '';
    }

    protected function resetOfferingForm(): void
    {
        $this->offeringForm = [
            'subject_id' => '',
            'curriculum_id' => '',
            'grade_level_id' => '',
            'major_id' => '',
            'academic_period_id' => '',
            'weekly_jp' => 1,
            'is_active' => true,
        ];

        $this->modalOfferingLabel = null;
        $this->modalOfferingMeta = '';
    }

    protected function resetCopyOfferingForm(): void
    {
        $curriculums = Curriculum::query()->orderBy('effective_year')->pluck('id')->values();

        $this->copyOfferingForm = [
            'source_curriculum_id' => (string) ($curriculums->first() ?? ''),
            'target_curriculum_id' => (string) ($curriculums->skip(1)->first() ?? ''),
        ];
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
            'subject_id' => AcademicSubject::query()
                ->select('academic_subjects.*')
                ->leftJoin('staff_institutions', 'staff_institutions.id', '=', 'academic_subjects.institution_id')
                ->with('institution')
                ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('academic_subjects.institution_id', $this->institutionFilter))
                ->orderBy('staff_institutions.name')
                ->orderBy('academic_subjects.name')
                ->get(),
            'curriculum_id' => Curriculum::query()->where('is_active', true)->orderBy('effective_year')->orderBy('name')->get(),
            'academic_period_id' => AcademicPeriod::query()
                ->with(['institution', 'academicYear', 'academicTerm', 'curriculum'])
                ->orderByDesc('start_date')
                ->get(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function categoryOptions(): array
    {
        return [
            'WAJIB_NASIONAL' => 'Wajib Nasional',
            'WAJIB_PEMINATAN' => 'Wajib Peminatan',
            'PILIHAN' => 'Pilihan',
            'MULOK' => 'Muatan Lokal',
            'PENGEMBANGAN_DIRI' => 'Pengembangan Diri',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function tabs(): array
    {
        return [
            'subjects' => 'Mata Pelajaran',
            'offerings' => 'Penawaran',
        ];
    }

    protected function tableLoadingTargets(): string
    {
        return 'setTab,search,institutionFilter,gradeLevelFilter,majorFilter,curriculumFilter,periodFilter,perPage,gotoPage,nextPage,previousPage,resetFilters';
    }

    protected function nullableSubjectFormValue(string $key): ?string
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
