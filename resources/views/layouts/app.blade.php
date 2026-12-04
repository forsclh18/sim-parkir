<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body>
@auth
    @include('partials.sidebar')

    <div class="pk-main">
        <header class="pk-topbar">
            <div class="d-flex align-items-center gap-3 px-3 px-lg-4 py-2">
                <button type="button" class="btn btn-outline-secondary d-lg-none" id="pkSidebarToggle" aria-label="Buka menu">
                    <i class="bi bi-list"></i>
                </button>

                <h1 class="h4 mb-0 me-auto">@yield('page-title')</h1>

                <a href="{{ route('landing') }}" class="btn btn-sm btn-outline-secondary d-none d-md-inline-flex gap-1" target="_blank" rel="noopener">
                    <i class="bi bi-box-arrow-up-right"></i> Lihat situs
                </a>

                <div class="dropdown">
                    <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle"></i> {{ auth()->user()->name }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted">{{ auth()->user()->email }}</span></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person-gear"></i> Profil dan password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-left"></i> Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-3 p-lg-4">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>

    <script>
        (() => {
            const sidebar = document.getElementById('pkSidebar');
            const backdrop = document.getElementById('pkBackdrop');
            const toggle = (open) => {
                sidebar.classList.toggle('show', open);
                backdrop.classList.toggle('show', open);
            };
            document.getElementById('pkSidebarToggle')?.addEventListener('click', () => toggle(!sidebar.classList.contains('show')));
            backdrop?.addEventListener('click', () => toggle(false));
        })();
    </script>
@else
    {{-- Tamu (halaman login) --}}
    <main>@yield('content')</main>
@endauth

@stack('scripts')
</body>
</html>
