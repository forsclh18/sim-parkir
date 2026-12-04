@extends('layouts.app')

@section('title', 'Log aktivitas')
@section('page-title', 'Log aktivitas')

@section('content')
<div class="card mb-3"><div class="card-body">
    <form method="GET" action="{{ route('activity-logs.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label for="user_id" class="form-label">Pengguna</label>
            <select name="user_id" id="user_id" class="form-select">
                <option value="">Semua pengguna</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((int) ($filters['user_id'] ?? 0) === $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label for="action" class="form-label">Aksi</label>
            <select name="action" id="action" class="form-select">
                <option value="">Semua aksi</option>
                @foreach ($actions as $a)
                    <option value="{{ $a }}" @selected(($filters['action'] ?? null) === $a)>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label for="start_date" class="form-label">Dari</label>
            <input type="date" name="start_date" id="start_date" value="{{ $filters['start_date'] ?? '' }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label for="end_date" class="form-label">Sampai</label>
            <input type="date" name="end_date" id="end_date" value="{{ $filters['end_date'] ?? '' }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label for="q" class="form-label">Kata kunci</label>
            <input type="search" name="q" id="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Cari deskripsi...">
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Terapkan</button>
            <a href="{{ route('activity-logs.index') }}" class="btn btn-outline-secondary">Atur ulang</a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Deskripsi</th><th>IP</th><th class="text-end">Detail</th></tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        $tone = match ($log->action) {
                            'create' => 'success', 'update' => 'primary', 'delete', 'cancel' => 'danger',
                            'login' => 'secondary', 'entry', 'exit' => 'info', 'password' => 'warning', default => 'dark',
                        };
                    @endphp
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td><span class="badge text-bg-{{ $tone }}">{{ $log->action }}</span></td>
                        <td>{{ $log->description }}</td>
                        <td class="text-muted small">{{ $log->ip_address }}</td>
                        <td class="text-end">
                            @if ($log->properties)
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#logModal"
                                        data-title="{{ $log->description }}"
                                        data-json="{{ json_encode($log->properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) }}">
                                    Lihat
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">Tidak ada aktivitas yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())<div class="card-footer bg-transparent">{{ $logs->links() }}</div>@endif
</div>

<div class="modal fade" id="logModal" tabindex="-1" aria-labelledby="logModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title h5" id="logModalLabel">Detail aktivitas</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold" id="logTitle"></p>
                <pre class="bg-light border rounded p-3 mb-0" id="logJson" style="white-space:pre-wrap"></pre>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('logModal').addEventListener('show.bs.modal', (e) => {
        document.getElementById('logTitle').textContent = e.relatedTarget.dataset.title;
        document.getElementById('logJson').textContent = e.relatedTarget.dataset.json;
    });
</script>
@endpush
