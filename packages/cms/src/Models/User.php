<?php

namespace Appolo\Cms\Models;

use Appolo\Cms\Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Compte de l'admin du site, sans inscription. Deux rôles : administrateur (tout, réglages et redirections compris)
 * et rédacteur (pages, médias, menus). Un compte créé en ligne de commande (make:filament-user) est administrateur.
 */
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin' => 'Administrateur', 'redacteur' => 'Rédacteur'];

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return array_key_exists($this->role, self::ROLES);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
