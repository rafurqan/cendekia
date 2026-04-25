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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class ApplicantsIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $institutionFilter = '';

    public string $academicYearFilter = '';

    public string $statusFilter = '';

    public string $selectedRegistrationId = '';

    public string $status = 'new';

    public string $internalNotes = '';

    public string $paymentStatus = 'unpaid';

    public string $paidAmount = '0';

    public string $cardNumber = '';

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
            status: $this->statusFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.ppdb.applicants-index', [
            'registrationResult' => $registrationResult,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'selectedRegistration' => $this->selectedRegistration(),
            'perPageOptions' => $this->perPageOptions(),
            'statusOptions' => app(PpdbRegistrationService::class)->statusOptions(),
            'paymentStatusOptions' => app(PpdbRegistrationService::class)->paymentStatusOptions(),
            'stats' => [
                'total' => PpdbRegistration::query()->count(),
                'today' => PpdbRegistration::query()->whereDate('submitted_at', today())->count(),
                'institutions' => PpdbRegistration::query()->distinct('institution_id')->count('institution_id'),
                'needs_review' => PpdbRegistration::query()->whereIn('status', ['new', 'needs_revision'])->count(),
            ],
            'registrationService' => app(PpdbRegistrationService::class),
        ]);
    }

    public function showDetails(string $registrationId): void
    {
        Gate::authorize(PermissionName::PpdbView->value);

        $this->selectedRegistrationId = $registrationId;

        if ($registration = $this->selectedRegistration()) {
            $this->status = $registration->status;
            $this->internalNotes = (string) $registration->internal_notes;
            $this->paymentStatus = $registration->payment_status;
            $this->paidAmount = (string) $registration->paid_amount;
            $this->cardNumber = '';
        }
    }

    public function clearDetails(): void
    {
        $this->selectedRegistrationId = '';
        $this->status = 'new';
        $this->internalNotes = '';
        $this->paymentStatus = 'unpaid';
        $this->paidAmount = '0';
        $this->cardNumber = '';
    }

    public function updateWorkflow(): void
    {
        Gate::authorize(PermissionName::PpdbUpdate->value);

        $validated = $this->validate([
            'status' => ['required', 'string', Rule::in(array_keys(app(PpdbRegistrationService::class)->statusOptions()))],
            'internalNotes' => ['nullable', 'string', 'max:2000'],
        ], attributes: [
            'status' => 'status pendaftaran',
            'internalNotes' => 'catatan internal',
        ]);

        $registration = $this->selectedRegistration();

        if (! $registration) {
            return;
        }

        $registration->forceFill([
            'status' => $validated['status'],
            'internal_notes' => filled($validated['internalNotes']) ? $validated['internalNotes'] : null,
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
        ])->save();

        session()->flash('ppdb_applicants_status', 'Status pendaftar berhasil diperbarui.');
    }

    public function updatePayment(): void
    {
        Gate::authorize(PermissionName::PpdbUpdate->value);

        $validated = $this->validate([
            'paymentStatus' => ['required', 'string', Rule::in(array_keys(app(PpdbRegistrationService::class)->paymentStatusOptions()))],
            'paidAmount' => ['required', 'integer', 'min:0'],
        ], attributes: [
            'paymentStatus' => 'status pembayaran',
            'paidAmount' => 'nominal dibayar',
        ]);

        $registration = $this->selectedRegistration();

        if (! $registration) {
            return;
        }

        app(PpdbRegistrationService::class)->markPayment(
            $registration,
            $validated['paymentStatus'],
            (int) $validated['paidAmount'],
        );

        session()->flash('ppdb_applicants_payment', 'Status pembayaran berhasil diperbarui.');
    }

    public function convertToStudent(): void
    {
        Gate::authorize(PermissionName::PpdbUpdate->value);

        $this->validate([
            'cardNumber' => ['nullable', 'string', 'max:50'],
        ], attributes: [
            'cardNumber' => 'nomor kartu',
        ]);

        $registration = $this->selectedRegistration();

        if (! $registration) {
            return;
        }

        try {
            app(PpdbRegistrationService::class)->convertToStudent(
                $registration,
                blank($this->cardNumber) ? null : $this->cardNumber,
            );

            session()->flash('ppdb_applicants_conversion', 'Pendaftar berhasil dijadikan siswa aktif.');
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->getMessageBag());
        }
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

    public function updatingStatusFilter(): void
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
