<?php

namespace App\Services;

use App\Events\ActivityOccurred;
use App\Models\InstitutionProfile;
use App\Models\StaffInstitution;
use App\Support\Institution\InstitutionProfileDefaults;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class InstitutionProfileService
{
    public function forInstitutionOrDefault(StaffInstitution $institution): InstitutionProfile
    {
        if (! Schema::hasTable('institution_profiles')) {
            return new InstitutionProfile([
                'institution_id' => $institution->id,
                ...InstitutionProfileDefaults::make($institution),
            ]);
        }

        $profile = InstitutionProfile::query()
            ->where('institution_id', $institution->id)
            ->first();

        return $profile?->fresh(['institution']) ?? new InstitutionProfile([
            'institution_id' => $institution->id,
            ...InstitutionProfileDefaults::make($institution),
        ]);
    }

    public function forInstitution(StaffInstitution $institution): InstitutionProfile
    {
        if (! Schema::hasTable('institution_profiles')) {
            return new InstitutionProfile([
                'institution_id' => $institution->id,
                ...InstitutionProfileDefaults::make($institution),
            ]);
        }

        $profile = InstitutionProfile::query()->firstOrCreate(
            ['institution_id' => $institution->id],
            InstitutionProfileDefaults::make($institution),
        );

        return $profile->fresh(['institution']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveProfile(InstitutionProfile $profile, array $attributes): InstitutionProfile
    {
        return DB::transaction(function () use ($profile, $attributes): InstitutionProfile {
            $updates = Arr::only($attributes, [
                'short_name',
                'education_stage',
                'tagline',
                'hero_title',
                'hero_description',
                'overview',
                'vision',
                'mission_items',
                'principal_name',
                'principal_title',
                'accreditation',
                'address',
                'phone',
                'email',
                'whatsapp_phone',
                'website_url',
                'maps_url',
                'program_highlights',
                'facility_items',
                'achievement_items',
            ]);

            $updates['mission_items'] = $this->normalizeTextList($updates['mission_items'] ?? []);
            $updates['program_highlights'] = $this->normalizeTextList($updates['program_highlights'] ?? []);
            $updates['facility_items'] = $this->normalizeTextList($updates['facility_items'] ?? []);
            $updates['achievement_items'] = $this->normalizeTextList($updates['achievement_items'] ?? []);
            $galleryPaths = collect($profile->gallery_paths ?? [])
                ->map(fn (mixed $path): string => (string) $path)
                ->filter()
                ->values();

            $removedGalleryPaths = collect($attributes['remove_gallery_paths'] ?? [])
                ->map(fn (mixed $path): string => (string) $path)
                ->filter()
                ->values();

            if ($removedGalleryPaths->isNotEmpty()) {
                $galleryPaths = $galleryPaths
                    ->reject(fn (string $path): bool => $removedGalleryPaths->contains($path))
                    ->values();

                $removedGalleryPaths
                    ->each(fn (string $path): bool => Storage::disk($this->mediaDisk())->delete($path));
            }

            if (($attributes['remove_logo'] ?? false) && filled($profile->logo_path)) {
                Storage::disk($this->mediaDisk())->delete($profile->logo_path);
                $updates['logo_path'] = null;
            }

            if (($attributes['logo'] ?? null) instanceof UploadedFile) {
                if (filled($profile->logo_path)) {
                    Storage::disk($this->mediaDisk())->delete($profile->logo_path);
                }

                $updates['logo_path'] = $attributes['logo']->store('institution-logos', $this->mediaDisk());
            }

            $newGalleryPaths = collect(Arr::wrap($attributes['gallery'] ?? []))
                ->filter(fn (mixed $file): bool => $file instanceof UploadedFile)
                ->map(fn (UploadedFile $file): string => $file->store('institution-gallery', $this->mediaDisk()))
                ->values();

            $updates['gallery_paths'] = $galleryPaths
                ->concat($newGalleryPaths)
                ->unique()
                ->values()
                ->all();

            $profile->update($updates);

            event(new ActivityOccurred(
                eventName: 'institution.profile.updated',
                category: 'system',
                description: 'Profil instansi diperbarui.',
                actor: Auth::user(),
                subject: $profile->fresh(),
                changes: Arr::except($updates, ['logo_path']),
                context: [
                    'institution_id' => $profile->institution_id,
                    'institution_profile_id' => $profile->id,
                ],
            ));

            return $profile->fresh(['institution']);
        });
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, string>
     */
    protected function normalizeTextList(array $items): array
    {
        return collect($items)
            ->map(fn (mixed $item): string => trim((string) $item))
            ->filter()
            ->values()
            ->all();
    }

    protected function mediaDisk(): string
    {
        return (string) config('cendekia.storage.media_disk', 'public');
    }
}
