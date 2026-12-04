<?php

namespace App\Support;

class Plate
{
    /** "b 1234 xyz" -> "B1234XYZ" (format penyimpanan & pencarian). */
    public static function normalize(?string $value): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $value));
    }
}
