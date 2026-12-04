<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin      = 'admin';
    case Petugas    = 'petugas';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin      => 'Admin',
            self::Petugas    => 'Petugas / Kasir',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SuperAdmin => 'bg-danger',
            self::Admin      => 'bg-primary',
            self::Petugas    => 'bg-secondary',
        };
    }

    /** Role apa saja yang boleh dikelola (CRUD user) oleh role ini. */
    public static function manageableBy(self $role): array
    {
        return match ($role) {
            self::SuperAdmin => self::cases(),
            self::Admin      => [self::Petugas],
            self::Petugas    => [],
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
