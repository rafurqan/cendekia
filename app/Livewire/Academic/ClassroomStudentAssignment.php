<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Enums\UserStatus;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\Classroom;
use App\Models\Student;
use App\Services\ClassroomStudentAssignmentService;
use App\Services\RecordAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class ClassroomStudentAssignment extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $classroomId = '';

    public string $search = '';

    public string $statusFilter = UserStatus::Active->value;

    public array $selectedStudentIds = [];

    public string $assignmentStartedAt = '';

    public string $assignmentEndedAt = '';

    public string $assignmentNotes = '';

    public bool $canManage = false;

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public bool $showRemoveModal = false;

    public ?string $removeStudentId = null;

    public ?string $removeStudentLabel = null;

    public string $removeEndedAt = '';

    public string $removeNotes = '';

    public function mount(string $classroomId): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->classroomId = $classroomId;
        $this->initializePerPage();

        $classroom = $this->classroom();
        $access = app(RecordAccessService::class);

        abort_unless($access->canViewClassroom(Auth::user(), $classroom), 403);

        $this->canManage = Gate::allows(PermissionName::AcademicManage->value)
            && $access->canManageClassroom(Auth::user(), $classroom);

        $this->assignmentStartedAt = $classroom->academicYear?->start_date?->format('Y-m-d') ?? now()->toDateString();
        $this->assignmentEndedAt = $classroom->academicYear?->end_date?->format('Y-m-d') ?? '';
        $this->assignmentNotes = 'Penempatan dari halaman kelas tahun ajaran.';
        $this->removeEndedAt = now()->toDateString();
    }

    public function render(): View
    {
        $classroom = $this->classroom();
        $candidateQuery = $this->candidateQuery($classroom);
        $candidateCount = (clone $candidateQuery)->count();
        $assignedStudents = $this->assignedStudents($classroom);

        return view('livewire.academic.classroom-student-assignment', [
            'classroom' => $classroom,
            'assignedStudents' => $assignedStudents,
            'candidateStudents' => $candidateQuery->paginate($this->perPage),
            'statusOptions' => $this->statusOptions(),
            'stats' => [
                'assigned' => $assignedStudents->count(),
                'candidates' => $candidateCount,
                'selected' => count($this->selectedStudentIds),
            ],
            'tableLoadingTargets' => $this->tableLoadingTargets(),
        ]);
    }

    public function assignSelected(ClassroomStudentAssignmentService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $classroom = $this->classroom();
        abort_unless(app(RecordAccessService::class)->canManageClassroom(Auth::user(), $classroom), 403);

        $validated = $this->validate(
            $this->assignmentRules($classroom),
            [],
            $this->assignmentValidationAttributes(),
        );

        $count = $service->assignStudents(
            classroom: $classroom,
            studentIds: $validated['selectedStudentIds'],
            startedAt: $validated['assignmentStartedAt'],
            endedAt: $validated['assignmentEndedAt'] ?: null,
            notes: $validated['assignmentNotes'] ?: null,
        );

        $this->selectedStudentIds = [];
        $this->flashSuccess(number_format($count, 0, ',', '.').' siswa berhasil ditempatkan ke kelas ini.');
        $this->resetPage();
    }

    public function confirmRemoveStudent(string $studentId): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);
        abort_unless(app(RecordAccessService::class)->canManageClassroom(Auth::user(), $this->classroom()), 403);

        $student = Student::query()
            ->whereKey($studentId)
            ->where('classroom_id', $this->classroomId)
            ->firstOrFail();

        $this->removeStudentId = $student->id;
        $this->removeStudentLabel = $student->full_name;
        $this->removeEndedAt = now()->toDateString();
        $this->removeNotes = 'Dikeluarkan dari kelas lewat halaman penempatan siswa.';
        $this->showRemoveModal = true;
        $this->resetErrorBag('removeStudent');
    }

    public function cancelRemoveStudent(): void
    {
        $this->showRemoveModal = false;
        $this->removeStudentId = null;
        $this->removeStudentLabel = null;
        $this->removeEndedAt = now()->toDateString();
        $this->removeNotes = '';
        $this->resetErrorBag('removeStudent');
    }

    public function removeStudent(ClassroomStudentAssignmentService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);
        abort_unless(app(RecordAccessService::class)->canManageClassroom(Auth::user(), $this->classroom()), 403);

        if (blank($this->removeStudentId)) {
            return;
        }

        $validated = $this->validate([
            'removeEndedAt' => ['required', 'date'],
            'removeNotes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'removeEndedAt' => 'tanggal keluar',
            'removeNotes' => 'catatan keluar',
        ]);

        try {
            $service->removeStudent(
                classroom: $this->classroom(),
                studentId: (string) $this->removeStudentId,
                endedAt: $validated['removeEndedAt'],
                notes: $validated['removeNotes'] ?: null,
            );
        } catch (ValidationException $exception) {
            $this->addError('removeStudent', $this->firstValidationMessage($exception, 'Siswa tidak dapat dikeluarkan dari kelas ini.'));
            $this->flashError($this->firstValidationMessage($exception, 'Siswa tidak dapat dikeluarkan dari kelas ini.'));

            return;
        }

        $this->cancelRemoveStudent();
        $this->flashSuccess('Siswa berhasil dikeluarkan dari kelas ini.');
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

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    protected function classroom(): Classroom
    {
        return Classroom::query()
            ->with(['institution', 'academicYear', 'gradeLevel', 'major', 'template'])
            ->findOrFail($this->classroomId);
    }

    /**
     * @return Collection<int, Student>
     */
    protected function assignedStudents(Classroom $classroom): Collection
    {
        return Student::query()
            ->with(['classroomAssignments' => function ($query) use ($classroom): void {
                $query
                    ->where('academic_year_id', $classroom->academic_year_id)
                    ->where('classroom_id', $classroom->id)
                    ->orderByDesc('is_active')
                    ->orderByDesc('started_at');
            }])
            ->where('academic_year_id', $classroom->academic_year_id)
            ->where('classroom_id', $classroom->id)
            ->orderBy('full_name')
            ->get();
    }

    protected function candidateQuery(Classroom $classroom): Builder
    {
        return Student::query()
            ->with(['academicYear', 'classroom', 'gradeLevel', 'major'])
            ->where('institution_id', $classroom->institution_id)
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->where(function (Builder $query) use ($classroom): void {
                $query
                    ->whereNull('academic_year_id')
                    ->orWhere('academic_year_id', '!=', $classroom->academic_year_id)
                    ->orWhereNull('classroom_id')
                    ->orWhere('classroom_id', '!=', $classroom->id);
            })
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $searchQuery): void {
                    $searchQuery
                        ->where('full_name', 'like', '%'.$this->search.'%')
                        ->orWhere('nis', 'like', '%'.$this->search.'%')
                        ->orWhere('nisn', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('full_name');
    }

    /**
     * @return array<string, string>
     */
    protected function statusOptions(): array
    {
        return [
            '' => 'Semua status',
            UserStatus::Active->value => 'Aktif',
            UserStatus::Inactive->value => 'Tidak aktif',
            UserStatus::Suspended->value => 'Ditangguhkan',
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function assignmentRules(Classroom $classroom): array
    {
        return [
            'selectedStudentIds' => ['required', 'array', 'min:1'],
            'selectedStudentIds.*' => [
                'string',
                Rule::exists(Student::class, 'id')
                    ->where(fn ($query) => $query->where('institution_id', $classroom->institution_id)),
            ],
            'assignmentStartedAt' => ['required', 'date'],
            'assignmentEndedAt' => ['nullable', 'date', 'after_or_equal:assignmentStartedAt'],
            'assignmentNotes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function assignmentValidationAttributes(): array
    {
        return [
            'selectedStudentIds' => 'siswa',
            'selectedStudentIds.*' => 'siswa',
            'assignmentStartedAt' => 'tanggal mulai',
            'assignmentEndedAt' => 'tanggal selesai',
            'assignmentNotes' => 'catatan',
        ];
    }

    protected function tableLoadingTargets(): string
    {
        return 'search,statusFilter,perPage,gotoPage,nextPage,previousPage';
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
}
