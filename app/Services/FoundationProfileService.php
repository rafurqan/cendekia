<?php

namespace App\Services;

use App\Events\ActivityOccurred;
use App\Models\FoundationProfile;
use App\Support\Foundation\FoundationProfileDefaults;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class FoundationProfileService
{
    public function currentOrDefault(): FoundationProfile
    {
        if (! Schema::hasTable('foundation_profiles')) {
            return new FoundationProfile([
                'key' => FoundationProfileDefaults::KEY,
                ...FoundationProfileDefaults::make(),
            ]);
        }

        $profile = FoundationProfile::query()
            ->where('key', FoundationProfileDefaults::KEY)
            ->first();

        return $profile?->fresh() ?? new FoundationProfile([
            'key' => FoundationProfileDefaults::KEY,
            ...FoundationProfileDefaults::make(),
        ]);
    }

    public function current(): FoundationProfile
    {
        if (! Schema::hasTable('foundation_profiles')) {
            return new FoundationProfile([
                'key' => FoundationProfileDefaults::KEY,
                ...FoundationProfileDefaults::make(),
            ]);
        }

        $profile = FoundationProfile::query()->firstOrCreate(
            ['key' => FoundationProfileDefaults::KEY],
            FoundationProfileDefaults::make(),
        );

        return $profile->fresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveProfile(FoundationProfile $profile, array $attributes): FoundationProfile
    {
        return DB::transaction(function () use ($profile, $attributes): FoundationProfile {
            $updates = Arr::only($attributes, [
                'name',
                'short_name',
                'established_year',
                'tagline',
                'hero_title',
                'hero_description',
                'about',
                'vision',
                'mission_items',
                'chairperson_name',
                'chairperson_title',
                'address',
                'phone',
                'email',
                'whatsapp_phone',
                'website_url',
                'office_hours',
                'maps_url',
                'instagram_url',
                'facebook_url',
                'youtube_url',
            ]);

            $updates['mission_items'] = collect($updates['mission_items'] ?? [])
                ->map(fn (mixed $item): string => trim((string) $item))
                ->filter()
                ->values()
                ->all();

            if (($attributes['remove_logo'] ?? false) && filled($profile->logo_path)) {
                Storage::disk($this->mediaDisk())->delete($profile->logo_path);
                $updates['logo_path'] = null;
            }

            if (($attributes['logo'] ?? null) instanceof UploadedFile) {
                if (filled($profile->logo_path)) {
                    Storage::disk($this->mediaDisk())->delete($profile->logo_path);
                }

                $updates['logo_path'] = $attributes['logo']->store('foundation-logos', $this->mediaDisk());
            }

            $profile->update($updates);

            event(new ActivityOccurred(
                eventName: 'foundation.profile.updated',
                category: 'system',
                description: 'Profil yayasan diperbarui.',
                actor: Auth::user(),
                subject: $profile->fresh(),
                changes: Arr::except($updates, ['logo_path']),
                context: [
                    'foundation_profile_id' => $profile->id,
                ],
            ));

            return $profile->fresh();
        });
    }

    protected function mediaDisk(): string
    {
        return (string) config('cendekia.storage.media_disk', 'public');
    }
}
