<?php

namespace App\Livewire\Teachers;

use App\Models\AcademicPeriod;
use App\Models\Teacher;
use App\Services\AcademicScheduleQueryService;
use App\Services\RecordAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Schedule extends Component
{
    public ?Teacher $teacher = null;

    public string $periodFilter = '';

    public bool $leadOnly = false;

    public function mount(?Teacher $teacher = null): void
    {
        if ($teacher instanceof Teacher) {
            abort_unless(app(RecordAccessService::class)->canViewTeacher(Auth::user(), $teacher), 403);
        }

        $this->teacher = $teacher ?? $this->resolveAuthenticatedTeacher();

        $periods = $this->periodOptions();
        $this->periodFilter = (string) ($periods->firstWhere('is_active', true)?->id ?? $periods->first()?->id ?? '');
    }

    public function render(AcademicScheduleQueryService $service): View
    {
        $entries = $this->teacher
            ? $service->forTeacher($this->teacher, $this->periodFilter ?: null, $this->leadOnly)
            : collect();

        return view('livewire.teachers.schedule', [
            'entries' => $entries,
            'periods' => $this->periodOptions(),
            'teacher' => $this->teacher,
        ]);
    }

    /**
     * @return Collection<int, AcademicPeriod>
     */
    protected function periodOptions(): Collection
    {
        if (! $this->teacher instanceof Teacher) {
            return collect();
        }

        return app(AcademicScheduleQueryService::class)->teacherPeriods($this->teacher);
    }

    protected function resolveAuthenticatedTeacher(): ?Teacher
    {
        $profile = Auth::user()?->profileable;

        return $profile instanceof Teacher ? $profile : null;
    }
}
