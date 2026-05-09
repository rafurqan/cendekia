<?php

namespace App\Livewire\Settings;

use App\Enums\PermissionName;
use App\Models\StaffInstitution;
use App\Services\FoundationProfileService;
use App\Services\PpdbWebSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;

class FoundationProfileIndex extends Component
{
    use WithFileUploads;

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public string $name = '';

    public string $shortName = '';

    public string $establishedYear = '';

    public string $tagline = '';

    public string $heroTitle = '';

    public string $heroDescription = '';

    public string $about = '';

    public string $vision = '';

    public string $missionItemsText = '';

    public string $chairpersonName = '';

    public string $chairpersonTitle = '';

    public string $address = '';

    public string $phone = '';

    public string $email = '';

    public string $whatsappPhone = '';

    public string $websiteUrl = '';

    public string $officeHours = '';

    public string $mapsUrl = '';

    public string $instagramUrl = '';

    public string $facebookUrl = '';

    public string $youtubeUrl = '';

    public ?string $existingLogoPath = null;

    public $logo = null;

    public bool $canUpdate = false;

    public function mount(): void
    {
        Gate::authorize(PermissionName::SettingsView->value);

        $this->canUpdate = Gate::allows(PermissionName::SettingsUpdate->value);
        $this->loadProfile();
    }

    public function render(): View
    {
        $institutions = $this->institutions();
        $institutionProfiles = $institutions->map(function (StaffInstitution $institution): array {
            $setting = app(PpdbWebSettingsService::class)->forInstitutionOrDefault($institution);

            return [
                'institution' => $institution,
                'setting' => $setting,
            ];
        });

        return view('livewire.settings.foundation-profile-index', [
            'institutions' => $institutions,
            'institutionProfiles' => $institutionProfiles,
            'activeInstitutionCount' => $institutions->where('is_active', true)->count(),
            'activePpdbCount' => $institutionProfiles
                ->filter(fn (array $row): bool => ($row['setting']->ppdb_status ?? 'inactive') === 'active')
                ->count(),
            'publicUrl' => route('foundation.public.show'),
        ]);
    }

    public function loadingTargets(): string
    {
        return 'save,removeLogo';
    }

