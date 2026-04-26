<?php

namespace App\Enums;

enum AcademicEventCategory: string
{
    case General = 'general';
    case Activity = 'activity';
    case Exam = 'exam';
    case Holiday = 'holiday';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Umum',
            self::Activity => 'Kegiatan',
            self::Exam => 'Ujian',
            self::Holiday => 'Libur',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::General => 'neutral',
            self::Activity => 'success',
            self::Exam => 'warning',
            self::Holiday => 'info',
        };
    }
}
