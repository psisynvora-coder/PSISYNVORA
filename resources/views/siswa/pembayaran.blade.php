@extends('layouts.dashboard')

@section('title', 'Pembayaran — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .pay-wrap {
        width: 100%;
        max-width: 100%;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 1.35rem;
    }

    /* ==================== BANNER UTAMA (IDENTITAS IEC + LONDON) ==================== */
    .pay-banner {
        position: relative;
        overflow: hidden;
        width: 100%;
        border-radius: 20px;
        background: linear-gradient(112deg, #F5FBF7 0%, #EAF7EE 54%, #DEF2E5 100%);
        border: 1px solid #D8EBE0;
        padding: 1.65rem 2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.5rem;
        box-shadow: 0 4px 16px rgba(6, 78, 59, 0.04);
    }

    .pay-banner-text {
        position: relative;
        z-index: 2;
        min-width: 0;
    }

    .pay-banner-title {
        font-size: clamp(1.45rem, 1.8vw + 0.95rem, 2rem);
        font-weight: 800;
        color: #132A3A;
        letter-spacing: -0.02em;
        line-height: 1.22;
        margin: 0 0 0.4rem 0;
    }

    .pay-banner-sub {
        font-size: clamp(0.92rem, 0.25vw + 0.86rem, 1.02rem);
        color: #42564C;
        line-height: 1.5;
        margin: 0;
    }

    .pay-banner-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 390px;
        max-width: 42%;
        margin: -1.65rem -2rem -1.65rem 0;
        align-self: stretch;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .pay-banner-art svg {
        width: 100%;
        height: 100%;
        min-height: 136px;
        display: block;
    }

    /* ==================== KARTU & LAYOUT 2 KOLOM (65% / 35%) ==================== */
    .pay-card {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 18px;
        padding: 1.55rem 1.75rem;
        box-shadow: 0 4px 16px rgba(19, 42, 31, 0.04);
    }

    .pay-section-head {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: clamp(1.08rem, 0.55vw + 0.92rem, 1.24rem);
        font-weight: 800;
        color: #132A3A;
        margin: 0 0 1rem 0;
    }

    .pay-section-head i {
        color: #097A4A;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .pay-two-col {
        display: grid;
        grid-template-columns: minmax(0, 65%) minmax(0, 35%);
        gap: 1.45rem;
        align-items: start;
    }

    .pay-stack {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        min-width: 0;
    }

    .pay-sidebar-col {
        position: sticky;
        top: 80px;
    }

    /* Pilihan Jenis & Metode */
    .pay-choice-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }

    .pay-choice-card {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        padding: 1.1rem 1.2rem;
        border-radius: 14px;
        border: 1.5px solid #DCE8E1;
        background: #FFFFFF;
        cursor: pointer;
        transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
        margin: 0;
        min-height: 84px;
    }

    .pay-choice-card:hover {
        border-color: #097A4A;
        background: #F6FBF8;
    }

    .pay-choice-card:has(input:checked),
    .pay-choice-card.is-selected {
        border-color: #097A4A;
        background: #EEF9F2;
        box-shadow: 0 0 0 3px rgba(9, 122, 74, 0.11);
    }

    .pay-choice-card input[type="radio"] {
        width: 19px;
        height: 19px;
        accent-color: #097A4A;
        margin-top: 3px;
        flex-shrink: 0;
    }

    .pay-choice-icon {
        font-size: 1.35rem;
        color: #097A4A;
        line-height: 1;
        margin-top: 2px;
        flex-shrink: 0;
    }

    .pay-choice-title {
        font-size: 1rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.28;
    }

    .pay-choice-sub {
        font-size: 0.86rem;
        color: #4E6157;
        line-height: 1.42;
        margin-top: 3px;
    }

    /* Kartu Ringkasan Nominal & Informasi Kelas (Lebar Penuh Kolom Kiri) */
    .pay-nominal-box {
        background: #EFF9F3;
        border: 1px solid #D5ECE0;
        border-radius: 18px;
        padding: 1.45rem 1.65rem;
        display: flex;
        flex-direction: column;
        gap: 1.1rem;
    }

    .pay-nominal-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding-bottom: 1.05rem;
        border-bottom: 1px solid #D5EAE0;
    }

    .pay-nominal-top-left {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .pay-wallet-icon {
        width: 54px;
        height: 54px;
        border-radius: 14px;
        background: #FFFFFF;
        border: 1px solid #CBE7D6;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.65rem;
        flex-shrink: 0;
    }

    .pay-nominal-label {
        font-size: 0.88rem;
        font-weight: 700;
        color: #465B50;
        margin-bottom: 0.15rem;
    }

    .pay-nominal-value {
        font-size: clamp(1.7rem, 2.4vw, 2.2rem);
        font-weight: 800;
        color: #097A4A;
        letter-spacing: -0.025em;
        line-height: 1.15;
    }

    .pay-sisa-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.42rem 0.9rem;
        border-radius: 999px;
        background: #FFFFFF;
        border: 1px solid #CBE7D6;
        color: #244032;
        font-size: 0.84rem;
        font-weight: 700;
    }

    .pay-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem 1.25rem;
        font-size: 0.94rem;
    }

    .pay-meta-list {
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
        font-size: 0.93rem;
    }

    .pay-meta-row {
        display: grid;
        grid-template-columns: 22px 96px 12px minmax(0, 1fr);
        align-items: baseline;
        gap: 4px;
        color: #243A30;
    }

    .pay-meta-row i {
        color: #097A4A;
        font-size: 1rem;
    }

    .pay-meta-row .pay-meta-val {
        font-weight: 700;
        color: #132A3A;
        overflow-wrap: break-word;
    }

    /* QRIS Box (Kolom Kanan — Sejajar dengan Formulir) */
    .pay-qris-box {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 18px;
        padding: 1.45rem 1.5rem;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 16px rgba(19, 42, 31, 0.04);
    }

    .pay-qris-box img {
        width: 100%;
        max-width: 240px;
        max-height: 240px;
        object-fit: contain;
        border-radius: 12px;
        border: 1px solid #E5EFEA;
        padding: 8px;
        background: #FFFFFF;
        margin: 0.65rem auto 0.75rem;
    }

    /* Upload Dropzone */
    .pay-upload-zone {
        border: 1.5px dashed #B8D4C4;
        border-radius: 14px;
        background: #FAFDFB;
        padding: 1.45rem 1.3rem;
        text-align: center;
        transition: border-color 0.16s ease, background-color 0.16s ease;
    }

    .pay-upload-zone:hover {
        border-color: #097A4A;
        background: #F1FAF5;
    }

    .pay-upload-preview {
        border: 1px solid #D3E8DC;
        border-radius: 12px;
        background: #FFFFFF;
        padding: 0.95rem;
        margin-top: 1rem;
        text-align: center;
    }

    .pay-upload-preview img {
        max-width: 100%;
        max-height: 240px;
        border-radius: 8px;
        object-fit: contain;
    }

    .pay-submit-btn {
        width: 100%;
        min-height: 52px;
        border-radius: 12px;
        background: #097A4A;
        border: 1px solid #097A4A;
        color: #FFFFFF;
        font-size: 1rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        margin-top: 1.15rem;
        box-shadow: 0 4px 12px rgba(9, 122, 74, 0.22);
        transition: background-color 0.16s ease, transform 0.16s ease;
    }

    .pay-submit-btn:hover,
    .pay-submit-btn:focus-visible {
        background: #07633C;
        border-color: #07633C;
        color: #FFFFFF;
        transform: translateY(-1px);
    }

    /* Langkah Pembayaran */
    .pay-steps-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 0.9rem;
    }

    .pay-steps-list li {
        display: flex;
        align-items: flex-start;
        gap: 0.8rem;
        font-size: 0.93rem;
        color: #2B3F35;
        line-height: 1.5;
    }

    .pay-step-num {
        width: 28px;
        height: 28px;
        border-radius: 999px;
        background: #E2F4EA;
        color: #097A4A;
        font-size: 0.84rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }

    /* Panel Perlu Perbaikan (Merah Lembut — Persis Referensi #2) */
    .pay-revision-panel {
        background: #FFF5F5;
        border: 1.5px solid #F5C2C2;
        border-radius: 18px;
        padding: 1.35rem 1.4rem;
    }

    .pay-revision-head {
        display: flex;
        align-items: center;
        gap: 9px;
        color: #B91C1C;
        font-size: 1.15rem;
        font-weight: 800;
        margin-bottom: 0.55rem;
    }

    .pay-revision-reason-box {
        background: #FFFBF4;
        border: 1px solid #F3D8D8;
        border-radius: 12px;
        padding: 0.9rem 1rem;
        margin: 0.9rem 0;
        font-size: 0.89rem;
        color: #1F2937;
        line-height: 1.5;
    }

    .pay-revision-meta {
        background: #FFFFFF;
        border: 1px solid #F3D8D8;
        border-radius: 12px;
        padding: 0.8rem 0.95rem;
        font-size: 0.84rem;
        color: #374151;
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }

    /* Banner Status (Terverifikasi / Menunggu Verifikasi / Menunggu Owner) */
    .pay-status-banner {
        border-radius: 16px;
        padding: 1.2rem 1.45rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .pay-status-banner--green {
        background: #EFFAF3;
        border: 1.5px solid #BDE6CE;
    }

    .pay-status-banner--amber {
        background: #FFFBF2;
        border: 1.5px solid #F2DFB6;
    }

    .pay-status-banner--blue {
        background: #F0F6FF;
        border: 1.5px solid #C8DDFB;
    }

    .pay-status-icon {
        width: 46px;
        height: 46px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        flex-shrink: 0;
    }

    .pay-status-icon--green { background: #16A34A; color: #FFFFFF; }
    .pay-status-icon--amber { background: #F59E0B; color: #FFFFFF; }
    .pay-status-icon--blue  { background: #1E3A5F; color: #FFFFFF; }

    .pay-detail-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
        gap: 1.1rem;
        align-items: stretch;
    }

    .pay-info-panel {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 16px;
        padding: 1.25rem 1.35rem;
    }

    .pay-info-table {
        display: flex;
        flex-direction: column;
        gap: 0.7rem;
        font-size: 0.9rem;
    }

    .pay-info-line {
        display: grid;
        grid-template-columns: 145px 12px minmax(0, 1fr);
        align-items: center;
        padding-bottom: 0.65rem;
        border-bottom: 1px solid #EEF4F0;
    }

    .pay-info-line:last-child {
        padding-bottom: 0;
        border-bottom: none;
    }

    /* Kartu Terima Kasih (Persis Referensi #1) */
    .pay-thankyou-card {
        background: #EFFAF3;
        border: 1px solid #D3ECE0;
        border-radius: 16px;
        padding: 1.25rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
    }

    /* Responsive Breakpoints */
    @media (max-width: 1023.98px) {
        .pay-two-col,
        .pay-detail-grid {
            grid-template-columns: 1fr;
        }

        .pay-sidebar-col {
            position: static;
        }
    }

    @media (max-width: 767.98px) {
        .pay-banner {
            padding: 1.25rem 1.2rem;
            border-radius: 16px;
            flex-direction: column;
            align-items: flex-start;
        }

        .pay-banner-art {
            width: calc(100% + 2.4rem);
            max-width: none;
            margin: 0.25rem -1.2rem -1.25rem -1.2rem;
            max-height: 112px;
            overflow: hidden;
        }

        .pay-card,
        .pay-revision-panel,
        .pay-nominal-box,
        .pay-qris-box {
            padding: 1.2rem 1.15rem;
            border-radius: 16px;
        }

        .pay-choice-grid,
        .pay-meta-grid {
            grid-template-columns: 1fr;
        }

        .pay-info-line {
            grid-template-columns: 120px 10px minmax(0, 1fr);
            font-size: 0.85rem;
        }

        .pay-thankyou-card {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>
@endpush

@section('content')
    @php
        $kondisi = $paymentCondition ?? 'belum_bayar';
        $latestTx = $latestPaymentTx ?? ($paymentTransactions->first() ?? null);
        $verifiedTx = $paymentTransactions->first(fn ($t) => $t->status === \App\Models\PembayaranTransaksi::STATUS_TERVERIFIKASI);
        $displayTx = $kondisi === 'terverifikasi' ? ($verifiedTx ?? $latestTx) : $latestTx;

        $selectedMethod = old('metode_pembayaran', in_array($metodePembayaran, ['QRIS', 'Tunai'], true) ? $metodePembayaran : ($qrisAvailable ? 'QRIS' : 'Tunai'));
        $selectedJenis = old('jenis_pembayaran', !empty($canUploadPelunasan) ? \App\Models\PembayaranTransaksi::JENIS_KURSUS_BULANAN : \App\Models\PembayaranTransaksi::JENIS_PENDAFTARAN);
        $activeNominal = \App\Models\PembayaranTransaksi::isMonthlyType($selectedJenis)
            ? ($biayaKursusBulanan ?? 0)
            : ($biayaPendaftaran ?? $nominalDp ?? 0);
        $activeNominalFormatted = $activeNominal > 0 ? 'Rp ' . number_format($activeNominal, 0, ',', '.') : ($biayaPendaftaranFormatted ?? $nominalDpFormatted);

        $txNominalFormatted = ($displayTx && $displayTx->nominal > 0)
            ? 'Rp ' . number_format((int) $displayTx->nominal, 0, ',', '.')
            : ($biayaPendaftaranFormatted ?? $nominalDpFormatted);
        $txMetode = ($displayTx && $displayTx->metode_pembayaran)
            ? $displayTx->metode_pembayaran
            : ($metodePembayaran ?: 'QRIS');
        $txJenis = ($displayTx && $displayTx->jenis_pembayaran)
            ? \App\Models\PembayaranTransaksi::displayJenisLabel($displayTx->jenis_pembayaran)
            : 'Pendaftaran';
        $txTanggal = ($displayTx && ($displayTx->verified_at ?? $displayTx->submitted_at ?? $displayTx->created_at))
            ? \Carbon\Carbon::parse($displayTx->verified_at ?? $displayTx->submitted_at ?? $displayTx->created_at)->format('d M Y, H.i') . ' WITA'
            : '-';

        $alasanPerbaikan = ($latestTx && trim((string) $latestTx->catatan_admin) !== '')
            ? $latestTx->catatan_admin
            : ($catatanPembayaran ?: 'Bukti pembayaran belum sesuai. Silakan unggah bukti pembayaran yang jelas dan sesuai nominal.');
        $tanggalPemeriksaan = ($latestTx && ($latestTx->admin_reviewed_at ?? $latestTx->verified_at ?? $latestTx->updated_at))
            ? \Carbon\Carbon::parse($latestTx->admin_reviewed_at ?? $latestTx->verified_at ?? $latestTx->updated_at)->format('d M Y, H.i') . ' WITA'
            : '-';

        $hariTampil = ($hariPembelajaran && $hariPembelajaran !== 'Belum ditentukan') ? $hariPembelajaran : $jadwalPembelajaran;
        $waktuTampil = ($jamPembelajaran && $jamPembelajaran !== 'Belum ditentukan') ? $jamPembelajaran : '-';
    @endphp

    <div class="pay-wrap">
        <!-- BANNER UTAMA (KONSISTEN DI SEMUA 5 KONDISI) -->
        <section class="pay-banner" aria-label="Header Pembayaran">
            <div class="pay-banner-text">
                <h1 class="pay-banner-title">Pembayaran Biaya Kursus</h1>
                <p class="pay-banner-sub">Selesaikan pembayaran untuk mengamankan tempat di kelas.</p>
            </div>
            <div class="pay-banner-art" aria-hidden="true">
                <svg viewBox="0 0 380 140" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <path d="M12 140C65 92 142 78 220 98C288 116 336 78 380 44V140H12Z" fill="#CFEAD9" opacity="0.55"/>
                    <g opacity="0.52">
                        <path d="M36 140V52L42 36L46 20L50 36L56 52V140H36Z" fill="#6BBF8E"/>
                        <circle cx="46" cy="64" r="5" fill="#EBF7EF"/>
                        <path d="M62 140V96H76V84L80 76L84 84V96H94V140H62Z" fill="#89CFA6"/>
                    </g>
                    <path d="M30 140C92 120 148 110 206 123C260 135 316 105 380 62V95C318 130 262 145 202 135C148 126 104 129 60 140H30Z" fill="#FFFFFF"/>
                    <path d="M44 140C102 122 152 114 204 126C260 139 318 110 380 68V82C318 120 262 143 204 132C152 122 108 127 66 140H44Z" fill="#C81E2B"/>
                    <path d="M84 140C132 128 170 127 210 134C266 144 322 120 380 84V108C322 134 268 145 210 140H84Z" fill="#1E3A5F"/>
                    <path d="M168 112C152 94 148 74 155 56C171 65 182 82 183 104L168 112Z" fill="#2E9E5B"/>
                    <line x1="272" y1="106" x2="288" y2="22" stroke="#475569" stroke-width="2.6" stroke-linecap="round"/>
                    <g transform="translate(288,24) rotate(11)">
                        <rect x="0" y="0" width="52" height="32" rx="3" fill="#1E3A8A"/>
                        <path d="M0 0L52 32M52 0L0 32" stroke="#FFFFFF" stroke-width="5.5"/>
                        <path d="M0 0L52 32M52 0L0 32" stroke="#DC2626" stroke-width="2.2"/>
                        <path d="M26 0V32M0 16H52" stroke="#FFFFFF" stroke-width="8.5"/>
                        <path d="M26 0V32M0 16H52" stroke="#DC2626" stroke-width="4.5"/>
                    </g>
                    <g transform="translate(256, 76)">
                        <path d="M8 32C8 15 20 5 34 5C48 5 60 15 60 32" stroke="#1E3A5F" stroke-width="5" stroke-linecap="round"/>
                        <rect x="2" y="28" width="12" height="20" rx="6" fill="#097A4A"/>
                        <rect x="54" y="28" width="12" height="20" rx="6" fill="#097A4A"/>
                    </g>
                    <rect x="166" y="118" width="104" height="16" rx="4" fill="#164E37"/>
                    <rect x="172" y="100" width="96" height="18" rx="4" fill="#C81E2B"/>
                    <g transform="translate(184, 38) rotate(5)">
                        <rect x="0" y="0" width="72" height="62" rx="6" fill="#1D4378"/>
                        <text x="36" y="36" text-anchor="middle" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="12" font-weight="700">English</text>
                    </g>
                </svg>
            </div>
        </section>

        @include('partials.flash-alerts')

        @if(!$pendaftaran || !$hasOwnerPlacement)
            <!-- Belum memenuhi syarat pembayaran -->
            <section class="pay-card">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="pay-section-head mb-0">
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        <span>Pembayaran Belum Tersedia</span>
                    </h2>
                    @include('partials.status-badge', ['status' => 'Menunggu Keputusan Owner', 'tone' => 'yellow', 'size' => 'sm'])
                </div>
                <p class="text-iec-secondary mb-0" style="font-size: 0.92rem; line-height: 1.6;">
                    Pilihan kelas dan jadwal saat pendaftaran masih dalam proses. Menu Pembayaran akan aktif setelah kelas dan jadwalmu dikonfirmasi.
                </p>
            </section>
        @elseif(!empty($offerBlocksPayment))
            <section class="pay-card">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="pay-section-head mb-0">
                        <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                        <span>Pembayaran Belum Dapat Dilakukan</span>
                    </h2>
                    @include('partials.status-badge', ['status' => $latestOffer ? $latestOffer->status_penawaran : 'Menunggu Persetujuan Siswa', 'tone' => 'yellow', 'size' => 'sm'])
                </div>
                <p class="text-iec-secondary mb-3" style="font-size: 0.92rem; line-height: 1.6;">
                    Silakan tinjau dan konfirmasi penawaran jadwal terlebih dahulu sebelum melakukan pembayaran.
                </p>
                <a href="{{ route('siswa.penawaran-jadwal') }}" class="btn btn-iec rounded-pill px-4 fw-semibold">
                    <i class="bi bi-calendar2-check me-1" aria-hidden="true"></i>Buka Penawaran Jadwal
                </a>
            </section>

        @elseif($kondisi === 'terverifikasi')
            <!-- ========================================================================= -->
            <!-- KONDISI 5: PEMBAYARAN TERVERIFIKASI (PERSIS SCREENSHOT REFERENSI #1)      -->
            <!-- ========================================================================= -->
            <section class="pay-status-banner pay-status-banner--green" aria-label="Status Pembayaran Terverifikasi">
                <div class="d-flex align-items-center gap-3">
                    <div class="pay-status-icon pay-status-icon--green" aria-hidden="true">
                        <i class="bi bi-check-lg"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-1" style="font-size: 1.18rem; color: #085A34;">Pembayaran Terverifikasi — Pembayaran Berhasil Dikonfirmasi</h2>
                        <p class="mb-0" style="font-size: 0.9rem; color: #2D4F3E;">Bukti pembayaran Anda telah diperiksa dan dinyatakan sesuai.</p>
                    </div>
                </div>
                <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #D6F2E1; color: #085A34; font-size: 0.84rem;">
                    <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Terverifikasi
                </span>
            </section>

            <section class="pay-card" aria-label="Detail Pembayaran">
                <h3 class="pay-section-head">
                    <i class="bi bi-wallet2" aria-hidden="true"></i>
                    <span>Detail Pembayaran</span>
                </h3>

                <div class="pay-detail-grid">
                    <div class="pay-nominal-box">
                        <div class="pay-nominal-top">
                            <div class="pay-wallet-icon" aria-hidden="true"><i class="bi bi-wallet2"></i></div>
                            <div>
                                <div class="pay-nominal-label">Nominal Pembayaran</div>
                                <div class="pay-nominal-value">{{ $txNominalFormatted }}</div>
                            </div>
                        </div>
                        <div class="pay-meta-list">
                            <div class="pay-meta-row">
                                <i class="bi bi-book" aria-hidden="true"></i>
                                <span>Jenis Kelas</span><span>:</span>
                                <span class="pay-meta-val">{{ $jenisKelas }}</span>
                            </div>
                            <div class="pay-meta-row">
                                <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                                <span>Level</span><span>:</span>
                                <span class="pay-meta-val">{{ $levelKelas }}</span>
                            </div>
                            <div class="pay-meta-row">
                                <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                                <span>Jadwal</span><span>:</span>
                                <span class="pay-meta-val">{{ $hariTampil }}</span>
                            </div>
                            <div class="pay-meta-row">
                                <i class="bi bi-clock" aria-hidden="true"></i>
                                <span>Waktu</span><span>:</span>
                                <span class="pay-meta-val">{{ $waktuTampil }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pay-info-panel">
                        <h4 class="pay-section-head" style="font-size: 1rem;">
                            <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                            <span>Informasi Pembayaran</span>
                        </h4>
                        <div class="pay-info-table">
                            <div class="pay-info-line">
                                <span class="text-iec-muted">Jenis Pembayaran</span><span>:</span>
                                <span class="fw-bold text-dark">{{ $txJenis }}</span>
                            </div>
                            <div class="pay-info-line">
                                <span class="text-iec-muted">Metode Pembayaran</span><span>:</span>
                                <span class="fw-bold text-dark">{{ $txMetode }}</span>
                            </div>
                            <div class="pay-info-line">
                                <span class="text-iec-muted">Tanggal Pembayaran</span><span>:</span>
                                <span class="fw-bold text-dark">{{ $txTanggal }}</span>
                            </div>
                            <div class="pay-info-line">
                                <span class="text-iec-muted">Status Pembayaran</span><span>:</span>
                                <span>
                                    <span class="badge rounded-pill px-3 py-1 fw-bold" style="background: #D6F2E1; color: #085A34; font-size: 0.82rem;">Terverifikasi</span>
                                </span>
                            </div>
                            @if(!$isLunas && ($sisaTagihan ?? 0) > 0)
                                <div class="pay-info-line">
                                    <span class="text-iec-muted">Sisa Biaya</span><span>:</span>
                                    <span class="fw-bold text-warning-emphasis">{{ $sisaTagihanFormatted }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <!-- Kartu Penutup Terima Kasih -->
            <section class="pay-thankyou-card" aria-label="Konfirmasi Selesai">
                <div class="d-flex align-items-center gap-3">
                    <div class="pay-wallet-icon" style="border-radius: 999px; background: #FFFFFF;" aria-hidden="true">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-1" style="font-size: 1.08rem; color: #085A34;">Terima Kasih!</h3>
                        <p class="mb-0" style="font-size: 0.9rem; color: #2D4F3E;">
                            Pembayaran Anda telah dikonfirmasi. Silakan pantau Dashboard untuk informasi selanjutnya.
                        </p>
                    </div>
                </div>
                <a href="{{ route('siswa.dashboard') }}" class="btn btn-iec rounded-pill px-4 fw-semibold" style="white-space: nowrap;">
                    Ke Dashboard <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </section>

            @if(!empty($canUploadPelunasan))
                <!-- Pembayaran Kursus Bulanan (terpisah dari Biaya Pendaftaran) -->
                <section class="pay-card">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <div class="fw-bold text-dark">Pembayaran Kursus Bulanan</div>
                            <div class="text-iec-muted small">
                                Tarif bulanan: <strong class="text-iec">{{ $biayaKursusBulananFormatted ?? '-' }}/bulan</strong>
                                &bull; Terverifikasi: <strong>{{ $monthlyVerifiedCount ?? 0 }} bulan</strong>
                            </div>
                        </div>
                        <button type="button" class="btn btn-iec-outline rounded-pill px-4 fw-semibold" onclick="document.getElementById('formPelunasanSisa').classList.toggle('d-none')">
                            Bayar Kursus Bulanan
                        </button>
                    </div>

                    <form id="formPelunasanSisa" action="{{ route('siswa.pembayaran.submit') }}" method="POST" enctype="multipart/form-data" class="mt-3 pt-3 border-top d-none">
                        @csrf
                        <input type="hidden" name="jenis_pembayaran" value="Kursus Bulanan">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label iec-label">Metode Pembayaran</label>
                                <select name="metode_pembayaran" class="form-select iec-select" required>
                                    @if($qrisAvailable)
                                        <option value="QRIS">QRIS</option>
                                    @endif
                                    <option value="Tunai">Tunai</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label iec-label">Unggah Bukti Kursus Bulanan ({{ $biayaKursusBulananFormatted ?? '-' }})</label>
                                <input type="file" name="bukti_pembayaran" class="form-control iec-input" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-iec w-100 fw-semibold">Kirim Bukti Pembayaran</button>
                            </div>
                        </div>
                    </form>
                </section>
            @endif

        @elseif($kondisi === 'menunggu_konfirmasi_owner')
            <!-- ========================================================================= -->
            <!-- KONDISI 4: MENUNGGU KONFIRMASI AKHIR OWNER                                -->
            <!-- ========================================================================= -->
            <section class="pay-status-banner pay-status-banner--blue" aria-label="Menunggu Konfirmasi Owner">
                <div class="d-flex align-items-center gap-3">
                    <div class="pay-status-icon pay-status-icon--blue" aria-hidden="true">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-1" style="font-size: 1.15rem; color: #1E3A5F;">Sedang Dalam Pemeriksaan Verifikasi Admin</h2>
                        <p class="mb-0" style="font-size: 0.9rem; color: #334E68;">
                            Bukti pembayaran Anda sedang dicocokkan ulang dan diverifikasi secara final oleh Admin IEC. Anda tidak perlu mengunggah ulang bukti pembayaran.
                        </p>
                    </div>
                </div>
                <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #DBEAFE; color: #1E3A8A; font-size: 0.82rem;">
                    Menunggu Konfirmasi Owner
                </span>
            </section>

            <section class="pay-card" aria-label="Ringkasan Transaksi">
                <h3 class="pay-section-head">
                    <i class="bi bi-receipt" aria-hidden="true"></i>
                    <span>Detail Pembayaran</span>
                </h3>
                <div class="pay-detail-grid">
                    <div class="pay-nominal-box">
                        <div class="pay-nominal-top">
                            <div class="pay-wallet-icon" aria-hidden="true"><i class="bi bi-wallet2"></i></div>
                            <div>
                                <div class="pay-nominal-label">Nominal Pembayaran</div>
                                <div class="pay-nominal-value">{{ $txNominalFormatted }}</div>
                            </div>
                        </div>
                        <div class="pay-meta-list">
                            <div class="pay-meta-row"><i class="bi bi-book" aria-hidden="true"></i><span>Jenis Kelas</span><span>:</span><span class="pay-meta-val">{{ $jenisKelas }}</span></div>
                            <div class="pay-meta-row"><i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Level</span><span>:</span><span class="pay-meta-val">{{ $levelKelas }}</span></div>
                            <div class="pay-meta-row"><i class="bi bi-calendar2-week" aria-hidden="true"></i><span>Jadwal</span><span>:</span><span class="pay-meta-val">{{ $hariTampil }}</span></div>
                            <div class="pay-meta-row"><i class="bi bi-clock" aria-hidden="true"></i><span>Waktu</span><span>:</span><span class="pay-meta-val">{{ $waktuTampil }}</span></div>
                        </div>
                    </div>
                    <div class="pay-info-panel">
                        <div class="pay-info-table">
                            <div class="pay-info-line"><span class="text-iec-muted">Jenis Pembayaran</span><span>:</span><span class="fw-bold">{{ $txJenis }}</span></div>
                            <div class="pay-info-line"><span class="text-iec-muted">Metode Pembayaran</span><span>:</span><span class="fw-bold">{{ $txMetode }}</span></div>
                            <div class="pay-info-line"><span class="text-iec-muted">Tanggal Pengiriman</span><span>:</span><span class="fw-bold">{{ $txTanggal }}</span></div>
                            <div class="pay-info-line"><span class="text-iec-muted">Status Pembayaran</span><span>:</span><span class="badge rounded-pill px-3 py-1 fw-bold" style="background: #DBEAFE; color: #1E3A8A;">Menunggu Konfirmasi Owner</span></div>
                        </div>
                    </div>
                </div>
            </section>

        @elseif($kondisi === 'menunggu_verifikasi')
            <!-- ========================================================================= -->
            <!-- KONDISI 3: MENUNGGU VERIFIKASI ADMIN                                      -->
            <!-- ========================================================================= -->
            <section class="pay-status-banner pay-status-banner--amber" aria-label="Menunggu Verifikasi">
                <div class="d-flex align-items-center gap-3">
                    <div class="pay-status-icon pay-status-icon--amber" aria-hidden="true">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-1" style="font-size: 1.15rem; color: #92400E;">Bukti pembayaran berhasil dikirim</h2>
                        <p class="mb-0" style="font-size: 0.9rem; color: #78350F;">
                            Bukti pembayaran Anda sedang diperiksa oleh Admin IEC. Anda tidak perlu mengirim ulang bukti selama proses pemeriksaan berlangsung.
                        </p>
                    </div>
                </div>
                <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #FEF3C7; color: #92400E; font-size: 0.82rem;">
                    Menunggu Verifikasi
                </span>
            </section>

            <section class="pay-card" aria-label="Ringkasan Pembayaran Menunggu Verifikasi">
                <h3 class="pay-section-head">
                    <i class="bi bi-receipt" aria-hidden="true"></i>
                    <span>Detail Pembayaran</span>
                </h3>
                <div class="pay-detail-grid">
                    <div class="pay-nominal-box">
                        <div class="pay-nominal-top">
                            <div class="pay-wallet-icon" aria-hidden="true"><i class="bi bi-wallet2"></i></div>
                            <div>
                                <div class="pay-nominal-label">Nominal Pembayaran</div>
                                <div class="pay-nominal-value">{{ $txNominalFormatted }}</div>
                            </div>
                        </div>
                        <div class="pay-meta-list">
                            <div class="pay-meta-row"><i class="bi bi-book" aria-hidden="true"></i><span>Jenis Kelas</span><span>:</span><span class="pay-meta-val">{{ $jenisKelas }}</span></div>
                            <div class="pay-meta-row"><i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Level</span><span>:</span><span class="pay-meta-val">{{ $levelKelas }}</span></div>
                            <div class="pay-meta-row"><i class="bi bi-calendar2-week" aria-hidden="true"></i><span>Jadwal</span><span>:</span><span class="pay-meta-val">{{ $hariTampil }}</span></div>
                            <div class="pay-meta-row"><i class="bi bi-clock" aria-hidden="true"></i><span>Waktu</span><span>:</span><span class="pay-meta-val">{{ $waktuTampil }}</span></div>
                        </div>
                    </div>
                    <div class="pay-info-panel">
                        <div class="pay-info-table">
                            <div class="pay-info-line"><span class="text-iec-muted">Jenis Pembayaran</span><span>:</span><span class="fw-bold">{{ $txJenis }}</span></div>
                            <div class="pay-info-line"><span class="text-iec-muted">Metode Pembayaran</span><span>:</span><span class="fw-bold">{{ $txMetode }}</span></div>
                            <div class="pay-info-line"><span class="text-iec-muted">Tanggal Pengiriman</span><span>:</span><span class="fw-bold">{{ $txTanggal }}</span></div>
                            <div class="pay-info-line"><span class="text-iec-muted">Status Pembayaran</span><span>:</span><span class="badge rounded-pill px-3 py-1 fw-bold" style="background: #FEF3C7; color: #92400E;">Menunggu Verifikasi</span></div>
                        </div>
                    </div>
                </div>
            </section>

        @else
            <!-- ========================================================================= -->
            <!-- KONDISI 1 (BELUM BAYAR) & KONDISI 2 (PERLU PERBAIKAN + KIRIM ULANG)       -->
            <!-- ========================================================================= -->
            @php $isRevisionMode = $kondisi === 'perlu_perbaikan'; @endphp

            <div class="pay-two-col">
                <!-- KOLOM KIRI: FORM PEMBAYARAN / KIRIM ULANG -->
                <form action="{{ route('siswa.pembayaran.submit') }}" method="POST" enctype="multipart/form-data" class="pay-stack" id="payMainForm">
                    @csrf

                    <!-- 1. Ringkasan Tagihan (Pendaftaran / Kursus Bulanan) -->
                    <section class="pay-card">
                        <h2 class="pay-section-head">
                            <i class="bi bi-credit-card" aria-hidden="true"></i>
                            <span>Tagihan Pembayaran</span>
                        </h2>

                        @if(!empty($canUploadPelunasan))
                            <input type="hidden" name="jenis_pembayaran" value="Kursus Bulanan">
                            <div class="p-3 rounded-3" style="background: #EFF9F3; font-size: 0.88rem;">
                                <div class="fw-bold text-dark mb-1">Kursus Bulanan</div>
                                <div>Nominal tagihan bulanan: <strong class="text-iec">{{ $biayaKursusBulananFormatted ?? '-' }}</strong> / bulan</div>
                            </div>
                        @else
                            <input type="hidden" name="jenis_pembayaran" value="Pendaftaran">
                            <div class="p-3 rounded-3 border" style="background: #EFF9F3; border-color: #BFE6CE !important; font-size: 0.88rem;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                    <span class="fw-bold text-dark">Biaya Pendaftaran (Sekali di Awal)</span>
                                    <span class="fw-bold text-iec" style="font-size: 1rem;">{{ $biayaPendaftaranFormatted ?? $nominalDpFormatted }}</span>
                                </div>
                                <div class="text-iec-muted small">
                                    Biaya kursus bulanan (<strong>{{ $biayaKursusBulananFormatted ?? '-' }}/bulan</strong>) ditagihkan terpisah setiap bulan.
                                </div>
                            </div>
                        @endif
                    </section>

                    <!-- 2. Pilih Metode Pembayaran (QRIS / Tunai) -->
                    <section class="pay-card">
                        <h2 class="pay-section-head">
                            <i class="bi bi-wallet2" aria-hidden="true"></i>
                            <span>Pilih Metode Pembayaran</span>
                        </h2>
                        <div class="pay-choice-grid">
                            <label class="pay-choice-card {{ $selectedMethod === 'QRIS' ? 'is-selected' : '' }} {{ !$qrisAvailable ? 'opacity-50' : '' }}" for="metode_qris" @if(!$qrisAvailable) style="cursor: not-allowed;" @endif>
                                <input type="radio" name="metode_pembayaran" id="metode_qris" value="QRIS" {{ $selectedMethod === 'QRIS' && $qrisAvailable ? 'checked' : '' }} {{ !$qrisAvailable ? 'disabled' : '' }} required>
                                <i class="bi bi-qr-code-scan pay-choice-icon" aria-hidden="true"></i>
                                <div>
                                    <div class="pay-choice-title">Bayar dengan QRIS</div>
                                    <div class="pay-choice-sub">{{ $qrisAvailable ? 'Scan QRIS resmi IEC.' : 'QRIS belum tersedia saat ini.' }}</div>
                                </div>
                            </label>

                            <label class="pay-choice-card {{ $selectedMethod === 'Tunai' ? 'is-selected' : '' }}" for="metode_tunai">
                                <input type="radio" name="metode_pembayaran" id="metode_tunai" value="Tunai" {{ $selectedMethod === 'Tunai' ? 'checked' : '' }} required>
                                <i class="bi bi-shop pay-choice-icon" aria-hidden="true"></i>
                                <div>
                                    <div class="pay-choice-title">Bayar Tunai</div>
                                    <div class="pay-choice-sub">Bayar langsung di kantor IEC.</div>
                                </div>
                            </label>
                        </div>
                        @error('metode_pembayaran')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </section>

                    <!-- 3. Ringkasan Nominal & Informasi Kelas (Lebar Penuh Kolom Kiri) -->
                    @php
                        $sisaDpCalc = max(0, (int) ($totalBiaya ?? 0) - (int) ($nominalDp ?? 0));
                        $sisaDpFormatted = 'Rp ' . number_format($sisaDpCalc, 0, ',', '.');
                    @endphp
                    <section class="pay-nominal-box" aria-label="Nominal Pembayaran">
                        <div class="pay-nominal-top">
                            <div class="pay-nominal-top-left">
                                <div class="pay-wallet-icon" aria-hidden="true"><i class="bi bi-wallet2"></i></div>
                                <div>
                                    <div class="pay-nominal-label">Nominal Pembayaran</div>
                                    <div class="pay-nominal-value" id="displayNominalAmount">{{ $activeNominalFormatted }}</div>
                                </div>
                            </div>
                            <div class="pay-sisa-chip" id="displaySisaChip" data-sisa-dp="Sisa pembayaran: {{ $sisaDpFormatted }}" data-sisa-lunas="Lunas — tanpa sisa pembayaran">
                                <i class="bi bi-info-circle text-iec" aria-hidden="true"></i>
                                <span id="displaySisaText">{{ $selectedJenis === 'Lunas' ? 'Lunas — tanpa sisa pembayaran' : 'Sisa pembayaran: ' . $sisaDpFormatted }}</span>
                            </div>
                        </div>
                        <div class="pay-meta-grid">
                            <div class="pay-meta-row"><i class="bi bi-book" aria-hidden="true"></i><span>Jenis Kelas</span><span>:</span><span class="pay-meta-val">{{ $jenisKelas }}</span></div>
                            <div class="pay-meta-row"><i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Level</span><span>:</span><span class="pay-meta-val">{{ $levelKelas }}</span></div>
                            <div class="pay-meta-row"><i class="bi bi-calendar2-week" aria-hidden="true"></i><span>Jadwal</span><span>:</span><span class="pay-meta-val">{{ $hariTampil }}</span></div>
                            <div class="pay-meta-row"><i class="bi bi-clock" aria-hidden="true"></i><span>Waktu</span><span>:</span><span class="pay-meta-val">{{ $waktuTampil }}</span></div>
                        </div>
                    </section>

                    <!-- 4. Form Unggah / Kirim Ulang Bukti Pembayaran (QRIS & Kuitansi Tunai IEC) -->
                    <section class="pay-card" id="panelUploadBukti">
                        <h2 class="pay-section-head mb-1">
                            <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                            <span id="uploadBuktiHeading"
                                  data-qris="{{ $isRevisionMode ? 'Kirim Ulang Bukti Pembayaran' : 'Unggah Bukti Pembayaran' }}"
                                  data-tunai="{{ $isRevisionMode ? 'Kirim Ulang Bukti Kuitansi Tunai IEC' : 'Unggah Bukti Kuitansi Tunai IEC' }}">
                                {{ $isRevisionMode ? 'Kirim Ulang Bukti Pembayaran' : 'Unggah Bukti Pembayaran' }}
                            </span>
                        </h2>
                        <p class="text-iec-muted small mb-3" id="uploadBuktiDesc"
                           data-qris="{{ $isRevisionMode ? 'Silakan unggah bukti pembayaran baru yang lebih jelas dan sesuai dengan nominal transaksi.' : 'Unggah foto atau tangkapan layar bukti transaksi QRIS Anda.' }}"
                           data-tunai="Unggah foto kuitansi pembayaran tunai resmi yang diberikan dari kantor IEC agar dapat diverifikasi Admin.">
                            {{ $isRevisionMode
                                ? 'Silakan unggah bukti pembayaran baru yang lebih jelas dan sesuai dengan nominal transaksi.'
                                : 'Unggah foto atau tangkapan layar bukti transaksi QRIS Anda.' }}
                        </p>

                        <div class="pay-upload-zone">
                            <label for="bukti_pembayaran" class="d-block mb-2" style="cursor: pointer;">
                                <i class="bi bi-cloud-arrow-up fs-2 text-iec d-block mb-1" aria-hidden="true"></i>
                                <span class="fw-bold text-dark d-block" id="uploadBuktiLabel"
                                      data-qris="Pilih atau seret file bukti pembayaran di sini"
                                      data-tunai="Pilih atau seret foto kuitansi resmi dari IEC di sini"
                                      style="font-size: 0.96rem;">Pilih atau seret file bukti pembayaran di sini</span>
                                <span class="text-iec-muted small">Format: <strong>JPG, JPEG, PNG</strong> &bull; Maksimal <strong>2 MB</strong></span>
                            </label>
                            <input
                                type="file"
                                id="bukti_pembayaran"
                                name="bukti_pembayaran"
                                class="form-control iec-input"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                required
                            >
                        </div>

                        @error('bukti_pembayaran')
                            <div class="invalid-feedback d-block mt-2">{{ $message }}</div>
                        @enderror
                        <div id="previewFileWarning" class="alert alert-danger border-0 mt-2 mb-0 py-2 px-3 d-none small"></div>

                        <div id="previewContainer" class="pay-upload-preview d-none">
                            <div class="d-flex justify-content-between align-items-center mb-2 text-start">
                                <div class="small fw-bold text-iec">
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Pratinjau Bukti Pembayaran
                                    <span id="previewFileMeta" class="text-iec-muted fw-normal ms-1"></span>
                                </div>
                                <button type="button" id="btnClearPreview" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.75rem;">Ganti</button>
                            </div>
                            <img id="previewImage" src="" alt="Pratinjau bukti pembayaran">
                        </div>

                        <button type="submit" class="pay-submit-btn">
                            <i class="bi bi-upload" aria-hidden="true"></i>
                            <span id="uploadBuktiBtnText"
                                  data-qris="{{ $isRevisionMode ? 'Kirim Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}"
                                  data-tunai="{{ $isRevisionMode ? 'Kirim Ulang Bukti Kuitansi' : 'Kirim Bukti Kuitansi' }}">
                                {{ $isRevisionMode ? 'Kirim Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}
                            </span>
                        </button>
                    </section>
                </form>

                <!-- KOLOM KANAN (~35%): PANEL PERLU PERBAIKAN (JIKA REVISI), QRIS/TUNAI & LANGKAH PEMBAYARAN -->
                <aside class="pay-stack pay-sidebar-col">
                    @if($isRevisionMode)
                        <section class="pay-revision-panel" role="alert" aria-label="Bukti Pembayaran Perlu Diperbaiki">
                            <div class="pay-revision-head">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>Perlu Perbaikan</span>
                            </div>
                            <div class="fw-bold text-dark mb-1" style="font-size: 0.98rem;">Bukti pembayaran perlu diperbaiki</div>
                            <p class="small mb-0" style="color: #7F1D1D; line-height: 1.5;">
                                Bukti pembayaran yang Anda kirimkan belum sesuai. Silakan periksa alasan dari Admin dan unggah bukti pembayaran yang benar.
                            </p>

                            <div class="pay-revision-reason-box">
                                <div class="fw-bold text-dark mb-1">Alasan dari Admin:</div>
                                <div>{{ $alasanPerbaikan }}</div>
                            </div>

                            <div class="pay-revision-meta">
                                <div><i class="bi bi-clock me-1 text-danger" aria-hidden="true"></i><strong>Tanggal Pemeriksaan:</strong> {{ $tanggalPemeriksaan }}</div>
                                <div><i class="bi bi-cash-coin me-1 text-danger" aria-hidden="true"></i><strong>Nominal Pembayaran:</strong> {{ $txNominalFormatted }}</div>
                                <div><i class="bi bi-credit-card me-1 text-danger" aria-hidden="true"></i><strong>Metode Pembayaran:</strong> {{ $txMetode }}</div>
                                <div><i class="bi bi-flag me-1 text-danger" aria-hidden="true"></i><strong>Status Transaksi:</strong> <span class="text-danger fw-bold">Perlu Perbaikan</span></div>
                            </div>
                        </section>
                    @endif

                    <!-- Kartu QRIS Resmi IEC (Sejajar dengan Formulir Pembayaran) -->
                    <section class="pay-qris-box" id="panelQris" aria-label="QRIS Pembayaran">
                        <div class="pay-section-head mb-1">
                            <i class="bi bi-qr-code" aria-hidden="true"></i>
                            <span>QRIS Pembayaran</span>
                        </div>
                        @if($qrisAvailable)
                            <img src="{{ route('qris.gambar') }}?v={{ time() }}" alt="QRIS Resmi International English Course (IEC)">
                            <div class="text-iec-muted small fw-semibold">QRIS Resmi International English Course (IEC)</div>
                        @else
                            <div class="alert alert-warning border-0 mb-0 mt-2 small text-start">
                                QRIS belum tersedia. Silakan pilih metode <strong>Bayar Tunai</strong> di kantor IEC.
                            </div>
                        @endif
                    </section>

                    <!-- Kartu Petunjuk Pembayaran Tunai (Muncul saat memilih Tunai) -->
                    <section class="pay-qris-box d-none text-start align-items-start" id="panelTunai" aria-label="Pembayaran Tunai di Kantor IEC">
                        <div class="pay-section-head mb-2">
                            <i class="bi bi-shop" aria-hidden="true"></i>
                            <span>Pembayaran Tunai di Kantor IEC</span>
                        </div>
                        <p class="small text-iec-secondary mb-2" style="line-height: 1.55;">
                            Lakukan pembayaran langsung sebesar <strong class="text-iec js-guide-nominal">{{ $activeNominalFormatted }}</strong> di kantor IEC:
                        </p>
                        <div class="small text-dark fw-semibold mb-1">{{ $officeSettings['address'] ?? 'Jln. H. Agussalim No. 150, Kota Parepare' }}</div>
                        <div class="small text-iec-muted mb-3">{{ $officeSettings['hours'] ?? 'Senin – Sabtu, 14.30 – 20.30 WITA' }}</div>
                        <div class="p-3 rounded-3 small w-100" style="background: #EFF9F3; color: #085A34; line-height: 1.5;">
                            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                            Setelah membayar tunai di kantor IEC, <strong>unggah foto kuitansi resmi dari IEC</strong> pada formulir di samping agar diverifikasi oleh Admin IEC.
                        </div>
                    </section>

                    <section class="pay-card" aria-label="Langkah Pembayaran">
                        <h3 class="pay-section-head">
                            <i class="bi bi-chat-square-text" aria-hidden="true"></i>
                            <span>Langkah Pembayaran</span>
                        </h3>
                        <ol class="pay-steps-list">
                            <li>
                                <span class="pay-step-num">1</span>
                                <div>Periksa nominal tagihan pembayaran Anda.</div>
                            </li>
                            <li>
                                <span class="pay-step-num">2</span>
                                <div>Pilih metode pembayaran (<strong>QRIS</strong> atau <strong>Tunai</strong>).</div>
                            </li>
                            <li>
                                <span class="pay-step-num">3</span>
                                <div>Lakukan pembayaran sesuai nominal <strong class="text-iec js-guide-nominal">{{ $activeNominalFormatted }}</strong>.</div>
                            </li>
                            <li>
                                <span class="pay-step-num">4</span>
                                <div>{{ $isRevisionMode ? 'Unggah ulang bukti QRIS atau foto kuitansi tunai resmi dari IEC.' : 'Unggah bukti QRIS atau foto kuitansi tunai resmi dari IEC.' }}</div>
                            </li>
                        </ol>
                    </section>
                </aside>
            </div>
        @endif

        @if($pendaftaran && $paymentTransactions->isNotEmpty())
            <!-- RIWAYAT TRANSAKSI SISWA (TERISOLASI PER AKUN, BUKTI LAMA TETAP TERSIMPAN) -->
            <section class="pay-card" aria-label="Riwayat Pembayaran">
                <h3 class="pay-section-head">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <span>Riwayat Pembayaran</span>
                </h3>
                <div class="iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Metode</th>
                                <th>Nominal Pembayaran</th>
                                <th>Status Pembayaran</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($paymentTransactions as $tx)
                                <tr>
                                    <td>{{ $tx->submitted_at ? \Carbon\Carbon::parse($tx->submitted_at)->format('d M Y, H.i') . ' WITA' : ($tx->created_at ? $tx->created_at->format('d M Y, H.i') . ' WITA' : '-') }}</td>
                                    <td class="fw-semibold">{{ $tx->jenis_pembayaran }}</td>
                                    <td>{{ $tx->metode_pembayaran ?: '-' }}</td>
                                    <td class="fw-bold text-iec">Rp {{ number_format((int) $tx->nominal, 0, ',', '.') }}</td>
                                    <td>@include('partials.status-badge', ['status' => $tx->status, 'size' => 'sm'])</td>
                                    <td class="small text-iec-muted">{{ $tx->catatan_admin ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const jenisRadios = document.querySelectorAll('input[name="jenis_pembayaran"]');
        const metodeRadios = document.querySelectorAll('input[name="metode_pembayaran"]');
        const nominalEl = document.getElementById('displayNominalAmount');
        const guideNominals = document.querySelectorAll('.js-guide-nominal');
        const panelQris = document.getElementById('panelQris');
        const panelTunai = document.getElementById('panelTunai');
        const panelUpload = document.getElementById('panelUploadBukti');
        const fileInput = document.getElementById('bukti_pembayaran');
        const previewContainer = document.getElementById('previewContainer');
        const previewImage = document.getElementById('previewImage');
        const previewMeta = document.getElementById('previewFileMeta');
        const previewWarning = document.getElementById('previewFileWarning');
        const btnClear = document.getElementById('btnClearPreview');

        function syncJenis() {
            jenisRadios.forEach(r => {
                const card = r.closest('.pay-choice-card');
                if (card) card.classList.toggle('is-selected', r.checked);
            });
            const checked = document.querySelector('input[name="jenis_pembayaran"]:checked');
            if (!checked) return;
            const formatted = checked.getAttribute('data-formatted');
            if (formatted && nominalEl) {
                nominalEl.textContent = formatted;
            }
            if (formatted) {
                guideNominals.forEach(el => { el.textContent = formatted; });
            }
            const sisaChip = document.getElementById('displaySisaChip');
            const sisaText = document.getElementById('displaySisaText');
            if (sisaChip && sisaText) {
                sisaText.textContent = checked.value === 'Lunas'
                    ? (sisaChip.getAttribute('data-sisa-lunas') || 'Lunas — tanpa sisa pembayaran')
                    : (sisaChip.getAttribute('data-sisa-dp') || '');
            }
        }

        function syncMetode() {
            metodeRadios.forEach(r => {
                const card = r.closest('.pay-choice-card');
                if (card) card.classList.toggle('is-selected', r.checked);
            });
            const checked = document.querySelector('input[name="metode_pembayaran"]:checked');
            if (!checked) return;
            const isTunai = checked.value === 'Tunai';
            if (panelQris) panelQris.classList.toggle('d-none', isTunai);
            if (panelTunai) panelTunai.classList.toggle('d-none', !isTunai);
            if (panelUpload) panelUpload.classList.remove('d-none');
            if (fileInput) fileInput.required = true;

            const modeKey = isTunai ? 'data-tunai' : 'data-qris';
            ['uploadBuktiHeading', 'uploadBuktiDesc', 'uploadBuktiLabel', 'uploadBuktiBtnText'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el && el.getAttribute(modeKey)) {
                    el.textContent = el.getAttribute(modeKey);
                }
            });
        }

        jenisRadios.forEach(r => r.addEventListener('change', syncJenis));
        metodeRadios.forEach(r => r.addEventListener('change', syncMetode));
        syncJenis();
        syncMetode();

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                if (previewWarning) {
                    previewWarning.classList.add('d-none');
                    previewWarning.textContent = '';
                }
                const file = this.files && this.files[0];
                if (!file) {
                    if (previewContainer) previewContainer.classList.add('d-none');
                    return;
                }
                const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                if (!allowedTypes.includes(file.type)) {
                    if (previewWarning) {
                        previewWarning.textContent = 'Format file tidak didukung. Gunakan JPG, JPEG, atau PNG.';
                        previewWarning.classList.remove('d-none');
                    }
                    this.value = '';
                    if (previewContainer) previewContainer.classList.add('d-none');
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    if (previewWarning) {
                        previewWarning.textContent = 'Ukuran file melebihi batas maksimal 2 MB.';
                        previewWarning.classList.remove('d-none');
                    }
                    this.value = '';
                    if (previewContainer) previewContainer.classList.add('d-none');
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (ev) {
                    if (previewImage) previewImage.src = ev.target.result;
                    if (previewMeta) previewMeta.textContent = '(' + file.name + ' • ' + Math.round(file.size / 1024) + ' KB)';
                    if (previewContainer) previewContainer.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            });
        }

        if (btnClear && fileInput) {
            btnClear.addEventListener('click', function () {
                fileInput.value = '';
                if (previewContainer) previewContainer.classList.add('d-none');
                if (previewImage) previewImage.src = '';
            });
        }
    })();
</script>
@endpush
