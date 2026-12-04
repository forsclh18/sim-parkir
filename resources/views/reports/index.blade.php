@extends('layouts.app')

@section('title', 'Laporan transaksi')
@section('page-title', 'Laporan transaksi')

@section('content')
@php use App\Services\FareCalculator; @endphp

<div class="card mb-3"><div class="card-body">
    <form method="GET" action="{{ route('reports.index') }}" class="row g-3 align-items-end">
        <div class="col-md-2">
            <label for="period" class="form-label">Periode</label>
            <select name="period" id="period" class="form-select">
                @foreach ($periods as $key => $label)
                    <option value="{{ $key }}" @selected($f['period'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2" id="dateGroup">
            <label for="date" class="form-label">Tanggal acuan</label>
            <input type="date" name="date" id="date" value="{{ $f['date'] }}" class="form-control">
        </div>

        <div class="col-md-4 d-none" id="customGroup">
            <div class="row g-2">
                <div class="col-6">
                    <label for="start_date" class="form-label">Dari</label>
                    <input type="date" name="start_date" id="start_date" value="{{ $f['start_date'] }}" class="form-control @error('start_date') is-invalid @enderror">
                </div>
                <div class="col-6">
                    <label for="end_date" class="form-label">Sampai</label>
                    <input type="date" name="end_date" id="end_date" value="{{ $f['end_date'] }}" class="form-control @error('end_date') is-invalid @enderror">
                </div>
            </div>
            @error('end_date')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-3">
            <label for="vehicle_type_id" class="form-label">Jenis kendaraan</label>
            <select name="vehicle_type_id" id="vehicle_type_id" class="form-select">
                <option value="">Semua jenis</option>
                @foreach ($vehicleTypes as $vt)
                    <option value="{{ $vt->id }}" @selected($f['vehicle_type_id'] === $vt->id)>{{ $vt->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label for="user_id" class="form-label">Petugas (kasir keluar)</label>
            <select name="user_id" id="user_id" class="form-select">
                <option value="">Semua petugas</option>
                @foreach ($officers as $o)
                    <option value="{{ $o->id }}" @selected($f['user_id'] === $o->id)>{{ $o->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Tampilkan</button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Atur ulang</a>
            <span class="vr d-none d-md-block"></span>
            <a href="{{ route('reports.pdf', request()->query()) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> Export PDF</a>
            <a href="{{ route('reports.excel', request()->query()) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
        </div>
    </form>
</div></div>

<h2 class="h4 mb-3">{{ $f['label'] }}</h2>

<div class="card mb-4">
    <div class="row g-0 pk-stats">
        <div class="col-6 col-lg-3 p-3 p-lg-4">
            <div class="text-muted">Transaksi</div>
            <div class="pk-total">{{ number_format($summary['transactions'], 0, ',', '.') }}</div>
            @if ($summary['lost_count'] > 0)<div class="small text-muted">{{ $summary['lost_count'] }} tiket hilang</div>@endif
        </div>
        <div class="col-6 col-lg-3 p-3 p-lg-4">
            <div class="text-muted">Pendapatan</div>
            <div class="pk-total"><x-rupiah :value="$summary['revenue']" /></div>
        </div>
        <div class="col-6 col-lg-3 p-3 p-lg-4">
            <div class="text-muted">Dari denda tiket hilang</div>
            <div class="pk-total"><x-rupiah :value="$summary['penalty']" /></div>
        </div>
        <div class="col-6 col-lg-3 p-3 p-lg-4">
            <div class="text-muted">Rata-rata durasi</div>
            <div class="pk-total">{{ $summary['transactions'] ? FareCalculator::formatDuration($summary['avg_minutes']) : '-' }}</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Per jenis kendaraan</div>
            <table class="table mb-0">
                <thead class="table-light"><tr><th>Jenis</th><th class="text-end">Transaksi</th><th class="text-end">Pendapatan</th></tr></thead>
                <tbody>
                    @forelse ($byType as $row)
                        <tr><td>{{ $row['name'] }}</td><td class="text-end">{{ number_format($row['trx'], 0, ',', '.') }}</td><td class="text-end"><x-rupiah :value="$row['revenue']" /></td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada data pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($f['period'] !== 'daily')
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Per hari</div>
            <div style="max-height:320px;overflow:auto">
                <table class="table mb-0">
                    <thead class="table-light"><tr><th>Tanggal</th><th class="text-end">Transaksi</th><th class="text-end">Pendapatan</th></tr></thead>
                    <tbody>
                        @forelse ($byDay as $row)
                            <tr><td>{{ $row['day']->translatedFormat('D, d M Y') }}</td><td class="text-end">{{ number_format($row['trx'], 0, ',', '.') }}</td><td class="text-end"><x-rupiah :value="$row['revenue']" /></td></tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada data pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

<div class="card">
    <div class="card-header fw-semibold">Rincian transaksi</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Keluar</th><th>Tiket</th><th>Plat</th><th>Jenis</th><th>Durasi</th><th class="text-end">Parkir</th><th class="text-end">Denda</th><th class="text-end">Total</th><th>Status</th><th>Kasir</th></tr>
            </thead>
            <tbody>
                @forelse ($tickets as $t)
                    <tr>
                        <td class="text-nowrap">{{ $t->exit_time->format('d/m/Y H:i') }}</td>
                        <td>{{ $t->ticket_number }}</td>
                        <td>{{ $t->license_plate }}</td>
                        <td>{{ $t->vehicleType->name }}</td>
                        <td>{{ FareCalculator::formatDuration((int) $t->duration_minutes) }}</td>
                        <td class="text-end"><x-rupiah :value="$t->total_amount - $t->penalty_amount" /></td>
                        <td class="text-end">{!! $t->penalty_amount > 0 ? e('Rp ' . number_format($t->penalty_amount, 0, ',', '.')) : '&ndash;' !!}</td>
                        <td class="text-end fw-semibold"><x-rupiah :value="$t->total_amount" /></td>
                        <td><x-status-badge :status="$t->status" /></td>
                        <td>{{ $t->exitOfficer?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-5">Tidak ada transaksi selesai pada periode dan filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tickets->hasPages())<div class="card-footer bg-transparent">{{ $tickets->links() }}</div>@endif
</div>
@endsection

@push('styles')
<style>
    .pk-stats > div { border-bottom: 1px solid var(--pk-edge); }
    .pk-stats > div:nth-child(odd) { border-right: 1px solid var(--pk-edge); }
    .pk-stats > div:nth-last-child(-n+2) { border-bottom: 0; }
    @media (min-width: 992px) {
        .pk-stats > div { border-bottom: 0; border-right: 1px solid var(--pk-edge); }
        .pk-stats > div:last-child { border-right: 0; }
    }
</style>
@endpush

@push('scripts')
<script>
    const period = document.getElementById('period');
    const syncPeriod = () => {
        const custom = period.value === 'custom';
        document.getElementById('customGroup').classList.toggle('d-none', !custom);
        document.getElementById('dateGroup').classList.toggle('d-none', custom);
    };
    period.addEventListener('change', syncPeriod);
    syncPeriod();
</script>
@endpush
