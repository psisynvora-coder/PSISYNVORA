<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'IEC - International English Course')</title>
    
    <!-- Google Fonts: Inter & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --iec-green: #0a6b47;
            --iec-green-hover: #085638;
            --iec-green-dark: #05442b;
            --iec-green-light: #eaf6ef;
            --iec-green-subtle: #f0fdf4;
            --iec-gold: #f59e0b;
            --iec-gold-light: #fef3c7;
            --iec-text-main: #0f172a;
            --iec-text-muted: #64748b;
            --iec-border: #e2e8f0;
            --iec-card-bg: #ffffff;
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            color: var(--iec-text-main);
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Top Notification / Contact Bar (Gaya Asri) */
        .iec-topbar {
            background-color: var(--iec-green-dark);
            color: #e2e8f0;
            font-size: 0.82rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Navbar Branding */
        .navbar-iec {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        }
        .iec-brand-title {
            font-size: 1.18rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.3px;
            line-height: 1.1;
        }
        .iec-brand-sub {
            font-size: 0.72rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .nav-link-iec {
            color: #334155;
            font-weight: 600;
            font-size: 0.94rem;
            padding: 0.55rem 1.25rem !important;
            border-radius: 50rem;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            overflow: hidden;
        }
        .nav-link-iec:hover {
            color: var(--iec-green);
            background-color: #dcfce7;
            transform: translateY(-1px);
        }
        /* Status Link Aktif (misal di halaman Beranda) */
        .nav-link-iec.active {
            color: #ffffff !important;
            background: linear-gradient(135deg, var(--iec-green-dark) 0%, var(--iec-green) 100%) !important;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(10, 107, 71, 0.3);
        }
        /* Efek Berubah Warna Saat Link/Beranda Diklik */
        .nav-link-iec:active {
            background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%) !important;
            color: #ffffff !important;
            transform: scale(0.94);
            box-shadow: 0 2px 8px rgba(245, 158, 11, 0.45);
            transition: all 0.08s ease;
        }

        /* Universal Button Transitions & Interactive Click Feedback */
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

        /* .btn-iec-primary (Hijau IEC) */
        .btn-iec-primary {
            background-color: var(--iec-green);
            background-image: linear-gradient(135deg, var(--iec-green) 0%, #0d8a5c 100%);
            color: #ffffff;
            font-weight: 700;
            border-radius: 10px;
            padding: 0.65rem 1.5rem;
            border: none;
            box-shadow: 0 4px 14px rgba(10, 107, 71, 0.25);
        }
        .btn-iec-primary:hover {
            background-color: var(--iec-green-hover);
            background-image: linear-gradient(135deg, var(--iec-green-hover) 0%, #064e32 100%);
            color: #ffffff;
            box-shadow: 0 8px 22px rgba(10, 107, 71, 0.38);
        }
        /* Saat Ditekan / Diklik: berubah warna ke Gold Emas Menyala */
        .btn-iec-primary:active, .btn-iec-primary:focus:active {
            background-color: #d97706 !important;
            background-image: linear-gradient(135deg, #d97706 0%, #f59e0b 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 10px rgba(245, 158, 11, 0.5) !important;
        }

        /* .btn-iec-outline */
        .btn-iec-outline {
            border: 2px solid var(--iec-green);
            background-color: #ffffff;
            color: var(--iec-green);
            font-weight: 700;
            border-radius: 10px;
            padding: 0.65rem 1.5rem;
        }
        .btn-iec-outline:hover {
            border-color: var(--iec-green);
            background-color: var(--iec-green);
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(10, 107, 71, 0.25);
        }
        /* Saat Ditekan / Diklik: berubah warna ke Hijau Gelap */
        .btn-iec-outline:active, .btn-iec-outline:focus:active {
            background-color: var(--iec-green-dark) !important;
            border-color: var(--iec-green-dark) !important;
            color: #ffffff !important;
        }

        /* .btn-iec-gold (Emas Kuning) */
        .btn-iec-gold {
            background-color: #f59e0b;
            background-image: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #ffffff;
            font-weight: 700;
            border-radius: 10px;
            padding: 0.65rem 1.5rem;
            border: none;
            box-shadow: 0 4px 14px rgba(245, 158, 11, 0.28);
        }
        .btn-iec-gold:hover {
            background-color: #d97706;
            background-image: linear-gradient(135deg, #d97706 0%, #b45309 100%);
            color: #ffffff;
            box-shadow: 0 8px 22px rgba(245, 158, 11, 0.42);
        }
        /* Saat Ditekan / Diklik: berubah warna ke Hijau Zamrud IEC */
        .btn-iec-gold:active, .btn-iec-gold:focus:active {
            background-color: var(--iec-green-dark) !important;
            background-image: linear-gradient(135deg, var(--iec-green-dark) 0%, var(--iec-green) 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 10px rgba(5, 68, 43, 0.5) !important;
        }

        /* .btn-outline-light (Tombol Putih di Banner Hero) */
        .btn-outline-light:hover {
            background-color: #ffffff !important;
            color: var(--iec-green-dark) !important;
        }
        .btn-outline-light:active {
            background-color: #f59e0b !important;
            border-color: #f59e0b !important;
            color: #ffffff !important;
        }

        /* .btn-outline-success */
        .btn-outline-success:hover {
            background-color: var(--iec-green) !important;
            border-color: var(--iec-green) !important;
            color: #ffffff !important;
        }
        .btn-outline-success:active {
            background-color: var(--iec-green-dark) !important;
            border-color: var(--iec-green-dark) !important;
            color: #ffffff !important;
        }

        /* Click Wave Ripple Animation */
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

        /* Cards & Section Containers (Gaya Asri) */
        .iec-card {
            background: #ffffff;
            border: 1px solid var(--iec-border);
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
            transition: all 0.25s ease;
        }
        .iec-card:hover {
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            transform: translateY(-2px);
        }

        .iec-feature-badge-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.2s;
        }
        .iec-feature-badge-card:hover {
            border-color: #bbf7d0;
            background-color: #fcfdfc;
            transform: translateY(-2px);
        }
        .iec-feature-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background-color: var(--iec-green-light);
            color: var(--iec-green);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        /* Hero Slider (Gaya Asri Sesuai Referensi Gambar) */
        .hero-slider-section {
            position: relative;
            width: 100%;
            overflow: hidden;
            background-color: #0f172a;
        }
        .hero-slide-item {
            position: relative;
            min-height: 520px;
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .hero-slide-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.5) 0%, rgba(15, 23, 42, 0.7) 100%);
            z-index: 1;
        }
        .hero-slide-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: #ffffff;
            max-width: 860px;
            padding: 3.5rem 1.5rem;
        }
        .hero-slide-content h1 {
            font-size: 2.75rem;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.25;
            margin-bottom: 1rem;
            text-shadow: 0 2px 14px rgba(0, 0, 0, 0.6);
        }
        @media (max-width: 768px) {
            .hero-slide-content h1 {
                font-size: 1.85rem;
            }
            .hero-slide-item {
                min-height: 440px;
            }
        }
        .hero-slide-content p {
            font-size: 1.15rem;
            color: #f1f5f9;
            margin-bottom: 1.75rem;
            font-weight: 400;
            line-height: 1.6;
            text-shadow: 0 1px 8px rgba(0, 0, 0, 0.6);
        }

        /* Custom Circular Arrow Controls (Gaya Asri) */
        .hero-slider-control {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background-color: rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 5;
            transition: all 0.2s ease;
            cursor: pointer;
            text-decoration: none;
        }
        .hero-slider-control:hover {
            background-color: rgba(0, 0, 0, 0.85);
            color: #ffffff;
            transform: translateY(-50%) scale(1.06);
            border-color: rgba(255, 255, 255, 0.6);
        }
        .hero-slider-control.prev-btn {
            left: 24px;
        }
        .hero-slider-control.next-btn {
            right: 24px;
        }
        @media (max-width: 576px) {
            .hero-slider-control {
                width: 38px;
                height: 38px;
            }
            .hero-slider-control.prev-btn { left: 8px; }
            .hero-slider-control.next-btn { right: 8px; }
        }

        /* Custom Indicator Dots (Gaya Asri) */
        .hero-slider-indicators {
            position: absolute;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 5;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .hero-slider-indicators button {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.45);
            border: none;
            padding: 0;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .hero-slider-indicators button.active {
            width: 32px;
            border-radius: 12px;
            background-color: #ffffff;
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.8);
        }

        /* Stat Counter Row */
        .iec-stat-box {
            background-color: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 1.75rem 1rem;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
        }
        .iec-stat-number {
            font-size: 2.3rem;
            font-weight: 800;
            color: var(--iec-green);
            line-height: 1;
            margin-bottom: 0.35rem;
        }

        /* Footer (Gaya Asri) */
        footer.iec-footer {
            margin-top: auto;
            background-color: #0f172a;
            color: #94a3b8;
            border-top: 1px solid #1e293b;
            padding: 3.5rem 0 1.5rem;
            font-size: 0.9rem;
        }
        footer.iec-footer h6 {
            color: #ffffff;
            font-weight: 700;
            letter-spacing: -0.2px;
            margin-bottom: 1.25rem;
        }
        footer.iec-footer a {
            color: #94a3b8;
            text-decoration: none;
            transition: color 0.15s;
        }
        footer.iec-footer a:hover {
            color: #38bdf8;
        }
        .footer-bottom {
            border-top: 1px solid #1e293b;
            margin-top: 2.5rem;
            padding-top: 1.5rem;
            font-size: 0.82rem;
            color: #64748b;
        }
    </style>
    @stack('styles')
</head>
<body>

    <!-- Top Contact Bar (Hanya Dilihat / Tidak Bisa Diklik Sesuai Permintaan) -->
    <div class="iec-topbar d-none d-md-block">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-4">
                <span>
                    <i class="bi bi-geo-alt-fill text-warning me-1"></i> Jln. H. Agussalim No. 150, Parepare
                </span>
                <span>
                    <i class="bi bi-clock-fill text-warning me-1"></i> Jam Buka: 14.30 – 20.30 WITA
                </span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <!-- WhatsApp Cuma Bisa Dilihat (Non-Clickable) -->
                <span class="text-white-50">
                    <i class="bi bi-whatsapp text-success me-1"></i> <strong class="text-white">+62 822-9325-9049</strong>
                </span>
                <span class="text-secondary">&bull;</span>
                <!-- IG Cuma Bisa Dilihat (Non-Clickable) -->
                <span class="text-white-50">
                    <i class="bi bi-instagram text-warning me-1"></i> <span class="text-white">@iec.parepare</span>
                </span>
            </div>
        </div>
    </div>

    <!-- Header Navigation -->
    @include('layouts.navbar')

    <!-- Main Content -->
    <main class="flex-grow-1">
        @yield('content')
    </main>

    <!-- Footer Multi-Kolom (Gaya Asri) -->
    <footer class="iec-footer">
        <div class="container">
            <div class="row g-4">
                <!-- Kolom 1: Profil Lembaga -->
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center mb-3">
                        <img src="{{ asset('images/iec_logo.png') }}" alt="Logo IEC Parepare" height="48" class="me-3 rounded-2 bg-white p-1 shadow-sm">
                        <div>
                            <div class="iec-brand-title text-white">International English Course</div>
                            <div class="iec-brand-sub text-white-50">Parepare &bull; Terakreditasi</div>
                        </div>
                    </div>
                    <p class="small text-secondary mb-0 pe-lg-3">
                        Lembaga kursus bahasa Inggris profesional di Parepare dengan kurikulum berjenjang, pengajar sarjana pendidikan berpengalaman, dan sistem antrean penempatan kelas yang transparan.
                    </p>
                </div>

                <!-- Kolom 2: Program Kursus -->
                <div class="col-lg-3 col-md-6">
                    <h6>PROGRAM KURSUS</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 small">
                        <li><a href="{{ route('courses') }}#children"><i class="bi bi-chevron-right me-1 text-success"></i> Children 1 &amp; 2 (Usia SD)</a></li>
                        <li><a href="{{ route('courses') }}#elementary"><i class="bi bi-chevron-right me-1 text-success"></i> Elementary 1 &amp; 2 (SMP / SMA)</a></li>
                        <li><a href="{{ route('courses') }}#intermediate"><i class="bi bi-chevron-right me-1 text-success"></i> Intermediate 1 &amp; 2 (Mahasiswa/Umum)</a></li>
                        <li><a href="{{ route('courses') }}#conversation"><i class="bi bi-chevron-right me-1 text-success"></i> Conversation 1 &amp; 2 (Speaking Aktif)</a></li>
                    </ul>
                </div>

                <!-- Kolom 3: Layanan & Informasi -->
                <div class="col-lg-2 col-md-6">
                    <h6>INFORMASI</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 small">
                        <li><a href="{{ route('home') }}"><i class="bi bi-chevron-right me-1 text-success"></i> Beranda</a></li>
                        <li><a href="{{ route('courses') }}"><i class="bi bi-chevron-right me-1 text-success"></i> Informasi Kelas &amp; Biaya</a></li>
                        <li><a href="{{ route('about') }}"><i class="bi bi-chevron-right me-1 text-success"></i> Tentang Kami</a></li>
                        <li><a href="{{ route('login') }}"><i class="bi bi-chevron-right me-1 text-success"></i> Portal Siswa / Login</a></li>
                    </ul>
                </div>

                <!-- Kolom 4: Kontak & Alamat (WA & Jam Sesuai Permintaan) -->
                <div class="col-lg-3 col-md-6">
                    <h6>KONTAK &amp; ALAMAT</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2.5 small">
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-geo-alt text-warning mt-1"></i>
                            <span>Jln. H. Agussalim No. 150, Kota Parepare, Sulawesi Selatan</span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="bi bi-whatsapp text-success"></i>
                            <!-- WA Cuma Bisa Dilihat (Non-Clickable) Karena Scope Tidak Terintegrasi WA -->
                            <span class="text-white fw-semibold">+62 822-9325-9049</span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="bi bi-clock text-warning"></i>
                            <span>Senin – Sabtu: 14.30 – 20.30 WITA</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Footer Bottom -->
            <div class="footer-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    &copy; {{ date('Y') }} <strong>International English Course (IEC)</strong>. All rights reserved.
                </div>
                <div>
                    Sistem Informasi Pengelolaan Waiting List &amp; Pembukaan Kelas
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5.3 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Interactive Button Click & Navigation Color Feedback Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Efek Ripple Gelombang Berubah Warna pada Semua Button & Nav Link
            document.addEventListener('click', function (e) {
                var target = e.target.closest('.btn, .nav-link-iec, .hero-slider-control');
                if (!target) return;

                // Tambahkan kelas klik sesaat untuk animasi perubahan warna
                target.classList.add('btn-clicked');
                setTimeout(function () {
                    target.classList.remove('btn-clicked');
                }, 300);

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

            // 2. Interaksi Pergantian Warna Nav Link Aktif (Beranda, Jadwal, dll.)
            var navLinks = document.querySelectorAll('.nav-link-iec');
            navLinks.forEach(function (link) {
                link.addEventListener('click', function () {
                    navLinks.forEach(function (l) { l.classList.remove('active'); });
                    this.classList.add('active');
                });
            });

            // 3. Highlight otomatis saat scroll ke bagian Jadwal
            var jadwalSection = document.getElementById('jadwal');
            if (jadwalSection) {
                window.addEventListener('scroll', function () {
                    var rect = jadwalSection.getBoundingClientRect();
                    var jadwalLink = document.querySelector('a.nav-link-iec[href*="#jadwal"]');
                    var berandaLink = document.querySelector('a.nav-link-iec[href="{{ route("home") }}"]');
                    if (rect.top <= 200 && rect.bottom >= 200) {
                        if (jadwalLink && berandaLink) {
                            berandaLink.classList.remove('active');
                            jadwalLink.classList.add('active');
                        }
                    } else if (window.scrollY < 200) {
                        if (jadwalLink && berandaLink && window.location.pathname === '/') {
                            jadwalLink.classList.remove('active');
                            berandaLink.classList.add('active');
                        }
                    }
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
