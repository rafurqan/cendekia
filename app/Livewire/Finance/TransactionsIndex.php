<?php

namespace App\Livewire\Finance;

use App\Enums\FinanceAccountType;
use App\Enums\FinanceTransactionType;
use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\FinanceAccount;
use App\Models\FinanceJournalEntry;
use App\Models\StaffInstitution;
use App\Services\FinanceService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class TransactionsIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $typeFilter = '';

    public string $institutionFilter = '';

    public array $form = [];

    public function mount(FinanceService $service): void
    {
        Gate::authorize(PermissionName::FinanceView->value);

        $service->ensureDefaultAccountsForActiveInstitutions();
        $this->initializePerPage();
        $this->resetForm();
    }

    public function render(): View
    {
        $entries = FinanceJournalEntry::query()
            ->with(['institution', 'creator', 'lines.account'])
            ->when($this->search !== '', fn ($builder) => $builder->where(fn ($q) => $q
                ->where('entry_number', 'like', '%'.$this->search.'%')
                ->orWhere('description', 'like', '%'.$this->search.'%')
                ->orWhere('payment_method', 'like', '%'.$this->search.'%')))
            ->when($this->typeFilter !== '', fn ($builder) => $builder->where('type', $this->typeFilter))
            ->when($this->institutionFilter !== '', fn ($builder) => $builder->where('institution_id', $this->institutionFilter))
            ->latest('entry_date')
            ->latest();

        return view('livewire.finance.transactions-index', [
            'entries' => $entries->paginate($this->perPage),
            'stats' => [
                'cash_balance' => FinanceAccount::query()->cash()->sum('current_balance'),
                'journal_count' => FinanceJournalEntry::query()->posted()->count(),
                'income_month' => FinanceJournalEntry::query()->posted()->where('type', FinanceTransactionType::Income->value)->whereBetween('entry_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
                'expense_month' => FinanceJournalEntry::query()->posted()->where('type', FinanceTransactionType::Expense->value)->whereBetween('entry_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
            ],
            'institutionFilters' => StaffInstitution::query()
                ->orderByDesc('is_active')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'institutions' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->form['institution_id'] ?? null,
            ),
            'cashAccounts' => $this->accountsForForm()->where('is_cash', true)->values(),
            'counterpartAccounts' => $this->counterpartAccountsForForm(),
            'types' => [
                FinanceTransactionType::Income->value => FinanceTransactionType::Income->label(),
                FinanceTransactionType::Expense->value => FinanceTransactionType::Expense->label(),
            ],
            'perPageOptions' => $this->perPageOptions(),
            'canManageFinance' => Gate::allows(PermissionName::FinanceManage->value),
        ]);
    }

    public function save(FinanceService $service): void
    {
        Gate::authorize(PermissionName::FinanceManage->value);

        $validated = $this->validate()['form'];
        $service->postCashTransaction($validated);

        $this->resetForm();
        session()->flash('status', 'Transaksi keuangan berhasil dicatat ke jurnal.');
    }

    public function updatedFormInstitutionId(): void
    {
        $this->form['cash_account_id'] = $this->defaultCashAccountId($this->form['institution_id'] ?? '');
        $this->form['counterpart_account_id'] = $this->defaultCounterpartAccountId($this->form['institution_id'] ?? '', $this->form['type'] ?? FinanceTransactionType::Income->value);
    }

    public function updatedFormType(): void
    {
        $this->form['counterpart_account_id'] = $this->defaultCounterpartAccountId($this->form['institution_id'] ?? '', $this->form['type'] ?? FinanceTransactionType::Income->value);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingInstitutionFilter(): void
    {
        $this->resetPage();
    }

    protected function rules(): array
    {
        return [
            'form.institution_id' => ['nullable', 'exists:staff_institutions,id'],
            'form.type' => ['required', Rule::in([FinanceTransactionType::Income->value, FinanceTransactionType::Expense->value])],
            'form.entry_date' => ['required', 'date'],
            'form.amount' => ['required', 'numeric', 'min:1'],
            'form.cash_account_id' => ['required', 'exists:finance_accounts,id'],
            'form.counterpart_account_id' => ['required', 'exists:finance_accounts,id'],
            'form.payment_method' => ['nullable', 'string', 'max:100'],
            'form.description' => ['required', 'string', 'max:255'],
            'form.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function resetForm(): void
    {
        $institutionId = StaffInstitution::query()->active()->orderBy('sort_order')->value('id') ?? '';

        $this->form = [
            'institution_id' => $institutionId,
            'type' => FinanceTransactionType::Income->value,
            'entry_date' => now()->format('Y-m-d'),
            'amount' => '',
            'cash_account_id' => $this->defaultCashAccountId($institutionId),
            'counterpart_account_id' => $this->defaultCounterpartAccountId($institutionId, FinanceTransactionType::Income->value),
            'payment_method' => 'Tunai',
            'description' => '',
            'notes' => '',
        ];
    }

    protected function accountsForForm()
    {
        return FinanceAccount::query()
            ->with('institution')
            ->active()
            ->when(($this->form['institution_id'] ?? '') !== '', fn ($builder) => $builder->where('institution_id', $this->form['institution_id']))
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();
    }

    protected function counterpartAccountsForForm()
    {
        $type = ($this->form['type'] ?? FinanceTransactionType::Income->value) === FinanceTransactionType::Expense->value
            ? FinanceAccountType::Expense->value
            : FinanceAccountType::Income->value;

        return $this->accountsForForm()
            ->where('type', FinanceAccountType::from($type))
            ->values();
    }

    protected function defaultCashAccountId(?string $institutionId): string
    {
        return (string) FinanceAccount::query()
            ->active()
            ->cash()
            ->when(filled($institutionId), fn ($builder) => $builder->where('institution_id', $institutionId))
            ->orderBy('sort_order')
            ->value('id');
    }

    protected function defaultCounterpartAccountId(?string $institutionId, string $type): string
    {
        $accountType = $type === FinanceTransactionType::Expense->value
            ? FinanceAccountType::Expense->value
            : FinanceAccountType::Income->value;

        return (string) FinanceAccount::query()
            ->active()
            ->where('type', $accountType)
            ->when(filled($institutionId), fn ($builder) => $builder->where('institution_id', $institutionId))
            ->orderBy('sort_order')
            ->value('id');
    }
}
