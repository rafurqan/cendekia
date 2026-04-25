<?php

namespace App\Livewire\Administration;

use App\Enums\PermissionName;
use App\Models\AdministrationInvoice;
use App\Models\StaffInstitution;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class InvoiceRecapIndex extends Component
{
    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesView->value);
    }

    public function render(): View
    {
        $institutionRecap = StaffInstitution::query()
            ->orderBy('sort_order')
            ->get()
            ->map(function (StaffInstitution $institution): array {
                $query = AdministrationInvoice::query()->where('institution_id', $institution->id);

                return [
                    'name' => $institution->name,
                    'total' => (float) $query->sum('amount'),
                    'paid' => (float) $query->sum('paid_amount'),
                    'remaining' => max(0, (float) $query->sum('amount') - (float) $query->sum('paid_amount')),
                    'count' => $query->count(),
                ];
            })
            ->all();

        return view('livewire.administration.invoice-recap-index', [
            'institutionRecap' => $institutionRecap,
            'globalStats' => [
                'total' => (float) AdministrationInvoice::query()->sum('amount'),
                'paid' => (float) AdministrationInvoice::query()->sum('paid_amount'),
                'remaining' => max(0, (float) AdministrationInvoice::query()->sum('amount') - (float) AdministrationInvoice::query()->sum('paid_amount')),
                'invoices' => AdministrationInvoice::query()->count(),
            ],
        ]);
    }
}
