@php
    $user = auth()->user();

    // Menu per kelompok. 'can' = nama Gate (opsional). Rute yang belum ada (Bagian 4) otomatis disembunyikan.
    $groups = [
        ['title' => null, 'items' => [['Dashboard', 'bi-speedometer2', 'dashboard', ['dashboard']]]],
        [
            'title' => 'Transaksi',
            'items' => [
                ['Kendaraan masuk', 'bi-box-arrow-in-right', 'transactions.entry.create', ['transactions.entry.*']],
                ['Kendaraan keluar', 'bi-box-arrow-right', 'transactions.exit.create', ['transactions.exit.*']],
                ['Daftar tiket', 'bi-ticket-perforated', 'transactions.index', ['transactions.index']],
            ],
        ],
        [
            'title' => 'Master data',
            'can' => 'manage-master-data',
            'items' => [
                ['Jenis kendaraan dan tarif', 'bi-cash-coin', 'vehicle-types.index', ['vehicle-types.*']],
                ['Area dan slot', 'bi-grid-3x3-gap', 'parking-areas.index', ['parking-areas.*']],
                ['Pengguna', 'bi-people', 'users.index', ['users.*']],
            ],
        ],
        [
            'title' => 'Laporan',
            'can' => 'view-reports',
            'items' => [['Laporan transaksi', 'bi-file-earmark-bar-graph', 'reports.index', ['reports.*']]],
        ],
        [
            'title' => 'Sistem',
            'can' => 'manage-settings',
            'items' => [
                ['Pengaturan', 'bi-gear', 'settings.edit', ['settings.*']],
                ['Log aktivitas', 'bi-clock-history', 'activity-logs.index', ['activity-logs.*']],
            ],
        ],
    ];
@endphp

<aside class="pk-sidebar" id="pkSidebar" aria-label="Menu utama">
    <a href="{{ route('dashboard') }}" class="pk-sidebar-brand">
        @include('partials.brand', ['nameClass' => 'name'])
    </a>

    <nav class="nav flex-column pb-3">
        @foreach ($groups as $group)
            @continue(isset($group['can']) && !$user->can($group['can']))

            @php
                $visible = collect($group['items'])->filter(fn($i) => Route::has($i[2]));
            @endphp
            @continue($visible->isEmpty())

            @if ($group['title'])
                <div class="pk-nav-title">{{ $group['title'] }}</div>
            @endif

            @foreach ($visible as [$label, $icon, $route, $patterns])
                <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs(...$patterns) ? 'active' : '' }}">
                    <i class="bi {{ $icon }}"></i> {{ $label }}
                </a>
            @endforeach
        @endforeach
    </nav>

    <div class="pk-sidebar-foot">
        <div class="fw-semibold text-white">{{ $user->name }}</div>
        <span class="badge {{ $user->role->badgeClass() }}">{{ $user->role->label() }}</span>
    </div>
</aside>
<div class="pk-backdrop" id="pkBackdrop"></div>
