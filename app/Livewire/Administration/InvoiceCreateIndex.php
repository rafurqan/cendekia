<?php

namespace App\Livewire\Administration;

use App\Enums\AdministrationStatus;
use App\Enums\PermissionName;
use App\Models\AdministrationInvoice;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Services\AdministrationService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class InvoiceCreateIndex extends Component
{
    use WithFileUploads;

    public array $form = [];

    public string $importCsv = '';

    public ?TemporaryUploadedFile $importFile = null;

    public array $importPreview = [];

    public array $importErrors = [];

    public int $importReadyCount = 0;

    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $this->resetManualForm();
        $this->resetImportState();
    }

    public function render(): View
    {
        return view('livewire.administration.invoice-create-index', [
            'institutions' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->form['institution_id'] ?? null,
            ),
            'students' => Student::query()->orderBy('full_name')->limit(100)->get(),
            'recentInvoices' => AdministrationInvoice::query()->latest()->limit(8)->get(),
        ]);
    }

    public function save(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $validated = $this->validate([
            'form.institution_id' => ['nullable', 'exists:staff_institutions,id'],
            'form.student_id' => ['nullable', 'exists:students,id'],
            'form.title' => ['required', 'string', 'max:255'],
            'form.description' => ['nullable', 'string'],
            'form.amount' => ['required', 'numeric', 'min:0'],
            'form.paid_amount' => ['required', 'numeric', 'min:0'],
            'form.issued_date' => ['nullable', 'date'],
            'form.due_date' => ['nullable', 'date'],
            'form.status' => ['required', 'string'],
            'form.payment_method' => ['nullable', 'string', 'max:100'],
            'form.notes' => ['nullable', 'string'],
        ])['form'];

        $service->upsertInvoice($validated);

        $this->resetManualForm();
        session()->flash('status', 'Draft tagihan berhasil dibuat.');
    }

    public function previewImport(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $this->validate([
            'importCsv' => ['required', 'string'],
        ]);

        $result = $service->previewInvoiceImport($this->importCsv);

        $this->importPreview = $result['rows'];
        $this->importErrors = $result['errors'];
        $this->importReadyCount = $result['ready_count'];

        if ($this->importReadyCount === 0) {
            session()->flash('import-status', 'Preview selesai, tetapi belum ada baris yang siap diimpor.');

            return;
        }

        session()->flash('import-status', 'Preview import berhasil dibuat.');
    }

    public function previewImportFile(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $result = $service->previewInvoiceImport($this->uploadedCsvContent());

        $this->importPreview = $result['rows'];
        $this->importErrors = $result['errors'];
        $this->importReadyCount = $result['ready_count'];

        if ($this->importReadyCount === 0) {
            session()->flash('import-status', 'Preview file selesai, tetapi belum ada baris yang siap diimpor.');

            return;
        }

        session()->flash('import-status', 'Preview file import berhasil dibuat.');
    }

    public function importCsv(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $this->validate([
            'importCsv' => ['required', 'string'],
        ]);

        $result = $service->importInvoicesFromCsv($this->importCsv);

        $this->importPreview = $result['rows'];
        $this->importErrors = $result['errors'];
        $this->importReadyCount = $result['imported_count'];

        if ($result['imported_count'] === 0) {
            session()->flash('import-status', 'Tidak ada tagihan yang berhasil diimpor. Periksa error pada preview.');

            return;
        }

        $this->importCsv = '';
        session()->flash('import-status', $result['imported_count'].' tagihan berhasil diimpor dari CSV.');
    }

    public function importUploadedCsv(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInvoicesManage->value);

        $result = $service->importInvoicesFromCsv($this->uploadedCsvContent());

        $this->importPreview = $result['rows'];
        $this->importErrors = $result['errors'];
        $this->importReadyCount = $result['imported_count'];

        if ($result['imported_count'] === 0) {
            session()->flash('import-status', 'Tidak ada tagihan yang berhasil diimpor dari file. Periksa error pada preview.');

            return;
        }

        $this->importFile = null;
        session()->flash('import-status', $result['imported_count'].' tagihan berhasil diimpor dari file CSV.');
    }

    protected function resetManualForm(): void
    {
        $this->form = [
            'institution_id' => '',
            'student_id' => '',
            'title' => '',
            'description' => '',
            'amount' => 0,
            'paid_amount' => 0,
            'issued_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'status' => AdministrationStatus::Draft->value,
            'payment_method' => '',
            'notes' => '',
        ];
    }

    protected function resetImportState(): void
    {
        $this->importCsv = "institution_code,student_nis,title,amount,due_date,issued_date,description\n";
        $this->importPreview = [];
        $this->importErrors = [];
        $this->importReadyCount = 0;
    }

    protected function uploadedCsvContent(): string
    {
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], attributes: [
            'importFile' => 'file CSV tagihan',
        ]);

        $path = $this->importFile?->getRealPath();

        if (! $path) {
            return '';
        }

        return (string) file_get_contents($path);
    }
}
