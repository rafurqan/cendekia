<?php

namespace App\Models;

use App\Enums\AcademicWeekday;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'institution_id',
    'academic_year_id',
    'classroom_id',
    'academic_subject_id',
    'teacher_id',
    'day_of_week',
    'start_slot_number',
    'jp_count',
    'start_time',
    'end_time',
    'room',
    'notes',
    'sort_order',
    'is_active',
])]
class AcademicSchedule extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'day_of_week' => AcademicWeekday::class,
            'start_slot_number' => 'integer',
            'jp_count' => 'integer',
            'sort_order' => 'integer',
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

    /**
     * @return HasMany<AcademicAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(AcademicAttendance::class);
    }

    /**
     * @return HasMany<ScheduleEntry, $this>
     */
    public function scheduleEntries(): HasMany
    {
        return $this->hasMany(ScheduleEntry::class, 'legacy_academic_schedule_id');
    }

    public function timeRange(): string
    {
        return $this->formatTime($this->start_time).' - '.$this->formatTime($this->end_time);
    }

    public function durationMinutes(): int
    {
        [$startHour, $startMinute] = $this->timeParts($this->start_time);
        [$endHour, $endMinute] = $this->timeParts($this->end_time);

        return max(0, (($endHour * 60) + $endMinute) - (($startHour * 60) + $startMinute));
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    protected function formatTime(?string $time): string
    {
        return substr((string) $time, 0, 5);
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function timeParts(?string $time): array
    {
        $parts = explode(':', (string) $time);

        return [
            (int) ($parts[0] ?? 0),
            (int) ($parts[1] ?? 0),
        ];
    }
}
