<?php

namespace App\Livewire\Academic;

use App\Enums\AcademicAttendanceScope;
use App\Enums\AcademicAttendanceStatus;
use App\Enums\PermissionName;
use App\Models\AcademicAttendance;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\StaffInstitution;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class AttendanceIndex extends Component
{
    public string $type = 'students';

    public string $activeTab = 'students';

    public string $month = '';

    public string $year = '';

    public string $institutionFilter = '';

    public string $academicYearFilter = '';

    public string $classroomFilter = '';

    public function mount(?string $type = null): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $this->month = now()->format('m');
        $this->year = now()->format('Y');
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');

        $requestedTab = $type ?? $this->type;
        $this->activeTab = array_key_exists($requestedTab, $this->tabs()) ? $requestedTab : 'students';
        $this->type = $this->activeTab;
    }

    public function render(): View
    {
        return view('livewire.academic.attendance-index', [
            'tabs' => $this->tabs(),
            'activeLabel' => $this->tabs()[$this->activeTab],
            'activeDescription' => $this->activeDescription(),
            'monthOptions' => $this->monthOptions(),
            'yearOptions' => $this->yearOptions(),
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'classrooms' => $this->classrooms(),
            'statusColumns' => AcademicAttendanceStatus::cases(),
            'stats' => $this->statsForActiveTab(),
            'studentRows' => $this->activeTab === 'students' ? $this->studentRows() : [],
            'staffRows' => $this->activeTab === 'staff' ? $this->staffRows() : [],
            'subjectTeacherRows' => $this->activeTab === 'subjects' ? $this->subjectTeacherRows() : [],
        ]);
    }

    public function updatingAcademicYearFilter(): void
    {
        $this->classroomFilter = '';
    }

    public function updatingInstitutionFilter(): void
    {
        $this->classroomFilter = '';
    }

    /**
     * @return array<string, string>
     */
    protected function tabs(): array
    {
        return [
            'students' => 'Rekap Siswa',
            'staff' => 'Rekap Guru & Staf',
            'subjects' => 'Rekap Guru Mapel',
        ];
    }

    protected function activeDescription(): string
    {
        return match ($this->activeTab) {
            'subjects' => 'Rekap sesi mengajar dan durasi per guru mata pelajaran.',
            'staff' => 'Rekap presensi harian guru dan staf untuk periode terpilih.',
            default => 'Rekap presensi harian siswa per kelas dan periode.',
        };
    }

    /**
     * @return array<string, string>
     */
    protected function monthOptions(): array
    {
        return collect(range(1, 12))
            ->mapWithKeys(fn (int $month): array => [
                str_pad((string) $month, 2, '0', STR_PAD_LEFT) => Carbon::create((int) $this->year, $month, 1)->translatedFormat('F'),
            ])
            ->all();
    }

    /**
     * @return array<int, int>
     */
    protected function yearOptions(): array
    {
        $currentYear = (int) now()->format('Y');

        return range($currentYear - 1, $currentYear + 1);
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

    /**
     * @return array{total: int, present: int, late: int, absent: int, minutes: int}
     */
    protected function statsForActiveTab(): array
    {
        $scope = $this->scopeForActiveTab();
        $query = $this->attendanceQuery($scope);

        return [
            'total' => (clone $query)->count(),
            'present' => (clone $query)->where('status', AcademicAttendanceStatus::Present->value)->count(),
            'late' => (clone $query)->where('status', AcademicAttendanceStatus::Late->value)->count(),
            'absent' => (clone $query)->where('status', AcademicAttendanceStatus::Absent->value)->count(),
            'minutes' => (int) (clone $query)->sum('minutes'),
        ];
    }

    protected function scopeForActiveTab(): AcademicAttendanceScope
    {
        return match ($this->activeTab) {
            'staff' => AcademicAttendanceScope::DailyStaff,
            'subjects' => AcademicAttendanceScope::SubjectTeacher,
            default => AcademicAttendanceScope::DailyStudent,
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function studentRows(): array
    {
        return Student::query()
            ->with(['institution', 'academicYear', 'classroom', 'memberCard'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->when($this->classroomFilter !== '', fn (Builder $query) => $query->where('classroom_id', $this->classroomFilter))
            ->orderBy('full_name')
            ->limit(50)
            ->get()
            ->map(fn (Student $student): array => [
                'name' => $student->full_name,
                'institution' => $student->institution?->name ?? '-',
                'card_number' => $student->memberCard?->card_number ?? '-',
                'classroom' => $student->classroom?->name ?? '-',
                'counts' => $this->statusCountsFor($student, AcademicAttendanceScope::DailyStudent),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function staffRows(): array
    {
        $teachers = Teacher::query()
            ->with(['institution', 'memberCard'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->orderBy('full_name')
            ->limit(30)
            ->get()
            ->map(fn (Teacher $teacher): array => [
                'type' => 'Guru',
                'name' => $teacher->full_name,
                'institution' => $teacher->institution?->name ?? '-',
                'card_number' => $teacher->memberCard?->card_number ?? '-',
                'counts' => $this->statusCountsFor($teacher, AcademicAttendanceScope::DailyStaff),
            ]);

        $staff = StaffProfile::query()
            ->with(['institution', 'memberCard'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->orderBy('full_name')
            ->limit(30)
            ->get()
            ->map(fn (StaffProfile $profile): array => [
                'type' => 'Staf',
                'name' => $profile->full_name,
                'institution' => $profile->institution?->name ?? '-',
                'card_number' => $profile->memberCard?->card_number ?? '-',
                'counts' => $this->statusCountsFor($profile, AcademicAttendanceScope::DailyStaff),
            ]);

        return $teachers
            ->merge($staff)
            ->sortBy('name')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function subjectTeacherRows(): array
    {
        return Teacher::query()
            ->with(['institution', 'memberCard'])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->orderBy('full_name')
            ->limit(50)
            ->get()
            ->map(function (Teacher $teacher): array {
                $query = $this->attendanceQuery(AcademicAttendanceScope::SubjectTeacher)
                    ->where('attendable_type', $teacher->getMorphClass())
                    ->where('attendable_id', $teacher->id);

                $subjects = (clone $query)
                    ->with('subject')
                    ->whereNotNull('academic_subject_id')
                    ->get()
                    ->pluck('subject.name')
                    ->filter()
                    ->unique()
                    ->implode(', ');

                return [
                    'name' => $teacher->full_name,
                    'institution' => $teacher->institution?->name ?? '-',
                    'card_number' => $teacher->memberCard?->card_number ?? '-',
                    'subjects' => $subjects !== '' ? $subjects : '-',
                    'sessions' => (clone $query)->count(),
                    'minutes' => (int) (clone $query)->sum('minutes'),
                    'counts' => $this->statusCountsFor($teacher, AcademicAttendanceScope::SubjectTeacher),
                ];
            })
            ->all();
    }

    /**
     * @return array<string, int>
     */
    protected function statusCountsFor(Model $member, AcademicAttendanceScope $scope): array
    {
        return collect(AcademicAttendanceStatus::cases())
            ->mapWithKeys(fn (AcademicAttendanceStatus $status): array => [
                $status->value => (clone $this->attendanceQuery($scope))
                    ->where('attendable_type', $member->getMorphClass())
                    ->where('attendable_id', $member->getKey())
                    ->where('status', $status->value)
                    ->count(),
            ])
            ->all();
    }

    protected function attendanceQuery(AcademicAttendanceScope $scope): Builder
    {
        [$startDate, $endDate] = $this->periodRange();

        return AcademicAttendance::query()
            ->where('scope', $scope->value)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter))
            ->when($this->classroomFilter !== '', fn (Builder $query) => $query->where('classroom_id', $this->classroomFilter));
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function periodRange(): array
    {
        $year = max(2000, min(2100, (int) $this->year));
        $month = max(1, min(12, (int) $this->month));
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();

        return [$startDate, $startDate->copy()->endOfMonth()];
    }
}
