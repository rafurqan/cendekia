<?php

namespace App\Livewire\Academic;

use App\Enums\AcademicAttendanceStatus;
use App\Enums\PermissionName;
use App\Models\AcademicAttendance;
use App\Models\AcademicSchedule;
use App\Models\AcademicSubject;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Overview extends Component
{
    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);
    }

    public function render(): View
    {
        $academicYear = $this->activeAcademicYear();
        $period = [now()->startOfMonth(), now()->endOfMonth()];

        return view('livewire.academic.overview', [
            'academicYear' => $academicYear,
            'stats' => [
                'academic_year' => $academicYear?->name ?? 'Belum dipilih',
                'classrooms' => Classroom::query()
                    ->when($academicYear, fn (Builder $query) => $query->where('academic_year_id', $academicYear->id))
                    ->active()
                    ->count(),
                'students' => Student::query()
                    ->when($academicYear, fn (Builder $query) => $query->where('academic_year_id', $academicYear->id))
                    ->count(),
                'subjects' => AcademicSubject::query()->active()->count(),
                'schedules' => AcademicSchedule::query()
                    ->when($academicYear, fn (Builder $query) => $query->where('academic_year_id', $academicYear->id))
                    ->active()
                    ->count(),
                'attendances' => AcademicAttendance::query()
                    ->whereBetween('attendance_date', $period)
                    ->count(),
            ],
            'scheduleRows' => $this->scheduleRows($academicYear),
            'attendanceStatusRows' => $this->attendanceStatusRows($period),
            'teacherRows' => $this->teacherRows($period),
        ]);
    }

    protected function activeAcademicYear(): ?AcademicYear
    {
        return AcademicYear::query()
            ->active()
            ->orderByDesc('start_date')
            ->first();
    }

    /**
     * @return array<int, AcademicSchedule>
     */
    protected function scheduleRows(?AcademicYear $academicYear): array
    {
        return AcademicSchedule::query()
            ->with(['classroom', 'subject', 'teacher'])
            ->when($academicYear, fn (Builder $query) => $query->where('academic_year_id', $academicYear->id))
            ->active()
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->limit(6)
            ->get()
            ->all();
    }

    /**
     * @param  array<int, Carbon>  $period
     * @return array<int, array{label: string, count: int, tone: string}>
     */
    protected function attendanceStatusRows(array $period): array
    {
        return collect(AcademicAttendanceStatus::cases())
            ->map(fn (AcademicAttendanceStatus $status): array => [
                'label' => $status->label(),
                'count' => AcademicAttendance::query()
                    ->whereBetween('attendance_date', $period)
                    ->where('status', $status->value)
                    ->count(),
                'tone' => $status->tone(),
            ])
            ->all();
    }

    /**
     * @param  array<int, Carbon>  $period
     * @return array<int, array{name: string, institution: string, card_number: string, minutes: int, sessions: int}>
     */
    protected function teacherRows(array $period): array
    {
        return Teacher::query()
            ->with(['institution', 'memberCard'])
            ->orderBy('full_name')
            ->limit(6)
            ->get()
            ->map(function (Teacher $teacher) use ($period): array {
                $attendanceQuery = AcademicAttendance::query()
                    ->where('scope', 'subject_teacher')
                    ->where('attendable_type', $teacher->getMorphClass())
                    ->where('attendable_id', $teacher->id)
                    ->whereBetween('attendance_date', $period);

                return [
                    'name' => $teacher->full_name,
                    'institution' => $teacher->institution?->name ?? '-',
                    'card_number' => $teacher->memberCard?->card_number ?? '-',
                    'minutes' => (int) (clone $attendanceQuery)->sum('minutes'),
                    'sessions' => (clone $attendanceQuery)->count(),
                ];
            })
            ->all();
    }
}
