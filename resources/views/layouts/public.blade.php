<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'International English Course — Parepare')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/iec.css') }}?v={{ filemtime(public_path('css/iec.css')) }}">
    @stack('styles')
</head>
<body>
    <a href="#iec-main-content" class="iec-skip-link">Lewati ke konten utama</a>
    <!-- Top Info Bar -->
    <div class="iec-topbar">
        <div class="container">
            <div class="iec-topbar-bar">
                <div class="iec-topbar-group">
                    <span class="iec-topbar-item">
                        <i class="bi bi-geo-alt-fill"></i>
                        <span>Jln. H. Agussalim No. 150, Parepare</span>
                    </span>
                    <span class="iec-topbar-divider d-none d-sm-inline-block" aria-hidden="true"></span>
                    <span class="iec-topbar-item d-none d-sm-inline-flex">
                        <i class="bi bi-clock"></i>
                        <span>Jam Buka: 14.30 – 20.30 WITA</span>
                    </span>
                </div>
                <div class="iec-topbar-group">
                    <a href="tel:+6282293259049" class="iec-topbar-item">
                        <i class="bi bi-whatsapp"></i>
                        <span>+62 822-9325-9049</span>
                    </a>
                    <span class="iec-topbar-divider d-none d-sm-inline-block" aria-hidden="true"></span>
                    <span class="iec-topbar-item d-none d-sm-inline-flex">
                        <i class="bi bi-instagram"></i>
                        <span>@iec.parepare</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Navbar -->
    <nav class="navbar navbar-expand-lg iec-public-navbar">
        <div class="container">
            <a class="iec-brand" href="{{ route('beranda') }}">
                <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" class="iec-logo-img" style="width: 44px; height: 44px;">
                <div>
                    <div class="fw-bold" style="font-size: 1.05rem; line-height: 1.2;">International English Course</div>
                    <span class="iec-brand-sub">PAREPARE &bull; KURSUS BAHASA INGGRIS</span>
                </div>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Buka menu navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="publicNav">
                <ul class="navbar-nav mx-auto align-items-lg-center gap-1 mt-3 mt-lg-0">
                    <li class="nav-item">
                        <a id="navBerandaLink" class="nav-link iec-pub-link {{ request()->routeIs('beranda') ? 'active' : '' }}" href="{{ route('beranda') }}">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link iec-pub-link {{ request()->routeIs('informasi-kelas') ? 'active' : '' }}" href="{{ route('informasi-kelas') }}">Informasi Kelas &amp; Biaya</a>
                    </li>
                    <li class="nav-item">
                        <a id="navJadwalLink" class="nav-link iec-pub-link" href="{{ route('beranda') }}#jadwal-belajar">Jadwal Belajar</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link iec-pub-link {{ request()->routeIs('tentang-kami') ? 'active' : '' }}" href="{{ route('tentang-kami') }}">Tentang Kami</a>
                    </li>
                </ul>

                <div class="mt-3 mt-lg-0 d-flex flex-wrap gap-2">
                    <a class="btn btn-iec-amber px-3 py-2 d-inline-flex align-items-center justify-content-center gap-2" href="{{ route('pendaftaran') }}">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        <span>Daftar Sekarang</span>
                    </a>
                    <a class="btn btn-iec px-3 py-2 d-inline-flex align-items-center justify-content-center gap-2" href="{{ route('iec.login') }}">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Login / Portal</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main id="iec-main-content" class="@yield('main_class', 'py-4 py-lg-5')" tabindex="-1">
        @yield('content')
    </main>

    <!-- Dark Navy Footer -->
    <footer class="iec-footer">
        <div class="container">
            <div class="row g-4 pb-4 border-bottom" style="border-color: rgba(255,255,255,0.08) !important;">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" class="iec-logo-img" style="width: 40px; height: 40px;">
                        <div>
                            <div class="text-white fw-bold" style="font-size: 0.96rem;">International English Course</div>
                            <div style="font-size: 0.65rem; letter-spacing: 0.06em; color: #94A3B8;">PAREPARE &bull; TERAKREDITASI</div>
                        </div>
                    </div>
                    <p class="mb-0" style="line-height: 1.7;">
                        Lembaga kursus bahasa Inggris profesional di Parepare dengan kurikulum berjenjang, pengajar sarjana pendidikan berpengalaman, dan sistem antrean penempatan kelas yang transparan.
                    </p>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <h6>PROGRAM KURSUS</h6>
                    <ul class="list-unstyled mb-0">
                        <li><a href="{{ route('informasi-kelas') }}">&rsaquo; Children 1 &amp; 2 (Usia SD)</a></li>
                        <li><a href="{{ route('informasi-kelas') }}">&rsaquo; Elementary 1 &amp; 2 (SMP / SMA)</a></li>
                        <li><a href="{{ route('informasi-kelas') }}">&rsaquo; Intermediate 1 &amp; 2 (Mahasiswa/Umum)</a></li>
                        <li><a href="{{ route('informasi-kelas') }}">&rsaquo; Conversation 1 &amp; 2 (Speaking Aktif)</a></li>
                    </ul>
                </div>

                <div class="col-sm-6 col-lg-2">
                    <h6>INFORMASI</h6>
                    <ul class="list-unstyled mb-0">
                        <li><a href="{{ route('beranda') }}">&rsaquo; Beranda</a></li>
                        <li><a href="{{ route('informasi-kelas') }}">&rsaquo; Informasi Kelas &amp; Biaya</a></li>
                        <li><a href="{{ route('tentang-kami') }}">&rsaquo; Tentang Kami</a></li>
                        <li><a href="{{ route('iec.login') }}">&rsaquo; Portal Siswa / Login</a></li>
                    </ul>
                </div>

                <div class="col-lg-3">
                    <h6>KONTAK &amp; ALAMAT</h6>
                    <div class="d-flex flex-column gap-2">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-geo-alt-fill text-warning mt-1"></i>
                            <span>Jln. H. Agussalim No. 150, Kota Parepare, Sulawesi Selatan</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-whatsapp text-success"></i>
                            <strong class="text-white">+62 822-9325-9049</strong>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-clock text-warning"></i>
                            <span>Senin – Sabtu: 14.30 – 20.30 WITA</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3" style="font-size: 0.78rem;">
                <div>&copy; 2026 <strong class="text-white">International English Course (IEC)</strong>. All rights reserved.</div>
                <div>Sistem Informasi Pengelolaan Waiting List &amp; Pembukaan Kelas</div>
            </div>
        </div>
    </footer>

    @if(!request()->routeIs('beranda'))
        @include('partials.whatsapp-help-button', ['mode' => 'floating'])
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const publicNav = document.getElementById('publicNav');
            if (publicNav) {
                publicNav.querySelectorAll('a.nav-link, a.btn').forEach(function (link) {
                    link.addEventListener('click', function () {
                        if (publicNav.classList.contains('show')) {
                            const instance = bootstrap.Collapse.getInstance(publicNav);
                            if (instance) instance.hide();
                        }
                    });
                });
            }

            // Status aktif & smooth scroll untuk menu Beranda <-> Jadwal Belajar
            const navBeranda = document.getElementById('navBerandaLink');
            const navJadwal = document.getElementById('navJadwalLink');
            const jadwalSection = document.getElementById('jadwal-belajar');

            function syncJadwalNavActive() {
                if (!navBeranda || !navJadwal || !jadwalSection) return;
                const isJadwalHash = window.location.hash === '#jadwal-belajar';
                navJadwal.classList.toggle('active', isJadwalHash);
                navBeranda.classList.toggle('active', !isJadwalHash);
            }

            if (jadwalSection && navBeranda && navJadwal) {
                syncJadwalNavActive();
                window.addEventListener('hashchange', syncJadwalNavActive);
                window.addEventListener('popstate', syncJadwalNavActive);

                navJadwal.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (window.location.hash !== '#jadwal-belajar') {
                        history.pushState(null, '', '#jadwal-belajar');
                    }
                    syncJadwalNavActive();
                    jadwalSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });

                navBeranda.addEventListener('click', function (e) {
                    if (window.location.hash === '#jadwal-belajar') {
                        e.preventDefault();
                        history.pushState(null, '', window.location.pathname + window.location.search);
                        syncJadwalNavActive();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                });
            }

            // Toggle tampilkan/sembunyikan kata sandi (Login & Buat Akun)
            document.addEventListener('click', function (e) {
                const toggleBtn = e.target.closest('.js-toggle-password');
                if (!toggleBtn) return;
                const targetId = toggleBtn.getAttribute('data-target');
                const input = targetId ? document.getElementById(targetId) : null;
                if (!input) return;

                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                toggleBtn.setAttribute('title', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                const icon = toggleBtn.querySelector('i');
                if (icon) {
                    icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
            });

            // Spinner & nonaktifkan tombol submit saat form POST dikirim di halaman publik
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!form || form.method.toUpperCase() !== 'POST') return;
                const submitter = e.submitter || form.querySelector('button[type="submit"]');
                if (!submitter || submitter.disabled) return;
                submitter.disabled = true;
                submitter.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