    public function save(): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'shortName' => ['nullable', 'string', 'max:100'],
            'establishedYear' => ['nullable', 'string', 'max:20'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'heroTitle' => ['nullable', 'string', 'max:255'],
            'heroDescription' => ['nullable', 'string', 'max:2000'],
            'about' => ['nullable', 'string'],
            'vision' => ['nullable', 'string'],
            'missionItemsText' => ['nullable', 'string'],
            'chairpersonName' => ['nullable', 'string', 'max:255'],
            'chairpersonTitle' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'whatsappPhone' => ['nullable', 'string', 'max:50'],
            'websiteUrl' => ['nullable', 'url', 'max:255'],
            'officeHours' => ['nullable', 'string', 'max:255'],
            'mapsUrl' => ['nullable', 'url', 'max:255'],
            'instagramUrl' => ['nullable', 'url', 'max:255'],
            'facebookUrl' => ['nullable', 'url', 'max:255'],
            'youtubeUrl' => ['nullable', 'url', 'max:255'],
            'logo' => ['nullable', 'image', 'max:10240'],
        ], attributes: [
            'name' => 'nama yayasan',
            'shortName' => 'nama singkat',
            'establishedYear' => 'tahun berdiri',
            'tagline' => 'tagline',
            'heroTitle' => 'judul hero',
            'heroDescription' => 'deskripsi hero',
            'about' => 'profil yayasan',
            'vision' => 'visi',
            'missionItemsText' => 'misi',
            'chairpersonName' => 'nama ketua yayasan',
            'chairpersonTitle' => 'jabatan ketua yayasan',
            'address' => 'alamat',
            'phone' => 'telepon',
            'email' => 'email',
            'whatsappPhone' => 'nomor WhatsApp',
            'websiteUrl' => 'website',
            'officeHours' => 'jam layanan',
            'mapsUrl' => 'tautan peta',
            'instagramUrl' => 'tautan Instagram',
            'facebookUrl' => 'tautan Facebook',
            'youtubeUrl' => 'tautan YouTube',
            'logo' => 'logo yayasan',
        ]);

        $this->profileService()->saveProfile($this->profileService()->current(), [
            'name' => $validated['name'],
            'short_name' => $validated['shortName'] ?: null,
            'established_year' => $validated['establishedYear'] ?: null,
            'tagline' => $validated['tagline'] ?: null,
            'hero_title' => $validated['heroTitle'] ?: null,
            'hero_description' => $validated['heroDescription'] ?: null,
            'about' => $validated['about'] ?: null,
            'vision' => $validated['vision'] ?: null,
            'mission_items' => $this->missionItemsFromText($validated['missionItemsText'] ?? ''),
            'chairperson_name' => $validated['chairpersonName'] ?: null,
            'chairperson_title' => $validated['chairpersonTitle'] ?: null,
            'address' => $validated['address'] ?: null,
            'phone' => $validated['phone'] ?: null,
            'email' => $validated['email'] ?: null,
            'whatsapp_phone' => $validated['whatsappPhone'] ?: null,
            'website_url' => $validated['websiteUrl'] ?: null,
            'office_hours' => $validated['officeHours'] ?: null,
            'maps_url' => $validated['mapsUrl'] ?: null,
            'instagram_url' => $validated['instagramUrl'] ?: null,
            'facebook_url' => $validated['facebookUrl'] ?: null,
            'youtube_url' => $validated['youtubeUrl'] ?: null,
            'logo' => $this->logo,
        ]);

        $this->logo = null;
        $this->loadProfile();
        $this->flashSuccess('Profil yayasan berhasil disimpan.');
    }

    public function removeLogo(): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        if (! filled($this->existingLogoPath)) {
            return;
        }

        $this->profileService()->saveProfile($this->profileService()->current(), [
            'remove_logo' => true,
        ]);

        $this->logo = null;
        $this->loadProfile();
        $this->flashSuccess('Logo yayasan berhasil dihapus.');
    }

    protected function loadProfile(): void
    {
        $profile = $this->profileService()->current();

        $this->name = (string) $profile->name;
        $this->shortName = (string) ($profile->short_name ?? '');
        $this->establishedYear = (string) ($profile->established_year ?? '');
        $this->tagline = (string) ($profile->tagline ?? '');
        $this->heroTitle = (string) ($profile->hero_title ?? '');
        $this->heroDescription = (string) ($profile->hero_description ?? '');
        $this->about = (string) ($profile->about ?? '');
        $this->vision = (string) ($profile->vision ?? '');
        $this->missionItemsText = $this->missionItemsToText((array) ($profile->mission_items ?? []));
        $this->chairpersonName = (string) ($profile->chairperson_name ?? '');
        $this->chairpersonTitle = (string) ($profile->chairperson_title ?? '');
        $this->address = (string) ($profile->address ?? '');
        $this->phone = (string) ($profile->phone ?? '');
        $this->email = (string) ($profile->email ?? '');
        $this->whatsappPhone = (string) ($profile->whatsapp_phone ?? '');
        $this->websiteUrl = (string) ($profile->website_url ?? '');
        $this->officeHours = (string) ($profile->office_hours ?? '');
        $this->mapsUrl = (string) ($profile->maps_url ?? '');
        $this->instagramUrl = (string) ($profile->instagram_url ?? '');
        $this->facebookUrl = (string) ($profile->facebook_url ?? '');
        $this->youtubeUrl = (string) ($profile->youtube_url ?? '');
        $this->existingLogoPath = $profile->logo_path;
    }

    /**
     * @return Collection<int, StaffInstitution>
     */
    protected function institutions(): Collection
    {
        return StaffInstitution::query()
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, string>
     */
    protected function missionItemsFromText(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text) ?: [])
            ->map(fn (string $item): string => trim($item))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $items
     */
    protected function missionItemsToText(array $items): string
    {
        return collect($items)
            ->map(fn (mixed $item): string => trim((string) $item))
            ->filter()
            ->implode(PHP_EOL);
    }

    protected function profileService(): FoundationProfileService
    {
        return app(FoundationProfileService::class);
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }
}
