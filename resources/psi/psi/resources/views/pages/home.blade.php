@extends('layouts.app')

@section('title', 'Beranda - International English Course (IEC)')

@section('content')
<!-- Hero Carousel (Full-Width Slider Sesuai Referensi Gambar Desain Asri & Foto Siswa IEC) -->
<section class="hero-slider-section position-relative">
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="6000">
        <!-- Indicators (Pill & Dots Sesuai Gambar Referensi) -->
        <div class="carousel-indicators hero-slider-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>

        <!-- Slides Inner -->
        <div class="carousel-inner">
            <!-- Slide 1: Foto Asli Kegiatan Siswa IEC dari Desain -->
            <div class="carousel-item active">
                <div class="hero-slide-item" style="background-image: url('{{ asset('images/iec_hero.jpg') }}');">
                    <div class="hero-slide-overlay"></div>
                    <div class="hero-slide-content">
                        <!-- Badge Lembaga -->
                        <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill mb-3" style="background-color: rgba(220, 252, 231, 0.92); border: 1px solid #86efac;">
                            <i class="bi bi-patch-check-fill text-success"></i>
                            <span class="text-uppercase fw-bold text-success" style="font-size: 0.78rem; letter-spacing: 0.8px;">
                                Lembaga Kursus Terakreditasi di Kota Parepare
                            </span>
                        </div>
                        <h1 class="display-5 fw-extrabold text-white mb-3" style="font-weight: 800; line-height: 1.2;">
                            Mulai langkah Anda<br><span style="color: #6ee7b7;">belajar bahasa Inggris.</span>
                        </h1>
                        <p class="lead text-white mb-4 mx-auto" style="max-width: 650px; font-size: 1.12rem;">
                            Daftarkan diri Anda, pilih jadwal pembelajaran, dan pantau proses penempatan kelas IEC dalam satu tempat.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center align-items-center gap-3">
                            <a href="{{ route('login') }}" class="btn btn-iec-gold px-4 py-2.5 fs-6 fw-bold shadow">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Daftar / Masuk
                            </a>
                            <a href="#paket-kursus" class="btn btn-outline-light px-4 py-2.5 fs-6 fw-semibold shadow-sm">
                                Lihat Pilihan Kelas &amp; Biaya
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 2: Aktivitas Pembelajaran Interaktif Siswa IEC -->
            <div class="carousel-item">
                <div class="hero-slide-item" style="background-image: url('{{ asset('images/iec_activity_2.jpg') }}');">
                    <div class="hero-slide-overlay"></div>
                    <div class="hero-slide-content">
                        <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill mb-3" style="background-color: rgba(254, 243, 199, 0.92); border: 1px solid #fde68a;">
                            <i class="bi bi-stars text-warning"></i>
                            <span class="text-uppercase fw-bold text-dark" style="font-size: 0.78rem; letter-spacing: 0.8px;">
                                Metode Belajar Aktif &amp; Komunikatif
                            </span>
                        </div>
                        <h1 class="display-5 fw-extrabold text-white mb-3" style="font-weight: 800; line-height: 1.2;">
                            Kuasai Percakapan Aktif<br><span style="color: #fde047;">Percaya Diri &amp; Lancar.</span>
                        </h1>
                        <p class="lead text-white mb-4 mx-auto" style="max-width: 650px; font-size: 1.12rem;">
                            Suasana belajar kondusif dengan bimbingan instruktur sarjana berpengalaman untuk hasil optimal.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center align-items-center gap-3">
                            <a href="{{ route('courses') }}" class="btn btn-iec-gold px-4 py-2.5 fs-6 fw-bold shadow">
                                <i class="bi bi-info-circle me-1"></i> Informasi Kelas &amp; Biaya
                            </a>
                            <a href="{{ route('login') }}" class="btn btn-outline-light px-4 py-2.5 fs-6 fw-semibold shadow-sm">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Daftar / Masuk
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 3: Kegiatan Kebersamaan & Outdoor Learning IEC -->
            <div class="carousel-item">
                <div class="hero-slide-item" style="background-image: url('{{ asset('images/iec_activity_3.jpg') }}');">
                    <div class="hero-slide-overlay"></div>
                    <div class="hero-slide-content">
                        <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill mb-3" style="background-color: rgba(220, 252, 231, 0.92); border: 1px solid #86efac;">
                            <i class="bi bi-people-fill text-success"></i>
                            <span class="text-uppercase fw-bold text-success" style="font-size: 0.78rem; letter-spacing: 0.8px;">
                                Kelompok Terbatas &amp; Kondusif
                            </span>
                        </div>
                        <h1 class="display-5 fw-extrabold text-white mb-3" style="font-weight: 800; line-height: 1.2;">
                            Maksimal 13 Siswa Per Kelas<br><span style="color: #6ee7b7;">Fokus Pada Tiap Siswa.</span>
                        </h1>
                        <p class="lead text-white mb-4 mx-auto" style="max-width: 650px; font-size: 1.12rem;">
                            Pilihan jadwal fleksibel 3x seminggu di sesi Sore A, Sore B, atau Malam sesuai kebutuhan Anda.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center align-items-center gap-3">
                            <a href="#jadwal" class="btn btn-iec-gold px-4 py-2.5 fs-6 fw-bold shadow">
                                <i class="bi bi-calendar-week me-1"></i> Lihat Jadwal Belajar
                            </a>
                            <a href="{{ route('login') }}" class="btn btn-outline-light px-4 py-2.5 fs-6 fw-semibold shadow-sm">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Akun Anda
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Circular Arrow Nav Buttons (Kiri & Kanan Sesuai Referensi Gambar) -->
        <button class="hero-slider-control prev-btn" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev" aria-label="Sebelumnya">
            <i class="bi bi-chevron-left fs-5"></i>
        </button>
        <button class="hero-slider-control next-btn" type="button" data-bs-target="#heroCarousel" data-bs-slide="next" aria-label="Selanjutnya">
            <i class="bi bi-chevron-right fs-5"></i>
        </button>
    </div>
