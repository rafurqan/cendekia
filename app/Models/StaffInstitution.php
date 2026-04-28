<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'code',
    'name',
    'sort_order',
    'is_active',
])]
class StaffInstitution extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<StaffProfile, $this>
     */
    public function staffProfiles(): HasMany
    {
        return $this->hasMany(StaffProfile::class, 'institution_id');
    }

    /**
     * @return HasMany<PpdbRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(PpdbRegistration::class, 'institution_id');
    }

    /**
     * @return HasMany<AcademicSchedule, $this>
     */
    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'institution_id');
    }

    /**
     * @return HasMany<AcademicSubject, $this>
     */
    public function academicSubjects(): HasMany
    {
        return $this->hasMany(AcademicSubject::class, 'institution_id');
    }

    /**
     * @return HasMany<ClassroomTemplate, $this>
     */
    public function classroomTemplates(): HasMany
    {
        return $this->hasMany(ClassroomTemplate::class, 'institution_id');
    }

    /**
     * @return HasMany<Classroom, $this>
     */
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'institution_id');
    }

    /**
     * @return HasMany<StudentClassroomAssignment, $this>
     */
    public function studentClassroomAssignments(): HasMany
    {
        return $this->hasMany(StudentClassroomAssignment::class, 'institution_id');
    }

    /**
     * @return HasOne<InstitutionProfile, $this>
     */
    public function institutionProfile(): HasOne
    {
        return $this->hasOne(InstitutionProfile::class, 'institution_id');
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
