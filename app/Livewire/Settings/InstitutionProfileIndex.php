<?php

namespace App\Livewire\Settings;

use App\Enums\PermissionName;
use App\Models\InstitutionProfile;
use App\Models\StaffInstitution;
use App\Services\InstitutionProfileService;
use App\Services\PpdbWebSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;

class InstitutionProfileIndex extends Component
{
    use WithFileUploads;

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public string $institutionId = '';

    public string $shortName = '';

    public string $educationStage = '';

    public string $tagline = '';

    public string $heroTitle = '';

    public string $heroDescription = '';

    public string $overview = '';

    public string $vision = '';

    public string $missionItemsText = '';

    public string $principalName = '';

    public string $principalTitle = '';

    public string $accreditation = '';

    public string $address = '';

    public string $phone = '';

    public string $email = '';

    public string $whatsappPhone = '';

    public string $websiteUrl = '';

    public string $mapsUrl = '';

    public string $programHighlightsText = '';

    public string $facilityItemsText = '';

    public string $achievementItemsText = '';

    public ?string $existingLogoPath = null;

    /**
     * @var array<int, string>
     */
    public array $existingGalleryPaths = [];

    public $logo = null;

    public array $gallery = [];

    public bool $canUpdate = false;

    public function mount(): void
    {
        Gate::authorize(PermissionName::SettingsView->value);

        $this->canUpdate = Gate::allows(PermissionName::SettingsUpdate->value);
        $institution = $this->institutions()->first();

        if ($institution) {
            $this->institutionId = $institution->id;
            $this->loadProfile();
        }
    }

    public function render(): View
    {
        $institutions = $this->institutions();
        $currentInstitution = $this->currentInstitution();
        $currentPpdbSetting = $currentInstitution
            ? app(PpdbWebSettingsService::class)->forInstitutionOrDefault($currentInstitution)
            : null;

        return view('livewire.settings.institution-profile-index', [
            'institutions' => $institutions,
            'currentInstitution' => $currentInstitution,
            'currentPpdbSetting' => $currentPpdbSetting,
            'activeInstitutionCount' => $institutions->where('is_active', true)->count(),
            'publicFoundationUrl' => route('foundation.public.show'),
            'publicInstitutionUrl' => $currentInstitution ? route('foundation.public.institution', $currentInstitution->code) : null,
            'publicPpdbUrl' => $currentInstitution ? route('ppdb.public.show', $currentInstitution->code) : null,
        ]);
    }

    public function updatedInstitutionId(): void
    {
        $this->loadProfile();
    }

    public function loadingTargets(): string
    {
        return 'save,removeLogo,removeGalleryImage';
    }

    public function save(): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $profile = $this->currentProfile();

        if (! $profile) {
            return;
        }

        $validated = $this->validate([
            'shortName' => ['nullable', 'string', 'max:255'],
            'educationStage' => ['nullable', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'heroTitle' => ['nullable', 'string', 'max:255'],
            'heroDescription' => ['nullable', 'string', 'max:2000'],
            'overview' => ['nullable', 'string'],
            'vision' => ['nullable', 'string'],
            'missionItemsText' => ['nullable', 'string'],
            'principalName' => ['nullable', 'string', 'max:255'],
            'principalTitle' => ['nullable', 'string', 'max:255'],
            'accreditation' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'whatsappPhone' => ['nullable', 'string', 'max:50'],
            'websiteUrl' => ['nullable', 'url', 'max:255'],
            'mapsUrl' => ['nullable', 'url', 'max:255'],
            'programHighlightsText' => ['nullable', 'string'],
            'facilityItemsText' => ['nullable', 'string'],
            'achievementItemsText' => ['nullable', 'string'],
            'gallery' => ['nullable', 'array'],
            'gallery.*' => ['image', 'max:10240'],
            'logo' => ['nullable', 'image', 'max:10240'],
        ], attributes: [
            'shortName' => 'nama singkat instansi',
            'educationStage' => 'jenjang pendidikan',
            'tagline' => 'tagline',
            'heroTitle' => 'judul hero',
            'heroDescription' => 'deskripsi hero',
            'overview' => 'profil instansi',
            'vision' => 'visi',
            'missionItemsText' => 'misi',
            'principalName' => 'nama pimpinan',
            'principalTitle' => 'jabatan pimpinan',
            'accreditation' => 'akreditasi',
            'address' => 'alamat',
            'phone' => 'telepon',
            'email' => 'email',
            'whatsappPhone' => 'nomor WhatsApp',
            'websiteUrl' => 'website',
            'mapsUrl' => 'tautan peta',
            'programHighlightsText' => 'program unggulan',
            'facilityItemsText' => 'fasilitas',
            'achievementItemsText' => 'prestasi',
            'gallery' => 'galeri instansi',
            'gallery.*' => 'foto galeri',
            'logo' => 'logo instansi',
        ]);

        $this->profileService()->saveProfile($profile, [
            'short_name' => $validated['shortName'] ?: null,
            'education_stage' => $validated['educationStage'] ?: null,
            'tagline' => $validated['tagline'] ?: null,
            'hero_title' => $validated['heroTitle'] ?: null,
            'hero_description' => $validated['heroDescription'] ?: null,
            'overview' => $validated['overview'] ?: null,
            'vision' => $validated['vision'] ?: null,
            'mission_items' => $this->linesToArray($validated['missionItemsText'] ?? ''),
            'principal_name' => $validated['principalName'] ?: null,
            'principal_title' => $validated['principalTitle'] ?: null,
            'accreditation' => $validated['accreditation'] ?: null,
            'address' => $validated['address'] ?: null,
            'phone' => $validated['phone'] ?: null,
            'email' => $validated['email'] ?: null,
            'whatsapp_phone' => $validated['whatsappPhone'] ?: null,
            'website_url' => $validated['websiteUrl'] ?: null,
            'maps_url' => $validated['mapsUrl'] ?: null,
            'program_highlights' => $this->linesToArray($validated['programHighlightsText'] ?? ''),
            'facility_items' => $this->linesToArray($validated['facilityItemsText'] ?? ''),
            'achievement_items' => $this->linesToArray($validated['achievementItemsText'] ?? ''),
            'gallery' => $this->gallery,
            'logo' => $this->logo,
        ]);

        $this->logo = null;
        $this->gallery = [];
        $this->loadProfile();
        $this->flashSuccess('Profil instansi berhasil disimpan.');
    }

