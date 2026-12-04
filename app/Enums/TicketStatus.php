<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Active    = 'active';
    case Completed = 'completed';
    case Lost      = 'lost';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active    => 'Aktif (Parkir)',
            self::Completed => 'Selesai',
            self::Lost      => 'Tiket Hilang',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active    => 'bg-warning text-dark',
            self::Completed => 'bg-success',
            self::Lost      => 'bg-danger',
            self::Cancelled => 'bg-secondary',
        };
    }
}
