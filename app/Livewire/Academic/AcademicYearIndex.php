<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicAssignment;
use App\Models\AcademicAttendance;
use App\Models\AcademicEvent;
use App\Models\AcademicPeriod;
use App\Models\AcademicReportCard;
use App\Models\AcademicSchedule;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Curriculum;
use App\Models\PpdbRegistration;
use App\Models\PpdbWebSetting;
use App\Models\ScheduleEntry;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
use App\Models\SubjectOffering;
use App\Models\TeachingAssignment;
use App\Services\AcademicPlanningService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class AcademicYearIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $institutionFilter = '';

    public string $search = '';

    public string $statusFilter = '';

    public array $yearForm = [];

    public bool $canManage = false;

    public bool $showYearFormModal = false;

    public ?string $editingYearId = null;

    public ?string $modalYearLabel = null;

    public string $modalYearMeta = '';

    public bool $showYearDeleteModal = false;

    public ?string $deleteYearId = null;

    public ?string $deleteYearLabel = null;

    public array $deleteResolution = [];

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->canManage = Gate::allows(PermissionName::AcademicManage->value);
        $this->initializePerPage();
        $this->resetYearForm();
    }

    public function render(): View
    {
        $yearQuery = $this->yearQuery();
        $stats = $this->stats();

        return view('livewire.academic.academic-year-index', [
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'curriculums' => Curriculum::query()->where('is_active', true)->orderBy('name')->get(),
            'years' => $yearQuery->paginate($this->perPage),
            'activeYears' => $this->activeYears(),
            'selectedInstitution' => $this->selectedInstitution(),
            'perPageOptions' => $this->perPageOptions(),
            'stats' => $stats,
        ]);
    }

    public function openCreateYearModal(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingYearId = null;
        $this->resetYearForm();
        $this->showYearFormModal = true;
        $this->resetErrorBag();
    }

    public function openEditYearModal(string $yearId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $year = $this->resolveYear($yearId);

        $this->editingYearId = $year->id;
        $this->fillYearFormFromRecord($year);
        $this->showYearFormModal = true;
        $this->resetErrorBag();
    }

    public function closeYearFormModal(): void
    {
        $this->showYearFormModal = false;
        $this->editingYearId = null;
        $this->resetYearForm();
        $this->resetErrorBag();
    }

    public function saveYear(AcademicPlanningService $planning): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $validated = $this->validate([
            'yearForm.institution_id' => ['required', 'uuid', 'exists:staff_institutions,id'],
            'yearForm.name' => [
                'required',
                'string',
                'max:32',
                Rule::unique(AcademicYear::class, 'name')->ignore($this->editingYearId),
            ],
            'yearForm.start_date' => ['required', 'date'],
            'yearForm.end_date' => ['required', 'date', 'after:yearForm.start_date'],
            'yearForm.is_active' => ['boolean'],
        ], [
            'yearForm.name.unique' => 'Tahun ajaran ini sudah ada. Satu tahun ajaran hanya boleh memiliki satu record global.',
        ], [
            'yearForm.institution_id' => 'instansi',
            'yearForm.name' => 'tahun ajaran',
            'yearForm.start_date' => 'tanggal mulai',
            'yearForm.end_date' => 'tanggal selesai',
            'yearForm.is_active' => 'status aktif',
        ])['yearForm'];

        $institution = StaffInstitution::query()->findOrFail($validated['institution_id']);
        $wasEditing = filled($this->editingYearId);

        DB::transaction(function () use ($validated, $institution, $planning): void {
            $year = $this->editingYearId
                ? AcademicYear::query()->findOrFail($this->editingYearId)
                : new AcademicYear;

            $year->fill([
                'institution_id' => null,
                'name' => $validated['name'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);
            $year->save();

            $planning->ensureAcademicPeriods($institution, $year);
        });

        $this->closeYearFormModal();
        $this->flashSuccess($wasEditing
            ? 'Tahun ajaran dan periode berhasil diperbarui.'
            : 'Tahun ajaran dan periode berhasil disiapkan.');
        $this->resetPage();
    }

    public function activateYear(string $yearId, AcademicPlanningService $planning): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $year = $this->resolveYear($yearId);

        DB::transaction(function () use ($planning, $year): void {
            $year->update(['is_active' => true]);

            if ($year->institution) {
                $planning->ensureAcademicPeriods($year->institution, $year->fresh());
            }
        });

        $this->flashSuccess('Tahun ajaran berhasil diaktifkan untuk persiapan dan input akademik.');
    }

    public function confirmDeleteYear(string $yearId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $year = $this->resolveYear($yearId);

        $this->deleteYearId = $year->id;
        $this->deleteYearLabel = $this->yearLabel($year);
        $this->deleteResolution = $this->deleteResolution($year);
        $this->showYearDeleteModal = true;
        $this->resetErrorBag('yearDelete');
    }

    public function cancelDeleteYear(): void
    {
        $this->showYearDeleteModal = false;
        $this->deleteYearId = null;
        $this->deleteYearLabel = null;
        $this->deleteResolution = [];
        $this->resetErrorBag('yearDelete');
    }

    public function deleteYear(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        if (blank($this->deleteYearId)) {
            return;
        }

        $year = $this->resolveYear($this->deleteYearId);
        $resolution = $this->deleteResolution($year);

        if (! $resolution['can_delete']) {
            throw ValidationException::withMessages([
                'yearDelete' => $resolution['message'],
            ]);
        }

        $year->delete();

        $this->cancelDeleteYear();
        $this->flashSuccess('Tahun ajaran yang belum dipakai berhasil dihapus.');
        $this->resetPage();
    }

    public function updatePeriodCurriculum(string $periodId, string $curriculumId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->validate([
            'institutionFilter' => ['nullable', 'uuid'],
        ]);

        AcademicPeriod::query()->findOrFail($periodId)->update([
            'curriculum_id' => $curriculumId,
        ]);

        $this->flashSuccess('Kurikulum periode berhasil diperbarui.');
    }

    public function activatePeriod(string $periodId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $period = AcademicPeriod::query()->findOrFail($periodId);

        DB::transaction(function () use ($period): void {
            AcademicPeriod::query()
                ->where('institution_id', $period->institution_id)
                ->update(['is_active' => false]);

            $period->update(['is_active' => true]);
        });

        $this->flashSuccess('Periode aktif berhasil diganti.');
    }

    public function formModalTitle(): string
    {
        return $this->editingYearId ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran';
    }

    public function formModalDescription(): string
    {
        return 'Tahun ajaran bersifat global. Instansi dipilih hanya untuk menyiapkan periode operasional pada konteks instansi tersebut.';
    }

    public function formSubmitLabel(): string
    {
        return $this->editingYearId ? 'Simpan Perubahan' : 'Simpan Tahun Ajaran';
    }

    public function formSubmitLoadingLabel(): string
    {
        return $this->editingYearId ? 'Menyimpan perubahan...' : 'Menyiapkan tahun ajaran...';
    }

    public function resetYearForm(): void
    {
        $this->yearForm = [
            'institution_id' => $this->defaultInstitutionId(),
            'name' => '',
            'start_date' => now()->month >= 7 ? now()->year.'-07-01' : (now()->year - 1).'-07-01',
            'end_date' => now()->month >= 7 ? (now()->year + 1).'-06-30' : now()->year.'-06-30',
            'is_active' => true,
        ];

        $this->modalYearLabel = null;
        $this->modalYearMeta = '';
    }

    public function updatedInstitutionFilter(): void
    {
        if ($this->showYearFormModal && blank($this->editingYearId)) {
            $this->yearForm['institution_id'] = $this->defaultInstitutionId();
        }

        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }

    /**
     * @return Builder<AcademicYear>
     */
    protected function yearQuery(): Builder
    {
        return AcademicYear::query()
            ->with([
                'academicTerms' => fn ($query) => $query->orderBy('sequence'),
                'academicPeriods' => function ($query): void {
                    $query->with(['academicTerm', 'curriculum']);

                    if ($this->institutionFilter === '') {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->where('institution_id', $this->institutionFilter);
                    }

                    $query->orderBy('start_date');
                },
            ])
            ->withCount(['academicTerms', 'academicPeriods', 'classrooms', 'students', 'academicSchedules'])
            ->when($this->search !== '', function (Builder $query): void {
                $query->where('name', 'like', '%'.$this->search.'%');
            })
            ->when($this->statusFilter === 'active', fn (Builder $query): Builder => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn (Builder $query): Builder => $query->where('is_active', false))
            ->orderByDesc('name')
            ->orderByDesc('start_date');
    }

    /**
     * @return array{total: int, active: int, periods: int, used_years: int}
     */
    protected function stats(): array
    {
        $baseQuery = AcademicYear::query();

        return [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('is_active', true)->count(),
            'periods' => AcademicTerm::query()->count(),
            'used_years' => (clone $baseQuery)
                ->where(function (Builder $query): void {
                    $query
                        ->has('classrooms')
                        ->orHas('students')
                        ->orHas('academicSchedules');
                })
                ->count(),
        ];
    }

    protected function selectedInstitution(): ?StaffInstitution
    {
        if ($this->institutionFilter === '') {
            return null;
        }

        return StaffInstitution::query()->find($this->institutionFilter);
    }

    protected function activeYears()
    {
        return AcademicYear::query()
            ->where('is_active', true)
            ->orderByDesc('name')
            ->orderByDesc('start_date')
            ->limit(4)
            ->get();
    }

    protected function resolveYear(string $yearId): AcademicYear
    {
        return AcademicYear::query()
            ->with(['academicTerms', 'academicPeriods.curriculum'])
            ->findOrFail($yearId);
    }

    protected function fillYearFormFromRecord(AcademicYear $year): void
    {
        $this->yearForm = [
            'institution_id' => $this->defaultInstitutionId(),
            'name' => (string) $year->name,
            'start_date' => $year->start_date?->format('Y-m-d') ?? '',
            'end_date' => $year->end_date?->format('Y-m-d') ?? '',
            'is_active' => (bool) $year->is_active,
        ];

        $this->modalYearLabel = $this->yearLabel($year);
        $this->modalYearMeta = $this->yearMeta($year);
    }

    protected function yearLabel(AcademicYear $year): string
    {
        return collect([
            $year->name,
        ])->filter()->implode(' · ');
    }

    protected function yearMeta(AcademicYear $year): string
    {
        return collect([
            $year->start_date?->format('d M Y'),
            $year->end_date?->format('d M Y'),
        ])->filter()->implode(' - ');
    }

    protected function defaultInstitutionId(): string
    {
        return $this->institutionFilter ?: (string) (StaffInstitution::query()->active()->orderBy('sort_order')->value('id') ?? '');
    }

    /**
     * @return array{can_delete: bool, total: int, usage: array<int, array{label: string, count: int}>, message: string}
     */
    protected function deleteResolution(AcademicYear $year): array
    {
        if ($year->is_active) {
            return [
                'can_delete' => false,
                'total' => 1,
                'usage' => [['label' => 'Status aktif', 'count' => 1]],
                'message' => 'Tahun ajaran aktif tidak bisa dihapus. Nonaktifkan tahun ajaran ini terlebih dahulu sebelum menghapus.',
            ];
        }

        $periodIds = $year->academicPeriods()->pluck('id');

        $usage = collect([
            ['label' => 'Kelas tahun ajaran', 'count' => Classroom::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'Siswa aktif', 'count' => Student::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'Histori penempatan siswa', 'count' => StudentClassroomAssignment::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'Jadwal legacy', 'count' => AcademicSchedule::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'Presensi', 'count' => AcademicAttendance::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'Tugas', 'count' => AcademicAssignment::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'Kalender akademik', 'count' => AcademicEvent::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'Rapor', 'count' => AcademicReportCard::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'PPDB', 'count' => PpdbRegistration::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'Setting PPDB', 'count' => PpdbWebSetting::query()->where('academic_year_id', $year->id)->count()],
            ['label' => 'Periode aktif', 'count' => AcademicPeriod::query()->whereIn('id', $periodIds)->where('is_active', true)->count()],
            ['label' => 'Penawaran mapel', 'count' => SubjectOffering::query()->whereIn('academic_period_id', $periodIds)->count()],
            ['label' => 'Penugasan guru', 'count' => TeachingAssignment::query()->whereIn('academic_period_id', $periodIds)->count()],
            ['label' => 'Jadwal baru', 'count' => ScheduleEntry::query()->whereIn('academic_period_id', $periodIds)->count()],
        ])
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->values()
            ->all();

        $total = collect($usage)->sum('count');

        if ($total > 0) {
            return [
                'can_delete' => false,
                'total' => $total,
                'usage' => $usage,
                'message' => 'Tahun ajaran sudah dipakai modul lain. Nonaktifkan saja bila tidak dipakai untuk input baru.',
            ];
        }

        return [
            'can_delete' => true,
            'total' => 0,
            'usage' => [],
            'message' => 'Tahun ajaran belum dipakai. Periode dan term hasil generate akan ikut dihapus.',
        ];
    }
}
