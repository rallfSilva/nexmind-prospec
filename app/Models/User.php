<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<string, string> */
    public const ROLES = [
        'admin' => 'Administrador',
        'gestor' => 'Gestor comercial',
        'vendedor' => 'Vendedor',
    ];

    protected $fillable = ['name', 'email', 'password', 'role', 'active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Administrador e gestor comercial importam dados e veem todo o território. */
    public function canManageData(): bool
    {
        return in_array($this->role, ['admin', 'gestor'], true);
    }

    /** Gestor e administrador trabalham em qualquer órgão; o vendedor, nos dele e nos sem responsável. */
    public function canWork(Agency $agency): bool
    {
        if ($this->canManageData()) {
            return true;
        }
        $owner = $agency->opportunity?->user_id;

        return $owner === null || $owner === $this->id;
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }
}
