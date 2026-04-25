<?php

namespace App\Livewire\Ppdb;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicYear;
use App\Models\PpdbRegistration;
use App\Models\StaffInstitution;
use App\Repositories\PpdbRegistrationRepository;
use App\Services\PpdbRegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class ApplicantsIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $institutionFilter = '';

    public string $academicYearFilter = '';

    public string $selectedRegistrationId = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::PpdbView->value);

        $this->initializePerPage();
    }

    public function render(): View
    {
        $registrationResult = app(PpdbRegistrationRepository::class)->paginateForManagement(
            search: $this->search,
            institutionId: $this->institutionFilter,
            academicYearId: $this->academicYearFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.ppdb.applicants-index', [
            'registrationResult' => $registrationResult,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'selectedRegistration' => $this->selectedRegistration(),
            'perPageOptions' => $this->perPageOptions(),
            'stats' => [
                'total' => PpdbRegistration::query()->count(),
                'today' => PpdbRegistration::query()->whereDate('submitted_at', today())->count(),
                'institutions' => PpdbRegistration::query()->distinct('institution_id')->count('institution_id'),
            ],
            'registrationService' => app(PpdbRegistrationService::class),
        ]);
    }

    public function showDetails(string $registrationId): void
    {
        Gate::authorize(PermissionName::PpdbView->value);

        $this->selectedRegistrationId = $registrationId;
    }

    public function clearDetails(): void
    {
        $this->selectedRegistrationId = '';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingInstitutionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAcademicYearFilter(): void
    {
        $this->resetPage();
    }

    protected function selectedRegistration(): ?PpdbRegistration
    {
        if ($this->selectedRegistrationId === '') {
            return null;
        }

        return app(PpdbRegistrationRepository::class)
            ->findById($this->selectedRegistrationId)
            ->data();
    }
}
