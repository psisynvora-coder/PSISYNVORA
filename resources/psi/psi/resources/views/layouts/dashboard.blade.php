<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard - IEC')</title>
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --iec-green: #0a6b47;
            --iec-green-hover: #085638;
            --iec-green-dark: #06442c;
            --iec-green-light: #eaf6ef;
            --iec-green-subtle: #f0f9f4;
            --iec-text-main: #1e293b;
            --iec-text-muted: #64748b;
            --iec-border: #e2e8f0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: var(--iec-text-main);
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        /* Top Header */
        .dash-header {
            background-color: #ffffff;
            border-bottom: 2px solid #e2e8f0;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
        }
        .iec-logo-badge {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background-color: var(--iec-green);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
            letter-spacing: -0.5px;
            margin-right: 10px;
        }
        .iec-brand-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.3px;
        }

        /* Layout Container */
        .dash-layout {
            display: flex;
            min-height: calc(100vh - 64px);
        }

        /* Sidebar */
        .dash-sidebar {
            width: 250px;
            background-color: #ffffff;
            border-right: 1px solid var(--iec-border);
            padding: 1.5rem 1rem;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: #475569;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.93rem;
            border-radius: 8px;
            transition: all 0.15s;
        }
        .sidebar-link:hover {
            color: var(--iec-green);
            background-color: var(--iec-green-subtle);
        }
        .sidebar-link.active {
            background-color: var(--iec-green);
            color: #ffffff;
            font-weight: 600;
        }
        .sidebar-link.active:hover {
            background-color: var(--iec-green-hover);
            color: #ffffff;
        }
        .sidebar-link:active {
            background-color: #f59e0b !important;
            color: #ffffff !important;
            transform: scale(0.96);
        }

        /* Buttons & Click Effects */
        .btn {
            position: relative;
            overflow: hidden;
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .btn:active {
            transform: scale(0.95) translateY(1px) !important;
        }
        .btn-iec-primary:active {
            background-color: #d97706 !important;
            color: #ffffff !important;
        }
        .btn-iec-gold:active {
            background-color: var(--iec-green-dark) !important;
            color: #ffffff !important;
        }
        .btn-ripple {
            position: absolute;
            border-radius: 50%;
            transform: scale(0);
            animation: btn-ripple-anim 0.55s ease-out;
            background-color: rgba(255, 255, 255, 0.45);
            pointer-events: none;
        }
        @keyframes btn-ripple-anim {
            to {
                transform: scale(3.5);
                opacity: 0;
            }
        }
        .sidebar-link i {
            font-size: 1.1rem;
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }
        .sidebar-logout {
            margin-top: auto;
            border-top: 1px solid var(--iec-border);
            padding-top: 1rem;
        }

        /* Main Content */
        .dash-main {
            flex-grow: 1;
            padding: 2rem;
            max-width: 1300px;
        }

        /* Banner Card */
        .dash-banner {
            background-color: var(--iec-green);
            color: #ffffff;
            border-radius: 12px;
            padding: 1.75rem 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(10, 107, 71, 0.12);
        }

        /* Metric Cards */
        .dash-stat-card {
            background: #ffffff;
            border: 1px solid var(--iec-border);
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            height: 100%;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }
        .dash-stat-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
            margin-bottom: 0.4rem;
        }
        .dash-stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
        }
        .dash-stat-desc {
            font-size: 0.82rem;
            color: #94a3b8;
            margin-top: 0.35rem;
        }

        /* Standard Table Card */
        .dash-box {
            background: #ffffff;
            border: 1px solid var(--iec-border);
            border-radius: 12px;
            padding: 1.75rem;
            margin-bottom: 1.75rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        /* Button IEC */
        .btn-iec-primary {
            background-color: var(--iec-green);
            color: #ffffff;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.5rem 1.2rem;
            border: none;
            transition: all 0.2s;
        }
        .btn-iec-primary:hover {
            background-color: var(--iec-green-hover);
            color: #ffffff;
        }

        @media (max-width: 991px) {
            .dash-layout {
                flex-direction: column;
            }
            .dash-sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid var(--iec-border);
            }
            .dash-main {
                padding: 1.25rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    <!-- Top Header -->
    <header class="dash-header">
        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <img src="{{ asset('images/iec_logo.png') }}" alt="Logo IEC" height="38" class="me-2 rounded-2">
            <span class="iec-brand-title d-none d-sm-inline">International English Course</span>
        </a>

        <!-- User Dropdown -->
        <div class="dropdown">
            <button class="btn btn-sm btn-light border dropdown-toggle d-flex align-items-center gap-2 px-3 py-1.5 rounded-pill shadow-none" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="d-inline-block rounded-circle bg-success" style="width: 8px; height: 8px;"></span>
                <span class="fw-semibold text-dark text-capitalize">{{ auth()->user()->role }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                <li class="px-3 py-2 border-bottom">
                    <span class="fw-bold d-block text-dark small">{{ auth()->user()->name }}</span>
                    <small class="text-muted d-block">{{ auth()->user()->username }}</small>
                </li>
                <li><a class="dropdown-item py-2 small" href="{{ route('home') }}"><i class="bi bi-house me-2"></i> Halaman Publik</a></li>
                <li>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item py-2 text-danger small">
                            <i class="bi bi-box-arrow-right me-2"></i> Keluar
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <div class="dash-layout">
        <!-- Sidebar Navigation -->
        <aside class="dash-sidebar">
            <ul class="sidebar-menu">
                @if(auth()->user()->isSiswa())
                    <li>
                        <a href="{{ route('siswa.dashboard') }}" class="sidebar-link {{ request()->routeIs('siswa.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-grid-fill"></i> Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('siswa.registration-status') }}" class="sidebar-link {{ request()->routeIs('siswa.registration-status*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-person"></i> Status Pendaftaran
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('siswa.courses') }}" class="sidebar-link {{ request()->routeIs('siswa.courses') ? 'active' : '' }}">
                            <i class="bi bi-book"></i> Informasi Kelas
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('siswa.waiting-list') }}" class="sidebar-link {{ request()->routeIs('siswa.waiting-list') ? 'active' : '' }}">
                            <i class="bi bi-card-checklist"></i> Status Waiting List
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('siswa.queue-position') }}" class="sidebar-link {{ request()->routeIs('siswa.queue-position') ? 'active' : '' }}">
                            <i class="bi bi-people"></i> Posisi Antrean
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('siswa.confirmation') }}" class="sidebar-link {{ request()->routeIs('siswa.confirmation*') ? 'active' : '' }}">
                            <i class="bi bi-check2-circle"></i> Konfirmasi Keikutsertaan
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('siswa.notifications') }}" class="sidebar-link {{ request()->routeIs('siswa.notifications') ? 'active' : '' }}">
                            <i class="bi bi-bell"></i> Notifikasi
                        </a>
                    </li>
                @elseif(auth()->user()->isAdmin())
                    <li>
                        <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-house"></i> Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.candidate-students.index') }}" class="sidebar-link {{ request()->routeIs('admin.candidate-students.*') ? 'active' : '' }}">
                            <i class="bi bi-people"></i> Calon Siswa
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.waiting-lists.index') }}" class="sidebar-link {{ request()->routeIs('admin.waiting-lists.*') ? 'active' : '' }}">
                            <i class="bi bi-person-check"></i> Waiting List
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.class-groups.index') }}" class="sidebar-link {{ request()->routeIs('admin.class-groups.*') ? 'active' : '' }}">
                            <i class="bi bi-journal-bookmark"></i> Data Kelas
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.saw.index') }}" class="sidebar-link {{ request()->routeIs('admin.saw.*') ? 'active' : '' }}">
                            <i class="bi bi-x-square"></i> Proses SAW
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.placements.index') }}" class="sidebar-link {{ request()->routeIs('admin.placements.*') ? 'active' : '' }}">
                            <i class="bi bi-pencil-square"></i> Penempatan Siswa
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.student-accounts.index') }}" class="sidebar-link {{ request()->routeIs('admin.student-accounts.*') ? 'active' : '' }}">
                            <i class="bi bi-key-fill"></i> Bantuan Akun
                        </a>
                    </li>
                    <li>
                        <a href="#" class="sidebar-link">
                            <i class="bi bi-info-circle"></i> Informasi
                        </a>
                    </li>
                @elseif(auth()->user()->isOwner())
                    <li>
                        <a href="{{ route('owner.dashboard') }}" class="sidebar-link {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-grid-fill"></i> Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('owner.placement-tests.index') }}" class="sidebar-link {{ request()->routeIs('owner.placement-tests*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard-check"></i> Tes Penempatan
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('owner.monitoring') }}" class="sidebar-link {{ request()->routeIs('owner.monitoring*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-event"></i> Monitoring Periode & Ujian
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('owner.rules') }}" class="sidebar-link {{ request()->routeIs('owner.rules*') ? 'active' : '' }}">
                            <i class="bi bi-sliders"></i> Aturan Pembukaan Kelas
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('owner.evaluations') }}" class="sidebar-link {{ request()->routeIs('owner.evaluations*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard2-check"></i> Evaluasi Pembukaan Kelas
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('owner.reports') }}" class="sidebar-link {{ request()->routeIs('owner.reports*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-bar-graph"></i> Laporan
                        </a>
                    </li>
                @endif
            </ul>

            <div class="sidebar-logout">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="sidebar-link border-0 bg-transparent text-danger w-100 text-start">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Workspace -->
        <main class="dash-main">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4 small" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Bootstrap 5.3 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Interactive Button Click Ripple Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.addEventListener('click', function (e) {
                var target = e.target.closest('.btn, .sidebar-link');
                if (!target) return;

                var rect = target.getBoundingClientRect();
                var circle = document.createElement('span');
                var diameter = Math.max(rect.width, rect.height);
                var radius = diameter / 2;

                circle.style.width = circle.style.height = diameter + 'px';
                circle.style.left = (e.clientX - rect.left - radius) + 'px';
                circle.style.top = (e.clientY - rect.top - radius) + 'px';
                circle.classList.add('btn-ripple');

                var existing = target.querySelector('.btn-ripple');
                if (existing) existing.remove();

                target.appendChild(circle);
                setTimeout(function () { circle.remove(); }, 600);
            });
        });
    </script>
    @stack('scripts')
</body>
</html>

