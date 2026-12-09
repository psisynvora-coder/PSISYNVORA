@extends('layouts.dashboard')

@section('title', 'Posisi Antrean — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .qa-wrap {
        width: 100%;
        max-width: 1160px;
        margin: 0 auto;
        padding-top: 0.45rem;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    /* ==================== 1. HEADER BANNER "POSISI ANTREAN" ==================== */
    .qa-banner {
        position: relative;
        overflow: hidden;
        border-radius: 20px;
        background:
            radial-gradient(circle at 75% 32%, rgba(52, 211, 153, 0.24) 0%, rgba(13, 110, 78, 0) 56%),
            linear-gradient(135deg, #0D6E4E 0%, #128961 52%, #16A371 100%);
        border: 1px solid rgba(255, 255, 255, 0.16);
        padding: 1.75rem 2.1rem;
        min-height: 158px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.35rem;
        box-shadow: 0 12px 30px rgba(13, 110, 78, 0.18);
    }

    .qa-banner::before {
        content: '';
        position: absolute;
        width: 240px;
        height: 240px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.06);
        right: 25%;
        top: -95px;
        pointer-events: none;
    }

    .qa-banner::after {
        content: '';
        position: absolute;
        width: 190px;
        height: 190px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.05);
        left: 34%;
        bottom: -110px;
        pointer-events: none;
    }

    .qa-banner-content {
        position: relative;
        z-index: 2;
        max-width: 590px;
        min-width: 0;
    }

    .qa-banner-title {
        font-size: clamp(1.5rem, 1.8vw + 0.95rem, 2.02rem);
        font-weight: 800;
        color: #FFFFFF;
        letter-spacing: -0.02em;
        line-height: 1.22;
        margin: 0 0 0.45rem 0;
    }

    .qa-banner-sub {
        font-size: clamp(0.89rem, 0.25vw + 0.84rem, 0.97rem);
        color: rgba(255, 255, 255, 0.92);
        line-height: 1.55;
        margin: 0;
        max-width: 560px;
    }

    .qa-banner-art {
        position: relative;
        z-index: 2;
        flex-shrink: 0;
        width: 315px;
        max-width: 44%;
        margin: -0.55rem -0.9rem -1.75rem 0;
        align-self: flex-end;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .qa-banner-art svg {
        width: 100%;
        height: auto;
        max-height: 156px;
        display: block;
    }

    /* ==================== 2. GRID 2 KOLOM SEIMBANG ==================== */
    .qa-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.26fr) minmax(0, 1fr);
        gap: 1.25rem;
        align-items: start;
    }

    .qa-col {
        display: flex;
        flex-direction: column;
        gap: 1.2rem;
        min-width: 0;
    }

    .qa-card {
        background: #FFFFFF;
        border: 1px solid #E2ECE6;
        border-radius: 20px;
        padding: 1.5rem 1.7rem;
        box-shadow: 0 8px 24px rgba(19, 42, 31, 0.045);
    }

    .qa-hero-card {
        position: relative;
        overflow: hidden;
        border-radius: 20px;
        padding: 1.55rem 1.75rem;
        border: 1px solid #D8EBE0;
        border-left: 5px solid #0D9468;
        background: #FFFFFF;
        box-shadow: 0 8px 22px rgba(19, 42, 31, 0.045);
    }

    .qa-hero-card--green {
        background: linear-gradient(135deg, #F3FBF6 0%, #E7F7EE 100%);
        border-color: #C5E6D3;
        border-left-color: #0D9468;
    }

    .qa-hero-card--amber {
        background: linear-gradient(135deg, #FFFBEB 0%, #FEF6DC 55%, #FEF3C7 100%);
        border-color: #F6DDA4;
        border-left-color: #F59E0B;
        box-shadow: 0 8px 22px rgba(245, 158, 11, 0.08);
    }

    .qa-hero-card--blue {
        background: linear-gradient(135deg, #F3F8FF 0%, #E8F1FE 100%);
        border-color: #CBDDF9;
        border-left-color: #2563EB;
    }

    .qa-hero-flex {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.15rem;
    }

    .qa-hero-body {
        position: relative;
        z-index: 2;
        flex: 1 1 auto;
        min-width: 0;
    }

    .qa-hero-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 172px;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    .qa-hero-art svg {
        width: 100%;
        height: auto;
        display: block;
    }

    .qa-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.34rem 0.95rem;
        border-radius: 999px;
        font-size: 0.79rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .qa-pill--green { background: #0D9468; color: #FFFFFF; }
    .qa-pill--amber { background: #F59E0B; color: #FFFFFF; box-shadow: 0 3px 8px rgba(245, 158, 11, 0.22); }
    .qa-pill--blue  { background: #2563EB; color: #FFFFFF; }
    .qa-pill--muted { background: #E2E8F0; color: #334155; }

    .qa-hero-title {
        font-size: clamp(1.18rem, 0.85vw + 0.94rem, 1.46rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.28;
        letter-spacing: -0.015em;
        margin: 0.72rem 0 0.45rem 0;
    }

    .qa-hero-desc {
        font-size: clamp(0.88rem, 0.2vw + 0.84rem, 0.95rem);
        color: #42564C;
        line-height: 1.56;
        margin: 0;
    }

    /* Metric Highlight (Nomor Antrean & Peringkat SAW Terpisah) */
    .qa-metrics-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.95rem;
        margin-top: 1.2rem;
    }

    .qa-metric-box {
        background: #FFFFFF;
        border: 1px solid #D6EADF;
        border-radius: 14px;
        padding: 1.05rem 1.2rem;
    }

    .qa-metric-label {
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #5C6B63;
        margin-bottom: 0.35rem;
    }

    .qa-metric-val {
        font-size: clamp(1.45rem, 1.8vw, 1.95rem);
        font-weight: 800;
        color: #097A4A;
        line-height: 1.15;
    }

    .qa-metric-sub {
        font-size: 0.82rem;
        color: #52635A;
        margin-top: 0.3rem;
        line-height: 1.4;
    }

    /* ==================== RINGKASAN STATUS SAAT INI (3 KOTAK PASTEL) ==================== */
    .qa-summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 0.85rem;
    }

    .qa-summary-box {
        border-radius: 16px;
        padding: 1.05rem 1rem;
        border: 1px solid transparent;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        justify-content: flex-start;
        min-width: 0;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }

    .qa-summary-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(19, 42, 31, 0.05);
    }

    .qa-summary-box--purple {
        background: #F6F0FF;
        border-color: #E8DCFF;
    }

    .qa-summary-box--blue {
        background: #EDF6FF;
        border-color: #D7EAFF;
    }

    .qa-summary-box--amber {
        background: #FFFBEB;
        border-color: #FDE68A;
    }

    .qa-summary-box--green {
        background: #ECFBF3;
        border-color: #CFF2E1;
    }

    .qa-summary-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.12rem;
        color: #FFFFFF;
        margin-bottom: 0.72rem;
        flex-shrink: 0;
    }

    .qa-summary-icon--purple { background: #9333EA; box-shadow: 0 4px 10px rgba(147, 51, 234, 0.24); }
    .qa-summary-icon--blue   { background: #2563EB; box-shadow: 0 4px 10px rgba(37, 99, 235, 0.24); }
    .qa-summary-icon--amber  { background: #F59E0B; box-shadow: 0 4px 10px rgba(245, 158, 11, 0.24); }
    .qa-summary-icon--green  { background: #10B981; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.24); }

    .qa-summary-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748B;
        margin-bottom: 0.25rem;
        line-height: 1.3;
    }

    .qa-summary-val {
        font-size: 0.96rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.36;
        overflow-wrap: break-word;
    }

    /* Grid Detail Informasi Umum (Kondisi 2, 3, 4, 5) */
    .qa-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .qa-info-item {
        background: #F8FBF9;
        border: 1px solid #E4EFE8;
        border-radius: 14px;
        padding: 0.92rem 1.05rem;
        min-width: 0;
    }

    .qa-info-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #5C6B63;
        margin-bottom: 0.25rem;
    }

    .qa-info-val {
        font-size: 0.94rem;
        font-weight: 700;
        color: #132A3A;
        line-height: 1.38;
        overflow-wrap: break-word;
    }

    .qa-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 1.15rem;
    }

    .qa-section-title {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-size: clamp(1.06rem, 0.5vw + 0.92rem, 1.2rem);
        font-weight: 800;
        color: #132A3A;
        margin: 0;
    }

    .qa-section-title i {
        color: #0D9468;
        font-size: 1.16rem;
    }

    .qa-status-chip {
        display: inline-flex;
        align-items: center;
        padding: 0.3rem 0.82rem;
        border-radius: 999px;
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        color: #475569;
        font-size: 0.76rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .qa-step-counter {
        font-size: 0.82rem;
        font-weight: 600;
        color: #64748B;
    }

    .qa-cta-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 1.15rem;
        min-height: 45px;
        padding: 0.62rem 1.48rem;
        border-radius: 999px;
        background: linear-gradient(135deg, #159A6C 0%, #0B6B49 100%);
        border: 0;
        color: #FFFFFF;
        font-size: 0.93rem;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 6px 16px rgba(11, 107, 73, 0.25);
        transition: filter 0.16s ease, transform 0.16s ease, box-shadow 0.16s ease;
    }

    .qa-cta-btn:hover,
    .qa-cta-btn:focus-visible {
        filter: brightness(1.05);
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 9px 20px rgba(11, 107, 73, 0.32);
    }

    /* ==================== 3. TIMELINE 6 LANGKAH "PERJALANAN PENDAFTARAN" ==================== */
    .qa-timeline {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .qa-step {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 0.9rem;
        padding: 0.7rem 0.85rem;
        border-radius: 14px;
        border: 1px solid transparent;
        transition: background-color 0.16s ease;
    }

    .qa-step.is-current {
        background: linear-gradient(135deg, #FFFDF4 0%, #FEF6DC 100%);
        border-color: #F5D28B;
        box-shadow: 0 4px 14px rgba(245, 158, 11, 0.08);
        margin: 0.15rem 0;
    }

    .qa-step.is-error {
        background: #FFF7F7;
        border-color: #FECACA;
        margin: 0.15rem 0;
    }

    /* Garis Penghubung Vertikal Antar Langkah */
    .qa-step:not(:last-child)::after {
        content: "";
        position: absolute;
        left: calc(0.85rem + 17px);
        top: calc(0.7rem + 36px);
        bottom: calc(-0.25rem - 0.7rem);
        width: 0;
        border-left: 2px dashed #CBD5E1;
        z-index: 2;
        pointer-events: none;
    }

    .qa-step.is-current:not(:last-child)::after,
    .qa-step.is-error:not(:last-child)::after {
        bottom: calc(-0.4rem - 0.7rem);
    }

    /* Langkah Selesai -> Garis Hijau Solid */
    .qa-step.is-done:not(:last-child)::after {
        border-left: 2.5px solid #10B981;
    }

    .qa-step-node {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        font-weight: 800;
        flex-shrink: 0;
        position: relative;
        z-index: 3;
        background: #F8FAFC;
        border: 1.8px solid #CBD5E1;
        color: #475569;
    }

    .qa-step.is-done .qa-step-node {
        background: #10B981;
        border-color: #10B981;
        color: #FFFFFF;
        box-shadow: 0 4px 10px rgba(16, 185, 129, 0.24);
    }

    .qa-step.is-current .qa-step-node {
        background: #FEF3C7;
        border: 2px solid #F59E0B;
        color: #B45309;
        box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.16);
    }

    .qa-step.is-error .qa-step-node {
        background: #FEE2E2;
        border-color: #DC2626;
        color: #B91C1C;
    }

    .qa-step-content {
        flex: 1 1 auto;
        min-width: 0;
        padding-top: 1px;
    }

    .qa-step-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 0.22rem;
    }

    .qa-step-title {
        font-size: 0.94rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.32;
    }

    .qa-step.is-pending .qa-step-title {
        color: #1E293B;
        font-weight: 700;
    }

    .qa-step-badge {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.2rem 0.68rem;
        border-radius: 999px;
        white-space: nowrap;
    }

    .qa-step.is-done .qa-step-badge { background: #DCFCE7; color: #15803D; }
    .qa-step.is-current .qa-step-badge { background: #FDE68A; color: #92400E; }
    .qa-step.is-error .qa-step-badge { background: #FEE2E2; color: #B91C1C; }
    .qa-step.is-pending .qa-step-badge { background: #EEF2F6; color: #64748B; }

    .qa-step-desc {
        font-size: 0.83rem;
        color: #52635A;
        line-height: 1.48;
        margin: 0;
    }

    /* ==================== RESPONSIVE BREAKPOINTS ==================== */
    @media (max-width: 1023.98px) {
        .qa-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767.98px) {
        .qa-banner {
            padding: 1.3rem 1.25rem;
            border-radius: 16px;
            flex-direction: column;
            align-items: flex-start;
        }

        .qa-banner-art {
            width: calc(100% + 2.5rem);
            max-width: none;
            margin: 0.35rem -1.25rem -1.3rem -1.25rem;
            max-height: 124px;
            overflow: hidden;
            justify-content: center;
        }

        .qa-card,
        .qa-hero-card {
            padding: 1.2rem 1.15rem;
            border-radius: 16px;
        }

        .qa-hero-flex {
            flex-direction: column;
            align-items: flex-start;
        }

        .qa-hero-art {
            width: 145px;
            align-self: center;
        }

        .qa-metrics-grid,
        .qa-info-grid,
        .qa-summary-grid {
            grid-template-columns: 1fr;
        }

        .qa-cta-btn {
            width: 100%;
        }

        .qa-step {
            padding: 0.65rem 0.65rem;
        }

        .qa-step:not(:last-child)::after {
            left: calc(0.65rem + 17px);
            top: calc(0.65rem + 36px);
        }
    }
</style>
@endpush

@section('content')
    @php
        $kondisi = $queueCondition ?? 'belum_masuk_waiting_list';
        $tglDaftarTampil = ($pendaftaran && $pendaftaran->tgl_daftar)
            ? \Carbon\Carbon::parse($pendaftaran->tgl_daftar)->format('d M Y')
            : '-';
        $tglMasukWlTampil = !empty($waitingListJoinedAt)
            ? \Carbon\Carbon::parse($waitingListJoinedAt)->format('d M Y, H.i') . ' WITA'
            : '-';
        $jadwalAwalTampil = $preferensiJadwalAwal ?: ($jadwalPembelajaran !== 'Belum ditentukan' ? $jadwalPembelajaran : '-');
        $kelompokFallback = trim(($jenisKelas !== 'Belum ditentukan' ? $jenisKelas : '') . ' ' . ($levelKelas !== 'Belum ditentukan' ? $levelKelas : ''));
        $kelompokTampil = ($kelompokKelas && $kelompokKelas !== 'Belum ditentukan')
            ? $kelompokKelas
            : ($kelompokFallback !== '' ? $kelompokFallback : 'Belum ditentukan');

        $stepsList = $queueJourneySteps ?? [];
        $totalQueueSteps = count($stepsList) ?: 6;
        $activeQueueStepNum = 1;
        foreach ($stepsList as $sIdx => $st) {
            if (in_array($st['status'] ?? '', ['current', 'error'], true)) {
                $activeQueueStepNum = $sIdx + 1;
                break;
            }
            if (($st['status'] ?? '') === 'done') {
                $activeQueueStepNum = $sIdx + 1;
            }
        }
    @endphp

    <div class="qa-wrap">
        <!-- 1. BANNER UTAMA "POSISI ANTREAN" -->
        <section class="qa-banner" aria-label="Header Posisi Antrean">
            <div class="qa-banner-content">
                <h1 class="qa-banner-title">Posisi Antrean</h1>
                <p class="qa-banner-sub">Pantau status pendaftaran, Daftar Minat, posisi Waiting List, dan perkembangan penempatan kelasmu secara langsung.</p>
            </div>

            <!-- Ilustrasi Pelajar Lintas Jenjang Memantau Jadwal & Status Antrean -->
            <div class="qa-banner-art" aria-hidden="true">
                <svg viewBox="0 0 326 160" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <!-- Cahaya latar & aksen bintang -->
                    <circle cx="176" cy="88" r="76" fill="#FFFFFF" fill-opacity="0.09"/>
                    <circle cx="52" cy="30" r="2.8" fill="#A7F3D0" fill-opacity="0.85"/>
                    <circle cx="292" cy="24" r="3" fill="#FDE047" fill-opacity="0.85"/>

                    <!-- Balon pesan kiri atas -->
                    <g transform="translate(56, 26)">
                        <rect x="0" y="0" width="32" height="22" rx="11" fill="#FFFFFF"/>
                        <polygon points="20,21 26,21 24,27" fill="#FFFFFF"/>
                        <circle cx="10" cy="11" r="2" fill="#0D9468"/>
                        <circle cx="16" cy="11" r="2" fill="#0D9468"/>
                        <circle cx="22" cy="11" r="2" fill="#0D9468"/>
                    </g>

                    <!-- Kartu kecil di belakang layar -->
                    <rect x="86" y="18" width="28" height="18" rx="4" fill="#93C5FD" fill-opacity="0.85"/>
                    <line x1="91" y1="24" x2="108" y2="24" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>
                    <line x1="91" y1="29" x2="103" y2="29" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>

                    <!-- Layar Monitor Jadwal & Status Antrean -->
                    <g transform="translate(102, 24)">
                        <rect x="0" y="0" width="124" height="84" rx="10" fill="#1E293B" stroke="#CCFBF1" stroke-width="2"/>
                        <rect x="5" y="6" width="114" height="72" rx="6" fill="#F8FAFC"/>
                        <!-- Top bar browser -->
                        <rect x="5" y="6" width="114" height="12" rx="4" fill="#E2E8F0"/>
                        <circle cx="13" cy="12" r="2.2" fill="#EF4444"/>
                        <circle cx="20" cy="12" r="2.2" fill="#F59E0B"/>
                        <circle cx="27" cy="12" r="2.2" fill="#10B981"/>
                        <!-- Baris status 1 (Selesai - Hijau) -->
                        <circle cx="20" cy="30" r="5.5" fill="#10B981"/>
                        <path d="M17.5 30L19.3 31.8L22.8 28.2" stroke="#FFFFFF" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="31" y="26" width="54" height="7" rx="3.5" fill="#A7F3D0"/>
                        <rect x="90" y="26" width="18" height="7" rx="3.5" fill="#DCFCE7"/>
                        <!-- Baris status 2 (Sedang Berlangsung - Kuning) -->
                        <circle cx="20" cy="46" r="5.5" fill="#F59E0B"/>
                        <rect x="31" y="42" width="64" height="8" rx="4" fill="#FDE68A"/>
                        <!-- Baris status 3 (Menunggu - Abu) -->
                        <circle cx="20" cy="62" r="5.5" fill="#CBD5E1"/>
                        <rect x="31" y="58.5" width="46" height="7" rx="3.5" fill="#E2E8F0"/>
                    </g>

                    <!-- Jam Dinding Mengambang Kanan Atas -->
                    <g transform="translate(212, 12)">
                        <circle cx="20" cy="20" r="18" fill="#FFFFFF" stroke="#F43F5E" stroke-width="3"/>
                        <circle cx="20" cy="20" r="14" fill="#FFF1F2"/>
                        <line x1="20" y1="20" x2="20" y2="11" stroke="#1E293B" stroke-width="2.2" stroke-linecap="round"/>
                        <line x1="20" y1="20" x2="27" y2="23" stroke="#EF4444" stroke-width="2" stroke-linecap="round"/>
                        <circle cx="20" cy="20" r="2" fill="#1E293B"/>
                    </g>

                    <!-- Buku Catatan Kecil Mengambang Kanan -->
                    <g transform="translate(262, 34) rotate(14)">
                        <rect x="0" y="0" width="24" height="30" rx="3.5" fill="#FBBF24" stroke="#FFFFFF" stroke-width="1.4"/>
                        <line x1="5" y1="8" x2="18" y2="8" stroke="#92400E" stroke-width="1.6" stroke-linecap="round"/>
                        <line x1="5" y1="14" x2="18" y2="14" stroke="#92400E" stroke-width="1.6" stroke-linecap="round"/>
                        <line x1="5" y1="20" x2="13" y2="20" stroke="#92400E" stroke-width="1.6" stroke-linecap="round"/>
                    </g>

                    <!-- 1. Pelajar SD Puteri Membawa Buku (Kiri) -->
                    <g transform="translate(46, 68)">
                        <rect x="6" y="38" width="28" height="28" rx="7" fill="#F59E0B"/>
                        <path d="M10 22C10 13 15.5 8 22 8C28.5 8 34 13 34 22V35H10V22Z" fill="#4A2E20"/>
                        <circle cx="22" cy="22" r="10.5" fill="#FED7AA"/>
                        <path d="M12 19C14.5 13 18 11 22 11C26 11 29.5 13 32 19C28.5 16.8 25.2 16 22 16C18.8 16 15.5 16.8 12 19Z" fill="#4A2E20"/>
                        <circle cx="18.8" cy="22.5" r="1.3" fill="#1E293B"/>
                        <circle cx="25.5" cy="22.5" r="1.3" fill="#1E293B"/>
                        <path d="M19.8 26.5C21.2 28 23.5 28 24.8 26.5" stroke="#9A3412" stroke-width="1.4" stroke-linecap="round"/>
                        <path d="M10 38C10 34 15 32.5 22 32.5C29 32.5 34 34 34 38V74H10V38Z" fill="#FFFFFF"/>
                        <polygon points="22,34 19.5,41 22,52 24.5,41" fill="#DC2626"/>
                        <rect x="16" y="47" width="15" height="19" rx="2.5" fill="#EF4444" stroke="#FFFFFF" stroke-width="1.1"/>
                        <rect x="11" y="72" width="22" height="20" rx="2" fill="#DC2626"/>
                    </g>

                    <!-- 2. Pelajar Berhijab Putih Menunjuk Layar (Tengah-Kiri) -->
                    <g transform="translate(86, 62)">
                        <!-- Tangan menunjuk layar -->
                        <path d="M34 45L48 34" stroke="#FED7AA" stroke-width="5.5" stroke-linecap="round"/>
                        <!-- Hijab putih -->
                        <path d="M10 25C10 14 16 8 24 8C32 8 38 14 38 25V44C38 47 32 50 24 50C16 50 10 47 10 44V25Z" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.2"/>
                        <circle cx="24" cy="24" r="9.8" fill="#FED7AA"/>
                        <circle cx="20.8" cy="24" r="1.3" fill="#1E293B"/>
                        <circle cx="27.4" cy="24" r="1.3" fill="#1E293B"/>
                        <path d="M21.8 28C23.2 29.4 25.4 29.4 26.8 28" stroke="#9A3412" stroke-width="1.4" stroke-linecap="round"/>
                        <path d="M11 45C11 41 16.5 39 24 39C31.5 39 37 41 37 45V80H11V45Z" fill="#E0F2FE"/>
                        <rect x="16" y="51" width="15" height="19" rx="2.5" fill="#3B82F6" stroke="#FFFFFF" stroke-width="1.1"/>
                        <rect x="12" y="78" width="24" height="20" rx="2" fill="#64748B"/>
                    </g>

                    <!-- 3. Pelajar Putera Kaus Kuning Menunjuk Jadwal (Tengah-Kanan) -->
                    <g transform="translate(196, 56)">
                        <path d="M14 48L0 37" stroke="#FDBA74" stroke-width="5.8" stroke-linecap="round"/>
                        <circle cx="26" cy="23" r="11.5" fill="#FDBA74"/>
                        <path d="M14.5 20C14.5 12 19.5 8 26.5 8C33.5 8 38 12.5 38 20C34.5 16.8 30.5 15.5 26 15.5C21.5 15.5 17.5 17 14.5 20Z" fill="#292524"/>
                        <circle cx="22.5" cy="23.5" r="1.4" fill="#1E293B"/>
                        <circle cx="30" cy="23.5" r="1.4" fill="#1E293B"/>
                        <path d="M23.5 27.8C25.2 29.5 28 29.5 29.6 27.8" stroke="#9A3412" stroke-width="1.5" stroke-linecap="round"/>
                        <path d="M12 43C12 38.5 18 36.5 26 36.5C34 36.5 40 38.5 40 43V86H12V43Z" fill="#FBBF24"/>
                        <rect x="18" y="53" width="16" height="20" rx="2.5" fill="#10B981" stroke="#FFFFFF" stroke-width="1.2"/>
                        <rect x="14" y="84" width="24" height="20" rx="2" fill="#1E3A8A"/>
                    </g>

                    <!-- 4. Pelajar SMA/Umum Puteri Membaca Buku Terbuka (Kanan) -->
                    <g transform="translate(242, 60)">
                        <path d="M11 24C11 13 17.5 7 26 7C34.5 7 41 13 41 24V44H11V24Z" fill="#3B2316"/>
                        <circle cx="26" cy="23" r="11" fill="#FED7AA"/>
                        <path d="M15 20C18 13.5 22 11.5 26 11.5C30 11.5 34 13.5 37 20C33.5 17.5 29.8 16.5 26 16.5C22.2 16.5 18.5 17.5 15 20Z" fill="#3B2316"/>
                        <circle cx="22.5" cy="23.5" r="1.4" fill="#1E293B"/>
                        <circle cx="29.8" cy="23.5" r="1.4" fill="#1E293B"/>
                        <path d="M23.5 27.8C25 29.2 27.6 29.2 29 27.8" stroke="#9A3412" stroke-width="1.5" stroke-linecap="round"/>
                        <path d="M12 42C12 38 18 36 26 36C34 36 40 38 40 42V84H12V42Z" fill="#FFFFFF"/>
                        <polygon points="26,37 23,44 26,55 29,44" fill="#EF4444"/>
                        <!-- Buku terbuka merah -->
                        <path d="M10 53L26 49V71L10 74V53Z" fill="#F87171" stroke="#FFFFFF" stroke-width="1.2"/>
                        <path d="M42 53L26 49V71L42 74V53Z" fill="#EF4444" stroke="#FFFFFF" stroke-width="1.2"/>
                        <rect x="13" y="82" width="26" height="18" rx="2" fill="#475569"/>
                    </g>
                </svg>
            </div>
        </section>

        @include('partials.flash-alerts')

        <div class="qa-grid">
            <!-- KOLOM KIRI: KARTU KONDISI UTAMA & DETAIL INFORMASI -->
            <div class="qa-col">
                @if($kondisi === 'sudah_ditempatkan')
                    <!-- =============================================================== -->
                    <!-- KONDISI 5: SISWA SUDAH DITEMPATKAN OLEH OWNER                   -->
                    <!-- =============================================================== -->
                    <section class="qa-hero-card qa-hero-card--green" aria-label="Status Penempatan Kelas">
                        <span class="qa-pill qa-pill--green">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            <span>Sudah Ditempatkan</span>
                        </span>
                        <h2 class="qa-hero-title">Selamat! Kamu Mendapatkan Penempatan Kelas.</h2>
                        <p class="qa-hero-desc">
                            Owner IEC telah menetapkan penempatan kelasmu. Silakan periksa detail kelas di bawah ini dan selesaikan konfirmasi keikutsertaan.
                        </p>
                        <a href="{{ route('siswa.konfirmasi') }}" class="qa-cta-btn">
                            <span>Lihat Konfirmasi Kelas</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </section>

                    <section class="qa-card" aria-label="Detail Penempatan Kelas">
                        <div class="qa-section-head">
                            <h3 class="qa-section-title">
                                <i class="bi bi-mortarboard" aria-hidden="true"></i>
                                <span>Detail Penempatan Kelas</span>
                            </h3>
                        </div>
                        <div class="qa-info-grid">
                            <div class="qa-info-item">
                                <div class="qa-info-label">Jenis Kelas</div>
                                <div class="qa-info-val">{{ $jenisKelas }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Level</div>
                                <div class="qa-info-val">{{ $levelKelas }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Jadwal</div>
                                <div class="qa-info-val">{{ $jadwalPembelajaran }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Status Konfirmasi Kelas</div>
                                <div class="qa-info-val">{{ $konfirmasi ? 'Sudah Dikonfirmasi (' . $konfirmasi->status_konfirmasi . ')' : 'Menunggu Konfirmasi' }}</div>
                            </div>
                        </div>
                    </section>

                @elseif($kondisi === 'menunggu_pembukaan_kelas')
                    <!-- =============================================================== -->
                    <!-- KONDISI 2: SISWA MEMILIH OPSI B (DAFTAR MINAT, BUKAN WL)        -->
                    <!-- =============================================================== -->
                    <section class="qa-hero-card qa-hero-card--amber" aria-label="Status Daftar Minat">
                        <div class="qa-hero-flex">
                            <div class="qa-hero-body">
                                <span class="qa-pill qa-pill--amber">
                                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                                    <span>Menunggu Pembukaan Kelas</span>
                                </span>
                                <h2 class="qa-hero-title">Kamu Terdaftar dalam Daftar Minat</h2>
                                <p class="qa-hero-desc">
                                    Pilihanmu sudah tercatat. Saat ini kamu sedang menunggu informasi pembukaan kelas dari IEC. IEC akan mempertimbangkan pembukaan kelas berdasarkan jumlah peminat, kapasitas, ketersediaan pengajar, dan kondisi operasional.
                                </p>
                            </div>
                            <div class="qa-hero-art" aria-hidden="true">
                                <svg viewBox="0 0 180 150" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <ellipse cx="92" cy="136" rx="68" ry="8" fill="#E9D5A1" fill-opacity="0.55"/>
                                    <!-- Kalender Kiri Atas -->
                                    <g transform="translate(14, 16) rotate(-8)">
                                        <rect x="0" y="6" width="46" height="40" rx="7" fill="#FFFFFF" stroke="#E2D5B5" stroke-width="1.5"/>
                                        <path d="M0 13C0 9.134 3.134 6 7 6H39C42.866 6 46 9.134 46 13V18H0V13Z" fill="#EF4444"/>
                                        <rect x="10" y="1" width="4" height="10" rx="2" fill="#64748B"/>
                                        <rect x="32" y="1" width="4" height="10" rx="2" fill="#64748B"/>
                                        <rect x="8" y="24" width="7" height="6" rx="1.5" fill="#CBD5E1"/>
                                        <rect x="19" y="24" width="7" height="6" rx="1.5" fill="#F59E0B"/>
                                        <rect x="30" y="24" width="7" height="6" rx="1.5" fill="#CBD5E1"/>
                                        <rect x="8" y="34" width="7" height="6" rx="1.5" fill="#CBD5E1"/>
                                        <rect x="19" y="34" width="7" height="6" rx="1.5" fill="#CBD5E1"/>
                                    </g>
                                    <!-- Stopwatch Kanan Atas -->
                                    <g transform="translate(122, 14)">
                                        <rect x="17" y="0" width="10" height="5" rx="2" fill="#475569"/>
                                        <circle cx="22" cy="26" r="20" fill="#FFFFFF" stroke="#3B82F6" stroke-width="3.2"/>
                                        <circle cx="22" cy="26" r="15" fill="#EFF6FF"/>
                                        <line x1="22" y1="26" x2="22" y2="16" stroke="#1E3A8A" stroke-width="2.2" stroke-linecap="round"/>
                                        <line x1="22" y1="26" x2="30" y2="26" stroke="#F59E0B" stroke-width="2.2" stroke-linecap="round"/>
                                    </g>
                                    <!-- Jam Pasir Utama di Tengah -->
                                    <g transform="translate(64, 30)">
                                        <rect x="2" y="0" width="52" height="7" rx="3.5" fill="#D97706"/>
                                        <rect x="2" y="95" width="52" height="7" rx="3.5" fill="#D97706"/>
                                        <line x1="8" y1="7" x2="8" y2="95" stroke="#F59E0B" stroke-width="2.5"/>
                                        <line x1="48" y1="7" x2="48" y2="95" stroke="#F59E0B" stroke-width="2.5"/>
                                        <path d="M12 7H44C44 29 33 44 28 51C23 44 12 29 12 7Z" fill="#FFFFFF" fill-opacity="0.88" stroke="#CBD5E1" stroke-width="1.5"/>
                                        <path d="M17 24H39C36.5 36 31 44 28 49C25 44 19.5 36 17 24Z" fill="#FBBF24"/>
                                        <path d="M12 95H44C44 73 33 58 28 51C23 58 12 73 12 95Z" fill="#FFFFFF" fill-opacity="0.88" stroke="#CBD5E1" stroke-width="1.5"/>
                                        <path d="M15 94H41C39 81 33 73 28 70C23 73 17 81 15 94Z" fill="#F59E0B"/>
                                        <line x1="28" y1="50" x2="28" y2="72" stroke="#F59E0B" stroke-width="2" stroke-dasharray="2 2"/>
                                    </g>
                                </svg>
                            </div>
                        </div>
                    </section>

                    <section class="qa-card" aria-label="Informasi Daftar Minat">
                        <div class="qa-section-head">
                            <h3 class="qa-section-title">
                                <i class="bi bi-bookmark-star" aria-hidden="true"></i>
                                <span>Informasi Daftar Minat</span>
                            </h3>
                        </div>
                        <div class="qa-info-grid">
                            <div class="qa-info-item">
                                <div class="qa-info-label">Jenis Kelas</div>
                                <div class="qa-info-val">{{ $jenisKelas }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Level</div>
                                <div class="qa-info-val">{{ $levelKelas }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Jadwal Pilihan Awal</div>
                                <div class="qa-info-val">{{ $jadwalAwalTampil }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Status Daftar Minat</div>
                                <div class="qa-info-val text-warning-emphasis">Menunggu Pembukaan Kelas</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Tanggal Pendaftaran</div>
                                <div class="qa-info-val">{{ $tglDaftarTampil }}</div>
                            </div>
                        </div>
                    </section>

                @elseif($kondisi === 'menunggu_keputusan_owner')
                    <!-- =============================================================== -->
                    <!-- KONDISI 4: MASUK WL & SAW SUDAH DIHITUNG — MENUNGGU OWNER       -->
                    <!-- =============================================================== -->
                    <section class="qa-hero-card qa-hero-card--blue" aria-label="Menunggu Penempatan Owner">
                        <span class="qa-pill qa-pill--blue">
                            <i class="bi bi-shield-check" aria-hidden="true"></i>
                            <span>Menunggu Penempatan</span>
                        </span>
                        <h2 class="qa-hero-title">Penempatan Kelas Sedang Diproses</h2>
                        <p class="qa-hero-desc">
                            Data antreanmu sedang diproses. Owner IEC akan menentukan penempatan berdasarkan hasil prioritas dan ketersediaan kelas.
                        </p>

                        <div class="qa-metrics-grid">
                            <div class="qa-metric-box">
                                <div class="qa-metric-label">Nomor Antrean Waiting List</div>
                                <div class="qa-metric-val">#{{ $waitingListQueueNumber }} <span style="font-size: 0.95rem; color: #5C6B63; font-weight: 600;">dari {{ $queueTotal }}</span></div>
                                <div class="qa-metric-sub">Urutan masuk resmi pada kelompok kelas ini</div>
                            </div>
                            <div class="qa-metric-box">
                                <div class="qa-metric-label">Peringkat Prioritas SAW</div>
                                <div class="qa-metric-val">Peringkat #{{ $sawRank }}</div>
                                <div class="qa-metric-sub">{{ $queueAhead }} pendaftar di depan &bull; {{ $queueBehind }} setelah Anda</div>
                            </div>
                        </div>
                    </section>

                    <section class="qa-card" aria-label="Detail Antrean Waiting List">
                        <div class="qa-section-head">
                            <h3 class="qa-section-title">
                                <i class="bi bi-list-ol" aria-hidden="true"></i>
                                <span>Detail Kelompok Antrean</span>
                            </h3>
                        </div>
                        <div class="qa-info-grid">
                            <div class="qa-info-item">
                                <div class="qa-info-label">Kelompok Kelas</div>
                                <div class="qa-info-val">{{ $kelompokTampil }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Jenis Kelas &amp; Level</div>
                                <div class="qa-info-val">{{ $jenisKelas }} &bull; {{ $levelKelas }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Jadwal</div>
                                <div class="qa-info-val">{{ $jadwalPembelajaran }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Tanggal Masuk Waiting List</div>
                                <div class="qa-info-val">{{ $tglMasukWlTampil }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Status Antrean</div>
                                <div class="qa-info-val text-iec">Menunggu Keputusan Penempatan Owner</div>
                            </div>
                        </div>
                    </section>

                @elseif($kondisi === 'masuk_waiting_list')
                    <!-- =============================================================== -->
                    <!-- KONDISI 3: RESMI MASUK WAITING LIST (SAW BELUM DIHITUNG)        -->
                    <!-- =============================================================== -->
                    <section class="qa-hero-card qa-hero-card--green" aria-label="Posisi Antrean Saya">
                        <span class="qa-pill qa-pill--green">
                            <i class="bi bi-list-check" aria-hidden="true"></i>
                            <span>Terdaftar di Waiting List</span>
                        </span>
                        <h2 class="qa-hero-title">Posisi Antrean Saya</h2>
                        <p class="qa-hero-desc">
                            Pembayaranmu sudah dikonfirmasi final dan kamu resmi masuk Waiting List IEC. Proses perhitungan prioritas SAW untuk kelompok kelas ini belum dilakukan.
                        </p>

                        <div class="qa-metrics-grid">
                            <div class="qa-metric-box">
                                <div class="qa-metric-label">Nomor Antrean Waiting List</div>
                                <div class="qa-metric-val">#{{ $waitingListQueueNumber }} <span style="font-size: 0.95rem; color: #5C6B63; font-weight: 600;">dari {{ $queueTotal }}</span></div>
                                <div class="qa-metric-sub">{{ $queueAhead }} pendaftar di depan &bull; {{ $queueBehind }} setelah Anda</div>
                            </div>
                            <div class="qa-metric-box">
                                <div class="qa-metric-label">Status Prioritas SAW</div>
                                <div class="qa-metric-val" style="font-size: 1.15rem; color: #92400E;">Belum Dihitung</div>
                                <div class="qa-metric-sub">Hasil prioritas akan muncul setelah perhitungan SAW dijalankan</div>
                            </div>
                        </div>
                    </section>

                    <section class="qa-card" aria-label="Detail Antrean Waiting List">
                        <div class="qa-section-head">
                            <h3 class="qa-section-title">
                                <i class="bi bi-card-list" aria-hidden="true"></i>
                                <span>Detail Antrean Waiting List</span>
                            </h3>
                        </div>
                        <div class="qa-info-grid">
                            <div class="qa-info-item">
                                <div class="qa-info-label">Kelompok Kelas</div>
                                <div class="qa-info-val">{{ $kelompokTampil }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Jenis Kelas</div>
                                <div class="qa-info-val">{{ $jenisKelas }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Level</div>
                                <div class="qa-info-val">{{ $levelKelas }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Jadwal</div>
                                <div class="qa-info-val">{{ $jadwalPembelajaran }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Tanggal Masuk Waiting List</div>
                                <div class="qa-info-val">{{ $tglMasukWlTampil }}</div>
                            </div>
                            <div class="qa-info-item">
                                <div class="qa-info-label">Status Antrean</div>
                                <div class="qa-info-val text-iec">Menunggu dalam Waiting List</div>
                            </div>
                        </div>
                    </section>

                @else
                    <!-- =============================================================== -->
                    <!-- KONDISI 1: BELUM MASUK WAITING LIST                             -->
                    <!-- =============================================================== -->
                    <section class="qa-hero-card qa-hero-card--amber" aria-label="Belum Masuk Waiting List">
                        <div class="qa-hero-flex">
                            <div class="qa-hero-body">
                                <span class="qa-pill qa-pill--amber">Belum Masuk Waiting List</span>
                                <h2 class="qa-hero-title">Menunggu Proses Pendaftaran</h2>
                                <p class="qa-hero-desc">
                                    @if(($paymentCondition ?? '') === 'menunggu_konfirmasi_owner')
                                        Pemeriksaan awal pembayaranmu oleh Admin sudah selesai. Kamu akan masuk Waiting List setelah Owner IEC memberikan konfirmasi akhir penerimaan dana.
                                    @elseif(($paymentCondition ?? '') === 'menunggu_verifikasi')
                                        Bukti pembayaranmu sedang diperiksa oleh Admin IEC. Nomor antrean Waiting List akan aktif setelah pembayaran dikonfirmasi final oleh Owner.
                                    @elseif(($paymentCondition ?? '') === 'perlu_perbaikan')
                                        Bukti pembayaranmu memerlukan perbaikan. Silakan unggah ulang bukti pembayaran yang sesuai agar dapat masuk Waiting List.
                                    @else
                                        Data pendaftaranmu sudah diterima. Saat ini proses selanjutnya sedang menunggu penawaran dan penempatan kelas dari IEC.
                                    @endif
                                </p>

                                @if(in_array($stateKey, ['menunggu_pembayaran', 'perlu_perbaikan_pembayaran'], true))
                                    <a href="{{ route('siswa.pembayaran') }}" class="qa-cta-btn">
                                        <span>Lanjut ke Pembayaran</span>
                                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                @elseif($stateKey === 'menunggu_keputusan_siswa' || ($latestOffer && $latestOffer->status_penawaran === 'Menunggu Respons Siswa'))
                                    <a href="{{ route('siswa.penawaran-jadwal') }}" class="qa-cta-btn">
                                        <span>Lihat Penawaran Jadwal</span>
                                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </div>

                            <!-- Ilustrasi Jam Pasir, Kalender, Jam & Pelajar -->
                            <div class="qa-hero-art" aria-hidden="true">
                                <svg viewBox="0 0 186 154" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <!-- Bayangan dasar -->
                                    <ellipse cx="94" cy="140" rx="74" ry="8" fill="#E8D2A0" fill-opacity="0.58"/>

                                    <!-- Kalender di Kiri Atas -->
                                    <g transform="translate(12, 16) rotate(-7)">
                                        <rect x="0" y="6" width="46" height="39" rx="7" fill="#FFFFFF" stroke="#E4D6B8" stroke-width="1.5"/>
                                        <path d="M0 13C0 9.134 3.134 6 7 6H39C42.866 6 46 9.134 46 13V17.5H0V13Z" fill="#EF4444"/>
                                        <rect x="10" y="1" width="4" height="9" rx="2" fill="#64748B"/>
                                        <rect x="32" y="1" width="4" height="9" rx="2" fill="#64748B"/>
                                        <rect x="8" y="23" width="7" height="5.5" rx="1.5" fill="#CBD5E1"/>
                                        <rect x="19" y="23" width="7" height="5.5" rx="1.5" fill="#F59E0B"/>
                                        <rect x="30" y="23" width="7" height="5.5" rx="1.5" fill="#CBD5E1"/>
                                        <rect x="8" y="32" width="7" height="5.5" rx="1.5" fill="#CBD5E1"/>
                                        <rect x="19" y="32" width="7" height="5.5" rx="1.5" fill="#CBD5E1"/>
                                    </g>

                                    <!-- Stopwatch Biru di Kanan Atas -->
                                    <g transform="translate(126, 12)">
                                        <rect x="17" y="0" width="10" height="5" rx="2" fill="#475569"/>
                                        <circle cx="22" cy="25" r="19" fill="#FFFFFF" stroke="#3B82F6" stroke-width="3"/>
                                        <circle cx="22" cy="25" r="14.5" fill="#EFF6FF"/>
                                        <line x1="22" y1="25" x2="22" y2="15.5" stroke="#1E3A8A" stroke-width="2.2" stroke-linecap="round"/>
                                        <line x1="22" y1="25" x2="29.5" y2="25" stroke="#F59E0B" stroke-width="2.2" stroke-linecap="round"/>
                                        <circle cx="22" cy="25" r="2" fill="#1E3A8A"/>
                                    </g>

                                    <!-- Jam Pasir Emas di Tengah -->
                                    <g transform="translate(68, 28)">
                                        <rect x="2" y="0" width="52" height="7" rx="3.5" fill="#D97706"/>
                                        <rect x="2" y="98" width="52" height="7" rx="3.5" fill="#D97706"/>
                                        <line x1="8" y1="7" x2="8" y2="98" stroke="#F59E0B" stroke-width="2.4"/>
                                        <line x1="48" y1="7" x2="48" y2="98" stroke="#F59E0B" stroke-width="2.4"/>
                                        <path d="M12 7H44C44 29 33 45 28 52C23 45 12 29 12 7Z" fill="#FFFFFF" fill-opacity="0.9" stroke="#CBD5E1" stroke-width="1.5"/>
                                        <path d="M17 25H39C36.5 37 31 45 28 50C25 45 19.5 37 17 25Z" fill="#FBBF24"/>
                                        <path d="M12 98H44C44 76 33 60 28 53C23 60 12 76 12 98Z" fill="#FFFFFF" fill-opacity="0.9" stroke="#CBD5E1" stroke-width="1.5"/>
                                        <path d="M15 97H41C39 83 33 75 28 72C23 75 17 83 15 97Z" fill="#F59E0B"/>
                                        <line x1="28" y1="51" x2="28" y2="74" stroke="#F59E0B" stroke-width="2" stroke-dasharray="2.5 2"/>
                                    </g>

                                    <!-- Pelajar SD & SMP di Kiri Jam Pasir -->
                                    <g transform="translate(14, 72)">
                                        <circle cx="14" cy="14" r="7" fill="#FED7AA"/>
                                        <path d="M7 13C7 8.5 10 6 14 6C18 6 21 8.5 21 13H7Z" fill="#4A2E20"/>
                                        <rect x="7" y="22" width="14" height="24" rx="4" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1"/>
                                        <rect x="8" y="42" width="12" height="16" rx="2" fill="#DC2626"/>
                                        <rect x="11" y="27" width="9" height="11" rx="1.5" fill="#EF4444"/>
                                    </g>
                                    <g transform="translate(38, 66)">
                                        <circle cx="14" cy="14" r="7.5" fill="#FED7AA"/>
                                        <path d="M6.5 13C6.5 8 10 5.5 14 5.5C18 5.5 21.5 8 21.5 13H6.5Z" fill="#292524"/>
                                        <rect x="7" y="22" width="14" height="26" rx="4" fill="#DBEAFE"/>
                                        <rect x="8" y="45" width="12" height="19" rx="2" fill="#1E3A8A"/>
                                        <rect x="10" y="28" width="9" height="11" rx="1.5" fill="#3B82F6"/>
                                    </g>

                                    <!-- Pelajar Putera di Kanan Jam Pasir -->
                                    <g transform="translate(136, 64)">
                                        <path d="M6 26L-3 18" stroke="#FDBA74" stroke-width="4" stroke-linecap="round"/>
                                        <circle cx="16" cy="14" r="7.8" fill="#FDBA74"/>
                                        <path d="M8.5 12.5C8.5 7.5 12 5 16 5C20 5 23.5 7.5 23.5 12.5H8.5Z" fill="#292524"/>
                                        <rect x="8" y="23" width="16" height="27" rx="4" fill="#FBBF24"/>
                                        <rect x="10" y="48" width="12" height="18" rx="2" fill="#1E293B"/>
                                    </g>
                                </svg>
                            </div>
                        </div>
                    </section>

                    <section class="qa-card" aria-label="Ringkasan Status Pendaftaran">
                        <div class="qa-section-head">
                            <h3 class="qa-section-title">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                <span>Ringkasan Status Saat Ini</span>
                            </h3>
                            <span class="qa-status-chip">Belum Masuk Antrean</span>
                        </div>
                        <div class="qa-summary-grid">
                            @if($jenisKelas !== 'Belum ditentukan')
                                <div class="qa-summary-box qa-summary-box--purple">
                                    <span class="qa-summary-icon qa-summary-icon--purple" aria-hidden="true">
                                        <i class="bi bi-mortarboard"></i>
                                    </span>
                                    <div class="qa-summary-label">Jenis Kelas</div>
                                    <div class="qa-summary-val">{{ $jenisKelas }}</div>
                                </div>
                            @endif
                            @if($levelKelas !== 'Belum ditentukan')
                                <div class="qa-summary-box qa-summary-box--blue">
                                    <span class="qa-summary-icon qa-summary-icon--blue" aria-hidden="true">
                                        <i class="bi bi-bar-chart-line"></i>
                                    </span>
                                    <div class="qa-summary-label">Level</div>
                                    <div class="qa-summary-val">{{ $levelKelas }}</div>
                                </div>
                            @endif
                            <div class="qa-summary-box qa-summary-box--amber">
                                <span class="qa-summary-icon qa-summary-icon--amber" aria-hidden="true">
                                    <i class="bi bi-calendar2-week"></i>
                                </span>
                                <div class="qa-summary-label">Status Penempatan</div>
                                <div class="qa-summary-val">{{ $statusPendaftaran ?? 'Menunggu Proses' }}</div>
                            </div>
                            @if($hasOwnerPlacement || in_array($paymentCondition ?? '', ['menunggu_verifikasi', 'menunggu_konfirmasi_owner', 'perlu_perbaikan'], true))
                                <div class="qa-summary-box qa-summary-box--green">
                                    <span class="qa-summary-icon qa-summary-icon--green" aria-hidden="true">
                                        <i class="bi bi-credit-card"></i>
                                    </span>
                                    <div class="qa-summary-label">Status Pembayaran</div>
                                    <div class="qa-summary-val">{{ $statusPembayaran }}</div>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif
            </div>

            <!-- 3. KOLOM KANAN: TIMELINE 6 LANGKAH PERJALANAN PENDAFTARAN -->
            <aside class="qa-col">
                <section class="qa-card" aria-label="Perjalanan Pendaftaran">
                    <div class="qa-section-head">
                        <h3 class="qa-section-title">
                            <i class="bi bi-signpost-split" aria-hidden="true"></i>
                            <span>Perjalanan Pendaftaran</span>
                        </h3>
                        <span class="qa-step-counter">Langkah {{ $activeQueueStepNum }} dari {{ $totalQueueSteps }}</span>
                    </div>

                    <ol class="qa-timeline">
                        @foreach($stepsList as $idx => $step)
                            <li class="qa-step is-{{ $step['status'] }}">
                                <div class="qa-step-node" aria-hidden="true">
                                    @if($step['status'] === 'done')
                                        <i class="bi bi-check-lg"></i>
                                    @elseif($step['status'] === 'error')
                                        <i class="bi bi-exclamation-lg"></i>
                                    @else
                                        {{ $idx + 1 }}
                                    @endif
                                </div>
                                <div class="qa-step-content">
                                    <div class="qa-step-top">
                                        <span class="qa-step-title">{{ $step['title'] }}</span>
                                        <span class="qa-step-badge">{{ $step['badge'] }}</span>
                                    </div>
                                    <p class="qa-step-desc">{{ $step['desc'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </aside>
        </div>
    </div>
@endsection
