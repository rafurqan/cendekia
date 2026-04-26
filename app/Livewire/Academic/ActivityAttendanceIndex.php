<?php

namespace App\Livewire\Academic;

use App\Enums\AcademicAttendanceScope;
use App\Enums\AcademicAttendanceStatus;
use App\Enums\PermissionName;
use App\Models\AcademicAttendance;
use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use App\Models\StaffInstitution;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ActivityAttendanceIndex extends Component
{
    public string $month = '';

    public string $year = '';

    public string $institutionFilter = '';

    public string $academicYearFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $firstEventDate = AcademicEvent::query()->active()->orderBy('starts_at')->value('starts_at');
        $date = $firstEventDate ? Carbon::parse($firstEventDate) : now();

        $this->month = $date->format('m');
        $this->year = $date->format('Y');
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
    }

    public function render(): View
    {
        $events = $this->eventQuery()
            ->with(['institution', 'academicYear'])
            ->withCount(['attendances as attendance_count' => fn (Builder $query) => $query->where('scope', AcademicAttendanceScope::ActivityStudent->value)])
            ->orderBy('starts_at')
            ->orderBy('sort_order')
            ->get();

        return view('livewire.academic.activity-attendance-index', [
            'monthOptions' => $this->monthOptions(),
            'yearOptions' => $this->yearOptions(),
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'statusColumns' => AcademicAttendanceStatus::cases(),
            'stats' => [
                'events' => $events->count(),
                'participants' => $events->sum('attendance_count'),
                'locations' => $events->pluck('location')->filter()->unique()->count(),
                'present' => $events->sum(fn (AcademicEvent $event): int => $this->statusCount($event, AcademicAttendanceStatus::Present)),
            ],
            'eventRows' => $events->map(fn (AcademicEvent $event): array => [
                'event' => $event,
                'counts' => collect(AcademicAttendanceStatus::cases())
                    ->mapWithKeys(fn (AcademicAttendanceStatus $status): array => [$status->value => $this->statusCount($event, $status)])
                    ->all(),
            ]),
        ]);
    }

    public function resetFilters(): void
    {
        $this->institutionFilter = '';
        $this->academicYearFilter = (string) (AcademicYear::query()->active()->orderByDesc('start_date')->value('id') ?? '');
    }

    protected function eventQuery(): Builder
    {
        [$startDate, $endDate] = $this->periodRange();

        return AcademicEvent::query()
            ->active()
            ->where('category', 'activity')
            ->whereBetween('starts_at', [$startDate, $endDate])
            ->when($this->institutionFilter !== '', fn (Builder $query) => $query->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $query) => $query->where('academic_year_id', $this->academicYearFilter));
    }

    protected function statusCount(AcademicEvent $event, AcademicAttendanceStatus $status): int
    {
        return AcademicAttendance::query()
            ->where('scope', AcademicAttendanceScope::ActivityStudent->value)
            ->where('academic_event_id', $event->id)
            ->where('status', $status->value)
            ->count();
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

        return range($currentYear, $currentYear + 1);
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
