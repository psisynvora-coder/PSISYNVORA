<nav class="navbar navbar-expand-lg navbar-iec sticky-top">
    <div class="container">
        <!-- Logo Branding dengan Logo Resmi IEC dari Instagram iec.parepare -->
        <a class="navbar-brand d-flex align-items-center text-decoration-none" href="{{ route('home') }}">
            <img src="{{ asset('images/iec_logo.png') }}" alt="Logo IEC Parepare" height="42" class="me-2.5 rounded-2 shadow-xs">
            <div>
                <span class="iec-brand-title d-block">International English Course</span>
                <span class="iec-brand-sub d-none d-sm-block">Parepare &bull; Kursus Bahasa Inggris</span>
            </div>
        </a>

        <!-- Mobile Toggler -->
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navbar Links -->
        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item">
                    <a class="nav-link nav-link-iec {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                        Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-iec {{ request()->routeIs('courses') ? 'active' : '' }}" href="{{ route('courses') }}">
                        Informasi Kelas &amp; Biaya
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-iec" href="{{ route('home') }}#jadwal">
                        Jadwal Belajar
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-iec {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">
                        Tentang Kami
                    </a>
                </li>
            </ul>

            <!-- Right Actions (Login or User Menu) -->
            <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                @auth
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle d-flex align-items-center gap-2 rounded-3 py-2 px-3 shadow-none" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5" style="color: var(--iec-green);"></i>
                            <div class="text-start lh-1">
                                <span class="fw-bold small d-block">{{ auth()->user()->name }}</span>
                                <small class="text-muted text-uppercase" style="font-size: 0.72rem;">{{ auth()->user()->role }}</small>
                            </div>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                            @if(auth()->user()->isOwner())
                                <li><a class="dropdown-item py-2" href="{{ route('owner.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i> Dashboard Owner</a></li>
                            @elseif(auth()->user()->isAdmin())
                                <li><a class="dropdown-item py-2" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i> Dashboard Admin</a></li>
                            @else
                                <li><a class="dropdown-item py-2" href="{{ route('siswa.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i> Dashboard Siswa</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger py-2">
                                        <i class="bi bi-box-arrow-right me-2"></i> Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-iec-primary px-4 py-2">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Login / Portal
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>
