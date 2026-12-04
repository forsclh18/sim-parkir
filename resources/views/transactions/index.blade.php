@extends('layouts.app')

@section('title', 'Daftar tiket')
@section('page-title', 'Daftar tiket')

@section('content')
@php use App\Enums\TicketStatus; use App\Services\FareCalculator; @endphp

<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('transactions.entry.create') }}" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Kendaraan masuk</a>
    <a href="{{ route('transactions.exit.create') }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-right"></i> Kendaraan keluar</a>
</div>

@error('cancel_reason')
    <div class="alert alert-danger">{{ $message }}</div>
@enderror

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('transactions.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="all" @selected($status === 'all')>Semua status</option>
                    @foreach (TicketStatus::cases() as $s)
                        <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="q" class="form-label">Nomor tiket atau plat</label>
                <input type="search" name="q" id="q" value="{{ $term }}" class="form-control" placeholder="Cari tiket...">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Terapkan</button>
                <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Atur ulang</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tiket</th>
                    <th>Plat</th>
                    <th>Jenis</th>
                    <th>Area</th>
                    <th>Masuk</th>
                    <th>Durasi</th>
                    <th class="text-end">Biaya</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tickets as $t)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $t->ticket_number }}</div>
                            <x-status-badge :status="$t->status" />
                        </td>
                        <td class="fw-semibold">{{ $t->license_plate }}</td>
                        <td>{{ $t->vehicleType->name }}</td>
                        <td>{{ $t->parkingArea->area_name }}</td>
                        <td>{{ $t->entry_time->format('d/m/Y H:i') }}</td>
                        <td>
                            @if ($t->isActive())
                                <span class="text-muted">{{ FareCalculator::formatDuration($t->elapsedMinutes()) }}</span>
                            @else
                                {{ FareCalculator::formatDuration((int) $t->duration_minutes) }}
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($t->isActive()) <span class="text-muted">-</span> @else <x-rupiah :value="$t->total_amount" /> @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($t->isActive())
                                <a href="{{ route('transactions.exit.create', ['q' => $t->ticket_number]) }}" class="btn btn-sm btn-primary">Proses keluar</a>
                            @endif

                            <div class="btn-group">
                                <a href="{{ route('transactions.receipt.entry', $t) }}" class="btn btn-sm btn-outline-secondary" title="Struk masuk">
                                    <i class="bi bi-printer"></i> Masuk
                                </a>
                                @if (in_array($t->status, [TicketStatus::Completed, TicketStatus::Lost], true))
                                    <a href="{{ route('transactions.receipt.exit', $t) }}" class="btn btn-sm btn-outline-secondary" title="Struk keluar">
                                        <i class="bi bi-printer"></i> Keluar
                                    </a>
                                @endif
                            </div>

                            @can('cancel', $t)
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal" data-bs-target="#cancelModal"
                                        data-action="{{ route('transactions.cancel', $t) }}"
                                        data-ticket="{{ $t->ticket_number }} ({{ $t->license_plate }})">
                                    Batalkan
                                </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            Tidak ada tiket untuk filter ini.
                            <a href="{{ route('transactions.entry.create') }}">Catat kendaraan masuk</a> untuk membuat tiket baru.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tickets->hasPages())
        <div class="card-footer bg-transparent">{{ $tickets->links() }}</div>
    @endif
</div>

{{-- Modal batalkan tiket (Super Admin) --}}
@if (auth()->user()->isSuperAdmin())
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="cancelForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h3 class="modal-title h4" id="cancelModalLabel">Batalkan tiket</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">Tiket <strong id="cancelTicketName"></strong> akan dibatalkan dan tidak dihitung dalam pendapatan. Tindakan ini tercatat di log aktivitas.</p>
                <label for="cancel_reason" class="form-label">Alasan pembatalan</label>
                <textarea name="cancel_reason" id="cancel_reason" rows="3" class="form-control" minlength="10" maxlength="500" required
                          placeholder="Jelaskan alasannya, minimal 10 karakter"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button>
                <button type="submit" class="btn btn-danger">Batalkan tiket</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.getElementById('cancelModal').addEventListener('show.bs.modal', (e) => {
        const trigger = e.relatedTarget;
        document.getElementById('cancelForm').action = trigger.dataset.action;
        document.getElementById('cancelTicketName').textContent = trigger.dataset.ticket;
        document.getElementById('cancel_reason').value = '';
    });
</script>
@endpush
@endif
@endsection
