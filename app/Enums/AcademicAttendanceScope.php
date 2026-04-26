<?php

namespace App\Enums;

enum AcademicAttendanceScope: string
{
    case DailyStudent = 'daily_student';
    case DailyStaff = 'daily_staff';
    case SubjectTeacher = 'subject_teacher';
    case ActivityStudent = 'activity_student';

    public function label(): string
    {
        return match ($this) {
            self::DailyStudent => 'Presensi Harian Siswa',
            self::DailyStaff => 'Presensi Harian Guru & Staf',
            self::SubjectTeacher => 'Presensi Mapel Guru',
            self::ActivityStudent => 'Presensi Kegiatan Siswa',
        };
    }
}
