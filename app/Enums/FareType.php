<?php

namespace App\Enums;

enum FareType: string
{
    case Hourly = 'hourly'; // tarif awal + tarif jam berikutnya
    case Flat   = 'flat';   // tarif tetap sekali masuk

    public function label(): string
    {
        return match ($this) {
            self::Hourly => 'Per Jam',
            self::Flat   => 'Flat',
        };
    }
}
