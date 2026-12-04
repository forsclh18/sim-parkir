<?php

namespace App\Exports;

use App\Models\ParkingTicket;
use App\Services\ReportService;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(private array $filters, private ReportService $report)
    {
    }

    public function query(): Builder
    {
        return $this->report->detailQuery($this->filters);
    }

    public function title(): string
    {
        return 'Transaksi';
    }

    public function headings(): array
    {
        return [
            'No. Tiket', 'Plat', 'Jenis', 'Area', 'Masuk', 'Keluar', 'Durasi (menit)',
            'Biaya Parkir', 'Denda', 'Total', 'Dibayar', 'Kembalian', 'Status',
            'Petugas Masuk', 'Petugas Keluar',
        ];
    }

    /** @param ParkingTicket $t */
    public function map($t): array
    {
        return [
            $t->ticket_number,
            $t->license_plate,
            $t->vehicleType->name,
            $t->parkingArea->area_name,
            $t->entry_time->format('Y-m-d H:i:s'),
            $t->exit_time?->format('Y-m-d H:i:s'),
            $t->duration_minutes,
            $t->total_amount - $t->penalty_amount,
            $t->penalty_amount,
            $t->total_amount,
            $t->amount_paid,
            $t->change_amount,
            $t->status->label(),
            $t->entryOfficer->name,
            $t->exitOfficer?->name,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
