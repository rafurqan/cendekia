<?php

namespace App\Enums;

enum FinanceTransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Reversal = 'reversal';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Pemasukan',
            self::Expense => 'Pengeluaran',
            self::Reversal => 'Koreksi',
        };
    }
}
