<?php

namespace App\Models;

use App\Enums\Gender;
use App\Models\Concerns\HasMemberCard;
use App\Models\Concerns\HasUserAccount;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'full_name',
    'email',
    'phone',
    'status',
    'nip',
    'employee_type',
    'institution_id',
    'identity_number',
    'employee_number',
    'birth_place',
    'birth_date',
    'gender',
    'address',
    'start_date',
    'rank_group_id',
    'structural_position',
    'functional_position',
    'education_level_id',
    'nuptk',
    'teacher_type_id',
    'photo_path',
])]
class Teacher extends Model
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
            'start_date' => 'date',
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
     * @return BelongsTo<RankGroup, $this>
     */
    public function rankGroup(): BelongsTo
    {
        return $this->belongsTo(RankGroup::class, 'rank_group_id');
    }

    /**
     * @return BelongsTo<EducationLevel, $this>
     */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class, 'education_level_id');
    }

    /**
     * @return BelongsTo<TeacherType, $this>
     */
    public function teacherType(): BelongsTo
    {
        return $this->belongsTo(TeacherType::class, 'teacher_type_id');
    }

    /**
     * @return HasMany<AcademicSchedule, $this>
     */
    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class);
    }
}
