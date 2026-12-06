@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa — International English Course')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .sd-wrap {
        max-width: 1140px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
    }

    /* ==================== 1. WELCOME BANNER ==================== */
    .sd-welcome-banner {
        position: relative;
        overflow: hidden;
        border-radius: 20px;
        background: linear-gradient(112deg, #F5FBF7 0%, #EAF7EE 52%, #DEF2E5 100%);
        border: 1px solid #D8EBE0;
        padding: 1.55rem 1.85rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        box-shadow: 0 4px 16px rgba(6, 78, 59, 0.04);
    }

    .sd-welcome-content {
        position: relative;
        z-index: 2;
        max-width: 560px;
        min-width: 0;
    }

    .sd-welcome-time {
        font-size: clamp(1.25rem, 1.5vw + 0.85rem, 1.75rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.22;
        letter-spacing: -0.02em;
        margin: 0;
    }

    .sd-welcome-name {
        font-size: clamp(1.375rem, 1.8vw + 0.92rem, 1.95rem);
        font-weight: 800;
        color: #097A4A;
        line-height: 1.22;
        letter-spacing: -0.02em;
        margin: 0.1rem 0 0.45rem 0;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .sd-welcome-sub {
        font-size: clamp(0.88rem, 0.25vw + 0.83rem, 0.98rem);
        color: #3F554A;
        line-height: 1.48;
        margin: 0;
    }

    .sd-jenjang-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 0.7rem;
        padding: 0.28rem 0.78rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid #C8E4D3;
        color: #085A34;
        font-size: clamp(0.75rem, 0.15vw + 0.72rem, 0.82rem);
        font-weight: 700;
    }

    .sd-welcome-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 390px;
        max-width: 44%;
        margin: -1.55rem -1.85rem -1.55rem 0;
        align-self: stretch;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .sd-welcome-art svg {
        width: 100%;
        height: 100%;
        min-height: 158px;
        display: block;
    }

    /* ==================== 2. BARIS UTAMA: TINDAK LANJUT & INFORMASI KELAS ==================== */
    .sd-top-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.32fr) minmax(0, 1fr);
        gap: 1.15rem;
        align-items: stretch;
    }

    /* Kartu Tindak Lanjut Pendaftaran (Krem + Ilustrasi Kalender) */
    .sd-action-card {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background: linear-gradient(135deg, #FFFBF2 0%, #FDF4E2 100%);
        border: 1px solid #F3E2C2;
        border-left: 5px solid #F59E0B;
        padding: 1.45rem 1.65rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.15rem;
        box-shadow: 0 4px 14px rgba(180, 120, 20, 0.05);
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
        padding: 0.6rem 1.4rem;
        border-radius: 999px;
        background: #097A4A;
        color: #FFFFFF;
        font-size: clamp(0.88rem, 0.2vw + 0.84rem, 0.95rem);
        font-weight: 700;
        text-decoration: none;
        border: 1px solid #097A4A;
        box-shadow: 0 4px 12px rgba(9, 122, 74, 0.22);
        transition: background-color 0.16s ease, transform 0.16s ease;
        white-space: nowrap;
    }

    .sd-action-btn:hover,
    .sd-action-btn:focus-visible {
        background: #07633C;
        border-color: #07633C;
        color: #FFFFFF;
        transform: translateY(-1px);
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
        align-items: start;
        padding-top: 0.35rem;
    }

    .sd-class-info-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 0.35rem 0.7rem;
        min-width: 0;
        position: relative;
    }

    .sd-class-info-item:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 10%;
        bottom: 10%;
        right: 0;
        width: 1px;
        background: #E8F0EB;
    }

    .sd-class-info-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #097A4A;
        font-size: 1.45rem;
        margin-bottom: 0.5rem;
    }

    .sd-class-info-val {
        font-size: clamp(0.92rem, 0.2vw + 0.88rem, 1rem);
        font-weight: 700;
        color: #132A3A;
        line-height: 1.38;
        overflow-wrap: break-word;
    }

    .sd-class-info-label {
        font-size: 0.76rem;
        font-weight: 600;
        color: #64748B;
        margin-top: 0.2rem;
    }

    /* ==================== 3. PERJALANAN PENDAFTARAN (6 TAHAP) ==================== */
    .sd-stepper {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0.45rem;
        position: relative;
        padding: 0.35rem 0 0.15rem;
    }

    .sd-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 0.55rem;
        position: relative;
        min-width: 0;
    }

    .sd-step:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 18px;
        left: calc(50% + 22px);
        right: calc(-50% + 22px);
        height: 2.5px;
        background: #DDE6E1;
        z-index: 0;
    }

    .sd-step.is-done:not(:last-child)::after {
        background: #16A34A;
    }

    .sd-step-circle {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.88rem;
        border: 2px solid #E2E8F0;
        background: #E2E8F0;
        color: #475569;
        position: relative;
        z-index: 1;
        flex-shrink: 0;
    }

    .sd-step.is-done .sd-step-circle {
        background: #16A34A;
        border-color: #16A34A;
        color: #FFFFFF;
    }

    .sd-step.is-current .sd-step-circle {
        background: #FFFFFF;
        border-color: #16A34A;
        color: #097A4A;
        box-shadow: 0 0 0 6px rgba(22, 163, 74, 0.16);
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

    /* ==================== 4. AKSES CEPAT (4 KARTU PASTEL TANPA MOTIF BENDERA) ==================== */
    .sd-quick-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.95rem;
    }

    .sd-quick-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 1.05rem 1.15rem;
        border-radius: 15px;
        text-decoration: none;
        color: #132A3A;
        border: 1px solid transparent;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        min-height: 88px;
    }

    .sd-quick-item:hover,
    .sd-quick-item:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(19, 42, 31, 0.07);
        color: #132A3A;
    }

    .sd-quick-item--green-soft {
        background: #EFFAF2;
        border-color: #DCEFE2;
    }

    .sd-quick-item--cream {
        background: #FDF8EC;
        border-color: #F3E6C8;
    }

    .sd-quick-item--mint {
        background: #EEF8F3;
        border-color: #D7ECE2;
    }

    .sd-quick-item--blue {
        background: #EEF4FF;
        border-color: #DAE6FB;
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
        gap: 0.45rem;
        min-width: 0;
    }

    .sd-quick-icon {
        font-size: 1.35rem;
        line-height: 1;
    }

    .sd-quick-icon--green { color: #097A4A; }
    .sd-quick-icon--orange { color: #D97706; }
    .sd-quick-icon--teal { color: #15803D; }
    .sd-quick-icon--blue { color: #1D4ED8; }

    .sd-quick-label {
        font-size: clamp(0.88rem, 0.2vw + 0.84rem, 0.96rem);
        font-weight: 700;
        color: #132A3A;
        line-height: 1.3;
    }

    .sd-quick-sub {
        font-size: 0.74rem;
        font-weight: 600;
        color: #64748B;
        line-height: 1.25;
    }

    .sd-quick-arrow {
        font-size: 1.15rem;
        flex-shrink: 0;
        transition: transform 0.16s ease;
    }

    .sd-quick-item:hover .sd-quick-arrow {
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

        .sd-class-info-item {
            background: #F8FBF9;
            border: 1px solid #E6F0EA;
            border-radius: 12px;
            padding: 0.85rem 0.75rem;
        }

        .sd-class-info-item:not(:last-child)::after {
            display: none;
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

        $hasPendingOffer = isset($latestOffer) && $latestOffer && $latestOffer->status_penawaran === 'Menunggu Respons Siswa';
        $isOfferClosed = !empty($offerIsClosed);
        $statusAlurAktif = ($pendaftaran && \Illuminate\Support\Facades\Schema::hasColumn('pendaftarans', 'status_alur'))
            ? $pendaftaran->status_alur
            : null;

        $isCancelled = $stateKey === 'dibatalkan_oleh_siswa'
            || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA;
        $isKedaluwarsa = $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_KEDALUWARSA;
        $isWaitingOpenStrict = $stateKey === 'menunggu_pembukaan_kelas'
            || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS;
        $isWaitingChoice = !$isWaitingOpenStrict && !$isCancelled && !$isKedaluwarsa && (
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
        } elseif ($isKedaluwarsa) {
            $actionCard = [
                'tone' => 'red',
                'badge' => 'Kedaluwarsa',
                'judul' => 'Batas waktu telah habis',
                'pesan' => ($pendaftaran && $pendaftaran->sumber_dp_pembukaan_kelas)
                    ? 'Batas waktu pembayaran sudah lewat. Hubungi Admin IEC jika masih ingin mengikuti kelas.'
                    : 'Batas waktu memilih jadwal telah lewat. Hubungi Admin IEC atau lakukan pendaftaran baru.',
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
            $actionCard = [
                'tone' => 'yellow',
                'badge' => 'Perlu Tindakan',
                'judul' => 'Jadwal pilihan awal belum tersedia',
                'pesan' => 'Silakan lihat penawaran jadwal untuk menentukan langkah selanjutnya.',
                'cta_label' => 'Lihat Penawaran Jadwal',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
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
        } elseif ($stateKey === 'menunggu_pembayaran' || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_DP) {
            $actionCard = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pembayaran',
                'judul' => 'Lanjutkan pembayaran biaya kursus',
                'pesan' => 'Jadwal kelasmu sudah siap. Selesaikan pembayaran (Bayar DP ' . $nominalDpFormatted . ' atau Bayar Lunas) untuk masuk Waiting List.',
                'cta_label' => 'Lihat Pembayaran',
                'cta_url' => route('siswa.pembayaran'),
            ];
            $deadlineChip = $batasDpChip;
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

        <!-- 1. WELCOME BANNER (Sapaan waktu + Nama siswa + Jenjang + Ilustrasi Inggris/London) -->
        <section class="sd-welcome-banner" aria-label="Sambutan Siswa">
            <div class="sd-welcome-content">
                <p class="sd-welcome-time">{{ $sapaanWaktu }}</p>
                <h1 class="sd-welcome-name">
                    <span>{{ $namaSiswa }}</span>
                    <span aria-hidden="true">👋</span>
                </h1>
                <p class="sd-welcome-sub">Selamat datang di International English Course (IEC).</p>
                @if($jenjangLabel)
                    <div class="sd-jenjang-pill">
                        <i class="bi bi-mortarboard-fill" aria-hidden="true"></i>
                        <span>Jenjang {{ $jenjangLabel }}</span>
                    </div>
                @endif
            </div>

            <!-- Ilustrasi Buku Bahasa Inggris, Headphone, Bendera Inggris & Landmark London -->
            <div class="sd-welcome-art" aria-hidden="true">
                <svg viewBox="0 0 420 170" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <!-- Soft hill / green glow -->
                    <path d="M18 170C70 112 150 94 238 118C310 138 368 95 420 55V170H18Z" fill="#CFEAD9" opacity="0.55"/>

                    <!-- London Skyline & Big Ben (soft emerald silhouette) -->
                    <g opacity="0.55">
                        <path d="M98 170V108H106V88L110 74L114 88V108H124V170H98Z" fill="#7AC79A"/>
                        <path d="M40 170V62L47 42L52 24L57 42L64 62V170H40Z" fill="#6BBF8E"/>
                        <rect x="44" y="68" width="16" height="16" rx="2" fill="#4EA876"/>
                        <circle cx="52" cy="76" r="5.5" fill="#EBF7EF"/>
                        <path d="M52 72.5V76L54.5 77.5" stroke="#097A4A" stroke-width="1.3" stroke-linecap="round"/>
                        <path d="M68 170V116H82V104L86 96L90 104V116H100V170H68Z" fill="#89CFA6"/>
                    </g>

                    <!-- UK Ribbon Curves (Red, White, Navy Blue accent) -->
                    <path d="M35 170C102 146 164 134 226 150C284 165 344 128 420 74V114C348 158 286 176 220 164C162 153 114 156 68 170H35Z" fill="#FFFFFF"/>
                    <path d="M48 170C112 148 168 139 224 154C284 170 348 134 420 82V98C350 144 286 174 222 161C166 149 118 154 74 170H48Z" fill="#C81E2B"/>
                    <path d="M90 170C144 156 186 154 230 163C292 175 352 146 420 102V130C356 162 296 176 230 170H90Z" fill="#1E3A5F"/>

                    <!-- Decorative Leaves -->
                    <path d="M188 134C170 112 164 88 172 68C190 78 202 98 204 124L188 134Z" fill="#2E9E5B"/>
                    <path d="M204 128C198 102 204 78 218 62C228 80 228 104 218 126L204 128Z" fill="#1F8548"/>

                    <!-- Union Jack Flag on Pole -->
                    <line x1="300" y1="128" x2="318" y2="28" stroke="#475569" stroke-width="3" stroke-linecap="round"/>
                    <g transform="translate(318,30) rotate(11)">
                        <rect x="0" y="0" width="60" height="38" rx="4" fill="#1E3A8A"/>
                        <path d="M0 0L60 38M60 0L0 38" stroke="#FFFFFF" stroke-width="6.5"/>
                        <path d="M0 0L60 38M60 0L0 38" stroke="#DC2626" stroke-width="2.5"/>
                        <path d="M30 0V38M0 19H60" stroke="#FFFFFF" stroke-width="10"/>
                        <path d="M30 0V38M0 19H60" stroke="#DC2626" stroke-width="5.5"/>
                    </g>

                    <!-- Headphones beside books -->
                    <g transform="translate(292, 92)">
                        <path d="M10 38C10 18 24 6 40 6C56 6 70 18 70 38" stroke="#1E3A5F" stroke-width="6" stroke-linecap="round"/>
                        <rect x="3" y="34" width="14" height="24" rx="7" fill="#097A4A"/>
                        <rect x="63" y="34" width="14" height="24" rx="7" fill="#097A4A"/>
                        <rect x="8" y="38" width="5" height="16" rx="2.5" fill="#A7F3D0"/>
                        <rect x="67" y="38" width="5" height="16" rx="2.5" fill="#A7F3D0"/>
                    </g>

                    <!-- Stack of English Books -->
                    <!-- Bottom Book (Dark Green) -->
                    <rect x="184" y="144" width="122" height="20" rx="5" fill="#164E37"/>
                    <rect x="190" y="148" width="106" height="12" rx="3" fill="#F8FAFC"/>
                    <!-- Middle Book (Red) -->
                    <rect x="190" y="122" width="114" height="22" rx="5" fill="#C81E2B"/>
                    <rect x="196" y="126" width="96" height="14" rx="3" fill="#FFFFFF"/>
                    <rect x="274" y="122" width="30" height="22" rx="4" fill="#A61722"/>
                    <!-- Top Standing Book ("English" Navy Blue) -->
                    <g transform="translate(206, 48) rotate(5)">
                        <rect x="0" y="0" width="84" height="72" rx="7" fill="#1D4378"/>
                        <rect x="6" y="4" width="74" height="64" rx="5" fill="#234E8C"/>
                        <rect x="74" y="5" width="8" height="62" rx="2" fill="#E2E8F0"/>
                        <text x="41" y="42" text-anchor="middle" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="14" font-weight="700">English</text>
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

            <!-- Kartu Informasi Kelas -->
            <section class="sd-card" aria-label="Informasi Kelas">
                <div class="sd-card-head">
                    <h2 class="sd-card-title">
                        <i class="bi bi-book" aria-hidden="true"></i>
                        <span>Informasi Kelas</span>
                    </h2>
                    @if(!empty($isAutoLevelBeginner))
                        <span class="sd-badge-soft">Otomatis</span>
                    @elseif($isPriorAssignedByOwner)
                        <span class="sd-badge-soft">Ditetapkan Owner</span>
                    @endif
                </div>

                <div class="sd-class-info-grid">
                    <div class="sd-class-info-item">
                        <div class="sd-class-info-icon" aria-hidden="true">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                        <div class="sd-class-info-val">{{ $jenisTampil }}</div>
                        <div class="sd-class-info-label">Jenis Kelas</div>
                    </div>

                    <div class="sd-class-info-item">
                        <div class="sd-class-info-icon" aria-hidden="true">
                            <i class="bi bi-bar-chart-line"></i>
                        </div>
                        <div class="sd-class-info-val">{{ $levelTampil }}</div>
                        <div class="sd-class-info-label">Level</div>
                    </div>

                    <div class="sd-class-info-item sd-class-info-item--schedule">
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
                        <i class="bi bi-calendar2-week sd-quick-icon sd-quick-icon--green" aria-hidden="true"></i>
                        <span class="sd-quick-label">Penawaran Jadwal</span>
                    </div>
                    <i class="bi bi-arrow-right sd-quick-arrow sd-quick-icon--green" aria-hidden="true"></i>
                </a>

                @if(!$isWaitingOpenStrict)
                    <a href="{{ route('siswa.pembayaran') }}" class="sd-quick-item sd-quick-item--cream">
                        <div class="sd-quick-left">
                            <i class="bi bi-credit-card sd-quick-icon sd-quick-icon--orange" aria-hidden="true"></i>
                            <span class="sd-quick-label">Pembayaran</span>
                        </div>
                        <i class="bi bi-arrow-right sd-quick-arrow text-dark" aria-hidden="true"></i>
                    </a>
                @else
                    <div class="sd-quick-item sd-quick-item--cream sd-quick-item--disabled" aria-disabled="true">
                        <div class="sd-quick-left">
                            <i class="bi bi-credit-card sd-quick-icon sd-quick-icon--orange" aria-hidden="true"></i>
                            <div>
                                <div class="sd-quick-label">Pembayaran</div>
                                <div class="sd-quick-sub">Tersedia saat kelas dibuka</div>
                            </div>
                        </div>
                    </div>
                @endif

                @if(!$isWaitingOpenStrict)
                    <a href="{{ route('siswa.posisi-antrean') }}" class="sd-quick-item sd-quick-item--mint">
                        <div class="sd-quick-left">
                            <i class="bi bi-people sd-quick-icon sd-quick-icon--teal" aria-hidden="true"></i>
                            <span class="sd-quick-label">Antrean Saya</span>
                        </div>
                        <i class="bi bi-arrow-right sd-quick-arrow sd-quick-icon--teal" aria-hidden="true"></i>
                    </a>
                @else
                    <a href="{{ route('siswa.status-waiting-list') }}" class="sd-quick-item sd-quick-item--mint">
                        <div class="sd-quick-left">
                            <i class="bi bi-people sd-quick-icon sd-quick-icon--teal" aria-hidden="true"></i>
                            <span class="sd-quick-label">Antrean Saya</span>
                        </div>
                        <i class="bi bi-arrow-right sd-quick-arrow sd-quick-icon--teal" aria-hidden="true"></i>
                    </a>
                @endif

                <a href="{{ route('siswa.informasi-kelas') }}" class="sd-quick-item sd-quick-item--blue">
                    <div class="sd-quick-left">
                        <i class="bi bi-book sd-quick-icon sd-quick-icon--blue" aria-hidden="true"></i>
                        <span class="sd-quick-label">Informasi Kelas</span>
                    </div>
                    <i class="bi bi-arrow-right sd-quick-arrow text-dark" aria-hidden="true"></i>
                </a>
            </div>
        </section>
    </div>
@endsection
