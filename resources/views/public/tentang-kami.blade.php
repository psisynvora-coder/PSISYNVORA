@extends('layouts.public')

@section('title', 'Tentang Kami — International English Course')
@section('main_class', 'p-0')

@push('styles')
<style>
    /* Scoped Finnbrit-inspired minimalist editorial styling for Tentang Kami */
    :root {
        --about-green: #085A34;
        --about-green-dark: #064427;
        --about-red: #C81E2B;
        --about-red-hover: #A61621;
        --about-ink: #16241D;
        --about-muted: #5C6762;
        --about-line: #E4EAE7;
        --about-tint: #F7F9F8;
    }

    body {
        background-color: #FFFFFF;
    }

    /* Active navbar state specifically red on Tentang Kami */
    .iec-pub-link.active {
        background-color: transparent !important;
        color: var(--about-red) !important;
        font-weight: 700;
        position: relative;
    }

    .iec-pub-link.active::after {
        content: "";
        position: absolute;
        left: 1.05rem;
        right: 1.05rem;
        bottom: 2px;
        height: 2px;
        background-color: var(--about-red);
        border-radius: 2px;
    }

    @media (max-width: 991.98px) {
        .iec-pub-link.active::after {
            right: auto;
            width: 36px;
        }
    }

    .about-page {
        background-color: #FFFFFF;
        color: var(--about-ink);
    }

    /* Hero Section */
    .about-hero {
        padding: 76px 0 88px;
        background-color: #FFFFFF;
    }

    .about-kicker {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: var(--about-red);
        margin-bottom: 18px;
    }

    .about-kicker::before {
        content: "";
        display: inline-block;
        width: 24px;
        height: 2px;
        background-color: var(--about-red);
    }

    .about-hero-title {
        font-size: clamp(2.15rem, 4.1vw, 3.35rem);
        font-weight: 800;
        line-height: 1.12;
        letter-spacing: -0.025em;
        color: var(--about-green);
        margin-bottom: 24px;
    }

    .about-hero-title .about-accent-red {
        color: var(--about-red);
    }

    .about-hero-desc {
        font-size: 1.04rem;
        line-height: 1.78;
        color: var(--about-muted);
        max-width: 520px;
        margin-bottom: 34px;
    }

    .about-hero-link {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 0.96rem;
        font-weight: 700;
        color: var(--about-red);
        text-decoration: none;
        padding-bottom: 6px;
        border-bottom: 2px solid var(--about-red);
        transition: color 0.18s ease, border-color 0.18s ease, gap 0.18s ease;
    }

    .about-hero-link:hover {
        color: var(--about-green);
        border-bottom-color: var(--about-green);
        gap: 14px;
    }

    /* Editorial Photo Frame with restrained green & red geometry */
    .about-photo-frame {
        position: relative;
        padding: 0 18px 18px 0;
        max-width: 480px;
        margin-left: auto;
        margin-right: auto;
    }

    .about-photo-frame::before {
        content: "";
        position: absolute;
        top: 22px;
        right: 0;
        bottom: 0;
        left: 22px;
        background-color: var(--about-green);
        z-index: 0;
    }

    .about-photo-frame::after {
        content: "";
        position: absolute;
        top: -10px;
        left: 28px;
        width: 68px;
        height: 4px;
        background-color: var(--about-red);
        z-index: 2;
    }

    .about-photo-wrap {
        position: relative;
        z-index: 1;
        overflow: hidden;
        background-color: #EEF3F0;
    }

    .about-photo-wrap img {
        width: 100%;
        height: auto;
        display: block;
    }

    /* Section Base */
    .about-section {
        padding: 80px 0;
        border-top: 1px solid var(--about-line);
    }

    .about-section--tinted {
        background-color: var(--about-tint);
    }

    .about-section-label {
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.13em;
        text-transform: uppercase;
        color: var(--about-red);
        margin-bottom: 10px;
    }

    .about-section-title {
        font-size: clamp(1.55rem, 2.6vw, 2.05rem);
        font-weight: 700;
        line-height: 1.24;
        letter-spacing: -0.02em;
        color: var(--about-green);
        margin-bottom: 0;
    }

    .about-lead-text {
        font-size: 1.05rem;
        line-height: 1.8;
        color: var(--about-ink);
        margin-bottom: 18px;
    }

    .about-body-text {
        font-size: 0.96rem;
        line-height: 1.8;
        color: var(--about-muted);
        margin-bottom: 0;
    }

    /* Key Facts Minimal Strip (no cards) */
    .about-facts {
        margin-top: 44px;
        padding-top: 28px;
        border-top: 1px solid var(--about-line);
    }

    .about-fact-label {
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--about-muted);
        margin-bottom: 6px;
    }

    .about-fact-value {
        font-size: 0.94rem;
        font-weight: 600;
        color: var(--about-ink);
        line-height: 1.5;
    }

    /* Visi & Misi Two-Column Editorial */
    .about-vm-col {
        padding-top: 8px;
    }

    .about-vm-heading {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 1.28rem;
        font-weight: 700;
        color: var(--about-green);
        margin-bottom: 18px;
        padding-bottom: 14px;
        border-bottom: 2px solid var(--about-green);
    }

    .about-vm-heading--red {
        border-bottom-color: var(--about-red);
    }

    .about-visi-quote {
        font-size: 1.15rem;
        font-weight: 500;
        line-height: 1.75;
        color: var(--about-ink);
        margin: 0;
    }

    .about-misi-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .about-misi-list li {
        position: relative;
        padding-left: 22px;
        font-size: 0.98rem;
        line-height: 1.7;
        color: var(--about-ink);
    }

    .about-misi-list li::before {
        content: "";
        position: absolute;
        left: 0;
        top: 11px;
        width: 10px;
        height: 2px;
        background-color: var(--about-red);
    }

    /* Horizontal Minimal Program List */
    .about-program-item {
        border-top: 2px solid var(--about-green);
        padding: 22px 0 8px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: border-color 0.2s ease;
    }

    .about-program-item:hover {
        border-top-color: var(--about-red);
    }

    .about-program-num {
        font-size: 0.76rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        color: var(--about-red);
        margin-bottom: 10px;
    }

    .about-program-name {
        font-size: 1.22rem;
        font-weight: 700;
        color: var(--about-green);
        margin-bottom: 8px;
        letter-spacing: -0.01em;
    }

    .about-program-desc {
        font-size: 0.9rem;
        line-height: 1.65;
        color: var(--about-muted);
        margin-bottom: 16px;
    }

    .about-program-levels {
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--about-ink);
        padding-top: 12px;
        border-top: 1px solid var(--about-line);
    }

    .about-program-levels span {
        color: var(--about-red);
        margin: 0 6px;
    }

    /* Fun English Activity (FEA) Location List */
    .about-fea-list {
        list-style: none;
        padding: 0;
        margin: 26px 0 0;
        border-top: 1px solid var(--about-line);
    }

    .about-fea-list li {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px 16px;
        padding: 13px 0;
        border-bottom: 1px solid var(--about-line);
    }

    .about-fea-place {
        font-size: 0.96rem;
        font-weight: 700;
        color: var(--about-green);
    }

    .about-fea-place::before {
        content: "";
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: var(--about-red);
        margin-right: 10px;
        vertical-align: middle;
    }

    .about-fea-region {
        font-size: 0.85rem;
        color: var(--about-muted);
    }

    .about-profile-photo {
        margin-top: 24px;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid var(--about-line);
        box-shadow: 0 8px 22px rgba(8, 90, 52, 0.08);
    }

    .about-profile-photo img {
        width: 100%;
        height: auto;
        display: block;
    }

    /* Bottom Action Bar */
    .about-actions-bar {
        margin-top: 48px;
        padding-top: 28px;
        border-top: 1px solid var(--about-line);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }

    .about-btn-red {
        background-color: var(--about-red);
        color: #FFFFFF;
        border: 1px solid var(--about-red);
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.92rem;
        padding: 0.7rem 1.55rem;
        text-decoration: none;
        transition: background-color 0.18s ease, border-color 0.18s ease;
    }

    .about-btn-red:hover {
        background-color: var(--about-red-hover);
        border-color: var(--about-red-hover);
        color: #FFFFFF;
    }

    .about-btn-green-outline {
        background-color: transparent;
        color: var(--about-green);
        border: 1px solid var(--about-green);
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.92rem;
        padding: 0.7rem 1.55rem;
        text-decoration: none;
        transition: background-color 0.18s ease, color 0.18s ease;
    }

    .about-btn-green-outline:hover {
        background-color: var(--about-green);
        color: #FFFFFF;
    }

    @media (max-width: 991.98px) {
        .about-hero {
            padding: 48px 0 60px;
        }

        .about-section {
            padding: 56px 0;
        }

        .about-photo-frame {
            padding: 0 12px 12px 0;
        }

        .about-photo-frame::before {
            top: 14px;
            left: 14px;
        }
    }