    public function removeLogo(): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $profile = $this->currentProfile();

        if (! $profile || ! filled($this->existingLogoPath)) {
            return;
        }

        $this->profileService()->saveProfile($profile, [
            'remove_logo' => true,
        ]);

        $this->logo = null;
        $this->loadProfile();
        $this->flashSuccess('Logo instansi berhasil dihapus.');
    }

    public function removeGalleryImage(int $index): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $profile = $this->currentProfile();
        $path = $this->existingGalleryPaths[$index] ?? null;

        if (! $profile || blank($path)) {
            return;
        }

        $this->profileService()->saveProfile($profile, [
            'remove_gallery_paths' => [$path],
        ]);

        $this->loadProfile();
        $this->flashSuccess('Foto galeri instansi berhasil dihapus.');
    }

    protected function loadProfile(): void
    {
        $profile = $this->currentProfile();

        if (! $profile) {
            return;
        }

        $this->logo = null;
        $this->shortName = (string) ($profile->short_name ?? '');
        $this->educationStage = (string) ($profile->education_stage ?? '');
        $this->tagline = (string) ($profile->tagline ?? '');
        $this->heroTitle = (string) ($profile->hero_title ?? '');
        $this->heroDescription = (string) ($profile->hero_description ?? '');
        $this->overview = (string) ($profile->overview ?? '');
        $this->vision = (string) ($profile->vision ?? '');
        $this->missionItemsText = $this->arrayToLines((array) ($profile->mission_items ?? []));
        $this->principalName = (string) ($profile->principal_name ?? '');
        $this->principalTitle = (string) ($profile->principal_title ?? '');
        $this->accreditation = (string) ($profile->accreditation ?? '');
        $this->address = (string) ($profile->address ?? '');
        $this->phone = (string) ($profile->phone ?? '');
        $this->email = (string) ($profile->email ?? '');
        $this->whatsappPhone = (string) ($profile->whatsapp_phone ?? '');
        $this->websiteUrl = (string) ($profile->website_url ?? '');
        $this->mapsUrl = (string) ($profile->maps_url ?? '');
        $this->programHighlightsText = $this->arrayToLines((array) ($profile->program_highlights ?? []));
        $this->facilityItemsText = $this->arrayToLines((array) ($profile->facility_items ?? []));
        $this->achievementItemsText = $this->arrayToLines((array) ($profile->achievement_items ?? []));
        $this->existingLogoPath = $profile->logo_path;
        $this->existingGalleryPaths = collect($profile->gallery_paths ?? [])
            ->map(fn (mixed $path): string => (string) $path)
            ->filter()
            ->values()
            ->all();
        $this->gallery = [];
    }

    protected function currentInstitution(): ?StaffInstitution
    {
        if ($this->institutionId === '') {
            return null;
        }

        return $this->institutions()->firstWhere('id', $this->institutionId);
    }

    protected function currentProfile(): ?InstitutionProfile
    {
        $institution = $this->currentInstitution();

        if (! $institution) {
            return null;
        }

        return $this->profileService()->forInstitution($institution);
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
    protected function linesToArray(string $text): array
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
    protected function arrayToLines(array $items): string
    {
        return collect($items)
            ->map(fn (mixed $item): string => trim((string) $item))
            ->filter()
            ->implode(PHP_EOL);
    }

    protected function profileService(): InstitutionProfileService
    {
        return app(InstitutionProfileService::class);
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }
}
