<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="pk-landing">
@php $appName = \App\Models\Setting::get('app_name', config('app.name')); @endphp

<nav class="pk-nav navbar navbar-expand-lg">
    <div class="container">
        <a class="pk-brand" href="{{ route('landing') }}">@include('partials.brand', ['nameClass' => 'name'])</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav"
                aria-controls="landingNav" aria-expanded="false" aria-label="Buka menu">
            <i class="bi bi-list fs-4"></i>
        </button>

        <div class="collapse navbar-collapse justify-content-lg-end gap-lg-3" id="landingNav">
            <div class="pk-capsule" id="pkCapsule">
                <span class="pk-capsule-ind" aria-hidden="true"></span>
                <a href="#slot" data-spy>Slot</a>
                <a href="#tarif" data-spy>Tarif</a>
                <a href="#cek-tiket" data-spy>Cek tiket</a>
                <a href="#faq" data-spy>FAQ</a>
                <a href="#kontak" data-spy>Kontak</a>
            </div>
            @auth
                <a class="btn btn-primary rounded-pill px-4" href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a class="btn btn-primary rounded-pill px-4" href="{{ route('login') }}">Login</a>
            @endauth
        </div>
    </div>
</nav>

<main>@yield('content')</main>

@php
    use App\Models\Setting;
    $footTypes = \App\Models\VehicleType::active()->orderBy('id')->pluck('name');
    $footPhone = Setting::get('phone');
    $footEmail = Setting::get('email');
@endphp
<footer class="pk-foot">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <a class="pk-brand" href="{{ route('landing') }}">@include('partials.brand', ['nameClass' => 'name'])</a>
                <p class="pk-foot-tag">{{ Setting::get('app_tagline') ?: 'Informasi slot, tarif, dan biaya parkir dalam satu tempat.' }}</p>
                <a href="#slot" class="btn btn-light rounded-pill px-4 fw-semibold">Cek Ketersediaan Slot</a>
            </div>

            <div class="col-6 col-lg-2">
                <h3>Navigasi</h3>
                <ul>
                    <li><a href="#slot">Slot</a></li>
                    <li><a href="#tarif">Tarif</a></li>
                    <li><a href="#cek-tiket">Cek tiket</a></li>
                    <li><a href="#faq">FAQ</a></li>
                    <li><a href="#kontak">Kontak</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <h3>Tarif</h3>
                <ul>
                    @forelse ($footTypes as $name)
                        <li><a href="#tarif">{{ $name }}</a></li>
                    @empty
                        <li>Belum tersedia</li>
                    @endforelse
                </ul>
            </div>

            <div class="col-lg-3">
                <h3>Bantuan</h3>
                <ul>
                    @if (Setting::get('address'))<li>{{ Setting::get('address') }}</li>@endif
                    @if ($footPhone)<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $footPhone) }}">{{ $footPhone }}</a></li>@endif
                    @if ($footEmail)<li><a href="mailto:{{ $footEmail }}">{{ $footEmail }}</a></li>@endif
                    @if (Setting::get('operating_hours'))<li>Buka: {{ Setting::get('operating_hours') }}</li>@endif
                </ul>
            </div>
        </div>

        <div class="pk-foot-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
            <span>&copy; {{ now()->year }} {{ $appName }}</span>
            <a href="{{ route('login') }}">Login petugas</a>
        </div>
    </div>
</footer>

@stack('scripts')

<script>
/* Kapsul menu: penanda aktif pindah saat menu diklik dan mengikuti bagian yang sedang dilihat. */
(() => {
    const cap = document.getElementById('pkCapsule');
    if (!cap) return;

    const links = [...cap.querySelectorAll('[data-spy]')];
    const ind = cap.querySelector('.pk-capsule-ind');
    const sections = links.map((a) => document.querySelector(a.getAttribute('href')));
    let current = links[0];
    let lock = false;

    const move = (a) => {
        current = a;
        links.forEach((l) => l.classList.toggle('active', l === a));
        ind.style.width = a.offsetWidth + 'px';
        ind.style.transform = 'translateX(' + a.offsetLeft + 'px)';
        ind.style.opacity = 1;
    };

    links.forEach((a) => a.addEventListener('click', () => {
        move(a);
        lock = true;                                   // jangan biarkan scroll-spy menimpa saat animasi scroll berjalan
        setTimeout(() => { lock = false; }, 900);
        const nav = document.getElementById('landingNav');
        if (nav.classList.contains('show')) bootstrap.Collapse.getOrCreateInstance(nav).hide();
    }));

    const spy = () => {
        if (lock) return;
        const atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
        let idx = 0;
        sections.forEach((s, i) => { if (s && s.getBoundingClientRect().top <= 140) idx = i; });
        if (atBottom) idx = links.length - 1;
        if (links[idx] !== current) move(links[idx]);
    };

    window.addEventListener('scroll', spy, { passive: true });
    window.addEventListener('resize', () => move(current));
    (document.fonts?.ready ?? Promise.resolve()).then(() => move(current));
    move(current);
})();
</script>
</body>
</html>
