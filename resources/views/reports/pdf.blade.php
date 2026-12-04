<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Parkir</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .muted { color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #bbb; padding: 3px 4px; }
        th { background: #eee; text-align: left; }
        .r { text-align: right; }
        .sum td { border: 0; padding: 2px 8px 2px 0; font-size: 10px; }
        .warn { margin-top: 6px; padding: 4px; border: 1px solid #c90; background: #fff6dd; }
        h2 { font-size: 11px; margin: 12px 0 2px; }
    </style>
</head>
<body>
@php
    use App\Models\Setting;
    use App\Services\FareCalculator;
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
@endphp

<h1>Laporan Transaksi Parkir</h1>
<div>{{ Setting::get('app_name', config('app.name')) }}</div>
<div class="muted">
    {{ $f['label'] }}
    | Jenis: {{ $typeName ?? 'Semua' }}
    | Petugas: {{ $officerName ?? 'Semua' }}
    | Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ $printedBy }}
</div>

<table class="sum" style="width:auto;margin-top:8px">
    <tr><td>Total transaksi</td><td><strong>{{ number_format($summary['transactions'], 0, ',', '.') }}</strong></td>
        <td>Total pendapatan</td><td><strong>{{ $rp($summary['revenue']) }}</strong></td>
        <td>Denda tiket hilang</td><td><strong>{{ $rp($summary['penalty']) }}</strong></td>
        <td>Rata-rata durasi</td><td><strong>{{ $summary['transactions'] ? FareCalculator::formatDuration($summary['avg_minutes']) : '-' }}</strong></td></tr>
</table>

<h2>Per jenis kendaraan</h2>
<table style="width:50%">
    <thead><tr><th>Jenis</th><th class="r">Transaksi</th><th class="r">Pendapatan</th></tr></thead>
    <tbody>
        @forelse ($byType as $row)
            <tr><td>{{ $row['name'] }}</td><td class="r">{{ number_format($row['trx'], 0, ',', '.') }}</td><td class="r">{{ $rp($row['revenue']) }}</td></tr>
        @empty
            <tr><td colspan="3">Tidak ada data.</td></tr>
        @endforelse
    </tbody>
</table>

<h2>Rincian transaksi</h2>
@if ($truncated)
    <div class="warn">Hanya {{ number_format($maxRows, 0, ',', '.') }} transaksi pertama yang ditampilkan. Gunakan export Excel untuk data lengkap.</div>
@endif
<table>
    <thead>
        <tr><th>Keluar</th><th>Tiket</th><th>Plat</th><th>Jenis</th><th>Durasi</th><th class="r">Parkir</th><th class="r">Denda</th><th class="r">Total</th><th>Status</th><th>Kasir</th></tr>
    </thead>
    <tbody>
        @forelse ($rows as $t)
            <tr>
                <td>{{ $t->exit_time->format('d/m/Y H:i') }}</td>
                <td>{{ $t->ticket_number }}</td>
                <td>{{ $t->license_plate }}</td>
                <td>{{ $t->vehicleType->name }}</td>
                <td>{{ FareCalculator::formatDuration((int) $t->duration_minutes) }}</td>
                <td class="r">{{ $rp($t->total_amount - $t->penalty_amount) }}</td>
                <td class="r">{{ $t->penalty_amount > 0 ? $rp($t->penalty_amount) : '-' }}</td>
                <td class="r">{{ $rp($t->total_amount) }}</td>
                <td>{{ $t->status->label() }}</td>
                <td>{{ $t->exitOfficer?->name ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="10">Tidak ada transaksi pada periode dan filter ini.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
