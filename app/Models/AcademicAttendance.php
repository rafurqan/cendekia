<?php

namespace App\Models;

use App\Enums\AcademicAttendanceScope;
use App\Enums\AcademicAttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'institution_id',
    'academic_year_id',
    'classroom_id',
    'academic_subject_id',
    'academic_schedule_id',
    'academic_event_id',
    'scope',
    'attendable_type',
    'attendable_id',
    'attendance_date',
    'status',
    'minutes',
    'checked_in_at',
    'checked_out_at',
    'notes',
    'recorded_by',
])]
class AcademicAttendance extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'scope' => AcademicAttendanceScope::class,
            'status' => AcademicAttendanceStatus::class,
            'attendance_date' => 'date',
            'minutes' => 'integer',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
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
     * @return BelongsTo<AcademicSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AcademicSchedule::class, 'academic_schedule_id');
    }

    /**
     * @return BelongsTo<AcademicEvent, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(AcademicEvent::class, 'academic_event_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function attendable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
