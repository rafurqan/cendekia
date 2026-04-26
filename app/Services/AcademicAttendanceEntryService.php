<?php

namespace App\Services;

use App\Enums\AcademicAttendanceScope;
use App\Enums\AcademicAttendanceStatus;
use App\Models\AcademicAttendance;
use App\Models\User;

class AcademicAttendanceEntryService
{
    /**
     * @param  array<int, array<string, mixed>>  $records
     */
    public function recordMany(array $records, User $recorder): int
    {
        $saved = 0;

        foreach ($records as $record) {
            $scope = $record['scope'] instanceof AcademicAttendanceScope
                ? $record['scope']->value
                : (string) $record['scope'];

            $status = $record['status'] instanceof AcademicAttendanceStatus
                ? $record['status']->value
                : (string) $record['status'];

            AcademicAttendance::query()->updateOrCreate(
                [
                    'scope' => $scope,
                    'attendable_type' => $record['attendable_type'],
                    'attendable_id' => $record['attendable_id'],
                    'attendance_date' => $record['attendance_date'],
                    'classroom_id' => $record['classroom_id'] ?? null,
                    'academic_subject_id' => $record['academic_subject_id'] ?? null,
                    'academic_schedule_id' => $record['academic_schedule_id'] ?? null,
                ],
                [
                    'institution_id' => $record['institution_id'] ?? null,
                    'academic_year_id' => $record['academic_year_id'] ?? null,
                    'status' => $status,
                    'minutes' => max(0, (int) ($record['minutes'] ?? 0)),
                    'notes' => blank($record['notes'] ?? null) ? null : str($record['notes'])->limit(500, '')->toString(),
                    'recorded_by' => $recorder->id,
                ],
            );

            $saved++;
        }

        return $saved;
    }
}
