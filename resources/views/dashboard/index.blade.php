@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
@php use App\Services\FareCalculator; @endphp

<div class="d-flex flex-wrap align-items-end gap-3 mb-4">
    <div>
        <div class="pk-muted">{{ now()->translatedFormat('l, d F Y') }}</div>
        <h2 class="mb-0" style="font-size:2rem">{{ $greeting }}, {{ auth()->user()->name }}</h2>
        @if ($stats['capacity'] > 0 && $stats['occupancy'] >= 100)
            <div class="pk-muted mt-1">Semua area parkir sedang penuh.</div>
        @else
            <div class="pk-muted mt-1">{{ number_format($stats['parked_now'], 0, ',', '.') }} kendaraan sedang parkir.</div>
        @endif
    </div>
    <div class="ms-md-auto d-flex gap-2">
        <a href="{{ route('transactions.entry.create') }}" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Kendaraan masuk</a>
        <a href="{{ route('transactions.exit.create') }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-right"></i> Kendaraan keluar</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="pk-card pk-stat">
            <div class="lbl">Masuk hari ini</div>
            <div class="val">{{ number_format($stats['entered_today'], 0, ',', '.') }}</div>
            <div class="note">
                @if ($stats['entered_delta'] === null) {{ $stats['exited_today'] }} sudah keluar
                @else <span class="{{ $stats['entered_delta'] >= 0 ? 'up' : 'down' }}">{{ $stats['entered_delta'] >= 0 ? '+' : '' }}{{ $stats['entered_delta'] }}%</span> dari kemarin @endif
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="pk-card pk-stat">
            <div class="lbl">Sedang parkir</div>
            <div class="val">{{ number_format($stats['parked_now'], 0, ',', '.') }}</div>
            <div class="note">{{ $stats['long_parked'] > 0 ? $stats['long_parked'] . ' lebih dari 12 jam' : 'Tidak ada yang menginap' }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="pk-card pk-stat">
            <div class="lbl">Pendapatan hari ini</div>
            <div class="val"><x-rupiah :value="$stats['revenue_today']" /></div>
            <div class="note">{{ number_format($stats['exited_today'], 0, ',', '.') }} transaksi selesai</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="pk-card pk-stat">
            <div class="lbl">Slot terisi</div>
            <div class="val">{{ $stats['occupied'] }}<span class="pk-muted" style="font-size:1.2rem;font-weight:600"> / {{ $stats['capacity'] }}</span></div>
            <div class="progress mt-2" role="progressbar" aria-valuenow="{{ $stats['occupancy'] }}" aria-valuemin="0" aria-valuemax="100" style="height:7px">
                <div class="progress-bar {{ $stats['occupancy'] >= 90 ? 'bg-danger' : ($stats['occupancy'] >= 70 ? 'bg-warning' : '') }}" style="width: {{ $stats['occupancy'] }}%"></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        @if ($chart)
            <div class="pk-card p-4 h-100">
                <div class="d-flex justify-content-between mb-3">
                    <b>Pendapatan 7 hari</b>
                    <span class="pk-muted"><x-rupiah :value="$chart['total']" /></span>
                </div>
                <div style="height:230px"><canvas id="revenueChart" role="img" aria-label="Grafik pendapatan 7 hari terakhir"></canvas></div>
            </div>
        @else
            <div class="pk-card p-4 h-100">
                <b>Kapasitas per area</b>
                <div class="mt-3">@include('dashboard._areas')</div>
            </div>
        @endif
    </div>
    <div class="col-lg-4">
        <div class="pk-card p-4 h-100">
            <b>Perlu perhatian</b>
            <div class="d-grid gap-2 mt-3">
                @forelse ($longParked as $t)
                    <div class="pk-alert-row stop">
                        <span>{{ $t->license_plate }} <span class="opacity-75">({{ $t->vehicleType->name }})</span></span>
                        <b>{{ FareCalculator::formatDuration($t->elapsedMinutes()) }}</b>
                    </div>
                @empty
                    <div class="pk-muted">Tidak ada kendaraan yang parkir lebih dari 12 jam.</div>
                @endforelse
                @if ($stats['lost_today'] > 0)
                    <div class="pk-alert-row warn"><span>Tiket hilang hari ini</span><b>{{ $stats['lost_today'] }}</b></div>
                @endif
                @if ($stats['capacity'] > 0 && $stats['occupancy'] >= 90)
                    <div class="pk-alert-row warn"><span>Kapasitas hampir penuh</span><b>{{ $stats['occupancy'] }}%</b></div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="pk-card overflow-hidden h-100">
            <div class="d-flex justify-content-between align-items-center p-4 pb-3">
                <b>Tiket terbaru</b>
                <a href="{{ route('transactions.index', ['status' => 'all']) }}" class="small fw-semibold">Lihat semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Tiket</th><th>Plat</th><th>Jenis</th><th>Masuk</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($recent as $t)
                            <tr>
                                <td class="fw-semibold">{{ $t->ticket_number }}</td>
                                <td>{{ $t->license_plate }}</td>
                                <td>{{ $t->vehicleType->name }}</td>
                                <td>{{ $t->entry_time->format('d/m H:i') }}</td>
                                <td><x-status-badge :status="$t->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center pk-muted py-4">Belum ada transaksi. Mulai dari <a href="{{ route('transactions.entry.create') }}">kendaraan masuk</a>.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @if ($chart)
    <div class="col-lg-4">
        <div class="pk-card p-4 h-100">
            <b>Kapasitas per area</b>
            <div class="mt-3">@include('dashboard._areas')</div>
        </div>
    </div>
    @endif
</div>
@endsection

@if ($chart)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.js"></script>
<script>
    const values = @json($chart['values']);
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: @json($chart['labels']),
            datasets: [{
                data: values,
                backgroundColor: values.map((_, i) => i === values.length - 1 ? '#5b47d6' : '#ddd9fb'),
                borderRadius: { topLeft: 8, topRight: 8 }, borderSkipped: false, maxBarThickness: 56,
            }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => 'Rp ' + Number(c.parsed.y).toLocaleString('id-ID') } } },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: '#eeeef6' }, ticks: { callback: (v) => v >= 1000 ? (v / 1000) + 'rb' : v } },
            },
        },
    });
</script>
@endpush
@endif
