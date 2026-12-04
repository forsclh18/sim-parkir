@extends('layouts.app')

@section('title', 'Jenis kendaraan dan tarif')
@section('page-title', 'Jenis kendaraan dan tarif')

@section('content')
@php use App\Enums\FareType; @endphp
<div class="mb-3">
    <a href="{{ route('vehicle-types.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah jenis kendaraan</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode</th><th>Nama</th><th>Skema</th>
                    <th class="text-end">Tarif awal</th><th class="text-end">Jam berikutnya</th>
                    <th class="text-end">Maks. per hari</th><th class="text-end">Gratis</th>
                    <th class="text-end">Denda hilang</th><th>Status</th><th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($types as $t)
                    <tr>
                        <td><span class="badge text-bg-dark">{{ $t->code }}</span></td>
                        <td class="fw-semibold">{{ $t->name }}</td>
                        <td>{{ $t->fare_type->label() }}</td>
                        <td class="text-end"><x-rupiah :value="$t->base_fare" /></td>
                        <td class="text-end">{!! $t->fare_type === FareType::Hourly ? e('Rp ' . number_format($t->hourly_fare, 0, ',', '.')) : '&ndash;' !!}</td>
                        <td class="text-end">{!! $t->max_daily_fare ? e('Rp ' . number_format($t->max_daily_fare, 0, ',', '.')) : '&ndash;' !!}</td>
                        <td class="text-end">{{ $t->grace_period_minutes > 0 ? $t->grace_period_minutes . ' mnt' : '-' }}</td>
                        <td class="text-end"><x-rupiah :value="$t->lost_ticket_penalty" /></td>
                        <td><span class="badge {{ $t->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $t->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('vehicle-types.edit', $t) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                            <form method="POST" action="{{ route('vehicle-types.destroy', $t) }}" class="d-inline"
                                  onsubmit="return confirm('Hapus jenis kendaraan {{ e($t->name) }}? Riwayat tiket lama tetap tersimpan.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-5">Belum ada jenis kendaraan. Tambahkan satu agar petugas bisa mencatat kendaraan masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
