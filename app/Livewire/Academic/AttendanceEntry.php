<?php

namespace App\Livewire\Academic;

use App\Enums\AcademicAttendanceScope;
use App\Enums\AcademicAttendanceStatus;
use App\Enums\PermissionName;
use App\Models\AcademicAttendance;
use App\Models\AcademicSchedule;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\StaffInstitution;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\AcademicAttendanceEntryService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

class AttendanceEntry extends Component
{
    #[Url(as: 'mode', except: 'students')]
    public string $entryMode = 'students';

    public string $attendanceDate = '';

    public string $institutionFilter = '';

    public string $academicYearFilter = '';

    public string $classroomFilter = '';

    public string $scheduleFilter = '';

    /**
     * @var array<string, string>
     */
    public array $statuses = [];

    /**
     * @var array<string, int|string>
     */
    public array $minutes = [];

    /**
     * @var array<string, string>
     */
    public array $notes = [];

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->attendanceDate = now()->format('Y-m-d');
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
        $this->entryMode = array_key_exists($this->entryMode, $this->tabs()) ? $this->entryMode : 'students';
    }

    public function render(): View
    {
        return view('livewire.academic.attendance-entry', [
            'tabs' => $this->tabs(),
            'statusOptions' => AcademicAttendanceStatus::cases(),
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'classrooms' => $this->classrooms(),
            'schedules' => $this->schedules(),
            'rows' => $this->rows(),
            'requiresClassroom' => $this->entryMode === 'students' && $this->classroomFilter === '',
            'requiresSchedule' => $this->entryMode === 'subjects' && $this->scheduleFilter === '',
        ]);
    }

    public function setMode(string $mode): void
    {
        if (! array_key_exists($mode, $this->tabs())) {
            return;
        }

        $this->entryMode = $mode;
        $this->resetEntryState();
    }

    public function updatingAcademicYearFilter(): void
    {
        $this->classroomFilter = '';
        $this->scheduleFilter = '';
        $this->resetEntryState();
    }

    public function updatingClassroomFilter(): void
    {
        $this->scheduleFilter = '';
        $this->resetEntryState();
    }

    public function updatingInstitutionFilter(): void
    {
        $this->classroomFilter = '';
        $this->scheduleFilter = '';
        $this->resetEntryState();
    }

    public function updatingAttendanceDate(): void
    {
        $this->scheduleFilter = '';
        $this->resetEntryState();
    }

    public function save(AcademicAttendanceEntryService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->validate([
            'entryMode' => ['required', Rule::in(array_keys($this->tabs()))],
            'attendanceDate' => ['required', 'date'],
            'institutionFilter' => ['nullable', 'uuid'],
            'academicYearFilter' => ['nullable', 'uuid'],
            'classroomFilter' => ['nullable', 'uuid'],
            'scheduleFilter' => ['nullable', 'uuid'],
        ]);

        $rows = $this->rows();

        if ($rows->isEmpty()) {
            $this->addError('attendanceDate', 'Pilih kelas, jadwal, atau data anggota yang akan dipresensi.');

            return;
        }

        $records = $rows
            ->map(fn (array $row): array => $this->recordFromRow($row))
            ->all();

        $saved = $service->recordMany($records, auth()->user());

        session()->flash('status', "Presensi tersimpan untuk {$saved} data.");
    }

    /**
     * @return array<string, string>
     */
    protected function tabs(): array
    {
        return [
            'students' => 'Harian Siswa',
            'staff' => 'Harian Guru & Staf',
            'subjects' => 'Mapel Guru',
        ];
    }

    protected function classrooms()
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

    protected function schedules()
    {
        return AcademicSchedule::query()
            ->with(['classroom', 'subject', 'teacher'])
            ->active()
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->when($this->classroomFilter !== '', fn (Builder $query) => $query->where('classroom_id', $this->classroomFilter))
            ->when($this->attendanceDate !== '', fn (Builder $query) => $query->where('day_of_week', $this->weekdayFromDate()))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function rows(): Collection
    {
        return match ($this->entryMode) {
            'staff' => $this->staffRows(),
            'subjects' => $this->subjectRows(),
            default => $this->studentRows(),
        };
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function studentRows(): Collection
    {
        if ($this->classroomFilter === '') {
            return collect();
        }

        return Student::query()
            ->with(['institution', 'academicYear', 'classroom', 'memberCard'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->where('classroom_id', $this->classroomFilter)
            ->orderBy('full_name')
            ->limit(120)
            ->get()
            ->map(fn (Student $student): array => $this->memberRow(
                key: 'student_'.$student->id,
                member: $student,
                scope: AcademicAttendanceScope::DailyStudent,
                name: $student->full_name,
                type: 'Siswa',
                context: $student->classroom?->name ?? '-',
                institutionId: $student->institution_id,
                academicYearId: $student->academic_year_id,
                classroomId: $student->classroom_id,
            ));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function staffRows(): Collection
    {
        $teachers = Teacher::query()
            ->with(['institution', 'memberCard'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->orderBy('full_name')
            ->limit(80)
            ->get()
            ->map(fn (Teacher $teacher): array => $this->memberRow(
                key: 'teacher_'.$teacher->id,
                member: $teacher,
                scope: AcademicAttendanceScope::DailyStaff,
                name: $teacher->full_name,
                type: 'Guru',
                context: $teacher->memberCard?->card_number ?? '-',
                institutionId: $teacher->institution_id,
                academicYearId: $this->academicYearFilter ?: null,
            ));

        $staff = StaffProfile::query()
            ->with(['institution', 'memberCard'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->orderBy('full_name')
            ->limit(80)
            ->get()
            ->map(fn (StaffProfile $profile): array => $this->memberRow(
                key: 'staff_'.$profile->id,
                member: $profile,
                scope: AcademicAttendanceScope::DailyStaff,
                name: $profile->full_name,
                type: 'Staf',
                context: $profile->memberCard?->card_number ?? '-',
                institutionId: $profile->institution_id,
                academicYearId: $this->academicYearFilter ?: null,
            ));

        return $teachers
            ->merge($staff)
            ->sortBy('name')
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function subjectRows(): Collection
    {
        if ($this->scheduleFilter === '') {
            return collect();
        }

        $schedule = AcademicSchedule::query()
            ->with(['institution', 'academicYear', 'classroom', 'subject', 'teacher.memberCard'])
            ->whereKey($this->scheduleFilter)
            ->first();

        if (! $schedule || ! $schedule->teacher) {
            return collect();
        }

        return collect([
            $this->memberRow(
                key: 'schedule_'.$schedule->id,
                member: $schedule->teacher,
                scope: AcademicAttendanceScope::SubjectTeacher,
                name: $schedule->teacher->full_name,
                type: 'Guru Mapel',
                context: ($schedule->subject?->name ?? '-').' · '.($schedule->classroom?->name ?? '-'),
                institutionId: $schedule->institution_id,
                academicYearId: $schedule->academic_year_id,
                classroomId: $schedule->classroom_id,
                subjectId: $schedule->academic_subject_id,
                scheduleId: $schedule->id,
                defaultMinutes: $schedule->durationMinutes(),
            ),
        ]);
    }

    protected function memberRow(
        string $key,
        Model $member,
        AcademicAttendanceScope $scope,
        string $name,
        string $type,
        string $context,
        ?string $institutionId,
        ?string $academicYearId,
        ?string $classroomId = null,
        ?string $subjectId = null,
        ?string $scheduleId = null,
        int $defaultMinutes = 0,
    ): array {
        $existing = $this->existingAttendance($member, $scope, $classroomId, $subjectId, $scheduleId);

        $this->statuses[$key] ??= $existing?->status->value ?? AcademicAttendanceStatus::Present->value;
        $this->minutes[$key] ??= $existing?->minutes ?? $defaultMinutes;
        $this->notes[$key] ??= $existing?->notes ?? '';

        return [
            'key' => $key,
            'name' => $name,
            'type' => $type,
            'context' => $context,
            'scope' => $scope,
            'attendable_type' => $member->getMorphClass(),
            'attendable_id' => $member->getKey(),
            'institution_id' => $institutionId,
            'academic_year_id' => $academicYearId,
            'classroom_id' => $classroomId,
            'academic_subject_id' => $subjectId,
            'academic_schedule_id' => $scheduleId,
            'existing' => (bool) $existing,
        ];
    }

    protected function existingAttendance(
        Model $member,
        AcademicAttendanceScope $scope,
        ?string $classroomId,
        ?string $subjectId,
        ?string $scheduleId,
    ): ?AcademicAttendance {
        return AcademicAttendance::query()
            ->where('scope', $scope->value)
            ->where('attendable_type', $member->getMorphClass())
            ->where('attendable_id', $member->getKey())
            ->whereDate('attendance_date', $this->attendanceDate)
            ->where('classroom_id', $classroomId)
            ->where('academic_subject_id', $subjectId)
            ->where('academic_schedule_id', $scheduleId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function recordFromRow(array $row): array
    {
        $key = $row['key'];
        $status = AcademicAttendanceStatus::tryFrom($this->statuses[$key] ?? '') ?? AcademicAttendanceStatus::Present;

        return [
            ...$row,
            'attendance_date' => $this->attendanceDate,
            'status' => $status,
            'minutes' => $this->entryMode === 'subjects' ? max(0, (int) ($this->minutes[$key] ?? 0)) : 0,
            'notes' => $this->notes[$key] ?? null,
        ];
    }

    protected function weekdayFromDate(): int
    {
        try {
            return Carbon::parse($this->attendanceDate)->dayOfWeekIso;
        } catch (\Throwable) {
            return now()->dayOfWeekIso;
        }
    }

    protected function resetEntryState(): void
    {
        $this->statuses = [];
        $this->minutes = [];
        $this->notes = [];
    }
}
