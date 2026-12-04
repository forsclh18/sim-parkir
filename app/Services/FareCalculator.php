<?php

namespace App\Services;

use App\Enums\FareType;
use App\Models\VehicleType;
use Carbon\CarbonInterface;

/**
 * Kalkulasi tarif parkir (tanpa akses database -> mudah diuji).
 *
 * Aturan:
 *  1. Durasi dibulatkan ke atas per menit (10 mnt 1 dtk = 11 mnt).
 *  2. Durasi <= grace_period_minutes  => gratis.
 *  3. FLAT   : base_fare sekali per masuk.
 *  4. HOURLY : base_fare (jam pertama) + hourly_fare x jam berikutnya; setiap jam yang
 *              dimulai dihitung penuh.
 *  5. max_daily_fare membatasi biaya tiap blok 24 jam (blok penuh + sisa).
 *  6. Tiket hilang: ditambah lost_ticket_penalty.
 */
class FareCalculator
{
    /**
     * @return array{minutes:int, duration_label:string, billable_hours:int,
     *               grace_applied:bool, parking_fee:int, penalty:int, total:int}
     */
    public function calculate(
        VehicleType $type,
        CarbonInterface $entry,
        ?CarbonInterface $exit = null,
        bool $lost = false,
    ): array {
        $exit ??= now();

        $minutes      = (int) max(0, ceil($entry->diffInMinutes($exit)));
        $graceApplied = $minutes <= (int) $type->grace_period_minutes;

        $fee = 0;
        if (! $graceApplied) {
            $fee = $type->fare_type === FareType::Flat
                ? (int) $type->base_fare
                : $this->hourlyFee($type, $minutes);
        }

        $penalty = $lost ? (int) $type->lost_ticket_penalty : 0;

        return [
            'minutes'        => $minutes,
            'duration_label' => self::formatDuration($minutes),
            'billable_hours' => $graceApplied ? 0 : (int) ceil($minutes / 60),
            'grace_applied'  => $graceApplied,
            'parking_fee'    => $fee,
            'penalty'        => $penalty,
            'total'          => $fee + $penalty,
        ];
    }

    /** Tarif per jam dengan batas maksimal per 24 jam. */
    private function hourlyFee(VehicleType $type, int $minutes): int
    {
        $cap  = $type->max_daily_fare;           // null = tanpa batas
        $days = intdiv($minutes, 1440);
        $rest = $minutes % 1440;

        $dayFee  = $this->rawHourlyFee($type, 1440);
        $restFee = $this->rawHourlyFee($type, $rest);

        if ($cap !== null) {
            $dayFee  = min($dayFee, $cap);
            $restFee = min($restFee, $cap);
        }

        return $days * $dayFee + $restFee;
    }

    private function rawHourlyFee(VehicleType $type, int $minutes): int
    {
        if ($minutes <= 0) {
            return 0;
        }

        $hours = (int) ceil($minutes / 60);

        return (int) $type->base_fare + max(0, $hours - 1) * (int) $type->hourly_fare;
    }

    /** 135 -> "2 jam 15 menit". */
    public static function formatDuration(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return match (true) {
            $h > 0 && $m > 0 => "{$h} jam {$m} menit",
            $h > 0           => "{$h} jam",
            default          => "{$m} menit",
        };
    }
}
