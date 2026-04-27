<?php

namespace Tests\Feature\Settings;

use App\Enums\RoleName;
use App\Livewire\Settings\InstitutionProfileIndex;
use App\Models\InstitutionProfile;
use App\Models\StaffInstitution;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class InstitutionProfileSettingsTest extends TestCase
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

    public function test_authorized_user_can_open_institution_profile_settings_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('settings.institution-profile'))
            ->assertOk()
            ->assertSee('Profil Instansi')
            ->assertSeeLivewire(InstitutionProfileIndex::class);
    }

    public function test_admin_can_save_institution_profile_settings(): void
    {
        Storage::fake('public');
        config()->set('cendekia.storage.media_disk', 'public');

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(InstitutionProfileIndex::class)
            ->set('institutionId', $institution->id)
            ->set('shortName', 'SD Primanus Cendekia')
            ->set('educationStage', 'SD')
            ->set('tagline', 'Sekolah dasar berbasis karakter dan teknologi')
            ->set('heroTitle', 'SD Primanus Cendekia')
            ->set('heroDescription', 'Profil umum SD Primanus Cendekia.')
            ->set('overview', 'Sekolah dasar yang berfokus pada karakter, literasi, dan teknologi.')
            ->set('vision', 'Menjadi sekolah dasar unggul yang ramah anak.')
            ->set('missionItemsText', "Misi satu\nMisi dua")
            ->set('principalName', 'Rina Sari')
            ->set('principalTitle', 'Kepala Sekolah')
            ->set('accreditation', 'A')
            ->set('address', 'Jl. Sekolah Dasar No. 1')
            ->set('phone', '021800900')
            ->set('email', 'sd@example.test')
            ->set('whatsappPhone', '081234567891')
            ->set('websiteUrl', 'https://sd.example.test')
            ->set('mapsUrl', 'https://maps.example.test/sd')
            ->set('programHighlightsText', "Tahfiz\nCoding Club")
            ->set('facilityItemsText', "Lab Komputer\nPerpustakaan")
            ->set('achievementItemsText', "Juara 1 Olimpiade Sains Kota\nSekolah Adiwiyata Tingkat Kabupaten")
            ->set('gallery', [
                UploadedFile::fake()->image('gallery-1.png'),
                UploadedFile::fake()->image('gallery-2.png'),
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Profil instansi berhasil disimpan.');

        $profile = InstitutionProfile::query()->where('institution_id', $institution->id)->firstOrFail();

        $this->assertSame('SD Primanus Cendekia', $profile->short_name);
        $this->assertSame(['Misi satu', 'Misi dua'], $profile->mission_items);
        $this->assertSame(['Tahfiz', 'Coding Club'], $profile->program_highlights);
        $this->assertSame(['Lab Komputer', 'Perpustakaan'], $profile->facility_items);
        $this->assertSame([
            'Juara 1 Olimpiade Sains Kota',
            'Sekolah Adiwiyata Tingkat Kabupaten',
        ], $profile->achievement_items);
        $this->assertCount(2, $profile->gallery_paths ?? []);
        Storage::disk(config('cendekia.storage.media_disk'))->assertExists($profile->gallery_paths[0]);
        Storage::disk(config('cendekia.storage.media_disk'))->assertExists($profile->gallery_paths[1]);

        $this->assertDatabaseHas('institution_profiles', [
            'institution_id' => $institution->id,
            'short_name' => 'SD Primanus Cendekia',
            'accreditation' => 'A',
            'email' => 'sd@example.test',
        ]);
    }

    public function test_admin_can_remove_institution_gallery_image(): void
    {
        Storage::fake('public');
        config()->set('cendekia.storage.media_disk', 'public');

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();

        Storage::disk('public')->put('institution-gallery/photo-1.png', 'fake-image');
        Storage::disk('public')->put('institution-gallery/photo-2.png', 'fake-image');

        InstitutionProfile::query()->create([
            'institution_id' => $institution->id,
            'short_name' => 'SD Primanus Cendekia',
            'gallery_paths' => [
                'institution-gallery/photo-1.png',
                'institution-gallery/photo-2.png',
            ],
        ]);

        $this->actingAs($this->admin);

        Livewire::test(InstitutionProfileIndex::class)
            ->set('institutionId', $institution->id)
            ->call('removeGalleryImage', 0)
            ->assertHasNoErrors()
            ->assertSee('Foto galeri instansi berhasil dihapus.');

        $profile = InstitutionProfile::query()->where('institution_id', $institution->id)->firstOrFail();

        $this->assertSame(['institution-gallery/photo-2.png'], $profile->gallery_paths);
        Storage::disk('public')->assertMissing('institution-gallery/photo-1.png');
        Storage::disk('public')->assertExists('institution-gallery/photo-2.png');
    }
}
