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
use App\Services\AcademicPlanningService;
use App\Services\AcademicScheduleManagementService;
use App\Support\Academic\LessonTimeCalculator;
use App\Support\MasterData\MasterDataSelectOptions;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    public bool $showScheduleConfigModal = false;

    public array $scheduleConfigForm = [];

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
        $this->resetScheduleConfigForm();

        if ($this->openCreateForm && $this->canManage) {
            $this->openCreateScheduleModal();
            $this->openCreateForm = false;
        }
    }

    public function render(): View
    {
        $query = $this->scheduleQuery();

        return view('livewire.academic.schedule-index', [
            'canManage' => $this->canManage,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'classrooms' => $this->classrooms(),
            'teachers' => $this->teachers(),
            'dayOptions' => AcademicWeekday::options(),
            'stats' => $this->scheduleStats($query),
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
            'selectedScheduleInstitution' => $this->selectedScheduleInstitution(),
            'scheduleContextInstitution' => $this->scheduleContextInstitution(),
            'slotOptions' => $this->slotOptions(),
            'jpCountOptions' => $this->jpCountOptions(),
            'schedulePreviewTimeRange' => $this->schedulePreviewTimeRange(),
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
        $this->syncScheduleTimesFromJpConfig();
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
        $this->syncScheduleTimesFromJpConfig();
    }

    public function updatedScheduleFormStartSlotNumber(): void
    {
        $this->syncScheduleTimesFromJpConfig();
    }

    public function updatedScheduleFormJpCount(): void
    {
        $this->syncScheduleTimesFromJpConfig();
    }

    public function openScheduleConfigModal(?string $institutionId = null): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $institution = filled($institutionId)
            ? StaffInstitution::query()->find($institutionId)
            : $this->scheduleContextInstitution();

        $institution ??= StaffInstitution::query()->active()->orderBy('sort_order')->first();

        if ($institution instanceof StaffInstitution) {
            $this->fillScheduleConfigFormFromInstitution($institution);
        }

        $this->showScheduleConfigModal = true;
        $this->resetErrorBag();
    }

    public function updatedScheduleConfigFormInstitutionId(): void
    {
        $institution = StaffInstitution::query()->find((string) ($this->scheduleConfigForm['institution_id'] ?? ''));

        if ($institution instanceof StaffInstitution) {
            $this->fillScheduleConfigFormFromInstitution($institution);
        }
    }

    public function closeScheduleConfigModal(): void
    {
        $this->showScheduleConfigModal = false;
        $this->resetScheduleConfigForm();
        $this->resetErrorBag();
    }

    public function saveScheduleConfig(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $validated = $this->validate([
            'scheduleConfigForm.institution_id' => ['required', Rule::exists(StaffInstitution::class, 'id')],
            'scheduleConfigForm.lesson_start_time' => ['required', 'date_format:H:i'],
            'scheduleConfigForm.jp_duration_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'scheduleConfigForm.jp_per_day_max' => ['required', 'integer', 'min:1', 'max:24'],
            'scheduleConfigForm.breaks' => ['array', 'max:2'],
            'scheduleConfigForm.breaks.*.start_time' => ['nullable', 'date_format:H:i'],
            'scheduleConfigForm.breaks.*.end_time' => ['nullable', 'date_format:H:i'],
        ], [], [
            'scheduleConfigForm.institution_id' => 'instansi',
            'scheduleConfigForm.lesson_start_time' => 'jam mulai pelajaran',
            'scheduleConfigForm.jp_duration_minutes' => 'durasi 1 JP',
            'scheduleConfigForm.jp_per_day_max' => 'maksimal JP harian',
            'scheduleConfigForm.breaks.*.start_time' => 'jam mulai istirahat',
            'scheduleConfigForm.breaks.*.end_time' => 'jam selesai istirahat',
        ])['scheduleConfigForm'];
        $breaks = $this->normalizedScheduleBreaks();

        StaffInstitution::query()
            ->whereKey($validated['institution_id'])
            ->update([
                'lesson_start_time' => $validated['lesson_start_time'],
                'lesson_breaks' => $breaks,
                'jp_duration_minutes' => (int) $validated['jp_duration_minutes'],
                'jp_per_day_max' => (int) $validated['jp_per_day_max'],
            ]);

        $this->syncScheduleTimesFromJpConfig();
        $this->closeScheduleConfigModal();
        $this->flashSuccess('Konfigurasi jam pelajaran instansi berhasil diperbarui.');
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

        $this->syncScheduleTimesFromJpConfig();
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
        $this->syncScheduleTimesFromJpConfig();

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

    public function breakSummary(?StaffInstitution $institution): string
    {
        if (! $institution instanceof StaffInstitution) {
            return 'Tanpa istirahat';
        }

        $summary = app(LessonTimeCalculator::class)
            ->breaks($institution)
            ->map(fn (array $break): string => $break['start']->format('H:i').' - '.$break['end']->format('H:i'))
            ->implode(', ');

        return $summary === '' ? 'Tanpa istirahat' : $summary;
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
     * @return array{total: int, active: int, classrooms: int, teachers: int, days: int, weekly_minutes: int}
     */
    protected function scheduleStats(Builder $query): array
    {
        return [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->where('is_active', true)->count(),
            'classrooms' => (clone $query)->whereNotNull('classroom_id')->distinct('classroom_id')->count('classroom_id'),
            'teachers' => (clone $query)->whereNotNull('teacher_id')->distinct('teacher_id')->count('teacher_id'),
            'days' => (clone $query)->distinct('day_of_week')->count('day_of_week'),
            'weekly_minutes' => $this->scheduleWeeklyMinutes((clone $query)->where('is_active', true)),
        ];
    }

    protected function scheduleWeeklyMinutes(Builder $query): int
    {
        $expression = match (DB::connection()->getDriverName()) {
            'pgsql' => 'COALESCE(SUM(EXTRACT(EPOCH FROM (end_time::time - start_time::time)) / 60), 0)',
            'mysql', 'mariadb' => 'COALESCE(SUM(TIMESTAMPDIFF(MINUTE, start_time, end_time)), 0)',
            'sqlite' => "COALESCE(SUM((strftime('%s', end_time) - strftime('%s', start_time)) / 60), 0)",
            default => '0',
        };

        return (int) round((float) $query->selectRaw($expression.' as aggregate')->value('aggregate'));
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

        return app(AcademicPlanningService::class)->subjectOptionsForClassroom($classroom, $selectedSubjectId);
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

    protected function selectedScheduleInstitution(): ?StaffInstitution
    {
        $classroom = $this->selectedScheduleClassroom();

        if ($classroom instanceof Classroom) {
            return $classroom->institution;
        }

        $institutionId = (string) ($this->scheduleForm['institution_id'] ?? '');

        return $institutionId === ''
            ? null
            : StaffInstitution::query()->find($institutionId);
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

    protected function scheduleContextInstitution(): ?StaffInstitution
    {
        $classroom = $this->filteredClassroom();

        if ($classroom instanceof Classroom) {
            return $classroom->institution;
        }

        if ($this->institutionFilter === '') {
            return null;
        }

        return StaffInstitution::query()->find($this->institutionFilter);
    }

    protected function slotOptions(): Collection
    {
        $institution = $this->selectedScheduleInstitution();

        if (! $institution instanceof StaffInstitution) {
            return collect();
        }

        $calculator = app(LessonTimeCalculator::class);

        return collect(range(1, $this->maxJpPerDay($institution)))
            ->map(function (int $slotNumber) use ($calculator, $institution): array {
                $slot = $calculator->formattedRange($institution, $slotNumber, 1);

                return [
                    'value' => $slotNumber,
                    'label' => 'JP '.$slotNumber.' · '.$slot['start_time'].' - '.$slot['end_time'],
                ];
            });
    }

    protected function jpCountOptions(): Collection
    {
        $institution = $this->selectedScheduleInstitution();

        if (! $institution instanceof StaffInstitution) {
            return collect();
        }

        $startSlot = max(1, (int) ($this->scheduleForm['start_slot_number'] ?? 1));
        $maxCount = max(1, $this->maxJpPerDay($institution) - $startSlot + 1);
        $duration = app(LessonTimeCalculator::class)->jpDuration($institution);

        return collect(range(1, $maxCount))
            ->map(fn (int $jpCount): array => [
                'value' => $jpCount,
                'label' => $jpCount.' JP · '.number_format($jpCount * $duration, 0, ',', '.').' menit',
            ]);
    }

    protected function schedulePreviewTimeRange(): string
    {
        $institution = $this->selectedScheduleInstitution();

        if (! $institution instanceof StaffInstitution) {
            return '';
        }

        $times = $this->computedScheduleTimes($institution);

        return $times['start_time'].' - '.$times['end_time'];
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
            'scheduleForm.start_slot_number' => ['required', 'integer', 'min:1', 'max:24'],
            'scheduleForm.jp_count' => ['required', 'integer', 'min:1', 'max:24'],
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
            'scheduleForm.start_slot_number' => 'mulai JP ke',
            'scheduleForm.jp_count' => 'jumlah JP',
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
        $slotMeta = $this->slotMetaFromSchedule($schedule);

        $this->scheduleForm = [
            'institution_id' => (string) $schedule->institution_id,
            'academic_year_id' => (string) $schedule->academic_year_id,
            'classroom_id' => (string) $schedule->classroom_id,
            'academic_subject_id' => (string) $schedule->academic_subject_id,
            'teacher_id' => (string) ($schedule->teacher_id ?? ''),
            'day_of_week' => (string) $schedule->day_of_week->value,
            'start_slot_number' => $slotMeta['start_slot_number'],
            'jp_count' => $slotMeta['jp_count'],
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
            'start_slot_number' => 1,
            'jp_count' => 1,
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

    protected function resetScheduleConfigForm(): void
    {
        $this->scheduleConfigForm = [
            'institution_id' => '',
            'lesson_start_time' => '07:00',
            'breaks' => $this->emptyBreakRows(),
            'jp_duration_minutes' => 45,
            'jp_per_day_max' => 10,
        ];
    }

    protected function fillScheduleConfigFormFromInstitution(StaffInstitution $institution): void
    {
        $breaks = collect($institution->lesson_breaks ?? [])
            ->take(2)
            ->map(fn (array $break): array => [
                'start_time' => substr((string) ($break['start_time'] ?? ''), 0, 5),
                'end_time' => substr((string) ($break['end_time'] ?? ''), 0, 5),
            ]);

        $this->scheduleConfigForm = [
            'institution_id' => (string) $institution->id,
            'lesson_start_time' => substr((string) ($institution->lesson_start_time ?? '07:00'), 0, 5),
            'breaks' => $breaks->pad(2, ['start_time' => '', 'end_time' => ''])->values()->all(),
            'jp_duration_minutes' => (int) ($institution->jp_duration_minutes ?? 45),
            'jp_per_day_max' => (int) ($institution->jp_per_day_max ?? 10),
        ];
    }

    /**
     * @return array<int, array{start_time: string, end_time: string}>
     */
    protected function normalizedScheduleBreaks(): array
    {
        $rows = collect($this->scheduleConfigForm['breaks'] ?? [])
            ->take(2)
            ->values();
        $breaks = [];

        foreach ($rows as $index => $row) {
            $start = (string) ($row['start_time'] ?? '');
            $end = (string) ($row['end_time'] ?? '');

            if ($start === '' && $end === '') {
                continue;
            }

            if ($start === '' || $end === '') {
                throw ValidationException::withMessages([
                    "scheduleConfigForm.breaks.{$index}.start_time" => 'Jam mulai dan jam selesai istirahat harus diisi lengkap.',
                ]);
            }

            $startTime = $this->timeValue($start);
            $endTime = $this->timeValue($end);

            if ($endTime->lessThanOrEqualTo($startTime)) {
                throw ValidationException::withMessages([
                    "scheduleConfigForm.breaks.{$index}.end_time" => 'Jam selesai istirahat harus lebih besar dari jam mulai.',
                ]);
            }

            $breaks[] = [
                'start_time' => $startTime->format('H:i'),
                'end_time' => $endTime->format('H:i'),
            ];
        }

        $sorted = collect($breaks)->sortBy('start_time')->values();
        $previousEnd = null;

        foreach ($sorted as $index => $break) {
            if ($previousEnd !== null && $break['start_time'] < $previousEnd) {
                throw ValidationException::withMessages([
                    "scheduleConfigForm.breaks.{$index}.start_time" => 'Jam istirahat tidak boleh saling tumpang tindih.',
                ]);
            }

            $previousEnd = $break['end_time'];
        }

        return $sorted->all();
    }

    /**
     * @return array<int, array{start_time: string, end_time: string}>
     */
    protected function emptyBreakRows(): array
    {
        return [
            ['start_time' => '', 'end_time' => ''],
            ['start_time' => '', 'end_time' => ''],
        ];
    }

    protected function syncScheduleTimesFromJpConfig(): void
    {
        $institution = $this->selectedScheduleInstitution();

        if (! $institution instanceof StaffInstitution) {
            $this->scheduleForm['start_time'] = '';
            $this->scheduleForm['end_time'] = '';

            return;
        }

        $maxJp = $this->maxJpPerDay($institution);
        $this->scheduleForm['start_slot_number'] = min(
            max(1, (int) ($this->scheduleForm['start_slot_number'] ?? 1)),
            $maxJp,
        );
        $this->scheduleForm['jp_count'] = min(
            max(1, (int) ($this->scheduleForm['jp_count'] ?? 1)),
            $maxJp - (int) $this->scheduleForm['start_slot_number'] + 1,
        );

        $times = $this->computedScheduleTimes($institution);
        $this->scheduleForm['start_time'] = $times['start_time'];
        $this->scheduleForm['end_time'] = $times['end_time'];
    }

    /**
     * @return array{start_time: string, end_time: string}
     */
    protected function computedScheduleTimes(StaffInstitution $institution): array
    {
        return app(LessonTimeCalculator::class)->formattedRange(
            $institution,
            max(1, (int) ($this->scheduleForm['start_slot_number'] ?? 1)),
            max(1, (int) ($this->scheduleForm['jp_count'] ?? 1)),
        );
    }

    /**
     * @return array{start_slot_number: int, jp_count: int}
     */
    protected function slotMetaFromSchedule(AcademicSchedule $schedule): array
    {
        if ($schedule->start_slot_number !== null && $schedule->jp_count !== null) {
            return [
                'start_slot_number' => max(1, (int) $schedule->start_slot_number),
                'jp_count' => max(1, (int) $schedule->jp_count),
            ];
        }

        $institution = $schedule->institution;
        $duration = $institution instanceof StaffInstitution ? $this->jpDuration($institution) : 45;
        $lessonStart = $institution instanceof StaffInstitution ? app(LessonTimeCalculator::class)->lessonStartTime($institution) : CarbonImmutable::createFromTime(7);
        $scheduleStart = $this->timeValue((string) $schedule->start_time);
        $offset = max(0, $lessonStart->diffInMinutes($scheduleStart, false));
        $scheduleDuration = max(1, $schedule->durationMinutes());

        return [
            'start_slot_number' => ((int) floor($offset / $duration)) + 1,
            'jp_count' => max(1, (int) ceil($scheduleDuration / $duration)),
        ];
    }

    protected function timeValue(string $time): CarbonImmutable
    {
        return app(LessonTimeCalculator::class)->timeValue($time) ?: CarbonImmutable::createFromTime(7);
    }

    protected function jpDuration(StaffInstitution $institution): int
    {
        return app(LessonTimeCalculator::class)->jpDuration($institution);
    }

    protected function maxJpPerDay(StaffInstitution $institution): int
    {
        return app(LessonTimeCalculator::class)->maxJpPerDay($institution);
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
