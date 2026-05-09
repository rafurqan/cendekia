<?php

namespace App\Livewire\Ppdb;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicYear;
use App\Models\PpdbRegistration;
use App\Models\PpdbRegistrationPayment;
use App\Models\StaffInstitution;
use App\Services\PpdbRegistrationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class PaymentsIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $institutionFilter = '';

    public string $academicYearFilter = '';

    public string $paymentStatusFilter = '';

    public string $selectedRegistrationId = '';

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

    public bool $canUpdate = false;

    public bool $canValidatePayment = false;

    public function mount(): void
    {
        Gate::authorize(PermissionName::PpdbView->value);

        $this->canUpdate = Gate::allows(PermissionName::PpdbUpdate->value);
        $this->canValidatePayment = $this->canUpdate || Gate::allows(PermissionName::PpdbPaymentValidate->value);
        $this->initializePerPage();
        $this->resetPaymentForm();
    }

    public function render(): View
    {
        $registrations = $this->registrationQuery()
            ->with([
                'institution',
                'academicYear',
                'payments.recorder',
                'payments.voider',
            ])
            ->orderByDesc('submitted_at')
            ->paginate($this->perPage, page: $this->getPage());

        return view('livewire.ppdb.payments-index', [
            'registrations' => $registrations,
            'institutions' => StaffInstitution::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'paymentStatusOptions' => app(PpdbRegistrationService::class)->paymentStatusOptions(),
            'paymentMethodOptions' => app(PpdbRegistrationService::class)->paymentMethodOptions(),
            'selectedRegistration' => $this->selectedRegistration(),
            'perPageOptions' => $this->perPageOptions(),
            'stats' => $this->stats(),
            'registrationService' => app(PpdbRegistrationService::class),
        ]);
    }

    public function selectRegistration(string $registrationId): void
    {
        Gate::authorize(PermissionName::PpdbView->value);

        $this->selectedRegistrationId = $registrationId;
        $this->voidPaymentId = '';
        $this->voidReason = '';
        $this->resetPaymentForm($this->selectedRegistration());
    }

    public function clearSelection(): void
    {
        $this->selectedRegistrationId = '';
        $this->voidPaymentId = '';
        $this->voidReason = '';
        $this->resetPaymentForm();
    }

    public function recordPayment(): void
    {
        $this->authorizePaymentValidation();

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
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->getMessageBag());

            return;
        }

        $this->resetPaymentForm($this->selectedRegistration());
        session()->flash('ppdb_payments_status', 'Pembayaran PPDB berhasil dicatat.');
    }

    public function prepareVoidPayment(string $paymentId): void
    {
        $this->authorizePaymentValidation();

        $this->voidPaymentId = $paymentId;
        $this->voidReason = '';
    }

    public function voidPayment(): void
    {
        $this->authorizePaymentValidation();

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

        session()->flash('ppdb_payments_status', 'Pembayaran PPDB berhasil dibatalkan.');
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

    public function updatingPaymentStatusFilter(): void
    {
        $this->resetPage();
    }

    /**
     * @return Builder<PpdbRegistration>
     */
    protected function registrationQuery(): Builder
    {
        return PpdbRegistration::query()
            ->when($this->search !== '', function (Builder $builder): void {
                $builder->where(function (Builder $registrationQuery): void {
                    $registrationQuery
                        ->where('registration_number', 'like', '%'.$this->search.'%')
                        ->orWhere('invoice_number', 'like', '%'.$this->search.'%')
                        ->orWhere('applicant_name', 'like', '%'.$this->search.'%')
                        ->orWhere('applicant_email', 'like', '%'.$this->search.'%')
                        ->orWhere('applicant_phone', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->institutionFilter !== '', fn (Builder $builder) => $builder->where('institution_id', $this->institutionFilter))
            ->when($this->academicYearFilter !== '', fn (Builder $builder) => $builder->where('academic_year_id', $this->academicYearFilter))
            ->when($this->paymentStatusFilter !== '', fn (Builder $builder) => $builder->where('payment_status', $this->paymentStatusFilter));
    }

    protected function selectedRegistration(): ?PpdbRegistration
    {
        if ($this->selectedRegistrationId === '') {
            return null;
        }

        return PpdbRegistration::query()
            ->with([
                'institution',
                'academicYear',
                'payments.recorder',
                'payments.voider',
            ])
            ->find($this->selectedRegistrationId);
    }

    /**
     * @return array{total: int, total_amount: int, paid_amount: int, remaining_amount: int, paid_count: int, unpaid_count: int}
     */
    protected function stats(): array
    {
        $baseQuery = $this->registrationQuery();
        $amounts = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(payment_amount), 0) as total_amount, COALESCE(SUM(paid_amount), 0) as paid_amount')
            ->first();

        $totalAmount = (int) ($amounts?->total_amount ?? 0);
        $paidAmount = (int) ($amounts?->paid_amount ?? 0);

        return [
            'total' => (int) ($amounts?->total ?? 0),
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => max(0, $totalAmount - $paidAmount),
            'paid_count' => (clone $baseQuery)->whereIn('payment_status', ['paid', 'free'])->count(),
            'unpaid_count' => (clone $baseQuery)->whereIn('payment_status', ['unpaid', 'partial'])->count(),
        ];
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

    protected function authorizePaymentValidation(): void
    {
        if (! $this->canValidatePayment) {
            throw new AuthorizationException;
        }
    }
}
