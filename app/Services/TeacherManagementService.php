<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Events\ActivityOccurred;
use App\Models\Teacher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TeacherManagementService
{
    public function create(array $attributes): Teacher
    {
        return DB::transaction(function () use ($attributes): Teacher {
            $teacher = Teacher::query()->create([
                ...$this->profileAttributes($attributes),
                'photo_path' => $this->storePhoto($attributes['photo'] ?? null),
            ]);

            app(MemberCardService::class)->sync(
                $teacher,
                $attributes['card_number'] ?? null,
                $attributes['card_uid'] ?? null,
                $attributes['card_pin'] ?? null,
            );

            $this->syncLinkedUser($teacher->fresh('memberCard'), filled($attributes['card_pin'] ?? null));

            event(new ActivityOccurred(
                eventName: 'teachers.created',
                category: 'members',
                description: 'Data guru baru dibuat.',
                actor: Auth::user(),
                subject: $teacher,
                changes: Arr::except($attributes, ['photo']),
            ));

            return $teacher->load(['institution', 'rankGroup', 'educationLevel', 'teacherType', 'memberCard', 'user']);
        });
    }

    public function update(Teacher $teacher, array $attributes): Teacher
    {
        return DB::transaction(function () use ($attributes, $teacher): Teacher {
            $updates = $this->profileAttributes($attributes);

            if (($attributes['remove_photo'] ?? false) && filled($teacher->photo_path)) {
                Storage::disk($this->mediaDisk())->delete($teacher->photo_path);
                $updates['photo_path'] = null;
            }

            if ($attributes['photo'] ?? null) {
                if (filled($teacher->photo_path)) {
                    Storage::disk($this->mediaDisk())->delete($teacher->photo_path);
                }

                $updates['photo_path'] = $this->storePhoto($attributes['photo']);
            }

            $teacher->update($updates);
            app(MemberCardService::class)->sync(
                $teacher->fresh(),
                $attributes['card_number'] ?? null,
                $attributes['card_uid'] ?? null,
                $attributes['card_pin'] ?? null,
            );
            $this->syncLinkedUser($teacher->fresh('memberCard'), filled($attributes['card_pin'] ?? null));

            $freshTeacher = $teacher->fresh(['institution', 'rankGroup', 'educationLevel', 'teacherType', 'memberCard', 'user']);

            event(new ActivityOccurred(
                eventName: 'teachers.updated',
                category: 'members',
                description: 'Data guru diperbarui.',
                actor: Auth::user(),
                subject: $freshTeacher,
                changes: Arr::except($attributes, ['photo']),
            ));

            return $freshTeacher;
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
            'teacher_type_id',
            'status',
        ]);
    }

    protected function storePhoto(mixed $photo): ?string
    {
        if (! $photo instanceof UploadedFile) {
            return null;
        }

        return $photo->store('teacher-photos', $this->mediaDisk());
    }

    protected function mediaDisk(): string
    {
        return (string) config('cendekia.storage.media_disk', 'public');
    }

    protected function syncLinkedUser(Teacher $teacher, bool $createIfMissing = false): void
    {
        app(MobileAccountProvisioningService::class)->sync($teacher, RoleName::Teacher, $createIfMissing);
    }
}
