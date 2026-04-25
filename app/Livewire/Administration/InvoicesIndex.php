<?php

namespace App\Livewire\Administration;

use App\Enums\AdministrationStatus;
use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AdministrationInvoice;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Services\AdministrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class InvoicesIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $institutionFilter = '';

    public string $quickFilter = 'all';

    public ?string $editingId = null;

    public ?string $paymentInvoiceId = null;

    public bool $showForm = false;

    public bool $showPaymentForm = false;

    public array $form = [];

    public array $paymentForm = [];

    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesView->value);

        $this->initializePerPage();
        $this->resetForm();
        $this->resetPaymentForm();
    }

    public function render(): View
    {
        $query = AdministrationInvoice::query()
            ->with(['institution', 'student'])
            ->when($this->search !== '', fn ($builder) => $builder->where(fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('invoice_number', 'like', '%'.$this->search.'%')))
            ->when($this->statusFilter !== '', fn ($builder) => $builder->where('status', $this->statusFilter))
            ->when($this->institutionFilter !== '', fn ($builder) => $builder->where('institution_id', $this->institutionFilter))
            ->when($this->quickFilter === 'overdue', fn ($builder) => $builder->whereIn('status', [AdministrationStatus::Overdue->value, AdministrationStatus::Partial->value]))
            ->when($this->quickFilter === 'paid', fn ($builder) => $builder->where('status', AdministrationStatus::Paid->value))
            ->when($this->quickFilter === 'draft', fn ($builder) => $builder->where('status', AdministrationStatus::Draft->value))
            ->latest('issued_date')
            ->latest('created_at');

        $totalAmount = (float) AdministrationInvoice::query()->sum('amount');
        $paidAmount = (float) AdministrationInvoice::query()->sum('paid_amount');

        return view('livewire.administration.invoices-index', [
            'invoices' => $query->paginate($this->perPage),
            'institutions' => StaffInstitution::query()->orderBy('sort_order')->get(),
            'students' => Student::query()->orderBy('full_name')->limit(100)->get(),
            'statuses' => AdministrationStatus::options([
                AdministrationStatus::Draft,
                AdministrationStatus::Published,
                AdministrationStatus::Partial,
                AdministrationStatus::Paid,
                AdministrationStatus::Overdue,
                AdministrationStatus::Cancelled,
            ]),
            'perPageOptions' => $this->perPageOptions(),
            'stats' => [
                'total' => AdministrationInvoice::query()->count(),
                'paid' => AdministrationInvoice::query()->where('status', AdministrationStatus::Paid->value)->count(),
                'debt' => AdministrationInvoice::query()->whereIn('status', [AdministrationStatus::Overdue->value, AdministrationStatus::Partial->value])->count(),
                'draft' => AdministrationInvoice::query()->where('status', AdministrationStatus::Draft->value)->count(),
                'nominal' => $totalAmount,
                'collected' => $paidAmount,
                'remaining' => max(0, $totalAmount - $paidAmount),
            ],
        ]);
    }

    public function create(): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $invoice = AdministrationInvoice::query()->findOrFail($id);
        $this->editingId = $invoice->id;
        $this->form = [
            'institution_id' => $invoice->institution_id ?? '',
            'student_id' => $invoice->student_id ?? '',
            'title' => $invoice->title,
            'description' => $invoice->description,
            'amount' => (string) $invoice->amount,
            'paid_amount' => (string) $invoice->paid_amount,
            'issued_date' => $invoice->issued_date?->format('Y-m-d'),
            'due_date' => $invoice->due_date?->format('Y-m-d'),
            'status' => $invoice->status->value,
            'payment_method' => $invoice->payment_method,
            'notes' => $invoice->notes,
        ];
        $this->showForm = true;
    }

    public function openPaymentForm(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $invoice = AdministrationInvoice::query()->findOrFail($id);
        $this->paymentInvoiceId = $invoice->id;
        $this->paymentForm = [
            'paid_amount' => (string) $invoice->paid_amount,
            'payment_method' => $invoice->payment_method ?? 'Tunai',
            'status' => $invoice->status->value,
            'paid_at' => now()->format('Y-m-d\TH:i'),
            'notes' => $invoice->notes,
        ];
        $this->showPaymentForm = true;
    }

    public function save(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $validated = $this->validate()['form'];
        $service->upsertInvoice($validated, $this->editingId ? AdministrationInvoice::query()->findOrFail($this->editingId) : null);

        $this->resetForm();
        $this->showForm = false;
        session()->flash('status', 'Tagihan berhasil disimpan.');
    }

    public function savePayment(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $validated = $this->validate($this->paymentRules())['paymentForm'];
        $invoice = AdministrationInvoice::query()->findOrFail((string) $this->paymentInvoiceId);

        $amount = (float) $invoice->amount;
        $paidAmount = (float) $validated['paid_amount'];

        if ($paidAmount >= $amount && $amount > 0) {
            $validated['status'] = AdministrationStatus::Paid->value;
        } elseif ($paidAmount > 0) {
            $validated['status'] = AdministrationStatus::Partial->value;
        }

        $service->upsertInvoice([
            'institution_id' => $invoice->institution_id,
            'student_id' => $invoice->student_id,
            'title' => $invoice->title,
            'description' => $invoice->description,
            'amount' => $invoice->amount,
            'issued_date' => $invoice->issued_date?->format('Y-m-d'),
            'due_date' => $invoice->due_date?->format('Y-m-d'),
            'notes' => $validated['notes'],
            ...$validated,
        ], $invoice);

        $this->resetPaymentForm();
        $this->showPaymentForm = false;
        $this->paymentInvoiceId = null;
        session()->flash('status', 'Pembayaran tagihan berhasil dicatat.');
    }

    public function delete(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        AdministrationInvoice::query()->findOrFail($id)->delete();
    }

    protected function rules(): array
    {
        return [
            'form.institution_id' => ['nullable', 'exists:staff_institutions,id'],
            'form.student_id' => ['nullable', 'exists:students,id'],
            'form.title' => ['required', 'string', 'max:255'],
            'form.description' => ['nullable', 'string'],
            'form.amount' => ['required', 'numeric', 'min:0'],
            'form.paid_amount' => ['required', 'numeric', 'min:0'],
            'form.issued_date' => ['nullable', 'date'],
            'form.due_date' => ['nullable', 'date'],
            'form.status' => ['required', Rule::in(array_keys(AdministrationStatus::options([
                AdministrationStatus::Draft,
                AdministrationStatus::Published,
                AdministrationStatus::Partial,
                AdministrationStatus::Paid,
                AdministrationStatus::Overdue,
                AdministrationStatus::Cancelled,
            ])))],
            'form.payment_method' => ['nullable', 'string', 'max:100'],
            'form.notes' => ['nullable', 'string'],
        ];
    }

    protected function paymentRules(): array
    {
        return [
            'paymentForm.paid_amount' => ['required', 'numeric', 'min:0'],
            'paymentForm.payment_method' => ['nullable', 'string', 'max:100'],
            'paymentForm.status' => ['required', 'string'],
            'paymentForm.paid_at' => ['nullable', 'date'],
            'paymentForm.notes' => ['nullable', 'string'],
        ];
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'institution_id' => '',
            'student_id' => '',
            'title' => '',
            'description' => '',
            'amount' => 0,
            'paid_amount' => 0,
            'issued_date' => now()->format('Y-m-d'),
            'due_date' => '',
            'status' => AdministrationStatus::Draft->value,
            'payment_method' => '',
            'notes' => '',
        ];
    }

    public function resetPaymentForm(): void
    {
        $this->paymentForm = [
            'paid_amount' => 0,
            'payment_method' => 'Tunai',
            'status' => AdministrationStatus::Draft->value,
            'paid_at' => now()->format('Y-m-d\TH:i'),
            'notes' => '',
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingInstitutionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingQuickFilter(): void
    {
        $this->resetPage();
    }
}
