<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** `role` et `status` ne sont volontairement PAS assignables en masse (anti-escalade de privilèges). */
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'member', 'status' => 'active'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => AccountStatus::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isEditor(): bool
    {
        return $this->role === Role::Editor;
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isEditor();
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class);
    }

    public function memories(): HasMany
    {
        return $this->hasMany(Memory::class);
    }
}
