<?php

namespace App\Enums;

enum GuardianRelation: string
{
    case Father = 'father';
    case Mother = 'mother';
    case Guardian = 'guardian';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Father->value => 'Ayah',
            self::Mother->value => 'Ibu',
            self::Guardian->value => 'Wali',
        ];
    }
}
