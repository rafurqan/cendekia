<?php

namespace App\Livewire\Finance;

use App\Enums\AdministrationStatus;
use App\Enums\FinanceTransactionType;
use App\Enums\PermissionName;
use App\Models\AdministrationInvoice;
use App\Models\AdministrationInvoicePayment;
use App\Models\DonationProgram;
use App\Models\FinanceAccount;
use App\Models\FinanceJournalEntry;
use App\Models\StaffInstitution;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Overview extends Component
{
    public function mount(): void
    {
        Gate::authorize(PermissionName::FinanceView->value);
    }

    public function render(): View
    {
        $totalAmount = (float) AdministrationInvoice::query()->sum('amount');
        $paidAmount = (float) AdministrationInvoice::query()->sum('paid_amount');

        return view('livewire.finance.overview', [
            'stats' => [
                'cash_balance' => FinanceAccount::query()->cash()->sum('current_balance'),
                'journal_count' => FinanceJournalEntry::query()->posted()->count(),
                'invoices' => AdministrationInvoice::query()->count(),
                'nominal' => $totalAmount,
                'paid' => $paidAmount,
                'remaining' => max(0, $totalAmount - $paidAmount),
                'income_month' => FinanceJournalEntry::query()->posted()->where('type', FinanceTransactionType::Income->value)->whereBetween('entry_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
            ],
            'statusRows' => $this->statusRows(),
            'institutionRows' => $this->institutionRows(),
            'recentPayments' => AdministrationInvoicePayment::query()
                ->with(['invoice.institution', 'invoice.student'])
                ->active()
                ->latest('paid_at')
                ->latest()
                ->limit(6)
                ->get(),
            'recentJournals' => FinanceJournalEntry::query()
                ->with(['institution', 'lines.account'])
                ->posted()
                ->latest('entry_date')
                ->latest()
                ->limit(5)
                ->get(),
            'activeDonations' => DonationProgram::query()
                ->with('institution')
                ->where('status', AdministrationStatus::Active->value)
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * @return array<int, array{label: string, count: int, tone: string}>
     */
    protected function statusRows(): array
    {
        return [
            [
                'label' => 'Draft',
                'count' => AdministrationInvoice::query()->where('status', AdministrationStatus::Draft->value)->count(),
                'tone' => 'neutral',
            ],
            [
                'label' => 'Terbit',
                'count' => AdministrationInvoice::query()->where('status', AdministrationStatus::Published->value)->count(),
                'tone' => 'info',
            ],
            [
                'label' => 'Sebagian',
                'count' => AdministrationInvoice::query()->where('status', AdministrationStatus::Partial->value)->count(),
                'tone' => 'warning',
            ],
            [
                'label' => 'Lunas',
                'count' => AdministrationInvoice::query()->where('status', AdministrationStatus::Paid->value)->count(),
                'tone' => 'success',
            ],
            [
                'label' => 'Tunggakan',
                'count' => AdministrationInvoice::query()->where('status', AdministrationStatus::Overdue->value)->count(),
                'tone' => 'danger',
            ],
        ];
    }

    /**
     * @return array<int, array{name: string, invoices: int, nominal: float, paid: float, remaining: float}>
     */
    protected function institutionRows(): array
    {
        return StaffInstitution::query()
            ->active()
            ->orderBy('sort_order')
            ->get()
            ->map(function (StaffInstitution $institution): array {
                $query = AdministrationInvoice::query()->where('institution_id', $institution->id);
                $nominal = (float) (clone $query)->sum('amount');
                $paid = (float) (clone $query)->sum('paid_amount');

                return [
                    'name' => $institution->name,
                    'invoices' => (clone $query)->count(),
                    'nominal' => $nominal,
                    'paid' => $paid,
                    'remaining' => max(0, $nominal - $paid),
                ];
            })
            ->all();
    }
}