</section>

<!-- 4 Top Highlights Row (Gaya 4 Kartu Fitur ASRI Tepat di Bawah Slider) -->
<section class="py-4 bg-white border-bottom shadow-xs">
    <div class="container">
        <div class="row g-3">
            <div class="col-md-6 col-lg-3">
                <div class="iec-feature-badge-card h-100">
                    <div class="iec-feature-icon-box">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <div>
                        <strong class="d-block text-dark small fw-bold">Pengajar Sarjana</strong>
                        <span class="text-muted small" style="font-size: 0.78rem;">Lulusan sarjana pendidikan bahasa Inggris berpengalaman</span>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="iec-feature-badge-card h-100">
                    <div class="iec-feature-icon-box">
                        <i class="bi bi-calendar-check-fill"></i>
                    </div>
                    <div>
                        <strong class="d-block text-dark small fw-bold">Jadwal Fleksibel</strong>
                        <span class="text-muted small" style="font-size: 0.78rem;">Pilihan hari &amp; sesi (Sore A, Sore B, hingga Malam)</span>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="iec-feature-badge-card h-100">
                    <div class="iec-feature-icon-box">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <strong class="d-block text-dark small fw-bold">Kelompok Kondusif</strong>
                        <span class="text-muted small" style="font-size: 0.78rem;">Maksimal 13 siswa agar interaksi &amp; perhatian optimal</span>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="iec-feature-badge-card h-100">
                    <div class="iec-feature-icon-box">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <strong class="d-block text-dark small fw-bold">Sistem Transparan</strong>
                        <span class="text-muted small" style="font-size: 0.78rem;">Pantau posisi antrean &amp; evaluasi kelas realtime</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 2: Kredibilitas & Statistik -->
