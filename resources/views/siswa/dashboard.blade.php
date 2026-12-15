@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa — International English Course')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .sd-wrap {
        width: 100%;
        max-width: 100%;
        margin: 0;
        padding-top: 0.45rem;
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
    }

    /* ==================== 1. WELCOME BANNER ==================== */
    .sd-welcome-banner {
        position: relative;
        overflow: hidden;
        border-radius: 20px;
        background:
            radial-gradient(circle at 76% 35%, rgba(52, 211, 153, 0.25) 0%, rgba(13, 110, 78, 0) 54%),
            linear-gradient(135deg, #0D6E4E 0%, #128961 52%, #16A371 100%);
        border: 1px solid rgba(255, 255, 255, 0.16);
        padding: 1.7rem 2rem;
        min-height: 154px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        box-shadow: 0 12px 30px rgba(13, 110, 78, 0.18);
    }

    .sd-welcome-banner::before {
        content: '';
        position: absolute;
        width: 280px;
        height: 280px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.06);
        right: 22%;
        bottom: -140px;
        pointer-events: none;
    }

    .sd-welcome-content {
        position: relative;
        z-index: 2;
        max-width: 560px;
        min-width: 0;
        padding: 0.15rem 0;
    }

    .sd-welcome-name {
        font-size: clamp(1.45rem, 1.8vw + 0.95rem, 1.98rem);
        font-weight: 800;
        color: #FFFFFF;
        line-height: 1.25;
        letter-spacing: -0.02em;
        margin: 0 0 0.38rem 0;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .sd-welcome-sub {
        font-size: clamp(0.88rem, 0.25vw + 0.83rem, 0.96rem);
        color: rgba(255, 255, 255, 0.9);
        line-height: 1.5;
        margin: 0;
    }

    .sd-jenjang-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 0.8rem;
        padding: 0.32rem 0.88rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.18);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #FFFFFF;
        font-size: clamp(0.75rem, 0.15vw + 0.72rem, 0.82rem);
        font-weight: 700;
    }

    .sd-welcome-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 310px;
        max-width: 44%;
        margin: -0.4rem -0.8rem -1.7rem 0;
        align-self: flex-end;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .sd-welcome-art svg {
        width: 100%;
        height: auto;
        max-height: 152px;
        display: block;
    }

    /* ==================== 2. BARIS UTAMA: TINDAK LANJUT & INFORMASI KELAS ==================== */
    .sd-top-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.32fr) minmax(0, 1fr);
        gap: 1.15rem;
        align-items: stretch;
    }

    /* Kartu Tindak Lanjut Pendaftaran (Krem Amber + Ilustrasi Kalender) */
    .sd-action-card {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background: linear-gradient(135deg, #FFFBEB 0%, #FEF6DC 55%, #FEF3C7 100%);
        border: 1px solid #F9E0A8;
        border-left: 5px solid #F59E0B;
        padding: 1.45rem 1.65rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.15rem;
        box-shadow: 0 6px 18px rgba(245, 158, 11, 0.08);
    }

    .sd-action-card.tone-green {
        background: linear-gradient(135deg, #F4FBF6 0%, #E9F7EE 100%);
        border-color: #CBE7D6;
        border-left-color: #097A4A;
        box-shadow: 0 4px 14px rgba(9, 122, 74, 0.05);
    }

    .sd-action-card.tone-red {
        background: linear-gradient(135deg, #FFF9F9 0%, #FEF0F0 100%);
        border-color: #F4D2D2;
        border-left-color: #DC2626;
        box-shadow: 0 4px 14px rgba(220, 38, 38, 0.04);
    }

    .sd-action-body {
        position: relative;
        z-index: 2;
        flex: 1 1 auto;
        min-width: 0;
    }

    .sd-action-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.32rem 0.92rem;
        border-radius: 999px;
        font-size: clamp(0.76rem, 0.15vw + 0.72rem, 0.83rem);
        font-weight: 700;
        line-height: 1.2;
        background: #F59E0B;
        color: #FFFFFF;
    }

    .sd-action-pill.tone-green {
        background: #097A4A;
        color: #FFFFFF;
    }

    .sd-action-pill.tone-red {
        background: #DC2626;
        color: #FFFFFF;
    }

    .sd-action-title {
        font-size: clamp(1.125rem, 0.8vw + 0.9rem, 1.38rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.28;
        letter-spacing: -0.015em;
        margin: 0.7rem 0 0.42rem 0;
    }

    .sd-action-desc {
        font-size: clamp(0.88rem, 0.22vw + 0.84rem, 0.96rem);
        color: #4A5A52;
        line-height: 1.5;
        margin: 0;
        max-width: 430px;
    }

    .sd-deadline-note {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 0.65rem;
        padding: 0.3rem 0.75rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.78);
        border: 1px solid #F0D59B;
        color: #92400E;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .sd-wl-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 0.7rem;
        padding: 0.36rem 0.85rem;
        border-radius: 999px;
        background: #E4F5EB;
        border: 1px solid #C4E6D2;
        color: #085A34;
        font-size: 0.82rem;
        font-weight: 700;
    }

    .sd-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 1.05rem;
        min-height: 44px;
        padding: 0.6rem 1.45rem;
        border-radius: 999px;
        background: linear-gradient(135deg, #159A6C 0%, #0B6B49 100%);
        color: #FFFFFF;
        font-size: clamp(0.88rem, 0.2vw + 0.84rem, 0.94rem);
        font-weight: 700;
        text-decoration: none;
        border: 0;
        box-shadow: 0 6px 16px rgba(11, 107, 73, 0.25);
        transition: filter 0.16s ease, transform 0.16s ease, box-shadow 0.16s ease;
        white-space: nowrap;
    }

    .sd-action-btn:hover,
    .sd-action-btn:focus-visible {
        filter: brightness(1.05);
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 9px 20px rgba(11, 107, 73, 0.32);
    }

    .sd-calendar-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 126px;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    .sd-calendar-art svg {
        width: 100%;
        height: auto;
        display: block;
    }

    /* Kartu Informasi Kelas */
    .sd-card {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 18px;
        padding: 1.4rem 1.6rem;
        box-shadow: 0 4px 14px rgba(19, 42, 31, 0.035);
    }

    .sd-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 1.15rem;
    }

    .sd-card-title {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-size: clamp(1.0625rem, 0.6vw + 0.92rem, 1.22rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.3;
        margin: 0;
    }

    .sd-card-title i {
        color: #097A4A;
        font-size: 1.18rem;
        flex-shrink: 0;
    }

    .sd-badge-soft {
        display: inline-flex;
        align-items: center;
        padding: 0.3rem 0.85rem;
        border-radius: 999px;
        background: #E8F6EE;
        color: #097A4A;
        font-size: clamp(0.75rem, 0.15vw + 0.72rem, 0.82rem);
        font-weight: 700;
        line-height: 1.2;
    }

    .sd-badge-step {
        display: inline-flex;
        align-items: center;
        padding: 0.3rem 0.85rem;
        border-radius: 999px;
        background: #F1F5F9;
        color: #334155;
        font-size: clamp(0.76rem, 0.15vw + 0.72rem, 0.82rem);
        font-weight: 700;
        line-height: 1.2;
    }

    .sd-class-info-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.72rem;
        align-items: stretch;
        padding-top: 0.15rem;
    }

    .sd-class-info-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 1rem 0.65rem;
        border-radius: 14px;
        min-width: 0;
        position: relative;
        border: 1px solid transparent;
    }

    .sd-class-info-item--purple {
        background: #F6F1FF;
        border-color: #EAE0FF;
    }

    .sd-class-info-item--blue {
        background: #EFF6FF;
        border-color: #DCEAFE;
    }

    .sd-class-info-item--mint {
        background: #EAFBF3;
        border-color: #CFF2E1;
    }

    .sd-class-info-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.38rem;
        margin-bottom: 0.45rem;
    }

    .sd-class-info-item--purple .sd-class-info-icon { color: #8B5CF6; }
    .sd-class-info-item--blue .sd-class-info-icon { color: #2563EB; }
    .sd-class-info-item--mint .sd-class-info-icon { color: #0D9468; }

    .sd-class-info-val {
        font-size: clamp(0.86rem, 0.18vw + 0.82rem, 0.95rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.35;
        overflow-wrap: break-word;
    }

    .sd-class-info-label {
        font-size: 0.74rem;
        font-weight: 600;
        color: #64748B;
        margin-top: 0.24rem;
    }

    /* ==================== 3. PERJALANAN PENDAFTARAN (6 TAHAP) ==================== */
    .sd-stepper {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0.45rem;
        position: relative;
        padding: 0.45rem 0 0.2rem;
    }

    .sd-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 0.58rem;
        position: relative;
        min-width: 0;
    }

    .sd-step:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 18px;
        left: calc(50% + 22px);
        right: calc(-50% + 22px);
        height: 3px;
        border-radius: 999px;
        background: #E2EAE5;
        z-index: 0;
    }

    .sd-step.is-done:not(:last-child)::after {
        background: #10B981;
    }

    .sd-step-circle {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.86rem;
        border: 2px solid #E2E8F0;
        background: #F1F5F9;
        color: #64748B;
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        transition: box-shadow 0.2s ease, transform 0.2s ease;
    }

    .sd-step.is-done .sd-step-circle {
        background: #10B981;
        border-color: #10B981;
        color: #FFFFFF;
        box-shadow: 0 4px 10px rgba(16, 185, 129, 0.24);
    }

    .sd-step.is-current .sd-step-circle {
        background: #FFFFFF;
        border: 2.5px solid #10B981;
        color: #0D6E4E;
        box-shadow: 0 0 0 6px rgba(16, 185, 129, 0.2), 0 4px 12px rgba(13, 148, 104, 0.16);
    }

    .sd-step.is-error .sd-step-circle {
        background: #FEE2E2;
        border-color: #DC2626;
        color: #B91C1C;
    }

    .sd-step-label {
        font-size: clamp(0.8rem, 0.15vw + 0.76rem, 0.88rem);
        font-weight: 600;
        color: #64748B;
        line-height: 1.3;
        overflow-wrap: break-word;
    }

    .sd-step.is-done .sd-step-label {
        color: #334155;
        font-weight: 600;
    }

    .sd-step.is-current .sd-step-label {
        color: #132A3A;
        font-weight: 800;
    }

    .sd-step.is-error .sd-step-label {
        color: #B91C1C;
        font-weight: 800;
    }

    .sd-stepper-note {
        margin-top: 0.95rem;
        padding-top: 0.85rem;
        border-top: 1px solid #ECF3EE;
        font-size: 0.86rem;
        color: #46584E;
        display: flex;
        align-items: flex-start;
        gap: 8px;
        line-height: 1.5;
    }

    /* ==================== 4. AKSES CEPAT (4 KARTU PASTEL) ==================== */
    .sd-quick-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.95rem;
    }

    .sd-quick-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.8rem;
        padding: 1.1rem 1.15rem;
        border-radius: 16px;
        text-decoration: none;
        color: #132A3A;
        border: 1px solid transparent;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        min-height: 108px;
    }

    .sd-quick-item:hover,
    .sd-quick-item:focus-visible {
        transform: translateY(-3px);
        box-shadow: 0 10px 22px rgba(19, 42, 31, 0.08);
        color: #132A3A;
    }

    .sd-quick-item--green-soft {
        background: #ECFBF3;
        border-color: #D2F4E2;
    }

    .sd-quick-item--amber-soft {
        background: #FFF8EB;
        border-color: #FCE9C3;
    }

    .sd-quick-item--blue-soft {
        background: #EDF7FF;
        border-color: #D5EBFE;
    }

    .sd-quick-item--purple-soft {
        background: #F6F0FF;
        border-color: #E7DBFF;
    }

    .sd-quick-item--disabled {
        opacity: 0.72;
        cursor: default;
        pointer-events: none;
    }

    .sd-quick-left {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.55rem;
        min-width: 0;
    }

    .sd-quick-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        color: #FFFFFF;
        flex-shrink: 0;
    }

    .sd-quick-icon-box--green { background: #10B981; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.24); }
    .sd-quick-icon-box--amber { background: #F59E0B; box-shadow: 0 4px 10px rgba(245, 158, 11, 0.24); }
    .sd-quick-icon-box--blue  { background: #0EA5E9; box-shadow: 0 4px 10px rgba(14, 165, 233, 0.24); }
    .sd-quick-icon-box--purple{ background: #9333EA; box-shadow: 0 4px 10px rgba(147, 51, 234, 0.24); }

    .sd-quick-label {
        display: block;
        font-size: clamp(0.88rem, 0.2vw + 0.84rem, 0.95rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.28;
    }

    .sd-quick-sub {
        display: block;
        font-size: 0.75rem;
        font-weight: 500;
        color: #64748B;
        line-height: 1.3;
        margin-top: 2px;
    }

    .sd-quick-arrow-circle {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.92rem;
        flex-shrink: 0;
        transition: transform 0.18s ease;
    }

    .sd-quick-arrow-circle--green  { background: #D1FAE5; color: #0D9468; }
    .sd-quick-arrow-circle--amber  { background: #FEF0C7; color: #D97706; }
    .sd-quick-arrow-circle--blue   { background: #D8EEFE; color: #0284C7; }
    .sd-quick-arrow-circle--purple { background: #EBE0FF; color: #7C3AED; }

    .sd-quick-item:hover .sd-quick-arrow-circle {
        transform: translateX(3px);
    }

    /* ==================== RESPONSIVE BREAKPOINTS ==================== */
    @media (max-width: 1199.98px) {
        .sd-welcome-art {
            width: 310px;
        }
    }

    @media (max-width: 1023.98px) {
        .sd-top-grid {
            grid-template-columns: 1fr;
        }

        .sd-quick-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 991.98px) {
        .sd-stepper {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem 0.75rem;
        }

        .sd-step:not(:last-child)::after {
            display: none;
        }
    }

    @media (max-width: 767.98px) {
        .sd-wrap {
            gap: 0.95rem;
        }

        .sd-welcome-banner {
            padding: 1.25rem 1.2rem;
            border-radius: 16px;
            flex-direction: column;
            align-items: flex-start;
        }

        .sd-welcome-art {
            width: 100%;
            max-width: 100%;
            margin: 0.25rem -1.2rem -1.25rem -1.2rem;
            width: calc(100% + 2.4rem);
            max-height: 120px;
            overflow: hidden;
        }

        .sd-welcome-art svg {
            min-height: 110px;
            max-height: 120px;
        }

        .sd-action-card,
        .sd-card {
            padding: 1.15rem 1.15rem;
            border-radius: 16px;
        }

        .sd-action-card {
            flex-direction: column;
            align-items: flex-start;
        }

        .sd-calendar-art {
            position: absolute;
            right: 10px;
            top: 12px;
            width: 76px;
            opacity: 0.25;
        }

        .sd-action-btn {
            width: 100%;
        }

        .sd-class-info-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .sd-class-info-item--schedule {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 639.98px) {
        .sd-stepper {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.55rem;
        }

        .sd-step {
            flex-direction: row;
            align-items: center;
            text-align: left;
            gap: 0.6rem;
            padding: 0.6rem 0.7rem;
            border-radius: 11px;
            background: #F8FAF9;
            border: 1px solid #E6EFE9;
        }

        .sd-step.is-done {
            background: #F2FAF5;
            border-color: #CBE7D6;
        }

        .sd-step.is-current {
            background: #F0FDF4;
            border-color: #86EFAC;
        }

        .sd-step.is-error {
            background: #FFF5F5;
            border-color: #F5C2C2;
        }

        .sd-step-circle {
            width: 30px;
            height: 30px;
            font-size: 0.8rem;
        }

        .sd-step.is-current .sd-step-circle {
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.16);
        }
    }

    @media (max-width: 399.98px) {
        .sd-class-info-grid,
        .sd-quick-grid,
        .sd-stepper {
            grid-template-columns: 1fr;
        }

        .sd-class-info-item--schedule {
            grid-column: auto;
        }

        .sd-quick-item {
            min-height: 70px;
            padding: 0.9rem 1rem;
        }

        .sd-quick-left {
            flex-direction: row;
            align-items: center;
            gap: 0.7rem;
        }
    }
</style>
@endpush

@section('content')
    @php
        // Sapaan berdasarkan waktu WITA (Asia/Makassar)
        $jamWita = (int) now('Asia/Makassar')->format('H');
        if ($jamWita >= 4 && $jamWita < 11) {
            $sapaanWaktu = 'Selamat Pagi,';
        } elseif ($jamWita >= 11 && $jamWita < 15) {
            $sapaanWaktu = 'Selamat Siang,';
        } elseif ($jamWita >= 15 && $jamWita < 18) {
            $sapaanWaktu = 'Selamat Sore,';
        } else {
            $sapaanWaktu = 'Selamat Malam,';
        }

        // Identitas jenjang pendidikan dinamis dari database (SD, SMP, SMK/SMA, Umum)
        $jenjangRaw = $pendaftaran?->jenjang_pendidikan ?? $siswa?->jenjang_pendidikan ?? null;
        $jenjangLabel = $jenjangRaw ? trim((string) $jenjangRaw) : null;
        $jenjangGroupLabel = \App\Models\Kelas::normalizeJenjangGroup($jenjangLabel);

        $hasPendingOffer = isset($latestOffer) && $latestOffer && $latestOffer->status_penawaran === 'Menunggu Respons Siswa';
        $isOfferClosed = !empty($offerIsClosed);
        $statusAlurAktif = ($pendaftaran && \Illuminate\Support\Facades\Schema::hasColumn('pendaftarans', 'status_alur'))
            ? $pendaftaran->status_alur
            : null;

        $isCancelled = $stateKey === 'dibatalkan_oleh_siswa'
            || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA;
        $isDeclinedOpening = $stateKey === 'tidak_berminat_pembukaan'
            || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN;
        $isKedaluwarsa = $stateKey === 'kedaluwarsa'
            || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_KEDALUWARSA;
        $isAwaitingOptBConfirm = !empty($awaitingOptionBConfirmation)
            || $stateKey === 'menunggu_konfirmasi_pembukaan';
        $isWaitingOpenStrict = !$isAwaitingOptBConfirm
            && !$isCancelled
            && !$isDeclinedOpening
            && !$isKedaluwarsa
            && $stateKey === 'menunggu_pembukaan_kelas';
        $isWaitingChoice = !$isWaitingOpenStrict && !$isAwaitingOptBConfirm && !$isCancelled && !$isDeclinedOpening && !$isKedaluwarsa && (
            $stateKey === 'menunggu_keputusan_siswa'
            || $hasPendingOffer
            || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM
        );

        $batasPilihanChip = ($pendaftaran && $pendaftaran->batas_waktu_pilihan_at)
            ? 'Batas waktu: ' . $pendaftaran->batas_waktu_pilihan_at->format('d M Y, H.i') . ' WITA'
            : null;
        $batasDpChip = ($pendaftaran && $pendaftaran->batas_waktu_dp_at)
            ? 'Batas bayar DP: ' . $pendaftaran->batas_waktu_dp_at->format('d M Y, H.i') . ' WITA'
            : null;

        // 1. Kartu Tindak Lanjut Pendaftaran (dinamis 100% sesuai status siswa)
        $deadlineChip = null;
        if ($isCancelled) {
            $actionCard = [
                'tone' => 'red',
                'badge' => 'Dibatalkan oleh Siswa',
                'judul' => 'Pendaftaranmu telah dibatalkan',
                'pesan' => 'Data pendaftaran tetap tersimpan sebagai riwayat. Kamu dapat mendaftar kembali kapan saja.',
                'cta_label' => 'Daftar Baru',
                'cta_url' => route('pendaftaran'),
            ];
        } elseif ($isDeclinedOpening) {
            $actionCard = [
                'tone' => 'yellow',
                'badge' => 'Tidak Melanjutkan Tawaran',
                'judul' => 'Keputusan tidak berminat telah dicatat',
                'pesan' => 'Riwayat pendaftaran, hasil tes penempatan, dan Daftar Minat Anda tetap tersimpan dengan aman. Anda tidak dimasukkan ke Waiting List SAW.',
                'cta_label' => 'Lihat Penawaran Jadwal',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
        } elseif ($isAwaitingOptBConfirm) {
            $actionCard = [
                'tone' => 'green',
                'badge' => 'Konfirmasi 48 Jam Dibuka',
                'judul' => 'Periode konfirmasi & pembayaran DP 48 jam dibuka',
                'pesan' => 'Owner IEC telah membuka periode konfirmasi untuk kelas pilihan awalmu. Konfirmasikan apakah kamu masih berminat pada kartu di bawah ini.',
                'cta_label' => 'Buka Penawaran Jadwal',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
            $deadlineChip = $batasDpChip;
        } elseif ($isKedaluwarsa) {
            $konfStatus = $pendaftaran?->konfirmasi_pembukaan_status ?? '';
            $actionCard = [
                'tone' => 'red',
                'badge' => 'Kedaluwarsa',
                'judul' => $konfStatus === 'kedaluwarsa_konfirmasi'
                    ? 'Periode konfirmasi 48 jam telah berakhir'
                    : ($konfStatus === 'kedaluwarsa_dp'
                        ? 'Batas waktu pembayaran DP 48 jam telah berakhir'
                        : 'Batas waktu telah habis'),
                'pesan' => $konfStatus === 'kedaluwarsa_konfirmasi'
                    ? 'Anda belum mengonfirmasi minat hingga batas 48 jam berakhir. Riwayat Daftar Minat tetap tersimpan; hubungi Admin atau tunggu perpanjangan periode Owner.'
                    : (($konfStatus === 'kedaluwarsa_dp' || ($pendaftaran && $pendaftaran->sumber_dp_pembukaan_kelas))
                        ? 'Pembayaran DP belum diselesaikan dalam periode 48 jam. Riwayat aktivitas tetap tersimpan; hubungi Admin atau tunggu perpanjangan periode Owner.'
                        : 'Batas waktu memilih jadwal telah lewat. Hubungi Admin IEC atau lakukan pendaftaran baru.'),
                'cta_label' => null,
                'cta_url' => null,
            ];
        } elseif ($isOfferClosed) {
            $actionCard = [
                'tone' => 'red',
                'badge' => 'Penawaran Ditutup',
                'judul' => 'Batas penawaran jadwal telah tercapai',
                'pesan' => 'Silakan buka Penawaran Jadwal untuk melakukan pendaftaran ulang.',
                'cta_label' => 'Lihat Penawaran Jadwal',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
        } elseif ($stateKey === 'belum_mendaftar') {
            $actionCard = [
                'tone' => 'yellow',
                'badge' => 'Perlu Tindakan',
                'judul' => 'Lengkapi formulir pendaftaran terlebih dahulu',
                'pesan' => 'Akunmu sudah aktif. Isi formulir pendaftaran untuk memulai proses kelas di IEC.',
                'cta_label' => 'Isi Formulir Pendaftaran',
                'cta_url' => route('pendaftaran'),
            ];
        } elseif ($isWaitingChoice) {
            if ($hasPendingOffer && $latestOffer) {
                $actionCard = [
                    'tone' => 'green',
                    'badge' => 'Penawaran dari Owner',
                    'judul' => 'Owner IEC telah mengirimkan penawaran jadwal',
                    'pesan' => 'Buka menu Penawaran Jadwal untuk melihat jadwal yang ditawarkan dan melakukan konfirmasi.',
                    'cta_label' => 'Lihat Penawaran Jadwal',
                    'cta_url' => route('siswa.penawaran-jadwal'),
                ];
            } else {
                $actionCard = [
                    'tone' => 'yellow',
                    'badge' => 'Perlu Tindakan',
                    'judul' => 'Jadwal pilihan awal belum tersedia',
                    'pesan' => 'Silakan lihat penawaran jadwal untuk menentukan langkah selanjutnya.',
                    'cta_label' => 'Lihat Penawaran Jadwal',
                    'cta_url' => route('siswa.penawaran-jadwal'),
                ];
            }
            $deadlineChip = $batasPilihanChip;
        } elseif ($stateKey === 'menunggu_konfirmasi') {
            $actionCard = [
                'tone' => 'green',
                'badge' => 'Jadwal Tersedia',
                'judul' => 'Jadwal kelasmu sudah siap diikuti',
                'pesan' => 'Silakan konfirmasi jadwal agar kamu resmi tercatat sebagai peserta kelas ini.',
                'cta_label' => 'Konfirmasi Jadwal',
                'cta_url' => route('siswa.konfirmasi'),
            ];
        } elseif ($stateKey === 'perlu_perbaikan_pembayaran') {
            $actionCard = [
                'tone' => 'red',
                'badge' => 'Perlu Perbaikan Pembayaran',
                'judul' => 'Bukti pembayaranmu perlu diperbaiki',
                'pesan' => 'Periksa catatan dari Admin IEC dan unggah ulang bukti pembayaran yang jelas.',
                'cta_label' => 'Lihat Pembayaran',
                'cta_url' => route('siswa.pembayaran'),
            ];
        } elseif ($stateKey === 'menunggu_verifikasi_pembayaran') {
            $actionCard = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Verifikasi Pembayaran',
                'judul' => 'Bukti pembayaranmu sedang diperiksa',
                'pesan' => 'Bukti pembayaran Anda sedang diperiksa oleh Admin IEC. Kabar akan datang lewat WhatsApp dan Notifikasi.',
                'cta_label' => null,
                'cta_url' => null,
            ];
        } elseif ($stateKey === 'menunggu_pembayaran' || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_DP) {
            $actionCard = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pembayaran',
                'judul' => 'Lanjutkan pembayaran biaya pendaftaran',
                'pesan' => 'Jadwal kelasmu sudah siap. Selesaikan Biaya Pendaftaran ' . ($biayaPendaftaranFormatted ?? $nominalDpFormatted) . ' untuk masuk Waiting List.',
                'cta_label' => 'Lihat Pembayaran',
                'cta_url' => route('siswa.pembayaran'),
            ];
            $deadlineChip = $batasDpChip;
        } elseif ($isWaitingOpenStrict) {
            $actionCard = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pembukaan Kelas',
                'judul' => 'Kelas pilihanmu belum dibuka',
                'pesan' => 'Kelas pilihanmu belum dibuka. Kamu belum perlu bayar DP. Kami akan mengabari lewat WhatsApp dan Notifikasi.',
                'cta_label' => null,
                'cta_url' => null,
            ];
        } elseif ($stateKey === 'menunggu_waiting_list') {
            $actionCard = [
                'tone' => 'green',
                'badge' => 'DP Terverifikasi',
                'judul' => 'Kamu resmi berada di Waiting List',
                'pesan' => 'Menunggu penempatan kelas sesuai prioritas. Kabar akan datang lewat WhatsApp dan Notifikasi.',
                'cta_label' => 'Lihat Antrean Saya',
                'cta_url' => route('siswa.posisi-antrean'),
            ];
        } elseif ($stateKey === 'sudah_dikonfirmasi') {
            $actionCard = [
                'tone' => 'green',
                'badge' => 'Sudah Dikonfirmasi',
                'judul' => 'Selamat! Kamu sudah terdaftar resmi',
                'pesan' => 'Pendaftaran dan konfirmasimu selesai. Pantau detail jadwal belajarmu kapan saja.',
                'cta_label' => 'Lihat Informasi Kelas',
                'cta_url' => route('siswa.informasi-kelas'),
            ];
        } elseif ($stateKey === 'menunggu_penawaran_jadwal') {
            $actionCard = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Penawaran Jadwal',
                'judul' => 'Hasil tes ditetapkan — menunggu penawaran jadwal Owner',
                'pesan' => 'Owner IEC telah menetapkan kategori kelas dan level Anda. Tunggu hingga penawaran jadwal dikirim agar Anda dapat melakukan konfirmasi.',
                'cta_label' => 'Lihat Status Penawaran',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
        } elseif ($stateKey === 'menunggu_konfirmasi_owner' || (!empty($isAutoLevelBeginner) && !$hasOwnerPlacement && !$isWaitingOpenStrict && !$isWaitingChoice && !$isCancelled && !$isKedaluwarsa && !$isPlaced)) {
            $actionCard = [
                'tone' => 'green',
                'badge' => 'Menunggu Konfirmasi Owner',
                'judul' => 'Kelas & Level 1 sudah ditentukan sistem',
                'pesan' => 'Jadwal pilihanmu tersedia dan sedang menunggu konfirmasi Owner IEC sebelum pembayaran DP.',
                'cta_label' => null,
                'cta_url' => null,
            ];
        } else {
            if (!empty($isPriorCourse)) {
                $actionCard = [
                    'tone' => 'yellow',
                    'badge' => 'Menunggu Tes Penempatan',
                    'judul' => 'Menunggu tes penempatan & keputusan Owner',
                    'pesan' => 'Karena kamu pernah kursus sebelumnya, ikuti tes penempatan offline agar Owner menetapkan kategori dan level yang sesuai.',
                    'cta_label' => null,
                    'cta_url' => null,
                ];
            } else {
                $actionCard = [
                    'tone' => 'yellow',
                    'badge' => 'Menunggu Konfirmasi Owner',
                    'judul' => 'Pendaftaranmu sedang diproses Owner IEC',
                    'pesan' => 'Kabar akan datang lewat WhatsApp dan Notifikasi setelah konfirmasi selesai.',
                    'cta_label' => null,
                    'cta_url' => null,
                ];
            }
        }

        // 2. Data Kartu Informasi Kelas (100% dinamis dari DB, tidak pernah hardcode)
        $jenisTampil = ($jenisKelas && $jenisKelas !== 'Belum ditentukan') ? $jenisKelas : 'Belum ditentukan';
        $levelTampil = ($levelKelas && $levelKelas !== 'Belum ditentukan') ? $levelKelas : 'Belum ditentukan';
        $jadwalTampil = ($jadwalPembelajaran && $jadwalPembelajaran !== 'Belum ditentukan')
            ? $jadwalPembelajaran
            : ($preferensiJadwalAwal ?: 'Belum ditentukan');

        $isPriorAssignedByOwner = !empty($isPriorCourse) && (
            $hasOwnerPlacement
            || $isPlaced
            || (!empty($tesPenempatan) && $tesPenempatan->level_id !== null)
            || ($pendaftaran && $pendaftaran->level_id !== null)
        );

        // 3. Perjalanan Pendaftaran (6 Tahapan resmi sesuai status DB)
        $step1 = $pendaftaran ? 'done' : 'current';

        if (!$pendaftaran) {
            $step2 = 'pending';
        } elseif ($isCancelled || ($isKedaluwarsa && !($pendaftaran->sumber_dp_pembukaan_kelas ?? false))) {
            $step2 = 'error';
        } elseif ($isWaitingChoice) {
            $step2 = 'current';
        } elseif ($hasOwnerPlacement || $isPlaced || $isWaitingOpenStrict) {
            $step2 = 'done';
        } else {
            $step2 = 'current';
        }

        $isPaymentDone = !empty($hasVerifiedDp)
            || in_array($stateKey, ['menunggu_waiting_list', 'menunggu_konfirmasi', 'sudah_dikonfirmasi'], true)
            || $isPlaced;

        if (!$pendaftaran || $isCancelled || $step2 !== 'done' || $isWaitingOpenStrict) {
            $step3 = 'pending';
        } elseif ($isPaymentDone) {
            $step3 = 'done';
        } elseif ($stateKey === 'perlu_perbaikan_pembayaran' || ($isKedaluwarsa && ($pendaftaran->sumber_dp_pembukaan_kelas ?? false))) {
            $step3 = 'error';
        } else {
            $step3 = 'current';
        }

        if ($isPlaced) {
            $step4 = 'done';
        } elseif ($isInWaitingList) {
            $step4 = 'current';
        } else {
            $step4 = 'pending';
        }

        $step5 = $isPlaced ? 'done' : 'pending';
        $step6 = ($isPlaced && $konfirmasi) ? 'done' : ($isPlaced ? 'current' : 'pending');

        $journeySteps = [
            ['label' => 'Daftar', 'state' => $step1],
            ['label' => 'Pilih Kelas', 'state' => $step2],
            ['label' => 'Bayar DP', 'state' => $step3],
            ['label' => 'Antrean', 'state' => $step4],
            ['label' => 'Ditempatkan', 'state' => $step5],
            ['label' => 'Konfirmasi', 'state' => $step6],
        ];

        $activeStepIndex = 0;
        foreach ($journeySteps as $idx => $st) {
            if (in_array($st['state'], ['current', 'error'], true)) {
                $activeStepIndex = $idx;
                break;
            }
            if ($st['state'] === 'done') {
                $activeStepIndex = $idx;
            }
        }
        $activeStepNumber = $activeStepIndex + 1;
    @endphp

    <div class="sd-wrap">
        @include('partials.flash-alerts')

        <!-- 1. WELCOME BANNER (Halo Nama Siswa + Subjudul + Jenjang + Ilustrasi Pelajar & Bendera Inggris) -->
        <section class="sd-welcome-banner" aria-label="Sambutan Siswa">
            <div class="sd-welcome-content">
                <h1 class="sd-welcome-name">
                    <span>Halo, {{ $namaSiswa }}!</span>
                    <span aria-hidden="true">👋</span>
                </h1>
                <p class="sd-welcome-sub">Selamat datang di International English Course (IEC).</p>
                @if($jenjangLabel)
                    <div class="sd-jenjang-pill">
                        <i class="bi bi-mortarboard-fill" aria-hidden="true"></i>
                        <span>Jenjang {{ $jenjangLabel }}@if($jenjangGroupLabel && $jenjangGroupLabel !== $jenjangLabel) (Kelompok {{ $jenjangGroupLabel }})@endif</span>
                    </div>
                @endif
            </div>

            <!-- Ilustrasi Pelajar Ceria Lintas Jenjang dengan Buku & Bendera Bahasa Inggris -->
            <div class="sd-welcome-art" aria-hidden="true">
                <svg viewBox="0 0 320 156" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <!-- Latar lingkaran cahaya lembut -->
                    <circle cx="176" cy="94" r="76" fill="#FFFFFF" fill-opacity="0.1"/>
                    <circle cx="62" cy="40" r="3" fill="#FDE047" fill-opacity="0.75"/>
                    <circle cx="288" cy="34" r="3.2" fill="#A7F3D0" fill-opacity="0.8"/>

                    <!-- Bendera Inggris (Union Jack) Berkibar -->
                    <line x1="92" y1="74" x2="78" y2="18" stroke="#E2E8F0" stroke-width="2.6" stroke-linecap="round"/>
                    <g transform="translate(40, 18) rotate(-10)">
                        <rect x="0" y="0" width="38" height="24" rx="3" fill="#1E3A8A" stroke="#FFFFFF" stroke-width="1"/>
                        <path d="M0 0L38 24M38 0L0 24" stroke="#FFFFFF" stroke-width="4.5"/>
                        <path d="M0 0L38 24M38 0L0 24" stroke="#DC2626" stroke-width="1.8"/>
                        <path d="M19 0V24M0 12H38" stroke="#FFFFFF" stroke-width="6.8"/>
                        <path d="M19 0V24M0 12H38" stroke="#DC2626" stroke-width="3.6"/>
                    </g>

                    <!-- Balon Teks "Let's Learn!" -->
                    <g transform="translate(184, 8)">
                        <rect x="0" y="0" width="60" height="28" rx="8" fill="#FFFFFF"/>
                        <polygon points="14,28 22,28 13,34" fill="#FFFFFF"/>
                        <text x="30" y="12.5" text-anchor="middle" fill="#0F231A" font-size="8.2" font-weight="800" font-family="Inter, Arial, sans-serif">Let's</text>
                        <text x="30" y="22.5" text-anchor="middle" fill="#0D9468" font-size="8.2" font-weight="800" font-family="Inter, Arial, sans-serif">Learn!</text>
                    </g>

                    <!-- 1. Anak SD Berseragam Merah-Putih (Kiri) -->
                    <g transform="translate(52, 66)">
                        <path d="M12 42L2 26" stroke="#FED7AA" stroke-width="6" stroke-linecap="round"/>
                        <rect x="14" y="38" width="30" height="28" rx="7" fill="#DC2626"/>
                        <circle cx="29" cy="22" r="12" fill="#FED7AA"/>
                        <path d="M17 18C17 11 22 6.5 29 6.5C36 6.5 41 11 41 18H17Z" fill="#DC2626"/>
                        <rect x="17" y="16" width="24" height="3" fill="#FFFFFF"/>
                        <circle cx="25" cy="23" r="1.4" fill="#1E293B"/>
                        <circle cx="33" cy="23" r="1.4" fill="#1E293B"/>
                        <path d="M26 27.2C27.6 29 30.6 29 32.2 27.2" stroke="#9A3412" stroke-width="1.5" stroke-linecap="round"/>
                        <path d="M16 38C16 34.5 21 33 29 33C37 33 42 34.5 42 38V74H16V38Z" fill="#FFFFFF"/>
                        <polygon points="29,34 26,42 29,56 32,42" fill="#DC2626"/>
                        <rect x="17" y="72" width="24" height="18" rx="2.5" fill="#DC2626"/>
                    </g>

                    <!-- 2. Pelajar SMP Putera Ceria (Tengah-Kiri) -->
                    <g transform="translate(106, 46)">
                        <rect x="10" y="46" width="36" height="34" rx="8" fill="#1D4ED8"/>
                        <circle cx="28" cy="24" r="13" fill="#FDBA74"/>
                        <path d="M15 21C15 12.5 20.8 8 28.5 8C36 8 41 12.8 41 21C37.2 17.5 33 16 28 16C23 16 18.5 17.8 15 21Z" fill="#292524"/>
                        <circle cx="23.5" cy="24.5" r="1.5" fill="#1E293B"/>
                        <circle cx="32.5" cy="24.5" r="1.5" fill="#1E293B"/>
                        <path d="M24.5 29.2C26.5 31.2 29.8 31.2 31.8 29.2" stroke="#9A3412" stroke-width="1.6" stroke-linecap="round"/>
                        <path d="M13 44C13 39.5 19 37.5 28 37.5C37 37.5 43 39.5 43 44V92H13V44Z" fill="#FFFFFF"/>
                        <path d="M18 39V72" stroke="#2563EB" stroke-width="4" stroke-linecap="round"/>
                        <path d="M38 39V72" stroke="#2563EB" stroke-width="4" stroke-linecap="round"/>
                        <polygon points="28,39 24.8,47 28,62 31.2,47" fill="#1E3A8A"/>
                        <rect x="15" y="90" width="26" height="20" rx="3" fill="#1E3A8A"/>
                    </g>

                    <!-- 3. Pelajar SMA Puteri Memeluk Buku Merah (Tengah-Kanan) -->
                    <g transform="translate(160, 48)">
                        <path d="M13 26C13 13.5 20.5 7 31 7C41.5 7 49 13.5 49 26V46H13V26Z" fill="#4A2E20"/>
                        <circle cx="31" cy="25" r="12.5" fill="#FED7AA"/>
                        <path d="M18.5 22C21.5 14.5 26 12 31 12C36 12 40.5 14.5 43.5 22C39.2 19.2 35.2 18.2 31 18.2C26.8 18.2 22.8 19.2 18.5 22Z" fill="#4A2E20"/>
                        <circle cx="27" cy="25.5" r="1.5" fill="#1E293B"/>
                        <circle cx="35" cy="25.5" r="1.5" fill="#1E293B"/>
                        <path d="M27.8 30C29.6 31.8 32.5 31.8 34.3 30" stroke="#9A3412" stroke-width="1.6" stroke-linecap="round"/>
                        <path d="M15 44C15 39.5 21 37.5 31 37.5C41 37.5 47 39.5 47 44V90H15V44Z" fill="#F8FAFC"/>
                        <polygon points="31,39 27.5,47 31,61 34.5,47" fill="#64748B"/>
                        <rect x="23" y="55" width="18" height="23" rx="3" fill="#EF4444" stroke="#FFFFFF" stroke-width="1.3"/>
                        <circle cx="23" cy="67" r="3.8" fill="#FED7AA"/>
                        <circle cx="41" cy="67" r="3.8" fill="#FED7AA"/>
                        <path d="M16 88H46L49 108H13L16 88Z" fill="#475569"/>
                    </g>

                    <!-- 4. Peserta Umum / Mahasiswa Membaca Buku Terbuka (Kanan) -->
                    <g transform="translate(216, 40)">
                        <rect x="34" y="52" width="28" height="40" rx="10" fill="#F59E0B"/>
                        <circle cx="30" cy="25" r="13.5" fill="#FDBA74"/>
                        <path d="M16.5 22C16.5 13 22.5 8 30 8C37.5 8 43.5 13 43.5 22C39.5 18.2 35 17 30 17C25 17 20.5 18.2 16.5 22Z" fill="#1E293B"/>
                        <circle cx="25.5" cy="25.5" r="1.5" fill="#1E293B"/>
                        <circle cx="34.5" cy="25.5" r="1.5" fill="#1E293B"/>
                        <path d="M26.5 30.5C28.5 32.3 31.8 32.3 33.8 30.5" stroke="#9A3412" stroke-width="1.6" stroke-linecap="round"/>
                        <path d="M13 46C13 41 20 38.5 30 38.5C40 38.5 47 41 47 46V98H13V46Z" fill="#38BDF8"/>
                        <!-- Buku Putih-Hijau Terbuka -->
                        <path d="M26 55L44 50V76L26 80V55Z" fill="#FFFFFF" stroke="#0D9468" stroke-width="1.4"/>
                        <path d="M62 54L44 50V76L62 79V54Z" fill="#ECFDF5" stroke="#0D9468" stroke-width="1.4"/>
                        <circle cx="25" cy="68" r="4" fill="#FDBA74"/>
                        <rect x="15" y="96" width="30" height="20" rx="3" fill="#334155"/>
                    </g>
                </svg>
            </div>
        </section>

        <!-- 2. BARIS UTAMA: TINDAK LANJUT PENDAFTARAN (KIRI) & INFORMASI KELAS (KANAN) -->
        <div class="sd-top-grid">
            <!-- Kartu Tindak Lanjut Pendaftaran -->
            <section class="sd-action-card tone-{{ $actionCard['tone'] }}" aria-label="Tindak Lanjut Pendaftaran">
                <div class="sd-action-body">
                    <span class="sd-action-pill tone-{{ $actionCard['tone'] }}">{{ $actionCard['badge'] }}</span>
                    <h2 class="sd-action-title">{{ $actionCard['judul'] }}</h2>
                    <p class="sd-action-desc">{{ $actionCard['pesan'] }}</p>

                    @if($deadlineChip)
                        <div class="sd-deadline-note">
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            <span>{{ $deadlineChip }}</span>
                        </div>
                    @endif

                    @if($isInWaitingList && $queuePosition !== null && $queueTotal > 0)
                        <div class="sd-wl-pill">
                            <i class="bi bi-list-ol" aria-hidden="true"></i>
                            <span>Posisi Waiting List: {{ $queuePosition }} dari {{ $queueTotal }}</span>
                        </div>
                    @endif

                    @if(!empty($isPriorCourse) && !$isPriorAssignedByOwner && $pendaftaran && !$isCancelled)
                        @php
                            $jadwalTesText = (!empty($tesPenempatan) && !empty($tesPenempatan->jadwal_tes_at))
                                ? $tesPenempatan->formattedJadwalTes()
                                : null;
                        @endphp
                        <div class="mt-2 p-3 rounded-3" style="background: #F4FAF6; border: 1px solid #CBE7D8; font-size: 0.8rem; color: #1F3B2E;">
                            <div class="fw-bold text-success mb-1">
                                <i class="bi bi-geo-alt-fill me-1" aria-hidden="true"></i>Informasi Pelaksanaan Tes Penempatan Offline
                            </div>
                            <div><strong>Metode Tes:</strong> Offline (tatap muka), tidak dilakukan online melalui website.</div>
                            <div><strong>Tempat:</strong> Bimbingan Belajar International English Course (IEC).</div>
                            @if($jadwalTesText)
                                <div class="mt-1">
                                    <strong>Jadwal Tes Anda:</strong>
                                    <span class="fw-bold text-success">{{ $jadwalTesText }}</span>
                                    <span class="badge bg-success-subtle text-success fw-semibold ms-1">Jadwal Tes Ditetapkan</span>
                                </div>
                                @if(!empty($tesPenempatan->catatan_jadwal_tes))
                                    <div><strong>Catatan:</strong> {{ $tesPenempatan->catatan_jadwal_tes }}</div>
                                @endif
                                <div class="mt-1 text-muted">
                                    <strong>Petunjuk:</strong> Mohon hadir langsung ke tempat bimbel IEC sesuai hari dan jam di atas.
                                </div>
                            @else
                                <div>
                                    <strong>Status Jadwal Tes:</strong>
                                    <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold">Menunggu Penjadwalan Tes</span>
                                </div>
                                <div class="mt-1 text-muted">
                                    <strong>Petunjuk:</strong> Datang langsung ke tempat bimbel IEC sesuai tanggal dan jam tes yang telah dikonfirmasi pihak IEC.
                                </div>
                            @endif
                        </div>
                    @endif

                    @if(!empty($actionCard['cta_label']) && !empty($actionCard['cta_url']))
                        <div>
                            <a href="{{ $actionCard['cta_url'] }}" class="sd-action-btn">
                                <span>{{ $actionCard['cta_label'] }}</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Ilustrasi Kalender -->
                <div class="sd-calendar-art" aria-hidden="true">
                    <svg viewBox="0 0 130 130" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <!-- Sparkle accents -->
                        <path d="M96 14L101 4" stroke="#F59E0B" stroke-width="3.5" stroke-linecap="round"/>
                        <path d="M111 22L122 17" stroke="#F59E0B" stroke-width="3.5" stroke-linecap="round"/>
                        <path d="M114 36L124 38" stroke="#F59E0B" stroke-width="3.5" stroke-linecap="round"/>

                        <!-- Calendar shadow -->
                        <ellipse cx="62" cy="116" rx="44" ry="8" fill="#E8D3AE" opacity="0.65"/>

                        <!-- Calendar card -->
                        <g transform="rotate(6 62 66)">
                            <rect x="18" y="28" width="88" height="82" rx="14" fill="#FFFFFF" stroke="#EFE2CA" stroke-width="2"/>
                            <path d="M18 42C18 34.268 24.268 28 32 28H92C99.732 28 106 34.268 106 42V52H18V42Z" fill="#E5483F"/>
                            <!-- Calendar rings -->
                            <rect x="34" y="18" width="8" height="20" rx="4" fill="#64748B"/>
                            <rect x="82" y="18" width="8" height="20" rx="4" fill="#64748B"/>
                            <!-- Calendar date grid -->
                            <g fill="#F0E2CC">
                                <rect x="29" y="63" width="12" height="11" rx="3"/>
                                <rect x="47" y="63" width="12" height="11" rx="3"/>
                                <rect x="65" y="63" width="12" height="11" rx="3"/>
                                <rect x="83" y="63" width="12" height="11" rx="3"/>
                                <rect x="29" y="81" width="12" height="11" rx="3"/>
                                <rect x="47" y="81" width="12" height="11" rx="3" fill="#F59E0B" opacity="0.45"/>
                                <rect x="65" y="81" width="12" height="11" rx="3"/>
                                <rect x="83" y="81" width="12" height="11" rx="3"/>
                            </g>
                        </g>
                    </svg>
                </div>
            </section>

            @if(!empty($awaitingOptionBConfirmation))
                @php
                    $optBLevelName = ($optionBPeriode && $optionBPeriode->level)
                        ? trim($optionBPeriode->level->jenis_kelas . ' ' . $optionBPeriode->level->nama_level)
                        : trim($jenisTampil . ' ' . $levelTampil);
                    $optBJadwalName = ($optionBPeriode && $optionBPeriode->jadwal)
                        ? $optionBPeriode->jadwal->deskripsi
                        : $jadwalTampil;
                    $optBMulai = ($optionBPeriode && $optionBPeriode->mulai_at)
                        ? $optionBPeriode->mulai_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                        : '-';
                    $optBBatas = ($optionBPeriode && $optionBPeriode->batas_akhir_at)
                        ? $optionBPeriode->batas_akhir_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                        : ($pendaftaran && $pendaftaran->batas_waktu_dp_at ? $pendaftaran->batas_waktu_dp_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : '-');
                @endphp
                <section class="sd-card" style="border: 2px solid #097A4A; background: #F4FBF7;" aria-label="Konfirmasi Minat Kelas Opsi B">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <span class="badge rounded-pill px-3 py-1 mb-2 fw-bold" style="background: #D6F2E1; color: #085A34; font-size: 0.78rem;">
                                <i class="bi bi-clock-history me-1"></i>Periode Konfirmasi &amp; Pembayaran 48 Jam Dibuka
                            </span>
                            <h2 class="fw-bold text-dark mb-1" style="font-size: 1.08rem;">
                                Konfirmasi Kembali Minat Anda: {{ $optBLevelName }} ({{ $optBJadwalName }})
                            </h2>
                            <p class="text-iec-secondary mb-2" style="font-size: 0.86rem; line-height: 1.55;">
                                Owner IEC telah membuka periode konfirmasi dan pembayaran DP selama <strong>48 jam</strong> untuk kelas sesuai preferensi awal Anda.
                                Konfirmasikan apakah Anda masih berminat mengikuti kelas ini sebelum batas waktu berakhir.
                            </p>
                            <div class="small text-iec-muted">
                                <strong>Mulai periode:</strong> {{ $optBMulai }} &bull;
                                <strong class="text-danger">Batas akhir (48 jam):</strong> <span class="fw-bold text-danger">{{ $optBBatas }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                        <form method="POST" action="{{ route('siswa.penawaran-jadwal.konfirmasi-pembukaan') }}" class="m-0">
                            @csrf
                            <input type="hidden" name="konfirmasi" value="bersedia">
                            <button type="submit" class="btn btn-iec fw-semibold px-4">
                                <i class="bi bi-check-circle me-1"></i>Ya, Saya Masih Berminat (Lanjut Bayar DP)
                            </button>
                        </form>
                        <form method="POST" action="{{ route('siswa.penawaran-jadwal.konfirmasi-pembukaan') }}" class="m-0 d-flex flex-wrap align-items-center gap-2">
                            @csrf
                            <input type="hidden" name="konfirmasi" value="tidak_bersedia">
                            <input type="text" name="alasan_tidak_berminat" class="form-control form-control-sm iec-input" style="max-width: 240px;" placeholder="Alasan singkat (opsional)...">
                            <button type="submit" class="btn btn-outline-danger fw-semibold btn-sm px-3">
                                <i class="bi bi-x-circle me-1"></i>Tidak Berminat
                            </button>
                        </form>
                    </div>
                </section>
            @endif

            <!-- Kartu Informasi Kelas -->
            <section class="sd-card" aria-label="Informasi Kelas">
                <div class="sd-card-head">
                    <h2 class="sd-card-title">
                        <i class="bi bi-book" aria-hidden="true"></i>
                        <span>Informasi Kelas</span>
                    </h2>
                    @if($jenjangGroupLabel)
                        <span class="sd-badge-soft me-1">Kelompok {{ $jenjangGroupLabel }}</span>
                    @endif
                    @if(!empty($isAutoLevelBeginner))
                        <span class="sd-badge-soft">Otomatis</span>
                    @elseif($isPriorAssignedByOwner)
                        <span class="sd-badge-soft">Ditetapkan Owner</span>
                    @endif
                </div>

                <div class="sd-class-info-grid">
                    <div class="sd-class-info-item sd-class-info-item--purple">
                        <div class="sd-class-info-icon" aria-hidden="true">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                        <div class="sd-class-info-val">{{ $jenisTampil }}</div>
                        <div class="sd-class-info-label">Jenis Kelas</div>
                    </div>

                    <div class="sd-class-info-item sd-class-info-item--blue">
                        <div class="sd-class-info-icon" aria-hidden="true">
                            <i class="bi bi-bar-chart-line"></i>
                        </div>
                        <div class="sd-class-info-val">{{ $levelTampil }}</div>
                        <div class="sd-class-info-label">Level</div>
                    </div>

                    <div class="sd-class-info-item sd-class-info-item--mint sd-class-info-item--schedule">
                        <div class="sd-class-info-icon" aria-hidden="true">
                            <i class="bi bi-clock"></i>
                        </div>
                        <div class="sd-class-info-val">{{ $jadwalTampil }}</div>
                        <div class="sd-class-info-label">Jadwal</div>
                    </div>
                </div>
            </section>
        </div>

        <!-- 3. PERJALANAN PENDAFTARAN (6 TAHAPAN) -->
        <section class="sd-card" aria-label="Perjalanan Pendaftaran">
            <div class="sd-card-head">
                <h2 class="sd-card-title">
                    <i class="bi bi-flag" aria-hidden="true"></i>
                    <span>Perjalanan Pendaftaran</span>
                </h2>
                <span class="sd-badge-step">Langkah {{ $activeStepNumber }} dari 6</span>
            </div>

            <div class="sd-stepper">
                @foreach($journeySteps as $idx => $step)
                    <div class="sd-step is-{{ $step['state'] }}">
                        <div class="sd-step-circle">
                            @if($step['state'] === 'done')
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                            @elseif($step['state'] === 'error')
                                <i class="bi bi-exclamation-lg" aria-hidden="true"></i>
                            @else
                                {{ $idx + 1 }}
                            @endif
                        </div>
                        <div class="sd-step-label">{{ $step['label'] }}</div>
                    </div>
                @endforeach
            </div>

            @if($isWaitingOpenStrict)
                <div class="sd-stepper-note">
                    <i class="bi bi-hourglass-split text-warning" aria-hidden="true"></i>
                    <span>Status saat ini: <strong>Menunggu pembukaan kelas</strong> (pembayaran DP dan antrean Waiting List dimulai setelah kelas resmi dibuka).</span>
                </div>
            @endif
        </section>

        <!-- 4. AKSES CEPAT (4 KARTU PASTEL — TANPA DEKORASI BENDERA INGGRIS) -->
        <section class="sd-card" aria-label="Akses Cepat">
            <div class="sd-card-head">
                <h2 class="sd-card-title">
                    <i class="bi bi-lightning-charge" aria-hidden="true"></i>
                    <span>Akses Cepat</span>
                </h2>
            </div>

            <div class="sd-quick-grid">
                <a href="{{ route('siswa.penawaran-jadwal') }}" class="sd-quick-item sd-quick-item--green-soft">
                    <div class="sd-quick-left">
                        <span class="sd-quick-icon-box sd-quick-icon-box--green" aria-hidden="true">
                            <i class="bi bi-calendar2-week"></i>
                        </span>
                        <div>
                            <span class="sd-quick-label">Penawaran Jadwal</span>
                            <span class="sd-quick-sub">Lihat &amp; pilih jadwal kelas</span>
                        </div>
                    </div>
                    <span class="sd-quick-arrow-circle sd-quick-arrow-circle--green" aria-hidden="true">
                        <i class="bi bi-arrow-right"></i>
                    </span>
                </a>

                @if(!$isWaitingOpenStrict)
                    <a href="{{ route('siswa.pembayaran') }}" class="sd-quick-item sd-quick-item--amber-soft">
                        <div class="sd-quick-left">
                            <span class="sd-quick-icon-box sd-quick-icon-box--amber" aria-hidden="true">
                                <i class="bi bi-credit-card"></i>
                            </span>
                            <div>
                                <span class="sd-quick-label">Pembayaran</span>
                                <span class="sd-quick-sub">Unggah bukti &amp; status bayar</span>
                            </div>
                        </div>
                        <span class="sd-quick-arrow-circle sd-quick-arrow-circle--amber" aria-hidden="true">
                            <i class="bi bi-arrow-right"></i>
                        </span>
                    </a>
                @else
                    <div class="sd-quick-item sd-quick-item--amber-soft sd-quick-item--disabled" aria-disabled="true">
                        <div class="sd-quick-left">
                            <span class="sd-quick-icon-box sd-quick-icon-box--amber" aria-hidden="true">
                                <i class="bi bi-credit-card"></i>
                            </span>
                            <div>
                                <span class="sd-quick-label">Pembayaran</span>
                                <span class="sd-quick-sub">Tersedia saat kelas dibuka</span>
                            </div>
                        </div>
                        <span class="sd-quick-arrow-circle sd-quick-arrow-circle--amber" aria-hidden="true">
                            <i class="bi bi-arrow-right"></i>
                        </span>
                    </div>
                @endif

                @if(!$isWaitingOpenStrict)
                    <a href="{{ route('siswa.posisi-antrean') }}" class="sd-quick-item sd-quick-item--blue-soft">
                        <div class="sd-quick-left">
                            <span class="sd-quick-icon-box sd-quick-icon-box--blue" aria-hidden="true">
                                <i class="bi bi-people"></i>
                            </span>
                            <div>
                                <span class="sd-quick-label">Antrean Saya</span>
                                <span class="sd-quick-sub">Pantau posisi antrean</span>
                            </div>
                        </div>
                        <span class="sd-quick-arrow-circle sd-quick-arrow-circle--blue" aria-hidden="true">
                            <i class="bi bi-arrow-right"></i>
                        </span>
                    </a>
                @else
                    <a href="{{ route('siswa.status-waiting-list') }}" class="sd-quick-item sd-quick-item--blue-soft">
                        <div class="sd-quick-left">
                            <span class="sd-quick-icon-box sd-quick-icon-box--blue" aria-hidden="true">
                                <i class="bi bi-people"></i>
                            </span>
                            <div>
                                <span class="sd-quick-label">Antrean Saya</span>
                                <span class="sd-quick-sub">Pantau status Daftar Minat</span>
                            </div>
                        </div>
                        <span class="sd-quick-arrow-circle sd-quick-arrow-circle--blue" aria-hidden="true">
                            <i class="bi bi-arrow-right"></i>
                        </span>
                    </a>
                @endif

                <a href="{{ route('siswa.informasi-kelas') }}" class="sd-quick-item sd-quick-item--purple-soft">
                    <div class="sd-quick-left">
                        <span class="sd-quick-icon-box sd-quick-icon-box--purple" aria-hidden="true">
                            <i class="bi bi-book"></i>
                        </span>
                        <div>
                            <span class="sd-quick-label">Informasi Kelas</span>
                            <span class="sd-quick-sub">Detail kelas &amp; pengajar</span>
                        </div>
                    </div>
                    <span class="sd-quick-arrow-circle sd-quick-arrow-circle--purple" aria-hidden="true">
                        <i class="bi bi-arrow-right"></i>
                    </span>
                </a>
            </div>
        </section>
    </div>
@endsection
