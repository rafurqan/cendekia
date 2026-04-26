<?php

namespace Tests\Feature\Administration;

use App\Enums\AdministrationStatus;
use App\Enums\RoleName;
use App\Livewire\Administration\AnnouncementsIndex;
use App\Livewire\Administration\DonationsIndex;
use App\Livewire\Administration\GuestBooksIndex;
use App\Livewire\Administration\InventoryIndex;
use App\Livewire\Administration\InvoiceCreateIndex;
use App\Livewire\Administration\InvoicePaymentsIndex;
use App\Livewire\Administration\InvoicesIndex;
use App\Livewire\Administration\WhatsappIndex;
use App\Models\AdministrationInvoice;
use App\Models\AdministrationInvoicePayment;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\User;
use App\Services\AdministrationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_authorized_user_can_open_all_administration_pages(): void
    {
        $this->actingAs($this->admin)
            ->get(route('administration.invoices.index'))
            ->assertOk()
            ->assertSeeLivewire(InvoicesIndex::class);

        $this->actingAs($this->admin)
            ->get(route('administration.invoices.create'))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('administration.invoices.payments'))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('administration.invoices.recap'))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('administration.invoices.debts'))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('administration.inventory.index'))
            ->assertOk()
            ->assertSeeLivewire(InventoryIndex::class);

        $this->actingAs($this->admin)
            ->get(route('administration.announcements.index'))
            ->assertOk()
            ->assertSeeLivewire(AnnouncementsIndex::class);

        $this->actingAs($this->admin)
            ->get(route('administration.donations.index'))
            ->assertOk()
            ->assertSeeLivewire(DonationsIndex::class);

        $this->actingAs($this->admin)
            ->get(route('administration.whatsapp.index'))
            ->assertOk()
            ->assertSeeLivewire(WhatsappIndex::class);

        $this->actingAs($this->admin)
            ->get(route('administration.guest-books.index'))
            ->assertOk()
            ->assertSeeLivewire(GuestBooksIndex::class);
    }

    public function test_admin_can_create_invoice_and_guest_book_entries(): void
    {
        $institutionId = StaffInstitution::query()->firstOrFail()->id;

        $this->actingAs($this->admin);

        Livewire::test(InvoicesIndex::class)
            ->call('create')
            ->set('form.institution_id', $institutionId)
            ->set('form.title', 'Tagihan Ujian Tengah Semester')
            ->set('form.amount', 300000)
            ->set('form.paid_amount', 0)
            ->set('form.issued_date', now()->format('Y-m-d'))
            ->set('form.due_date', now()->addDays(7)->format('Y-m-d'))
            ->set('form.status', AdministrationStatus::Draft->value)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('administration_invoices', [
            'title' => 'Tagihan Ujian Tengah Semester',
        ]);

        Livewire::test(GuestBooksIndex::class)
            ->call('create')
            ->set('form.institution_id', $institutionId)
            ->set('form.visit_date', now()->format('Y-m-d'))
            ->set('form.pic_name', 'Mitra Pendidikan')
            ->set('form.purpose', 'Koordinasi program kolaborasi')
            ->set('form.guest_count', 3)
            ->set('form.status', AdministrationStatus::Open->value)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('guest_books', [
            'pic_name' => 'Mitra Pendidikan',
            'guest_count' => 3,
        ]);
    }

    public function test_admin_can_preview_and_import_invoices_from_csv(): void
    {
        $institution = StaffInstitution::query()->firstOrFail();
        $student = Student::query()->create([
            'institution_id' => $institution->id,
            'full_name' => 'Siswa Import Administrasi',
            'nis' => 'SIS-ADM-001',
            'nisn' => '0099001100',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin);

        $csv = implode("\n", [
            'institution_code,student_nis,title,amount,due_date,issued_date,description',
            sprintf('%s,%s,SPP Mei,450000,%s,%s,Tagihan bulanan', $institution->code, $student->nis, now()->addDays(10)->format('Y-m-d'), now()->format('Y-m-d')),
            sprintf('%s,,DSP,1250000,%s,%s,Tagihan tanpa siswa spesifik', $institution->code, now()->addDays(14)->format('Y-m-d'), now()->format('Y-m-d')),
            'kode-salah,,Baris Gagal,100000,2026-05-30,2026-05-01,Instansi tidak valid',
        ]);

        Livewire::test(InvoiceCreateIndex::class)
            ->set('importCsv', $csv)
            ->call('previewImport')
            ->assertHasNoErrors()
            ->assertSet('importReadyCount', 2)
            ->assertSee('Siap import')
            ->assertSee('Perlu perbaikan')
            ->call('importCsv')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('administration_invoices', [
            'title' => 'SPP Mei',
            'institution_id' => $institution->id,
            'student_id' => $student->id,
            'status' => AdministrationStatus::Published->value,
        ]);

        $this->assertDatabaseHas('administration_invoices', [
            'title' => 'DSP',
            'institution_id' => $institution->id,
            'student_id' => null,
            'status' => AdministrationStatus::Published->value,
        ]);

        $this->assertDatabaseMissing('administration_invoices', [
            'title' => 'Baris Gagal',
        ]);
    }

    public function test_admin_can_download_invoice_import_template(): void
    {
        $this->actingAs($this->admin)
            ->get(route('administration.invoices.template'))
            ->assertOk()
            ->assertDownload('template-import-tagihan.csv');
    }

    public function test_admin_can_preview_and_import_invoices_from_uploaded_csv_file(): void
    {
        $institution = StaffInstitution::query()->firstOrFail();
        $student = Student::query()->create([
            'institution_id' => $institution->id,
            'full_name' => 'Siswa Upload Administrasi',
            'nis' => 'SIS-ADM-UPL-001',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin);

        $csv = implode("\n", [
            'institution_code,student_nis,title,amount,due_date,issued_date,description',
            sprintf('%s,%s,SPP Upload,550000,%s,%s,Tagihan dari file', $institution->code, $student->nis, now()->addDays(10)->format('Y-m-d'), now()->format('Y-m-d')),
        ]);

        Livewire::test(InvoiceCreateIndex::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('tagihan.csv', $csv))
            ->call('previewImportFile')
            ->assertHasNoErrors()
            ->assertSet('importReadyCount', 1)
            ->assertSee('Siap import')
            ->call('importUploadedCsv')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('administration_invoices', [
            'title' => 'SPP Upload',
            'institution_id' => $institution->id,
            'student_id' => $student->id,
            'status' => AdministrationStatus::Published->value,
        ]);
    }

    public function test_admin_can_record_invoice_payment_quickly(): void
    {
        $institutionId = StaffInstitution::query()->firstOrFail()->id;
        $invoice = AdministrationInvoice::query()->create([
            'institution_id' => $institutionId,
            'invoice_number' => 'ADM-INV-PAY-001',
            'title' => 'Tagihan Pembayaran Cepat',
            'amount' => 500000,
            'paid_amount' => 0,
            'issued_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'status' => AdministrationStatus::Published->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(InvoicesIndex::class)
            ->call('openPaymentForm', $invoice->id)
            ->set('paymentForm.paid_amount', 500000)
            ->set('paymentForm.payment_method', 'Tunai')
            ->set('paymentForm.paid_at', now()->format('Y-m-d\TH:i'))
            ->call('savePayment')
            ->assertHasNoErrors();

        $invoice->refresh();

        $this->assertSame(AdministrationStatus::Paid, $invoice->status);
        $this->assertSame('500000.00', $invoice->paid_amount);
        $this->assertSame('Tunai', $invoice->payment_method);
        $this->assertDatabaseHas('administration_invoice_payments', [
            'administration_invoice_id' => $invoice->id,
            'amount' => '500000.00',
            'payment_method' => 'Tunai',
        ]);
    }

    public function test_admin_can_record_invoice_partial_payment_history(): void
    {
        $institutionId = StaffInstitution::query()->firstOrFail()->id;
        $invoice = AdministrationInvoice::query()->create([
            'institution_id' => $institutionId,
            'invoice_number' => 'ADM-INV-PAY-002',
            'title' => 'Tagihan Cicilan',
            'amount' => 500000,
            'paid_amount' => 0,
            'issued_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'status' => AdministrationStatus::Published->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(InvoicesIndex::class)
            ->call('openPaymentForm', $invoice->id)
            ->set('paymentForm.paid_amount', 200000)
            ->set('paymentForm.payment_method', 'Transfer')
            ->set('paymentForm.paid_at', now()->format('Y-m-d\TH:i'))
            ->call('savePayment')
            ->assertHasNoErrors();

        $invoice->refresh();

        $this->assertSame(AdministrationStatus::Partial, $invoice->status);
        $this->assertSame('200000.00', $invoice->paid_amount);
        $this->assertSame(1, AdministrationInvoicePayment::query()->where('administration_invoice_id', $invoice->id)->count());

        Livewire::test(InvoicesIndex::class)
            ->call('openPaymentForm', $invoice->id)
            ->set('paymentForm.paid_amount', 300000)
            ->set('paymentForm.payment_method', 'Tunai')
            ->set('paymentForm.paid_at', now()->format('Y-m-d\TH:i'))
            ->call('savePayment')
            ->assertHasNoErrors();

        $invoice->refresh();

        $this->assertSame(AdministrationStatus::Paid, $invoice->status);
        $this->assertSame('500000.00', $invoice->paid_amount);
        $this->assertSame(2, AdministrationInvoicePayment::query()->where('administration_invoice_id', $invoice->id)->count());
    }

    public function test_admin_can_void_invoice_payment_with_reason(): void
    {
        $institutionId = StaffInstitution::query()->firstOrFail()->id;
        $invoice = AdministrationInvoice::query()->create([
            'institution_id' => $institutionId,
            'invoice_number' => 'ADM-INV-VOID-001',
            'title' => 'Tagihan Koreksi Pembayaran',
            'amount' => 500000,
            'paid_amount' => 0,
            'issued_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'status' => AdministrationStatus::Published->value,
        ]);

        $this->actingAs($this->admin);

        $service = app(AdministrationService::class);
        $payment = $service->recordInvoicePayment($invoice, [
            'amount' => 200000,
            'payment_method' => 'Transfer',
            'paid_at' => now()->subDay(),
            'notes' => 'Cicilan pertama',
        ]);
        $service->recordInvoicePayment($invoice->fresh(), [
            'amount' => 300000,
            'payment_method' => 'Tunai',
            'paid_at' => now(),
            'notes' => 'Pelunasan',
        ]);

        Livewire::test(InvoicePaymentsIndex::class)
            ->call('confirmVoidPayment', $payment->id)
            ->set('voidReason', 'Pembayaran tercatat ganda')
            ->call('voidPayment')
            ->assertHasNoErrors()
            ->assertSet('showVoidModal', false);

        $invoice->refresh();
        $payment->refresh();

        $this->assertSame(AdministrationStatus::Partial, $invoice->status);
        $this->assertSame('300000.00', $invoice->paid_amount);
        $this->assertSame('Tunai', $invoice->payment_method);
        $this->assertNotNull($payment->voided_at);
        $this->assertSame('Pembayaran tercatat ganda', $payment->void_reason);
        $this->assertSame($this->admin->id, $payment->voided_by);
    }

    public function test_void_invoice_payment_requires_reason_and_rejects_duplicate_void(): void
    {
        $institutionId = StaffInstitution::query()->firstOrFail()->id;
        $invoice = AdministrationInvoice::query()->create([
            'institution_id' => $institutionId,
            'invoice_number' => 'ADM-INV-VOID-002',
            'title' => 'Tagihan Validasi Void',
            'amount' => 250000,
            'paid_amount' => 0,
            'issued_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'status' => AdministrationStatus::Published->value,
        ]);

        $this->actingAs($this->admin);

        $payment = app(AdministrationService::class)->recordInvoicePayment($invoice, [
            'amount' => 250000,
            'payment_method' => 'Tunai',
            'paid_at' => now(),
        ]);

        Livewire::test(InvoicePaymentsIndex::class)
            ->call('confirmVoidPayment', $payment->id)
            ->set('voidReason', '')
            ->call('voidPayment')
            ->assertHasErrors(['voidReason' => 'required']);

        app(AdministrationService::class)->voidInvoicePayment($payment->fresh(), 'Koreksi pembayaran');

        $this->expectException(ValidationException::class);

        app(AdministrationService::class)->voidInvoicePayment($payment->fresh(), 'Koreksi ulang');
    }

    public function test_admin_can_create_inventory_item_and_movement(): void
    {
        $institutionId = StaffInstitution::query()->firstOrFail()->id;
        $category = InventoryCategory::query()->create([
            'code' => 'stationery',
            'name' => 'ATK',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(InventoryIndex::class)
            ->call('createItem')
            ->set('itemForm.institution_id', $institutionId)
            ->set('itemForm.category_id', $category->id)
            ->set('itemForm.name', 'Kertas A4')
            ->set('itemForm.stock', 10)
            ->set('itemForm.unit_price', 50000)
            ->set('itemForm.condition', 'good')
            ->set('itemForm.status', 'active')
            ->call('saveItem')
            ->assertHasNoErrors();

        $item = InventoryItem::query()->where('name', 'Kertas A4')->firstOrFail();

        Livewire::test(InventoryIndex::class)
            ->call('createMovement')
            ->set('movementForm.inventory_item_id', $item->id)
            ->set('movementForm.movement_date', now()->format('Y-m-d'))
            ->set('movementForm.type', 'out')
            ->set('movementForm.quantity', 2)
            ->call('saveMovement')
            ->assertHasNoErrors();

        $item->refresh();

        $this->assertSame(8, (int) $item->stock);
    }

    public function test_navigation_shows_administration_module_links_for_admin(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Administrasi');
        $response->assertSee('Tagihan');
        $response->assertSee('Data Tagihan');
        $response->assertSee('Buat/Import Tagihan');
        $response->assertSee('Laporan Pembayaran');
        $response->assertSee('Rekap Pembayaran');
        $response->assertSee('Tunggakan');
        $response->assertSee('Inventaris');
        $response->assertSee('Pengumuman');
        $response->assertSee('Donasi');
        $response->assertSee('Whatsapp');
        $response->assertSee('Buku Tamu');
    }
}