</style>
@endpush

@section('content')
<div class="about-page">
    <!-- 1. HERO SECTION (Two Columns, Finnbrit-inspired) -->
    <section class="about-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="about-kicker">TENTANG KAMI</div>
                    <h1 class="about-hero-title">
                        International English Course <span class="about-accent-red">(IEC)</span>
                    </h1>
                    <p class="about-hero-desc">
                        International English Course merupakan lembaga kursus bahasa Inggris di Kota Parepare yang menyediakan program pembelajaran untuk berbagai jenjang, mulai dari Children, Elementary, Intermediate, hingga Conversation.
                    </p>
                    <a href="#profil-iec" class="about-hero-link">
                        <span>Pelajari Selengkapnya</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <div class="col-lg-6">
                    <div class="about-photo-frame">
                        <div class="about-photo-wrap">
                            <img
                                src="{{ asset('images/tentang-kami-hero.jpg') }}"
                                alt="Suasana belajar bahasa Inggris bersama pengajar di International English Course (IEC) Parepare"
                            >
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. PROFIL IEC -->
    <section id="profil-iec" class="about-section">
        <div class="container">
            <div class="row g-4 g-lg-5 align-items-start">
                <div class="col-lg-4">
                    <div class="about-section-label">PROFIL LEMBAGA</div>
                    <h2 class="about-section-title">Profil International English Course</h2>
                    <div class="about-profile-photo">
                        <img
                            src="{{ asset('images/hero-3.jpg') }}"
                            alt="Kegiatan Study Tour Fun English Activity IEC di Gowa Discovery Park"
                            loading="lazy"
                        >
                    </div>
                </div>
                <div class="col-lg-8">
                    <p class="about-lead-text">
                        International English Course (IEC) adalah lembaga kursus bahasa Inggris di Kota Parepare yang berkomitmen mendampingi peserta didik membangun penguasaan bahasa Inggris secara bertahap, terarah, dan aplikatif.
                    </p>
                    <p class="about-body-text">
                        Berlokasi di Jln. H. Agussalim No. 150, Parepare, IEC menyelenggarakan pembelajaran berjenjang untuk pelajar sekolah dasar, sekolah menengah, mahasiswa, hingga masyarakat umum. Setiap peserta didik ditempatkan sesuai jenjang pendidikan atau hasil tes penempatan bagi yang telah memiliki pengalaman kursus sebelumnya, sehingga proses belajar berlangsung efektif di kelas dengan kapasitas terbatas.
                    </p>

                    <div class="about-facts">
                        <div class="row g-4">
                            <div class="col-sm-6 col-md-4">
                                <div class="about-fact-label">Jadwal Belajar</div>
                                <div class="about-fact-value">Senin / Rabu / Jumat atau Selasa / Kamis / Sabtu</div>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="about-fact-label">Kapasitas Kelas</div>
                                <div class="about-fact-value">Maksimal 13 siswa per kelompok jadwal</div>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="about-fact-label">Penempatan Awal</div>
                                <div class="about-fact-value">Jenjang pendidikan atau tes penempatan IEC</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. VISI & MISI (Two Columns) -->
    <section class="about-section about-section--tinted">
        <div class="container">
            <div class="mb-5">
                <div class="about-section-label">ARAH &amp; KOMITMEN</div>
                <h2 class="about-section-title">Visi dan Misi</h2>
            </div>

            <div class="row g-5">
                <div class="col-lg-6">
                    <div class="about-vm-col">
                        <h3 class="about-vm-heading">Visi</h3>
                        <p class="about-visi-quote">
                            Menjadi lembaga kursus bahasa Inggris yang berkualitas dan dipercaya dalam meningkatkan kemampuan bahasa Inggris peserta didik.
                        </p>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="about-vm-col">
                        <h3 class="about-vm-heading about-vm-heading--red">Misi</h3>
                        <ul class="about-misi-list">
                            <li>Memberikan pembelajaran bahasa Inggris yang terstruktur dan efektif.</li>
                            <li>Mengembangkan kemampuan komunikasi bahasa Inggris siswa.</li>
                            <li>Menyediakan lingkungan belajar yang nyaman dan mendukung.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. PROGRAM PEMBELAJARAN (Horizontal Minimal Layout) -->
    <section class="about-section">
        <div class="container">
            <div class="row align-items-end justify-content-between g-3 mb-5">
                <div class="col-lg-7">
                    <div class="about-section-label">KURIKULUM BERJENJANG</div>
                    <h2 class="about-section-title">Program Pembelajaran</h2>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <p class="about-body-text">
                        Tersedia empat program utama, masing-masing terdiri dari Level 1 dan Level 2 dengan ujian kelulusan untuk kenaikan level.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="about-program-item">
                        <div>
                            <div class="about-program-num">01</div>
                            <h3 class="about-program-name">Children</h3>
                            <p class="about-program-desc">
                                Pengenalan kosakata, pelafalan, dan percakapan dasar bahasa Inggris untuk siswa usia sekolah dasar.
                            </p>
                        </div>
                        <div class="about-program-levels">
                            Level 1 <span>&bull;</span> Level 2
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="about-program-item">
                        <div>
                            <div class="about-program-num">02</div>
                            <h3 class="about-program-name">Elementary</h3>
                            <p class="about-program-desc">
                                Penguatan tata bahasa inti, pemahaman bacaan, dan keterampilan komunikasi bagi pelajar SMP dan SMA.
                            </p>
                        </div>
                        <div class="about-program-levels">
                            Level 1 <span>&bull;</span> Level 2
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="about-program-item">
                        <div>
                            <div class="about-program-num">03</div>
                            <h3 class="about-program-name">Intermediate</h3>
                            <p class="about-program-desc">
                                Pengembangan kemampuan menulis, membaca, dan berbicara secara lebih mendalam untuk mahasiswa maupun umum.
                            </p>
                        </div>
                        <div class="about-program-levels">
                            Level 1 <span>&bull;</span> Level 2
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="about-program-item">
                        <div>
                            <div class="about-program-num">04</div>
                            <h3 class="about-program-name">Conversation</h3>
                            <p class="about-program-desc">
                                Pelatihan kelancaran berbicara aktif dan kepercayaan diri berkomunikasi bahasa Inggris dalam berbagai situasi.
                            </p>
                        </div>
                        <div class="about-program-levels">
                            Level 1 <span>&bull;</span> Level 2
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. KEGIATAN LUAR KELAS — FUN ENGLISH ACTIVITY (FEA) -->
    <section id="fun-english-activity" class="about-section about-section--tinted">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-5">
                    <div class="about-photo-frame">
                        <div class="about-photo-wrap">
                            <img
                                src="{{ asset('images/fea-fun-english-activity.jpg') }}"
                                alt="Dokumentasi Fun English Activity (FEA) International English Course di Wisata Alam Waetuo, Bugis Water Park, dan Taman Wisata Puncak Bila"
                                loading="lazy"
                            >
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="about-section-label">KEGIATAN LUAR KELAS</div>
                    <h2 class="about-section-title mb-3">Fun English Activity (FEA)</h2>
                    <p class="about-lead-text">
                        Selain pembelajaran terstruktur di ruang kelas, IEC secara rutin menyelenggarakan <strong>Fun English Activity (FEA)</strong> — kegiatan belajar di luar kelas yang memadukan wisata edukatif, permainan interaktif, dan praktik berbicara bahasa Inggris secara langsung.
                    </p>
                    <p class="about-body-text">
                        Melalui suasana yang santai dan kebersamaan antar siswa lintas level, peserta dilatih untuk lebih percaya diri berkomunikasi dalam bahasa Inggris di situasi nyata.
                    </p>

                    <ul class="about-fea-list">
                        <li>
                            <span class="about-fea-place">FEA Wisata Alam Waetuo</span>
                            <span class="about-fea-region">Bone, Sulawesi Selatan</span>
                        </li>
                        <li>
                            <span class="about-fea-place">FEA Bugis Water Park</span>
                            <span class="about-fea-region">Makassar, Sulawesi Selatan</span>
                        </li>
                        <li>
                            <span class="about-fea-place">FEA Taman Wisata Puncak Bila</span>
                            <span class="about-fea-region">Wajo, Sulawesi Selatan</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="about-actions-bar">
                <div class="about-body-text">
                    Ingin mengetahui rincian biaya, jadwal sesi, atau mulai mendaftar kelas di IEC?
                </div>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('pendaftaran') }}" class="about-btn-red">Daftar Sekarang</a>
                    <a href="{{ route('informasi-kelas') }}" class="about-btn-green-outline">Informasi Kelas &amp; Biaya</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
