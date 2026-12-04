<?php

namespace Database\Seeders;

use App\Models\ParkingArea;
use Illuminate\Database\Seeder;

class ParkingAreaSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            ['area_name' => 'Area Motor',     'max_capacity' => 100],
            ['area_name' => 'Area Mobil',     'max_capacity' => 50],
            ['area_name' => 'Area Truk/Bus',  'max_capacity' => 10],
        ];

        foreach ($areas as $area) {
            ParkingArea::updateOrCreate(
                ['area_name' => $area['area_name']],
                $area + ['occupied_spots' => 0, 'is_active' => true],
            );
        }
    }
}
