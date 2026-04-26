<?php

namespace App\Enums;

enum FinanceNormalBalance: string
{
    case Debit = 'debit';
    case Credit = 'credit';

    public function label(): string
    {
        return match ($this) {
            self::Debit => 'Debit',
            self::Credit => 'Kredit',
        };
    }
}