<section class="py-5 bg-white border-bottom">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-6 col-md-3">
                <div class="iec-stat-box h-100">
                    <div class="iec-stat-number">1.500+</div>
                    <div class="fw-bold text-dark small">Siswa &amp; Alumni</div>
                    <small class="text-muted">Dipercaya di Kota Parepare</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="iec-stat-box h-100">
                    <div class="iec-stat-number">4</div>
                    <div class="fw-bold text-dark small">Program Kursus</div>
                    <small class="text-muted">Dari usia SD hingga profesional</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="iec-stat-box h-100">
                    <div class="iec-stat-number">8</div>
                    <div class="fw-bold text-dark small">Jenjang Level</div>
                    <small class="text-muted">Kurikulum terstruktur &amp; bertahap</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="iec-stat-box h-100">
                    <div class="iec-stat-number">100%</div>
                    <div class="fw-bold text-dark small">Komunikatif &amp; Terarah</div>
                    <small class="text-muted">Fokus praktik langsung berbicara</small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 3: Kenapa Memilih Kami? -->
<section class="py-5" style="background-color: #f8fafc;">
    <div class="container py-3">
        <div class="text-center mb-5">
            <span class="text-success fw-bold text-uppercase small" style="letter-spacing: 1px;">KEUNGGULAN LEMBAGA</span>
            <h2 class="fw-extrabold text-dark mt-1" style="font-weight: 800;">Standar Pelatihan Kursus Terbaik</h2>
            <p class="text-muted mx-auto" style="max-width: 600px;">
                Kami tidak hanya mengajarkan teori bahasa Inggris, tetapi membangun kepercayaan diri dan kelancaran Anda dalam berkomunikasi aktif.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                    <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px; font-size: 1.5rem;">
                        <i class="bi bi-award"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Kurikulum Teruji</h5>
                    <p class="text-muted small mb-0">
                        Materi disesuaikan dengan jenjang usia dan kebutuhan, dari pengenalan kosakata dasar hingga percakapan lancar.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                    <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px; font-size: 1.5rem;">
                        <i class="bi bi-person-heart"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Instruktur Ramah &amp; Sabar</h5>
                    <p class="text-muted small mb-0">
                        Tenaga pengajar sarjana yang telaten membimbing dari nol sampai siswa berani berbicara tanpa rasa gugup.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                    <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px; font-size: 1.5rem;">
                        <i class="bi bi-building-check"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Fasilitas Nyaman</h5>
                    <p class="text-muted small mb-0">
                        Ruang kelas ber-AC, modul panduan belajar eksklusif, sarana audio-visual, dan suasana belajar interaktif.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                    <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px; font-size: 1.5rem;">
                        <i class="bi bi-patch-check"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Sertifikat Kelulusan</h5>
                    <p class="text-muted small mb-0">
                        Siswa yang lulus ujian evaluasi setiap level akan memperoleh sertifikat resmi IEC untuk portofolio akademik.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 4: Pilihan Kelas & Biaya IEC (Dirapikan: Hanya Kelas, Rincian Harga, dan Tombol Daftar) -->
<section class="py-5 bg-white" id="paket-kursus">
    <div class="container py-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
            <div>
                <span class="text-success fw-bold text-uppercase small" style="letter-spacing: 1px;">PROGRAM &amp; TARIF KURSUS</span>
                <h2 class="fw-extrabold text-dark mb-1" style="font-weight: 800;">Pilihan Kelas &amp; Biaya IEC</h2>
                <p class="text-muted mb-0">Rincian biaya pendaftaran dan biaya kursus bulanan tiap program.</p>
            </div>
            <div>
                <a href="{{ route('courses') }}" class="btn btn-sm btn-outline-success rounded-pill px-4 py-2 fw-semibold">
                    Rincian Lengkap <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <div class="row g-4">
            @forelse($courses as $course)
                <div class="col-lg-6 col-md-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-4 bg-white" style="border: 1px solid #e2e8f0 !important; transition: all 0.25s;">
                        <!-- Header Kelas -->
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-success-subtle text-success fw-bold px-2.5 py-1 rounded-pill small">
                                Level 1 &amp; 2
                            </span>
                        </div>
                        <h4 class="fw-bold mb-3" style="color: var(--iec-green);">{{ $course->name }} 1 &amp; 2</h4>

                        <!-- Kotak Rincian Harga Bersih & Rapi -->
                        <div class="p-3 rounded-3 bg-light border mb-0">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary-subtle">
                                <span class="text-secondary small">Biaya Pendaftaran:</span>
                                <strong class="text-dark">{{ $course->formatted_registration_fee }}</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-secondary small">Biaya Kursus:</span>
                                <strong class="text-success fs-6">{{ $course->formatted_price }} <small class="text-muted fw-normal" style="font-size: 0.75rem;">/{{ $course->price_unit }}</small></strong>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center py-4 text-muted">Belum ada data program kelas.</div>
            @endforelse
        </div>
    </div>
