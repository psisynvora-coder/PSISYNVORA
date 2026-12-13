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
        max-width: 100%;
        margin: 0;
        padding-top: 0.2rem;
        display: flex;
        flex-direction: column;
        gap: 1.2rem;
    }

    /* A. HEADER BANNER ADMIN + ILUSTRASI LONDON, BUS MERAH & BENDERA INGGRIS */
    .adm-hero {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background: linear-gradient(115deg, #F3FBF7 0%, #ECFAF2 52%, #E6F6EF 100%);
        border: 1px solid #D5ECE0;
        padding: 1.45rem 1.85rem;
        min-height: 126px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        box-shadow: 0 6px 20px rgba(13, 110, 78, 0.045);
    }

    .adm-hero-text {
        position: relative;
        z-index: 2;
        border-left: 4.5px solid #0D6E4E;
        padding-left: 1.1rem;
        min-width: 0;
    }

    .adm-hero-title {
        font-size: clamp(1.42rem, 1.7vw + 0.9rem, 1.88rem);
        font-weight: 800;
        color: #132A3A;
        letter-spacing: -0.02em;
        line-height: 1.18;
        margin: 0 0 0.28rem 0;
    }

    .adm-hero-greet {
        font-size: clamp(0.96rem, 0.35vw + 0.86rem, 1.08rem);
        font-weight: 700;
        color: #0D9468;
        margin: 0 0 0.24rem 0;
    }

    .adm-hero-sub {
        font-size: clamp(0.84rem, 0.2vw + 0.8rem, 0.92rem);
        color: #4A5E54;
        margin: 0;
        line-height: 1.48;
    }

    .adm-hero-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 350px;
        max-width: 42%;
        margin: -1.45rem -1.85rem -1.45rem 0;
        align-self: stretch;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .adm-hero-art svg {
        width: 100%;
        height: 100%;
        min-height: 118px;
        display: block;
    }

    /* B. EMPAT KARTU RINGKASAN STATISTIK (KPI CARDS PASTEL) */
    .adm-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
    }

    .adm-stat-card {
        display: flex;
        align-items: center;
        gap: 0.95rem;
        padding: 1.15rem 1.25rem;
        border-radius: 16px;
        text-decoration: none;
        border: 1px solid transparent;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        min-width: 0;
    }

    .adm-stat-card:hover,
    .adm-stat-card:focus-visible {
        transform: translateY(-3px);
        box-shadow: 0 10px 22px rgba(19, 42, 31, 0.065);
    }

    .adm-stat-card--green {
        background: linear-gradient(135deg, #ECFAF2 0%, #E4F7EC 100%);
        border-color: #CEEEDD;
    }

    .adm-stat-card--cream {
        background: linear-gradient(135deg, #FFF9EB 0%, #FDF2D6 100%);
        border-color: #F4DFAF;
    }

    .adm-stat-card--blue {
        background: linear-gradient(135deg, #EFF5FF 0%, #E6EFFD 100%);
        border-color: #D0E1FB;
    }

    .adm-stat-card--mint {
        background: linear-gradient(135deg, #EAF8F3 0%, #E1F4ED 100%);
        border-color: #CBE8DE;
    }

    .adm-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.32rem;
        flex-shrink: 0;
    }

    .adm-stat-card--green .adm-stat-icon { background: rgba(13, 148, 104, 0.13); color: #0D9468; }
    .adm-stat-card--cream .adm-stat-icon { background: rgba(217, 119, 6, 0.15); color: #C2610C; }
    .adm-stat-card--blue .adm-stat-icon  { background: rgba(37, 99, 235, 0.13); color: #2563EB; }
    .adm-stat-card--mint .adm-stat-icon  { background: rgba(13, 122, 95, 0.13); color: #0D7A5F; }

    .adm-stat-label {
        font-size: 0.81rem;
        font-weight: 700;
        color: #334A3F;
        line-height: 1.28;
        margin-bottom: 0.25rem;
    }

    .adm-stat-bottom {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.48rem;
    }

    .adm-stat-num {
        font-size: 1.72rem;
        font-weight: 800;
        color: #112433;
        line-height: 1.08;
        letter-spacing: -0.02em;
    }

    .adm-stat-delta {
        font-size: 0.71rem;
        font-weight: 700;
        padding: 0.16rem 0.54rem;
        border-radius: 999px;
        background: #CFF3DF;
        color: #065F46;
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
        border: 1px solid #E2ECE6;
        border-radius: 18px;
        padding: 1.38rem 1.55rem;
        box-shadow: 0 6px 20px rgba(19, 42, 31, 0.038);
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
        color: #0D9468;
        font-size: 1.12rem;
    }

    .adm-link {
        font-size: 0.81rem;
        font-weight: 700;
        color: #0D9468;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .adm-link:hover {
        color: #065F46;
        text-decoration: underline;
    }

    /* C. PEKERJAAN HARI INI */
    .adm-task-badge {
        font-size: 0.73rem;
        font-weight: 700;
        padding: 0.22rem 0.68rem;
        border-radius: 999px;
        background: #FEE2E2;
        color: #B91C1C;
    }

    .adm-task-stack {
        display: flex;
        flex-direction: column;
        gap: 0.78rem;
        flex: 1;
        justify-content: center;
    }

    .adm-task-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
        padding: 1rem 1.1rem;
        border-radius: 14px;
        border: 1px solid #E5EFE9;
        background: #FBFDFC;
        transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .adm-task-item:hover {
        border-color: #CBE4D6;
        box-shadow: 0 4px 12px rgba(13, 110, 78, 0.045);
    }

    .adm-task-info {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        min-width: 0;
    }

    .adm-task-icon {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        background: #E7F6EE;
        color: #0D9468;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.12rem;
        flex-shrink: 0;
    }

    .adm-task-name {
        font-size: 0.93rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.26;
    }

    .adm-task-desc {
        font-size: 0.79rem;
        color: #55665D;
        margin-top: 2px;
        line-height: 1.4;
    }

    .adm-task-right {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-shrink: 0;
    }

    .adm-count-circle {
        min-width: 28px;
        height: 26px;
        padding: 0 8px;
        border-radius: 999px;
        font-size: 0.79rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .adm-count-circle--amber { background: #FEF0C7; color: #92400E; }
    .adm-count-circle--blue  { background: #DBEAFE; color: #1D4ED8; }

    .adm-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.42rem 0.98rem;
        border-radius: 999px;
        background: #FFFFFF;
        border: 1px solid #C5DCD0;
        color: #0D6E4E;
        font-size: 0.81rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.16s ease, border-color 0.16s ease, color 0.16s ease;
    }

    .adm-pill-btn:hover,
    .adm-pill-btn:focus-visible {
        background: #ECF9F2;
        border-color: #0D9468;
        color: #065F46;
    }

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
        gap: 0.68rem;
        min-width: 0;
    }

    .adm-class-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 0.58rem 0.85rem;
        border-radius: 10px;
        background: #F6FAF8;
        border: 1px solid #E7F0EB;
        font-size: 0.85rem;
        font-weight: 600;
        color: #1E352B;
    }

    .adm-dot {
        width: 9px;
        height: 9px;
        border-radius: 999px;
        display: inline-block;
        flex-shrink: 0;
    }

    .adm-dot--green  { background: #10B981; }
    .adm-dot--amber  { background: #F59E0B; }
    .adm-dot--gray   { background: #94A3B8; }

    .adm-donut-wrap {
        width: 116px;
        height: 116px;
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
        font-size: 1.3rem;
        font-weight: 800;
        color: #132A3A;
    }

    .adm-donut-sub {
        font-size: 0.67rem;
        font-weight: 600;
        color: #5C6B63;
        margin-top: 2px;
    }

    .adm-cap-bar-wrap {
        margin-top: 0.9rem;
        padding-top: 0.78rem;
        border-top: 1px solid #ECF3EE;
    }

    .adm-cap-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        font-size: 0.77rem;
        color: #55665D;
    }

    .adm-cap-bar-track {
        height: 7px;
        border-radius: 999px;
        background: #E6F1EC;
        overflow: hidden;
        margin-top: 7px;
    }

    .adm-cap-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #10B981, #0D6E4E);
    }

    /* E. TABEL PENDAFTARAN TERBARU */
    .adm-recent-table thead th {
        background-color: #E7F6EE !important;
        color: #155E3F !important;
        font-size: 0.8rem;
        font-weight: 700;
        padding: 10px 14px;
    }

    .adm-recent-table thead th:first-child {
        border-radius: 10px 0 0 10px;
    }

    .adm-recent-table thead th:last-child {
        border-radius: 0 10px 10px 0;
    }

    .adm-recent-table tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid #EFF5F1;
        font-size: 0.85rem;
    }

    .adm-recent-table .iec-status-badge {
        border-radius: 999px !important;
        padding: 0.28rem 0.72rem !important;
        font-weight: 700 !important;
        font-size: 0.74rem !important;
    }

    .adm-recent-table .iec-status-badge--yellow {
        background-color: #FEF3C7 !important;
        border: 1px solid #F7DA94 !important;
        color: #854D0E !important;
    }

    .adm-avatar {
        width: 30px;
        height: 30px;
        border-radius: 999px;
        background: #E8F7EF;
        border: 1px solid #D3EDE0;
        color: #0D9468;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.84rem;
        flex-shrink: 0;
    }

    /* F. GRAFIK PERKEMBANGAN PENDAFTARAN */
    .adm-period-select {
        border-radius: 10px !important;
        border: 1px solid #D4E3DA !important;
        padding: 0.35rem 2rem 0.35rem 0.75rem !important;
        font-size: 0.79rem !important;
        font-weight: 600 !important;
        color: #263C31 !important;
        background-color: #FFFFFF !important;
    }

    .adm-chart-box {
        position: relative;
        height: 245px;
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
        <!-- A. HEADER BANNER DASHBOARD ADMIN -->
        <section class="adm-hero" aria-label="Header Dashboard Admin">
            <div class="adm-hero-text">
                <h1 class="adm-hero-title">Dashboard Admin</h1>
                <p class="adm-hero-greet">Selamat datang, {{ Auth::user()->name ?? 'Admin IEC' }} 👋</p>
                <p class="adm-hero-sub">Pantau pendaftaran, verifikasi pembayaran, keputusan Owner, dan kondisi kelas IEC.</p>
            </div>
            <div class="adm-hero-art" aria-hidden="true">
                <svg viewBox="0 0 368 124" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <!-- Bukit hijau lembut di latar bawah -->
                    <path d="M18 124C78 92 158 84 236 102C292 114 334 96 368 80V124H18Z" fill="#0D9468" opacity="0.14"/>
                    <path d="M84 124C144 102 224 98 368 112V124H84Z" fill="#0D6E4E" opacity="0.1"/>

                    <!-- Siluet Gedung London Kiri -->
                    <path d="M116 124V84H132V74L138 62L144 74V84H164V124H116Z" fill="#8CD4AA" opacity="0.62"/>
                    <rect x="124" y="92" width="6" height="8" rx="1" fill="#E6F6EF" opacity="0.8"/>
                    <rect x="135" y="92" width="6" height="8" rx="1" fill="#E6F6EF" opacity="0.8"/>
                    <rect x="146" y="92" width="6" height="8" rx="1" fill="#E6F6EF" opacity="0.8"/>

                    <!-- Menara Jam Big Ben -->
                    <path d="M236 124V40L244 22L250 7L256 22L264 40V124H236Z" fill="#6EC393" opacity="0.88"/>
                    <rect x="234" y="42" width="32" height="24" rx="2.5" fill="#52AE7C"/>
                    <rect x="240" y="46" width="20" height="16" rx="2" fill="#064E3B" opacity="0.68"/>
                    <circle cx="250" cy="54" r="6.2" fill="#FEF3C7"/>
                    <line x1="250" y1="54" x2="250" y2="50.2" stroke="#064E3B" stroke-width="1.3" stroke-linecap="round"/>
                    <line x1="250" y1="54" x2="253" y2="55.5" stroke="#064E3B" stroke-width="1.3" stroke-linecap="round"/>
                    <line x1="243" y1="74" x2="243" y2="114" stroke="#E6F6EF" stroke-width="1.6" opacity="0.55"/>
                    <line x1="250" y1="74" x2="250" y2="114" stroke="#E6F6EF" stroke-width="1.6" opacity="0.55"/>
                    <line x1="257" y1="74" x2="257" y2="114" stroke="#E6F6EF" stroke-width="1.6" opacity="0.55"/>

                    <!-- Bus Merah Tingkat London -->
                    <g transform="translate(170, 77)">
                        <rect x="0" y="5" width="54" height="31" rx="6.5" fill="#DC2626"/>
                        <line x1="2" y1="21" x2="52" y2="21" stroke="#FCA5A5" stroke-width="1.2"/>
                        <rect x="5" y="9" width="10" height="8" rx="2" fill="#FEE2E2"/>
                        <rect x="18" y="9" width="10" height="8" rx="2" fill="#FEE2E2"/>
                        <rect x="31" y="9" width="10" height="8" rx="2" fill="#FEE2E2"/>
                        <rect x="44" y="9" width="6" height="8" rx="1.5" fill="#FEE2E2"/>
                        <rect x="6" y="24" width="12" height="7" rx="1.5" fill="#FEE2E2"/>
                        <rect x="22" y="24" width="14" height="7" rx="1.5" fill="#FEE2E2"/>
                        <circle cx="13" cy="37" r="4.6" fill="#1E293B"/>
                        <circle cx="13" cy="37" r="1.8" fill="#CBD5E1"/>
                        <circle cx="41" cy="37" r="4.6" fill="#1E293B"/>
                        <circle cx="41" cy="37" r="1.8" fill="#CBD5E1"/>
                    </g>

                    <!-- Bendera Inggris (Union Jack) -->
                    <line x1="296" y1="106" x2="306" y2="32" stroke="#475569" stroke-width="2.4" stroke-linecap="round"/>
                    <g transform="translate(306, 34) rotate(8)">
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

        <!-- B. EMPAT KARTU RINGKASAN STATISTIK (KPI CARDS) -->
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
                                <a href="{{ route('admin.verifikasi-pembayaran') }}" class="adm-pill-btn">
                                    <span>Periksa Pembayaran</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>

                        <div class="adm-task-item">
                            <div class="adm-task-info">
                                <div class="adm-task-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                                <div class="min-w-0">
                                    <div class="adm-task-name">Penawaran Jadwal &amp; Seleksi SAW</div>
                                    <div class="adm-task-desc">Calon siswa menunggu penawaran jadwal atau proses seleksi SAW</div>
                                </div>
                            </div>
                            <div class="adm-task-right">
                                <span class="adm-count-circle adm-count-circle--blue">{{ $menungguProsesPenempatanCount }}</span>
                                <a href="{{ route('admin.calon-siswa', ['status' => 'Menunggu Penempatan Owner']) }}" class="adm-pill-btn">
                                    <span>Kelola Antrean</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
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
                            <circle cx="56" cy="56" r="46" fill="none" stroke="#E7F2EC" stroke-width="11"/>
                            <circle
                                cx="56"
                                cy="56"
                                r="46"
                                fill="none"
                                stroke="#0D9468"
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
                    <div class="adm-cap-meta">
                        <span>Kapasitas maks. 13 siswa/kelas (pendaftaran susulan tutup &ge; 2 bulan)</span>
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
                        <i class="bi bi-people-fill" aria-hidden="true"></i>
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
                        <table class="iec-table adm-recent-table">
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
                                        $pJenjangNorm = \App\Models\Kelas::normalizeJenjangGroup($p->jenjang_pendidikan);
                                        $lvlObj = $p->level ?: ($p->kelas ? $p->kelas->level : null);
                                        $kelasLevelText = $p->kelas
                                            ? $p->kelas->displayGroupName()
                                            : ($lvlObj ? trim($lvlObj->jenis_kelas . ' ' . $lvlObj->nama_level) . ($pJenjangNorm ? ' – ' . $pJenjangNorm : '') : 'Belum ditentukan');
                                        $jdwObj = ($p->kelas && $p->kelas->jadwal) ? $p->kelas->jadwal : $p->jadwal;
                                        $jadwalText = $jdwObj ? $jdwObj->deskripsi : '-';
                                        $statusLabel = $p->status ?: 'Menunggu Penempatan';
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="adm-avatar" aria-hidden="true"><i class="bi bi-person"></i></span>
                                                <span class="fw-bold text-dark">{{ $namaCalon }}</span>
                                            </div>
                                        </td>
                                        <td class="text-secondary fw-medium">{{ $kelasLevelText }}</td>
                                        <td class="small text-secondary">{{ $jadwalText }}</td>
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
                    <select id="admChartPeriod" class="form-select form-select-sm iec-select adm-period-select" style="width: auto;" aria-label="Pilih periode grafik">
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

        const ctx2d = canvas.getContext('2d');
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

        function makeGradient(topColor, bottomColor) {
            if (!ctx2d) return topColor;
            const grad = ctx2d.createLinearGradient(0, 0, 0, 240);
            grad.addColorStop(0, topColor);
            grad.addColorStop(1, bottomColor);
            return grad;
        }

        function buildColors(len) {
            const softGrad = makeGradient('#7AE2AE', '#67CE9B');
            const activeGrad = makeGradient('#129463', '#086442');
            return Array.from({ length: len }, (_, idx) => idx === len - 1 ? activeGrad : softGrad);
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
                    borderRadius: 9,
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
