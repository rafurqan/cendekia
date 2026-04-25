<?php

namespace App\Enums;

use App\Models\ParentProfile;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Model;

enum UserIdentityType: string
{
    case Staff = 'staff';
    case Teacher = 'teacher';
    case Student = 'student';
    case Parent = 'parent';

    public function label(): string
    {
        return match ($this) {
            self::Staff => 'Staf',
            self::Teacher => 'Guru',
            self::Student => 'Siswa',
            self::Parent => 'Orang Tua',
        };
    }

    public function modelClass(): string
    {
        return match ($this) {
            self::Staff => StaffProfile::class,
            self::Teacher => Teacher::class,
            self::Student => Student::class,
            self::Parent => ParentProfile::class,
        };
    }

    /**
     * @return array<string, class-string<Model>>
     */
    public static function morphMap(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->modelClass()])
            ->all();
    }

    public static function fromRole(string $roleName): self
    {
        return match ($roleName) {
            RoleName::Teacher->value => self::Teacher,
            RoleName::Student->value => self::Student,
            RoleName::Parent->value => self::Parent,
            default => self::Staff,
        };
    }

    public static function fromProfileable(?Model $profileable): ?self
    {
        if (! $profileable) {
            return null;
        }

        return collect(self::cases())
            ->first(fn (self $type): bool => $profileable instanceof ($type->modelClass()));
    }
}
