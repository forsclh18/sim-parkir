@extends('layouts.app')

@section('title', 'Pengguna')
@section('page-title', 'Pengguna')

@section('content')
@php use App\Enums\Role; @endphp
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> Tambah pengguna</a>
    @if (auth()->user()->isAdmin())
        <span class="text-muted align-self-center small">Admin hanya dapat mengelola akun Petugas.</span>
    @endif
</div>

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="q" class="form-label">Nama atau email</label>
            <input type="search" id="q" name="q" value="{{ $term }}" class="form-control" placeholder="Cari pengguna...">
        </div>
        <div class="col-md-3">
            <label for="role" class="form-label">Role</label>
            <select id="role" name="role" class="form-select">
                <option value="">Semua role</option>
                @foreach (Role::cases() as $r)
                    <option value="{{ $r->value }}" @selected($roleFilter === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Terapkan</button>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Atur ulang</a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td class="fw-semibold">
                            {{ $u->name }}
                            @if ($u->is(auth()->user())) <span class="badge text-bg-light border">Anda</span> @endif
                            @if ($u->is_protected) <i class="bi bi-shield-lock text-muted" title="Akun utama, tidak bisa dihapus atau diubah rolenya"></i> @endif
                        </td>
                        <td>{{ $u->email }}</td>
                        <td><span class="badge {{ $u->role->badgeClass() }}">{{ $u->role->label() }}</span></td>
                        <td><span class="badge {{ $u->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end text-nowrap">
                            @if (auth()->user()->canManage($u))
                                <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                                <form method="POST" action="{{ route('users.toggle', $u) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline"
                                      onsubmit="return confirm('Hapus pengguna {{ e($u->name) }}? Riwayat transaksinya tetap tersimpan.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @elseif ($u->is(auth()->user()))
                                <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-outline-secondary">Profil saya</a>
                            @else
                                <span class="text-muted small">Tidak ada akses</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5">Tidak ada pengguna yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())<div class="card-footer bg-transparent">{{ $users->links() }}</div>@endif
</div>
@endsection
