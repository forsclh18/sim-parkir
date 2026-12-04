<?php

namespace Database\Seeders;

use App\Enums\FareType;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Motor',     'code' => 'M', 'base_fare' => 2000,  'hourly_fare' => 1000, 'max_daily_fare' => 10000, 'grace_period_minutes' => 10, 'lost_ticket_penalty' => 25000],
            ['name' => 'Mobil',     'code' => 'C', 'base_fare' => 5000,  'hourly_fare' => 3000, 'max_daily_fare' => 30000, 'grace_period_minutes' => 10, 'lost_ticket_penalty' => 50000],
            ['name' => 'Truk/Bus',  'code' => 'T', 'base_fare' => 10000, 'hourly_fare' => 5000, 'max_daily_fare' => 60000, 'grace_period_minutes' => 10, 'lost_ticket_penalty' => 100000],
        ];

        foreach ($types as $type) {
            VehicleType::updateOrCreate(
                ['code' => $type['code']],
                $type + ['fare_type' => FareType::Hourly, 'is_active' => true],
            );
        }
    }
}
