<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicPeriod;
use App\Models\Classroom;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\AcademicPlanningService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class TeachingAssignmentIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $periodFilter = '';

    public string $classroomFilter = '';

    public string $search = '';

    public array $teacherForm = [];

    public bool $canManage = false;

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->initializePerPage();
        $this->canManage = Gate::allows(PermissionName::AcademicManage->value);
        $this->periodFilter = (string) (AcademicPeriod::query()->where('is_active', true)->orderByDesc('start_date')->value('id') ?? '');
        $this->resetTeacherForm();
    }

    public function render(): View
    {
        $query = TeachingAssignment::query()
            ->with(['academicPeriod.curriculum', 'classroom.gradeLevel', 'classroom.major', 'subject', 'teachers.teacher'])
            ->when($this->periodFilter !== '', fn (Builder $query) => $query->where('academic_period_id', $this->periodFilter))
            ->when($this->classroomFilter !== '', fn (Builder $query) => $query->where('classroom_id', $this->classroomFilter))
            ->when($this->normalizedSearch() !== '', function (Builder $query): void {
                $like = '%'.$this->normalizedSearch().'%';

                $query->where(function (Builder $query) use ($like): void {
                    $query
                        ->whereHas('subject', fn (Builder $query) => $query->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(code) LIKE ?', [$like]))
                        ->orWhereHas('classroom', fn (Builder $query) => $query->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(code) LIKE ?', [$like]))
                        ->orWhereHas('teachers.teacher', fn (Builder $query) => $query->whereRaw('LOWER(full_name) LIKE ?', [$like]));
                });
            })
            ->orderBy('classroom_id')
            ->orderBy('subject_id');

        return view('livewire.academic.teaching-assignment-index', [
            'assignments' => $query->paginate($this->perPage),
            'periods' => AcademicPeriod::query()->with(['institution', 'academicYear', 'academicTerm', 'curriculum'])->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'classrooms' => Classroom::query()->with(['gradeLevel', 'major'])->orderBy('sort_order')->orderBy('name')->get(),
            'teachers' => Teacher::query()->orderBy('full_name')->get(),
        ]);
    }

    public function assignTeacher(AcademicPlanningService $planning): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $validated = $this->validate([
            'teacherForm.teaching_assignment_id' => ['required', 'uuid', 'exists:teaching_assignments,id'],
            'teacherForm.teacher_id' => ['required', 'uuid', 'exists:teachers,id'],
            'teacherForm.role' => ['required', 'in:LEAD,CO_TEACHER,ASSISTANT,SUBSTITUTE'],
            'teacherForm.start_date' => ['required', 'date'],
            'teacherForm.weekly_jp_share' => ['nullable', 'integer', 'min:1', 'max:60'],
        ], [], [
            'teacherForm.teaching_assignment_id' => 'assignment',
            'teacherForm.teacher_id' => 'guru',
            'teacherForm.role' => 'peran',
            'teacherForm.start_date' => 'tanggal mulai',
        ])['teacherForm'];

        $planning->assignTeachingTeacher(
            assignment: TeachingAssignment::query()->findOrFail($validated['teaching_assignment_id']),
            teacherId: $validated['teacher_id'],
            role: $validated['role'],
            startDate: $validated['start_date'],
            weeklyJpShare: filled($validated['weekly_jp_share'] ?? null) ? (int) $validated['weekly_jp_share'] : null,
        );

        $this->flashSuccess('Penugasan guru berhasil disimpan. Jika LEAD diganti, riwayat lama sudah ditutup.');
        $this->resetTeacherForm();
    }

    public function selectAssignment(string $assignmentId): void
    {
        $this->teacherForm['teaching_assignment_id'] = $assignmentId;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPeriodFilter(): void
    {
        $this->resetPage();
    }

    public function updatingClassroomFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->periodFilter = '';
        $this->classroomFilter = '';
        $this->search = '';
        $this->resetPage();
    }

    protected function resetTeacherForm(): void
    {
        $this->teacherForm = [
            'teaching_assignment_id' => '',
            'teacher_id' => '',
            'role' => 'LEAD',
            'start_date' => now()->toDateString(),
            'weekly_jp_share' => '',
        ];
    }

    protected function normalizedSearch(): string
    {
        return str($this->search)->lower()->squish()->toString();
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }
}
