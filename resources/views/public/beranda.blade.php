@extends('layouts.public')

@section('title', 'Beranda — International English Course Parepare')
@section('main_class', 'p-0')

@push('styles')
<style>
    .btn-iec-whatsapp {
        background-color: #25D366;
        color: #FFFFFF;
        border: 1px solid #25D366;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.9rem;
        padding: 0.72rem 1.5rem;
        transition: all 0.15s ease;
    }

    .btn-iec-whatsapp:hover,
    .btn-iec-whatsapp:focus {
        background-color: #1EB858;
        border-color: #1EB858;
        color: #FFFFFF;
    }

    .iec-hero-actions .btn {
        font-size: 1.05rem;
        font-weight: 700;
        padding: 0.9rem 2rem;
        min-height: 54px;
        min-width: 215px;
        border-radius: 12px;
        justify-content: center;
        box-shadow: 0 8px 22px rgba(0, 0, 0, 0.22);
        transition: transform 0.16s ease, box-shadow 0.16s ease, background-color 0.16s ease;
    }

    .iec-hero-actions .btn i {
        font-size: 1.15rem;
    }

    .iec-hero-actions .btn:hover,
    .iec-hero-actions .btn:focus {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(0, 0, 0, 0.28);
    }

    .iec-wa-float {
        position: fixed;
        right: 22px;
        bottom: 22px;
        z-index: 1040;
        width: 54px;
        height: 54px;
        border-radius: 50%;
        background-color: #25D366;
        color: #FFFFFF;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.22);
        transition: transform 0.18s ease, background-color 0.18s ease;
    }

    .iec-wa-float:hover,
    .iec-wa-float:focus {
        background-color: #1EB858;
        color: #FFFFFF;
        transform: translateY(-2px);
    }

    /* Program Card Visual Thumbnail */
    .iec-program-card {
        padding: 0 !important;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .iec-program-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(9, 122, 74, 0.10);
    }

    .iec-program-thumb {
        position: relative;
        width: 100%;
        aspect-ratio: 640 / 300;
        overflow: hidden;
        border-bottom: 1px solid #E4EFE9;
        background-color: #F2F9F5;
    }

    .iec-program-thumb img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
        transition: transform 0.35s ease;
    }

    .iec-program-card:hover .iec-program-thumb img {
        transform: scale(1.03);
    }

    .iec-program-body {
        padding: 20px 22px 22px;
    }

    #jadwal-belajar {
        scroll-margin-top: 84px;
    }

    @media (max-width: 575.98px) {
        .iec-hero-slide {
            min-height: 410px;
        }

        .iec-hero-content {
            padding: 36px 40px;
        }

        #iecHeroCarousel .carousel-control-prev,
        #iecHeroCarousel .carousel-control-next {
            width: 34px !important;
        }

        .iec-hero-actions .btn {
            min-width: 0;
            width: 100%;
            font-size: 0.98rem;
            padding: 0.82rem 1.25rem;
            min-height: 48px;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')
@php
    $waNumber = preg_replace('/[^0-9]/', '', (string) config('iec_payment.office.whatsapp', '6282293259049'));
    $waText = rawurlencode('Halo IEC, saya ingin bertanya mengenai informasi kursus bahasa Inggris.');
    $waUrl = "https://wa.me/{$waNumber}?text={$waText}";
@endphp
<!-- 1. HERO CAROUSEL -->
<section id="iecHeroCarousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
        @foreach(['hero-1.jpg', 'hero-2.jpg', 'hero-3.jpg'] as $idx => $img)
            <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}">
                <div class="iec-hero-slide" style="background-image: url('{{ asset('images/' . $img) }}');">
                    <div class="iec-hero-overlay"></div>
                    <div class="iec-hero-content">
                        <div class="iec-hero-badge">
                            <i class="bi bi-patch-check-fill"></i>
                            <span>LEMBAGA KURSUS TERAKREDITASI DI KOTA PAREPARE</span>
                        </div>
                        <h1 class="fw-bold mb-3" style="font-size: clamp(2rem, 4.5vw, 3.15rem); line-height: 1.15; letter-spacing: -0.02em;">
                            Mulai langkah Anda<br>
                            <span style="color: #4ADE80;">belajar bahasa Inggris.</span>
                        </h1>
                        <p class="mb-4 mx-auto" style="font-size: 1.08rem; color: rgba(255,255,255,0.92); max-width: 600px; line-height: 1.65;">
                            Daftarkan diri Anda, pilih jadwal pembelajaran, dan pantau proses penempatan kelas IEC dalam satu tempat.
                        </p>
                        <div class="iec-hero-actions d-flex flex-wrap justify-content-center align-items-center gap-3">
                            <a href="{{ route('pendaftaran') }}" class="btn btn-iec-amber d-inline-flex align-items-center gap-2">
                                <i class="bi bi-box-arrow-in-right"></i>
                                <span>Daftar / Masuk</span>
                            </a>
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-iec-whatsapp d-inline-flex align-items-center gap-2">
                                <i class="bi bi-whatsapp"></i>
                                <span>Chat WhatsApp</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <button class="carousel-control-prev" type="button" data-bs-target="#iecHeroCarousel" data-bs-slide="prev" style="width: 64px;" aria-label="Slide sebelumnya">
        <span class="iec-carousel-btn"><i class="bi bi-chevron-left" aria-hidden="true"></i></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#iecHeroCarousel" data-bs-slide="next" style="width: 64px;" aria-label="Slide berikutnya">
        <span class="iec-carousel-btn"><i class="bi bi-chevron-right" aria-hidden="true"></i></span>
    </button>
