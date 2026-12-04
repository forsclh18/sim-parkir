@extends('layouts.app')

@section('title', 'Area dan slot parkir')
@section('page-title', 'Area dan slot parkir')

@section('content')
<div class="mb-3">
    <a href="{{ route('parking-areas.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah area</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Area</th><th style="min-width:220px">Keterisian</th><th class="text-end">Kosong</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($areas as $a)
                    @php $tone = $a->isFull() ? 'danger' : ($a->occupancy_percent >= 80 ? 'warning' : 'success'); @endphp
                    <tr>
                        <td class="fw-semibold">{{ $a->area_name }}</td>
                        <td>
                            <div class="d-flex justify-content-between small"><span>{{ $a->occupied_spots }} terisi</span><span class="text-muted">dari {{ $a->max_capacity }}</span></div>
                            <div class="progress" role="progressbar" aria-valuenow="{{ $a->occupancy_percent }}" aria-valuemin="0" aria-valuemax="100" style="height:8px">
                                <div class="progress-bar bg-{{ $tone }}" style="width: {{ $a->occupancy_percent }}%"></div>
                            </div>
                        </td>
                        <td class="text-end">{{ $a->available_spots }}</td>
                        <td><span class="badge {{ $a->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('parking-areas.edit', $a) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                            <form method="POST" action="{{ route('parking-areas.recalculate', $a) }}" class="d-inline"
                                  onsubmit="return confirm('Samakan jumlah slot terisi dengan jumlah tiket aktif di area ini?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Perbaiki angka slot terisi">Sinkronkan</button>
                            </form>
                            <form method="POST" action="{{ route('parking-areas.destroy', $a) }}" class="d-inline"
                                  onsubmit="return confirm('Hapus area {{ e($a->area_name) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5">Belum ada area parkir. Tambahkan area agar kendaraan bisa dicatat masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
