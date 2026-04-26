<?php

namespace App\Livewire\Ppdb;

use App\Enums\PermissionName;
use App\Events\ActivityOccurred;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicYear;
use App\Models\PpdbRegistration;
use App\Models\PpdbRegistrationPayment;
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

    /**
     * @var array{amount: string, payment_method: string, paid_at: string, notes: string}
     */
    public array $paymentForm = [
        'amount' => '0',
        'payment_method' => '',
        'paid_at' => '',
        'notes' => '',
    ];

    public string $voidPaymentId = '';

    public string $voidReason = '';

    public string $cardNumber = '';

    public bool $canUpdate = false;

    public function mount(): void
    {
        Gate::authorize(PermissionName::PpdbView->value);

        $this->canUpdate = Gate::allows(PermissionName::PpdbUpdate->value);
        $this->initializePerPage();
    }

    public function render(): View
    {
        $registrationService = app(PpdbRegistrationService::class);
        $selectedRegistration = $this->selectedRegistration();
        $workflowStatusOptions = $registrationService->workflowStatusOptions($selectedRegistration?->setting);

        if ($selectedRegistration && ! array_key_exists($selectedRegistration->status, $workflowStatusOptions)) {
            $workflowStatusOptions = [
                $selectedRegistration->status => $registrationService->statusLabel($selectedRegistration->status, $selectedRegistration->setting).' (status lama)',
                ...$workflowStatusOptions,
            ];
        }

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
            'selectedRegistration' => $selectedRegistration,
            'reRegistrationSummary' => $selectedRegistration ? $registrationService->reRegistrationSummary($selectedRegistration) : null,
            'perPageOptions' => $this->perPageOptions(),
            'statusOptions' => $registrationService->managementStatusOptions(),
            'workflowStatusOptions' => $workflowStatusOptions,
            'paymentStatusOptions' => $registrationService->paymentStatusOptions(),
            'paymentMethodOptions' => $registrationService->paymentMethodOptions(),
            'stats' => [
                'total' => PpdbRegistration::query()->count(),
                'today' => PpdbRegistration::query()->whereDate('submitted_at', today())->count(),
                'institutions' => PpdbRegistration::query()->distinct('institution_id')->count('institution_id'),
                'needs_review' => PpdbRegistration::query()->whereNotIn('status', array_keys($registrationService->terminalStatusOptions()))->count(),
            ],
            'registrationService' => $registrationService,
        ]);
    }

    public function showDetails(string $registrationId): void
    {
        Gate::authorize(PermissionName::PpdbView->value);

        $this->selectedRegistrationId = $registrationId;

        if ($registration = $this->selectedRegistration()) {
            $this->status = $registration->status;
            $this->internalNotes = (string) $registration->internal_notes;
            $this->resetPaymentForm($registration);
            $this->voidPaymentId = '';
            $this->voidReason = '';
            $this->cardNumber = '';
        }
    }

    public function clearDetails(): void
    {
        $this->selectedRegistrationId = '';
        $this->status = 'new';
        $this->internalNotes = '';
        $this->resetPaymentForm();
        $this->voidPaymentId = '';
        $this->voidReason = '';
        $this->cardNumber = '';
    }

    public function updateWorkflow(): void
    {
        Gate::authorize(PermissionName::PpdbUpdate->value);

        $registration = $this->selectedRegistration();

        if (! $registration) {
            return;
        }

        $registrationService = app(PpdbRegistrationService::class);
        $workflowStatusOptions = $registrationService->workflowStatusOptions($registration->setting);
        $workflowStatusOptions[$registration->status] ??= $registrationService->statusLabel($registration->status, $registration->setting);

        $validated = $this->validate([
            'status' => ['required', 'string', Rule::in(array_keys($workflowStatusOptions))],
            'internalNotes' => ['nullable', 'string', 'max:2000'],
        ], attributes: [
            'status' => 'status pendaftaran',
            'internalNotes' => 'catatan internal',
        ]);

        $registration->forceFill([
            'status' => $validated['status'],
            'internal_notes' => filled($validated['internalNotes']) ? $validated['internalNotes'] : null,
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
        ])->save();

        event(new ActivityOccurred(
            eventName: 'ppdb.registrations.workflow.updated',
            category: 'members',
            description: 'Status pendaftar PPDB diperbarui.',
            actor: auth()->user(),
            subject: $registration->fresh(),
            changes: [
                'status' => $validated['status'],
                'has_internal_notes' => filled($validated['internalNotes']),
            ],
            context: [
                'registration_number' => $registration->registration_number,
                'institution_id' => $registration->institution_id,
            ],
        ));

        session()->flash('ppdb_applicants_status', 'Status pendaftar berhasil diperbarui.');
    }

    public function updatePayment(): void
    {
        Gate::authorize(PermissionName::PpdbUpdate->value);

        $validated = $this->validate([
            'paymentForm.amount' => ['required', 'integer', 'min:1'],
            'paymentForm.payment_method' => ['nullable', 'string', 'max:100'],
            'paymentForm.paid_at' => ['nullable', 'date'],
            'paymentForm.notes' => ['nullable', 'string', 'max:2000'],
        ], attributes: [
            'paymentForm.amount' => 'nominal pembayaran',
            'paymentForm.payment_method' => 'metode pembayaran',
            'paymentForm.paid_at' => 'tanggal pembayaran',
            'paymentForm.notes' => 'catatan pembayaran',
        ]);

        $registration = $this->selectedRegistration();

        if (! $registration) {
            return;
        }

        try {
            app(PpdbRegistrationService::class)->recordPayment($registration, $validated['paymentForm']);
            $this->resetPaymentForm($registration->fresh());
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->getMessageBag());

            return;
        }

        session()->flash('ppdb_applicants_payment', 'Pembayaran PPDB berhasil dicatat.');
    }

    public function prepareVoidPayment(string $paymentId): void
    {
        Gate::authorize(PermissionName::PpdbUpdate->value);

        $this->voidPaymentId = $paymentId;
        $this->voidReason = '';
    }

    public function voidPayment(): void
    {
        Gate::authorize(PermissionName::PpdbUpdate->value);

        $this->validate([
            'voidReason' => ['required', 'string', 'max:2000'],
        ], attributes: [
            'voidReason' => 'alasan pembatalan',
        ]);

        $payment = PpdbRegistrationPayment::query()->find($this->voidPaymentId);

        if (! $payment) {
            return;
        }

        try {
            app(PpdbRegistrationService::class)->voidPayment($payment, $this->voidReason);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->getMessageBag());

            return;
        }

        $this->voidPaymentId = '';
        $this->voidReason = '';
        $this->resetPaymentForm($this->selectedRegistration());

        session()->flash('ppdb_applicants_payment', 'Pembayaran PPDB berhasil dibatalkan.');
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

    protected function resetPaymentForm(?PpdbRegistration $registration = null): void
    {
        $remainingAmount = $registration
            ? max(0, (int) $registration->payment_amount - (int) $registration->paid_amount)
            : 0;

        $this->paymentForm = [
            'amount' => (string) $remainingAmount,
            'payment_method' => $registration?->preferred_payment_method ?: 'Tunai',
            'paid_at' => now()->format('Y-m-d'),
            'notes' => '',
        ];
    }
}