</section>

<!-- 2. FEATURE STRIP & STATS -->
<section class="bg-white py-5 border-bottom" style="border-color: #E7EFEA !important;">
    <div class="container">
        <!-- 4 Highlights -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card h-100 d-flex align-items-start gap-3 p-3">
                    <div class="iec-icon-circle"><i class="bi bi-mortarboard-fill"></i></div>
                    <div>
                        <div class="fw-bold mb-1" style="font-size: 0.9rem;">Pengajar Sarjana</div>
                        <div class="text-iec-muted" style="font-size: 0.78rem; line-height: 1.45;">Lulusan sarjana pendidikan bahasa Inggris berpengalaman</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card h-100 d-flex align-items-start gap-3 p-3">
                    <div class="iec-icon-circle"><i class="bi bi-calendar-check-fill"></i></div>
                    <div>
                        <div class="fw-bold mb-1" style="font-size: 0.9rem;">Jadwal Fleksibel</div>
                        <div class="text-iec-muted" style="font-size: 0.78rem; line-height: 1.45;">Pilihan hari &amp; sesi (Sore A, Sore B, hingga Malam)</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card h-100 d-flex align-items-start gap-3 p-3">
                    <div class="iec-icon-circle"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="fw-bold mb-1" style="font-size: 0.9rem;">Kelompok Kondusif</div>
                        <div class="text-iec-muted" style="font-size: 0.78rem; line-height: 1.45;">Maksimal 13 siswa agar interaksi &amp; perhatian optimal</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card h-100 d-flex align-items-start gap-3 p-3">
                    <div class="iec-icon-circle"><i class="bi bi-graph-up-arrow"></i></div>
                    <div>
                        <div class="fw-bold mb-1" style="font-size: 0.9rem;">Sistem Transparan</div>
                        <div class="text-iec-muted" style="font-size: 0.78rem; line-height: 1.45;">Pantau posisi antrean &amp; evaluasi kelas realtime</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 Big Stats -->
        <div class="row g-3">
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card text-center py-4">
                    <div class="text-iec fw-bold mb-1" style="font-size: 2rem;">1.500+</div>
                    <div class="fw-bold mb-1" style="font-size: 0.88rem;">Siswa &amp; Alumni</div>
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Dipercaya di Kota Parepare</div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card text-center py-4">
                    <div class="text-iec fw-bold mb-1" style="font-size: 2rem;">4</div>
                    <div class="fw-bold mb-1" style="font-size: 0.88rem;">Program Kursus</div>
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Dari usia SD hingga profesional</div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card text-center py-4">
                    <div class="text-iec fw-bold mb-1" style="font-size: 2rem;">8</div>
                    <div class="fw-bold mb-1" style="font-size: 0.88rem;">Jenjang Level</div>
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Kurikulum terstruktur &amp; bertahap</div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card text-center py-4">
                    <div class="text-iec fw-bold mb-1" style="font-size: 2rem;">100%</div>
                    <div class="fw-bold mb-1" style="font-size: 0.88rem;">Komunikatif &amp; Terarah</div>
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Fokus praktik langsung berbicara</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. KEUNGGULAN LEMBAGA -->
<section class="py-5">
    <div class="container">
        <div class="text-center mx-auto mb-4" style="max-width: 600px;">
            <div class="iec-section-kicker">KEUNGGULAN LEMBAGA</div>
            <h2 class="fw-bold mb-2" style="font-size: 1.75rem;">Standar Pelatihan Kursus Terbaik</h2>
            <p class="text-iec-muted mb-0" style="font-size: 0.9rem;">
                Kami tidak hanya mengajarkan teori bahasa Inggris, tetapi membangun kepercayaan diri dan kelancaran Anda dalam berkomunikasi aktif.
            </p>
        </div>

        <div class="row g-3">
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card h-100">
                    <div class="iec-icon-circle mb-3"><i class="bi bi-award"></i></div>
                    <h3 class="fw-bold mb-2" style="font-size: 1rem;">Kurikulum Teruji</h3>
                    <p class="text-iec-muted mb-0" style="font-size: 0.82rem; line-height: 1.6;">
                        Materi disesuaikan dengan jenjang usia dan kebutuhan, dari pengenalan kosakata dasar hingga percakapan lancar.
                    </p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card h-100">
                    <div class="iec-icon-circle mb-3"><i class="bi bi-people"></i></div>
                    <h3 class="fw-bold mb-2" style="font-size: 1rem;">Instruktur Ramah &amp; Sabar</h3>
                    <p class="text-iec-muted mb-0" style="font-size: 0.82rem; line-height: 1.6;">
                        Tenaga pengajar sarjana yang telaten membimbing dari nol sampai siswa berani berbicara tanpa rasa gugup.
                    </p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card h-100">
                    <div class="iec-icon-circle mb-3"><i class="bi bi-building-check"></i></div>
                    <h3 class="fw-bold mb-2" style="font-size: 1rem;">Fasilitas Nyaman</h3>
                    <p class="text-iec-muted mb-0" style="font-size: 0.82rem; line-height: 1.6;">
                        Ruang kelas ber-AC, modul panduan belajar eksklusif, sarana audio-visual, dan suasana belajar interaktif.
                    </p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="iec-card h-100">
                    <div class="iec-icon-circle mb-3"><i class="bi bi-patch-check"></i></div>
                    <h3 class="fw-bold mb-2" style="font-size: 1rem;">Sertifikat Kelulusan</h3>
                    <p class="text-iec-muted mb-0" style="font-size: 0.82rem; line-height: 1.6;">
                        Siswa yang lulus ujian evaluasi setiap level akan memperoleh sertifikat resmi IEC untuk portofolio akademik.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. PILIHAN KELAS & BIAYA IEC -->
