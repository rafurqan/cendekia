<?php

namespace App\Livewire\Administration;

use App\Enums\AdministrationStatus;
use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AdministrationInvoice;
use App\Models\AdministrationInvoicePayment;
use App\Services\AdministrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class InvoicePaymentsIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public bool $showVoidModal = false;

    public ?string $voidPaymentId = null;

    public string $voidReason = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesView->value);
        $this->initializePerPage();
    }

    public function render(): View
    {
        $payments = AdministrationInvoicePayment::query()
            ->with(['invoice.institution', 'invoice.student', 'recorder', 'voider'])
            ->when($this->search !== '', fn ($builder) => $builder->where(fn ($q) => $q
                ->where('payment_method', 'like', '%'.$this->search.'%')
                ->orWhere('notes', 'like', '%'.$this->search.'%')
                ->orWhere('void_reason', 'like', '%'.$this->search.'%')
                ->orWhereHas('invoice', fn ($invoiceQuery) => $invoiceQuery
                    ->where('title', 'like', '%'.$this->search.'%')
                    ->orWhere('invoice_number', 'like', '%'.$this->search.'%'))))
            ->latest('paid_at')
            ->latest()
            ->paginate($this->perPage);

        return view('livewire.administration.invoice-payments-index', [
            'payments' => $payments,
            'stats' => [
                'records' => AdministrationInvoicePayment::query()->active()->count(),
                'voided' => AdministrationInvoicePayment::query()->voided()->count(),
                'paid_full' => AdministrationInvoice::query()->where('status', AdministrationStatus::Paid->value)->count(),
                'paid_partial' => AdministrationInvoice::query()->where('status', AdministrationStatus::Partial->value)->count(),
                'nominal' => AdministrationInvoicePayment::query()->active()->sum('amount'),
            ],
            'perPageOptions' => $this->perPageOptions(),
            'canManagePayments' => Gate::allows(PermissionName::AdministrationInvoicesManage->value),
        ]);
    }

    public function confirmVoidPayment(string $paymentId): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $payment = AdministrationInvoicePayment::query()
            ->active()
            ->findOrFail($paymentId);

        $this->voidPaymentId = $payment->id;
        $this->voidReason = '';
        $this->showVoidModal = true;
        $this->resetErrorBag('voidReason');
    }

    public function cancelVoidPayment(): void
    {
        $this->resetVoidForm();
    }

    public function voidPayment(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $validated = $this->validate([
            'voidReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [], [
            'voidReason' => 'alasan pembatalan',
        ]);

        $payment = AdministrationInvoicePayment::query()->findOrFail((string) $this->voidPaymentId);
        $service->voidInvoicePayment($payment, $validated['voidReason']);

        $this->resetVoidForm();
        session()->flash('status', 'Pembayaran berhasil dibatalkan tanpa menghapus riwayat.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    protected function resetVoidForm(): void
    {
        $this->showVoidModal = false;
        $this->voidPaymentId = null;
        $this->voidReason = '';
        $this->resetErrorBag('voidReason');
    }
}
