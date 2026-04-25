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

class InvoiceDebtsIndex extends Component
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
        $debts = AdministrationInvoice::query()
            ->with(['institution', 'student'])
            ->whereIn('status', [AdministrationStatus::Overdue->value, AdministrationStatus::Partial->value])
            ->when($this->search !== '', fn ($builder) => $builder->where(fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('invoice_number', 'like', '%'.$this->search.'%')))
            ->orderBy('due_date')
            ->paginate($this->perPage);

        return view('livewire.administration.invoice-debts-index', [
            'debts' => $debts,
            'stats' => [
                'records' => AdministrationInvoice::query()->whereIn('status', [AdministrationStatus::Overdue->value, AdministrationStatus::Partial->value])->count(),
                'overdue' => AdministrationInvoice::query()->where('status', AdministrationStatus::Overdue->value)->count(),
                'partial' => AdministrationInvoice::query()->where('status', AdministrationStatus::Partial->value)->count(),
                'remaining' => AdministrationInvoice::query()->get()->sum(fn (AdministrationInvoice $invoice) => max(0, (float) $invoice->amount - (float) $invoice->paid_amount)),
            ],
            'perPageOptions' => $this->perPageOptions(),
        ]);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
}
