<?php

namespace App\Enums;

enum AcademicAssignmentStatus: string
{
    case Draft = 'draft';
    case Assigned = 'assigned';
    case Reviewing = 'reviewing';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Assigned => 'Dibagikan',
            self::Reviewing => 'Diperiksa',
            self::Graded => 'Dinilai',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Assigned => 'info',
            self::Reviewing => 'warning',
            self::Graded => 'success',
        };
    }
}
