<?php

namespace Tests\Feature\Ppdb;

use App\Enums\FinanceTransactionType;
use App\Enums\PermissionName;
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
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\User;
use App\Services\PpdbRegistrationService;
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
            ->assertSee('data-wizard-content', false)
            ->assertSee('Formulir ini diisi oleh')
            ->assertSee('Calon siswa sendiri')
            ->assertSee('Orang tua atau wali')
            ->assertSee('Nama Lengkap')
            ->assertSee('Jurusan')
            ->assertSee('Program Favorit')
            ->assertSee('Robotik')
            ->assertSee('Portofolio Prestasi')
            ->assertSee('Pembayaran')
            ->assertSee('name="values[preferred_payment_method]"', false)
            ->assertSee('Tunai')
            ->assertSee('QRIS')
            ->assertDontSee('Transfer Bank')
            ->assertDontSee('Virtual Account')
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

        $response = $this->post(route('ppdb.public.register.store', $institution->code), [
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
        ]);

        $registration = PpdbRegistration::query()->firstOrFail();

        $response->assertRedirect(route('ppdb.public.invoice', [
            'institution' => $institution->code,
            'registration' => $registration->invoice_number,
            'key' => $registration->invoice_access_token,
        ]));

        $this->assertSame('guardian', data_get($registration->submitted_data, 'filled_by.value'));
        $this->assertSame('Wali Pendaftar', $registration->submitted_data['submitter_name']);
        $this->assertSame('082200001111', $registration->submitted_data['submitter_phone']);
        $this->assertSame('Jl. Wali No. 9', $registration->submitted_data['submitter_address']);
        $this->assertSame('JAWA BARAT', $registration->submitted_data['submitter_province']);
        $this->assertSame('DAGO', $registration->submitted_data['submitter_village']);
    }

    public function test_custom_form_fields_are_merged_into_matching_standard_public_section(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $customFieldId = (string) Str::uuid();

        $setting->update([
            'ppdb_status' => 'active',
            'custom_form_sections' => [[
                'id' => $customFieldId,
                'label' => 'Kegiatan Anak di Luar Sekolah',
                'category' => 'Data Diri Calon Siswa',
                'input_type' => 'Teks',
                'is_visible' => true,
                'is_required' => false,
                'admission_path' => 'Semua',
            ]],
        ]);

        $form = app(PpdbRegistrationService::class)->buildPublicForm($setting);
        $sections = collect($form['sections']);
        $dataDiriSection = $sections->firstWhere('id', 'form-data-diri');
        $dataDiriFieldKeys = collect($dataDiriSection['fields'] ?? [])->pluck('key')->all();

        $this->assertNotNull($dataDiriSection);
        $this->assertSame('form-data-diri', $sections->values()[1]['id']);
        $this->assertSame('Data Diri Calon Siswa', $dataDiriSection['title']);
        $this->assertSame('full_name', $dataDiriFieldKeys[0]);
        $this->assertContains('custom_'.$customFieldId, $dataDiriFieldKeys);
        $this->assertFalse($sections->contains(fn (array $section): bool => $section['id'] === 'data-pokok'));
        $this->assertFalse($sections->contains(fn (array $section): bool => $section['id'] === 'custom-data-diri-calon-siswa'));

        $this->get(route('ppdb.public.register', $institution->code))
            ->assertOk()
            ->assertSee('Kegiatan Anak di Luar Sekolah')
            ->assertSeeInOrder([
                'Data Diri Calon Siswa',
                'Nama Lengkap',
                'Kegiatan Anak di Luar Sekolah',
            ])
            ->assertDontSee('Formulir Data Diri Calon Siswa');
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

        $response = $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => array_merge($this->validPublicRegistrationValues(), [
                'kewarganegaraan' => 'wni',
                'agama' => 'islam',
                'pekerjaan-ayah' => $occupation->id,
                'penghasilan-orang-tua' => 'Rp 3.500.000',
                'custom_'.$customMoneyFieldId => 'Rp 750.000',
            ]),
        ]);

        $registration = PpdbRegistration::query()->firstOrFail();

        $response->assertRedirect(route('ppdb.public.invoice', [
            'institution' => $institution->code,
            'registration' => $registration->invoice_number,
            'key' => $registration->invoice_access_token,
        ]));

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

    public function test_ppdb_document_storage_defaults_to_private_minio_disk(): void
    {
        $this->assertSame('minio', config('cendekia.storage.document_disk'));
        $this->assertSame('minio', config('cendekia.storage.ppdb_upload_disk'));
    }

    public function test_public_registration_can_be_submitted_and_then_seen_in_admin_listing(): void
    {
        Storage::fake('minio');
        config()->set('cendekia.storage.document_disk', 'minio');
        config()->set('cendekia.storage.ppdb_upload_disk', 'minio');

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
                'preferred_payment_method' => 'QRIS',
            ],
            'uploads' => [
                'custom_'.$setting->custom_form_sections[0]['id'] => UploadedFile::fake()->create('prestasi.pdf', 120),
            ],
        ]);

        $registration = PpdbRegistration::query()->firstOrFail();

        $response
            ->assertRedirect(route('ppdb.public.invoice', [
                'institution' => $institution->code,
                'registration' => $registration->invoice_number,
                'key' => $registration->invoice_access_token,
            ]))
            ->assertSessionHas('ppdb_registration_success');

        $this->assertSame('Calon Siswa A', $registration->applicant_name);
        $this->assertSame('calon@example.test', $registration->applicant_email);
        $this->assertSame('081234567890', $registration->applicant_phone);
        $this->assertNotNull($registration->invoice_number);
        $this->assertNotNull($registration->invoice_access_token);
        $this->assertSame('QRIS', $registration->preferred_payment_method);
        $this->assertSame($major->id, data_get($registration->submitted_data, 'jurusan.value'));
        $uploadedFile = data_get($registration->submitted_data, 'custom_'.$setting->custom_form_sections[0]['id']);

        $this->assertSame('minio', data_get($uploadedFile, 'disk'));
        $this->assertSame('private', data_get($uploadedFile, 'visibility'));
        $this->assertStringStartsWith(
            'documents/ppdb/school/2026-2027/'.$registration->registration_number.'/custom-',
            (string) data_get($uploadedFile, 'path'),
        );
        Storage::disk('minio')->assertExists(data_get($uploadedFile, 'path'));
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'ppdb.registrations.submitted',
            'subject_type' => 'ppdb-registration',
            'subject_id' => $registration->id,
        ]);
        $response->assertSessionHas('ppdb_registration_success', function (array $payload) use ($registration): bool {
            return $payload['registration_number'] === $registration->registration_number
                && $payload['invoice_number'] === $registration->invoice_number
                && $payload['preferred_payment_method'] === 'QRIS'
                && $payload['invoice_url'] === route('ppdb.public.invoice', [
                    'institution' => $registration->institution->code,
                    'registration' => $registration->invoice_number,
                    'key' => $registration->invoice_access_token,
                ]);
        });

        $this->actingAs($admin)
            ->get(route('ppdb.applicants.index'))
            ->assertOk()
            ->assertSeeLivewire(ApplicantsIndex::class)
            ->assertSee('Calon Siswa A')
            ->assertSee($registration->registration_number);
    }

    public function test_admin_views_ppdb_uploaded_files_through_authorized_route(): void
    {
        Storage::fake('minio');
        config()->set('cendekia.storage.document_disk', 'minio');
        config()->set('cendekia.storage.ppdb_upload_disk', 'minio');

        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $path = 'documents/ppdb/school/2026-2027/PPDB-20260425-FILE/kartu-keluarga/dokumen-pendukung.pdf';

        Storage::disk('minio')->put($path, 'fake ppdb document');

        $registration = PpdbRegistration::query()->create([
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'academic_year_id' => $setting->academic_year_id,
            'registration_number' => 'PPDB-20260425-FILE',
            'applicant_name' => 'Calon Dokumen',
            'applicant_email' => 'dokumen@example.test',
            'applicant_phone' => '081199988877',
            'status' => 'new',
            'submitted_data' => [
                'kartu-keluarga' => [
                    'path' => $path,
                    'disk' => 'minio',
                    'original_name' => 'dokumen-pendukung.pdf',
                    'mime_type' => 'application/pdf',
                    'size' => 18,
                    'label' => 'Kartu Keluarga',
                    'visibility' => 'private',
                ],
            ],
            'form_schema_snapshot' => [
                'sections' => [[
                    'id' => 'form-dokumen',
                    'title' => 'Dokumen',
                    'description' => 'Dokumen pendukung.',
                    'fields' => [[
                        'key' => 'kartu-keluarga',
                        'label' => 'Kartu Keluarga',
                        'input_type' => 'file',
                    ]],
                ]],
            ],
            'submitted_at' => now(),
        ]);

        $fileRoute = route('ppdb.applicants.files.show', [$registration, 'kartu-keluarga']);

        $this->get($fileRoute)
            ->assertRedirect(route('login'));

        $fileResponse = $this->actingAs($admin)
            ->get($fileRoute)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertSame('fake ppdb document', $fileResponse->streamedContent());

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->assertSee($fileRoute, false)
            ->assertDontSee('/storage/documents/ppdb', false);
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

        $targetStep = collect($setting->homepage_steps)->firstWhere('id', 'proses-seleksi');
        $targetStatus = app(PpdbRegistrationService::class)->homepageWorkflowStatusValue($targetStep);

        $this->actingAs($admin);

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->assertSee('Proses Seleksi')
            ->set('status', $targetStatus)
            ->set('internalNotes', 'Berkas sudah dicek panitia.')
            ->call('updateWorkflow')
            ->assertHasNoErrors()
            ->assertSee('Status pendaftar berhasil diperbarui.');

        $registration->refresh();

        $this->assertSame($targetStatus, $registration->status);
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

        $this->get(route('ppdb.public.register', $institution->code))
            ->assertOk()
            ->assertSee('Biaya PPDB')
            ->assertSee('Komposisi pembayaran')
            ->assertSee('Uang Pendaftaran')
            ->assertSee('Rp 150.000');

        $this->clearPpdbRegistrationRateLimit($institution);

        $response = $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => [
                'filled_by' => 'self',
                'full_name' => 'Calon Bayar',
                'birth_place' => 'Sleman',
                'birth_date' => '2013-05-17',
                'gender' => 'male',
                'phone' => '081234567890',
                'address' => 'Jl. Pendaftar No. 2',
                'jurusan' => $major->id,
                'preferred_payment_method' => 'QRIS',
            ],
        ])->assertRedirect();

        $registration = PpdbRegistration::query()->firstOrFail();

        $this->assertSame('Gelombang 1', data_get($registration->payment_snapshot, 'schedule_name'));
        $this->assertSame(175000, $registration->payment_amount);
        $this->assertSame(50000, $registration->minimum_payment_amount);
        $this->assertSame('unpaid', $registration->payment_status);
        $this->assertSame('QRIS', $registration->preferred_payment_method);
        $this->assertStringStartsWith('INV-PPDB-', (string) $registration->invoice_number);
        $this->assertNotNull($registration->invoice_access_token);
        $this->assertSame('Uang Pendaftaran', data_get($registration->payment_snapshot, 'components.0.label'));
        $this->assertSame(175000, data_get($registration->payment_snapshot, 'components.0.amount'));
        $this->assertStringContainsString('Jurusan: '.$major->name, (string) data_get($registration->payment_snapshot, 'components.0.description'));

        $response->assertSessionHas('ppdb_registration_success', function (array $payload) use ($registration): bool {
            return $payload['registration_number'] === $registration->registration_number
                && $payload['invoice_number'] === $registration->invoice_number
                && (int) $payload['payment_amount'] === 175000
                && $payload['preferred_payment_method'] === 'QRIS'
                && data_get($payload, 'payment_components.0.label') === 'Uang Pendaftaran';
        });
    }

    public function test_public_invoice_requires_access_key_and_allows_payment_method_change_before_payment(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $setting->update([
            'ppdb_status' => 'active',
            'schedule_items' => [[
                'id' => (string) Str::uuid(),
                'name' => 'Gelombang Invoice',
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'quota_type' => 'global',
                'quota_total' => 100,
                'path_quotas' => [],
                'fee_scope' => 'all_majors',
                'billing_type_id' => null,
                'billing_type_name' => 'Uang Pendaftaran',
                'billing_status_position' => 'after_registration',
                'fee_amount' => 125000,
                'original_fee_amount' => 125000,
                'minimum_payment' => 50000,
                'notes' => 'Pembayaran dapat dilakukan melalui metode yang dipilih.',
                'major_prices' => [],
                'status' => 'active',
                'is_public' => true,
            ]],
        ]);

        $this->clearPpdbRegistrationRateLimit($institution);

        $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => array_merge($this->validPublicRegistrationValues(), [
                'full_name' => 'Calon Invoice',
                'preferred_payment_method' => 'QRIS',
            ]),
        ])->assertRedirect();

        $registration = PpdbRegistration::query()->firstOrFail();
        $invoiceRoute = route('ppdb.public.invoice', [
            'institution' => $institution->code,
            'registration' => $registration->invoice_number,
            'key' => $registration->invoice_access_token,
        ]);

        $this->get(route('ppdb.public.invoice', [
            'institution' => $institution->code,
            'registration' => $registration->invoice_number,
        ]))->assertNotFound();

        $this->get(route('ppdb.public.invoice', [
            'institution' => $institution->code,
            'registration' => $registration->invoice_number,
            'key' => 'invalid-token',
        ]))->assertNotFound();

        $this->get($invoiceRoute)
            ->assertOk()
            ->assertSee($registration->invoice_number)
            ->assertSee($registration->registration_number)
            ->assertSee('Calon Invoice')
            ->assertSee('QRIS')
            ->assertSee('Uang Pendaftaran')
            ->assertSee('Rp 125.000')
            ->assertSee('Rp 50.000')
            ->assertSee('name="preferred_payment_method"', false)
            ->assertSee('Tunai');

        $this->from($invoiceRoute)
            ->post(route('ppdb.public.invoice.payment-method', [
                'institution' => $institution->code,
                'registration' => $registration->invoice_number,
                'key' => $registration->invoice_access_token,
            ]), [
                'key' => $registration->invoice_access_token,
                'preferred_payment_method' => 'Tunai',
            ])
            ->assertRedirect($invoiceRoute)
            ->assertSessionHas('ppdb_invoice_status');

        $registration->refresh();

        $this->assertSame('Tunai', $registration->preferred_payment_method);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'ppdb.registrations.payment-method.updated',
            'subject_type' => 'ppdb-registration',
            'subject_id' => $registration->id,
        ]);
    }

    public function test_public_invoice_rejects_payment_method_change_after_payment_is_recorded(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $setting->update([
            'ppdb_status' => 'active',
            'schedule_items' => [[
                'id' => (string) Str::uuid(),
                'name' => 'Gelombang Bayar',
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'quota_type' => 'global',
                'quota_total' => 100,
                'path_quotas' => [],
                'fee_scope' => 'all_majors',
                'billing_type_id' => null,
                'billing_type_name' => 'Uang Pendaftaran',
                'billing_status_position' => 'after_registration',
                'fee_amount' => 100000,
                'original_fee_amount' => 100000,
                'minimum_payment' => 100000,
                'notes' => null,
                'major_prices' => [],
                'status' => 'active',
                'is_public' => true,
            ]],
        ]);

        $this->clearPpdbRegistrationRateLimit($institution);

        $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => array_merge($this->validPublicRegistrationValues(), [
                'full_name' => 'Calon Sudah Bayar',
                'preferred_payment_method' => 'Tunai',
            ]),
        ])->assertRedirect();

        $registration = PpdbRegistration::query()->firstOrFail();
        $invoiceRoute = route('ppdb.public.invoice', [
            'institution' => $institution->code,
            'registration' => $registration->invoice_number,
            'key' => $registration->invoice_access_token,
        ]);

        PpdbRegistrationPayment::query()->create([
            'ppdb_registration_id' => $registration->id,
            'receipt_number' => 'PPDB-PAY-TEST-000001',
            'amount' => 50000,
            'payment_method' => 'Tunai',
            'paid_at' => now(),
        ]);

        $registration->forceFill([
            'payment_status' => 'partial',
            'paid_amount' => 50000,
        ])->save();

        $this->from($invoiceRoute)
            ->post(route('ppdb.public.invoice.payment-method', [
                'institution' => $institution->code,
                'registration' => $registration->invoice_number,
                'key' => $registration->invoice_access_token,
            ]), [
                'key' => $registration->invoice_access_token,
                'preferred_payment_method' => 'QRIS',
            ])
            ->assertRedirect($invoiceRoute)
            ->assertSessionHasErrors('preferred_payment_method');

        $this->assertSame('Tunai', $registration->refresh()->preferred_payment_method);
    }

    public function test_public_status_page_tracks_registration_payment_and_homepage_flow_by_registration_number(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $selectionStep = [
            'id' => 'ujian-tulis',
            'name' => 'Ujian Tulis',
            'order' => 3,
            'description' => 'Ikuti ujian tulis sesuai jadwal yang dikirim panitia.',
            'illustration_type' => 'none',
            'illustration_path' => null,
            'lottie_url' => null,
            'icon' => 'search',
            'is_visible' => true,
        ];

        $setting->update([
            'ppdb_status' => 'active',
            'homepage_steps' => [
                [
                    'id' => 'pendaftaran',
                    'name' => 'Pendaftaran',
                    'order' => 1,
                    'description' => 'Isi formulir pendaftaran.',
                    'illustration_type' => 'none',
                    'illustration_path' => null,
                    'lottie_url' => null,
                    'icon' => 'clipboard',
                    'is_visible' => true,
                ],
                [
                    'id' => 'pembayaran',
                    'name' => 'Pembayaran',
                    'order' => 2,
                    'description' => 'Selesaikan pembayaran pendaftaran.',
                    'illustration_type' => 'none',
                    'illustration_path' => null,
                    'lottie_url' => null,
                    'icon' => 'wallet',
                    'is_visible' => true,
                ],
                $selectionStep,
                [
                    'id' => 'wawancara-nonaktif',
                    'name' => 'Wawancara Nonaktif',
                    'order' => 4,
                    'description' => 'Tahap nonaktif tidak tampil.',
                    'illustration_type' => 'none',
                    'illustration_path' => null,
                    'lottie_url' => null,
                    'icon' => 'search',
                    'is_visible' => false,
                ],
                [
                    'id' => 'pengumuman',
                    'name' => 'Pengumuman',
                    'order' => 5,
                    'description' => 'Cek hasil penerimaan.',
                    'illustration_type' => 'none',
                    'illustration_path' => null,
                    'lottie_url' => null,
                    'icon' => 'megaphone',
                    'is_visible' => true,
                ],
            ],
            'schedule_items' => [[
                'id' => (string) Str::uuid(),
                'name' => 'Gelombang Status',
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'quota_type' => 'global',
                'quota_total' => 100,
                'path_quotas' => [],
                'fee_scope' => 'all_majors',
                'billing_type_id' => null,
                'billing_type_name' => 'Uang Pendaftaran',
                'billing_status_position' => 'after_registration',
                'fee_amount' => 125000,
                'original_fee_amount' => 125000,
                'minimum_payment' => 50000,
                'notes' => null,
                'major_prices' => [],
                'status' => 'active',
                'is_public' => true,
            ]],
        ]);

        $this->get(route('ppdb.public.show', $institution->code))
            ->assertOk()
            ->assertSee('Cek Status')
            ->assertSee(route('ppdb.public.status', $institution->code), false);

        $this->get(route('ppdb.public.status', $institution->code))
            ->assertOk()
            ->assertSee('Cek Status Pendaftaran')
            ->assertSee('name="registration_number"', false);

        $this->clearPpdbRegistrationRateLimit($institution);

        $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => array_merge($this->validPublicRegistrationValues(), [
                'full_name' => 'Calon Status',
                'preferred_payment_method' => 'QRIS',
            ]),
        ])->assertRedirect();

        $registration = PpdbRegistration::query()->firstOrFail();
        $selectionStatus = app(PpdbRegistrationService::class)->homepageWorkflowStatusValue($selectionStep);

        $registration->forceFill([
            'status' => $selectionStatus,
            'payment_status' => 'paid',
            'paid_amount' => $registration->payment_amount,
            'paid_at' => now(),
            'reviewed_at' => now(),
        ])->save();

        $this->get(route('ppdb.public.status', [
            'institution' => $institution->code,
            'registration_number' => $registration->registration_number,
            'access_key' => $registration->invoice_access_token,
        ]))
            ->assertOk()
            ->assertSee($registration->registration_number)
            ->assertSee($registration->invoice_number)
            ->assertSee('Calon Status')
            ->assertSee('Alur Pendaftaran')
            ->assertSee('Pembayaran')
            ->assertSee('Lunas')
            ->assertSee('Ujian Tulis')
            ->assertSee('Pengumuman')
            ->assertDontSee('Wawancara Nonaktif')
            ->assertDontSee($registration->invoice_access_token);

        $this->get(route('ppdb.public.status', [
            'institution' => $institution->code,
            'registration_number' => $registration->registration_number,
            'access_key' => 'kode-akses-salah',
        ]))
            ->assertOk()
            ->assertSee('Nomor pendaftaran tidak ditemukan')
            ->assertDontSee($registration->invoice_number)
            ->assertDontSee('Calon Status')
            ->assertDontSee($registration->invoice_access_token);

        $this->get(route('ppdb.public.status', [
            'institution' => $institution->code,
            'registration_number' => 'PPDB-2026-TIDAK-ADA',
            'access_key' => 'kode-akses-salah',
        ]))
            ->assertOk()
            ->assertSee('Nomor pendaftaran tidak ditemukan');
    }

    public function test_public_status_requires_access_key_when_registration_number_is_supplied(): void
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $this->clearPpdbRegistrationRateLimit($institution);

        $this->from(route('ppdb.public.status', $institution->code))
            ->get(route('ppdb.public.status', [
                'institution' => $institution->code,
                'registration_number' => 'PPDB-2026-0001',
            ]))
            ->assertRedirect(route('ppdb.public.status', $institution->code))
            ->assertSessionHasErrors('access_key');
    }

    public function test_daftar_ulang_summary_uses_configured_fees_and_required_registration_data(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $scienceMajor = Major::query()->where('code', 'science')->firstOrFail();
        $socialMajor = Major::query()->where('code', 'social')->firstOrFail();

        $setting->update([
            're_registration_steps' => [
                [
                    'id' => (string) Str::uuid(),
                    'major_id' => null,
                    'major_name' => 'Semua jurusan',
                    'fee_type_id' => null,
                    'fee_type_name' => 'Uang Pangkal',
                    'amount' => 500000,
                    'notes' => 'Dibayar saat verifikasi daftar ulang.',
                ],
                [
                    'id' => (string) Str::uuid(),
                    'major_id' => $scienceMajor->id,
                    'major_name' => $scienceMajor->name,
                    'fee_type_id' => null,
                    'fee_type_name' => 'Seragam Program IPA',
                    'amount' => 750000,
                    'notes' => 'Disesuaikan dengan jurusan.',
                ],
                [
                    'id' => (string) Str::uuid(),
                    'major_id' => $socialMajor->id,
                    'major_name' => $socialMajor->name,
                    'fee_type_id' => null,
                    'fee_type_name' => 'Seragam Program IPS',
                    'amount' => 900000,
                    'notes' => 'Tidak berlaku untuk jurusan IPA.',
                ],
            ],
        ]);

        $registration = PpdbRegistration::query()->create([
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'academic_year_id' => $setting->academic_year_id,
            'registration_number' => 'PPDB-20260426-DU01',
            'invoice_number' => 'INV-PPDB-2026-DU01',
            'invoice_access_token' => Str::random(48),
            'applicant_name' => 'Calon Daftar Ulang',
            'applicant_email' => 'daftar.ulang@example.test',
            'applicant_phone' => '081233344455',
            'status' => 'accepted',
            'payment_status' => 'paid',
            'preferred_payment_method' => 'Tunai',
            'payment_amount' => 125000,
            'minimum_payment_amount' => 125000,
            'paid_amount' => 125000,
            'paid_at' => now(),
            'submitted_data' => [
                'full_name' => 'Calon Daftar Ulang',
                'address' => 'Jl. Daftar Ulang No. 1',
                'jurusan' => [
                    'value' => $scienceMajor->id,
                    'label' => $scienceMajor->name,
                ],
                'preferred_payment_method' => [
                    'value' => 'Tunai',
                    'label' => 'Tunai',
                ],
            ],
            'form_schema_snapshot' => [
                'sections' => [
                    [
                        'id' => 'form-data-diri',
                        'title' => 'Data Diri Calon Siswa',
                        'fields' => [
                            ['key' => 'full_name', 'label' => 'Nama Lengkap', 'input_type' => 'text', 'required' => true],
                            ['key' => 'address', 'label' => 'Alamat', 'input_type' => 'textarea', 'required' => true],
                            ['key' => 'jurusan', 'label' => 'Jurusan', 'input_type' => 'select', 'required' => true],
                            ['key' => 'kartu-keluarga', 'label' => 'Kartu Keluarga', 'input_type' => 'file', 'required' => true],
                            ['key' => 'preferred_payment_method', 'label' => 'Metode Pembayaran', 'input_type' => 'select', 'required' => true],
                        ],
                    ],
                ],
            ],
            'submitted_at' => now(),
        ]);

        $this->get(route('ppdb.public.status', [
            'institution' => $institution->code,
            'registration_number' => $registration->registration_number,
            'access_key' => $registration->invoice_access_token,
        ]))
            ->assertOk()
            ->assertSee('Daftar Ulang')
            ->assertSee('Daftar ulang dibuka')
            ->assertSee('Uang Pangkal')
            ->assertSee('Seragam Program IPA')
            ->assertSee('Rp 1.250.000')
            ->assertSee('3 dari 4 data wajib sudah lengkap')
            ->assertSee('Kartu Keluarga')
            ->assertDontSee('Seragam Program IPS')
            ->assertDontSee($registration->invoice_access_token);

        $this->actingAs($admin);

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->assertSee('Ringkasan Daftar Ulang')
            ->assertSee('Daftar ulang dibuka')
            ->assertSee('Uang Pangkal')
            ->assertSee('Seragam Program IPA')
            ->assertSee('Rp 1.250.000')
            ->assertSee('3 / 4')
            ->assertSee('Kartu Keluarga')
            ->assertDontSee('Seragam Program IPS');
    }

    public function test_admin_can_update_applicant_to_active_homepage_flow_status_from_setting(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $flowStep = [
            'id' => 'wawancara-orang-tua',
            'name' => 'Wawancara Orang Tua',
            'order' => 1,
            'description' => 'Orang tua mengikuti wawancara dengan panitia.',
            'illustration_type' => 'none',
            'illustration_path' => null,
            'lottie_url' => null,
            'icon' => 'search',
            'is_visible' => true,
        ];
        $inactiveFlowStep = [
            'id' => 'observasi-nonaktif',
            'name' => 'Observasi Nonaktif',
            'order' => 2,
            'description' => 'Tahap nonaktif tidak menjadi opsi status.',
            'illustration_type' => 'none',
            'illustration_path' => null,
            'lottie_url' => null,
            'icon' => 'search',
            'is_visible' => false,
        ];
        $flowStatusValue = app(PpdbRegistrationService::class)->homepageWorkflowStatusValue($flowStep);

        $setting->update([
            'homepage_steps' => [$flowStep, $inactiveFlowStep],
        ]);

        $registration = PpdbRegistration::query()->create([
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'academic_year_id' => $setting->academic_year_id,
            'registration_number' => 'PPDB-20260426-FLOW',
            'applicant_name' => 'Calon Alur Status',
            'applicant_email' => 'flow@example.test',
            'applicant_phone' => '081155566677',
            'status' => 'verified',
            'submitted_data' => [
                'full_name' => 'Calon Alur Status',
            ],
            'form_schema_snapshot' => [
                'sections' => [],
            ],
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->assertSee('Wawancara Orang Tua')
            ->assertDontSee('Observasi Nonaktif')
            ->set('status', $flowStatusValue)
            ->call('updateWorkflow')
            ->assertHasNoErrors()
            ->assertSee('Status pendaftar berhasil diperbarui.');

        $this->assertSame($flowStatusValue, $registration->refresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'ppdb.registrations.workflow.updated',
            'subject_type' => 'ppdb-registration',
            'subject_id' => $registration->id,
        ]);
    }

    public function test_custom_ppdb_statuses_drive_initial_and_admin_workflow_statuses(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);
        $registrationService = app(PpdbRegistrationService::class);
        $administrationStatus = [
            'id' => (string) Str::uuid(),
            'name' => 'Seleksi Administrasi',
            'order' => 1,
            'is_active' => true,
            'applicant_total' => 0,
            'created_at' => now()->toIso8601String(),
        ];
        $interviewStatus = [
            'id' => (string) Str::uuid(),
            'name' => 'Wawancara Orang Tua',
            'order' => 2,
            'is_active' => true,
            'applicant_total' => 0,
            'created_at' => now()->toIso8601String(),
        ];
        $inactiveStatus = [
            'id' => (string) Str::uuid(),
            'name' => 'Status Nonaktif',
            'order' => 3,
            'is_active' => false,
            'applicant_total' => 0,
            'created_at' => now()->toIso8601String(),
        ];
        $initialStatusValue = $registrationService->customWorkflowStatusValue($administrationStatus);
        $interviewStatusValue = $registrationService->customWorkflowStatusValue($interviewStatus);

        $setting->update([
            'ppdb_status' => 'active',
            'custom_statuses' => [$administrationStatus, $interviewStatus, $inactiveStatus],
        ]);

        $this->clearPpdbRegistrationRateLimit($institution);

        $response = $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => $this->validPublicRegistrationValues(),
        ]);

        $registration = PpdbRegistration::query()->firstOrFail();

        $response->assertRedirect(route('ppdb.public.invoice', [
            'institution' => $institution->code,
            'registration' => $registration->invoice_number,
            'key' => $registration->invoice_access_token,
        ]));

        $this->assertSame($initialStatusValue, $registration->status);
        $this->assertSame('Seleksi Administrasi', $registrationService->statusLabel($registration->status, $setting));

        $this->actingAs($admin);

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->assertSee('Seleksi Administrasi')
            ->assertSee('Wawancara Orang Tua')
            ->assertDontSee('Status Nonaktif')
            ->set('status', $interviewStatusValue)
            ->call('updateWorkflow')
            ->assertHasNoErrors()
            ->assertSee('Status pendaftar berhasil diperbarui.');

        $this->assertSame($interviewStatusValue, $registration->refresh()->status);
    }

    public function test_status_update_permission_can_change_applicant_status_without_payment_access(): void
    {
        $operator = $this->actingAsUserWithPermissions([
            PermissionName::PpdbView->value,
            PermissionName::PpdbStatusUpdate->value,
        ]);
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $registration = PpdbRegistration::query()->create([
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'academic_year_id' => $setting->academic_year_id,
            'registration_number' => 'PPDB-20260504-STATUS',
            'invoice_number' => 'INV-PPDB-2026-STATUS',
            'invoice_access_token' => Str::random(48),
            'applicant_name' => 'Calon Status Saja',
            'applicant_email' => 'status.only@example.test',
            'applicant_phone' => '081122220001',
            'status' => 'verified',
            'payment_status' => 'unpaid',
            'preferred_payment_method' => 'Tunai',
            'payment_amount' => 100000,
            'minimum_payment_amount' => 100000,
            'paid_amount' => 0,
            'submitted_data' => ['full_name' => 'Calon Status Saja'],
            'form_schema_snapshot' => ['sections' => []],
            'submitted_at' => now(),
        ]);

        $this->actingAs($operator);

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->assertSet('canUpdateStatus', true)
            ->assertSet('canValidatePayment', false)
            ->assertSee('Status pendaftaran')
            ->assertDontSee('Nominal pembayaran')
            ->set('status', 'accepted')
            ->call('updateWorkflow')
            ->assertHasNoErrors()
            ->assertSee('Status pendaftar berhasil diperbarui.');

        $this->assertSame('accepted', $registration->refresh()->status);
    }

    public function test_payment_validation_permission_can_record_payment_without_status_access(): void
    {
        $operator = $this->actingAsUserWithPermissions([
            PermissionName::PpdbView->value,
            PermissionName::PpdbPaymentValidate->value,
        ]);
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $registration = PpdbRegistration::query()->create([
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'academic_year_id' => $setting->academic_year_id,
            'registration_number' => 'PPDB-20260504-PAYMENT',
            'invoice_number' => 'INV-PPDB-2026-PAYMENT',
            'invoice_access_token' => Str::random(48),
            'applicant_name' => 'Calon Validasi Bayar',
            'applicant_email' => 'payment.only@example.test',
            'applicant_phone' => '081122220002',
            'status' => 'verified',
            'payment_snapshot' => [
                'schedule_name' => 'Gelombang 1',
                'billing_type_name' => 'Uang Pendaftaran',
                'amount' => 100000,
                'minimum_payment' => 100000,
            ],
            'payment_status' => 'unpaid',
            'preferred_payment_method' => 'Tunai',
            'payment_amount' => 100000,
            'minimum_payment_amount' => 100000,
            'paid_amount' => 0,
            'submitted_data' => ['full_name' => 'Calon Validasi Bayar'],
            'form_schema_snapshot' => ['sections' => []],
            'submitted_at' => now(),
        ]);

        $this->actingAs($operator);

        Livewire::test(PaymentsIndex::class)
            ->call('selectRegistration', $registration->id)
            ->assertSet('canUpdate', false)
            ->assertSet('canValidatePayment', true)
            ->set('paymentForm.amount', '100000')
            ->set('paymentForm.payment_method', 'Tunai')
            ->set('paymentForm.paid_at', now()->format('Y-m-d'))
            ->call('recordPayment')
            ->assertHasNoErrors()
            ->assertSee('Pembayaran PPDB berhasil dicatat.');

        $registration->refresh();

        $this->assertSame('paid', $registration->payment_status);
        $this->assertSame(100000, $registration->paid_amount);

        Livewire::test(ApplicantsIndex::class)
            ->call('showDetails', $registration->id)
            ->assertSet('canUpdateStatus', false)
            ->assertSet('canValidatePayment', true)
            ->assertDontSee('Status pendaftaran')
            ->assertSee('Nominal pembayaran');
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
                'components' => [[
                    'key' => 'registration_fee',
                    'label' => 'Uang Pendaftaran',
                    'description' => 'Gelombang: Gelombang 1',
                    'amount' => 100000,
                ]],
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
            ->assertSee('Ringkasan Pembayaran PPDB')
            ->assertSee('Komposisi tagihan')
            ->assertSee('Uang Pendaftaran')
            ->assertSee('Rp 100.000')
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
            'preferred_payment_method' => 'Tunai',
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

    /**
     * @param  array<int, string>  $permissions
     */
    protected function actingAsUserWithPermissions(array $permissions): User
    {
        $this->seedBaseData();

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $profile = StaffProfile::query()->create([
            'institution_id' => $institution->id,
            'full_name' => 'Operator PPDB',
            'email' => 'operator-ppdb@example.test',
            'status' => 'active',
        ]);
        $user = User::factory()->create();
        $user->forceFill([
            'profileable_type' => $profile->getMorphClass(),
            'profileable_id' => $profile->id,
        ])->save();
        $user->givePermissionTo($permissions);

        return $user;
    }

    protected function seedBaseData(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);
    }
}
