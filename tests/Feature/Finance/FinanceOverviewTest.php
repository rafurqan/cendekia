<?php

namespace Tests\Feature\Finance;

use App\Enums\AdministrationStatus;
use App\Enums\FinanceTransactionType;
use App\Enums\RoleName;
use App\Livewire\Finance\Overview;
use App\Livewire\Finance\TransactionsIndex;
use App\Models\AdministrationInvoice;
use App\Models\AdministrationInvoicePayment;
use App\Models\DonationProgram;
use App\Models\FinanceAccount;
use App\Models\FinanceJournalEntry;
use App\Models\StaffInstitution;
use App\Models\User;
use App\Services\AdministrationService;
use Database\Seeders\FinanceFoundationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(FinanceFoundationSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_authorized_user_can_view_read_only_finance_overview(): void
    {
        $this->actingAs($this->admin)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Ringkasan Keuangan')
            ->assertSee('Transaksi awal aktif')
            ->assertSeeLivewire(Overview::class);
    }

    public function test_authorized_user_can_view_finance_transactions_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('finance.transactions.index'))
            ->assertOk()
            ->assertSee('Transaksi Keuangan')
            ->assertSeeLivewire(TransactionsIndex::class);
    }

    public function test_finance_overview_summarizes_administration_finance_sources(): void
    {
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();

        $invoice = AdministrationInvoice::query()->create([
            'institution_id' => $institution->id,
            'invoice_number' => 'ADM-FIN-001',
            'title' => 'SPP Keuangan',
            'amount' => 1000000,
            'paid_amount' => 400000,
            'issued_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'paid_at' => now(),
            'status' => AdministrationStatus::Partial->value,
        ]);

        AdministrationInvoicePayment::query()->create([
            'administration_invoice_id' => $invoice->id,
            'amount' => 400000,
            'payment_method' => 'Transfer',
            'paid_at' => now(),
        ]);

        AdministrationInvoicePayment::query()->create([
            'administration_invoice_id' => $invoice->id,
            'amount' => 100000,
            'payment_method' => 'Salah Input',
            'paid_at' => now()->subDay(),
            'voided_at' => now(),
            'void_reason' => 'Tidak masuk ringkasan keuangan aktif.',
            'voided_by' => $this->admin->id,
        ]);

        DonationProgram::query()->create([
            'institution_id' => $institution->id,
            'title' => 'Donasi Perpustakaan',
            'target_amount' => 5000000,
            'collected_amount' => 1250000,
            'status' => AdministrationStatus::Active->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Overview::class)
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rp 400.000')
            ->assertSee('Rp 600.000')
            ->assertSee('SPP Keuangan')
            ->assertDontSee('Salah Input')
            ->assertSee('Donasi Perpustakaan')
            ->assertSee('SD Primanus');
    }

    public function test_admin_can_record_manual_cash_income_and_expense(): void
    {
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $cashAccount = FinanceAccount::query()->where('institution_id', $institution->id)->where('is_cash', true)->firstOrFail();
        $incomeAccount = FinanceAccount::query()->where('institution_id', $institution->id)->where('type', 'income')->firstOrFail();
        $expenseAccount = FinanceAccount::query()->where('institution_id', $institution->id)->where('type', 'expense')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(TransactionsIndex::class)
            ->set('form.institution_id', $institution->id)
            ->set('form.type', FinanceTransactionType::Income->value)
            ->set('form.entry_date', now()->format('Y-m-d'))
            ->set('form.amount', 500000)
            ->set('form.cash_account_id', $cashAccount->id)
            ->set('form.counterpart_account_id', $incomeAccount->id)
            ->set('form.payment_method', 'Tunai')
            ->set('form.description', 'Pemasukan kas awal')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(TransactionsIndex::class)
            ->set('form.institution_id', $institution->id)
            ->set('form.type', FinanceTransactionType::Expense->value)
            ->set('form.entry_date', now()->format('Y-m-d'))
            ->set('form.amount', 125000)
            ->set('form.cash_account_id', $cashAccount->id)
            ->set('form.counterpart_account_id', $expenseAccount->id)
            ->set('form.payment_method', 'Tunai')
            ->set('form.description', 'Pembelian ATK')
            ->call('save')
            ->assertHasNoErrors();

        $cashAccount->refresh();

        $this->assertSame('375000.00', $cashAccount->current_balance);
        $this->assertSame(2, FinanceJournalEntry::query()->posted()->count());
        $this->assertDatabaseHas('finance_journal_entries', [
            'description' => 'Pemasukan kas awal',
            'type' => FinanceTransactionType::Income->value,
        ]);
        $this->assertDatabaseHas('finance_journal_entries', [
            'description' => 'Pembelian ATK',
            'type' => FinanceTransactionType::Expense->value,
        ]);
    }

    public function test_invoice_payment_posts_and_voids_finance_journal(): void
    {
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $invoice = AdministrationInvoice::query()->create([
            'institution_id' => $institution->id,
            'invoice_number' => 'ADM-FIN-JRN-001',
            'title' => 'SPP Auto Jurnal',
            'amount' => 300000,
            'paid_amount' => 0,
            'issued_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'status' => AdministrationStatus::Published->value,
        ]);

        $this->actingAs($this->admin);

        $payment = app(AdministrationService::class)->recordInvoicePayment($invoice, [
            'amount' => 300000,
            'payment_method' => 'Transfer',
            'paid_at' => now(),
            'notes' => 'Pembayaran dari administrasi',
        ]);

        $cashAccount = FinanceAccount::query()->where('institution_id', $institution->id)->where('is_cash', true)->firstOrFail();
        $this->assertSame('300000.00', $cashAccount->current_balance);
        $this->assertDatabaseHas('finance_journal_entries', [
            'source_id' => $payment->id,
            'source_action' => 'invoice_payment_recorded',
            'type' => FinanceTransactionType::Income->value,
            'amount' => '300000.00',
        ]);

        app(AdministrationService::class)->voidInvoicePayment($payment->fresh(), 'Salah input pembayaran');

        $cashAccount->refresh();

        $this->assertSame('0.00', $cashAccount->current_balance);
        $this->assertDatabaseHas('finance_journal_entries', [
            'source_id' => $payment->id,
            'source_action' => 'invoice_payment_voided',
            'type' => FinanceTransactionType::Reversal->value,
            'amount' => '300000.00',
        ]);
    }

    public function test_navigation_shows_finance_entries_for_admin(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Keuangan');
        $response->assertSee('Ringkasan');
        $response->assertSee('Transaksi');
    }
}
