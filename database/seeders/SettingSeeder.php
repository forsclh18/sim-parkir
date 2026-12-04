<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'app_name'        => 'SIM Parkir',
            'app_tagline'     => 'Sistem Informasi Manajemen Parkir',
            'address'         => 'Jl. Contoh No. 1, Jakarta',
            'phone'           => '021-1234567',
            'email'           => 'info@parkir.test',
            'operating_hours' => '24 Jam',
            'latitude'        => '-6.200000',
            'longitude'       => '106.816666',
            'receipt_footer'  => 'Simpan karcis Anda. Kehilangan karcis dikenakan denda.',
            'paper_width'     => '58', // mm: 58 atau 80
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
