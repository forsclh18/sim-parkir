@extends('layouts.app')

@section('title', 'Profil dan password')
@section('page-title', 'Profil dan password')

@section('content')
<div class="row g-4">
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header fw-semibold">Data akun</div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}" novalidate>
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama</label>
                        <input type="text" id="name" name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="100" required
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" value="{{ auth()->user()->email }}" class="form-control" disabled>
                        <div class="form-text">Email hanya bisa diubah oleh administrator.</div>
                    </div>
                    <div class="mb-3">
                        <span class="form-label d-block">Role</span>
                        <span class="badge {{ auth()->user()->role->badgeClass() }}">{{ auth()->user()->role->label() }}</span>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan nama</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card">
            <div class="card-header fw-semibold">Ganti password</div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.password') }}" novalidate>
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Password saat ini</label>
                        <input type="password" id="current_password" name="current_password" autocomplete="current-password" required
                               class="form-control @error('current_password') is-invalid @enderror">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password baru</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" required
                               class="form-control @error('password') is-invalid @enderror">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>
                        @else<div class="form-text">Minimal 8 karakter, ada huruf dan angka.</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Ulangi password baru</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary">Ganti password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
