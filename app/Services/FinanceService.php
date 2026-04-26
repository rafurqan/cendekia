<?php

namespace App\Services;

use App\Enums\FinanceAccountType;
use App\Enums\FinanceJournalStatus;
use App\Enums\FinanceNormalBalance;
use App\Enums\FinanceTransactionType;
use App\Models\AdministrationInvoicePayment;
use App\Models\FinanceAccount;
use App\Models\FinanceJournalEntry;
use App\Models\PpdbRegistrationPayment;
use App\Models\StaffInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    /**
     * @return array{cash: FinanceAccount, income: FinanceAccount, ppdb_income: FinanceAccount, expense: FinanceAccount}
     */
    public function ensureDefaultAccounts(?StaffInstitution $institution = null): array
    {
        $suffix = $institution?->code ? Str::upper(Str::replace('-', '_', $institution->code)) : 'UMUM';
        $institutionId = $institution?->id;
        $institutionName = $institution?->name ?? 'Umum';

        return [
            'cash' => FinanceAccount::query()->updateOrCreate(
                ['institution_id' => $institutionId, 'code' => 'KAS-'.$suffix],
                [
                    'name' => 'Kas Operasional - '.$institutionName,
                    'type' => FinanceAccountType::Asset->value,
                    'normal_balance' => FinanceNormalBalance::Debit->value,
                    'is_cash' => true,
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 10,
                ],
            ),
            'income' => FinanceAccount::query()->updateOrCreate(
                ['institution_id' => $institutionId, 'code' => 'PEND-ADM-'.$suffix],
                [
                    'name' => 'Pendapatan Administrasi - '.$institutionName,
                    'type' => FinanceAccountType::Income->value,
                    'normal_balance' => FinanceNormalBalance::Credit->value,
                    'is_cash' => false,
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 20,
                ],
            ),
            'ppdb_income' => FinanceAccount::query()->updateOrCreate(
                ['institution_id' => $institutionId, 'code' => 'PEND-PPDB-'.$suffix],
                [
                    'name' => 'Pendapatan PPDB - '.$institutionName,
                    'type' => FinanceAccountType::Income->value,
                    'normal_balance' => FinanceNormalBalance::Credit->value,
                    'is_cash' => false,
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 25,
                ],
            ),
            'expense' => FinanceAccount::query()->updateOrCreate(
                ['institution_id' => $institutionId, 'code' => 'BEBAN-OPS-'.$suffix],
                [
                    'name' => 'Beban Operasional - '.$institutionName,
                    'type' => FinanceAccountType::Expense->value,
                    'normal_balance' => FinanceNormalBalance::Debit->value,
                    'is_cash' => false,
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 30,
                ],
            ),
        ];
    }

    public function ensureDefaultAccountsForActiveInstitutions(): void
    {
        StaffInstitution::query()
            ->active()
            ->orderBy('sort_order')
            ->get()
            ->each(fn (StaffInstitution $institution) => $this->ensureDefaultAccounts($institution));
    }

    public function postCashTransaction(array $attributes): FinanceJournalEntry
    {
        $amount = (float) ($attributes['amount'] ?? 0);
        $type = (string) ($attributes['type'] ?? FinanceTransactionType::Income->value);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'form.amount' => 'Nominal transaksi harus lebih dari 0.',
            ]);
        }

        if (! in_array($type, [FinanceTransactionType::Income->value, FinanceTransactionType::Expense->value], true)) {
            throw ValidationException::withMessages([
                'form.type' => 'Jenis transaksi tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($attributes, $amount, $type): FinanceJournalEntry {
            $cashAccount = FinanceAccount::query()
                ->lockForUpdate()
                ->active()
                ->cash()
                ->findOrFail((string) ($attributes['cash_account_id'] ?? ''));

            $counterpartAccount = FinanceAccount::query()
                ->lockForUpdate()
                ->active()
                ->findOrFail((string) ($attributes['counterpart_account_id'] ?? ''));

            if ($cashAccount->is($counterpartAccount)) {
                throw ValidationException::withMessages([
                    'form.counterpart_account_id' => 'Akun lawan tidak boleh sama dengan akun kas.',
                ]);
            }

            if ($type === FinanceTransactionType::Income->value && $counterpartAccount->type !== FinanceAccountType::Income) {
                throw ValidationException::withMessages([
                    'form.counterpart_account_id' => 'Pemasukan harus memakai akun pendapatan sebagai akun lawan.',
                ]);
            }

            if ($type === FinanceTransactionType::Expense->value && $counterpartAccount->type !== FinanceAccountType::Expense) {
                throw ValidationException::withMessages([
                    'form.counterpart_account_id' => 'Pengeluaran harus memakai akun beban sebagai akun lawan.',
                ]);
            }

            $description = trim((string) ($attributes['description'] ?? ''));

            if ($description === '') {
                throw ValidationException::withMessages([
                    'form.description' => 'Keterangan transaksi wajib diisi.',
                ]);
            }

            $lines = $type === FinanceTransactionType::Income->value
                ? [
                    ['account' => $cashAccount, 'debit' => $amount, 'credit' => 0],
                    ['account' => $counterpartAccount, 'debit' => 0, 'credit' => $amount],
                ]
                : [
                    ['account' => $counterpartAccount, 'debit' => $amount, 'credit' => 0],
                    ['account' => $cashAccount, 'debit' => 0, 'credit' => $amount],
                ];

            return $this->createPostedEntry([
                ...Arr::only($attributes, ['institution_id', 'payment_method', 'notes']),
                'entry_date' => $attributes['entry_date'] ?? now()->format('Y-m-d'),
                'type' => $type,
                'amount' => $amount,
                'description' => $description,
            ], $lines);
        });
    }

    public function recordAdministrationInvoicePayment(AdministrationInvoicePayment $payment): ?FinanceJournalEntry
    {
        $payment->loadMissing(['invoice.institution', 'invoice.student']);

        if ($payment->voided_at !== null) {
            return null;
        }

        $existing = $this->entryForSource($payment, 'invoice_payment_recorded');

        if ($existing) {
            return $existing;
        }

        $defaults = $this->ensureDefaultAccounts($payment->invoice?->institution);
        $amount = (float) $payment->amount;

        return DB::transaction(function () use ($payment, $defaults, $amount): FinanceJournalEntry {
            $cashAccount = FinanceAccount::query()->lockForUpdate()->findOrFail($defaults['cash']->id);
            $incomeAccount = FinanceAccount::query()->lockForUpdate()->findOrFail($defaults['income']->id);
            $description = 'Pembayaran tagihan '.$payment->invoice?->invoice_number;

            return $this->createPostedEntry([
                'institution_id' => $payment->invoice?->institution_id,
                'entry_date' => ($payment->paid_at ?? now())->format('Y-m-d'),
                'type' => FinanceTransactionType::Income->value,
                'amount' => $amount,
                'payment_method' => $payment->payment_method,
                'source_type' => AdministrationInvoicePayment::class,
                'source_id' => $payment->id,
                'source_action' => 'invoice_payment_recorded',
                'description' => $description,
                'notes' => $payment->notes,
                'created_by' => $payment->recorded_by ?? Auth::id(),
            ], [
                ['account' => $cashAccount, 'debit' => $amount, 'credit' => 0],
                ['account' => $incomeAccount, 'debit' => 0, 'credit' => $amount],
            ]);
        });
    }

    public function recordPpdbRegistrationPayment(PpdbRegistrationPayment $payment): ?FinanceJournalEntry
    {
        $payment->loadMissing(['registration.institution']);

        if ($payment->voided_at !== null) {
            return null;
        }

        $existing = $this->entryForSource($payment, 'ppdb_payment_recorded');

        if ($existing) {
            return $existing;
        }

        $defaults = $this->ensureDefaultAccounts($payment->registration?->institution);
        $amount = (float) $payment->amount;

        return DB::transaction(function () use ($payment, $defaults, $amount): FinanceJournalEntry {
            $cashAccount = FinanceAccount::query()->lockForUpdate()->findOrFail($defaults['cash']->id);
            $incomeAccount = FinanceAccount::query()->lockForUpdate()->findOrFail($defaults['ppdb_income']->id);
            $description = 'Pembayaran PPDB '.$payment->registration?->registration_number;

            return $this->createPostedEntry([
                'institution_id' => $payment->registration?->institution_id,
                'entry_date' => ($payment->paid_at ?? now())->format('Y-m-d'),
                'type' => FinanceTransactionType::Income->value,
                'amount' => $amount,
                'payment_method' => $payment->payment_method,
                'source_type' => PpdbRegistrationPayment::class,
                'source_id' => $payment->id,
                'source_action' => 'ppdb_payment_recorded',
                'description' => $description,
                'notes' => $payment->notes,
                'created_by' => $payment->recorded_by ?? Auth::id(),
            ], [
                ['account' => $cashAccount, 'debit' => $amount, 'credit' => 0],
                ['account' => $incomeAccount, 'debit' => 0, 'credit' => $amount],
            ]);
        });
    }

    public function recordPpdbRegistrationPaymentVoid(PpdbRegistrationPayment $payment): ?FinanceJournalEntry
    {
        $payment->loadMissing(['registration.institution']);

        if (! $this->entryForSource($payment, 'ppdb_payment_recorded')) {
            return null;
        }

        $existing = $this->entryForSource($payment, 'ppdb_payment_voided');

        if ($existing) {
            return $existing;
        }

        $defaults = $this->ensureDefaultAccounts($payment->registration?->institution);
        $amount = (float) $payment->amount;

        return DB::transaction(function () use ($payment, $defaults, $amount): FinanceJournalEntry {
            $cashAccount = FinanceAccount::query()->lockForUpdate()->findOrFail($defaults['cash']->id);
            $incomeAccount = FinanceAccount::query()->lockForUpdate()->findOrFail($defaults['ppdb_income']->id);

            return $this->createPostedEntry([
                'institution_id' => $payment->registration?->institution_id,
                'entry_date' => ($payment->voided_at ?? now())->format('Y-m-d'),
                'type' => FinanceTransactionType::Reversal->value,
                'amount' => $amount,
                'payment_method' => $payment->payment_method,
                'source_type' => PpdbRegistrationPayment::class,
                'source_id' => $payment->id,
                'source_action' => 'ppdb_payment_voided',
                'description' => 'Koreksi pembatalan pembayaran PPDB '.$payment->registration?->registration_number,
                'notes' => $payment->void_reason,
                'created_by' => $payment->voided_by ?? Auth::id(),
            ], [
                ['account' => $incomeAccount, 'debit' => $amount, 'credit' => 0],
                ['account' => $cashAccount, 'debit' => 0, 'credit' => $amount],
            ]);
        });
    }

    public function recordAdministrationInvoicePaymentVoid(AdministrationInvoicePayment $payment): ?FinanceJournalEntry
    {
        $payment->loadMissing(['invoice.institution', 'invoice.student']);

        if (! $this->entryForSource($payment, 'invoice_payment_recorded')) {
            return null;
        }

        $existing = $this->entryForSource($payment, 'invoice_payment_voided');

        if ($existing) {
            return $existing;
        }

        $defaults = $this->ensureDefaultAccounts($payment->invoice?->institution);
        $amount = (float) $payment->amount;

        return DB::transaction(function () use ($payment, $defaults, $amount): FinanceJournalEntry {
            $cashAccount = FinanceAccount::query()->lockForUpdate()->findOrFail($defaults['cash']->id);
            $incomeAccount = FinanceAccount::query()->lockForUpdate()->findOrFail($defaults['income']->id);

            return $this->createPostedEntry([
                'institution_id' => $payment->invoice?->institution_id,
                'entry_date' => ($payment->voided_at ?? now())->format('Y-m-d'),
                'type' => FinanceTransactionType::Reversal->value,
                'amount' => $amount,
                'payment_method' => $payment->payment_method,
                'source_type' => AdministrationInvoicePayment::class,
                'source_id' => $payment->id,
                'source_action' => 'invoice_payment_voided',
                'description' => 'Koreksi pembatalan pembayaran '.$payment->invoice?->invoice_number,
                'notes' => $payment->void_reason,
                'created_by' => $payment->voided_by ?? Auth::id(),
            ], [
                ['account' => $incomeAccount, 'debit' => $amount, 'credit' => 0],
                ['account' => $cashAccount, 'debit' => 0, 'credit' => $amount],
            ]);
        });
    }

    /**
     * @param  array<int, array{account: FinanceAccount, debit: float|int, credit: float|int}>  $lines
     */
    protected function createPostedEntry(array $attributes, array $lines): FinanceJournalEntry
    {
        $entry = FinanceJournalEntry::query()->create([
            'institution_id' => $this->nullIfBlank($attributes['institution_id'] ?? null),
            'entry_number' => $attributes['entry_number'] ?? $this->generateEntryNumber(),
            'entry_date' => $attributes['entry_date'] ?? now()->format('Y-m-d'),
            'type' => $attributes['type'],
            'status' => FinanceJournalStatus::Posted->value,
            'amount' => $attributes['amount'],
            'payment_method' => $this->nullIfBlank($attributes['payment_method'] ?? null),
            'source_type' => $this->nullIfBlank($attributes['source_type'] ?? null),
            'source_id' => $this->nullIfBlank($attributes['source_id'] ?? null),
            'source_action' => $this->nullIfBlank($attributes['source_action'] ?? null),
            'description' => $attributes['description'],
            'notes' => $this->nullIfBlank($attributes['notes'] ?? null),
            'created_by' => $attributes['created_by'] ?? Auth::id(),
        ]);

        foreach ($lines as $line) {
            $account = $line['account'];
            $debit = (float) $line['debit'];
            $credit = (float) $line['credit'];

            $entry->lines()->create([
                'finance_account_id' => $account->id,
                'debit' => $debit,
                'credit' => $credit,
                'description' => $entry->description,
            ]);

            $this->applyBalance($account, $debit, $credit);
        }

        return $entry->fresh(['institution', 'lines.account']);
    }

    protected function applyBalance(FinanceAccount $account, float $debit, float $credit): void
    {
        $change = $account->normal_balance === FinanceNormalBalance::Debit
            ? $debit - $credit
            : $credit - $debit;

        $account->forceFill([
            'current_balance' => (float) $account->current_balance + $change,
        ])->save();
    }

    protected function entryForSource(Model $source, string $action): ?FinanceJournalEntry
    {
        return FinanceJournalEntry::query()
            ->where('source_type', $source::class)
            ->where('source_id', $source->id)
            ->where('source_action', $action)
            ->first();
    }

    public function generateEntryNumber(): string
    {
        return 'FIN-JRN-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    protected function nullIfBlank(mixed $value): mixed
    {
        return blank($value) ? null : $value;
    }
}
