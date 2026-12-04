@extends('layouts.app')

@section('title', 'Login')

@section('content')
@php $appName = \App\Models\Setting::get('app_name', config('app.name')); @endphp
<div class="container-fluid">
    <div class="row min-vh-100">

        <div class="col-lg-5 d-none d-lg-flex flex-column justify-content-between p-5 pk-login-side">
            <a href="{{ route('landing') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none">
                @include('partials.brand', ['nameClass' => 'fw-bold fs-3'])
            </a>
            <div class="pe-5">
                <h2 class="display-5 mb-3">Catat setiap kendaraan masuk dan keluar.</h2>
                <p class="text-white-50 mb-0">Masuk dengan akun yang diberikan administrator untuk mengelola transaksi parkir.</p>
            </div>
            <a href="{{ route('landing') }}" class="text-white-50 small">Kembali ke beranda</a>
        </div>

        <div class="col-lg-7 d-flex align-items-center justify-content-center p-4">
            <div class="w-100" style="max-width:420px">
                <div class="d-flex d-lg-none align-items-center gap-2 mb-4">
                    @include('partials.brand', ['nameClass' => 'fw-bold fs-3'])
                </div>

                <h2 class="mb-1">Login</h2>
                <p class="text-muted mb-4">Gunakan email dan password akun Anda.</p>

                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                               autocomplete="username" class="form-control form-control-lg @error('email') is-invalid @enderror">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                               class="form-control form-control-lg @error('password') is-invalid @enderror">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                        <label class="form-check-label" for="remember">Ingat saya di perangkat ini</label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">Login</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
