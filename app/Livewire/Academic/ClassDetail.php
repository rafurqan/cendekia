<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Models\Classroom;
use App\Models\Teacher;
use App\Services\AcademicPlanningService;
use App\Services\RecordAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ClassDetail extends Component
{
    public string $classroomId = '';

    public string $tab = 'students';

    public array $homeroomForm = [];

    public bool $canManage = false;

    public string $bannerMessage = '';

    public function mount(string $classroomId): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->classroomId = $classroomId;
        $classroom = $this->classroom();
        $access = app(RecordAccessService::class);

        abort_unless($access->canViewClassroom(Auth::user(), $classroom), 403);

        $this->canManage = Gate::allows(PermissionName::AcademicManage->value)
            && $access->canManageClassroom(Auth::user(), $classroom);
        $this->resetHomeroomForm();
    }

    public function render(): View
    {
        return view('livewire.academic.class-detail', [
            'classroom' => $this->classroom(),
            'teachers' => Teacher::query()->where('institution_id', $this->classroom()->institution_id)->orderBy('full_name')->get(),
        ]);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['students', 'teachers', 'schedule'], true)) {
            $this->tab = $tab;
        }
    }

    public function saveHomeroom(AcademicPlanningService $planning): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);
        abort_unless(app(RecordAccessService::class)->canManageClassroom(Auth::user(), $this->classroom()), 403);

        $validated = $this->validate([
            'homeroomForm.teacher_id' => ['required', 'uuid', 'exists:teachers,id'],
            'homeroomForm.role' => ['required', 'in:PRIMARY,CO_HOMEROOM'],
            'homeroomForm.start_date' => ['required', 'date'],
            'homeroomForm.notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'homeroomForm.teacher_id' => 'guru',
            'homeroomForm.role' => 'peran wali',
            'homeroomForm.start_date' => 'tanggal mulai',
        ])['homeroomForm'];

        $planning->assignHomeroom(
            classroom: $this->classroom(),
            teacherId: $validated['teacher_id'],
            role: $validated['role'],
            startDate: $validated['start_date'],
            notes: $validated['notes'] ?: null,
        );

        $this->bannerMessage = 'Wali kelas berhasil disimpan dengan riwayat append-only.';
        $this->resetHomeroomForm();
    }

    protected function classroom(): Classroom
    {
        return Classroom::query()
            ->with([
                'institution',
                'academicYear',
                'academicPeriod.curriculum',
                'gradeLevel',
                'major',
                'room',
                'students',
                'homeroomAssignments.teacher',
                'teachingAssignments.subject',
                'teachingAssignments.teachers.teacher',
                'scheduleEntries.timeSlot',
                'scheduleEntries.room',
                'scheduleEntries.teachingAssignment.subject',
                'scheduleEntries.teachingAssignment.teachers.teacher',
            ])
            ->findOrFail($this->classroomId);
    }

    protected function resetHomeroomForm(): void
    {
        $this->homeroomForm = [
            'teacher_id' => '',
            'role' => 'PRIMARY',
            'start_date' => now()->toDateString(),
            'notes' => '',
        ];
    }
}
