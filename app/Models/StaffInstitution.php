<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'code',
    'name',
    'level',
    'academic_term_mode',
    'terms_per_year',
    'has_majors',
    'default_curriculum_id',
    'jp_duration_minutes',
    'lesson_start_time',
    'lesson_breaks',
    'jp_per_day_max',
    'school_days',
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
            'terms_per_year' => 'integer',
            'has_majors' => 'boolean',
            'jp_duration_minutes' => 'integer',
            'lesson_breaks' => 'array',
            'jp_per_day_max' => 'integer',
            'school_days' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Curriculum, $this>
     */
    public function defaultCurriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'default_curriculum_id');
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
     * @return HasMany<AcademicPeriod, $this>
     */
    public function academicPeriods(): HasMany
    {
        return $this->hasMany(AcademicPeriod::class, 'institution_id');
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
