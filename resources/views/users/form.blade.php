@extends('layouts.app')

@php $isEdit = $user->exists; @endphp
@section('title', $isEdit ? 'Ubah pengguna' : 'Tambah pengguna')
@section('page-title', $isEdit ? 'Ubah pengguna' : 'Tambah pengguna')

@section('content')
<div class="row"><div class="col-xl-6">
<div class="card"><div class="card-body p-4">
    <form method="POST" action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}" novalidate>
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="mb-3">
            <label for="name" class="form-label">Nama</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required
                   class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email (untuk login)</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="off"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="role" class="form-label">Role</label>
            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror">
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}" @selected(old('role', $user->role?->value) === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
            @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if (auth()->user()->isAdmin())<div class="form-text">Admin hanya dapat membuat akun Petugas.</div>@endif
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="password" class="form-label">{{ $isEdit ? 'Password baru' : 'Password' }}</label>
                <input type="password" id="password" name="password" autocomplete="new-password" @required(! $isEdit)
                       class="form-control @error('password') is-invalid @enderror">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>
                @else<div class="form-text">{{ $isEdit ? 'Kosongkan jika tidak diganti. ' : '' }}Minimal 8 karakter, ada huruf dan angka.</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="password_confirmation" class="form-label">Ulangi password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="form-control">
            </div>
        </div>

        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
            <label class="form-check-label" for="is_active">Akun aktif (bisa login)</label>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
