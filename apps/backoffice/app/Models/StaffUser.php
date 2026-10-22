<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * In-session staff identity. Persistence and passwords live on the domain.
 */
final class StaffUser implements Authenticatable, FilamentUser, HasAvatar, HasName
{
    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public array $roles = [],
    ) {}

    /**
     * @param  array{user_id: string, name: string, email: string, roles?: list<string>}  $row
     */
    public static function fromAuthRow(array $row): self
    {
        return new self(
            id: (string) $row['user_id'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            roles: array_values(array_map('strval', $row['roles'] ?? [])),
        );
    }

    /**
     * @return array{user_id: string, name: string, email: string, roles: list<string>}
     */
    public function toAuthRow(): array
    {
        return [
            'user_id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'roles' => $this->roles,
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return array_intersect($this->roles, ['super_admin', 'admin', 'operator']) !== [];
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return null;
    }

    /**
     * Filament notifications / auth helpers expect Eloquent's getKey() on the auth user.
     */
    public function getKey(): string
    {
        return $this->id;
    }

    public function getRouteKey(): string
    {
        return $this->id;
    }

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): string
    {
        return $this->id;
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        //
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
