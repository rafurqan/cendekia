<?php

namespace Tests\Feature\Foundation;

use App\Models\FoundationProfile;
use App\Models\InstitutionProfile;
use App\Models\StaffInstitution;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);
    }

    public function test_root_public_site_renders_foundation_profile_and_institution_links(): void
    {
        $response = $this->get(route('foundation.public.show'));

        $response->assertOk()
            ->assertSee('Yayasan Cendekia')
            ->assertSee('SD Primanus')
            ->assertSee('SMP Unggulan Al Istiqomah')
            ->assertSee('SMA Primanus Boarding Scholl')
            ->assertSee(route('foundation.public.institution', 'school'), false)
            ->assertSee(route('ppdb.public.show', 'school'), false)
            ->assertSee(route('ppdb.public.register', 'school'), false)
            ->assertSee(route('ppdb.public.status', 'school'), false);

        $this->assertDatabaseMissing('foundation_profiles', [
            'key' => 'default',
            'name' => 'Yayasan Cendekia',
        ]);
    }

    public function test_root_public_site_only_lists_active_institutions(): void
    {
        StaffInstitution::query()->where('code', 'madrasah')->firstOrFail()->update([
            'is_active' => false,
        ]);

        $this->get(route('foundation.public.show'))
            ->assertOk()
            ->assertSee('SD Primanus')
            ->assertDontSee('SMP Unggulan Al Istiqomah');
    }

    public function test_existing_foundation_profile_content_is_shown_on_public_site(): void
    {
        FoundationProfile::query()->create([
            'key' => 'default',
            'name' => 'Yayasan Cendekia Mulia',
            'short_name' => 'Cendekia Mulia',
            'established_year' => '2005',
            'tagline' => 'Tagline yayasan',
            'hero_title' => 'Portal Yayasan Cendekia Mulia',
            'hero_description' => 'Deskripsi custom yayasan.',
            'about' => 'Profil yayasan custom.',
            'vision' => 'Visi custom.',
            'mission_items' => ['Misi custom satu', 'Misi custom dua'],
            'chairperson_name' => 'Ahmad Fauzi',
            'chairperson_title' => 'Ketua Yayasan',
            'address' => 'Jl. Yayasan No. 10',
            'phone' => '021000111',
            'email' => 'halo@yayasan.test',
            'whatsapp_phone' => '0812000111',
            'office_hours' => 'Senin-Jumat 08.00-16.00',
        ]);

        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();

        InstitutionProfile::query()->create([
            'institution_id' => $institution->id,
            'short_name' => 'SD Primanus Cendekia',
            'education_stage' => 'SD',
            'tagline' => 'Sekolah dasar unggul dan ramah anak',
            'hero_title' => 'SD Primanus Cendekia',
            'hero_description' => 'Deskripsi instansi custom.',
            'overview' => 'Profil instansi custom.',
            'vision' => 'Visi sekolah dasar custom.',
            'mission_items' => ['Misi SD satu'],
            'principal_name' => 'Rina Sari',
            'principal_title' => 'Kepala Sekolah',
            'accreditation' => 'A',
            'address' => 'Jl. SD No. 1',
            'phone' => '021333444',
            'email' => 'sd@cendekia.test',
            'website_url' => 'https://sd.cendekia.test',
            'maps_url' => 'https://maps.example.test/sd',
            'program_highlights' => ['Tahfiz', 'Coding Club'],
            'facility_items' => ['Lab Komputer', 'Perpustakaan'],
            'achievement_items' => ['Juara 1 Olimpiade Sains Kota'],
            'gallery_paths' => [
                'institution-gallery/sd-photo-1.jpg',
                'institution-gallery/sd-photo-2.jpg',
                'institution-gallery/sd-photo-3.jpg',
                'institution-gallery/sd-photo-4.jpg',
            ],
        ]);

        $this->get(route('foundation.public.show'))
            ->assertOk()
            ->assertSee('Yayasan Cendekia Mulia')
            ->assertSee('Portal Yayasan Cendekia Mulia')
            ->assertSee('Profil yayasan custom.')
            ->assertSee('Misi custom satu')
            ->assertSee('2005')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Senin-Jumat 08.00-16.00')
            ->assertSee('Jl. Yayasan No. 10');

        $this->get(route('foundation.public.show'))
            ->assertOk()
            ->assertSee('SD Primanus Cendekia')
            ->assertSee('Sekolah dasar unggul dan ramah anak')
            ->assertSee('Akreditasi A')
            ->assertSee('Rina Sari')
            ->assertSee('Tahfiz')
            ->assertSee('Coding Club')
            ->assertSee('Lab Komputer')
            ->assertSee('Perpustakaan')
            ->assertSee('Juara 1 Olimpiade Sains Kota')
            ->assertSee('Galeri Instansi')
            ->assertSee('institution-gallery/sd-photo-1.jpg')
            ->assertSee('+1 foto')
            ->assertSee('Jl. SD No. 1');
    }

    public function test_public_institution_profile_page_renders_custom_content_and_ppdb_links(): void
    {
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();

        InstitutionProfile::query()->create([
            'institution_id' => $institution->id,
            'short_name' => 'SD Primanus Cendekia',
            'education_stage' => 'SD',
            'tagline' => 'Sekolah dasar unggul dan ramah anak',
            'hero_title' => 'Profil SD Primanus Cendekia',
            'hero_description' => 'Halaman profil umum SD Primanus Cendekia.',
            'overview' => 'Sekolah dasar yang fokus pada karakter, literasi, dan teknologi.',
            'vision' => 'Menjadi sekolah dasar unggul dan berakhlak.',
            'mission_items' => ['Misi SD satu', 'Misi SD dua'],
            'principal_name' => 'Rina Sari',
            'principal_title' => 'Kepala Sekolah',
            'accreditation' => 'A',
            'address' => 'Jl. SD No. 1',
            'phone' => '021333444',
            'email' => 'sd@cendekia.test',
            'website_url' => 'https://sd.cendekia.test',
            'maps_url' => 'https://maps.example.test/sd',
            'program_highlights' => ['Tahfiz', 'Coding Club'],
            'facility_items' => ['Lab Komputer', 'Perpustakaan'],
            'achievement_items' => ['Juara 1 Olimpiade Sains Kota'],
            'gallery_paths' => [
                'institution-gallery/sd-photo-1.jpg',
                'institution-gallery/sd-photo-2.jpg',
            ],
        ]);

        $this->get(route('foundation.public.institution', $institution->code))
            ->assertOk()
            ->assertSee('Profil SD Primanus Cendekia')
            ->assertSee('Sekolah dasar unggul dan ramah anak')
            ->assertSee('Sekolah dasar yang fokus pada karakter, literasi, dan teknologi.')
            ->assertSee('Menjadi sekolah dasar unggul dan berakhlak.')
            ->assertSee('Misi SD satu')
            ->assertSee('Akreditasi A')
            ->assertSee('Tahfiz')
            ->assertSee('Lab Komputer')
            ->assertSee('Juara 1 Olimpiade Sains Kota')
            ->assertSee('Rina Sari')
            ->assertSee('Jl. SD No. 1')
            ->assertSee('institution-gallery/sd-photo-1.jpg')
            ->assertSee(route('foundation.public.show'), false)
            ->assertSee(route('ppdb.public.show', $institution->code), false)
            ->assertSee(route('ppdb.public.register', $institution->code), false)
            ->assertSee(route('ppdb.public.status', $institution->code), false);
    }

    public function test_public_institution_profile_page_returns_not_found_for_inactive_institution(): void
    {
        $institution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $institution->update([
            'is_active' => false,
        ]);

        $this->get(route('foundation.public.institution', $institution->code))
            ->assertNotFound();
    }
}