<section class="bg-white py-5 border-top border-bottom" style="border-color: #E7EFEA !important;">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="iec-section-kicker">PROGRAM &amp; TARIF KURSUS</div>
                <h2 class="fw-bold mb-1" style="font-size: 1.7rem;">Pilihan Kelas &amp; Biaya IEC</h2>
                <p class="text-iec-muted mb-0" style="font-size: 0.88rem;">Rincian biaya pendaftaran dan biaya kursus bulanan tiap program.</p>
            </div>
            <a href="{{ route('informasi-kelas') }}" class="btn-iec-pill-outline">
                Rincian Lengkap <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        @php
            $programMeta = [
                'Children' => [
                    'target' => 'Usia Sekolah Dasar (SD)',
                    'img' => 'program-children.svg',
                    'alt' => 'Ilustrasi program kursus bahasa Inggris Children IEC Parepare',
                ],
                'Elementary' => [
                    'target' => 'Pelajar SMP, SMA & Umum',
                    'img' => 'program-elementary.svg',
                    'alt' => 'Ilustrasi program kursus bahasa Inggris Elementary IEC Parepare',
                ],
                'Intermediate' => [
                    'target' => 'Mahasiswa & Tingkat Menengah',
                    'img' => 'program-intermediate.svg',
                    'alt' => 'Ilustrasi program kursus bahasa Inggris Intermediate IEC Parepare',
                ],
                'Conversation' => [
                    'target' => 'Fokus Speaking Aktif & Profesional',
                    'img' => 'program-conversation.svg',
                    'alt' => 'Ilustrasi program kursus bahasa Inggris Conversation IEC Parepare',
                ],
            ];
            $programs = collect(config('iec_payment.programs', []))->map(function ($p, $key) use ($programMeta) {
                $meta = $programMeta[$key] ?? ['target' => 'Program IEC', 'img' => 'program-elementary.svg', 'alt' => 'Ilustrasi program IEC'];
                return [
                    'nama' => $p['nama'] . ' 1 & 2',
                    'target' => $meta['target'],
                    'daftar' => 'Rp. ' . number_format((int) $p['biaya_pendaftaran'], 0, ',', '.'),
                    'bulanan' => 'Rp. ' . number_format((int) $p['biaya_kursus'], 0, ',', '.'),
                    'img' => $meta['img'],
                    'alt' => $meta['alt'],
                ];
            })->values()->all();
        @endphp

        <div class="row g-4">
            @foreach($programs as $prog)
                <div class="col-md-6">
                    <div class="iec-card iec-program-card h-100">
                        <div class="iec-program-thumb">
                            <img src="{{ asset('images/' . $prog['img']) }}" alt="{{ $prog['alt'] }}" loading="lazy">
                        </div>
                        <div class="iec-program-body">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <span class="badge rounded-pill" style="background-color: #EBF6F0; color: #097A4A; font-weight: 700; font-size: 0.72rem;">Level 1 &amp; 2</span>
                                <span class="text-iec-muted" style="font-size: 0.76rem; font-weight: 600;">{{ $prog['target'] }}</span>
                            </div>
                            <h3 class="text-iec fw-bold mb-3" style="font-size: 1.18rem;">{{ $prog['nama'] }}</h3>
                            <div class="iec-price-box">
                                <div class="iec-price-row">
                                    <span class="text-iec-muted">Biaya Pendaftaran:</span>
                                    <span class="fw-bold">{{ $prog['daftar'] }}</span>
                                </div>
                                <div class="iec-price-row">
                                    <span class="text-iec-muted">Biaya Kursus:</span>
                                    <span><strong class="text-iec">{{ $prog['bulanan'] }}</strong> <span class="text-iec-muted" style="font-size: 0.76rem;">/Bulan</span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- 5. JADWAL BELAJAR & JAM BELAJAR -->
