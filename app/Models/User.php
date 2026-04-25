<?php

namespace App\Models;

use App\Enums\UserIdentityType;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'name',
    'email',
    'password',
    'status',
    'must_change_password',
    'last_login_at',
    'last_login_ip',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use HasUuids;
    use Notifiable;
    use SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
            'status' => UserStatus::class,
        ];
    }

    /**
     * @return HasMany<ApiRefreshToken, $this>
     */
    public function apiRefreshTokens(): HasMany
    {
        return $this->hasMany(ApiRefreshToken::class);
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_user_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function profileable(): MorphTo
    {
        return $this->morphTo();
    }

    public function identityType(): ?UserIdentityType
    {
        return UserIdentityType::fromProfileable($this->profileable);
    }

    public function displayName(): string
    {
        $profileName = data_get($this->profileable, 'full_name');

        return filled($profileName) ? $profileName : $this->name;
    }

    public function avatarInitials(): string
    {
        $parts = preg_split('/\s+/', trim($this->displayName())) ?: [];

        $initials = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'U';
    }

    public function avatarUrl(): ?string
    {
        $path = data_get($this->profileable, 'photo_path');

        if (! filled($path)) {
            return null;
        }

        $disk = config('cendekia.storage.media_disk', config('filesystems.default'));
        $diskConfig = config("filesystems.disks.$disk", []);

        if (($diskConfig['driver'] ?? null) === 's3' && blank($diskConfig['url'] ?? null)) {
            return null;
        }

        return Storage::disk($disk)->url($path);
    }
}
