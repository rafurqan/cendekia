<?php

namespace App\Enums;

enum AdministrationStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Active = 'active';
    case Paid = 'paid';
    case Partial = 'partial';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';
    case Archived = 'archived';
    case Sent = 'sent';
    case Failed = 'failed';
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Terbit',
            self::Active => 'Aktif',
            self::Paid => 'Lunas',
            self::Partial => 'Sebagian',
            self::Overdue => 'Tunggakan',
            self::Cancelled => 'Dibatalkan',
            self::Archived => 'Arsip',
            self::Sent => 'Terkirim',
            self::Failed => 'Gagal',
            self::Open => 'Terbuka',
            self::Closed => 'Selesai',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(array $cases): array
    {
        return collect($cases)
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
