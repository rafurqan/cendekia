<?php

namespace Tests\Feature\Ppdb;

use App\Enums\RoleName;
use App\Livewire\Ppdb\ApplicantsIndex;
use App\Models\Major;
use App\Models\PpdbRegistration;
use App\Models\StaffInstitution;
use App\Models\User;
use App\Services\PpdbWebSettingsService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
