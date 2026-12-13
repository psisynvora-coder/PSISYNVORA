@extends('layouts.dashboard')

@section('title', 'Waiting List — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@push('styles')
<style>
    .wl-wrap {
        width: 100%;
        max-width: 100%;
        margin: 0;
        padding-top: 0.2rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    /* 1. Header Banner "Waiting List" (Emerald-to-Mint Gradient) */
    .wl-banner {
        position: relative;
        overflow: hidden;
        background:
            radial-gradient(circle at 74% 34%, rgba(52, 211, 153, 0.24) 0%, rgba(13, 110, 78, 0) 56%),
            linear-gradient(135deg, #0D6E4E 0%, #128961 55%, #16A371 100%);
        border-radius: 16px;
        padding: 1.35rem 1.7rem;
        min-height: 118px;
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.15rem;
        box-shadow: 0 10px 26px rgba(13, 110, 78, 0.16);
    }

    .wl-banner::before {
        content: '';
        position: absolute;
        width: 240px;
        height: 240px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.06);
        right: 20%;
        top: -105px;
        pointer-events: none;
    }

    .wl-banner-left {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
        max-width: 680px;
    }

    .wl-banner-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.28);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        color: #FFFFFF;
        flex-shrink: 0;
    }

    .wl-banner-title {
        font-size: clamp(1.35rem, 1.4vw + 0.9rem, 1.72rem);
        font-weight: 800;
        letter-spacing: -0.02em;
        margin: 0 0 0.22rem;
        color: #FFFFFF;
        line-height: 1.2;
    }

    .wl-banner-sub {
        font-size: 0.85rem;
        color: rgba(255, 255, 255, 0.92);
        line-height: 1.48;
        margin: 0;
    }

    .wl-banner-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 285px;
        max-width: 38%;
        margin: -1.35rem -1.7rem -1.35rem 0;
        align-self: stretch;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .wl-banner-art svg {
        width: 100%;
        height: 100%;
        min-height: 112px;
        display: block;
    }

    /* 2. Empat Kartu Statistik Atas (KPI Cards Pastel) */
    .wl-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.9rem;
    }

    .wl-stat-card {
        display: flex;
        align-items: center;
        gap: 0.9rem;
        border-radius: 14px;
        padding: 1rem 1.15rem;
        border: 1px solid transparent;
        text-decoration: none;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.028);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
        min-width: 0;
    }

    .wl-stat-card:hover,
    .wl-stat-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.06);
    }

    .wl-stat-card--green {
        background: linear-gradient(135deg, #ECFAF2 0%, #E3F7EC 100%);
        border-color: #C5EAD6;
    }

    .wl-stat-card--yellow {
        background: linear-gradient(135deg, #FFF9EB 0%, #FEF2D4 100%);
        border-color: #F4DC9E;
    }

    .wl-stat-card--blue {
        background: linear-gradient(135deg, #EFF5FF 0%, #E6EFFD 100%);
        border-color: #C8DCFA;
    }

    .wl-stat-card--mint {
        background: linear-gradient(135deg, #E9FAF5 0%, #DFF6EF 100%);
        border-color: #BFE8DC;
    }

    .wl-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .wl-stat-card--green .wl-stat-icon  { background: rgba(13, 148, 104, 0.13); color: #0D8A5F; }
    .wl-stat-card--yellow .wl-stat-icon { background: rgba(217, 119, 6, 0.14); color: #B45309; }
    .wl-stat-card--blue .wl-stat-icon   { background: rgba(37, 99, 235, 0.13); color: #2563EB; }
    .wl-stat-card--mint .wl-stat-icon   { background: rgba(13, 148, 136, 0.13); color: #0F766E; }

    .wl-stat-label {
        font-size: 0.77rem;
        font-weight: 700;
        color: #1F352B;
        line-height: 1.25;
        margin-bottom: 0.15rem;
    }

    .wl-stat-card--yellow .wl-stat-label {
        color: #854D0E;
    }

    .wl-stat-card--blue .wl-stat-label {
        color: #1E3A8A;
    }

    .wl-stat-num {
        font-size: 1.55rem;
        font-weight: 800;
        line-height: 1.1;
        color: #0F172A;
    }

    .wl-stat-hint {
        font-size: 0.71rem;
        color: #55665D;
        margin-top: 2px;
        line-height: 1.3;
    }

    /* 3. Strip Ringkas Kelas Terbuka */
    .wl-classes-strip {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 12px;
        padding: 0.72rem 1.1rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        box-shadow: 0 2px 8px rgba(19, 42, 31, 0.025);
    }

    .wl-strip-title {
        font-size: 0.76rem;
        font-weight: 800;
        color: #1E293B;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        margin-right: 0.35rem;
    }

    .wl-strip-link {
        font-size: 0.8rem;
        font-weight: 700;
        color: #0D9468;
        text-decoration: none;
        white-space: nowrap;
    }

    .wl-strip-link:hover {
        color: #065F46;
        text-decoration: underline;
    }

    .wl-class-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.3rem 0.72rem;
        border-radius: 999px;
        background: #F3FAF6;
        border: 1px solid #CDE8D7;
        color: #16402B;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .wl-class-chip:hover,
    .wl-class-chip.active {
        background: #0D9468;
        border-color: #0D9468;
        color: #FFFFFF;
    }

    .wl-class-chip .wl-chip-count {
        background: rgba(13, 148, 104, 0.12);
        color: #065F3E;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
    }

    .wl-class-chip:hover .wl-chip-count,
    .wl-class-chip.active .wl-chip-count {
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF;
    }

    /* 4. Bar Filter 1 Baris */
    .wl-filter-bar {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 14px;
        padding: 0.78rem 1rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem;
        box-shadow: 0 2px 10px rgba(19, 42, 31, 0.025);
    }

    .wl-search {
        position: relative;
        flex: 1.4 1 220px;
        min-width: 180px;
    }

    .wl-search-icon {
        position: absolute;
        left: 0.82rem;
        top: 50%;
        transform: translateY(-50%);
        color: #94A3B8;
        pointer-events: none;
        display: inline-flex;
    }

    .wl-search input {
        padding-left: 2.3rem;
        height: 40px;
        font-size: 0.83rem;
        border-radius: 10px;
        border-color: #D8E4DD;
    }

    .wl-select {
        flex: 1 1 175px;
        min-width: 155px;
        height: 40px;
        font-size: 0.83rem;
        border-radius: 10px;
        border-color: #D8E4DD;
        padding-top: 0.4rem;
        padding-bottom: 0.4rem;
    }

    .wl-filter-btns {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        flex-shrink: 0;
    }

    .wl-btn-apply {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 40px;
        padding: 0 1.05rem;
        border-radius: 10px;
        background: #0D8A5F;
        border: 1px solid #0D8A5F;
        color: #FFFFFF;
        font-size: 0.83rem;
        font-weight: 700;
        transition: background-color 0.15s ease;
    }

    .wl-btn-apply:hover {
        background: #096E4B;
        border-color: #096E4B;
        color: #FFFFFF;
    }

    .wl-btn-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 40px;
        padding: 0 0.92rem;
        border-radius: 10px;
        background: #FFFFFF;
        border: 1px solid #D5E2DA;
        color: #334155;
        font-size: 0.83rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .wl-btn-reset:hover {
        background: #F4FAF6;
        border-color: #0D9468;
        color: #0D9468;
    }

    /* 5. Kartu Utama: Navigasi Tab Pill, Info Standar SAW & Tabel */
    .wl-main-card {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 16px;
        padding: 1.15rem 1.25rem 1.25rem;
        box-shadow: 0 4px 16px rgba(19, 42, 31, 0.035);
    }

    .wl-tabs {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.55rem;
        margin-bottom: 0.85rem;
    }

    .wl-tab-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.46rem 0.95rem;
        border-radius: 10px;
        font-size: 0.81rem;
        font-weight: 700;
        text-decoration: none;
        color: #334155;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        transition: all 0.15s ease;
    }

    .wl-tab-link:hover {
        border-color: #0D9468;
        color: #0D9468;
        background: #F0FAF5;
    }

    /* Aksen biru muda lembut pada tab Jalur Pernah Kursus saat tidak aktif (sesuai referensi) */
    .wl-tab-link--blue {
        background: #EFF6FF;
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .wl-tab-link--blue:hover {
        background: #DBEAFE;
        border-color: #60A5FA;
        color: #1E40AF;
    }

    .wl-tab-link.active {
        background: #0D9468;
        border-color: #0D9468;
        color: #FFFFFF;
        box-shadow: 0 4px 10px rgba(13, 148, 104, 0.22);
    }

    /* Baris Info Standar SAW (Kiri) & Tombol Aksi Prioritas/Penempatan (Kanan) */
    .wl-subbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .wl-saw-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.46rem 0.9rem;
        border-radius: 10px;
        background: #F6FAF8;
        border: 1px solid #E2ECE6;
        color: #334155;
        font-size: 0.78rem;
        line-height: 1.4;
        flex: 1 1 420px;
        min-width: 0;
    }

    .wl-saw-pill i {
        color: #475569;
        font-size: 0.9rem;
        flex-shrink: 0;
    }

    .wl-action-btns {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.55rem;
        flex-shrink: 0;
    }

    .wl-btn-priority {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.48rem 1rem;
        border-radius: 10px;
        background: #0D9468;
        border: 1.5px solid #0D9468;
        color: #FFFFFF;
        font-size: 0.81rem;
        font-weight: 700;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }

    .wl-btn-priority:hover {
        background: #097552;
        border-color: #097552;
        color: #FFFFFF;
    }

    .wl-btn-placement {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.48rem 1rem;
        border-radius: 10px;
        background: #FFFFFF;
        border: 1.5px solid #1E7E5A;
        color: #0F5E41;
        font-size: 0.81rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .wl-btn-placement:hover {
        background: #EFFAF4;
        border-color: #0D9468;
        color: #064E3B;
    }

    /* Bingkai Tabel Berheader Hijau Solid */
    .wl-table-frame {
        border: 1px solid #DCEAE2;
        border-radius: 12px;
        overflow: hidden;
        background: #FFFFFF;
    }

    .wl-table-frame .iec-table {
        margin-bottom: 0;
    }

    .wl-table-frame .iec-table thead th {
        background-color: #116D4B !important;
        color: #FFFFFF !important;
        font-size: 0.8rem;
        font-weight: 700;
        padding: 12px 15px;
        border-radius: 0 !important;
        vertical-align: middle;
    }

    .wl-table-frame .iec-table tbody td {
        padding: 13px 15px;
    }

    /* Empty State Ilustratif */
    .wl-empty-box {
        padding: 2.75rem 1.25rem;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .wl-empty-art {
        width: 84px;
        height: 84px;
        margin-bottom: 0.85rem;
    }

    .wl-empty-title {
        font-size: 0.9rem;
        font-weight: 700;
        color: #1E293B;
        margin: 0 0 0.28rem;
    }

    .wl-empty-sub {
        font-size: 0.82rem;
        color: #64748B;
        margin: 0;
    }

    .wl-rank-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 26px;
        padding: 0 8px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        background: #ECFDF5;
        color: #065F3E;
        border: 1px solid #BBF7D0;
    }

    .wl-rank-pill--top {
        background: #FEF3C7;
        color: #92400E;
        border-color: #FDE68A;
    }

    .wl-btn-eye {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid #D3E2DA;
        background: #FFFFFF;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .wl-btn-eye:hover {
        background: #EFF9F3;
        border-color: #0D9468;
        color: #0D9468;
    }

    @media (max-width: 1199.98px) {
        .wl-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .wl-banner {
            padding: 1.15rem 1.2rem;
        }

        .wl-banner-art {
            display: none;
        }

        .wl-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.65rem;
        }

        .wl-filter-bar {
            flex-direction: column;
            align-items: stretch;
        }

        .wl-search,
        .wl-select,
        .wl-filter-btns {
            width: 100%;
            flex: 1 1 auto;
        }

        .wl-btn-apply,
        .wl-btn-reset {
            flex: 1 1 0;
        }

        .wl-action-btns {
            width: 100%;
        }

        .wl-btn-priority,
        .wl-btn-placement {
            flex: 1 1 auto;
            justify-content: center;
        }

        .wl-tabs {
            overflow-x: auto;
            flex-wrap: nowrap;
            padding-bottom: 4px;
            -webkit-overflow-scrolling: touch;
        }

        .wl-tab-link {
            white-space: nowrap;
            flex-shrink: 0;
        }
    }
</style>
@endpush

@section('content')
    <div class="wl-wrap">
        <!-- 1. HEADER BANNER "WAITING LIST" -->
        <section class="wl-banner" aria-label="Header Waiting List">
            <div class="wl-banner-left">
                <div class="wl-banner-icon" aria-hidden="true"><i class="bi bi-list-ul"></i></div>
                <div class="min-w-0">
                    <h1 class="wl-banner-title">Waiting List</h1>
                    <p class="wl-banner-sub">Pantau antrean resmi siswa terverifikasi, siswa menunggu pembayaran DP, daftar minat, dan kapasitas kelas terbuka IEC.</p>
                </div>
            </div>
            <div class="wl-banner-art" aria-hidden="true">
                <svg viewBox="0 0 300 116" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <!-- Lengkung latar -->
                    <circle cx="195" cy="72" r="78" fill="#FFFFFF" fill-opacity="0.08"/>
                    <path d="M18 116C78 88 148 84 218 98C256 106 280 92 300 80V116H18Z" fill="#064E3B" fill-opacity="0.32"/>

                    <!-- Menara Big Ben Siluet Kanan -->
                    <path d="M254 116V34L261 18L266 5L271 18L278 34V116H254Z" fill="#A7F3D0" fill-opacity="0.38"/>
                    <rect x="252" y="36" width="28" height="22" rx="2" fill="#6EE7B7" fill-opacity="0.38"/>
                    <circle cx="266" cy="47" r="5.5" fill="#ECFDF5" fill-opacity="0.85"/>
                    <line x1="266" y1="47" x2="266" y2="43.5" stroke="#065F46" stroke-width="1.3" stroke-linecap="round"/>
                    <line x1="266" y1="47" x2="269" y2="48.5" stroke="#065F46" stroke-width="1.3" stroke-linecap="round"/>

                    <!-- Kalender Mengambang Tengah-Kanan -->
                    <g transform="translate(184, 14)">
                        <rect x="0" y="4" width="46" height="36" rx="5" fill="#ECFDF5" fill-opacity="0.95"/>
                        <path d="M0 9C0 6.239 2.239 4 5 4H41C43.761 4 46 6.239 46 9V14H0V9Z" fill="#065F46"/>
                        <rect x="10" y="1" width="3.5" height="7" rx="1.5" fill="#A7F3D0"/>
                        <rect x="32.5" y="1" width="3.5" height="7" rx="1.5" fill="#A7F3D0"/>
                        <rect x="7" y="19" width="6" height="5" rx="1" fill="#6EE7B7"/>
                        <rect x="16" y="19" width="6" height="5" rx="1" fill="#10B981"/>
                        <rect x="25" y="19" width="6" height="5" rx="1" fill="#6EE7B7"/>
                        <rect x="34" y="19" width="5" height="5" rx="1" fill="#A7F3D0"/>
                        <rect x="7" y="28" width="6" height="5" rx="1" fill="#A7F3D0"/>
                        <rect x="16" y="28" width="6" height="5" rx="1" fill="#6EE7B7"/>
                        <rect x="25" y="28" width="6" height="5" rx="1" fill="#059669"/>
                    </g>

                    <!-- Jam Mengambang Kiri Atas -->
                    <g transform="translate(114, 14)">
                        <circle cx="14" cy="14" r="12.5" fill="#ECFDF5" stroke="#065F46" stroke-width="2.2"/>
                        <line x1="14" y1="14" x2="14" y2="7.5" stroke="#064E3B" stroke-width="1.8" stroke-linecap="round"/>
                        <line x1="14" y1="14" x2="19" y2="16" stroke="#0D9468" stroke-width="1.8" stroke-linecap="round"/>
                    </g>

                    <!-- Bus Ikonik Siluet -->
                    <g transform="translate(182, 74)">
                        <rect x="0" y="4" width="52" height="28" rx="5.5" fill="#065F46" fill-opacity="0.72" stroke="#A7F3D0" stroke-width="1.2"/>
                        <rect x="5" y="8" width="9" height="7" rx="1.5" fill="#D1FAE5"/>
                        <rect x="17" y="8" width="9" height="7" rx="1.5" fill="#D1FAE5"/>
                        <rect x="29" y="8" width="9" height="7" rx="1.5" fill="#D1FAE5"/>
                        <rect x="41" y="8" width="6" height="7" rx="1.5" fill="#D1FAE5"/>
                        <line x1="3" y1="19" x2="49" y2="19" stroke="#6EE7B7" stroke-width="1"/>
                        <circle cx="12" cy="33" r="4" fill="#022C22" stroke="#A7F3D0" stroke-width="1.2"/>
                        <circle cx="40" cy="33" r="4" fill="#022C22" stroke="#A7F3D0" stroke-width="1.2"/>
                    </g>

                    <!-- 3 Pelajar Berdiskusi Memantau Jadwal -->
                    <!-- Pelajar 1 (Kiri) -->
                    <g transform="translate(88, 52)">
                        <circle cx="14" cy="12" r="6.5" fill="#D1FAE5"/>
                        <path d="M8 10.5C8 6.8 10.8 4.5 14 4.5C17.2 4.5 20 6.8 20 10.5H8Z" fill="#064E3B"/>
                        <path d="M7 23C7 19.8 10 18.5 14 18.5C18 18.5 21 19.8 21 23V44H7V23Z" fill="#ECFDF5"/>
                        <rect x="9" y="43" width="4" height="19" rx="1.5" fill="#064E3B"/>
                        <rect x="15" y="43" width="4" height="19" rx="1.5" fill="#064E3B"/>
                        <rect x="13" y="25" width="9" height="11" rx="1.5" fill="#34D399"/>
                    </g>
                    <!-- Pelajar 2 (Tengah) -->
                    <g transform="translate(116, 48)">
                        <circle cx="14" cy="12" r="6.8" fill="#D1FAE5"/>
                        <path d="M7.5 11C7.5 6.8 10.5 4.5 14 4.5C17.5 4.5 20.5 6.8 20.5 11V16H7.5V11Z" fill="#064E3B"/>
                        <path d="M7 23C7 19.8 10 18.5 14 18.5C18 18.5 21 19.8 21 23V45H7V23Z" fill="#A7F3D0"/>
                        <path d="M8 44H20L22 56H6L8 44Z" fill="#065F46"/>
                        <rect x="10" y="56" width="3.5" height="10" rx="1" fill="#D1FAE5"/>
                        <rect x="15" y="56" width="3.5" height="10" rx="1" fill="#D1FAE5"/>
                    </g>
                    <!-- Pelajar 3 Menunjuk Kalender (Kanan Grup) -->
                    <g transform="translate(144, 44)">
                        <path d="M19 25L33 14" stroke="#D1FAE5" stroke-width="3.8" stroke-linecap="round"/>
                        <circle cx="14" cy="12" r="7" fill="#D1FAE5"/>
                        <path d="M7 10.5C7 6.5 10 4 14 4C18 4 21 6.5 21 10.5H7Z" fill="#022C22"/>
                        <path d="M6.5 23C6.5 19.5 9.8 18 14 18C18.2 18 21.5 19.5 21.5 23V48H6.5V23Z" fill="#065F46" stroke="#A7F3D0" stroke-width="1"/>
                        <rect x="8.5" y="47" width="4.5" height="23" rx="1.5" fill="#022C22"/>
                        <rect x="15" y="47" width="4.5" height="23" rx="1.5" fill="#022C22"/>
                    </g>
                </svg>
            </div>
        </section>

        @include('partials.flash-alerts')

        <!-- 2. EMPAT KARTU STATISTIK ATAS (KPI CARDS) -->
        <section class="wl-stats-grid" aria-label="Ringkasan Waiting List">
            <a href="{{ route('admin.waiting-list', ['tab' => 'resmi', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'jenjang' => $jenjangFilter ?? '']) }}" class="wl-stat-card wl-stat-card--green">
                <div class="wl-stat-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                <div class="min-w-0">
                    <div class="wl-stat-label">Waiting List Resmi</div>
                    <div class="wl-stat-num">{{ $statWlResmi }}</div>
                    <div class="wl-stat-hint">Baru: {{ $statWlSiswaBaru ?? $statWlResmi }} &bull; Pernah: {{ $statWlPernahKursus ?? 0 }}</div>
                </div>
            </a>

            <a href="{{ route('admin.waiting-list', ['tab' => 'menunggu_dp', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'jenjang' => $jenjangFilter ?? '']) }}" class="wl-stat-card wl-stat-card--yellow">
                <div class="wl-stat-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></div>
                <div class="min-w-0">
                    <div class="wl-stat-label">Menunggu Pembayaran DP</div>
                    <div class="wl-stat-num">{{ $statMenungguDp }}</div>
                    <div class="wl-stat-hint">Sudah ditetapkan Owner</div>
                </div>
            </a>

            <a href="{{ route('admin.waiting-list', ['tab' => 'daftar_minat', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'jenjang' => $jenjangFilter ?? '']) }}" class="wl-stat-card wl-stat-card--blue">
                <div class="wl-stat-icon" aria-hidden="true"><i class="bi bi-bookmark"></i></div>
                <div class="min-w-0">
                    <div class="wl-stat-label">Daftar Minat (Non-SAW)</div>
                    <div class="wl-stat-num">{{ $statDaftarMinat }}</div>
                    <div class="wl-stat-hint">Tunggu buka kelas (min. 5)</div>
                </div>
            </a>

            <a href="{{ route('admin.data-kelas') }}" class="wl-stat-card wl-stat-card--mint">
                <div class="wl-stat-icon" aria-hidden="true"><i class="bi bi-door-open"></i></div>
                <div class="min-w-0">
                    <div class="wl-stat-label">Kelas Terbuka</div>
                    <div class="wl-stat-num">{{ $statKelasTerbuka }}</div>
                    <div class="wl-stat-hint">Menerima siswa (maks. 13)</div>
                </div>
            </a>
        </section>

        <!-- 3. BARIS INFO KELAS TERBUKA -->
        <section class="wl-classes-strip" aria-label="Kelas Terbuka IEC">
            @if($selectedKelasInfo)
                <div class="d-flex flex-wrap align-items-center gap-2" style="font-size: 0.82rem;">
                    <span class="badge bg-success-subtle text-success fw-bold px-2 py-1">Kelas Terbuka</span>
                    <strong class="text-dark">{{ $selectedKelasInfo['nama'] }}</strong>
                    <span class="text-iec-muted">&bull; {{ $selectedKelasInfo['jadwal'] }}</span>
                    <span class="text-dark fw-semibold">&bull; {{ $selectedKelasInfo['aktif'] }} / {{ $selectedKelasInfo['kuota'] }} siswa</span>
                    <span class="text-iec fw-bold">({{ $selectedKelasInfo['sisa'] }} kursi kosong)</span>
                    <span class="text-iec-muted">&bull; Usia {{ $selectedKelasInfo['usia_text'] }}</span>
                </div>
                <a href="{{ route('admin.proses-saw', ['kelas_id' => $selectedKelasInfo['id']]) }}" class="btn btn-sm btn-iec fw-semibold">
                    <i class="bi bi-calculator me-1" aria-hidden="true"></i>Hitung SAW
                </a>
            @else
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="wl-strip-title">KELAS TERBUKA:</span>
                    @forelse($openClasses as $oc)
                        <a href="{{ route('admin.waiting-list', ['tab' => $activeTab, 'level_id' => $oc['level_id'], 'jadwal_id' => $oc['jadwal_id'], 'jenjang' => $oc['jenjang_pendidikan'] ?? ($jenjangFilter ?? '')]) }}"
                           class="wl-class-chip {{ (string) $levelFilter === (string) $oc['level_id'] && (string) $jadwalFilter === (string) $oc['jadwal_id'] ? 'active' : '' }}">
                            <span>{{ $oc['nama_kelompok'] ?? $oc['nama'] }}</span>
                            <span class="wl-chip-count">{{ $oc['aktif'] }}/{{ $oc['kuota'] }} &bull; {{ $oc['sisa'] }} kosong</span>
                        </a>
                    @empty
                        <span class="small text-secondary">Belum ada kelompok kelas terbuka saat ini.</span>
                    @endforelse
                </div>
                <a href="{{ route('admin.data-kelas') }}" class="wl-strip-link">
                    Lihat Data Kelas &rarr;
                </a>
            @endif
        </section>

        <!-- 4. BAR PENCARIAN & FILTER -->
        <form method="GET" action="{{ route('admin.waiting-list') }}" class="wl-filter-bar" role="search">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="wl-search">
                <span class="wl-search-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </span>
                <input type="text" name="q" value="{{ $search }}" class="form-control iec-input" placeholder="Cari nama siswa atau nomor WhatsApp..." aria-label="Cari nama siswa">
            </div>

            <select name="jenjang" class="form-select iec-select wl-select" aria-label="Filter jenjang pendidikan">
                <option value="">Semua Jenjang (4)</option>
                @foreach(\App\Models\Kelas::KELOMPOK_JENJANG as $jOpt)
                    <option value="{{ $jOpt }}" {{ ($jenjangFilter ?? '') === $jOpt ? 'selected' : '' }}>
                        Jenjang {{ $jOpt }}
                    </option>
                @endforeach
            </select>

            <select name="level_id" class="form-select iec-select wl-select" aria-label="Filter kategori kelas">
                <option value="">Semua Kategori Kelas</option>
                @foreach($levels as $lvl)
                    <option value="{{ $lvl->id }}" {{ (string) $levelFilter === (string) $lvl->id ? 'selected' : '' }}>
                        {{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}
                    </option>
                @endforeach
            </select>

            <select name="jadwal_id" class="form-select iec-select wl-select" aria-label="Filter jadwal">
                <option value="">Semua Jadwal</option>
                @foreach($jadwals as $jdw)
                    <option value="{{ $jdw->id }}" {{ (string) $jadwalFilter === (string) $jdw->id ? 'selected' : '' }}>
                        {{ $jdw->deskripsi }}
                    </option>
                @endforeach
            </select>

            <div class="wl-filter-btns">
                <button type="submit" class="wl-btn-apply">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    <span>Terapkan</span>
                </button>
                <a href="{{ route('admin.waiting-list', ['tab' => $activeTab]) }}" class="wl-btn-reset">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    <span>Reset</span>
                </a>
            </div>
        </form>

        <!-- 5. NAVIGASI TAB PILL + STANDAR SAW + TABEL ANTREAN -->
        @php
            $countBaruTab = isset($waitingListsBaru) ? $waitingListsBaru->count() : $waitingLists->count();
            $countPernahTab = isset($waitingListsPernah) ? $waitingListsPernah->count() : 0;
            $countDpTab = $menungguDpList->count();
            $countMinatTab = $openingWaitingLists->count();
        @endphp
        <section class="wl-main-card" aria-label="Tabel Waiting List">
            <!-- 4 Tombol Tab Pill -->
            <div class="wl-tabs" role="tablist">
                <a href="{{ route('admin.waiting-list', ['tab' => 'resmi', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'jenjang' => $jenjangFilter ?? '', 'q' => $search]) }}"
                   class="wl-tab-link {{ $activeTab === 'resmi' ? 'active' : '' }}" role="tab">
                    <i class="bi bi-check-circle" aria-hidden="true"></i>
                    <span>Jalur Siswa Baru ({{ $countBaruTab }})</span>
                </a>
                <a href="{{ route('admin.waiting-list', ['tab' => 'pernah_kursus', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'jenjang' => $jenjangFilter ?? '', 'q' => $search]) }}"
                   class="wl-tab-link wl-tab-link--blue {{ $activeTab === 'pernah_kursus' ? 'active' : '' }}" role="tab">
                    <i class="bi bi-mortarboard" aria-hidden="true"></i>
                    <span>Jalur Pernah Kursus ({{ $countPernahTab }})</span>
                </a>
                <a href="{{ route('admin.waiting-list', ['tab' => 'menunggu_dp', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'jenjang' => $jenjangFilter ?? '', 'q' => $search]) }}"
                   class="wl-tab-link {{ $activeTab === 'menunggu_dp' ? 'active' : '' }}" role="tab">
                    <i class="bi bi-clock" aria-hidden="true"></i>
                    <span>Menunggu Pembayaran DP ({{ $countDpTab }})</span>
                </a>
                <a href="{{ route('admin.waiting-list', ['tab' => 'daftar_minat', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'jenjang' => $jenjangFilter ?? '', 'q' => $search]) }}"
                   class="wl-tab-link {{ $activeTab === 'daftar_minat' ? 'active' : '' }}" role="tab">
                    <i class="bi bi-bookmark" aria-hidden="true"></i>
                    <span>Daftar Minat ({{ $countMinatTab }})</span>
                </a>
            </div>

            <!-- Baris Info Standar SAW & Tombol Aksi -->
            <div class="wl-subbar">
                <div class="wl-saw-pill">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>
                        <span class="visually-hidden">Catatan Prioritas SAW: </span>
                        @if($activeTab === 'pernah_kursus')
                            <strong class="text-dark">Standar SAW Pernah Kursus:</strong> C1 40% (Lama Menunggu) &bull; C2 35% (Kecocokan Jadwal) &bull; C3 25% (Ketersediaan Guru)
                        @elseif($activeTab === 'menunggu_dp')
                            <strong class="text-dark">Menunggu Pembayaran DP:</strong> Calon siswa yang sudah ditetapkan kelasnya dan menunggu pembayaran atau verifikasi DP oleh Admin.
                        @elseif($activeTab === 'daftar_minat')
                            <strong class="text-dark">Daftar Minat (Opsi B &bull; Non-SAW):</strong> Calon siswa menunggu pembukaan kelompok kelas baru (minimal 5 siswa, belum membayar DP).
                        @else
                            <strong class="text-dark">Standar SAW Siswa Baru:</strong> C1 40% (Lama Menunggu) &bull; C2 35% (Kecocokan Jadwal) &bull; C3 25% (Ketersediaan Guru)
                        @endif
                    </span>
                </div>

                <div class="wl-action-btns">
                    <a href="{{ route('admin.proses-saw', $selectedKelasInfo ? ['kelas_id' => $selectedKelasInfo['id']] : []) }}" class="wl-btn-priority">
                        <i class="bi bi-bar-chart-fill" aria-hidden="true"></i>
                        <span>Buka Pengurutan Prioritas</span>
                    </a>
                    <a href="{{ route('admin.penempatan-siswa', $selectedKelasInfo ? ['kelas_id' => $selectedKelasInfo['id']] : []) }}" class="wl-btn-placement">
                        <i class="bi bi-mortarboard" aria-hidden="true"></i>
                        <span>Buka Penempatan Siswa</span>
                    </a>
                </div>
            </div>

            @if(in_array($activeTab, ['resmi', 'pernah_kursus'], true))
                <div class="table-responsive iec-table-wrap wl-table-frame">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th style="width: 115px;">Peringkat<br>SAW</th>
                                <th>Nama Calon Siswa</th>
                                <th>Kelompok &amp; Jadwal</th>
                                <th>Lama Menunggu</th>
                                <th class="iec-num">Nilai SAW</th>
                                <th>Status</th>
                                <th class="text-end">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($waitingLists as $wl)
                                @php
                                    $nama = $wl->pendaftaran && $wl->pendaftaran->siswa ? $wl->pendaftaran->siswa->nama : '-';
                                    $wa = $wl->pendaftaran && $wl->pendaftaran->siswa ? $wl->pendaftaran->siswa->no_whatsapp : '-';
                                    $wlJenjangRaw = $wl->pendaftaran?->jenjang_pendidikan ?: '-';
                                    $wlJenjangNorm = \App\Models\Kelas::normalizeJenjangGroup($wl->pendaftaran?->jenjang_pendidikan);
                                    $lvl = $wl->kelas && $wl->kelas->level ? $wl->kelas->level : null;
                                    $kelompok = $wl->kelas ? $wl->kelas->displayGroupName() : ($lvl ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) : '-');
                                    $jadwal = $wl->kelas && $wl->kelas->jadwal ? $wl->kelas->jadwal->deskripsi : '-';
                                    $lamaHari = $wl->lama_menunggu > 0
                                        ? $wl->lama_menunggu
                                        : ($wl->tgl_masuk ? max(1, (int) \Carbon\Carbon::parse($wl->tgl_masuk)->diffInDays(now()) + 1) : 1);
                                    $skorText = $wl->skor_saw !== null ? number_format((float) $wl->skor_saw, 4, ',', '.') : 'Belum dihitung';
                                    $wlDetailRows = [
                                        ['label' => 'Peringkat SAW', 'value' => $wl->ranking !== null ? '#' . $wl->ranking : 'Belum dihitung'],
                                        ['label' => 'Nama Calon Siswa', 'value' => $nama],
                                        ['label' => 'Jenjang Siswa', 'value' => $wlJenjangRaw . ($wlJenjangNorm && $wlJenjangNorm !== $wlJenjangRaw ? ' (Kelompok ' . $wlJenjangNorm . ')' : '')],
                                        ['label' => 'WhatsApp', 'value' => $wa],
                                        ['label' => 'Kelompok Tujuan', 'value' => $kelompok],
                                        ['label' => 'Jadwal', 'value' => $jadwal],
                                        ['label' => 'Lama Menunggu', 'value' => $lamaHari . ' hari'],
                                        ['label' => 'Nilai SAW', 'value' => $skorText],
                                        ['label' => 'Status', 'value' => $wl->status],
                                    ];
                                @endphp
                                <tr>
                                    <td>
                                        @if($wl->ranking !== null)
                                            <span class="wl-rank-pill {{ (int) $wl->ranking <= 3 ? 'wl-rank-pill--top' : '' }}">
                                                #{{ $wl->ranking }}
                                            </span>
                                        @else
                                            <span class="text-iec-muted small fw-semibold">Belum dihitung</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                            <span class="fw-bold text-dark">{{ $nama }}</span>
                                            @if($wlJenjangRaw !== '-')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">{{ $wlJenjangNorm ?: $wlJenjangRaw }}</span>
                                            @endif
                                        </div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $wa }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $kelompok }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $jadwal }}</div>
                                    </td>
                                    <td class="text-nowrap">{{ $lamaHari }} hari</td>
                                    <td class="iec-num fw-semibold text-iec text-nowrap">{{ $skorText }}</td>
                                    <td>@include('partials.status-badge', ['status' => $wl->status, 'tone' => 'green', 'size' => 'sm'])</td>
                                    <td class="text-end">
                                        <button
                                            type="button"
                                            class="wl-btn-eye js-iec-detail"
                                            title="Lihat Detail"
                                            aria-label="Lihat Detail {{ $nama }}"
                                            data-detail-title="Detail Waiting List Resmi"
                                            data-detail-rows='@json($wlDetailRows)'
                                        >
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-0 border-0">
                                        <div class="wl-empty-box">
                                            <svg class="wl-empty-art" viewBox="0 0 92 92" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <circle cx="44" cy="46" r="34" fill="#F1F8F5"/>
                                                <circle cx="16" cy="24" r="2.5" fill="#A7F3D0"/>
                                                <circle cx="74" cy="22" r="2.2" fill="#FDE68A"/>
                                                <!-- Papan Clipboard -->
                                                <rect x="24" y="18" width="38" height="50" rx="6" fill="#FFFFFF" stroke="#94A3B8" stroke-width="2"/>
                                                <rect x="28" y="23" width="30" height="41" rx="3" fill="#F8FAFC"/>
                                                <rect x="35" y="13" width="16" height="8" rx="3" fill="#FDBA74" stroke="#94A3B8" stroke-width="1.6"/>
                                                <!-- Checklist baris -->
                                                <path d="M32 33L34.5 35.5L39 31" stroke="#10B981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <line x1="43" y1="33.5" x2="53" y2="33.5" stroke="#CBD5E1" stroke-width="2.2" stroke-linecap="round"/>
                                                <rect x="32" y="42" width="6" height="6" rx="1.5" stroke="#CBD5E1" stroke-width="1.6"/>
                                                <line x1="43" y1="45" x2="53" y2="45" stroke="#CBD5E1" stroke-width="2.2" stroke-linecap="round"/>
                                                <rect x="32" y="53" width="6" height="6" rx="1.5" stroke="#CBD5E1" stroke-width="1.6"/>
                                                <line x1="43" y1="56" x2="50" y2="56" stroke="#CBD5E1" stroke-width="2.2" stroke-linecap="round"/>
                                                <!-- Kaca Pembesar -->
                                                <circle cx="58" cy="57" r="11" fill="#EFF6FF" stroke="#475569" stroke-width="2.2"/>
                                                <circle cx="58" cy="57" r="7" fill="#DBEAFE"/>
                                                <line x1="66" y1="65" x2="74" y2="73" stroke="#EF4444" stroke-width="4" stroke-linecap="round"/>
                                            </svg>
                                            <p class="wl-empty-title">Belum ada siswa yang memenuhi syarat untuk masuk Waiting List pada kelompok ini.</p>
                                            <p class="wl-empty-sub">
                                                @if($activeTab === 'pernah_kursus')
                                                    Siswa pernah kursus masuk ke antrean setelah penempatan Owner dan verifikasi pembayaran DP oleh Admin.
                                                @else
                                                    Siswa baru masuk ke antrean setelah verifikasi pembayaran DP oleh Admin.
                                                @endif
                                            </p>
                                            @if($levelFilter || $jadwalFilter || $search !== '')
                                                <a href="{{ route('admin.waiting-list', ['tab' => $activeTab]) }}" class="btn btn-sm btn-iec-outline mt-3">Reset Filter</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif($activeTab === 'menunggu_dp')
                <div class="table-responsive iec-table-wrap wl-table-frame">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th style="width: 48px;">No</th>
                                <th>Nama Siswa</th>
                                <th>Kelompok &amp; Jadwal</th>
                                <th>Status Pembayaran</th>
                                <th>Status Alur</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($menungguDpList as $idx => $p)
                                @php
                                    $pNama = $p->siswa ? $p->siswa->nama : '-';
                                    $pWa = $p->siswa ? $p->siswa->no_whatsapp : '-';
                                    $pJenjangRaw = $p->jenjang_pendidikan ?: '-';
                                    $pJenjangNorm = \App\Models\Kelas::normalizeJenjangGroup($p->jenjang_pendidikan);
                                    $pLvl = ($p->kelas && $p->kelas->level) ? $p->kelas->level : $p->level;
                                    $pJdw = ($p->kelas && $p->kelas->jadwal) ? $p->kelas->jadwal : $p->jadwal;
                                    $pKelompok = $p->kelas ? $p->kelas->displayGroupName() : ($pLvl ? trim($pLvl->jenis_kelas . ' ' . $pLvl->nama_level) . ($pJenjangNorm ? ' – ' . $pJenjangNorm : '') : 'Belum Ditentukan');
                                    $pJadwal = $pJdw ? $pJdw->deskripsi : '-';
                                    $isExpiredOpening = ($p->status_alur ?? '') === \App\Models\Pendaftaran::STATUS_ALUR_KEDALUWARSA
                                        && (bool) ($p->sumber_dp_pembukaan_kelas ?? false);
                                    $payLabel = $p->status_pembayaran ?: 'Belum Bayar';
                                    $payTone = match ($payLabel) {
                                        'Menunggu Konfirmasi Owner' => 'blue',
                                        'Perlu Perbaikan' => 'red',
                                        'Menunggu Pemeriksaan Admin', 'Menunggu Verifikasi' => 'yellow',
                                        default => 'gray',
                                    };
                                    $alurLabel = $p->status_alur ?: $p->status;
                                    $alurTone = $alurLabel === 'Kedaluwarsa' ? 'red' : 'yellow';
                                    $dpDetailRows = [
                                        ['label' => 'Nama Siswa', 'value' => $pNama],
                                        ['label' => 'Jenjang Siswa', 'value' => $pJenjangRaw . ($pJenjangNorm && $pJenjangNorm !== $pJenjangRaw ? ' (Kelompok ' . $pJenjangNorm . ')' : '')],
                                        ['label' => 'WhatsApp', 'value' => $pWa],
                                        ['label' => 'Kelompok & Jadwal', 'value' => $pKelompok . ' • ' . $pJadwal],
                                        ['label' => 'Status Pembayaran', 'value' => $payLabel],
                                        ['label' => 'Status Alur', 'value' => $alurLabel],
                                    ];
                                @endphp
                                <tr>
                                    <td class="text-iec-muted fw-semibold">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                            <span class="fw-bold text-dark">{{ $pNama }}</span>
                                            @if($pJenjangRaw !== '-')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">{{ $pJenjangNorm ?: $pJenjangRaw }}</span>
                                            @endif
                                        </div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $pWa }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $pKelompok }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $pJadwal }}</div>
                                    </td>
                                    <td>@include('partials.status-badge', ['status' => $payLabel, 'tone' => $payTone, 'size' => 'sm'])</td>
                                    <td>@include('partials.status-badge', ['status' => $alurLabel, 'tone' => $alurTone, 'size' => 'sm'])</td>
                                    <td class="text-end">
                                        @if($isExpiredOpening)
                                            <form action="{{ route('admin.waiting-list.kirim-ulang-dp', $p->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-iec">
                                                    <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Ulang Notifikasi
                                                </button>
                                            </form>
                                        @else
                                            <button
                                                type="button"
                                                class="wl-btn-eye js-iec-detail"
                                                title="Lihat Detail"
                                                aria-label="Lihat Detail {{ $pNama }}"
                                                data-detail-title="Detail Menunggu Pembayaran DP"
                                                data-detail-rows='@json($dpDetailRows)'
                                            >
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-0 border-0">
                                        <div class="wl-empty-box">
                                            <i class="bi bi-check2-circle fs-2 text-success mb-2" aria-hidden="true"></i>
                                            <p class="wl-empty-title mb-0">Tidak ada siswa yang sedang menunggu pembayaran DP untuk filter ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="table-responsive iec-table-wrap wl-table-frame">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th style="width: 48px;">No</th>
                                <th>Nama Calon Siswa</th>
                                <th>Kategori &amp; Level</th>
                                <th>Jadwal Pilihan Awal</th>
                                <th>Tanggal Masuk</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($openingWaitingLists as $idx => $owl)
                                @php
                                    $owlJenjangNorm = \App\Models\Kelas::normalizeJenjangGroup($owl->pendaftaran?->jenjang_pendidikan);
                                    $owlLevelLabel = $owl->level ? trim($owl->level->jenis_kelas . ' ' . $owl->level->nama_level) : '-';
                                @endphp
                                <tr>
                                    <td class="text-iec-muted fw-semibold">{{ $idx + 1 }}</td>
                                    <td class="fw-bold text-dark">{{ $owl->pendaftaran && $owl->pendaftaran->siswa ? $owl->pendaftaran->siswa->nama : '-' }}</td>
                                    <td>
                                        <span>{{ $owlLevelLabel }}</span>
                                        @if($owlJenjangNorm)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1" style="font-size: 0.68rem;">{{ $owlJenjangNorm }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $owl->jadwal ? $owl->jadwal->deskripsi : '-' }}</td>
                                    <td style="white-space: nowrap;">{{ $owl->tgl_masuk ? \Carbon\Carbon::parse($owl->tgl_masuk)->format('d M Y') : '-' }}</td>
                                    <td>@include('partials.status-badge', ['status' => $owl->status, 'tone' => 'yellow', 'size' => 'sm'])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-0 border-0">
                                        <div class="wl-empty-box">
                                            <i class="bi bi-bookmark fs-2 text-primary mb-2" aria-hidden="true"></i>
                                            <p class="wl-empty-title mb-0">Belum ada calon siswa pada Daftar Minat untuk filter ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
