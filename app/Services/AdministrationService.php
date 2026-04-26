<?php

namespace App\Services;

use App\Enums\AdministrationStatus;
use App\Models\AdministrationInvoice;
use App\Models\AdministrationInvoicePayment;
use App\Models\Announcement;
use App\Models\AnnouncementTemplate;
use App\Models\DonationProgram;
use App\Models\GuestBook;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\WhatsappMessage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdministrationService
{
    public function upsertInvoice(array $attributes, ?AdministrationInvoice $invoice = null): AdministrationInvoice
    {
        $isCreating = ! $invoice;
        $initialPaidAmount = max(0, (float) ($attributes['paid_amount'] ?? 0));

        $payload = [
            ...Arr::only($attributes, ['title', 'description', 'amount', 'paid_amount', 'status', 'payment_method', 'notes']),
            'institution_id' => $this->nullIfBlank($attributes['institution_id'] ?? null),
            'student_id' => $this->nullIfBlank($attributes['student_id'] ?? null),
            'issued_date' => $this->nullIfBlank($attributes['issued_date'] ?? null),
            'due_date' => $this->nullIfBlank($attributes['due_date'] ?? null),
            'paid_at' => $this->nullIfBlank($attributes['paid_at'] ?? null),
            'invoice_number' => $invoice?->invoice_number ?? $this->generateInvoiceNumber(),
            'updated_by' => Auth::id(),
        ];

        if (! $invoice) {
            $payload['created_by'] = Auth::id();
            $payload['paid_amount'] = 0;
        }

        $invoice ??= new AdministrationInvoice;
        $invoice->fill($payload)->save();

        if ($isCreating && $initialPaidAmount > 0) {
            $this->recordInvoicePayment($invoice, [
                'amount' => $initialPaidAmount,
                'payment_method' => $attributes['payment_method'] ?? null,
                'paid_at' => $attributes['paid_at'] ?? now(),
                'notes' => $attributes['notes'] ?? null,
            ]);
        }

        return $invoice->fresh(['institution', 'student']);
    }

    public function recordInvoicePayment(AdministrationInvoice $invoice, array $attributes): AdministrationInvoicePayment
    {
        $paymentAmount = (float) ($attributes['amount'] ?? 0);

        if ($paymentAmount <= 0) {
            throw ValidationException::withMessages([
                'paymentForm.paid_amount' => 'Nominal pembayaran harus lebih dari 0.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $attributes, $paymentAmount): AdministrationInvoicePayment {
            $invoice = AdministrationInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $invoiceAmount = (float) $invoice->amount;
            $currentPaidAmount = (float) $invoice->paid_amount;
            $remainingAmount = max(0, $invoiceAmount - $currentPaidAmount);

            if ($invoiceAmount > 0 && $paymentAmount > $remainingAmount) {
                throw ValidationException::withMessages([
                    'paymentForm.paid_amount' => 'Nominal pembayaran tidak boleh melebihi sisa tagihan.',
                ]);
            }

            $payment = $invoice->payments()->create([
                'amount' => $paymentAmount,
                'payment_method' => $this->nullIfBlank($attributes['payment_method'] ?? null),
                'paid_at' => $this->nullIfBlank($attributes['paid_at'] ?? null) ?? now(),
                'notes' => $this->nullIfBlank($attributes['notes'] ?? null),
                'recorded_by' => Auth::id(),
            ]);

            $newPaidAmount = (float) $invoice->paid_amount + $paymentAmount;

            $this->syncInvoicePaymentSummary($invoice, $newPaidAmount);
            app(FinanceService::class)->recordAdministrationInvoicePayment($payment);

            return $payment->fresh(['invoice.institution', 'invoice.student']);
        });
    }

    public function voidInvoicePayment(AdministrationInvoicePayment $payment, string $reason): AdministrationInvoicePayment
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'voidReason' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        if ($payment->voided_at !== null) {
            throw ValidationException::withMessages([
                'voidReason' => 'Pembayaran ini sudah dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($payment, $reason): AdministrationInvoicePayment {
            $payment = AdministrationInvoicePayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->voided_at !== null) {
                throw ValidationException::withMessages([
                    'voidReason' => 'Pembayaran ini sudah dibatalkan.',
                ]);
            }

            $invoice = AdministrationInvoice::query()->lockForUpdate()->findOrFail($payment->administration_invoice_id);

            $payment->forceFill([
                'voided_at' => now(),
                'void_reason' => $reason,
                'voided_by' => Auth::id(),
            ])->save();

            $this->syncInvoicePaymentSummary(
                $invoice,
                max(0, (float) $invoice->paid_amount - (float) $payment->amount)
            );
            app(FinanceService::class)->recordAdministrationInvoicePaymentVoid($payment);

            return $payment->fresh(['invoice.institution', 'invoice.student', 'voider']);
        });
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, errors: array<int, string>, ready_count: int}
     */
    public function previewInvoiceImport(string $csv): array
    {
        $parsed = $this->parseInvoiceCsv($csv);
        $preparedRows = [];
        $generalErrors = $parsed['errors'];
        $readyCount = 0;

        foreach ($parsed['rows'] as $index => $row) {
            $prepared = $this->prepareInvoiceImportRow($row, $index + 2);
            $preparedRows[] = $prepared;

            if ($prepared['ready']) {
                $readyCount++;
            }
        }

        return [
            'rows' => $preparedRows,
            'errors' => $generalErrors,
            'ready_count' => $readyCount,
        ];
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, errors: array<int, string>, imported_count: int}
     */
    public function importInvoicesFromCsv(string $csv): array
    {
        $preview = $this->previewInvoiceImport($csv);
        $importedCount = 0;

        foreach ($preview['rows'] as $row) {
            if (! ($row['ready'] ?? false)) {
                continue;
            }

            $this->upsertInvoice($row['payload']);
            $importedCount++;
        }

        return [
            'rows' => $preview['rows'],
            'errors' => $preview['errors'],
            'imported_count' => $importedCount,
        ];
    }

    public function upsertInventoryCategory(array $attributes, ?InventoryCategory $category = null): InventoryCategory
    {
        $category ??= new InventoryCategory;
        $category->fill(Arr::only($attributes, ['code', 'name', 'sort_order', 'is_active']))->save();

        return $category->fresh();
    }

    public function upsertInventoryItem(array $attributes, ?InventoryItem $item = null): InventoryItem
    {
        $item ??= new InventoryItem;
        $item->fill([
            ...Arr::only($attributes, ['name', 'barcode', 'location', 'unit_price', 'stock', 'condition', 'status', 'photo_path', 'notes']),
            'institution_id' => $this->nullIfBlank($attributes['institution_id'] ?? null),
            'category_id' => $this->nullIfBlank($attributes['category_id'] ?? null),
        ])->save();

        return $item->fresh(['institution', 'category']);
    }

    public function recordInventoryMovement(array $attributes, ?InventoryMovement $movement = null): InventoryMovement
    {
        $movement ??= new InventoryMovement;
        $movement->fill([
            ...Arr::only($attributes, ['inventory_item_id', 'movement_date', 'type', 'quantity', 'notes']),
            'created_by' => $movement->created_by ?? Auth::id(),
        ])->save();

        $item = InventoryItem::query()->findOrFail($attributes['inventory_item_id']);
        $quantity = (int) ($attributes['quantity'] ?? 0);
        $type = (string) ($attributes['type'] ?? 'in');

        $item->stock = $type === 'out'
            ? max(0, (int) $item->stock - $quantity)
            : ((int) $item->stock + $quantity);
        $item->save();

        return $movement->fresh(['item']);
    }

    public function upsertAnnouncementTemplate(array $attributes, ?AnnouncementTemplate $template = null): AnnouncementTemplate
    {
        $template ??= new AnnouncementTemplate;
        $template->fill(Arr::only($attributes, ['name', 'channel', 'subject', 'body', 'is_active']))->save();

        return $template->fresh();
    }

    public function upsertAnnouncement(array $attributes, ?Announcement $announcement = null): Announcement
    {
        $announcement ??= new Announcement;
        $announcement->fill([
            ...Arr::only($attributes, ['title', 'body', 'status', 'priority', 'recipient_type']),
            'institution_id' => $this->nullIfBlank($attributes['institution_id'] ?? null),
            'template_id' => $this->nullIfBlank($attributes['template_id'] ?? null),
            'published_at' => ($attributes['status'] ?? null) === AdministrationStatus::Published->value ? now() : ($announcement->published_at ?? null),
            'created_by' => $announcement->created_by ?? Auth::id(),
            'updated_by' => Auth::id(),
        ])->save();

        return $announcement->fresh(['institution', 'template']);
    }

    public function upsertDonationProgram(array $attributes, ?DonationProgram $program = null): DonationProgram
    {
        $program ??= new DonationProgram;
        $program->fill([
            ...Arr::only($attributes, ['title', 'description', 'target_amount', 'collected_amount', 'status', 'nominal_options']),
            'institution_id' => $this->nullIfBlank($attributes['institution_id'] ?? null),
            'start_date' => $this->nullIfBlank($attributes['start_date'] ?? null),
            'end_date' => $this->nullIfBlank($attributes['end_date'] ?? null),
        ])->save();

        return $program->fresh(['institution']);
    }

    public function upsertWhatsappMessage(array $attributes, ?WhatsappMessage $message = null): WhatsappMessage
    {
        $message ??= new WhatsappMessage;
        $message->fill([
            ...Arr::only($attributes, ['recipient_name', 'recipient_phone', 'message', 'status']),
            'scheduled_at' => $this->nullIfBlank($attributes['scheduled_at'] ?? null),
            'sent_at' => $this->nullIfBlank($attributes['sent_at'] ?? null),
            'created_by' => $message->created_by ?? Auth::id(),
        ])->save();

        return $message->fresh();
    }

    public function upsertGuestBook(array $attributes, ?GuestBook $guestBook = null): GuestBook
    {
        $guestBook ??= new GuestBook;
        $guestBook->fill([
            ...Arr::only($attributes, ['visit_date', 'pic_name', 'phone', 'institution_origin', 'purpose', 'guest_count', 'status', 'notes']),
            'institution_id' => $this->nullIfBlank($attributes['institution_id'] ?? null),
            'created_by' => $guestBook->created_by ?? Auth::id(),
        ])->save();

        return $guestBook->fresh(['institution']);
    }

    public function generateInvoiceNumber(): string
    {
        return 'ADM-INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    protected function nullIfBlank(mixed $value): mixed
    {
        return blank($value) ? null : $value;
    }

    protected function syncInvoicePaymentSummary(AdministrationInvoice $invoice, float $paidAmount): void
    {
        $latestPayment = $invoice->payments()
            ->active()
            ->latest('paid_at')
            ->latest()
            ->first();

        $invoice->forceFill([
            'paid_amount' => $paidAmount,
            'payment_method' => $latestPayment?->payment_method,
            'paid_at' => $latestPayment?->paid_at,
            'status' => $this->statusForPaidAmount($invoice, $paidAmount),
            'updated_by' => Auth::id(),
        ])->save();
    }

    protected function statusForPaidAmount(AdministrationInvoice $invoice, float $paidAmount): string
    {
        $invoiceAmount = (float) $invoice->amount;

        if ($invoiceAmount > 0 && $paidAmount >= $invoiceAmount) {
            return AdministrationStatus::Paid->value;
        }

        if ($paidAmount > 0) {
            return AdministrationStatus::Partial->value;
        }

        $currentStatus = $invoice->status instanceof AdministrationStatus
            ? $invoice->status->value
            : (string) $invoice->status;

        if (in_array($currentStatus, [AdministrationStatus::Paid->value, AdministrationStatus::Partial->value], true)) {
            return AdministrationStatus::Published->value;
        }

        return $currentStatus ?: AdministrationStatus::Published->value;
    }

    /**
     * @return array{header: array<int, string>, rows: array<int, array<string, string>>, errors: array<int, string>}
     */
    protected function parseInvoiceCsv(string $csv): array
    {
        $lines = collect(preg_split('/\r\n|\n|\r/', trim($csv)) ?: [])
            ->filter(fn (?string $line): bool => filled(trim((string) $line)))
            ->values();

        if ($lines->isEmpty()) {
            return [
                'header' => [],
                'rows' => [],
                'errors' => ['CSV kosong. Isi minimal header dan satu baris data.'],
            ];
        }

        $header = $this->normalizeHeader(str_getcsv((string) $lines->first()));
        $required = ['institution_code', 'title', 'amount', 'due_date'];
        $missing = array_values(array_diff($required, $header));

        if ($missing !== []) {
            return [
                'header' => $header,
                'rows' => [],
                'errors' => ['Header CSV wajib: '.implode(', ', $required).'. Kurang: '.implode(', ', $missing).'.'],
            ];
        }

        $rows = $lines
            ->slice(1)
            ->map(function (string $line) use ($header): array {
                $values = str_getcsv($line);
                $values = array_pad($values, count($header), '');

                return collect($header)
                    ->mapWithKeys(fn (string $column, int $index): array => [$column => trim((string) ($values[$index] ?? ''))])
                    ->all();
            })
            ->all();

        return [
            'header' => $header,
            'rows' => $rows,
            'errors' => [],
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, mixed>
     */
    protected function prepareInvoiceImportRow(array $row, int $rowNumber): array
    {
        $errors = [];
        $institution = null;
        $student = null;

        $institutionCode = trim((string) ($row['institution_code'] ?? ''));
        $studentNis = trim((string) ($row['student_nis'] ?? ''));
        $studentNisn = trim((string) ($row['student_nisn'] ?? ''));
        $studentName = trim((string) ($row['student_name'] ?? ''));
        $title = trim((string) ($row['title'] ?? ''));
        $amount = trim((string) ($row['amount'] ?? ''));
        $dueDate = trim((string) ($row['due_date'] ?? ''));
        $issuedDate = trim((string) ($row['issued_date'] ?? ''));
        $description = trim((string) ($row['description'] ?? ''));
        $notes = trim((string) ($row['notes'] ?? ''));

        if ($institutionCode === '') {
            $errors[] = 'Kode instansi wajib diisi.';
        } else {
            $institution = StaffInstitution::query()->where('code', $institutionCode)->first();
            if (! $institution) {
                $errors[] = 'Kode instansi tidak ditemukan.';
            }
        }

        if ($title === '') {
            $errors[] = 'Judul tagihan wajib diisi.';
        }

        if ($amount === '' || ! is_numeric($amount) || (float) $amount < 0) {
            $errors[] = 'Nominal tagihan harus berupa angka >= 0.';
        }

        if ($dueDate === '' || ! strtotime($dueDate)) {
            $errors[] = 'Tanggal jatuh tempo tidak valid.';
        }

        if ($issuedDate !== '' && ! strtotime($issuedDate)) {
            $errors[] = 'Tanggal terbit tidak valid.';
        }

        if ($institution && ($studentNis !== '' || $studentNisn !== '' || $studentName !== '')) {
            $student = $this->findImportStudent($institution->id, $studentNis, $studentNisn, $studentName);

            if (! $student) {
                $errors[] = 'Siswa tidak ditemukan untuk referensi NIS/NISN/nama yang diberikan.';
            }
        }

        $payload = [
            'institution_id' => $institution?->id,
            'student_id' => $student?->id,
            'title' => $title,
            'description' => $description,
            'amount' => $amount === '' ? 0 : (float) $amount,
            'paid_amount' => 0,
            'issued_date' => $issuedDate !== '' ? date('Y-m-d', strtotime($issuedDate)) : now()->format('Y-m-d'),
            'due_date' => $dueDate !== '' && strtotime($dueDate) ? date('Y-m-d', strtotime($dueDate)) : null,
            'status' => AdministrationStatus::Published->value,
            'payment_method' => '',
            'notes' => $notes,
        ];

        return [
            'row_number' => $rowNumber,
            'institution_code' => $institutionCode,
            'institution_name' => $institution?->name,
            'student_reference' => $studentNis ?: ($studentNisn ?: $studentName),
            'student_name' => $student?->full_name,
            'title' => $title,
            'amount' => $payload['amount'],
            'due_date' => $payload['due_date'],
            'status' => $payload['status'],
            'ready' => $errors === [],
            'errors' => $errors,
            'payload' => $payload,
        ];
    }

    protected function findImportStudent(string $institutionId, string $nis, string $nisn, string $fullName): ?Student
    {
        return Student::query()
            ->where('institution_id', $institutionId)
            ->when($nis !== '', fn ($query) => $query->where('nis', $nis))
            ->when($nis === '' && $nisn !== '', fn ($query) => $query->where('nisn', $nisn))
            ->when($nis === '' && $nisn === '' && $fullName !== '', fn ($query) => $query->where('full_name', $fullName))
            ->first();
    }

    /**
     * @param  array<int, string>  $header
     * @return array<int, string>
     */
    protected function normalizeHeader(array $header): array
    {
        return collect($header)
            ->map(fn (string $column): string => Str::of($column)->trim()->lower()->replace(' ', '_')->value())
            ->all();
    }
}
