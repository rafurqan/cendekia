<?php

namespace App\Models;

use App\Enums\AcademicAssignmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'institution_id',
    'academic_year_id',
    'classroom_id',
    'academic_subject_id',
    'teacher_id',
    'title',
    'assigned_at',
    'due_at',
    'status',
    'max_score',
    'submission_count',
    'notes',
    'is_active',
])]
class AcademicAssignment extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'assigned_at' => 'date',
            'due_at' => 'datetime',
            'status' => AcademicAssignmentStatus::class,
            'max_score' => 'decimal:2',
            'submission_count' => 'integer',
            'is_active' => 'boolean',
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
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<AcademicSubject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(AcademicSubject::class, 'academic_subject_id');
    }

    /**
     * @return BelongsTo<Teacher, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