</section>

<!-- Section 5: Jadwal Belajar & Jam Belajar IEC -->
<section class="py-5" style="background-color: #f8fafc;" id="jadwal">
    <div class="container py-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
            <div>
                <span class="text-success fw-bold text-uppercase small" style="letter-spacing: 1px;">WAKTU &amp; SESI BELAJAR</span>
                <h2 class="fw-extrabold text-dark mb-1" style="font-weight: 800;">Jadwal Belajar &amp; Jam Belajar</h2>
                <p class="text-muted mb-0">Pilihan hari dan waktu pembelajaran fleksibel di International English Course (IEC).</p>
            </div>
            <div>
                <a href="{{ route('courses') }}" class="btn btn-sm btn-outline-success rounded-pill px-4 py-2 fw-semibold">
                    Lihat informasi kelas <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <!-- Kelompok 1: Senin, Rabu, Jumat -->
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white d-flex flex-column justify-content-between" style="border: 1px solid #e2e8f0 !important;">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <span class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px; box-shadow: 0 4px 10px rgba(10, 107, 71, 0.25);">
                                    <i class="bi bi-calendar-week fs-5"></i>
                                </span>
                                <div>
                                    <h4 class="fw-bold mb-0 text-dark">Senin, Rabu, &amp; Jumat</h4>
                                    <small class="text-muted" style="font-size: 0.82rem;">Kelompok Hari A (3x pertemuan per minggu)</small>
                                </div>
                            </div>
                        </div>

                        <!-- Sesi Timeslot List -->
                        <div class="d-flex flex-column gap-2.5 mb-4">
                            <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-white text-dark border small fw-bold me-2">Sesi 1</span>
                                    <span class="fw-bold text-dark small">Sore A</span>
                                </div>
                                <strong class="text-success small"><i class="bi bi-clock me-1"></i> 15.00 – 16.30</strong>
                            </div>

                            <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-white text-dark border small fw-bold me-2">Sesi 2</span>
                                    <span class="fw-bold text-dark small">Sore B</span>
                                </div>
                                <strong class="text-success small"><i class="bi bi-clock me-1"></i> 16.30 – 18.00</strong>
                            </div>

                            <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-white text-dark border small fw-bold me-2">Sesi 3</span>
                                    <span class="fw-bold text-dark small">Malam</span>
                                </div>
                                <strong class="text-success small"><i class="bi bi-clock me-1"></i> 19.00 – 20.30</strong>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-top">
                        <small class="text-muted d-block" style="font-size: 0.8rem;">
                            <i class="bi bi-info-circle me-1 text-success"></i> Durasi: 90 menit per pertemuan &bull; Maks. 13 siswa per kelompok
                        </small>
                    </div>
                </div>
            </div>

            <!-- Kelompok 2: Selasa, Kamis, Sabtu -->
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white d-flex flex-column justify-content-between" style="border: 1px solid #e2e8f0 !important;">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <span class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px; box-shadow: 0 4px 10px rgba(10, 107, 71, 0.25);">
                                    <i class="bi bi-calendar-week fs-5"></i>
                                </span>
                                <div>
                                    <h4 class="fw-bold mb-0 text-dark">Selasa, Kamis, &amp; Sabtu</h4>
                                    <small class="text-muted" style="font-size: 0.82rem;">Kelompok Hari B (3x pertemuan per minggu)</small>
                                </div>
                            </div>
                        </div>

                        <!-- Sesi Timeslot List -->
                        <div class="d-flex flex-column gap-2.5 mb-4">
                            <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-white text-dark border small fw-bold me-2">Sesi 1</span>
                                    <span class="fw-bold text-dark small">Sore A</span>
                                </div>
                                <strong class="text-success small"><i class="bi bi-clock me-1"></i> 15.00 – 16.30</strong>
                            </div>

                            <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-white text-dark border small fw-bold me-2">Sesi 2</span>
                                    <span class="fw-bold text-dark small">Sore B</span>
                                </div>
                                <strong class="text-success small"><i class="bi bi-clock me-1"></i> 16.30 – 18.00</strong>
                            </div>

                            <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-white text-dark border small fw-bold me-2">Sesi 3</span>
                                    <span class="fw-bold text-dark small">Malam</span>
                                </div>
                                <strong class="text-success small"><i class="bi bi-clock me-1"></i> 19.00 – 20.30</strong>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-top">
                        <small class="text-muted d-block" style="font-size: 0.8rem;">
                            <i class="bi bi-info-circle me-1 text-success"></i> Durasi: 90 menit per pertemuan &bull; Maks. 13 siswa per kelompok
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 6: Cara Mendaftar 3 Langkah Mudah -->
<section class="py-5 bg-white">
    <div class="container py-3">
        <div class="text-center mb-5">
            <span class="text-success fw-bold text-uppercase small" style="letter-spacing: 1px;">ALUR PENDAFTARAN</span>
            <h2 class="fw-extrabold text-dark mt-1" style="font-weight: 800;">Cara mendaftar</h2>
            <p class="text-muted mx-auto" style="max-width: 500px;">Hanya butuh 3 langkah praktis untuk mulai belajar bahasa Inggris di IEC.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 text-center" style="background: #f8fafc; border: 1px solid #e2e8f0 !important;">
                    <div class="mx-auto rounded-circle bg-success text-white d-flex align-items-center justify-content-center mb-3 fw-bold" style="width: 56px; height: 56px; font-size: 1.3rem;">
                        01
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Isi data diri</h5>
                    <p class="text-muted small mb-0">Lengkapi formulir pendaftaran secara online melalui halaman registrasi.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 text-center" style="background: #f8fafc; border: 1px solid #e2e8f0 !important;">
                    <div class="mx-auto rounded-circle bg-success text-white d-flex align-items-center justify-content-center mb-3 fw-bold" style="width: 56px; height: 56px; font-size: 1.3rem;">
                        02
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Pilih jadwal</h5>
                    <p class="text-muted small mb-0">Tentukan satu jadwal pilihan yang paling cocok dengan rutinitas Anda.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 text-center" style="background: #f8fafc; border: 1px solid #e2e8f0 !important;">
                    <div class="mx-auto rounded-circle bg-success text-white d-flex align-items-center justify-content-center mb-3 fw-bold" style="width: 56px; height: 56px; font-size: 1.3rem;">
                        03
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Pantau status</h5>
                    <p class="text-muted small mb-0">Lihat antrean dan penempatan langsung lewat portal akun siswa Anda.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 7: Call to Action (CTA) Banner -->
<section class="py-5" style="background: linear-gradient(135deg, var(--iec-green-dark) 0%, var(--iec-green) 100%);">
    <div class="container py-4 text-center text-white">
        <h2 class="fw-extrabold mb-3" style="font-weight: 800;">Siap Menguasai Bahasa Inggris Bersama IEC?</h2>
        <p class="text-white-50 mx-auto mb-0" style="max-width: 620px; font-size: 1.05rem;">
            Daftarkan diri Anda sekarang untuk mengamankan slot kelas pada periode pembelajaran terbaru. Kuota terbatas 13 siswa per kelompok.
        </p>
    </div>
</section>
@endsection
