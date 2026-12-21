<?php

namespace App\Models;

use App\Support\MenuCatalog;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'role', 'menu_permissions', 'is_active'])]
#[Hidden(['password', 'remember_token', 'api_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'menu_permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    public function issueApiToken(): string
    {
        $plain = Str::random(60);
        $this->apiTokens()->create(['token' => hash('sha256', $plain)]);

        return $plain;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function canAccess(string $menu): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        return in_array($menu, $this->menu_permissions ?? [], true);
    }

    /**
     * @param  list<string>  $menus
     */
    public function canAccessAny(array $menus): bool
    {
        if ($menus === []) {
            return $this->is_active;
        }

        foreach ($menus as $menu) {
            if ($this->canAccess($menu)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function allowedMenus(): array
    {
        if ($this->isAdmin()) {
            return MenuCatalog::keys();
        }

        return array_values(array_intersect(MenuCatalog::keys(), $this->menu_permissions ?? []));
    }

    /**
     * @return array{id: int, name: string, email: string, role: string, is_active: bool, menu_permissions: list<string>}
     */
    public function toAccessArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'is_active' => $this->is_active,
            'menu_permissions' => $this->allowedMenus(),
        ];
    }
}
