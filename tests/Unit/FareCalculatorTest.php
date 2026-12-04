<?php

namespace Tests\Unit;

use App\Enums\FareType;
use App\Models\VehicleType;
use App\Services\FareCalculator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FareCalculatorTest extends TestCase
{
    /** Mobil: awal 5.000, jam berikutnya 3.000, maks/hari 30.000, gratis 10 menit, denda 50.000. */
    private function mobil(array $override = []): VehicleType
    {
        return new VehicleType(array_merge([
            'name'                 => 'Mobil',
            'code'                 => 'C',
            'fare_type'            => FareType::Hourly,
            'base_fare'            => 5000,
            'hourly_fare'          => 3000,
            'max_daily_fare'       => 30000,
            'grace_period_minutes' => 10,
            'lost_ticket_penalty'  => 50000,
        ], $override));
    }

    private function total(VehicleType $type, int $minutes, bool $lost = false, int $seconds = 0): int
    {
        $entry = Carbon::parse('2026-10-12 08:00:00');
        $exit  = $entry->copy()->addMinutes($minutes)->addSeconds($seconds);

        return app(FareCalculator::class)->calculate($type, $entry, $exit, $lost)['total'];
    }

    public function test_hourly_fare_cases(): void
    {
        $cases = [
            // [menit, detik, harapan, keterangan]
            [5,    0, 0,     'dalam grace period'],
            [10,   0, 0,     'tepat batas grace'],
            [10,   1, 5000,  '10 mnt 1 dtk dibulatkan 11 mnt -> jam pertama'],
            [60,   0, 5000,  'tepat 1 jam'],
            [61,   0, 8000,  'jam kedua dimulai'],
            [180,  0, 11000, '3 jam = 5.000 + 2 x 3.000'],
            [600,  0, 30000, '10 jam kena batas harian 30.000'],
            [1440, 0, 30000, 'tepat 24 jam'],
            [1500, 0, 35000, '25 jam = 30.000 + 5.000'],
        ];

        foreach ($cases as [$minutes, $seconds, $expected, $note]) {
            $this->assertSame($expected, $this->total($this->mobil(), $minutes, false, $seconds), $note);
        }
    }

    public function test_no_daily_cap(): void
    {
        $type = $this->mobil(['max_daily_fare' => null]);

        // 24 jam = 5.000 + 23 x 3.000 = 74.000; +1 jam = 5.000
        $this->assertSame(79000, $this->total($type, 1500));
    }

    public function test_flat_fare(): void
    {
        $type = $this->mobil(['fare_type' => FareType::Flat, 'base_fare' => 7000]);

        $this->assertSame(0, $this->total($type, 5));      // grace
        $this->assertSame(7000, $this->total($type, 180)); // flat sekali
        $this->assertSame(7000, $this->total($type, 600));
    }

    public function test_lost_ticket_adds_penalty(): void
    {
        // 2 jam = 8.000 + denda 50.000
        $result = app(FareCalculator::class)->calculate(
            $this->mobil(),
            Carbon::parse('2026-10-12 08:00:00'),
            Carbon::parse('2026-10-12 10:00:00'),
            true,
        );

        $this->assertSame(8000, $result['parking_fee']);
        $this->assertSame(50000, $result['penalty']);
        $this->assertSame(58000, $result['total']);
        $this->assertSame('2 jam', $result['duration_label']);
    }

    public function test_format_duration(): void
    {
        $this->assertSame('45 menit', FareCalculator::formatDuration(45));
        $this->assertSame('2 jam', FareCalculator::formatDuration(120));
        $this->assertSame('2 jam 15 menit', FareCalculator::formatDuration(135));
    }
}
