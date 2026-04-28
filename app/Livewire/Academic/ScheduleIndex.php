<?php

namespace App\Livewire\Academic;

use App\Enums\AcademicWeekday;
use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicSchedule;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\StaffInstitution;
use App\Models\Teacher;
use App\Services\AcademicScheduleManagementService;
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

class ScheduleIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    #[Url(as: 'institution', except: '')]
    public string $institutionFilter = '';

    #[Url(as: 'year', except: '')]
    public string $academicYearFilter = '';

    #[Url(as: 'classroom', except: '')]
    public string $classroomFilter = '';

    #[Url(as: 'teacher', except: '')]
    public string $teacherFilter = '';

    #[Url(as: 'day', except: '')]
    public string $dayFilter = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'create', except: false)]
    public bool $openCreateForm = false;

    public bool $canManage = false;

    public bool $showFormModal = false;

    public ?string $editingScheduleId = null;

    public array $scheduleForm = [];

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public ?string $modalScheduleLabel = null;

    public string $modalScheduleMeta = '';

    public bool $showDeleteModal = false;

    public ?string $deleteScheduleId = null;

    public ?string $deleteScheduleLabel = null;

    public array $deleteResolution = [];

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->initializePerPage();
        $this->canManage = Gate::allows(PermissionName::AcademicManage->value);
        $this->academicYearFilter = $this->academicYearFilter !== ''
            ? $this->academicYearFilter
            : (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->resetScheduleForm();

        if ($this->openCreateForm && $this->canManage) {
            $this->openCreateScheduleModal();
            $this->openCreateForm = false;
        }
    }

    public function render(): View
    {
        $query = $this->scheduleQuery();
        $statsCollection = (clone $query)->get(['id', 'day_of_week', 'classroom_id', 'teacher_id', 'start_time', 'end_time', 'is_active']);

        return view('livewire.academic.schedule-index', [
            'canManage' => $this->canManage,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'classrooms' => $this->classrooms(),
            'teachers' => $this->teachers(),
            'dayOptions' => AcademicWeekday::options(),
            'stats' => $this->stats($statsCollection),
            'scheduleRows' => (clone $query)
                ->with(['institution', 'academicYear', 'classroom.gradeLevel', 'classroom.major', 'subject', 'teacher'])
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->orderBy('sort_order')
                ->paginate($this->perPage),
            'fieldOptions' => $this->fieldOptions(),
            'classroomOptions' => $this->classroomOptions(),
            'subjectOptions' => $this->subjectOptions(),
            'teacherOptions' => $this->teacherOptions(),
            'selectedScheduleClassroom' => $this->selectedScheduleClassroom(),
            'filteredClassroom' => $this->filteredClassroom(),
            'tableLoadingTargets' => $this->tableLoadingTargets(),
        ]);
    }

    public function updatingInstitutionFilter(): void
    {
        $this->classroomFilter = '';
        $this->teacherFilter = '';
        $this->resetPage();
    }

    public function updatingAcademicYearFilter(): void
    {
        $this->classroomFilter = '';
        $this->resetPage();
    }

    public function updatingClassroomFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTeacherFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDayFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedScheduleFormInstitutionId(): void
    {
        if (filled($this->editingScheduleId)) {
            return;
        }

        $this->scheduleForm['classroom_id'] = '';
        $this->scheduleForm['academic_subject_id'] = '';
        $this->scheduleForm['teacher_id'] = '';
    }

    public function updatedScheduleFormAcademicYearId(): void
    {
        if (filled($this->editingScheduleId)) {
            return;
        }

        $this->scheduleForm['classroom_id'] = '';
        $this->scheduleForm['academic_subject_id'] = '';
    }

    public function updatedScheduleFormClassroomId(): void
    {
        if (filled($this->editingScheduleId)) {
            return;
        }

        $classroom = $this->selectedScheduleClassroom();

        if (! $classroom instanceof Classroom) {
            $this->scheduleForm['academic_subject_id'] = '';

            return;
        }

        $this->scheduleForm['institution_id'] = (string) $classroom->institution_id;
        $this->scheduleForm['academic_year_id'] = (string) $classroom->academic_year_id;
        $this->scheduleForm['academic_subject_id'] = '';
        $this->scheduleForm['teacher_id'] = '';
    }

    public function openCreateScheduleModal(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingScheduleId = null;
        $this->resetScheduleForm();
        $this->scheduleForm['institution_id'] = $this->institutionFilter;
        $this->scheduleForm['academic_year_id'] = $this->academicYearFilter !== ''
            ? $this->academicYearFilter
            : (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->scheduleForm['classroom_id'] = $this->classroomFilter;
        $this->scheduleForm['teacher_id'] = $this->teacherFilter;
        $this->scheduleForm['day_of_week'] = $this->dayFilter !== ''
            ? $this->dayFilter
            : (string) AcademicWeekday::Monday->value;

        $classroom = $this->selectedScheduleClassroom();

        if ($classroom instanceof Classroom) {
            $this->scheduleForm['institution_id'] = (string) $classroom->institution_id;
            $this->scheduleForm['academic_year_id'] = (string) $classroom->academic_year_id;
        }

        $this->showFormModal = true;
        $this->resetErrorBag();
    }

    public function openEditScheduleModal(string $scheduleId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->editingScheduleId = $scheduleId;
        $this->fillScheduleFormFromRecord($this->resolveSchedule($scheduleId));
        $this->showFormModal = true;
        $this->resetErrorBag();
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->editingScheduleId = null;
        $this->resetScheduleForm();
        $this->resetErrorBag();
    }

    public function saveSchedule(AcademicScheduleManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->lockScheduleContextDuringEdit();

        $validated = $this->validate(
            $this->scheduleRules(),
            $this->scheduleValidationMessages(),
            $this->scheduleValidationAttributes(),
        )['scheduleForm'];
        $isEditing = filled($this->editingScheduleId);

        $service->save($validated, $this->editingScheduleId);

        $this->closeFormModal();
        $this->flashSuccess($isEditing
            ? 'Jadwal pelajaran berhasil diperbarui.'
            : 'Jadwal pelajaran baru berhasil ditambahkan.');
        $this->resetPage();
    }

    public function toggleScheduleStatus(string $scheduleId, AcademicScheduleManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $updated = $service->toggleStatus($scheduleId);

        $this->flashSuccess('Jadwal pelajaran berhasil '.($updated->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function confirmDeleteSchedule(string $scheduleId, AcademicScheduleManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $schedule = $this->resolveSchedule($scheduleId);

        $this->deleteScheduleId = $scheduleId;
        $this->deleteScheduleLabel = $service->recordLabel($schedule);
        $this->deleteResolution = $service->deleteResolution($schedule);
        $this->showDeleteModal = true;
        $this->resetErrorBag('scheduleDelete');
    }

    public function cancelDeleteSchedule(): void
    {
        $this->showDeleteModal = false;
        $this->deleteScheduleId = null;
        $this->deleteScheduleLabel = null;
        $this->deleteResolution = [];
        $this->resetErrorBag('scheduleDelete');
    }

    public function deleteSchedule(AcademicScheduleManagementService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        if (blank($this->deleteScheduleId)) {
            return;
        }

        try {
            $service->delete((string) $this->deleteScheduleId);
        } catch (ValidationException $exception) {
            $this->addError('scheduleDelete', $this->firstValidationMessage($exception, 'Jadwal pelajaran tidak dapat dihapus.'));
            $this->flashError($this->firstValidationMessage($exception, 'Jadwal pelajaran tidak dapat dihapus.'));

            return;
        }

        $this->cancelDeleteSchedule();
        $this->flashSuccess('Jadwal pelajaran berhasil dihapus permanen.');
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->institutionFilter = '';
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->classroomFilter = '';
        $this->teacherFilter = '';
        $this->dayFilter = '';
        $this->resetPage();
    }

    public function formSubmitLabel(): string
    {
        return $this->editingScheduleId ? 'Simpan Perubahan Jadwal' : 'Simpan Jadwal';
    }

    public function formSubmitLoadingLabel(): string
    {
        return $this->editingScheduleId ? 'Menyimpan perubahan jadwal...' : 'Menyimpan jadwal baru...';
    }

    protected function scheduleQuery(): Builder
    {
        $search = $this->normalizedSearch();

        return AcademicSchedule::query()
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->when($this->classroomFilter !== '', fn (Builder $query) => $query->where('classroom_id', $this->classroomFilter))
            ->when($this->teacherFilter !== '', fn (Builder $query) => $query->where('teacher_id', $this->teacherFilter))
            ->when($this->dayFilter !== '', fn (Builder $query) => $query->where('day_of_week', (int) $this->dayFilter))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = "%{$search}%";

                $query->where(function (Builder $query) use ($like): void {
                    $query
                        ->whereHas('classroom', function (Builder $query) use ($like): void {
                            $query
                                ->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
                        })
                        ->orWhereHas('subject', function (Builder $query) use ($like): void {
                            $query
                                ->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
                        })
                        ->orWhereHas('teacher', function (Builder $query) use ($like): void {
                            $query->whereRaw('LOWER(full_name) LIKE ?', [$like]);
                        })
                        ->orWhereRaw('LOWER(room) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(notes) LIKE ?', [$like]);
                });
            });
    }

    protected function classrooms(): Collection
    {
        return Classroom::query()
            ->with(['institution', 'template', 'academicYear', 'gradeLevel', 'major'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    protected function teachers(): Collection
    {
        return Teacher::query()
            ->with('institution')
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->orderBy('full_name')
            ->get();
    }

    /**
     * @param  Collection<int, AcademicSchedule>  $schedules
     * @return array{total: int, active: int, classrooms: int, teachers: int, days: int, weekly_minutes: int}
     */
    protected function stats(Collection $schedules): array
    {
        return [
            'total' => $schedules->count(),
            'active' => $schedules->where('is_active', true)->count(),
            'classrooms' => $schedules->pluck('classroom_id')->filter()->unique()->count(),
            'teachers' => $schedules->pluck('teacher_id')->filter()->unique()->count(),
            'days' => $schedules
                ->pluck('day_of_week')
                ->map(fn (mixed $day): int => $day instanceof AcademicWeekday ? $day->value : (int) $day)
                ->unique()
                ->count(),
            'weekly_minutes' => $schedules
                ->where('is_active', true)
                ->sum(fn (AcademicSchedule $schedule): int => $schedule->durationMinutes()),
        ];
    }

    /**
     * @return array<string, Collection<int, object>>
     */
    protected function fieldOptions(): array
    {
        return [
            'institution_id' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->scheduleForm['institution_id'] ?? null,
            ),
            'academic_year_id' => MasterDataSelectOptions::forQuery(
                AcademicYear::query(),
                $this->scheduleForm['academic_year_id'] ?? null,
                [['start_date', 'desc']],
            ),
        ];
    }

    protected function classroomOptions(): Collection
    {
        $institutionId = (string) ($this->scheduleForm['institution_id'] ?? '');
        $academicYearId = (string) ($this->scheduleForm['academic_year_id'] ?? '');
        $selectedClassroomId = (string) ($this->scheduleForm['classroom_id'] ?? '');

        return Classroom::query()
            ->with(['institution', 'gradeLevel', 'major', 'academicYear'])
            ->when($institutionId !== '', fn (Builder $query) => $query->where('institution_id', $institutionId))
            ->when($academicYearId !== '', fn (Builder $query) => $query->where('academic_year_id', $academicYearId))
            ->where(function (Builder $query) use ($selectedClassroomId): void {
                $query->where('is_active', true);

                if ($selectedClassroomId !== '') {
                    $query->orWhere('id', $selectedClassroomId);
                }
            })
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    protected function subjectOptions(): Collection
    {
        $classroom = $this->selectedScheduleClassroom();
        $selectedSubjectId = (string) ($this->scheduleForm['academic_subject_id'] ?? '');

        if (! $classroom instanceof Classroom) {
            return collect();
        }

        return AcademicSubject::query()
            ->with(['gradeLevel', 'major'])
            ->where('institution_id', $classroom->institution_id)
            ->where(function (Builder $query) use ($classroom): void {
                $query->whereNull('grade_level_id');

                if ($classroom->grade_level_id !== null) {
                    $query->orWhere('grade_level_id', $classroom->grade_level_id);
                }
            })
            ->where(function (Builder $query) use ($classroom): void {
                $query->whereNull('major_id');

                if ($classroom->major_id !== null) {
                    $query->orWhere('major_id', $classroom->major_id);
                }
            })
            ->where(function (Builder $query) use ($selectedSubjectId): void {
                $query->where('is_active', true);

                if ($selectedSubjectId !== '') {
                    $query->orWhere('id', $selectedSubjectId);
                }
            })
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    protected function teacherOptions(): Collection
    {
        $classroom = $this->selectedScheduleClassroom();
        $institutionId = (string) (($classroom?->institution_id ?? null) ?: ($this->scheduleForm['institution_id'] ?? ''));
        $selectedTeacherId = (string) ($this->scheduleForm['teacher_id'] ?? '');

        if ($institutionId === '') {
            return collect();
        }

        return Teacher::query()
            ->where(function (Builder $query) use ($institutionId, $selectedTeacherId): void {
                $query->where('institution_id', $institutionId);

                if ($selectedTeacherId !== '') {
                    $query->orWhere('id', $selectedTeacherId);
                }
            })
            ->orderBy('full_name')
            ->get();
    }

    protected function selectedScheduleClassroom(): ?Classroom
    {
        $classroomId = (string) ($this->scheduleForm['classroom_id'] ?? '');

        if ($classroomId === '') {
            return null;
        }

        return Classroom::query()
            ->with(['institution', 'academicYear', 'gradeLevel', 'major', 'template'])
            ->find($classroomId);
    }

    protected function filteredClassroom(): ?Classroom
    {
        if ($this->classroomFilter === '') {
            return null;
        }

        return Classroom::query()
            ->with(['institution', 'academicYear', 'gradeLevel', 'major', 'template'])
            ->find($this->classroomFilter);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function scheduleRules(): array
    {
        return [
            'scheduleForm.institution_id' => ['required', Rule::exists(StaffInstitution::class, 'id')],
            'scheduleForm.academic_year_id' => ['required', Rule::exists(AcademicYear::class, 'id')],
            'scheduleForm.classroom_id' => [
                'required',
                Rule::exists(Classroom::class, 'id')
                    ->where(function ($query): void {
                        $query
                            ->where('institution_id', $this->scheduleForm['institution_id'] ?? null)
                            ->where('academic_year_id', $this->scheduleForm['academic_year_id'] ?? null);
                    }),
            ],
            'scheduleForm.academic_subject_id' => ['required', Rule::exists(AcademicSubject::class, 'id')],
            'scheduleForm.teacher_id' => [
                'nullable',
                Rule::exists(Teacher::class, 'id')
                    ->where(fn ($query) => $query->where('institution_id', $this->scheduleForm['institution_id'] ?? null)),
            ],
            'scheduleForm.day_of_week' => ['required', Rule::in(array_map('strval', array_keys(AcademicWeekday::options())))],
            'scheduleForm.start_time' => ['required', 'date_format:H:i'],
            'scheduleForm.end_time' => ['required', 'date_format:H:i', 'after:scheduleForm.start_time'],
            'scheduleForm.room' => ['nullable', 'string', 'max:255'],
            'scheduleForm.notes' => ['nullable', 'string', 'max:2000'],
            'scheduleForm.sort_order' => ['nullable', 'integer', 'min:0'],
            'scheduleForm.is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function scheduleValidationMessages(): array
    {
        return [
            'scheduleForm.end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function scheduleValidationAttributes(): array
    {
        return [
            'scheduleForm.institution_id' => 'instansi',
            'scheduleForm.academic_year_id' => 'tahun ajaran',
            'scheduleForm.classroom_id' => 'kelas tahun ajaran',
            'scheduleForm.academic_subject_id' => 'mata pelajaran',
            'scheduleForm.teacher_id' => 'guru pengajar',
            'scheduleForm.day_of_week' => 'hari',
            'scheduleForm.start_time' => 'jam mulai',
            'scheduleForm.end_time' => 'jam selesai',
            'scheduleForm.room' => 'ruang',
            'scheduleForm.notes' => 'catatan',
            'scheduleForm.sort_order' => 'urutan tampil',
            'scheduleForm.is_active' => 'status aktif',
        ];
    }

    protected function resolveSchedule(string $scheduleId): AcademicSchedule
    {
        return AcademicSchedule::query()
            ->with(['institution', 'academicYear', 'classroom.gradeLevel', 'classroom.major', 'subject', 'teacher'])
            ->findOrFail($scheduleId);
    }

    protected function fillScheduleFormFromRecord(AcademicSchedule $schedule): void
    {
        $this->scheduleForm = [
            'institution_id' => (string) $schedule->institution_id,
            'academic_year_id' => (string) $schedule->academic_year_id,
            'classroom_id' => (string) $schedule->classroom_id,
            'academic_subject_id' => (string) $schedule->academic_subject_id,
            'teacher_id' => (string) ($schedule->teacher_id ?? ''),
            'day_of_week' => (string) $schedule->day_of_week->value,
            'start_time' => substr((string) $schedule->start_time, 0, 5),
            'end_time' => substr((string) $schedule->end_time, 0, 5),
            'room' => (string) ($schedule->room ?? ''),
            'notes' => (string) ($schedule->notes ?? ''),
            'sort_order' => (int) $schedule->sort_order,
            'is_active' => (bool) $schedule->is_active,
        ];

        $service = app(AcademicScheduleManagementService::class);
        $this->modalScheduleLabel = $service->recordLabel($schedule);
        $this->modalScheduleMeta = $service->recordMeta($schedule);
    }

    protected function resetScheduleForm(): void
    {
        $this->scheduleForm = [
            'institution_id' => '',
            'academic_year_id' => (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? ''),
            'classroom_id' => '',
            'academic_subject_id' => '',
            'teacher_id' => '',
            'day_of_week' => (string) AcademicWeekday::Monday->value,
            'start_time' => '',
            'end_time' => '',
            'room' => '',
            'notes' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];

        $this->modalScheduleLabel = null;
        $this->modalScheduleMeta = '';
    }

    protected function tableLoadingTargets(): string
    {
        return 'search,institutionFilter,academicYearFilter,classroomFilter,teacherFilter,dayFilter,perPage,gotoPage,nextPage,previousPage,resetFilters';
    }

    protected function normalizedSearch(): string
    {
        return strtolower(trim($this->search));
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

    protected function lockScheduleContextDuringEdit(): void
    {
        if (blank($this->editingScheduleId)) {
            return;
        }

        $schedule = $this->resolveSchedule((string) $this->editingScheduleId);

        $this->scheduleForm['institution_id'] = (string) $schedule->institution_id;
        $this->scheduleForm['academic_year_id'] = (string) $schedule->academic_year_id;
        $this->scheduleForm['classroom_id'] = (string) $schedule->classroom_id;
    }
}