<section id="jadwal-belajar" class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="iec-section-kicker">WAKTU &amp; SESI BELAJAR</div>
                <h2 class="fw-bold mb-1" style="font-size: 1.7rem;">Jadwal Belajar &amp; Jam Belajar</h2>
                <p class="text-iec-muted mb-0" style="font-size: 0.88rem;">Pilihan hari dan waktu pembelajaran fleksibel di International English Course (IEC).</p>
            </div>
            <a href="{{ route('informasi-kelas') }}" class="btn-iec-pill-outline">
                Lihat informasi kelas <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-4">
            @foreach([
                ['hari' => 'Senin, Rabu, & Jumat', 'sub' => 'Kelompok Hari A (3x pertemuan per minggu)'],
                ['hari' => 'Selasa, Kamis, & Sabtu', 'sub' => 'Kelompok Hari B (3x pertemuan per minggu)'],
            ] as $grp)
                <div class="col-lg-6">
                    <div class="iec-card h-100">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="iec-icon-circle-solid"><i class="bi bi-calendar2-week"></i></div>
                            <div>
                                <div class="fw-bold" style="font-size: 1.05rem;">{{ $grp['hari'] }}</div>
                                <div class="text-iec-muted" style="font-size: 0.8rem;">{{ $grp['sub'] }}</div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2 mb-3">
                            <div class="iec-session-item">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="iec-session-badge">Sesi 1</span>
                                    <span class="fw-semibold">Sore A</span>
                                </div>
                                <span class="text-iec fw-bold"><i class="bi bi-clock me-1"></i>15.00 – 16.30</span>
                            </div>
                            <div class="iec-session-item">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="iec-session-badge">Sesi 2</span>
                                    <span class="fw-semibold">Sore B</span>
                                </div>
                                <span class="text-iec fw-bold"><i class="bi bi-clock me-1"></i>16.30 – 18.00</span>
                            </div>
                            <div class="iec-session-item">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="iec-session-badge">Sesi 3</span>
                                    <span class="fw-semibold">Malam</span>
                                </div>
                                <span class="text-iec fw-bold"><i class="bi bi-clock me-1"></i>19.00 – 20.30</span>
                            </div>
                        </div>

                        <div class="text-iec-muted" style="font-size: 0.78rem;">
                            <i class="bi bi-info-circle me-1"></i>Durasi: 90 menit per pertemuan &bull; Maks. 13 siswa per kelompok
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- 6. CARA MENDAFTAR -->
<section class="bg-white py-5 border-top" style="border-color: #E7EFEA !important;">
    <div class="container">
        <div class="text-center mx-auto mb-4" style="max-width: 520px;">
            <div class="iec-section-kicker">ALUR PENDAFTARAN</div>
            <h2 class="fw-bold mb-2" style="font-size: 1.7rem;">Cara mendaftar</h2>
            <p class="text-iec-muted mb-0" style="font-size: 0.88rem;">Hanya butuh 3 langkah praktis untuk mulai belajar bahasa Inggris di IEC.</p>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="iec-card text-center py-4 h-100">
                    <div class="iec-icon-circle-solid mx-auto mb-3">01</div>
                    <div class="fw-bold mb-2" style="font-size: 1rem;">Isi data diri</div>
                    <p class="text-iec-muted mb-0" style="font-size: 0.84rem;">Lengkapi formulir pendaftaran secara online melalui halaman registrasi.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="iec-card text-center py-4 h-100">
                    <div class="iec-icon-circle-solid mx-auto mb-3">02</div>
                    <div class="fw-bold mb-2" style="font-size: 1rem;">Pilih jadwal</div>
                    <p class="text-iec-muted mb-0" style="font-size: 0.84rem;">Tentukan satu jadwal pilihan yang paling cocok dengan rutinitas Anda.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="iec-card text-center py-4 h-100">
                    <div class="iec-icon-circle-solid mx-auto mb-3">03</div>
                    <div class="fw-bold mb-2" style="font-size: 1rem;">Pantau status</div>
                    <p class="text-iec-muted mb-0" style="font-size: 0.84rem;">Lihat antrean dan penempatan langsung lewat portal akun siswa Anda.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Floating WhatsApp Button -->
<a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="iec-wa-float" aria-label="Chat WhatsApp IEC" title="Chat WhatsApp IEC">
    <i class="bi bi-whatsapp"></i>
</a>
@endsection
