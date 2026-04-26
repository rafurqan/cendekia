<?php

namespace Tests\Feature\Ppdb;

use App\Enums\FinanceTransactionType;
use App\Enums\RoleName;
use App\Livewire\Ppdb\ApplicantsIndex;
use App\Livewire\Ppdb\PaymentsIndex;
use App\Models\FinanceAccount;
use App\Models\Major;
use App\Models\MemberCard;
use App\Models\Occupation;
use App\Models\PpdbRegistration;
use App\Models\PpdbRegistrationPayment;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\User;
use App\Services\PpdbWebSettingsService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PpdbRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_page_uses_institution_specific_settings(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $setting->update([
            'ppdb_status' => 'active',
            'standard_form_sections' => [
                [
                    'id' => 'form-data-pendidikan',
                    'title' => 'Formulir Data Pendidikan',
                    'description' => 'Field pendidikan untuk instansi ini.',
                    'fields' => [
                        [
                            'key' => 'jurusan',
                            'label' => 'Jurusan',
                            'is_visible' => true,
                            'is_required' => false,
                            'admission_path' => 'Semua jalur',
                        ],
                        [
                            'key' => 'email',
                            'label' => 'Email',
                            'is_visible' => false,
                            'is_required' => false,
                            'admission_path' => 'Semua jalur',
                        ],
                    ],
                ],
            ],
            'custom_form_sections' => [
                [
                    'id' => (string) Str::uuid(),
                    'label' => 'Program Favorit',
                    'category' => 'Informasi Tambahan',
                    'input_type' => 'Pilihan',
                    'options' => [
                        ['value' => 'robotik', 'label' => 'Robotik'],
                        ['value' => 'tahfidz', 'label' => 'Tahfidz'],
                    ],
                    'is_visible' => true,
                    'is_required' => false,
                    'admission_path' => 'Semua',
                ],
                [
                    'id' => (string) Str::uuid(),
                    'label' => 'Portofolio Prestasi',
                    'category' => 'Informasi Tambahan',
                    'input_type' => 'File',
                    'is_visible' => true,
                    'is_required' => false,
                    'admission_path' => 'Semua',
                ],
            ],
        ]);

        $this->get(route('ppdb.public.register', $institution->code))
            ->assertOk()
            ->assertSee('Langkah <span data-current-step>1</span> dari', false)
            ->assertSee('Formulir ini diisi oleh')
            ->assertSee('Calon siswa sendiri')
            ->assertSee('Orang tua atau wali')
            ->assertSee('Nama Lengkap')
            ->assertSee('Jurusan')
            ->assertSee('Program Favorit')
            ->assertSee('Robotik')
            ->assertSee('Portofolio Prestasi')
            ->assertDontSee('name="values[email]"', false);
    }

    public function test_public_registration_can_be_filled_by_guardian_before_applicant_steps(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $setting->update(['ppdb_status' => 'active']);

        $this->get(route('ppdb.public.register', $institution->code))
            ->assertOk()
            ->assertSee('name="values[filled_by]"', false)
            ->assertSee('name="values[submitter_name]"', false)
            ->assertSee('name="values[submitter_phone]"', false)
            ->assertSee('name="values[submitter_address]"', false)
            ->assertSee('data-region-select="province"', false)
            ->assertSee('data-region-select="village"', false);

        $this->clearPpdbRegistrationRateLimit($institution);

        $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => array_merge($this->validPublicRegistrationValues(), [
                'filled_by' => 'guardian',
                'submitter_name' => 'Wali Pendaftar',
                'submitter_phone' => '082200001111',
                'submitter_address' => 'Jl. Wali No. 9',
                'submitter_province' => 'JAWA BARAT',
                'submitter_regency' => 'KOTA BANDUNG',
                'submitter_district' => 'COBLONG',
                'submitter_village' => 'DAGO',
            ]),
        ])->assertRedirect(route('ppdb.public.register', $institution->code));

        $registration = PpdbRegistration::query()->firstOrFail();

        $this->assertSame('guardian', data_get($registration->submitted_data, 'filled_by.value'));
        $this->assertSame('Wali Pendaftar', $registration->submitted_data['submitter_name']);
        $this->assertSame('082200001111', $registration->submitted_data['submitter_phone']);
        $this->assertSame('Jl. Wali No. 9', $registration->submitted_data['submitter_address']);
        $this->assertSame('JAWA BARAT', $registration->submitted_data['submitter_province']);
        $this->assertSame('DAGO', $registration->submitted_data['submitter_village']);
    }

    public function test_public_registration_uses_master_selects_and_money_formatting_for_standard_fields(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $occupation = Occupation::query()->where('code', 'teacher')->firstOrFail();
        $customMoneyFieldId = (string) Str::uuid();

        $setting->update([
            'ppdb_status' => 'active',
            'standard_form_sections' => [
                [
                    'id' => 'form-data-diri',
                    'title' => 'Formulir Data Diri Calon Siswa',
                    'description' => 'Field pilihan berbasis master.',
                    'fields' => [
                        [
                            'key' => 'kewarganegaraan',
                            'label' => 'Kewarganegaraan',
                            'is_visible' => true,
                            'is_required' => true,
                            'admission_path' => 'Semua jalur',
                        ],
                        [
                            'key' => 'agama',
                            'label' => 'Agama',
                            'is_visible' => true,
                            'is_required' => true,
                            'admission_path' => 'Semua jalur',
                        ],
                    ],
                ],
                [
                    'id' => 'form-orang-tua',
                    'title' => 'Formulir Data Orang Tua',
                    'description' => 'Field orang tua berbasis master.',
                    'fields' => [
                        [
                            'key' => 'pekerjaan-ayah',
                            'label' => 'Pekerjaan Ayah',
                            'is_visible' => true,
                            'is_required' => true,
                            'admission_path' => 'Semua jalur',
                        ],
                        [
                            'key' => 'penghasilan-orang-tua',
                            'label' => 'Penghasilan Orang Tua',
                            'is_visible' => true,
                            'is_required' => true,
                            'admission_path' => 'Semua jalur',
                        ],
                    ],
                ],
            ],
            'custom_form_sections' => [
                [
                    'id' => $customMoneyFieldId,
                    'label' => 'Estimasi Biaya Tambahan',
                    'category' => 'Informasi Tambahan',
                    'input_type' => 'Uang',
                    'is_visible' => true,
                    'is_required' => true,
                    'admission_path' => 'Semua',
                ],
            ],
        ]);

        $this->get(route('ppdb.public.register', $institution->code))
            ->assertOk()
            ->assertSee('name="values[kewarganegaraan]"', false)
            ->assertSee('Warga Negara Indonesia')
            ->assertSee('name="values[pekerjaan-ayah]"', false)
            ->assertSee('Guru')
            ->assertSee('name="values[penghasilan-orang-tua]"', false)
            ->assertSee('data-currency-input="rupiah"', false)
            ->assertSee('name="values[custom_'.$customMoneyFieldId.']"', false);

        $this->clearPpdbRegistrationRateLimit($institution);

        $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => array_merge($this->validPublicRegistrationValues(), [
                'kewarganegaraan' => 'wni',
                'agama' => 'islam',
                'pekerjaan-ayah' => $occupation->id,
                'penghasilan-orang-tua' => 'Rp 3.500.000',
                'custom_'.$customMoneyFieldId => 'Rp 750.000',
            ]),
        ])->assertRedirect(route('ppdb.public.register', $institution->code));

        $registration = PpdbRegistration::query()->firstOrFail();

        $this->assertSame('Warga Negara Indonesia', data_get($registration->submitted_data, 'kewarganegaraan.label'));
        $this->assertSame('Islam', data_get($registration->submitted_data, 'agama.label'));
        $this->assertSame($occupation->id, data_get($registration->submitted_data, 'pekerjaan-ayah.value'));
        $this->assertSame('Guru', data_get($registration->submitted_data, 'pekerjaan-ayah.label'));
        $this->assertSame(3500000, data_get($registration->submitted_data, 'penghasilan-orang-tua'));
        $this->assertSame(750000, data_get($registration->submitted_data, 'custom_'.$customMoneyFieldId));
    }

    public function test_inactive_institution_public_ppdb_routes_return_not_found(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $institution->update(['is_active' => false]);

        $this->get(route('ppdb.public.show', $institution->code))
            ->assertNotFound();

        $this->get(route('ppdb.public.register', $institution->code))
            ->assertNotFound();

        $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => $this->validPublicRegistrationValues(),
        ])->assertNotFound();
    }

    public function test_public_registration_can_be_submitted_and_then_seen_in_admin_listing(): void
    {
        Storage::fake('public');
        config()->set('cendekia.storage.media_disk', 'public');

        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $major = Major::query()->where('code', 'science')->firstOrFail();

        $setting->update([
            'ppdb_status' => 'active',
            'standard_form_sections' => [
                [
                    'id' => 'form-data-pendidikan',
                    'title' => 'Formulir Data Pendidikan',
                    'description' => 'Field pendidikan untuk instansi ini.',
                    'fields' => [
                        [
                            'key' => 'jurusan',
                            'label' => 'Jurusan',
                            'is_visible' => true,
                            'is_required' => true,
                            'admission_path' => 'Semua jalur',
                        ],
                        [
                            'key' => 'email',
                            'label' => 'Email',
                            'is_visible' => true,
                            'is_required' => true,
                            'admission_path' => 'Semua jalur',
                        ],
                    ],
                ],
            ],
            'custom_form_sections' => [
                [
                    'id' => (string) Str::uuid(),
                    'label' => 'Portofolio Prestasi',
                    'category' => 'Informasi Tambahan',
                    'input_type' => 'File',
                    'is_visible' => true,
                    'is_required' => false,
                    'admission_path' => 'Semua',
                ],
            ],
        ]);

        $this->clearPpdbRegistrationRateLimit($institution);

        $response = $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => [
                'filled_by' => 'self',
                'full_name' => 'Calon Siswa A',
                'birth_place' => 'Yogyakarta',
                'birth_date' => '2013-05-17',
                'gender' => 'male',
                'phone' => '081234567890',
                'address' => 'Jl. Pendaftar No. 1',
                'email' => 'calon@example.test',
                'jurusan' => $major->id,
            ],
            'uploads' => [
                'custom_'.$setting->custom_form_sections[0]['id'] => UploadedFile::fake()->create('prestasi.pdf', 120),
            ],
        ]);

        $response
            ->assertRedirect(route('ppdb.public.register', $institution->code))
            ->assertSessionHas('ppdb_registration_success');

        $registration = PpdbRegistration::query()->firstOrFail();

        $this->assertSame('Calon Siswa A', $registration->applicant_name);
        $this->assertSame('calon@example.test', $registration->applicant_email);
        $this->assertSame('081234567890', $registration->applicant_phone);
        $this->assertSame($major->id, data_get($registration->submitted_data, 'jurusan.value'));
        Storage::disk('public')->assertExists(data_get($registration->submitted_data, 'custom_'.$setting->custom_form_sections[0]['id'].'.path'));
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'ppdb.registrations.submitted',
            'subject_type' => 'ppdb-registration',
            'subject_id' => $registration->id,
        ]);

        $this->actingAs($admin)
            ->get(route('ppdb.applicants.index'))
            ->assertOk()
            ->assertSeeLivewire(ApplicantsIndex::class)
            ->assertSee('Calon Siswa A')
            ->assertSee($registration->registration_number);
    }

    public function test_admin_can_update_applicant_status_and_internal_notes(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $registration = PpdbRegistration::query()->create([
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'academic_year_id' => $setting->academic_year_id,
            'registration_number' => 'PPDB-20260425-0001',
            'applicant_name' => 'Calon Siswa Review',
            'applicant_email' => 'review@example.test',
            'applicant_phone' => '081111111111',
            'status' => 'new',
            'submitted_data' => [
                'full_name' => 'Calon Siswa Review',
            ],
            'form_schema_snapshot' => [
                'sections' => [],
            ],
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->set('status', 'verified')
            ->set('internalNotes', 'Berkas sudah dicek panitia.')
            ->call('updateWorkflow')
            ->assertHasNoErrors()
            ->assertSee('Status pendaftar berhasil diperbarui.');

        $registration->refresh();

        $this->assertSame('verified', $registration->status);
        $this->assertSame('Berkas sudah dicek panitia.', $registration->internal_notes);
        $this->assertSame($admin->id, $registration->reviewed_by);
        $this->assertNotNull($registration->reviewed_at);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'ppdb.registrations.workflow.updated',
            'subject_type' => 'ppdb-registration',
            'subject_id' => $registration->id,
        ]);
    }

    public function test_registration_payment_snapshot_is_taken_from_active_schedule_setting(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $major = Major::query()->where('code', 'science')->firstOrFail();

        $setting->update([
            'ppdb_status' => 'active',
            'schedule_items' => [[
                'id' => (string) Str::uuid(),
                'name' => 'Gelombang 1',
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'quota_type' => 'global',
                'quota_total' => 100,
                'path_quotas' => [],
                'fee_scope' => 'per_major',
                'billing_type_id' => null,
                'billing_type_name' => 'Uang Pendaftaran',
                'billing_status_position' => 'after_registration',
                'fee_amount' => 150000,
                'original_fee_amount' => 200000,
                'minimum_payment' => 50000,
                'notes' => 'Bisa cicil minimum.',
                'major_prices' => [[
                    'major_id' => $major->id,
                    'major_name' => $major->name,
                    'amount' => 175000,
                ]],
                'status' => 'active',
                'is_public' => true,
            ]],
            'standard_form_sections' => [[
                'id' => 'form-data-pendidikan',
                'title' => 'Formulir Data Pendidikan',
                'description' => 'Field pendidikan untuk instansi ini.',
                'fields' => [[
                    'key' => 'jurusan',
                    'label' => 'Jurusan',
                    'is_visible' => true,
                    'is_required' => true,
                    'admission_path' => 'Semua jalur',
                ]],
            ]],
        ]);

        $this->clearPpdbRegistrationRateLimit($institution);

        $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => [
                'filled_by' => 'self',
                'full_name' => 'Calon Bayar',
                'birth_place' => 'Sleman',
                'birth_date' => '2013-05-17',
                'gender' => 'male',
                'phone' => '081234567890',
                'address' => 'Jl. Pendaftar No. 2',
                'jurusan' => $major->id,
            ],
        ])->assertRedirect();

        $registration = PpdbRegistration::query()->firstOrFail();

        $this->assertSame('Gelombang 1', data_get($registration->payment_snapshot, 'schedule_name'));
        $this->assertSame(175000, $registration->payment_amount);
        $this->assertSame(50000, $registration->minimum_payment_amount);
        $this->assertSame('unpaid', $registration->payment_status);
    }

    public function test_public_registration_rejects_honeypot_and_unsafe_uploads(): void
    {
        Storage::fake('public');
        config()->set('cendekia.storage.media_disk', 'public');

        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $customFieldId = (string) Str::uuid();

        $setting->update([
            'ppdb_status' => 'active',
            'custom_form_sections' => [[
                'id' => $customFieldId,
                'label' => 'Dokumen Pendukung',
                'category' => 'Dokumen',
                'input_type' => 'File',
                'is_visible' => true,
                'is_required' => true,
                'admission_path' => 'Semua',
            ]],
        ]);

        $this->clearPpdbRegistrationRateLimit($institution);

        $this->from(route('ppdb.public.register', $institution->code))
            ->post(route('ppdb.public.register.store', $institution->code), [
                'company_website' => 'https://spam.example',
                'values' => $this->validPublicRegistrationValues(),
            ])
            ->assertRedirect(route('ppdb.public.register', $institution->code))
            ->assertSessionHasErrors('registration');

        $this->clearPpdbRegistrationRateLimit($institution);

        $this->from(route('ppdb.public.register', $institution->code))
            ->post(route('ppdb.public.register.store', $institution->code), [
                'values' => $this->validPublicRegistrationValues(),
                'uploads' => [
                    'custom_'.$customFieldId => UploadedFile::fake()->create('payload.php', 10, 'application/x-php'),
                ],
            ])
            ->assertRedirect(route('ppdb.public.register', $institution->code))
            ->assertSessionHasErrors('uploads.custom_'.$customFieldId);

        $this->assertDatabaseCount('ppdb_registrations', 0);
    }

    public function test_public_registration_post_is_rate_limited_per_institution_and_ip(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $this->clearPpdbRegistrationRateLimit($institution);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('ppdb.public.register.store', $institution->code), [
                'values' => [],
            ])->assertRedirect();
        }

        $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => [],
        ])->assertTooManyRequests();

        $this->clearPpdbRegistrationRateLimit($institution);
    }

    public function test_admin_can_open_ppdb_payments_page(): void
    {
        $admin = $this->actingAsAdmin();

        $this->actingAs($admin)
            ->get(route('ppdb.payments.index'))
            ->assertOk()
            ->assertSee('Pembayaran PPDB')
            ->assertSeeLivewire(PaymentsIndex::class);
    }

    public function test_admin_can_record_and_void_ppdb_payment_with_finance_journal(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $registration = PpdbRegistration::query()->create([
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'academic_year_id' => $setting->academic_year_id,
            'registration_number' => 'PPDB-20260425-PAY1',
            'applicant_name' => 'Calon Bayar Finance',
            'applicant_email' => 'bayar@example.test',
            'applicant_phone' => '081122233399',
            'status' => 'verified',
            'payment_snapshot' => [
                'schedule_name' => 'Gelombang 1',
                'billing_type_name' => 'Uang Pendaftaran',
                'amount' => 200000,
                'minimum_payment' => 50000,
            ],
            'payment_status' => 'unpaid',
            'payment_amount' => 200000,
            'minimum_payment_amount' => 50000,
            'paid_amount' => 0,
            'submitted_data' => ['full_name' => 'Calon Bayar Finance'],
            'form_schema_snapshot' => ['sections' => []],
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(PaymentsIndex::class)
            ->call('selectRegistration', $registration->id)
            ->set('paymentForm.amount', '75000')
            ->set('paymentForm.payment_method', 'Transfer')
            ->set('paymentForm.paid_at', now()->format('Y-m-d'))
            ->set('paymentForm.notes', 'DP pendaftaran')
            ->call('recordPayment')
            ->assertHasNoErrors()
            ->assertSee('Pembayaran PPDB berhasil dicatat.');

        $payment = PpdbRegistrationPayment::query()->firstOrFail();
        $registration->refresh();

        $this->assertSame(75000, $registration->paid_amount);
        $this->assertSame('partial', $registration->payment_status);
        $this->assertSame($admin->id, $payment->recorded_by);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'ppdb.registration-payments.recorded',
            'subject_type' => 'ppdb-registration-payment',
            'subject_id' => $payment->id,
        ]);
        $this->assertDatabaseHas('finance_journal_entries', [
            'source_id' => $payment->id,
            'source_action' => 'ppdb_payment_recorded',
            'type' => FinanceTransactionType::Income->value,
            'amount' => '75000.00',
        ]);

        $cashAccount = FinanceAccount::query()->where('institution_id', $institution->id)->where('is_cash', true)->firstOrFail();
        $this->assertSame('75000.00', $cashAccount->current_balance);

        Livewire::test(PaymentsIndex::class)
            ->call('selectRegistration', $registration->id)
            ->call('prepareVoidPayment', $payment->id)
            ->set('voidReason', 'Salah nominal pembayaran')
            ->call('voidPayment')
            ->assertHasNoErrors()
            ->assertSee('Pembayaran PPDB berhasil dibatalkan.');

        $payment->refresh();
        $registration->refresh();
        $cashAccount->refresh();

        $this->assertNotNull($payment->voided_at);
        $this->assertSame(0, $registration->paid_amount);
        $this->assertSame('unpaid', $registration->payment_status);
        $this->assertSame('0.00', $cashAccount->current_balance);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'ppdb.registration-payments.voided',
            'subject_type' => 'ppdb-registration-payment',
            'subject_id' => $payment->id,
        ]);
        $this->assertDatabaseHas('finance_journal_entries', [
            'source_id' => $payment->id,
            'source_action' => 'ppdb_payment_voided',
            'type' => FinanceTransactionType::Reversal->value,
            'amount' => '75000.00',
        ]);
    }

    public function test_admin_can_record_ppdb_payment_from_applicant_details(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $registration = PpdbRegistration::query()->create([
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'academic_year_id' => $setting->academic_year_id,
            'registration_number' => 'PPDB-20260425-PAY2',
            'applicant_name' => 'Calon Bayar Detail',
            'applicant_email' => 'detail@example.test',
            'applicant_phone' => '081122233388',
            'status' => 'verified',
            'payment_snapshot' => [
                'schedule_name' => 'Gelombang 1',
                'billing_type_name' => 'Uang Pendaftaran',
                'amount' => 100000,
                'minimum_payment' => 100000,
            ],
            'payment_status' => 'unpaid',
            'payment_amount' => 100000,
            'minimum_payment_amount' => 100000,
            'paid_amount' => 0,
            'submitted_data' => ['full_name' => 'Calon Bayar Detail'],
            'form_schema_snapshot' => ['sections' => []],
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->set('paymentForm.amount', '100000')
            ->set('paymentForm.payment_method', 'Tunai')
            ->set('paymentForm.paid_at', now()->format('Y-m-d'))
            ->call('updatePayment')
            ->assertHasNoErrors()
            ->assertSee('Pembayaran PPDB berhasil dicatat.');

        $registration->refresh();

        $this->assertSame('paid', $registration->payment_status);
        $this->assertSame(100000, $registration->paid_amount);
        $this->assertDatabaseHas('ppdb_registration_payments', [
            'ppdb_registration_id' => $registration->id,
            'amount' => 100000,
            'payment_method' => 'Tunai',
        ]);
    }

    public function test_accepted_and_paid_applicant_can_be_converted_to_student_with_member_card(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $registration = PpdbRegistration::query()->create([
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'academic_year_id' => $setting->academic_year_id,
            'registration_number' => 'PPDB-20260425-0002',
            'applicant_name' => 'Calon Jadi Siswa',
            'applicant_email' => 'siswa@example.test',
            'applicant_phone' => '081122233344',
            'status' => 'accepted',
            'payment_snapshot' => [
                'schedule_name' => 'Gelombang 1',
                'billing_type_name' => 'Uang Pendaftaran',
                'amount' => 100000,
                'minimum_payment' => 100000,
            ],
            'payment_status' => 'paid',
            'payment_amount' => 100000,
            'minimum_payment_amount' => 100000,
            'paid_amount' => 100000,
            'paid_at' => now(),
            'submitted_data' => [
                'birth_place' => 'Bantul',
                'birth_date' => '2014-01-10',
                'gender' => ['value' => 'male', 'label' => 'Laki-laki'],
                'address' => 'Alamat siswa',
                'nama-ayah' => 'Ayah Siswa',
                'nik-ayah' => '3401123412341234',
                'hp-ayah' => '081111111111',
                'nama-ibu' => 'Ibu Siswa',
                'nik-ibu' => '3401123412344321',
                'hp-ibu' => '082222222222',
            ],
            'form_schema_snapshot' => ['sections' => []],
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->set('cardNumber', '100260425000001')
            ->call('convertToStudent')
            ->assertHasNoErrors()
            ->assertSee('Pendaftar berhasil dijadikan siswa aktif.');

        $registration->refresh();
        $student = Student::query()->findOrFail($registration->student_id);

        $this->assertSame('Calon Jadi Siswa', $student->full_name);
        $this->assertNotNull($registration->converted_at);
        $this->assertSame($admin->id, $registration->converted_by);
        $this->assertDatabaseHas('member_cards', [
            'cardable_type' => 'student',
            'cardable_id' => $student->id,
            'card_number' => '100260425000001',
        ]);
        $this->assertNotNull(MemberCard::query()->where('cardable_id', $student->id)->first());
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'ppdb.registrations.converted-to-student',
            'subject_type' => 'ppdb-registration',
            'subject_id' => $registration->id,
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function validPublicRegistrationValues(): array
    {
        return [
            'filled_by' => 'self',
            'full_name' => 'Calon Security',
            'birth_place' => 'Sleman',
            'birth_date' => '2013-05-17',
            'gender' => 'male',
            'phone' => '081234567890',
            'address' => 'Jl. Aman No. 1',
            'email' => 'calon.security@example.test',
        ];
    }

    protected function clearPpdbRegistrationRateLimit(StaffInstitution $institution): void
    {
        $key = $institution->code.'|127.0.0.1';

        RateLimiter::clear($key);
    }

    protected function actingAsAdmin(): User
    {
        $this->seedBaseData();

        $admin = User::factory()->create();
        $admin->syncRoles([RoleName::Admin->value]);

        return $admin;
    }

    protected function seedBaseData(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);
    }
}
