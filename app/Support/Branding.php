<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/** Logo dan favicon yang diunggah lewat halaman Pengaturan (disimpan di storage/app/public/branding). */
class Branding
{
    public static function logoUrl(): ?string
    {
        return self::url('app_logo');
    }

    public static function faviconUrl(): ?string
    {
        return self::url('app_favicon');
    }

    /** Tampilkan nama aplikasi di samping logo? (default ya) */
    public static function showName(): bool
    {
        return Setting::get('logo_show_name', '1') !== '0';
    }

    private static function url(string $key): ?string
    {
        $path = Setting::get($key);

        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        // asset() mengikuti host yang sedang dipakai (localhost, 127.0.0.1, domain), tidak bergantung APP_URL
        return asset('storage/' . $path);
    }
}
