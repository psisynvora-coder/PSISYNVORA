@extends('layouts.dashboard')

@section('title', 'Konfirmasi Keikutsertaan — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .kf-wrap {
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 1.3rem;
    }

    /* ==================== A. HEADER BANNER HIJAU IEC + LONDON ==================== */
    .kf-banner {
        position: relative;
        overflow: hidden;
        border-radius: 20px;
        background: linear-gradient(112deg, #06523A 0%, #097A4A 62%, #138F5A 100%);
        color: #FFFFFF;
        padding: 1.6rem 1.95rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        box-shadow: 0 6px 20px rgba(6, 82, 58, 0.16);
    }

    .kf-banner-text {
        position: relative;
        z-index: 2;
        min-width: 0;
    }

    .kf-banner-title {
        font-size: clamp(1.4rem, 1.8vw + 0.9rem, 1.95rem);
        font-weight: 800;
        color: #FFFFFF;
        letter-spacing: -0.02em;
        line-height: 1.22;
        margin: 0 0 0.35rem 0;
    }

    .kf-banner-sub {
        font-size: clamp(0.88rem, 0.25vw + 0.82rem, 0.98rem);
        color: rgba(236, 253, 245, 0.92);
        line-height: 1.48;
        margin: 0;
        max-width: 560px;
    }

    .kf-banner-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 340px;
        max-width: 42%;
        margin: -1.6rem -1.95rem -1.6rem 0;
        align-self: stretch;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .kf-banner-art svg {
        width: 100%;
        height: 100%;
        min-height: 122px;
        display: block;
    }

    /* ==================== B. KARTU UTAMA STATUS PENEMPATAN ==================== */
    .kf-main-card {
        background: #FFFFFF;
        border: 1px solid #E0ECE5;
        border-radius: 20px;
        padding: 1.65rem 1.85rem;
        box-shadow: 0 4px 18px rgba(19, 42, 31, 0.045);
    }

    .kf-main-card--revision {
        background: #FFF9F9;
        border-color: #F4CDCD;
    }

    .kf-main-card--done {
        background: linear-gradient(135deg, #F4FBF6 0%, #EDF8F1 100%);
        border-color: #C4E5D2;
    }

    .kf-hero-top {
        display: flex;
        align-items: center;
        gap: 1.5rem;
        margin-bottom: 1.35rem;
    }

    .kf-hero-art {
        width: 112px;
        height: 112px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .kf-hero-art svg {
        width: 100%;
        height: 100%;
        display: block;
    }

    .kf-hero-body {
        flex: 1 1 auto;
        min-width: 0;
    }

    .kf-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.34rem 0.9rem;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .kf-pill--yellow { background: #FEF3C7; color: #92400E; }
    .kf-pill--green  { background: #DCFCE7; color: #085A34; }
    .kf-pill--red    { background: #FEE2E2; color: #B91C1C; }
    .kf-pill--gray   { background: #F1F5F9; color: #475569; }

    .kf-hero-title {
        font-size: clamp(1.22rem, 1vw + 0.92rem, 1.58rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.28;
        letter-spacing: -0.015em;
        margin: 0.55rem 0 0.4rem 0;
    }

    .kf-hero-desc {
        font-size: clamp(0.9rem, 0.22vw + 0.85rem, 0.98rem);
        color: #46584E;
        line-height: 1.55;
        margin: 0;
        max-width: 680px;
    }

    /* Baris Info Kelas 4 Kolom Berikon (Persis Referensi) */
    .kf-class-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        background: #F6FBF8;
        border: 1px solid #DCECE2;
        border-radius: 14px;
        padding: 1rem 0.75rem;
        margin-bottom: 1.35rem;
    }

    .kf-class-cell {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.25rem 0.9rem;
        min-width: 0;
        position: relative;
    }

    .kf-class-cell:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 12%;
        bottom: 12%;
        right: 0;
        width: 1px;
        background: #DCECE2;
    }

    .kf-class-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #FFFFFF;
        border: 1px solid #D5EAE0;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .kf-class-label {
        font-size: 0.76rem;
        font-weight: 600;
        color: #5C6B63;
        line-height: 1.25;
    }

    .kf-class-val {
        font-size: 0.95rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.32;
        overflow-wrap: break-word;
    }

    /* Tombol Utama Konfirmasi (Lebar Penuh, Tegas, Elegan) */
    .kf-primary-btn {
        width: 100%;
        min-height: 52px;
        border-radius: 12px;
        background: #097A4A;
        border: 1px solid #097A4A;
        color: #FFFFFF;
        font-size: 1.02rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        text-decoration: none;
        box-shadow: 0 5px 14px rgba(9, 122, 74, 0.22);
        transition: background-color 0.16s ease, transform 0.16s ease;
    }

    .kf-primary-btn:hover,
    .kf-primary-btn:focus-visible {
        background: #07633C;
        border-color: #07633C;
        color: #FFFFFF;
        transform: translateY(-1px);
    }

    .kf-confirmed-meta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 0.55rem 1rem;
        border-radius: 12px;
        background: #FFFFFF;
        border: 1px solid #C8E7D5;
        color: #085A34;
        font-size: 0.88rem;
        font-weight: 700;
    }

    /* ==================== C. GRID BAWAH: TIMELINE & INFORMASI PENTING ==================== */
    .kf-bottom-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
        gap: 1.3rem;
        align-items: stretch;
    }

    .kf-card {
        background: #FFFFFF;
        border: 1px solid #E0ECE5;
        border-radius: 18px;
        padding: 1.45rem 1.65rem;
        box-shadow: 0 4px 14px rgba(19, 42, 31, 0.035);
        position: relative;
        overflow: hidden;
    }

    .kf-card-title {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-size: clamp(1.05rem, 0.5vw + 0.9rem, 1.18rem);
        font-weight: 800;
        color: #132A3A;
        margin: 0 0 1.15rem 0;
    }

    .kf-card-title i {
        color: #097A4A;
        font-size: 1.18rem;
    }

    /* Timeline Vertikal 4 Tahap */
    .kf-timeline {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
    }

    .kf-step {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 0.9rem;
        padding-bottom: 1.15rem;
    }

    .kf-step:last-child {
        padding-bottom: 0;
    }

    .kf-step:not(:last-child)::before {
        content: "";
        position: absolute;
        left: 16px;
        top: 34px;
        bottom: 4px;
        width: 2.5px;
        background: #DFE8E2;
    }

    .kf-step.is-done:not(:last-child)::before {
        background: #16A34A;
    }

    .kf-step-node {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        font-weight: 800;
        flex-shrink: 0;
        position: relative;
        z-index: 1;
        background: #F1F5F9;
        border: 2px solid #CBD5E1;
        color: #64748B;
    }

    .kf-step.is-done .kf-step-node {
        background: #16A34A;
        border-color: #16A34A;
        color: #FFFFFF;
    }

    .kf-step.is-current .kf-step-node {
        background: #FEF3C7;
        border-color: #F59E0B;
        color: #92400E;
        box-shadow: 0 0 0 5px rgba(245, 158, 11, 0.16);
    }

    .kf-step.is-error .kf-step-node {
        background: #FEE2E2;
        border-color: #DC2626;
        color: #B91C1C;
    }

    .kf-step-row {
        flex: 1 1 auto;
        min-width: 0;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        padding-top: 2px;
    }

    .kf-step-title {
        font-size: 0.94rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.3;
    }

    .kf-step.is-pending .kf-step-title {
        color: #64748B;
        font-weight: 700;
    }

    .kf-step-desc {
        font-size: 0.84rem;
        color: #55665D;
        line-height: 1.45;
        margin: 0.15rem 0 0 0;
    }

    .kf-step-badge {
        font-size: 0.74rem;
        font-weight: 700;
        padding: 0.22rem 0.68rem;
        border-radius: 999px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .kf-step.is-done .kf-step-badge    { background: #E6F6EC; color: #085A34; }
    .kf-step.is-current .kf-step-badge { background: #FEF3C7; color: #92400E; }
    .kf-step.is-error .kf-step-badge   { background: #FEE2E2; color: #B91C1C; }
    .kf-step.is-pending .kf-step-badge { background: #F1F5F9; color: #64748B; }

    /* Kartu Informasi Penting + Ilustrasi Buku/Headphone/Bendera Inggris Kecil */
    .kf-info-list {
        list-style: none;
        padding: 0;
        margin: 0 0 4.5rem 0;
        display: flex;
        flex-direction: column;
        gap: 0.78rem;
        position: relative;
        z-index: 2;
    }

    .kf-info-list li {
        display: flex;
        align-items: flex-start;
        gap: 0.65rem;
        font-size: 0.91rem;
        color: #2B3F35;
        line-height: 1.48;
    }

    .kf-info-list i {
        color: #097A4A;
        font-size: 1rem;
        margin-top: 2px;
        flex-shrink: 0;
    }

    .kf-info-art {
        position: absolute;
        right: 0;
        bottom: 0;
        left: 0;
        height: 92px;
        pointer-events: none;
        z-index: 1;
        display: flex;
        justify-content: flex-end;
        align-items: flex-end;
    }

    .kf-info-art svg {
        width: 100%;
        height: 100%;
        display: block;
    }

    /* ==================== RESPONSIVE ==================== */
    @media (max-width: 1023.98px) {
        .kf-class-strip {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
            padding: 0.95rem;
        }

        .kf-class-cell::after {
            display: none;
        }

        .kf-bottom-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767.98px) {
        .kf-banner {
            padding: 1.25rem 1.2rem;
            border-radius: 16px;
            flex-direction: column;
            align-items: flex-start;
        }

        .kf-banner-art {
            display: none;
        }

        .kf-main-card,
        .kf-card {
            padding: 1.2rem 1.15rem;
            border-radius: 16px;
        }

        .kf-hero-top {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.9rem;
        }

        .kf-hero-art {
            width: 78px;
            height: 78px;
        }

        .kf-class-strip {
            grid-template-columns: 1fr;
        }

        .kf-class-cell {
            padding: 0.25rem 0.2rem;
        }
    }
</style>
@endpush

@section('content')
    @php
        $payCond = $paymentCondition ?? 'belum_bayar';
        $isPayVerifiedFinal = !empty($isLunas) || !empty($hasVerifiedDp) || !empty($isPaymentVerified) || !empty($isPlaced);
        $isPayRevision = $payCond === 'perlu_perbaikan' || $stateKey === 'perlu_perbaikan_pembayaran';
        $isConfirmedDone = !empty($isPlaced) && !empty($konfirmasi);
        $isReadyToConfirm = !empty($isPlaced) && !empty($penempatanRecord) && empty($konfirmasi) && $isPayVerifiedFinal;

        $hariFinal = ($hariPembelajaran && $hariPembelajaran !== 'Belum ditentukan')
            ? $hariPembelajaran
            : ($penempatanDetail['hari'] ?? $jadwalPembelajaran);
        $waktuFinal = ($jamPembelajaran && $jamPembelajaran !== 'Belum ditentukan')
            ? $jamPembelajaran
            : ($penempatanDetail['jam'] ?? '-');
        $tglKonfirmasiTampil = ($konfirmasi && $konfirmasi->tgl_konfirmasi)
            ? \Carbon\Carbon::parse($konfirmasi->tgl_konfirmasi)->format('d M Y, H.i') . ' WITA'
            : '-';

        // Timeline 4 Tahap Nyata IEC (100% dari status aktual database)
        $t1 = $pendaftaran ? 'done' : 'current';

        if ($isPayVerifiedFinal) {
            $t2 = 'done';
            $t2Desc = 'Pembayaran telah dikonfirmasi final oleh Owner IEC.';
        } elseif ($isPayRevision) {
            $t2 = 'error';
            $t2Desc = 'Bukti pembayaran perlu diperbaiki di halaman Pembayaran.';
        } elseif (in_array($payCond, ['menunggu_verifikasi', 'menunggu_konfirmasi_owner'], true) || !empty($hasOwnerPlacement)) {
            $t2 = 'current';
            $t2Desc = $payCond === 'menunggu_konfirmasi_owner'
                ? 'Menunggu konfirmasi akhir penerimaan dana oleh Owner IEC.'
                : ($payCond === 'menunggu_verifikasi' ? 'Bukti pembayaran sedang diperiksa oleh Admin IEC.' : 'Menunggu penyelesaian pembayaran biaya kursus.');
        } else {
            $t2 = 'pending';
            $t2Desc = 'Pembayaran dilakukan setelah penawaran jadwal dikonfirmasi.';
        }

        if (!empty($isPlaced)) {
            $t3 = 'done';
            $t3Desc = 'Kelas dan jadwal telah ditetapkan oleh Owner.';
        } elseif (!empty($isInWaitingList) || $isPayVerifiedFinal) {
            $t3 = 'current';
            $t3Desc = 'Menunggu penetapan penempatan kelas oleh Owner IEC.';
        } else {
            $t3 = 'pending';
            $t3Desc = 'Penempatan kelas ditetapkan setelah pembayaran terverifikasi.';
        }

        if ($isConfirmedDone) {
            $t4 = 'done';
            $t4Desc = 'Konfirmasi keikutsertaan (' . $konfirmasi->status_konfirmasi . ') telah tercatat.';
        } elseif ($isReadyToConfirm) {
            $t4 = 'current';
            $t4Desc = 'Menunggu konfirmasi kesediaan dari Anda.';
        } else {
            $t4 = 'pending';
            $t4Desc = 'Tersedia setelah penempatan kelas ditetapkan oleh Owner.';
        }

        $badgeLabel = static fn (string $s): string => match ($s) {
            'done' => 'Selesai',
            'current' => 'Berlangsung',
            'error' => 'Perlu Perbaikan',
            default => 'Menunggu',
        };

        $confirmSteps = [
            ['title' => 'Pendaftaran', 'desc' => $pendaftaran ? 'Data pendaftaran telah diterima.' : 'Lengkapi formulir pendaftaran.', 'state' => $t1],
            ['title' => 'Pembayaran', 'desc' => $t2Desc, 'state' => $t2],
            ['title' => 'Penempatan Kelas', 'desc' => $t3Desc, 'state' => $t3],
            ['title' => 'Konfirmasi Keikutsertaan', 'desc' => $t4Desc, 'state' => $t4],
        ];
    @endphp

    <div class="kf-wrap">
        <!-- A. HEADER BANNER -->
        <section class="kf-banner" aria-label="Header Konfirmasi Keikutsertaan">
            <div class="kf-banner-text">
                <h1 class="kf-banner-title">Konfirmasi Keikutsertaan</h1>
                <p class="kf-banner-sub">Konfirmasikan kesediaan Anda mengikuti kelas IEC setelah penempatan tersedia.</p>
            </div>
            <div class="kf-banner-art" aria-hidden="true">
                <svg viewBox="0 0 360 130" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <!-- Soft hills & clouds -->
                    <path d="M10 130C65 92 145 84 225 104C282 118 326 98 360 80V130H10Z" fill="#0B5F3E" opacity="0.55"/>
                    <ellipse cx="95" cy="36" rx="28" ry="11" fill="#FFFFFF" opacity="0.22"/>
                    <ellipse cx="114" cy="40" rx="20" ry="9" fill="#FFFFFF" opacity="0.18"/>
                    <!-- Westminster & Big Ben -->
                    <path d="M126 130V88H142V76L147 64L152 76V88H176V130H126Z" fill="#A7F3D0" opacity="0.55"/>
                    <path d="M222 130V42L230 22L236 6L242 22L250 42V130H222Z" fill="#D1FAE5" opacity="0.85"/>
                    <rect x="226" y="48" width="20" height="20" rx="2" fill="#06523A" opacity="0.7"/>
                    <circle cx="236" cy="58" r="7" fill="#FEF3C7"/>
                    <path d="M236 54V58L239 60" stroke="#06523A" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M254 130V86H278V74L284 64L290 74V86H306V130H254Z" fill="#A7F3D0" opacity="0.5"/>
                    <!-- London Red Double-Decker Bus -->
                    <g transform="translate(160, 82)">
                        <rect x="0" y="6" width="54" height="32" rx="6" fill="#DC2626"/>
                        <rect x="5" y="10" width="12" height="9" rx="2" fill="#FEE2E2"/>
                        <rect x="20" y="10" width="12" height="9" rx="2" fill="#FEE2E2"/>
                        <rect x="35" y="10" width="13" height="9" rx="2" fill="#FEE2E2"/>
                        <rect x="5" y="23" width="14" height="8" rx="2" fill="#FEF2F2"/>
                        <rect x="23" y="23" width="14" height="8" rx="2" fill="#FEF2F2"/>
                        <circle cx="13" cy="39" r="5" fill="#1E293B"/>
                        <circle cx="41" cy="39" r="5" fill="#1E293B"/>
                    </g>
                    <!-- Small UK Flag -->
                    <line x1="296" y1="108" x2="306" y2="32" stroke="#E2E8F0" stroke-width="2.5" stroke-linecap="round"/>
                    <g transform="translate(306, 34) rotate(8)">
                        <rect x="0" y="0" width="44" height="28" rx="3" fill="#1E3A8A"/>
                        <path d="M0 0L44 28M44 0L0 28" stroke="#FFFFFF" stroke-width="4.8"/>
                        <path d="M0 0L44 28M44 0L0 28" stroke="#DC2626" stroke-width="2"/>
                        <path d="M22 0V28M0 14H44" stroke="#FFFFFF" stroke-width="7.5"/>
                        <path d="M22 0V28M0 14H44" stroke="#DC2626" stroke-width="4"/>
                    </g>
                </svg>
            </div>
        </section>

        @include('partials.flash-alerts')

        <!-- B. KARTU UTAMA STATUS PENEMPATAN (4 KONDISI DINAMIS) -->
        @if($isConfirmedDone)
            <!-- KONDISI 4: BERHASIL DIKONFIRMASI -->
            <section class="kf-main-card kf-main-card--done" aria-label="Konfirmasi Berhasil">
                <div class="kf-hero-top">
                    <div class="kf-hero-art" aria-hidden="true">
                        <svg viewBox="0 0 110 110" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="55" cy="55" r="46" fill="#DCFCE7"/>
                            <circle cx="55" cy="55" r="32" fill="#16A34A"/>
                            <path d="M41 55.5L50.5 65L70 45.5" stroke="#FFFFFF" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <div class="kf-hero-body">
                        <span class="kf-pill kf-pill--green">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            <span>Berhasil Dikonfirmasi</span>
                        </span>
                        <h2 class="kf-hero-title">
                            {{ $konfirmasi->status_konfirmasi === 'Bersedia' ? 'Selamat! Kamu Resmi Terdaftar di Kelas IEC.' : 'Konfirmasi Keikutsertaan Tercatat (' . $konfirmasi->status_konfirmasi . ')' }}
                        </h2>
                        <p class="kf-hero-desc">
                            Konfirmasi keikutsertaanmu sudah tersimpan di sistem IEC. Berikut ringkasan kelas dan jadwal finalmu.
                        </p>
                    </div>
                </div>

                <div class="kf-class-strip">
                    <div class="kf-class-cell">
                        <div class="kf-class-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></div>
                        <div>
                            <div class="kf-class-label">Jenis Kelas</div>
                            <div class="kf-class-val">{{ $jenisKelas }}</div>
                        </div>
                    </div>
                    <div class="kf-class-cell">
                        <div class="kf-class-icon" aria-hidden="true"><i class="bi bi-layers"></i></div>
                        <div>
                            <div class="kf-class-label">Level</div>
                            <div class="kf-class-val">{{ $levelKelas }}</div>
                        </div>
                    </div>
                    <div class="kf-class-cell">
                        <div class="kf-class-icon" aria-hidden="true"><i class="bi bi-calendar2-week"></i></div>
                        <div>
                            <div class="kf-class-label">Jadwal</div>
                            <div class="kf-class-val">{{ $hariFinal }}</div>
                        </div>
                    </div>
                    <div class="kf-class-cell">
                        <div class="kf-class-icon" aria-hidden="true"><i class="bi bi-clock"></i></div>
                        <div>
                            <div class="kf-class-label">Waktu</div>
                            <div class="kf-class-val">{{ $waktuFinal }}</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="kf-confirmed-meta">
                        <i class="bi bi-calendar-check-fill" aria-hidden="true"></i>
                        <span>Tanggal Konfirmasi: {{ $tglKonfirmasiTampil }} &bull; Status: Selesai</span>
                    </div>
                    <a href="{{ route('siswa.informasi-kelas') }}" class="btn btn-iec-outline rounded-pill px-4 fw-semibold">
                        Lihat Informasi Kelas <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>
            </section>

        @elseif($isReadyToConfirm)
            <!-- KONDISI 2: SIAP DIKONFIRMASI (PERSIS SCREENSHOT REFERENSI) -->
            <section class="kf-main-card" aria-label="Penempatan Kelas Siap Dikonfirmasi">
                <div class="kf-hero-top">
                    <div class="kf-hero-art" aria-hidden="true">
                        <svg viewBox="0 0 116 116" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="56" cy="60" r="46" fill="#E9F7EE"/>
                            <!-- Sparkles -->
                            <path d="M92 22L97 14" stroke="#F59E0B" stroke-width="3" stroke-linecap="round"/>
                            <path d="M100 32L108 29" stroke="#F59E0B" stroke-width="3" stroke-linecap="round"/>
                            <!-- Clipboard -->
                            <rect x="20" y="20" width="56" height="72" rx="10" fill="#FFFFFF" stroke="#0B5F3E" stroke-width="2.6"/>
                            <rect x="35" y="13" width="26" height="12" rx="5" fill="#097A4A"/>
                            <path d="M31 40L35 44L42 36" stroke="#16A34A" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                            <line x1="48" y1="40" x2="65" y2="40" stroke="#94A3B8" stroke-width="3" stroke-linecap="round"/>
                            <path d="M31 56L35 60L42 52" stroke="#16A34A" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                            <line x1="48" y1="56" x2="65" y2="56" stroke="#94A3B8" stroke-width="3" stroke-linecap="round"/>
                            <path d="M31 72L35 76L42 68" stroke="#16A34A" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                            <line x1="48" y1="72" x2="60" y2="72" stroke="#94A3B8" stroke-width="3" stroke-linecap="round"/>
                            <!-- Mini Calendar -->
                            <rect x="58" y="54" width="44" height="40" rx="8" fill="#FFFFFF" stroke="#0B5F3E" stroke-width="2.4"/>
                            <path d="M58 62C58 57.5817 61.5817 54 66 54H94C98.4183 54 102 57.5817 102 62V66H58V62Z" fill="#097A4A"/>
                            <g fill="#CBD5E1">
                                <rect x="65" y="72" width="6" height="5" rx="1.5"/>
                                <rect x="74" y="72" width="6" height="5" rx="1.5"/>
                                <rect x="83" y="72" width="6" height="5" rx="1.5"/>
                                <rect x="65" y="81" width="6" height="5" rx="1.5"/>
                                <rect x="74" y="81" width="6" height="5" rx="1.5" fill="#16A34A"/>
                                <rect x="83" y="81" width="6" height="5" rx="1.5"/>
                            </g>
                        </svg>
                    </div>

                    <div class="kf-hero-body">
                        <span class="kf-pill kf-pill--yellow">
                            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                            <span>Menunggu Konfirmasi Siswa</span>
                        </span>
                        <h2 class="kf-hero-title">Penempatan Kelas Kamu Sudah Tersedia!</h2>
                        <p class="kf-hero-desc">
                            Silakan periksa informasi kelas dan jadwal berikut. Jika sudah sesuai, konfirmasikan kesediaan mengikuti kelas IEC.
                        </p>
                    </div>
                </div>

                <!-- 1 Baris Card Informasi Kelas (Jenis Kelas, Level, Jadwal, Waktu) -->
                <div class="kf-class-strip">
                    <div class="kf-class-cell">
                        <div class="kf-class-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></div>
                        <div>
                            <div class="kf-class-label">Jenis Kelas</div>
                            <div class="kf-class-val">{{ $jenisKelas }}</div>
                        </div>
                    </div>
                    <div class="kf-class-cell">
                        <div class="kf-class-icon" aria-hidden="true"><i class="bi bi-layers"></i></div>
                        <div>
                            <div class="kf-class-label">Level</div>
                            <div class="kf-class-val">{{ $levelKelas }}</div>
                        </div>
                    </div>
                    <div class="kf-class-cell">
                        <div class="kf-class-icon" aria-hidden="true"><i class="bi bi-calendar2-week"></i></div>
                        <div>
                            <div class="kf-class-label">Jadwal</div>
                            <div class="kf-class-val">{{ $hariFinal }}</div>
                        </div>
                    </div>
                    <div class="kf-class-cell">
                        <div class="kf-class-icon" aria-hidden="true"><i class="bi bi-clock"></i></div>
                        <div>
                            <div class="kf-class-label">Waktu</div>
                            <div class="kf-class-val">{{ $waktuFinal }}</div>
                        </div>
                    </div>
                </div>

                <!-- SATU Tombol Utama dengan Dialog Konfirmasi -->
                <form action="{{ route('siswa.konfirmasi.submit') }}" method="POST" class="m-0">
                    @csrf
                    <input type="hidden" name="status_konfirmasi" value="Bersedia">
                    <button
                        type="submit"
                        class="kf-primary-btn"
                        data-confirm-title="Konfirmasi Keikutsertaan"
                        data-confirm="Apakah Anda benar-benar bersedia mengikuti kelas {{ $jenisKelas }} {{ $levelKelas }} ({{ $hariFinal }} • {{ $waktuFinal }})? Setelah disetujui, status konfirmasi akan tersimpan."
                    >
                        <i class="bi bi-check-circle" aria-hidden="true"></i>
                        <span>Konfirmasi Keikutsertaan</span>
                    </button>
                </form>
            </section>

        @elseif($isPayRevision)
            <!-- KONDISI 3: PEMBAYARAN PERLU PERBAIKAN -->
            <section class="kf-main-card kf-main-card--revision" aria-label="Pembayaran Perlu Perbaikan">
                <div class="kf-hero-top mb-3">
                    <div class="kf-hero-body">
                        <span class="kf-pill kf-pill--red">
                            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                            <span>Pembayaran Perlu Perbaikan</span>
                        </span>
                        <h2 class="kf-hero-title">Konfirmasi Belum Tersedia</h2>
                        <p class="kf-hero-desc">
                            Bukti pembayaran Anda memerlukan perbaikan. Silakan periksa alasan dari Admin pada halaman Pembayaran dan unggah ulang bukti yang sesuai. Setelah pembayaran diverifikasi dan penempatan ditetapkan, konfirmasi keikutsertaan akan tersedia kembali.
                        </p>
                    </div>
                </div>
                <a href="{{ route('siswa.pembayaran') }}" class="kf-primary-btn" style="max-width: 340px;">
                    <span>Buka Halaman Pembayaran</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </section>

        @else
            <!-- KONDISI 1: KONFIRMASI BELUM TERSEDIA -->
            <section class="kf-main-card" aria-label="Konfirmasi Belum Tersedia">
                <div class="kf-hero-top mb-3">
                    <div class="kf-hero-body">
                        <span class="kf-pill kf-pill--yellow">
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            <span>{{ $statusSaatIni }}</span>
                        </span>
                        <h2 class="kf-hero-title">Konfirmasi Belum Tersedia</h2>
                        <p class="kf-hero-desc">
                            @if(in_array($payCond, ['menunggu_verifikasi', 'menunggu_konfirmasi_owner'], true))
                                Pembayaran Anda sedang dalam proses verifikasi. Konfirmasi keikutsertaan akan aktif setelah pembayaran dikonfirmasi final oleh Owner IEC dan penempatan kelas ditetapkan.
                            @elseif($stateKey === 'menunggu_pembayaran')
                                Silakan selesaikan pembayaran biaya kursus terlebih dahulu. Konfirmasi keikutsertaan akan tersedia setelah pembayaran diverifikasi dan penempatan ditetapkan oleh Owner IEC.
                            @elseif($stateKey === 'menunggu_waiting_list' || !empty($isInWaitingList))
                                Pembayaran Anda sudah terverifikasi dan Anda terdaftar dalam Waiting List. Saat ini sedang menunggu penetapan penempatan kelas dari Owner IEC.
                            @else
                                Konfirmasi keikutsertaan baru tersedia setelah pembayaran diverifikasi dan Owner IEC menetapkan penempatan kelas final Anda.
                            @endif
                        </p>
                    </div>
                </div>

                @if(in_array($stateKey, ['menunggu_pembayaran', 'menunggu_verifikasi_pembayaran'], true) || in_array($payCond, ['menunggu_verifikasi', 'menunggu_konfirmasi_owner'], true))
                    <a href="{{ route('siswa.pembayaran') }}" class="btn btn-iec rounded-pill px-4 py-2 fw-semibold">
                        Lihat Status Pembayaran <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                @elseif($stateKey === 'menunggu_keputusan_siswa' || ($latestOffer && $latestOffer->status_penawaran === 'Menunggu Respons Siswa'))
                    <a href="{{ route('siswa.penawaran-jadwal') }}" class="btn btn-iec rounded-pill px-4 py-2 fw-semibold">
                        Lihat Penawaran Jadwal <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                @endif
            </section>
        @endif

        <!-- C. BAGIAN BAWAH: PERJALANAN PENDAFTARAN (KIRI) & INFORMASI PENTING (KANAN) -->
        <div class="kf-bottom-grid">
            <!-- Timeline 4 Tahapan Aktual IEC -->
            <section class="kf-card" aria-label="Perjalanan Pendaftaran">
                <h3 class="kf-card-title">
                    <i class="bi bi-bar-chart-steps" aria-hidden="true"></i>
                    <span>Perjalanan Pendaftaran</span>
                </h3>

                <ol class="kf-timeline">
                    @foreach($confirmSteps as $idx => $st)
                        <li class="kf-step is-{{ $st['state'] }}">
                            <div class="kf-step-node" aria-hidden="true">
                                @if($st['state'] === 'done')
                                    <i class="bi bi-check-lg"></i>
                                @elseif($st['state'] === 'error')
                                    <i class="bi bi-exclamation-lg"></i>
                                @else
                                    {{ $idx + 1 }}
                                @endif
                            </div>
                            <div class="kf-step-row">
                                <div class="min-w-0">
                                    <div class="kf-step-title">{{ $st['title'] }}</div>
                                    <p class="kf-step-desc">{{ $st['desc'] }}</p>
                                </div>
                                <span class="kf-step-badge">{{ $badgeLabel($st['state']) }}</span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            <!-- Kartu Informasi Penting -->
            <aside class="kf-card" aria-label="Informasi Penting">
                <h3 class="kf-card-title">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Informasi Penting</span>
                </h3>

                <ul class="kf-info-list">
                    <li>
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Periksa kembali jenis kelas, level, dan jadwal sebelum melakukan konfirmasi.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Konfirmasi keikutsertaan hanya dapat dilakukan satu kali sesuai aturan sistem.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Setelah dikonfirmasi, Anda resmi terdaftar pada kelas tersebut.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Hubungi Admin IEC jika mengalami kendala.</span>
                    </li>
                </ul>

                <!-- Dekorasi Kecil Buku English, Headphone & Bendera Inggris -->
                <div class="kf-info-art" aria-hidden="true">
                    <svg viewBox="0 0 420 92" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax slice">
                        <path d="M0 92V68C95 52 195 56 290 68C345 75 385 60 420 48V92H0Z" fill="#DCF2E4" opacity="0.72"/>
                        <!-- Stack of Books -->
                        <rect x="242" y="72" width="76" height="12" rx="3" fill="#DC2626"/>
                        <rect x="246" y="60" width="70" height="12" rx="3" fill="#F59E0B"/>
                        <rect x="252" y="48" width="64" height="12" rx="3" fill="#16A34A"/>
                        <g transform="translate(260, 14) rotate(5)">
                            <rect x="0" y="0" width="52" height="36" rx="5" fill="#1D4378"/>
                            <text x="26" y="22" text-anchor="middle" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="9" font-weight="700">English</text>
                        </g>
                        <!-- Small UK Flag -->
                        <line x1="330" y1="62" x2="338" y2="16" stroke="#475569" stroke-width="2" stroke-linecap="round"/>
                        <g transform="translate(338, 18) rotate(10)">
                            <rect x="0" y="0" width="34" height="22" rx="2.5" fill="#1E3A8A"/>
                            <path d="M0 0L34 22M34 0L0 22" stroke="#FFFFFF" stroke-width="3.6"/>
                            <path d="M0 0L34 22M34 0L0 22" stroke="#DC2626" stroke-width="1.5"/>
                            <path d="M17 0V22M0 11H34" stroke="#FFFFFF" stroke-width="5.5"/>
                            <path d="M17 0V22M0 11H34" stroke="#DC2626" stroke-width="3"/>
                        </g>
                        <!-- Small Headphones -->
                        <g transform="translate(336, 44)">
                            <path d="M6 24C6 11 16 4 26 4C36 4 46 11 46 24" stroke="#1E3A5F" stroke-width="4.5" stroke-linecap="round"/>
                            <rect x="2" y="22" width="10" height="16" rx="5" fill="#097A4A"/>
                            <rect x="40" y="22" width="10" height="16" rx="5" fill="#097A4A"/>
                        </g>
                    </svg>
                </div>
            </aside>
        </div>
    </div>
@endsection
