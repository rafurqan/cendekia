<?php

namespace App\Services;

use App\Events\ActivityOccurred;
use App\Models\StaffProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StaffManagementService
{
    public function create(array $attributes): StaffProfile
    {
        return DB::transaction(function () use ($attributes): StaffProfile {
            $staffProfile = StaffProfile::query()->create([
                ...$this->profileAttributes($attributes),
                'photo_path' => $this->storePhoto($attributes['photo'] ?? null),
            ]);

            app(MemberCardService::class)->sync(
                $staffProfile,
                $attributes['card_number'] ?? null,
                $attributes['card_uid'] ?? null,
            );

            $this->syncLinkedUser($staffProfile);

            event(new ActivityOccurred(
                eventName: 'staff-profiles.created',
                category: 'members',
                description: 'Data staf baru dibuat.',
                actor: Auth::user(),
                subject: $staffProfile,
                changes: Arr::except($attributes, ['photo']),
            ));

            return $staffProfile->load(['institution', 'rankGroup', 'educationLevel', 'staffType', 'memberCard', 'user']);
        });
    }

    public function update(StaffProfile $staffProfile, array $attributes): StaffProfile
    {
        return DB::transaction(function () use ($attributes, $staffProfile): StaffProfile {
            $updates = $this->profileAttributes($attributes);

            if (($attributes['remove_photo'] ?? false) && filled($staffProfile->photo_path)) {
                Storage::disk($this->mediaDisk())->delete($staffProfile->photo_path);
                $updates['photo_path'] = null;
            }

            if ($attributes['photo'] ?? null) {
                if (filled($staffProfile->photo_path)) {
                    Storage::disk($this->mediaDisk())->delete($staffProfile->photo_path);
                }

                $updates['photo_path'] = $this->storePhoto($attributes['photo']);
            }

            $staffProfile->update($updates);
            app(MemberCardService::class)->sync(
                $staffProfile->fresh(),
                $attributes['card_number'] ?? null,
                $attributes['card_uid'] ?? null,
            );
            $this->syncLinkedUser($staffProfile->fresh());

            $freshProfile = $staffProfile->fresh(['institution', 'rankGroup', 'educationLevel', 'staffType', 'memberCard', 'user']);

            event(new ActivityOccurred(
                eventName: 'staff-profiles.updated',
                category: 'members',
                description: 'Data staf diperbarui.',
                actor: Auth::user(),
                subject: $freshProfile,
                changes: Arr::except($attributes, ['photo']),
            ));

            return $freshProfile;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function profileAttributes(array $attributes): array
    {
        return Arr::only($attributes, [
            'institution_id',
            'identity_number',
            'full_name',
            'birth_place',
            'birth_date',
            'gender',
            'address',
            'email',
            'phone',
            'employee_number',
            'start_date',
            'rank_group_id',
            'structural_position',
            'functional_position',
            'education_level_id',
            'nuptk',
            'staff_type_id',
            'status',
        ]);
    }

    protected function storePhoto(mixed $photo): ?string
    {
        if (! $photo instanceof UploadedFile) {
            return null;
        }

        return $photo->store('staff-photos', $this->mediaDisk());
    }

    protected function mediaDisk(): string
    {
        return (string) config('cendekia.storage.media_disk', 'public');
    }

    protected function syncLinkedUser(StaffProfile $staffProfile): void
    {
        $user = $staffProfile->user;

        if (! $user) {
            return;
        }

        $updates = [
            'name' => $staffProfile->full_name,
            'status' => $staffProfile->status,
        ];

        if (filled($staffProfile->email)) {
            $updates['email'] = $staffProfile->email;
        }

        $user->update($updates);
    }
}
