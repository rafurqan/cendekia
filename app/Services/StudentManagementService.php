<?php

namespace App\Services;

use App\Enums\GuardianRelation;
use App\Enums\RoleName;
use App\Events\ActivityOccurred;
use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
use App\Models\StudentGuardian;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudentManagementService
{
    public function create(array $attributes): Student
    {
        return DB::transaction(function () use ($attributes): Student {
            $student = Student::query()->create([
                ...$this->studentAttributes($attributes),
                'photo_path' => $this->storePhoto($attributes['photo'] ?? null),
            ]);

            app(MemberCardService::class)->sync(
                $student,
                $attributes['card_number'] ?? null,
                $attributes['card_uid'] ?? null,
                $attributes['card_pin'] ?? null,
            );

            $student->tags()->sync($attributes['tag_ids'] ?? []);
            $this->syncGuardians($student, $attributes);
            $this->syncLinkedUser($student->fresh('memberCard'), filled($attributes['card_pin'] ?? null));
            $this->syncClassroomAssignment($student->fresh(), $attributes);

            $freshStudent = $this->freshStudent($student);

            event(new ActivityOccurred(
                eventName: 'students.created',
                category: 'members',
                description: 'Data siswa baru dibuat.',
                actor: Auth::user(),
                subject: $freshStudent,
                changes: Arr::except($attributes, ['photo']),
            ));

            return $freshStudent;
        });
    }

    public function update(Student $student, array $attributes): Student
    {
        return DB::transaction(function () use ($attributes, $student): Student {
            $updates = $this->studentAttributes($attributes);

            if (($attributes['remove_photo'] ?? false) && filled($student->photo_path)) {
                Storage::disk($this->mediaDisk())->delete($student->photo_path);
                $updates['photo_path'] = null;
            }

            if ($attributes['photo'] ?? null) {
                if (filled($student->photo_path)) {
                    Storage::disk($this->mediaDisk())->delete($student->photo_path);
                }

                $updates['photo_path'] = $this->storePhoto($attributes['photo']);
            }

            $student->update($updates);

            app(MemberCardService::class)->sync(
                $student->fresh(),
                $attributes['card_number'] ?? null,
                $attributes['card_uid'] ?? null,
                $attributes['card_pin'] ?? null,
            );

            $student->tags()->sync($attributes['tag_ids'] ?? []);
            $this->syncGuardians($student->fresh(), $attributes);
            $this->syncLinkedUser($student->fresh('memberCard'), filled($attributes['card_pin'] ?? null));
            $this->syncClassroomAssignment($student->fresh(), $attributes);

            $freshStudent = $this->freshStudent($student->fresh());

            event(new ActivityOccurred(
                eventName: 'students.updated',
                category: 'members',
                description: 'Data siswa diperbarui.',
                actor: Auth::user(),
                subject: $freshStudent,
                changes: Arr::except($attributes, ['photo']),
            ));

            return $freshStudent;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function studentAttributes(array $attributes): array
    {
        return Arr::only($attributes, [
            'institution_id',
            'previous_school_name',
            'previous_school_npsn',
            'identity_number',
            'kip_number',
            'full_name',
            'birth_place',
            'birth_date',
            'gender',
            'address',
            'email',
            'phone',
            'nis',
            'nisn',
            'academic_year_id',
            'grade_level_id',
            'classroom_id',
            'major_id',
            'dorm_room_id',
            'status',
        ]);
    }

    protected function storePhoto(mixed $photo): ?string
    {
        if (! $photo instanceof UploadedFile) {
            return null;
        }

        return $photo->store('student-photos', $this->mediaDisk());
    }

    protected function mediaDisk(): string
    {
        return (string) config('cendekia.storage.media_disk', 'public');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function syncGuardians(Student $student, array $attributes): void
    {
        $this->syncGuardian($student, GuardianRelation::Father, [
            'full_name' => $attributes['father_name'] ?? null,
            'identity_number' => $attributes['father_identity_number'] ?? null,
            'occupation_id' => $attributes['father_occupation_id'] ?? null,
            'phone' => $attributes['father_phone'] ?? null,
        ]);

        $this->syncGuardian($student, GuardianRelation::Mother, [
            'full_name' => $attributes['mother_name'] ?? null,
            'identity_number' => $attributes['mother_identity_number'] ?? null,
            'occupation_id' => $attributes['mother_occupation_id'] ?? null,
            'phone' => $attributes['mother_phone'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $guardianData
     */
    protected function syncGuardian(Student $student, GuardianRelation $relation, array $guardianData): void
    {
        $allBlank = collect($guardianData)
            ->every(fn (mixed $value): bool => blank($value));

        /** @var StudentGuardian|null $existingGuardian */
        $existingGuardian = $student->guardians()
            ->with('parentProfile')
            ->where('relation', $relation->value)
            ->first();

        if ($allBlank) {
            if ($existingGuardian) {
                $parentProfile = $existingGuardian->parentProfile;
                $existingGuardian->delete();

                if ($parentProfile && $parentProfile->studentGuardians()->count() === 0 && ! $parentProfile->user()->exists()) {
                    $parentProfile->delete();
                }
            }

            return;
        }

        $parentProfile = $existingGuardian?->parentProfile;

        if (! $parentProfile && filled($guardianData['identity_number'] ?? null)) {
            $parentProfile = ParentProfile::query()
                ->where('identity_number', $guardianData['identity_number'])
                ->first();
        }

        if (! $parentProfile) {
            $parentProfile = ParentProfile::query()->create([
                'full_name' => (string) $guardianData['full_name'],
                'email' => null,
                'phone' => blank($guardianData['phone']) ? null : $guardianData['phone'],
                'status' => $student->status,
                'relation' => $relation->value,
                'identity_number' => blank($guardianData['identity_number']) ? null : $guardianData['identity_number'],
                'occupation_id' => blank($guardianData['occupation_id']) ? null : $guardianData['occupation_id'],
                'address' => $student->address,
            ]);
        } else {
            $parentProfile->update([
                'full_name' => (string) $guardianData['full_name'],
                'phone' => blank($guardianData['phone']) ? null : $guardianData['phone'],
                'status' => $student->status,
                'relation' => $relation->value,
                'identity_number' => blank($guardianData['identity_number']) ? null : $guardianData['identity_number'],
                'occupation_id' => blank($guardianData['occupation_id']) ? null : $guardianData['occupation_id'],
                'address' => $student->address,
            ]);
        }

        StudentGuardian::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'relation' => $relation->value,
            ],
            [
                'parent_profile_id' => $parentProfile->id,
            ],
        );
    }

    protected function syncLinkedUser(Student $student, bool $createIfMissing = false): void
    {
        app(MobileAccountProvisioningService::class)->sync($student, RoleName::Student, $createIfMissing);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function syncClassroomAssignment(Student $student, array $attributes): void
    {
        if (blank($student->academic_year_id) || blank($student->classroom_id)) {
            return;
        }

        $academicYear = AcademicYear::query()->find($student->academic_year_id);
        $startedAt = $this->assignmentStartedAt($academicYear, $attributes);
        $endedAt = $this->assignmentEndedAt($academicYear, $attributes);

        StudentClassroomAssignment::query()
            ->where('student_id', $student->id)
            ->where('is_active', true)
            ->where(function ($query) use ($student): void {
                $query
                    ->where('academic_year_id', '!=', $student->academic_year_id)
                    ->orWhere('classroom_id', '!=', $student->classroom_id);
            })
            ->update([
                'is_active' => false,
                'ended_at' => $startedAt,
            ]);

        $assignment = StudentClassroomAssignment::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $student->academic_year_id)
            ->where('classroom_id', $student->classroom_id)
            ->whereDate('started_at', $startedAt)
            ->first();

        if ($assignment instanceof StudentClassroomAssignment) {
            $assignment->update([
                'institution_id' => $student->institution_id,
                'ended_at' => $endedAt,
                'notes' => $attributes['assignment_notes'] ?? 'Sinkron dari form manajemen siswa.',
                'is_active' => true,
            ]);

            return;
        }

        StudentClassroomAssignment::query()->create([
            'student_id' => $student->id,
            'institution_id' => $student->institution_id,
            'academic_year_id' => $student->academic_year_id,
            'classroom_id' => $student->classroom_id,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'notes' => $attributes['assignment_notes'] ?? 'Sinkron dari form manajemen siswa.',
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function assignmentStartedAt(?AcademicYear $academicYear, array $attributes): string
    {
        $value = $attributes['assignment_started_at'] ?? $academicYear?->start_date;

        return Carbon::parse((string) $value)->toDateString();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function assignmentEndedAt(?AcademicYear $academicYear, array $attributes): ?string
    {
        $value = $attributes['assignment_ended_at'] ?? $academicYear?->end_date;

        if (blank($value)) {
            return null;
        }

        return Carbon::parse((string) $value)->toDateString();
    }

    protected function freshStudent(Student $student): Student
    {
        return $student->fresh([
            'institution',
            'academicYear',
            'gradeLevel',
            'classroom',
            'major',
            'dormRoom',
            'memberCard',
            'tags',
            'classroomAssignments.classroom',
            'guardians.parentProfile.occupation',
            'user',
        ]);
    }
}
