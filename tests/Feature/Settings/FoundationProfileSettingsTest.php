<?php

namespace Tests\Feature\Settings;

use App\Enums\RoleName;
use App\Livewire\Settings\FoundationProfileIndex;
use App\Models\FoundationProfile;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FoundationProfileSettingsTest extends TestCase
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

    public function test_authorized_user_can_open_foundation_profile_settings_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('settings.foundation-profile'))
            ->assertOk()
            ->assertSee('Profil Yayasan')
            ->assertSeeLivewire(FoundationProfileIndex::class);
    }

    public function test_admin_can_save_foundation_profile_settings(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(FoundationProfileIndex::class)
            ->set('name', 'Yayasan Cendekia Nusantara')
            ->set('shortName', 'Cendekia Nusantara')
            ->set('establishedYear', '2005')
            ->set('tagline', 'Pendidikan berjenjang dalam satu naungan')
            ->set('heroTitle', 'Portal Yayasan Cendekia Nusantara')
            ->set('heroDescription', 'Pusat informasi yayasan dan seluruh instansinya.')
            ->set('about', 'Yayasan membawahi beberapa sekolah.')
            ->set('vision', 'Visi yayasan yang tertata.')
            ->set('missionItemsText', "Misi satu\nMisi dua")
            ->set('chairpersonName', 'Siti Rahma')
            ->set('chairpersonTitle', 'Ketua Yayasan')
            ->set('address', 'Jl. Pendidikan No. 12')
            ->set('phone', '021555777')
            ->set('email', 'yayasan@example.test')
            ->set('whatsappPhone', '081234567890')
            ->set('websiteUrl', 'https://yayasan.example.test')
            ->set('officeHours', 'Senin-Jumat 08.00-16.00')
            ->set('mapsUrl', 'https://maps.example.test/yayasan')
            ->set('instagramUrl', 'https://instagram.com/yayasan.cendekia')
            ->set('facebookUrl', 'https://facebook.com/yayasan.cendekia')
            ->set('youtubeUrl', 'https://youtube.com/@yayasancendekia')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Profil yayasan berhasil disimpan.');

        $profile = FoundationProfile::query()->where('key', 'default')->firstOrFail();

        $this->assertSame('Yayasan Cendekia Nusantara', $profile->name);
        $this->assertSame('2005', $profile->established_year);
        $this->assertSame('Portal Yayasan Cendekia Nusantara', $profile->hero_title);
        $this->assertSame(['Misi satu', 'Misi dua'], $profile->mission_items);
        $this->assertSame('Siti Rahma', $profile->chairperson_name);
        $this->assertSame('Senin-Jumat 08.00-16.00', $profile->office_hours);
        $this->assertSame('https://instagram.com/yayasan.cendekia', $profile->instagram_url);

        $this->assertDatabaseHas('foundation_profiles', [
            'key' => 'default',
            'name' => 'Yayasan Cendekia Nusantara',
            'email' => 'yayasan@example.test',
            'established_year' => '2005',
            'chairperson_name' => 'Siti Rahma',
        ]);
    }
}
