<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — International English Course')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/iec.css') }}">
    @stack('styles')
</head>
<body>
    <nav class="navbar iec-navbar px-3 px-lg-4">
        <div class="container-fluid px-0">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-iec-outline d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <a class="iec-brand" href="{{ route('beranda') }}">
                    <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" class="iec-logo-img">
                    <span>International English Course</span>
                </a>
            </div>

            <div class="dropdown">
                <a class="iec-role-pill dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="iec-dot" style="background-color: #162E24; width: 9px; height: 9px;"></span>
                    <span>@yield('role_label', 'Pengguna')</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius: 12px;">
                    <li>
                        <div class="dropdown-header">
                            <div class="fw-bold text-dark">{{ Auth::user()->name ?? 'Pengguna' }}</div>
                            <div class="small text-muted">{{ Auth::user()->username ?? '' }}</div>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="#"
                           onclick="event.preventDefault(); if (confirm('Apakah Anda yakin ingin keluar dari sistem?')) { document.getElementById('iec-logout-form').submit(); }">
                            Logout
                        </a>
                    </li>
                </ul>
                <form id="iec-logout-form" action="{{ route('iec.logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </div>
    </nav>

    <!-- Mobile Sidebar Offcanvas -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel" style="width: 260px;">
        <div class="offcanvas-header border-bottom">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" class="iec-logo-img" style="width: 34px; height: 34px;">
                <span class="fw-bold" id="mobileSidebarLabel">Menu IEC</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-1">
            @yield('sidebar')
        </div>
    </div>

    <div class="iec-app-shell">
        <aside class="iec-sidebar">
            @yield('sidebar')
        </aside>

        <main class="iec-main">
            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    @stack('scripts')
</body>
</html>
