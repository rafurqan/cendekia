<?php

namespace Tests\Feature\Ppdb;

use App\Enums\RoleName;
use App\Livewire\Ppdb\WebSettings;
use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\PpdbWebSetting;
use App\Models\StaffInstitution;
use App\Models\User;
use App\Services\PpdbWebSettingsService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentDummySeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PpdbWebSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_open_ppdb_web_settings_page(): void
    {
        $admin = $this->actingAsAdmin();

        $this->actingAs($admin)
            ->get(route('ppdb.web-settings'))
            ->assertOk()
            ->assertSee('Pengaturan Web')
            ->assertSeeLivewire(WebSettings::class);
    }

    public function test_mutating_web_settings_actions_share_viewport_loading_overlay(): void
    {
        $admin = $this->actingAsAdmin();
        $targets = app(WebSettings::class)->settingsLoadingTargets();

        foreach ([
            'applyAnalyticsFilters',
            'saveProfile',
            'saveHomepageStepForm',
            'saveHomepage',
            'saveScheduleForm',
            'saveSchedules',
            'saveCustomStatusForm',
            'saveCustomStatuses',
            'saveStandardForm',
            'saveCustomFormField',
            'saveCustomForm',
            'saveAdmissionPathForm',
            'saveEducationProgramForm',
            'saveFeeTypeForm',
            'saveSpecialPrograms',
            'saveRequirementBlockForm',
            'saveRequirementSection',
            'saveInformationBlockForm',
            'saveInformationSection',
            'saveReRegistrationFeeForm',
            'saveReRegistration',
            'removeLogo',
            'removeHomepageStep',
            'removeSchedule',
            'removeCustomStatus',
            'removeCustomFormField',
            'removeAdmissionPath',
            'removeEducationProgram',
            'removeFeeType',
            'removeRequirementBlock',
            'removeInformationBlock',
            'removeReRegistrationFee',
        ] as $target) {
            $this->assertStringContainsString($target, $targets);
        }

        $this->actingAs($admin)
            ->get(route('ppdb.web-settings'))
            ->assertOk()
            ->assertSee('wire:target="'.$targets.'"', false);
    }

    public function test_profile_settings_can_be_saved_for_selected_institution(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->orderBy('sort_order')->firstOrFail();
        $academicYearId = AcademicYear::query()->where('name', '2026/2027')->valueOrFail('id');

        $this->actingAs($admin);

        Livewire::test(WebSettings::class)
            ->set('institutionId', $institution->id)
            ->set('profileTitle', 'PPDB '.$institution->name.' Unggulan')
            ->set('profilePhone', '08123456789')
            ->set('profileAddress', 'Jl. Cendekia No. 1')
            ->set('profileEmail', 'ppdb@example.test')
            ->set('profileContactName', 'Panitia PPDB')
            ->set('profileContactPhone', '08123456780')
            ->set('profileStatus', 'active')
            ->set('profileAcademicYearId', $academicYearId)
            ->set('profileSortOrder', '3')
            ->set('profileWebsiteUrl', 'https://example.test/ppdb')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('ppdb_web_settings', [
            'institution_id' => $institution->id,
            'site_title' => 'PPDB '.$institution->name.' Unggulan',
            'school_phone' => '08123456789',
            'school_email' => 'ppdb@example.test',
            'registration_contact_name' => 'Panitia PPDB',
            'registration_contact_phone' => '08123456780',
            'ppdb_status' => 'active',
            'academic_year_id' => $academicYearId,
            'sort_order' => 3,
            'website_url' => 'https://example.test/ppdb',
        ]);
    }

    public function test_default_ppdb_web_settings_are_created_when_page_is_loaded(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->orderBy('sort_order')->firstOrFail();

        $this->actingAs($admin);

        Livewire::test(WebSettings::class)
            ->set('institutionId', $institution->id)
            ->assertSet('institutionId', $institution->id);

        $setting = PpdbWebSetting::query()->where('institution_id', $institution->id)->first();

        $this->assertNotNull($setting);
        $this->assertSame('inactive', $setting->ppdb_status);
        $this->assertNotEmpty($setting->homepage_steps);
        $this->assertSame([], $setting->schedule_items);
        $this->assertSame([], $setting->custom_statuses);
        $this->assertNotEmpty($setting->standard_form_sections);
        $this->assertSame([], $setting->custom_form_sections);
        $this->assertSame([], data_get($setting->requirement_sections, 'blocks', []));
        $this->assertSame([], data_get($setting->information_sections, 'blocks', []));
    }

    public function test_homepage_schedule_statuses_special_programs_and_re_registration_can_be_saved_with_new_structure(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->orderBy('sort_order')->firstOrFail();
        $major = Major::query()->where('code', 'science')->firstOrFail();
        $admissionPathId = (string) Str::uuid();
        $feeTypeId = (string) Str::uuid();

        $this->actingAs($admin);

        $component = Livewire::test(WebSettings::class)
            ->set('institutionId', $institution->id);

        $component
            ->set('homepageSteps', [
                [
                    'id' => (string) Str::uuid(),
                    'name' => 'Verifikasi Berkas',
                    'order' => 2,
                    'description' => 'Lengkapi dokumen dan tunggu verifikasi panitia.',
                    'illustration_type' => 'lottie',
                    'lottie_url' => 'https://example.test/animations/verifikasi.json',
                    'illustration_path' => null,
                    'is_visible' => true,
                ],
                [
                    'id' => (string) Str::uuid(),
                    'name' => 'Pendaftaran Awal',
                    'order' => 1,
                    'description' => 'Isi formulir pendaftaran lebih dulu.',
                    'illustration_type' => 'none',
                    'lottie_url' => null,
                    'illustration_path' => null,
                    'is_visible' => false,
                ],
            ])
            ->call('saveHomepage')
            ->assertHasNoErrors();

        $component
            ->set('admissionPaths', [
                [
                    'id' => $admissionPathId,
                    'name' => 'Jalur Santri',
                    'discount_type' => 'nominal',
                    'amount' => 150000,
                    'is_active' => true,
                ],
            ])
            ->set('educationPrograms', [
                [
                    'id' => (string) Str::uuid(),
                    'name' => 'MUKIM',
                    'is_active' => true,
                ],
            ])
            ->set('feeTypes', [
                [
                    'id' => $feeTypeId,
                    'name' => 'Uang Pendaftaran',
                    'is_active' => true,
                ],
            ])
            ->call('saveSpecialPrograms')
            ->assertHasNoErrors();

        $component
            ->set('scheduleItems', [
                [
                    'id' => (string) Str::uuid(),
                    'name' => 'Pendaftaran Gelombang 1',
                    'start_date' => '2026-01-10',
                    'end_date' => '2026-02-10',
                    'quota_type' => 'per_path',
                    'quota_total' => 0,
                    'path_quotas' => [
                        [
                            'admission_path_id' => $admissionPathId,
                            'admission_path_name' => 'Jalur Santri',
                            'quota' => 40,
                        ],
                    ],
                    'fee_scope' => 'per_major',
                    'billing_type_id' => $feeTypeId,
                    'billing_type_name' => 'Uang Pendaftaran',
                    'billing_status_position' => 'after_registration',
                    'fee_amount' => 250000,
                    'original_fee_amount' => 300000,
                    'minimum_payment' => 150000,
                    'notes' => 'Isi 0 jika gratis',
                    'major_prices' => [
                        [
                            'major_id' => $major->id,
                            'major_name' => $major->name,
                            'amount' => 350000,
                        ],
                    ],
                    'status' => 'active',
                    'is_public' => true,
                ],
            ])
            ->call('saveSchedules')
            ->assertHasNoErrors();

        $component
            ->set('customStatuses', [
                [
                    'id' => (string) Str::uuid(),
                    'name' => 'Verifikasi Berkas',
                    'order' => 2,
                    'is_active' => true,
                    'applicant_total' => 0,
                    'created_at' => now()->toIso8601String(),
                ],
                [
                    'id' => (string) Str::uuid(),
                    'name' => 'Pendaftaran',
                    'order' => 1,
                    'is_active' => true,
                    'applicant_total' => 0,
                    'created_at' => now()->toIso8601String(),
                ],
            ])
            ->call('saveCustomStatuses')
            ->assertHasNoErrors();

        $component
            ->set('reRegistrationFees', [
                [
                    'id' => (string) Str::uuid(),
                    'major_id' => $major->id,
                    'major_name' => $major->name,
                    'fee_type_id' => $feeTypeId,
                    'fee_type_name' => 'Uang Pendaftaran',
                    'amount' => 450000,
                    'notes' => 'dibayar saat daftar ulang',
                ],
            ])
            ->call('saveReRegistration')
            ->assertHasNoErrors();

        $setting = PpdbWebSetting::query()->where('institution_id', $institution->id)->firstOrFail();

        $this->assertSame('Pendaftaran Awal', $setting->homepage_steps[0]['name']);
        $this->assertFalse($setting->homepage_steps[0]['is_visible']);
        $this->assertSame('Verifikasi Berkas', $setting->homepage_steps[1]['name']);
        $this->assertSame(2, $setting->homepage_steps[1]['order']);
        $this->assertSame('lottie', $setting->homepage_steps[1]['illustration_type']);
        $this->assertSame('https://example.test/animations/verifikasi.json', $setting->homepage_steps[1]['lottie_url']);
        $this->assertSame('Jalur Santri', $setting->special_programs['admission_paths'][0]['name']);
        $this->assertSame('MUKIM', $setting->special_programs['education_programs'][0]['name']);
        $this->assertSame('Uang Pendaftaran', $setting->special_programs['fee_types'][0]['name']);
        $this->assertSame('per_path', $setting->schedule_items[0]['quota_type']);
        $this->assertSame($admissionPathId, $setting->schedule_items[0]['path_quotas'][0]['admission_path_id']);
        $this->assertSame($major->id, $setting->schedule_items[0]['major_prices'][0]['major_id']);
        $this->assertSame('Pendaftaran', $setting->custom_statuses[0]['name']);
        $this->assertSame(1, $setting->custom_statuses[0]['order']);
        $this->assertSame('Verifikasi Berkas', $setting->custom_statuses[1]['name']);
        $this->assertSame($major->id, $setting->re_registration_steps[0]['major_id']);
        $this->assertSame($feeTypeId, $setting->re_registration_steps[0]['fee_type_id']);
        $this->assertSame(450000, $setting->re_registration_steps[0]['amount']);
    }

    public function test_requirement_and_information_content_blocks_can_be_saved_including_uploaded_images(): void
    {
        Storage::fake('public');
        config()->set('cendekia.storage.media_disk', 'public');

        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->orderBy('sort_order')->firstOrFail();

        $this->actingAs($admin);

        $component = Livewire::test(WebSettings::class)
            ->set('institutionId', $institution->id)
            ->call('startAddingRequirementTextBlock')
            ->set('requirementBlockForm.content', '<h2>Dokumen Wajib</h2><p>Harap disiapkan sebelum daftar.</p><ul><li>Kartu keluarga</li><li>Akta kelahiran</li></ul><a href="javascript:alert(1)" onclick="alert(2)">Link tidak aman</a><a href="https://example.test/info" onclick="alert(3)">Panduan resmi</a><script>alert(4)</script>')
            ->call('saveRequirementBlockForm')
            ->assertHasNoErrors()
            ->call('startAddingRequirementImageBlock')
            ->set('requirementBlockImage', UploadedFile::fake()->image('persyaratan.png', 1200, 1600))
            ->call('saveRequirementBlockForm')
            ->assertHasNoErrors()
            ->call('saveRequirementSection')
            ->assertHasNoErrors()
            ->call('startAddingInformationTextBlock')
            ->set('informationBlockForm.content', '<h3>Informasi Gelombang</h3><p>Kontak panitia dan QR pendaftaran tersedia di sekolah.</p><blockquote>Datang sesuai jadwal.</blockquote>')
            ->call('saveInformationBlockForm')
            ->assertHasNoErrors()
            ->call('saveInformationSection')
            ->assertHasNoErrors();

        $setting = PpdbWebSetting::query()->where('institution_id', $institution->id)->firstOrFail();

        $this->assertSame('text', $setting->requirement_sections['blocks'][0]['type']);
        $this->assertSame('image', $setting->requirement_sections['blocks'][1]['type']);
        $this->assertNotEmpty($setting->requirement_sections['blocks'][1]['image_path']);
        $this->assertStringContainsString('<h2>Dokumen Wajib</h2>', $setting->requirement_sections['blocks'][0]['content']);
        $this->assertStringContainsString('<li>Kartu keluarga</li>', $setting->requirement_sections['blocks'][0]['content']);
        $this->assertStringContainsString('href="https://example.test/info"', $setting->requirement_sections['blocks'][0]['content']);
        $this->assertStringNotContainsString('javascript:', $setting->requirement_sections['blocks'][0]['content']);
        $this->assertStringNotContainsString('onclick', $setting->requirement_sections['blocks'][0]['content']);
        $this->assertStringNotContainsString('<script', $setting->requirement_sections['blocks'][0]['content']);
        $this->assertStringContainsString('<h3>Informasi Gelombang</h3>', $setting->information_sections['blocks'][0]['content']);
        $this->assertStringContainsString('<blockquote>Datang sesuai jadwal.</blockquote>', $setting->information_sections['blocks'][0]['content']);
        Storage::disk('public')->assertExists($setting->requirement_sections['blocks'][1]['image_path']);

        $this->get(route('ppdb.public.show', $institution->code))
            ->assertOk()
            ->assertSee('<h2>Dokumen Wajib</h2>', false)
            ->assertSee('<li>Kartu keluarga</li>', false)
            ->assertSee('href="https://example.test/info"', false)
            ->assertSee('<h3>Informasi Gelombang</h3>', false)
            ->assertDontSee('javascript:', false)
            ->assertDontSee('alert(4)', false);
    }

    public function test_custom_money_form_field_can_be_configured(): void
    {
        $admin = $this->actingAsAdmin();
        $institution = StaffInstitution::query()->orderBy('sort_order')->firstOrFail();

        $this->actingAs($admin);

        Livewire::test(WebSettings::class)
            ->set('institutionId', $institution->id)
            ->call('startAddingCustomFormField')
            ->set('customFieldForm.label', 'Estimasi Biaya Tambahan')
            ->set('customFieldForm.category', 'Informasi Tambahan')
            ->set('customFieldForm.input_type', 'Uang')
            ->set('customFieldForm.is_visible', true)
            ->set('customFieldForm.is_required', false)
            ->call('saveCustomFormField')
            ->assertHasNoErrors()
            ->call('saveCustomForm')
            ->assertHasNoErrors();

        $setting = PpdbWebSetting::query()->where('institution_id', $institution->id)->firstOrFail();

        $this->assertSame('Estimasi Biaya Tambahan', $setting->custom_form_sections[0]['label']);
        $this->assertSame('Uang', $setting->custom_form_sections[0]['input_type']);
    }

    public function test_public_preview_page_renders_and_tracks_visit(): void
    {
        $this->seedBaseData();
        $this->seed(StudentDummySeeder::class);

        $institution = StaffInstitution::query()->where('code', 'madrasah')->firstOrFail();
        $setting = app(PpdbWebSettingsService::class)->forInstitution($institution);

        $response = $this->get(route('ppdb.public.show', $institution->code));

        $response->assertOk()
            ->assertSee($institution->name)
            ->assertSee('Alya Putri Ramadhani')
            ->assertSee('Alur Pendaftaran')
            ->assertSee('Status PPDB saat ini belum aktif')
            ->assertSee('Belum ada jadwal gelombang yang dipublikasikan oleh admin.')
            ->assertSee('Konten persyaratan belum diisi oleh admin.')
            ->assertDontSee('Tambahkan teks, gambar, dan susunan konten persyaratan PPDB sesuai kebutuhan instansi.');

        $this->assertDatabaseHas('ppdb_page_visits', [
            'institution_id' => $institution->id,
            'ppdb_web_setting_id' => $setting->id,
            'page_key' => 'landing',
        ]);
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
