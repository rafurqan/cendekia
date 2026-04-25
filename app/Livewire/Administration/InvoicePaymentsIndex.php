<?php

namespace App\Livewire\Administration;

use App\Enums\AdministrationStatus;
use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AdministrationInvoice;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class InvoicePaymentsIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesView->value);
        $this->initializePerPage();
    }

    public function render(): View
    {
        $payments = AdministrationInvoice::query()
            ->with(['institution', 'student'])
            ->where('paid_amount', '>', 0)
            ->when($this->search !== '', fn ($builder) => $builder->where(fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('invoice_number', 'like', '%'.$this->search.'%')->orWhere('payment_method', 'like', '%'.$this->search.'%')))
            ->latest('paid_at')
            ->paginate($this->perPage);

        return view('livewire.administration.invoice-payments-index', [
            'payments' => $payments,
            'stats' => [
                'records' => AdministrationInvoice::query()->where('paid_amount', '>', 0)->count(),
                'paid_full' => AdministrationInvoice::query()->where('status', AdministrationStatus::Paid->value)->count(),
                'paid_partial' => AdministrationInvoice::query()->where('status', AdministrationStatus::Partial->value)->count(),
                'nominal' => AdministrationInvoice::query()->sum('paid_amount'),
            ],
            'perPageOptions' => $this->perPageOptions(),
        ]);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
}
