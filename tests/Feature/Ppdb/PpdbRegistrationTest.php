<?php

namespace Tests\Feature\Ppdb;

use App\Enums\RoleName;
use App\Livewire\Ppdb\ApplicantsIndex;
use App\Models\Major;
use App\Models\MemberCard;
use App\Models\PpdbRegistration;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\User;
use App\Services\PpdbWebSettingsService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
            ->assertSee('Nama Lengkap')
            ->assertSee('Jurusan')
            ->assertSee('Program Favorit')
            ->assertSee('Robotik')
            ->assertSee('Portofolio Prestasi')
            ->assertDontSee('name="values[email]"', false);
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

        $response = $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => [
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

        $this->post(route('ppdb.public.register.store', $institution->code), [
            'values' => [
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
