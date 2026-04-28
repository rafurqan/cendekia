<?php

namespace App\Models;

use App\Enums\Gender;
use App\Models\Concerns\HasMemberCard;
use App\Models\Concerns\HasUserAccount;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'institution_id',
    'previous_school_name',
    'previous_school_npsn',
    'identity_number',
    'kip_number',
    'full_name',
    'email',
    'phone',
    'status',
    'nis',
    'nisn',
    'birth_place',
    'birth_date',
    'gender',
    'address',
    'photo_path',
    'academic_year_id',
    'grade_level_id',
    'classroom_id',
    'major_id',
    'dorm_room_id',
])]
class Student extends Model
{
    use HasMemberCard;
    use HasUserAccount;
    use HasUuids;
    use SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'gender' => Gender::class,
        ];
    }

    /**
     * @return BelongsTo<StaffInstitution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(StaffInstitution::class, 'institution_id');
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<Major, $this>
     */
    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    /**
     * @return BelongsTo<DormRoom, $this>
     */
    public function dormRoom(): BelongsTo
    {
        return $this->belongsTo(DormRoom::class);
    }

    /**
     * @return HasMany<StudentGuardian, $this>
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    /**
     * @return HasMany<StudentClassroomAssignment, $this>
     */
    public function classroomAssignments(): HasMany
    {
        return $this->hasMany(StudentClassroomAssignment::class);
    }

    /**
     * @return BelongsToMany<StudentTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(StudentTag::class);
    }
}
