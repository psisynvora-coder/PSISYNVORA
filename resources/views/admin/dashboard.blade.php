@extends('layouts.dashboard')

@section('title', 'Dashboard Admin — International English Course')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@push('styles')
<style>
    .adm-wrap {
        width: 100%;
        max-width: 1220px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    /* A. HEADER BANNER ADMIN + ILUSTRASI LONDON */
    .adm-hero {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background: linear-gradient(112deg, #F6FBF8 0%, #EDF8F1 56%, #E2F3E8 100%);
        border: 1px solid #DCECE2;
        padding: 1.35rem 1.7rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
    }

    .adm-hero-text {
        position: relative;
        z-index: 2;
        border-left: 4px solid #097A4A;
        padding-left: 1rem;
        min-width: 0;
    }

    .adm-hero-title {
        font-size: clamp(1.35rem, 1.7vw + 0.88rem, 1.82rem);
        font-weight: 800;
        color: #132A3A;
        letter-spacing: -0.02em;
        line-height: 1.2;
        margin: 0 0 0.25rem 0;
    }

    .adm-hero-greet {
        font-size: clamp(0.95rem, 0.4vw + 0.85rem, 1.1rem);
        font-weight: 700;
        color: #097A4A;
        margin: 0 0 0.22rem 0;
    }

    .adm-hero-sub {
        font-size: clamp(0.84rem, 0.2vw + 0.8rem, 0.92rem);
        color: #4A5E54;
        margin: 0;
        line-height: 1.45;
    }

    .adm-hero-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 340px;
        max-width: 40%;
        margin: -1.35rem -1.7rem -1.35rem 0;
        align-self: stretch;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .adm-hero-art svg {
        width: 100%;
        height: 100%;
        min-height: 112px;
        display: block;
    }

    /* B. EMPAT KARTU STATISTIK PASTEL */
    .adm-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
    }

    .adm-stat-card {
        display: flex;
        align-items: center;
        gap: 0.9rem;
        padding: 1.15rem 1.25rem;
        border-radius: 16px;
        text-decoration: none;
        border: 1px solid transparent;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
        min-width: 0;
    }

    .adm-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(19, 42, 31, 0.06);
    }

    .adm-stat-card--green { background: #EDF9F1; border-color: #D6EFE0; }
    .adm-stat-card--cream { background: #FDF6E4; border-color: #F4E2B8; }
    .adm-stat-card--blue  { background: #EDF4FE; border-color: #D5E4FB; }
    .adm-stat-card--mint  { background: #ECF8F2; border-color: #D3ECE0; }

    .adm-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }

    .adm-stat-card--green .adm-stat-icon,
    .adm-stat-card--mint .adm-stat-icon  { background: rgba(9, 122, 74, 0.12); color: #097A4A; }
    .adm-stat-card--cream .adm-stat-icon { background: rgba(217, 119, 6, 0.14); color: #B45309; }
    .adm-stat-card--blue .adm-stat-icon  { background: rgba(37, 99, 235, 0.12); color: #1D4ED8; }

    .adm-stat-label {
        font-size: 0.82rem;
        font-weight: 700;
        color: #374F43;
        line-height: 1.28;
        margin-bottom: 0.25rem;
    }

    .adm-stat-bottom {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.45rem;
    }

    .adm-stat-num {
        font-size: 1.65rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.1;
    }

    .adm-stat-delta {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.15rem 0.5rem;
        border-radius: 999px;
        background: #D6F3E1;
        color: #085A34;
    }

    /* GRID 2 KOLOM TENGAH & BAWAH */
    .adm-row-mid {
        display: grid;
        grid-template-columns: minmax(0, 1.22fr) minmax(0, 1fr);
        gap: 1.15rem;
        align-items: stretch;
    }

    .adm-row-bot {
        display: grid;
        grid-template-columns: minmax(0, 1.32fr) minmax(0, 1fr);
        gap: 1.15rem;
        align-items: stretch;
    }

    .adm-card {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 18px;
        padding: 1.35rem 1.5rem;
        box-shadow: 0 4px 14px rgba(19, 42, 31, 0.035);
        display: flex;
        flex-direction: column;
    }

    .adm-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 1rem;
    }

    .adm-card-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 1.04rem;
        font-weight: 800;
        color: #132A3A;
        margin: 0;
    }

    .adm-card-title i {
        color: #097A4A;
        font-size: 1.12rem;
    }

    .adm-link {
        font-size: 0.82rem;
        font-weight: 700;
        color: #097A4A;
        text-decoration: none;
    }

    .adm-link:hover {
        color: #064E3B;
        text-decoration: underline;
    }

    /* C. PEKERJAAN HARI INI */
    .adm-task-badge {
        font-size: 0.74rem;
        font-weight: 700;
        padding: 0.22rem 0.68rem;
        border-radius: 999px;
        background: #FEE2E2;
        color: #B91C1C;
    }

    .adm-task-stack {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        flex: 1;
        justify-content: center;
    }

    .adm-task-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
        padding: 0.95rem 1.05rem;
        border-radius: 14px;
        border: 1px solid #E6F0EA;
        background: #FAFDFB;
    }

    .adm-task-info {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        min-width: 0;
    }

    .adm-task-icon {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        background: #E8F6EE;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .adm-task-name {
        font-size: 0.93rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.25;
    }

    .adm-task-desc {
        font-size: 0.8rem;
        color: #55665D;
        margin-top: 2px;
    }

    .adm-task-right {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-shrink: 0;
    }

    .adm-count-circle {
        min-width: 30px;
        height: 26px;
        padding: 0 8px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .adm-count-circle--amber { background: #FEF3C7; color: #92400E; }
    .adm-count-circle--blue  { background: #DBEAFE; color: #1E40AF; }

    /* D. KONDISI KELAS + DONUT PROGRESS */
    .adm-class-body {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.15rem;
        flex: 1;
    }

    .adm-class-list {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        gap: 0.7rem;
        min-width: 0;
    }

    .adm-class-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 0.55rem 0.8rem;
        border-radius: 10px;
        background: #F8FBF9;
        border: 1px solid #EAF2ED;
        font-size: 0.87rem;
        font-weight: 600;
        color: #1F352B;
    }

    .adm-dot {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        display: inline-block;
        flex-shrink: 0;
    }

    .adm-dot--green  { background: #16A34A; }
    .adm-dot--amber  { background: #F59E0B; }
    .adm-dot--gray   { background: #94A3B8; }

    .adm-donut-wrap {
        width: 118px;
        height: 118px;
        position: relative;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .adm-donut-center {
        position: absolute;
        text-align: center;
        line-height: 1.15;
    }

    .adm-donut-pct {
        font-size: 1.32rem;
        font-weight: 800;
        color: #132A3A;
    }

    .adm-donut-sub {
        font-size: 0.68rem;
        font-weight: 600;
        color: #5C6B63;
    }

    .adm-cap-bar-wrap {
        margin-top: 0.85rem;
        padding-top: 0.75rem;
        border-top: 1px solid #ECF3EE;
    }

    .adm-cap-bar-track {
        height: 8px;
        border-radius: 999px;
        background: #E6F2EB;
        overflow: hidden;
        margin-top: 6px;
    }

    .adm-cap-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #16A34A, #097A4A);
    }

    /* E. TABEL PENDAFTARAN TERBARU */
    .adm-avatar {
        width: 28px;
        height: 28px;
        border-radius: 999px;
        background: #EDF8F1;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        flex-shrink: 0;
    }

    /* F. GRAFIK PENDAFTARAN */
    .adm-chart-box {
        position: relative;
        height: 230px;
        width: 100%;
        flex: 1;
    }

    /* RESPONSIVE */
    @media (max-width: 1199.98px) {
        .adm-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .adm-row-mid,
        .adm-row-bot {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767.98px) {
        .adm-hero {
            padding: 1.15rem 1.15rem;
        }

        .adm-hero-art {
            display: none;
        }

        .adm-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .adm-stat-card {
            padding: 0.95rem 0.9rem;
            gap: 0.65rem;
        }

        .adm-stat-icon {
            width: 38px;
            height: 38px;
            font-size: 1.1rem;
        }

        .adm-stat-num {
            font-size: 1.35rem;
        }

        .adm-card {
            padding: 1.15rem 1.1rem;
        }

        .adm-task-item {
            flex-direction: column;
            align-items: flex-start;
        }

        .adm-task-right {
            width: 100%;
            justify-content: space-between;
        }

        .adm-class-body {
            flex-direction: column;
            align-items: stretch;
        }

        .adm-donut-wrap {
            margin: 0.25rem auto 0;
        }
    }
</style>
@endpush

@section('content')
    @php
        $totalTindakanHariIni = ((int) $menungguVerifikasiCount > 0 ? 1 : 0) + ((int) $menungguProsesPenempatanCount > 0 ? 1 : 0);
        $hasAnyTask = ((int) $menungguVerifikasiCount + (int) $menungguProsesPenempatanCount + (int) $siapSawCount + (int) $siapPenempatanCount) > 0;
        $donutDash = 2 * pi() * 46;
        $donutOffset = $donutDash * (1 - (max(0, min(100, (int) $keterisianKelasPersen)) / 100));
    @endphp

    <div class="adm-wrap">
        <!-- A. HEADER DASHBOARD ADMIN -->
        <section class="adm-hero" aria-label="Header Dashboard Admin">
            <div class="adm-hero-text">
                <h1 class="adm-hero-title">Dashboard Admin</h1>
                <p class="adm-hero-greet">Selamat datang, {{ Auth::user()->name ?? 'Admin IEC' }} 👋</p>
                <p class="adm-hero-sub">Pantau pendaftaran, verifikasi pembayaran, keputusan Owner, dan kondisi kelas IEC.</p>
            </div>
            <div class="adm-hero-art" aria-hidden="true">
                <svg viewBox="0 0 360 120" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <path d="M12 120C72 86 152 80 232 98C288 110 330 92 360 76V120H12Z" fill="#097A4A" opacity="0.16"/>
                    <path d="M118 120V82H134V72L139 62L144 72V82H166V120H118Z" fill="#7AC79A" opacity="0.55"/>
                    <path d="M236 120V38L244 20L250 6L256 20L264 38V120H236Z" fill="#6BBF8E" opacity="0.8"/>
                    <rect x="240" y="44" width="20" height="20" rx="2" fill="#06523A" opacity="0.6"/>
                    <circle cx="250" cy="54" r="6.5" fill="#FEF3C7"/>
                    <g transform="translate(174, 74)">
                        <rect x="0" y="6" width="52" height="30" rx="6" fill="#DC2626"/>
                        <rect x="5" y="10" width="11" height="8" rx="2" fill="#FEE2E2"/>
                        <rect x="19" y="10" width="11" height="8" rx="2" fill="#FEE2E2"/>
                        <rect x="33" y="10" width="13" height="8" rx="2" fill="#FEE2E2"/>
                        <circle cx="12" cy="37" r="4.5" fill="#1E293B"/>
                        <circle cx="40" cy="37" r="4.5" fill="#1E293B"/>
                    </g>
                    <line x1="296" y1="100" x2="306" y2="30" stroke="#475569" stroke-width="2.4" stroke-linecap="round"/>
                    <g transform="translate(306, 32) rotate(8)">
                        <rect x="0" y="0" width="42" height="26" rx="3" fill="#1E3A8A"/>
                        <path d="M0 0L42 26M42 0L0 26" stroke="#FFFFFF" stroke-width="4.5"/>
                        <path d="M0 0L42 26M42 0L0 26" stroke="#DC2626" stroke-width="1.8"/>
                        <path d="M21 0V26M0 13H42" stroke="#FFFFFF" stroke-width="7"/>
                        <path d="M21 0V26M0 13H42" stroke="#DC2626" stroke-width="3.6"/>
                    </g>
                </svg>
            </div>
        </section>

        @include('partials.flash-alerts')

        <!-- B. EMPAT KARTU STATISTIK -->
        <section class="adm-stats-grid" aria-label="Statistik Utama Admin">
            <a href="{{ route('admin.calon-siswa') }}" class="adm-stat-card adm-stat-card--green">
                <div class="adm-stat-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                <div class="min-w-0">
                    <div class="adm-stat-label">Calon Siswa Baru</div>
                    <div class="adm-stat-bottom">
                        <span class="adm-stat-num">{{ $calonSiswaCount }}</span>
                        @if(!empty($calonSiswaHariIniCount) && $calonSiswaHariIniCount > 0)
                            <span class="adm-stat-delta">+{{ $calonSiswaHariIniCount }} hari ini</span>
                        @endif
                    </div>
                </div>
            </a>

            <a href="{{ route('admin.verifikasi-pembayaran') }}" class="adm-stat-card adm-stat-card--cream">
                <div class="adm-stat-icon" aria-hidden="true"><i class="bi bi-credit-card"></i></div>
                <div class="min-w-0">
                    <div class="adm-stat-label">Pembayaran Perlu Diperiksa</div>
                    <div class="adm-stat-bottom">
                        <span class="adm-stat-num">{{ $menungguVerifikasiCount }}</span>
                    </div>
                </div>
            </a>

            <a href="{{ route('admin.calon-siswa', ['status' => 'Menunggu Penempatan Owner']) }}" class="adm-stat-card adm-stat-card--blue">
                <div class="adm-stat-icon" aria-hidden="true"><i class="bi bi-person-check"></i></div>
                <div class="min-w-0">
                    <div class="adm-stat-label">Menunggu Keputusan Owner</div>
                    <div class="adm-stat-bottom">
                        <span class="adm-stat-num">{{ $menungguProsesPenempatanCount }}</span>
                    </div>
                </div>
            </a>

            <a href="{{ route('admin.data-kelas') }}" class="adm-stat-card adm-stat-card--mint">
                <div class="adm-stat-icon" aria-hidden="true"><i class="bi bi-layers"></i></div>
                <div class="min-w-0">
                    <div class="adm-stat-label">Kelas Aktif</div>
                    <div class="adm-stat-bottom">
                        <span class="adm-stat-num">{{ $kelompokKelasAktifCount }}</span>
                    </div>
                </div>
            </a>
        </section>

        <!-- C. PEKERJAAN HARI INI & D. KONDISI KELAS -->
        <div class="adm-row-mid">
            <!-- Pekerjaan Hari Ini -->
            <section class="adm-card" aria-label="Pekerjaan Hari Ini">
                <div class="adm-card-head">
                    <div class="d-flex align-items-center gap-2">
                        <h2 class="adm-card-title">
                            <i class="bi bi-clipboard-check" aria-hidden="true"></i>
                            <span>Pekerjaan Hari Ini</span>
                        </h2>
                        @if($totalTindakanHariIni > 0)
                            <span class="adm-task-badge">{{ $totalTindakanHariIni }} Tindakan</span>
                        @endif
                    </div>
                </div>

                @if(!$hasAnyTask)
                    <div class="p-3 rounded-3 text-center" style="background: #F4FAF6; border: 1px solid #D6EADF; color: #244032; font-size: 0.9rem;">
                        <i class="bi bi-check-circle-fill text-iec me-1" aria-hidden="true"></i>
                        <strong>Tidak ada tugas saat ini.</strong> Semua pemeriksaan pembayaran dan antrean harian sudah tertangani.
                    </div>
                @else
                    <div class="adm-task-stack">
                        <div class="adm-task-item">
                            <div class="adm-task-info">
                                <div class="adm-task-icon" aria-hidden="true"><i class="bi bi-credit-card-2-front"></i></div>
                                <div class="min-w-0">
                                    <div class="adm-task-name">Verifikasi Pembayaran</div>
                                    <div class="adm-task-desc">Bukti pembayaran baru yang perlu diperiksa Admin.</div>
                                </div>
                            </div>
                            <div class="adm-task-right">
                                <span class="adm-count-circle adm-count-circle--amber">{{ $menungguVerifikasiCount }}</span>
                                <a href="{{ route('admin.verifikasi-pembayaran') }}" class="btn btn-sm btn-iec-outline rounded-pill px-3 fw-semibold">
                                    Periksa Pembayaran <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>

                        <div class="adm-task-item">
                            <div class="adm-task-info">
                                <div class="adm-task-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                                <div class="min-w-0">
                                    <div class="adm-task-name">Menunggu Keputusan Owner</div>
                                    <div class="adm-task-desc">Calon siswa yang membutuhkan keputusan penempatan Owner.</div>
                                </div>
                            </div>
                            <div class="adm-task-right">
                                <span class="adm-count-circle adm-count-circle--blue">{{ $menungguProsesPenempatanCount }}</span>
                                <a href="{{ route('admin.calon-siswa', ['status' => 'Menunggu Penempatan Owner']) }}" class="btn btn-sm btn-iec-outline rounded-pill px-3 fw-semibold">
                                    Lihat Daftar <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </section>

            <!-- Kondisi Kelas -->
            <section class="adm-card" aria-label="Kondisi Kelas">
                <div class="adm-card-head">
                    <h2 class="adm-card-title">
                        <i class="bi bi-layers" aria-hidden="true"></i>
                        <span>Kondisi Kelas</span>
                    </h2>
                    <a href="{{ route('admin.data-kelas') }}" class="adm-link">Lihat Semua &rarr;</a>
                </div>

                <div class="adm-class-body">
                    <div class="adm-class-list">
                        <div class="adm-class-row">
                            <span class="d-inline-flex align-items-center gap-2"><span class="adm-dot adm-dot--green"></span>Kelas Aktif</span>
                            <span class="fw-bold text-dark">{{ $kelompokKelasAktifCount }}</span>
                        </div>
                        <div class="adm-class-row">
                            <span class="d-inline-flex align-items-center gap-2"><span class="adm-dot adm-dot--amber"></span>Mendekati Penuh (&ge; 10 siswa)</span>
                            <span class="fw-bold text-dark">{{ $kelasMendekatiPenuhCount }}</span>
                        </div>
                        <div class="adm-class-row">
                            <span class="d-inline-flex align-items-center gap-2"><span class="adm-dot adm-dot--gray"></span>Belum Memiliki Jadwal</span>
                            <span class="fw-bold text-dark">{{ $kelasBelumJadwalCount }}</span>
                        </div>
                    </div>

                    <div class="adm-donut-wrap" aria-label="Keterisian kelas {{ $keterisianKelasPersen }} persen">
                        <svg viewBox="0 0 112 112" width="112" height="112">
                            <circle cx="56" cy="56" r="46" fill="none" stroke="#E6F2EB" stroke-width="11"/>
                            <circle
                                cx="56"
                                cy="56"
                                r="46"
                                fill="none"
                                stroke="#097A4A"
                                stroke-width="11"
                                stroke-linecap="round"
                                stroke-dasharray="{{ round($donutDash, 2) }}"
                                stroke-dashoffset="{{ round($donutOffset, 2) }}"
                                transform="rotate(-90 56 56)"
                            />
                        </svg>
                        <div class="adm-donut-center">
                            <div class="adm-donut-pct">{{ $keterisianKelasPersen }}%</div>
                            <div class="adm-donut-sub">Keterisian<br>Kelas</div>
                        </div>
                    </div>
                </div>

                <div class="adm-cap-bar-wrap">
                    <div class="d-flex justify-content-between align-items-center small text-iec-muted">
                        <span>Kapasitas maks. 13 siswa/kelas (tutup otomatis &ge; 2 bulan)</span>
                        <strong class="text-dark">{{ $totalSiswaDiKelasAktif }}/{{ $totalKapasitasKelasAktif }}</strong>
                    </div>
                    <div class="adm-cap-bar-track">
                        <div class="adm-cap-bar-fill" style="width: {{ $keterisianKelasPersen }}%;"></div>
                    </div>
                </div>
            </section>
        </div>

        <!-- E. PENDAFTARAN TERBARU & F. GRAFIK PERKEMBANGAN PENDAFTARAN -->
        <div class="adm-row-bot">
            <!-- Pendaftaran Terbaru -->
            <section class="adm-card" aria-label="Pendaftaran Terbaru">
                <div class="adm-card-head">
                    <h2 class="adm-card-title">
                        <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                        <span>Pendaftaran Terbaru</span>
                    </h2>
                    <a href="{{ route('admin.calon-siswa') }}" class="adm-link">Lihat Semua &rarr;</a>
                </div>

                @if($pendaftaranTerbaru->isEmpty())
                    <div class="iec-empty-state py-4">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        <p class="mb-0">Belum ada pendaftaran calon siswa.</p>
                    </div>
                @else
                    <div class="iec-table-wrap">
                        <table class="iec-table">
                            <thead>
                                <tr>
                                    <th>Nama Calon Siswa</th>
                                    <th>Kelas &amp; Level</th>
                                    <th>Jadwal</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendaftaranTerbaru as $p)
                                    @php
                                        $namaCalon = $p->siswa ? $p->siswa->nama : '-';
                                        $lvlObj = $p->level ?: ($p->kelas ? $p->kelas->level : null);
                                        $kelasLevelText = $lvlObj ? trim($lvlObj->jenis_kelas . ' ' . $lvlObj->nama_level) : 'Belum ditentukan';
                                        $jdwObj = ($p->kelas && $p->kelas->jadwal) ? $p->kelas->jadwal : $p->jadwal;
                                        $jadwalText = $jdwObj ? $jdwObj->deskripsi : '-';
                                        $statusLabel = $p->status ?: 'Menunggu Penempatan';
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="adm-avatar" aria-hidden="true"><i class="bi bi-person"></i></span>
                                                <span class="fw-semibold">{{ $namaCalon }}</span>
                                            </div>
                                        </td>
                                        <td>{{ $kelasLevelText }}</td>
                                        <td class="small">{{ $jadwalText }}</td>
                                        <td>@include('partials.status-badge', ['status' => $statusLabel, 'size' => 'sm'])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <!-- Grafik Perkembangan Pendaftaran -->
            <section class="adm-card" aria-label="Perkembangan Pendaftaran">
                <div class="adm-card-head">
                    <h2 class="adm-card-title">
                        <i class="bi bi-bar-chart-fill" aria-hidden="true"></i>
                        <span>Perkembangan Pendaftaran</span>
                    </h2>
                    <select id="admChartPeriod" class="form-select form-select-sm iec-select" style="width: auto; font-size: 0.8rem;" aria-label="Pilih periode grafik">
                        <option value="7days" selected>7 Hari Terakhir</option>
                        <option value="monthly">6 Bulan Terakhir</option>
                    </select>
                </div>

                <div class="adm-chart-box">
                    <canvas id="admRegistrationChart" aria-label="Grafik perkembangan pendaftaran"></canvas>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const canvas = document.getElementById('admRegistrationChart');
        const periodSelect = document.getElementById('admChartPeriod');
        if (!canvas || typeof Chart === 'undefined') return;

        const datasetsByPeriod = {
            '7days': {
                labels: @json($chart7DaysLabels),
                values: @json($chart7DaysValues)
            },
            'monthly': {
                labels: @json($chartMonthlyLabels),
                values: @json($chartMonthlyValues)
            }
        };

        function buildColors(len) {
            return Array.from({ length: len }, (_, idx) => idx === len - 1 ? '#097A4A' : '#86DCA9');
        }

        const initial = datasetsByPeriod['7days'];
        const chart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: initial.labels,
                datasets: [{
                    label: 'Pendaftaran',
                    data: initial.values,
                    backgroundColor: buildColors(initial.values.length),
                    borderRadius: 8,
                    maxBarThickness: 34
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.parsed.y + ' pendaftar'
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#52635A', font: { size: 11, weight: '600' } }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, precision: 0, color: '#64748B', font: { size: 11 } },
                        grid: { color: '#EEF4F0' }
                    }
                }
            }
        });

        if (periodSelect) {
            periodSelect.addEventListener('change', function () {
                const chosen = datasetsByPeriod[this.value] || datasetsByPeriod['7days'];
                chart.data.labels = chosen.labels;
                chart.data.datasets[0].data = chosen.values;
                chart.data.datasets[0].backgroundColor = buildColors(chosen.values.length);
                chart.update();
            });
        }
    })();
</script>
@endpush
