<?php

namespace App\Enums;

enum AcademicReportStatus: string
{
    case Draft = 'draft';
    case Reviewed = 'reviewed';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Reviewed => 'Diperiksa',
            self::Published => 'Diterbitkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Reviewed => 'warning',
            self::Published => 'success',
        };
    }
}
