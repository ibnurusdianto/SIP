<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'address',
        'password',
        'password_hash',
        'role',
        'is_active',
        'profile_photo_path',
    ];

    protected $hidden = [
        'password',
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if (! empty($user->password) && empty($user->password_hash)) {
                $user->password_hash = $user->password;
            } elseif (! empty($user->password_hash) && empty($user->password)) {
                $user->password = $user->password_hash;
            }
        });
    }

    public function getIsActiveAttribute($value): bool
    {
        if ($value === null) {
            return true;
        }

        return (bool) $value;
    }

    public function getRoleAttribute(?string $value): string
    {
        if (! empty($value)) {
            return $value;
        }

        return 'member';
    }

    public function getAuthPassword(): string
    {
        return (string) ($this->password_hash ?? $this->password);
    }

    public function getAuthPasswordName(): string
    {
        return ! empty($this->password_hash) ? 'password_hash' : 'password';
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class, 'user_id')->withTrashed();
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function unreadNotifications(): HasMany
    {
        return $this->notifications()->whereNull('read_at');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    private ?string $checkedPhotoPath = null;

    private bool $checkedPhotoExists = false;

    public function getProfilePhotoUrlAttribute(): ?string
    {
        if ($this->hasProfilePhoto()) {
            return Storage::disk('public')->url($this->profile_photo_path);
        }

        return null;
    }

    public function hasProfilePhoto(): bool
    {
        if (empty($this->profile_photo_path)) {
            return false;
        }

        if ($this->checkedPhotoPath !== $this->profile_photo_path) {
            $this->checkedPhotoPath = $this->profile_photo_path;
            $this->checkedPhotoExists = Storage::disk('public')->exists($this->profile_photo_path);
        }

        return $this->checkedPhotoExists;
    }

    public function getInitialAttribute(): string
    {
        return strtoupper(substr(trim($this->name ?: 'U'), 0, 1));
    }
}
