<?php

namespace App\Enums;

enum AcademicAttendanceStatus: string
{
    case Present = 'present';
    case Permit = 'permit';
    case Sick = 'sick';
    case Absent = 'absent';
    case Late = 'late';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Permit => 'Izin',
            self::Sick => 'Sakit',
            self::Absent => 'Alfa',
            self::Late => 'Terlambat',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Present => 'success',
            self::Permit => 'info',
            self::Sick => 'warning',
            self::Absent => 'danger',
            self::Late => 'warning',
        };
    }
}
