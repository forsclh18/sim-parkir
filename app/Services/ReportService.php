<?php

namespace App\Services;

use App\Models\ParkingTicket;
use App\Models\VehicleType;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Satu sumber kebenaran untuk halaman laporan, PDF, dan Excel.
 * Dasar laporan: tiket SELESAI atau HILANG (sudah dibayar) berdasarkan waktu keluar.
 * Tiket aktif dan dibatalkan tidak dihitung sebagai pendapatan.
 */
class ReportService
{
    public const PERIODS = [
        'daily'   => 'Harian',
        'weekly'  => 'Mingguan',
        'monthly' => 'Bulanan',
        'custom'  => 'Rentang tanggal',
    ];

    /** Ubah input request menjadi filter siap pakai. */
    public function filters(array $input): array
    {
        $period = $input['period'] ?? 'daily';
        $period = array_key_exists($period, self::PERIODS) ? $period : 'daily';
        $ref    = ! empty($input['date']) ? Carbon::parse($input['date']) : today();

        switch ($period) {
            case 'weekly':
                $start = $ref->copy()->startOfWeek(CarbonInterface::MONDAY);
                $end   = $ref->copy()->endOfWeek(CarbonInterface::SUNDAY);
                $label = 'Mingguan, ' . $start->translatedFormat('d M Y') . ' - ' . $end->translatedFormat('d M Y');
                break;
            case 'monthly':
                $start = $ref->copy()->startOfMonth();
                $end   = $ref->copy()->endOfMonth();
                $label = 'Bulanan, ' . $ref->translatedFormat('F Y');
                break;
            case 'custom':
                $start = Carbon::parse($input['start_date'] ?? $ref)->startOfDay();
                $end   = Carbon::parse($input['end_date'] ?? $ref)->endOfDay();
                $label = 'Periode ' . $start->translatedFormat('d M Y') . ' - ' . $end->translatedFormat('d M Y');
                break;
            default:
                $start = $ref->copy()->startOfDay();
                $end   = $ref->copy()->endOfDay();
                $label = 'Harian, ' . $ref->translatedFormat('d F Y');
        }

        return [
            'period'          => $period,
            'date'            => $ref->toDateString(),
            'start_date'      => $start->toDateString(),
            'end_date'        => $end->toDateString(),
            'start'           => $start,
            'end'             => $end,
            'vehicle_type_id' => ! empty($input['vehicle_type_id']) ? (int) $input['vehicle_type_id'] : null,
            'user_id'         => ! empty($input['user_id']) ? (int) $input['user_id'] : null,
            'label'           => $label,
        ];
    }

    /** Query dasar tanpa eager load / urutan (untuk agregat). */
    private function baseQuery(array $f): Builder
    {
        return ParkingTicket::query()
            ->finished()
            ->whereBetween('exit_time', [$f['start'], $f['end']])
            ->when($f['vehicle_type_id'], fn ($q, $v) => $q->where('vehicle_type_id', $v))
            ->when($f['user_id'], fn ($q, $v) => $q->where('user_id_exit', $v));
    }

    /** Rincian transaksi (dipakai tabel, PDF, Excel). */
    public function detailQuery(array $f): Builder
    {
        return $this->baseQuery($f)
            ->with(['vehicleType', 'parkingArea', 'entryOfficer', 'exitOfficer'])
            ->orderBy('exit_time')
            ->orderBy('id');
    }

    public function summary(array $f): array
    {
        $row = $this->baseQuery($f)->selectRaw(
            "COUNT(*) AS trx,
             COALESCE(SUM(total_amount), 0) AS revenue,
             COALESCE(SUM(penalty_amount), 0) AS penalty,
             COALESCE(AVG(duration_minutes), 0) AS avg_minutes,
             COALESCE(SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END), 0) AS lost_count"
        )->first();

        return [
            'transactions' => (int) $row->trx,
            'revenue'      => (int) $row->revenue,
            'penalty'      => (int) $row->penalty,
            'lost_count'   => (int) $row->lost_count,
            'avg_minutes'  => (int) round($row->avg_minutes),
        ];
    }

    public function byType(array $f): Collection
    {
        $names = VehicleType::withTrashed()->pluck('name', 'id');

        return $this->baseQuery($f)
            ->selectRaw('vehicle_type_id, COUNT(*) AS trx, SUM(total_amount) AS revenue')
            ->groupBy('vehicle_type_id')
            ->get()
            ->map(fn ($r) => [
                'name'    => $names[$r->vehicle_type_id] ?? '-',
                'trx'     => (int) $r->trx,
                'revenue' => (int) $r->revenue,
            ])
            ->sortByDesc('revenue')
            ->values();
    }

    public function byDay(array $f): Collection
    {
        return $this->baseQuery($f)
            ->selectRaw('DATE(exit_time) AS day, COUNT(*) AS trx, SUM(total_amount) AS revenue')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(fn ($r) => [
                'day'     => Carbon::parse($r->day),
                'trx'     => (int) $r->trx,
                'revenue' => (int) $r->revenue,
            ]);
    }
}
