@extends('layouts.dashboard')

@section('title', 'Penawaran Jadwal — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .pj-wrap {
        width: 100%;
        max-width: 100%;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
    }

    /* Header Banner Hijau IEC */
    .pj-header {
        position: relative;
        overflow: hidden;
        border-radius: 20px;
        background: linear-gradient(115deg, #06523A 0%, #097A4A 68%, #0E8F58 100%);
        color: #FFFFFF;
        padding: 1.5rem 1.8rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        box-shadow: 0 6px 18px rgba(6, 82, 58, 0.14);
    }

    .pj-header-text {
        position: relative;
        z-index: 2;
        min-width: 0;
    }

    .pj-header-title {
        font-size: clamp(1.35rem, 1.6vw + 0.9rem, 1.85rem);
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.22;
        margin: 0 0 0.35rem 0;
        color: #FFFFFF;
    }

    .pj-header-sub {
        font-size: clamp(0.875rem, 0.25vw + 0.82rem, 0.96rem);
        color: rgba(236, 253, 245, 0.9);
        line-height: 1.48;
        margin: 0;
        max-width: 620px;
    }

    .pj-header-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 96px;
        opacity: 0.92;
        pointer-events: none;
    }

    /* Kartu Umum */
    .pj-card {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 18px;
        padding: 1.4rem 1.6rem;
        box-shadow: 0 4px 14px rgba(19, 42, 31, 0.035);
    }

    .pj-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 1.1rem;
    }

    .pj-card-title {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-size: clamp(1.0625rem, 0.6vw + 0.92rem, 1.22rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.3;
        margin: 0;
    }

    .pj-card-title i {
        color: #097A4A;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    /* Grid Informasi Siswa */
    .pj-student-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .pj-info-cell {
        background: #F8FBF9;
        border: 1px solid #E7F0EA;
        border-radius: 12px;
        padding: 0.82rem 0.95rem;
        min-width: 0;
    }

    .pj-info-label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #5C6B63;
        margin-bottom: 0.25rem;
    }

    .pj-info-val {
        font-size: clamp(0.88rem, 0.2vw + 0.84rem, 0.95rem);
        font-weight: 700;
        color: #132A3A;
        line-height: 1.38;
        overflow-wrap: break-word;
    }

    .pj-info-val--green {
        color: #097A4A;
    }

    /* KONDISI 2: Jadwal Tersedia (Hijau Positif) */
    .pj-available-card {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background: linear-gradient(135deg, #F3FBF6 0%, #E7F6EC 100%);
        border: 1px solid #C6E6D3;
        border-left: 5px solid #097A4A;
        padding: 1.55rem 1.7rem;
        box-shadow: 0 4px 16px rgba(9, 122, 74, 0.06);
    }

    .pj-available-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1.25rem;
        margin-bottom: 1.25rem;
    }

    .pj-pill-green {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.34rem 0.95rem;
        border-radius: 999px;
        background: #097A4A;
        color: #FFFFFF;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .pj-pill-amber {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.34rem 0.95rem;
        border-radius: 999px;
        background: #F59E0B;
        color: #FFFFFF;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .pj-pill-red {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.34rem 0.95rem;
        border-radius: 999px;
        background: #DC2626;
        color: #FFFFFF;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .pj-hero-title {
        font-size: clamp(1.18rem, 0.9vw + 0.92rem, 1.48rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.28;
        letter-spacing: -0.015em;
        margin: 0.7rem 0 0.4rem 0;
    }

    .pj-hero-desc {
        font-size: clamp(0.89rem, 0.22vw + 0.85rem, 0.97rem);
        color: #42564C;
        line-height: 1.55;
        margin: 0;
        max-width: 640px;
    }

    .pj-schedule-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.85rem;
        margin-bottom: 1.25rem;
    }

    .pj-schedule-box {
        background: #FFFFFF;
        border: 1px solid #D3EAE0;
        border-radius: 14px;
        padding: 0.95rem 1rem;
        display: flex;
        align-items: flex-start;
        gap: 0.7rem;
        min-width: 0;
    }

    .pj-schedule-box-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #EAF6EF;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .pj-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 46px;
        padding: 0.65rem 1.55rem;
        border-radius: 999px;
        background: #097A4A;
        color: #FFFFFF;
        font-size: clamp(0.9rem, 0.2vw + 0.86rem, 0.96rem);
        font-weight: 700;
        border: 1px solid #097A4A;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(9, 122, 74, 0.22);
        transition: background-color 0.16s ease, transform 0.16s ease;
    }

    .pj-btn-primary:hover,
    .pj-btn-primary:focus-visible {
        background: #07633C;
        border-color: #07633C;
        color: #FFFFFF;
        transform: translateY(-1px);
    }

    /* KONDISI 1: Jadwal Belum Tersedia (Krem Informatif) */
    .pj-unavailable-banner {
        border-radius: 18px;
        background: linear-gradient(135deg, #FFFBF2 0%, #FDF4E2 100%);
        border: 1px solid #F2DFBA;
        border-left: 5px solid #F59E0B;
        padding: 1.45rem 1.65rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
    }

    .pj-deadline-chip {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin-top: 0.8rem;
        padding: 0.36rem 0.85rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid #F0D59B;
        color: #92400E;
        font-size: 0.82rem;
        font-weight: 700;
    }

    /* Pilihan Jadwal Alternatif (Opsi A) */
    .pj-alt-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.85rem;
        margin-bottom: 1.15rem;
    }

    .pj-alt-option {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 1rem 1.1rem;
        border-radius: 14px;
        border: 1.5px solid #DCE8E1;
        background: #FFFFFF;
        cursor: pointer;
        transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
        min-height: 82px;
    }

    .pj-alt-option:hover {
        border-color: #097A4A;
        background: #F6FBF8;
    }

    .pj-alt-option:has(input:checked) {
        border-color: #097A4A;
        background: #F1FAF5;
        box-shadow: 0 0 0 3px rgba(9, 122, 74, 0.12);
    }

    .pj-alt-option input[type="radio"] {
        margin-top: 4px;
        width: 18px;
        height: 18px;
        accent-color: #097A4A;
        flex-shrink: 0;
    }

    .pj-alt-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem 0.85rem;
        margin-top: 0.35rem;
        font-size: 0.82rem;
        color: #4E5E55;
    }

    /* Opsi B & Opsi C */
    .pj-bc-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }

    .pj-option-card {
        border-radius: 16px;
        padding: 1.3rem 1.4rem;
        border: 1px solid #E1ECE5;
        background: #FFFFFF;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.9rem;
    }

    .pj-option-card--b {
        border-left: 4px solid #1E3A5F;
        background: #F9FBFE;
    }

    .pj-option-card--c {
        border-left: 4px solid #DC2626;
        background: #FFFBFB;
    }

    .pj-option-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 0.35rem;
    }

    .pj-option-badge--a { color: #097A4A; }
    .pj-option-badge--b { color: #1E3A5F; }
    .pj-option-badge--c { color: #B91C1C; }

    .pj-option-heading {
        font-size: 1.05rem;
        font-weight: 800;
        color: #132A3A;
        margin: 0 0 0.35rem 0;
    }

    .pj-option-desc {
        font-size: 0.9rem;
        color: #4A5A52;
        line-height: 1.5;
        margin: 0;
    }

    .pj-next-strip {
        background: #F4FAF6;
        border: 1px solid #D6EADF;
        border-radius: 14px;
        padding: 0.95rem 1.2rem;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.89rem;
        color: #244032;
        line-height: 1.5;
    }

    .pj-next-strip i {
        color: #097A4A;
        font-size: 1.05rem;
        margin-top: 2px;
        flex-shrink: 0;
    }

    /* Responsive Breakpoints */
    @media (max-width: 1023.98px) {
        .pj-student-grid,
        .pj-schedule-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .pj-bc-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767.98px) {
        .pj-header {
            padding: 1.25rem 1.2rem;
            border-radius: 16px;
        }

        .pj-header-art {
            display: none;
        }

        .pj-card,
        .pj-available-card,
        .pj-unavailable-banner {
            padding: 1.15rem 1.1rem;
            border-radius: 16px;
        }

        .pj-available-top,
        .pj-unavailable-banner {
            flex-direction: column;
            align-items: flex-start;
        }

        .pj-alt-grid {
            grid-template-columns: 1fr;
        }

        .pj-btn-primary,
        .pj-full-mobile {
            width: 100%;
        }
    }

    .pj-action-row {
        display: flex;
        flex-direction: row;
        align-items: stretch;
        gap: 0.85rem;
    }

    .pj-action-row .pj-btn-primary,
    .pj-action-row .pj-btn-outline-green {
        flex: 1 1 0;
        min-height: 46px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border-radius: 999px;
        padding: 0.65rem 1.35rem;
        font-size: clamp(0.88rem, 0.2vw + 0.84rem, 0.95rem);
        font-weight: 700;
        text-align: center;
    }

    .pj-action-row .pj-btn-outline-green {
        background: #FFFFFF;
        color: #097A4A;
        border: 1.5px solid #097A4A;
        transition: background-color 0.16s ease, color 0.16s ease;
    }

    .pj-action-row .pj-btn-outline-green:hover,
    .pj-action-row .pj-btn-outline-green:focus-visible {
        background: #EEF9F2;
        color: #07633C;
        border-color: #07633C;
    }

    @media (max-width: 575.98px) {
        .pj-action-row {
            flex-direction: column;
        }
    }

    @media (max-width: 479.98px) {
        .pj-student-grid,
        .pj-schedule-summary-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    <div class="pj-wrap">
        <!-- 1. HEADER HALAMAN PENAWARAN JADWAL -->
        <section class="pj-header" aria-label="Header Penawaran Jadwal">
            <div class="pj-header-text">
                <h1 class="pj-header-title">Penawaran Jadwal</h1>
                <p class="pj-header-sub">Periksa ketersediaan jadwal belajarmu dan tentukan langkah selanjutnya untuk melanjutkan pendaftaran di IEC.</p>
            </div>
            <div class="pj-header-art" aria-hidden="true">
                <svg viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="10" y="18" width="76" height="66" rx="14" fill="rgba(255,255,255,0.16)" stroke="rgba(255,255,255,0.38)" stroke-width="2"/>
                    <path d="M10 32C10 24.268 16.268 18 24 18H72C79.732 18 86 24.268 86 32V38H10V32Z" fill="rgba(255,255,255,0.28)"/>
                    <rect x="26" y="10" width="7" height="16" rx="3.5" fill="#A7F3D0"/>
                    <rect x="63" y="10" width="7" height="16" rx="3.5" fill="#A7F3D0"/>
                    <circle cx="48" cy="60" r="14" fill="#A7F3D0"/>
                    <path d="M42 60L46.5 64.5L55 56" stroke="#06523A" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </section>

        @include('partials.flash-alerts')

        @if($pendaftaran)
            @php
                $namaSiswaTampil = $pendaftaran->siswa ? $pendaftaran->siswa->nama : (Auth::user()->name ?? '-');
                $jenjangTampil = $pendaftaran->jenjang_pendidikan ?: ($pendaftaran->siswa?->jenjang_pendidikan ?: '-');
                $jenjangGroupTampil = \App\Models\Kelas::normalizeJenjangGroup($jenjangTampil !== '-' ? $jenjangTampil : null);
                $riwayatTampil = $pendaftaran->riwayat_kursus ?: ($pendaftaran->siswa?->riwayat_kursus ?: '-');
                $kategoriTampil = $resolvedLevel ? $resolvedLevel->jenis_kelas : ($jenisKelas !== 'Belum ditentukan' ? $jenisKelas : 'Menunggu Penentuan');
                $levelTampil = $resolvedLevel ? $resolvedLevel->nama_level : ($levelKelas !== 'Belum ditentukan' ? $levelKelas : 'Menunggu Penentuan');
                $jadwalAwalTampil = $jadwalAwal ? $jadwalAwal->deskripsi : ($preferensiJadwalAwal ?: '-');
                $batasPilihanLabel = ($pendaftaran->batas_waktu_pilihan_at)
                    ? $pendaftaran->batas_waktu_pilihan_at->format('d M Y, H.i') . ' WITA'
                    : null;

                $statusHeaderText = 'Menunggu Penilaian';
                $statusHeaderTone = 'yellow';
                if (!empty($isCancelledByStudent)) {
                    $statusHeaderText = 'Dibatalkan oleh Siswa';
                    $statusHeaderTone = 'red';
                } elseif (!empty($isDeclinedOpeningOffer)) {
                    $statusHeaderText = 'Tidak Melanjutkan Tawaran Kelas';
                    $statusHeaderTone = 'gray';
                } elseif (!empty($isExpiredOfferOrDp)) {
                    $statusHeaderText = 'Periode Berakhir (Kedaluwarsa)';
                    $statusHeaderTone = 'red';
                } elseif (!empty($awaitingOptionBConfirmation)) {
                    $statusHeaderText = 'Konfirmasi 48 Jam Dibuka';
                    $statusHeaderTone = 'green';
                } elseif (!empty($isWaitingOpenClass)) {
                    $statusHeaderText = 'Menunggu Pembukaan Kelas';
                    $statusHeaderTone = 'yellow';
                } elseif (!empty($isWaitingOfferFromOwner)) {
                    $statusHeaderText = 'Menunggu Penawaran Jadwal';
                    $statusHeaderTone = 'blue';
                } elseif (!empty($isInitialScheduleAvailable)) {
                    $statusHeaderText = 'Jadwal Tersedia';
                    $statusHeaderTone = 'green';
                } elseif (!empty($canSelfSelectSchedule)) {
                    $statusHeaderText = 'Perlu Tindakan';
                    $statusHeaderTone = 'yellow';
                } elseif (!empty($isAlreadyAwaitingDpOrFurther)) {
                    $statusHeaderText = $statusPendaftaran ?? 'Jadwal Dikonfirmasi';
                    $statusHeaderTone = !empty($hasVerifiedDp) || !empty($isPlaced) ? 'green' : 'blue';
                } elseif (!empty($keputusanLocked) && !empty($tesPenempatan)) {
                    $statusHeaderText = $tesPenempatan->keputusan_siswa;
                    $statusHeaderTone = 'green';
                }
            @endphp

            <!-- 2. KARTU INFORMASI SISWA -->
            <section class="pj-card" aria-label="Informasi Siswa">
                <div class="pj-card-head">
                    <h2 class="pj-card-title">
                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                        <span>Informasi Siswa</span>
                    </h2>
                    @include('partials.status-badge', ['status' => $statusHeaderText, 'tone' => $statusHeaderTone, 'size' => 'sm'])
                </div>

                <div class="pj-student-grid">
                    <div class="pj-info-cell">
                        <div class="pj-info-label">Nama Siswa</div>
                        <div class="pj-info-val">{{ $namaSiswaTampil }}</div>
                    </div>
                    <div class="pj-info-cell">
                        <div class="pj-info-label">Jenjang Pendidikan</div>
                        <div class="pj-info-val">
                            {{ $jenjangTampil }}
                            @if($jenjangGroupTampil && $jenjangGroupTampil !== $jenjangTampil)
                                <span class="text-iec-muted fw-normal small">(Kelompok {{ $jenjangGroupTampil }})</span>
                            @endif
                        </div>
                    </div>
                    <div class="pj-info-cell">
                        <div class="pj-info-label">Riwayat Kursus</div>
                        <div class="pj-info-val">{{ $riwayatTampil }}</div>
                    </div>
                    <div class="pj-info-cell">
                        <div class="pj-info-label">Kategori Kelas</div>
                        <div class="pj-info-val pj-info-val--green">{{ $kategoriTampil }}</div>
                    </div>
                    <div class="pj-info-cell">
                        <div class="pj-info-label">Level</div>
                        <div class="pj-info-val pj-info-val--green">{{ $levelTampil }}</div>
                    </div>
                    <div class="pj-info-cell">
                        <div class="pj-info-label">Jadwal Pilihan Awal</div>
                        <div class="pj-info-val">{{ $jadwalAwalTampil }}</div>
                    </div>
                    <div class="pj-info-cell">
                        <div class="pj-info-label">Status Jadwal Awal</div>
                        <div class="mt-1">
                            @include('partials.status-badge', [
                                'status' => $statusJadwalAwal,
                                'tone' => $statusJadwalAwal === 'Tersedia' ? 'green' : ($statusJadwalAwal === 'Penuh' ? 'yellow' : 'red'),
                                'size' => 'sm',
                            ])
                        </div>
                    </div>
                    @if(!empty($tesPenempatan) && $tesPenempatan->total_nilai !== null)
                        <div class="pj-info-cell">
                            <div class="pj-info-label">Nilai Tes Penempatan</div>
                            <div class="pj-info-val">{{ number_format((float) $tesPenempatan->total_nilai, 0) }}</div>
                        </div>
                    @endif
                </div>
            </section>

            <!-- 3. KARTU UTAMA DINAMIS BERDASARKAN KONDISI JADWAL SISWA -->
            @if(!empty($isCancelledByStudent))
                <!-- Status: Dibatalkan oleh Siswa (Opsi C) -->
                <section class="pj-card" style="border-left: 5px solid #DC2626; background: #FFF9F9;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <span class="pj-pill-red">Dibatalkan oleh Siswa</span>
                            <h2 class="pj-hero-title">Pendaftaran Dibatalkan oleh Siswa</h2>
                            <p class="pj-hero-desc">
                                @if(!empty($tesPenempatan) && $tesPenempatan->keputusan_siswa_at)
                                    Dibatalkan pada {{ $tesPenempatan->keputusan_siswa_at->format('d M Y, H.i') }} WITA.
                                @endif
                                Riwayat pendaftaran tetap tersimpan. Kamu dapat memulai pendaftaran baru kapan saja jika ingin bergabung kembali.
                            </p>
                        </div>
                        <a href="{{ route('pendaftaran') }}" class="pj-btn-primary">
                            <i class="bi bi-plus-circle" aria-hidden="true"></i>
                            <span>Daftar Baru</span>
                        </a>
                    </div>
                </section>

            @elseif(!empty($isDeclinedOpeningOffer))
                <!-- Status: Menolak Tawaran Pembukaan Kelas (Tidak Berminat) -->
                <section class="pj-card" style="border-left: 5px solid #64748B; background: #F8FAFC;">
                    <span class="badge rounded-pill bg-secondary-subtle text-secondary px-3 py-1 mb-2 fw-bold">Tidak Melanjutkan Tawaran Kelas</span>
                    <h2 class="pj-hero-title">Keputusan Tidak Berminat Tercatat</h2>
                    <p class="pj-hero-desc mb-0">
                        @if($pendaftaran->konfirmasi_pembukaan_at)
                            Dicatat pada {{ $pendaftaran->konfirmasi_pembukaan_at->timezone('Asia/Makassar')->format('d M Y, H.i') }} WITA.
                        @endif
                        Riwayat pendaftaran, hasil tes penempatan, dan Daftar Minat Anda sebelumnya tetap tersimpan dengan aman. Anda tidak dimasukkan ke Waiting List SAW.
                    </p>
                </section>

            @elseif(!empty($isExpiredOfferOrDp))
                <!-- Status: Periode Konfirmasi / Pembayaran 48 Jam Berakhir -->
                <section class="pj-card" style="border-left: 5px solid #DC2626; background: #FFF9F9;">
                    <span class="pj-pill-red">Periode Berakhir (Kedaluwarsa)</span>
                    <h2 class="pj-hero-title">
                        @if(($pendaftaran->konfirmasi_pembukaan_status ?? '') === 'kedaluwarsa_konfirmasi')
                            Periode Konfirmasi 48 Jam Telah Berakhir
                        @elseif(($pendaftaran->konfirmasi_pembukaan_status ?? '') === 'kedaluwarsa_dp')
                            Batas Waktu Pembayaran DP 48 Jam Telah Berakhir
                        @else
                            Batas Waktu Pilihan Jadwal Telah Berakhir
                        @endif
                    </h2>
                    <p class="pj-hero-desc mb-0">
                        @if(($pendaftaran->konfirmasi_pembukaan_status ?? '') === 'kedaluwarsa_konfirmasi')
                            Anda belum memberikan konfirmasi minat hingga batas waktu 48 jam berakhir. Sistem tidak menganggap Anda menyetujui kelas dan tidak memasukkan Anda ke Waiting List SAW. Riwayat Daftar Minat tetap tersimpan; hubungi Admin atau tunggu perpanjangan periode dari Owner IEC.
                        @elseif(($pendaftaran->konfirmasi_pembukaan_status ?? '') === 'kedaluwarsa_dp')
                            Pembayaran DP belum diselesaikan sampai batas waktu 48 jam berakhir. Sistem tidak menganggap pembayaran diterima dan tidak memasukkan Anda ke Waiting List SAW. Riwayat aktivitas tetap tersimpan; hubungi Admin atau tunggu perpanjangan periode dari Owner IEC.
                        @else
                            Batas waktu pemilihan jadwal telah lewat. Riwayat pendaftaran dan hasil tes penempatan tetap tersimpan; hubungi Admin IEC untuk tindak lanjut.
                        @endif
                    </p>
                </section>

            @elseif(!empty($awaitingOptionBConfirmation))
                <!-- Status: Owner Membuka Periode Konfirmasi & Pembayaran 48 Jam (Opsi B) -->
                @php
                    $optBMulaiPj = ($optionBPeriode && $optionBPeriode->mulai_at)
                        ? $optionBPeriode->mulai_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                        : '-';
                    $optBBatasPj = ($optionBPeriode && $optionBPeriode->batas_akhir_at)
                        ? $optionBPeriode->batas_akhir_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                        : ($pendaftaran->batas_waktu_dp_at ? $pendaftaran->batas_waktu_dp_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : '-');
                @endphp
                <section class="pj-available-card" aria-label="Konfirmasi Periode 48 Jam Opsi B">
                    <div class="pj-available-top">
                        <div>
                            <span class="pj-pill-green">
                                <i class="bi bi-clock-history" aria-hidden="true"></i>
                                <span>Periode Konfirmasi 48 Jam Dibuka</span>
                            </span>
                            <h2 class="pj-hero-title">Konfirmasi kembali minat mengikuti kelas sesuai preferensi awalmu</h2>
                            <p class="pj-hero-desc">
                                Owner IEC telah membuka periode konfirmasi &amp; pembayaran DP selama <strong>48 jam</strong> untuk <strong>{{ $kategoriTampil }} {{ $levelTampil }} ({{ $jadwalAwalTampil }})</strong>.
                                Pilih <strong>Ya, Saya Masih Berminat</strong> untuk melanjutkan ke pembayaran DP, atau <strong>Tidak Berminat</strong> jika tidak melanjutkan.
                            </p>
                            <div class="pj-deadline-chip">
                                <i class="bi bi-clock" aria-hidden="true"></i>
                                <span>Mulai: {{ $optBMulaiPj }} &bull; Batas akhir: {{ $optBBatasPj }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <form action="{{ route('siswa.penawaran-jadwal.konfirmasi-pembukaan') }}" method="POST" class="m-0 pj-full-mobile">
                            @csrf
                            <input type="hidden" name="konfirmasi" value="bersedia">
                            <button type="submit" class="pj-btn-primary">
                                <i class="bi bi-check-circle" aria-hidden="true"></i>
                                <span>Ya, Saya Masih Berminat (Lanjut Bayar DP)</span>
                            </button>
                        </form>
                        <form action="{{ route('siswa.penawaran-jadwal.konfirmasi-pembukaan') }}" method="POST" class="m-0 d-flex flex-wrap align-items-center gap-2 pj-full-mobile">
                            @csrf
                            <input type="hidden" name="konfirmasi" value="tidak_bersedia">
                            <input type="text" name="alasan_tidak_berminat" class="form-control form-control-sm iec-input" style="max-width: 240px;" placeholder="Alasan singkat (opsional)...">
                            <button type="submit" class="btn btn-outline-danger rounded-pill px-4 py-2 fw-semibold">
                                Tidak Berminat
                            </button>
                        </form>
                    </div>
                </section>

            @elseif(!empty($isInitialScheduleAvailable) && !empty($matchedInitialClass))
                <!-- =================================================================== -->
                <!-- KONDISI 2: JADWAL PILIHAN AWAL TERSEDIA (TANPA OPSI A, B, C)        -->
                <!-- =================================================================== -->
                @php
                    $kelasTersedia = $matchedInitialClass;
                    $hariBelajar = $kelasTersedia->jadwal?->hari ?: '-';
                    $waktuBelajar = ($kelasTersedia->jadwal && $kelasTersedia->jadwal->jam_mulai && $kelasTersedia->jadwal->jam_selesai)
                        ? substr((string) $kelasTersedia->jadwal->jam_mulai, 0, 5) . ' – ' . substr((string) $kelasTersedia->jadwal->jam_selesai, 0, 5) . ' WITA'
                        : ($kelasTersedia->jadwal?->deskripsi ?: '-');
                @endphp
                <section class="pj-available-card" aria-label="Jadwal Pilihan Awal Tersedia">
                    <div class="pj-available-top">
                        <div>
                            <span class="pj-pill-green">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span>Jadwal Tersedia</span>
                            </span>
                            <h2 class="pj-hero-title">Kabar baik! Jadwal pilihanmu sudah tersedia.</h2>
                            <p class="pj-hero-desc">Jadwal pilihan awalmu sudah dibuka. Silakan konfirmasi jadwal untuk melanjutkan proses pendaftaran.</p>
                            @if($batasPilihanLabel)
                                <div class="pj-deadline-chip">
                                    <i class="bi bi-clock" aria-hidden="true"></i>
                                    <span>Batas waktu konfirmasi: {{ $batasPilihanLabel }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="pj-schedule-summary-grid">
                        <div class="pj-schedule-box">
                            <div class="pj-schedule-box-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></div>
                            <div>
                                <div class="pj-info-label">Jenis Kelas &amp; Kelompok</div>
                                <div class="pj-info-val">{{ $kelasTersedia->displayGroupName() }}</div>
                            </div>
                        </div>
                        <div class="pj-schedule-box">
                            <div class="pj-schedule-box-icon" aria-hidden="true"><i class="bi bi-bar-chart-line"></i></div>
                            <div>
                                <div class="pj-info-label">Level</div>
                                <div class="pj-info-val">{{ $kelasTersedia->level?->nama_level ?? $levelTampil }}</div>
                            </div>
                        </div>
                        <div class="pj-schedule-box">
                            <div class="pj-schedule-box-icon" aria-hidden="true"><i class="bi bi-calendar-event"></i></div>
                            <div>
                                <div class="pj-info-label">Hari Belajar</div>
                                <div class="pj-info-val">{{ $hariBelajar }}</div>
                            </div>
                        </div>
                        <div class="pj-schedule-box">
                            <div class="pj-schedule-box-icon" aria-hidden="true"><i class="bi bi-clock"></i></div>
                            <div>
                                <div class="pj-info-label">Waktu Belajar</div>
                                <div class="pj-info-val">{{ $waktuBelajar }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-3">
                        @if(!empty($awaitingTrackOneConfirmation))
                            <form action="{{ route('siswa.penawaran-jadwal.konfirmasi-pembukaan') }}" method="POST" class="m-0 pj-full-mobile">
                                @csrf
                                <input type="hidden" name="konfirmasi" value="bersedia">
                                <button type="submit" class="pj-btn-primary">
                                    <i class="bi bi-check-circle" aria-hidden="true"></i>
                                    <span>Konfirmasi Jadwal</span>
                                </button>
                            </form>
                            <form action="{{ route('siswa.penawaran-jadwal.konfirmasi-pembukaan') }}" method="POST" class="m-0 pj-full-mobile">
                                @csrf
                                <input type="hidden" name="konfirmasi" value="tidak_bersedia">
                                <button type="submit" class="btn btn-outline-danger rounded-pill px-4 py-2 fw-semibold pj-full-mobile" data-confirm="Yakin tidak bersedia mengikuti kelas yang baru dibuka ini?">
                                    Tidak Bersedia
                                </button>
                            </form>
                        @else
                            <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="m-0 pj-full-mobile">
                                @csrf
                                <input type="hidden" name="aksi_jadwal" value="pilih_kelas">
                                <input type="hidden" name="kelas_id" value="{{ $kelasTersedia->id }}">
                                <button type="submit" class="pj-btn-primary">
                                    <i class="bi bi-check-circle" aria-hidden="true"></i>
                                    <span>Konfirmasi Jadwal</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </section>

                <div class="pj-next-strip">
                    <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                    <span><strong>Langkah berikutnya:</strong> Setelah menekan <strong>Konfirmasi Jadwal</strong>, kamu akan diarahkan ke halaman <strong>Pembayaran</strong>. Tempatmu resmi tercatat setelah persyaratan dan pembayaran diverifikasi.</span>
                </div>

            @elseif(!empty($canSelfSelectSchedule) && !empty($resolvedLevel))
                <!-- =================================================================== -->
                <!-- KONDISI 1: JADWAL PILIHAN AWAL TIDAK TERSEDIA (OPSI A, B, C)        -->
                <!-- =================================================================== -->
                <section class="pj-unavailable-banner" aria-label="Jadwal Pilihan Awal Belum Tersedia">
                    <div>
                        <span class="pj-pill-amber">Perlu Tindakan</span>
                        <h2 class="pj-hero-title">Jadwal pilihan awal belum tersedia</h2>
                        <p class="pj-hero-desc">Jadwal yang kamu pilih belum dapat dibuka. Silakan pilih alternatif jadwal atau tentukan langkah selanjutnya.</p>
                        @if($batasPilihanLabel)
                            <div class="pj-deadline-chip">
                                <i class="bi bi-clock" aria-hidden="true"></i>
                                <span>Batas waktu memilih: {{ $batasPilihanLabel }}</span>
                            </div>
                        @endif
                    </div>
                </section>

                <!-- OPSI A — MENERIMA JADWAL ALTERNATIF DARI OWNER (Hanya tampil jika benar-benar ada jadwal aktif di level yang sama) -->
                @if($alternativeClassesForLevel->isNotEmpty())
                    <section class="pj-card" style="border-left: 4px solid #097A4A;" aria-label="Opsi A Menerima Jadwal Alternatif dari Owner">
                        <div class="pj-option-badge pj-option-badge--a">Opsi A</div>
                        <h3 class="pj-card-title mb-2">
                            <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                            <span>Opsi A — Menerima Jadwal Alternatif dari Owner ({{ $resolvedLevel->jenis_kelas }} {{ $resolvedLevel->nama_level }})</span>
                        </h3>
                        <p class="pj-option-desc mb-3">
                            Kelompok kelas aktif berikut tersedia untuk <strong>{{ $resolvedLevel->jenis_kelas }} {{ $resolvedLevel->nama_level }}</strong>.
                            Jadwal awalmu (<strong>{{ $jadwalAwalTampil }}</strong>) tetap tersimpan sebagai riwayat terpisah. Pilih jadwal alternatif yang kamu setujui lalu tekan konfirmasi untuk melanjutkan ke pembayaran DP.
                        </p>

                        <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="m-0">
                            @csrf
                            <input type="hidden" name="aksi_jadwal" value="pilih_kelas">
                            <div class="pj-alt-grid">
                                @foreach($alternativeClassesForLevel as $avail)
                                    @php
                                        $waktuAlt = ($avail->jadwal && $avail->jadwal->jam_mulai && $avail->jadwal->jam_selesai)
                                            ? substr((string) $avail->jadwal->jam_mulai, 0, 5) . ' – ' . substr((string) $avail->jadwal->jam_selesai, 0, 5) . ' WITA'
                                            : ($avail->jadwal?->deskripsi ?: '-');
                                        $isOfferedByOwner = !empty($ownerOfferedClassId) && (int) $avail->id === (int) $ownerOfferedClassId;
                                        $sesiAlt = null;
                                        if ($avail->jadwal && $avail->jadwal->jam_mulai) {
                                            $jamStart = substr((string) $avail->jadwal->jam_mulai, 0, 5);
                                            $sesiAlt = $jamStart < '16:00' ? 'Sesi 1 (Siang)' : ($jamStart < '18:30' ? 'Sesi 2 (Sore)' : 'Sesi 3 (Malam)');
                                        }
                                    @endphp
                                    <label class="pj-alt-option" @if($isOfferedByOwner) style="border-color: #097A4A; background: #F0FAF5;" @endif>
                                        <input type="radio" name="kelas_id" value="{{ $avail->id }}" {{ $isOfferedByOwner || (empty($ownerOfferedClassId) && $loop->first) ? 'checked' : '' }} required>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                <span class="fw-bold text-dark">{{ $avail->jadwal->hari ?? $avail->jadwal->deskripsi }}</span>
                                                @if($isOfferedByOwner)
                                                    <span class="badge rounded-pill text-bg-success fw-semibold">Ditawarkan Owner</span>
                                                @endif
                                            </div>
                                            <div class="pj-alt-meta">
                                                <span><i class="bi bi-mortarboard me-1" aria-hidden="true"></i>{{ $avail->displayGroupName() }}</span>
                                                @if($sesiAlt)
                                                    <span><i class="bi bi-calendar-week me-1" aria-hidden="true"></i>{{ $sesiAlt }}</span>
                                                @endif
                                                <span><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $waktuAlt }}</span>
                                                @if(!empty($avail->nama_guru))
                                                    <span><i class="bi bi-person-workspace me-1" aria-hidden="true"></i>Kelas {{ $avail->nama_guru }}</span>
                                                @endif
                                                <span class="badge bg-success-subtle text-success fw-semibold">Tersedia</span>
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            <button type="submit" class="pj-btn-primary">
                                <i class="bi bi-check-circle" aria-hidden="true"></i>
                                <span>Terima Jadwal dan Konfirmasi Keikutsertaan</span>
                            </button>
                        </form>
                    </section>
                @else
                    <section class="pj-card" style="border-left: 4px solid #D97706; background: #FFFDF8;" aria-label="Status Penawaran Jadwal Alternatif dari Owner">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <span class="pj-option-badge pj-option-badge--a" style="margin-bottom: 0;">Opsi A — Penawaran dari Owner</span>
                            <span class="pj-pill-amber">Menunggu Penawaran Owner</span>
                        </div>
                        <h3 class="pj-card-title mb-2">
                            <i class="bi bi-envelope-paper" aria-hidden="true"></i>
                            <span>Menunggu Penawaran Jadwal Alternatif dari Owner IEC</span>
                        </h3>
                        <p class="pj-option-desc mb-0">
                            Karena jadwal pilihan awalmu (<strong>{{ $jadwalAwalTampil }}</strong>) belum tersedia, <strong>Owner IEC</strong> akan meninjau dan mengirimkan penawaran kelompok kelas aktif untuk <strong>{{ $resolvedLevel->jenis_kelas }} {{ $resolvedLevel->nama_level }}</strong>.
                            Begitu penawaran jadwal dikirim oleh Owner, rincian jadwal beserta tombol persetujuan Opsi A akan langsung muncul di bagian ini.
                            Sambil menunggu atau jika kamu tetap ingin jadwal awalmu saja, kamu juga dapat memilih <strong>Opsi B (Tetap Tunggu Jadwal Pilihan Saya)</strong> atau <strong>Opsi C (Batalkan Pendaftaran)</strong> di bawah ini.
                        </p>
                    </section>
                @endif

                <!-- OPSI B & OPSI C -->
                <div class="pj-bc-grid">
                    <section class="pj-option-card pj-option-card--b" aria-label="Opsi B Menunggu Pembukaan Kelas Sesuai Jadwal Awal">
                        <div>
                            <div class="pj-option-badge pj-option-badge--b">Opsi B</div>
                            <h3 class="pj-option-heading">Menunggu Pembukaan Kelas Sesuai Jadwal Awal</h3>
                            <p class="pj-option-desc">
                                Tidak menyetujui jadwal alternatif dan tetap mempertahankan jadwal pilihan awalmu (<strong>{{ $jadwalAwalTampil }}</strong>) tanpa membatalkan pendaftaran.
                                Kamu akan masuk <strong>Daftar Minat</strong> (belum membayar DP dan belum masuk Waiting List SAW), lalu diminta konfirmasi ulang selama 48 jam saat Owner membuka kelas.
                            </p>
                        </div>
                        <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="m-0">
                            @csrf
                            <input type="hidden" name="aksi_jadwal" value="tunggu_kelas">
                            <button type="submit" class="btn btn-iec-outline rounded-pill px-4 py-2 fw-semibold pj-full-mobile">
                                <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Tetap Tunggu Jadwal Pilihan Saya
                            </button>
                        </form>
                    </section>

                    <section class="pj-option-card pj-option-card--c" aria-label="Opsi C Batalkan Pendaftaran">
                        <div>
                            <div class="pj-option-badge pj-option-badge--c">Opsi C</div>
                            <h3 class="pj-option-heading">Batalkan Pendaftaran</h3>
                            <p class="pj-option-desc">Batalkan pendaftaran jika kamu tidak ingin melanjutkan. Riwayat pendaftaran, penempatan Owner, dan penawaran jadwal tetap tersimpan.</p>
                        </div>
                        <div>
                            <button type="button" class="btn btn-outline-danger rounded-pill px-4 py-2 fw-semibold pj-full-mobile" onclick="document.getElementById('formBatalkanPendaftaran').classList.toggle('d-none')">
                                <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Batalkan Pendaftaran
                            </button>

                            <form id="formBatalkanPendaftaran" action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="mt-3 p-3 rounded-3 border bg-white d-none">
                                @csrf
                                <input type="hidden" name="aksi_jadwal" value="batalkan">
                                <div class="mb-2">
                                    <label for="alasan_pembatalan" class="form-label iec-label mb-1">Alasan pembatalan (opsional)</label>
                                    <textarea id="alasan_pembatalan" name="alasan_pembatalan" rows="2" class="form-control iec-input" placeholder="Opsional — tulis alasan jika berkenan">{{ old('alasan_pembatalan') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold" data-confirm="Apakah Anda yakin ingin membatalkan pendaftaran ini?">
                                    Konfirmasi Batalkan Pendaftaran
                                </button>
                            </form>
                        </div>
                    </section>
                </div>

            @elseif(!empty($isWaitingOpenClass))
                <!-- Status: Memilih Opsi B (Daftar Minat / Menunggu Pembukaan Kelas) -->
                <section class="pj-unavailable-banner" aria-label="Menunggu Pembukaan Kelas">
                    <div>
                        <span class="pj-pill-amber">Menunggu Pembukaan Kelas</span>
                        <h2 class="pj-hero-title">Kamu masuk Daftar Minat — belum perlu bayar DP</h2>
                        <p class="pj-hero-desc">Pilihanmu untuk menunggu jadwal awal dibuka telah tersimpan. Kamu belum masuk Waiting List dan belum perlu membayar DP. Kami akan mengabarimu lewat WhatsApp dan Notifikasi begitu kelas dibuka oleh Owner IEC.</p>
                    </div>
                </section>

                @if($availableClassesForLevel->isNotEmpty())
                    <section class="pj-card">
                        <div class="pj-card-head">
                            <h3 class="pj-card-title">
                                <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                <span>Ingin Pindah ke Jadwal Lain yang Sudah Aktif?</span>
                            </h3>
                        </div>
                        <p class="pj-option-desc mb-3">Jika ingin segera belajar tanpa menunggu pembukaan kelas, kamu bisa memilih salah satu jadwal aktif berikut:</p>
                        <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="m-0">
                            @csrf
                            <input type="hidden" name="aksi_jadwal" value="pilih_kelas">
                            <div class="pj-alt-grid">
                                @foreach($availableClassesForLevel as $avail)
                                    <label class="pj-alt-option">
                                        <input type="radio" name="kelas_id" value="{{ $avail->id }}" {{ $loop->first ? 'checked' : '' }} required>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="fw-bold text-dark">{{ $avail->displayGroupName() }} &mdash; {{ $avail->jadwal->deskripsi }}</div>
                                            <div class="pj-alt-meta">
                                                <span class="badge bg-success-subtle text-success fw-semibold">Tersedia</span>
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            <button type="submit" class="pj-btn-primary">
                                <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                <span>Pindah ke Jadwal Ini</span>
                            </button>
                        </form>
                    </section>
                @endif

            @elseif(!empty($canShowRegistrationActionCard))
                <!-- =================================================================== -->
                <!-- BAGIAN 2: KARTU TINDAKAN PENDAFTARAN (OPSI A, BELUM BAYAR)          -->
                <!-- =================================================================== -->
                <section class="pj-card" style="border-left: 5px solid #097A4A;" aria-label="Tindakan Pendaftaran">
                    <div class="pj-card-head">
                        <h2 class="pj-card-title">
                            <i class="bi bi-sliders" aria-hidden="true"></i>
                            <span>Tindakan Pendaftaran</span>
                        </h2>
                        <span class="pj-pill-amber">Menunggu Pembayaran</span>
                    </div>

                    <h3 class="pj-hero-title" style="margin-top: 0;">Jadwal alternatif tersedia</h3>
                    <p class="pj-hero-desc mb-3">Kamu sebelumnya memilih jadwal alternatif. Apakah ingin melanjutkan atau mengubah keputusan?</p>

                    <div class="p-3 rounded-3 mb-4" style="background: #F4FAF6; border: 1px solid #D5ECE0;">
                        <div class="pj-info-label">Pilihan saat ini</div>
                        <div class="fw-bold text-dark" style="font-size: 0.98rem;">Opsi A — Menerima Jadwal Alternatif dari Owner</div>
                        <div class="row g-2 mt-2" style="font-size: 0.88rem;">
                            <div class="col-md-4">
                                <div class="pj-info-label">Kategori &amp; Level</div>
                                <div class="fw-semibold text-dark">{{ $kategoriTampil }} {{ $levelTampil }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="pj-info-label">Jadwal Pilihan Awal</div>
                                <div class="fw-semibold text-dark">{{ $jadwalAwalTampil }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="pj-info-label">Jadwal Alternatif Disetujui</div>
                                <div class="fw-bold text-success">{{ $jadwalPembelajaran !== 'Belum ditentukan' ? $jadwalPembelajaran : $jadwalAwalTampil }}</div>
                            </div>
                        </div>
                        @if(!empty($tesPenempatan) && $tesPenempatan->keputusan_siswa_at)
                            <div class="text-iec-muted small mt-2">
                                <i class="bi bi-clock me-1" aria-hidden="true"></i>Tercatat {{ $tesPenempatan->keputusan_siswa_at->format('d M Y, H.i') }} WITA
                            </div>
                        @endif
                    </div>

                    <!-- Dua tombol berdampingan horizontal (vertikal otomatis di HP kecil) -->
                    <div class="pj-action-row">
                        <a href="{{ route('siswa.pembayaran') }}" class="pj-btn-primary">
                            <span>Lanjutkan Pembayaran</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                        <button
                            type="button"
                            class="pj-btn-outline-green"
                            onclick="document.getElementById('panelUbahPilihanPendaftaran').classList.toggle('d-none')"
                        >
                            <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                            <span>Ubah Pilihan Pendaftaran</span>
                        </button>
                    </div>

                    <!-- Panel Perubahan Keputusan (Opsi A, B, C) -->
                    <div id="panelUbahPilihanPendaftaran" class="mt-4 pt-4 border-top d-none">
                        <h4 class="pj-card-title mb-3" style="font-size: 1.02rem;">
                            <i class="bi bi-ui-checks-grid" aria-hidden="true"></i>
                            <span>Pilih Keputusan Pendaftaran Baru</span>
                        </h4>

                        @if($availableClassesForLevel->isNotEmpty())
                            <div class="p-3 rounded-3 border mb-3" style="background: #FAFDFB; border-color: #DCECE2 !important;">
                                <div class="pj-option-badge pj-option-badge--a">Opsi A — Pilih Jadwal Alternatif Lain</div>
                                <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="m-0">
                                    @csrf
                                    <input type="hidden" name="aksi_jadwal" value="pilih_kelas">
                                    <div class="pj-alt-grid mb-3">
                                        @foreach($availableClassesForLevel as $avail)
                                            <label class="pj-alt-option">
                                                <input type="radio" name="kelas_id" value="{{ $avail->id }}" {{ (int) $pendaftaran->kelas_id === (int) $avail->id || $loop->first ? 'checked' : '' }} required>
                                                <div class="flex-grow-1 min-w-0">
                                                    <div class="fw-bold text-dark">{{ $avail->jadwal->deskripsi }}</div>
                                                    <div class="pj-alt-meta">
                                                        <span class="badge bg-success-subtle text-success fw-semibold">Tersedia</span>
                                                    </div>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                    <button type="submit" class="btn btn-iec rounded-pill px-4 fw-semibold">
                                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Terima Jadwal dan Konfirmasi Keikutsertaan
                                    </button>
                                </form>
                            </div>
                        @endif

                        <div class="pj-bc-grid">
                            <div class="pj-option-card pj-option-card--b">
                                <div>
                                    <div class="pj-option-badge pj-option-badge--b">Opsi B</div>
                                    <div class="pj-option-heading">Menunggu Pembukaan Kelas Sesuai Jadwal Awal</div>
                                    <p class="pj-option-desc">Tetap menunggu jadwal pilihan awal dibuka tanpa pembayaran DP dan masuk Daftar Minat.</p>
                                </div>
                                <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="m-0">
                                    @csrf
                                    <input type="hidden" name="aksi_jadwal" value="tunggu_kelas">
                                    <button type="submit" class="btn btn-iec-outline rounded-pill px-4 py-2 fw-semibold w-100" data-confirm="Ubah keputusan menjadi Tetap Tunggu Jadwal Pilihan Saya (masuk Daftar Minat tanpa DP)?">
                                        <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Tetap Tunggu Jadwal Pilihan Saya
                                    </button>
                                </form>
                            </div>

                            <div class="pj-option-card pj-option-card--c">
                                <div>
                                    <div class="pj-option-badge pj-option-badge--c">Opsi C</div>
                                    <div class="pj-option-heading">Batalkan Pendaftaran</div>
                                    <p class="pj-option-desc">Batalkan pendaftaran jika kamu tidak ingin melanjutkan.</p>
                                </div>
                                <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="m-0">
                                    @csrf
                                    <input type="hidden" name="aksi_jadwal" value="batalkan">
                                    <div class="mb-2">
                                        <input type="text" name="alasan_pembatalan" class="form-control form-control-sm iec-input" placeholder="Alasan pembatalan (opsional)">
                                    </div>
                                    <button type="submit" class="btn btn-outline-danger rounded-pill px-4 py-2 fw-semibold w-100" data-confirm="Apakah Anda yakin ingin membatalkan pendaftaran ini?">
                                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Batalkan Pendaftaran
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </section>

            @elseif(!empty($isAlreadyAwaitingDpOrFurther) || (!empty($keputusanLocked) && !empty($tesPenempatan)))
                <!-- =================================================================== -->
                <!-- BAGIAN 1: KARTU KONFIRMASI JADWAL (SATU TOMBOL DI BAWAH KARTU)      -->
                <!-- =================================================================== -->
                <section class="pj-card" style="border-left: 5px solid #097A4A;" aria-label="Status Jadwal Terkonfirmasi">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <span class="pj-pill-green">{{ $statusPendaftaran ?? 'Jadwal Dikonfirmasi' }}</span>
                        @if(!empty($tesPenempatan) && $tesPenempatan->keputusan_siswa_at)
                            <span class="text-iec-muted small">
                                <i class="bi bi-clock me-1" aria-hidden="true"></i>Dikonfirmasi {{ $tesPenempatan->keputusan_siswa_at->format('d M Y, H.i') }} WITA
                            </span>
                        @endif
                    </div>

                    <h2 class="pj-hero-title">
                        @if(!empty($isPlaced))
                            Penempatan kelasmu sudah ditetapkan
                        @elseif(!empty($isInWaitingList))
                            Pembayaran terverifikasi — kamu berada di Waiting List
                        @elseif(!empty($hasUploadedProof) || ($stateKey ?? '') === 'menunggu_verifikasi_pembayaran' || ($pendaftaran && $pendaftaran->status_alur === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP))
                            Bukti pembayaran sedang diperiksa Admin IEC
                        @else
                            Jadwal berhasil dikonfirmasi
                        @endif
                    </h2>

                    @php
                        $jadwalDipilihAkhir = $jadwalPembelajaran !== 'Belum ditentukan' ? $jadwalPembelajaran : $jadwalAwalTampil;
                        $isJadwalAlternatifTerpisah = $jadwalAwalTampil !== '-' && $jadwalDipilihAkhir !== $jadwalAwalTampil;
                    @endphp
                    <div class="pj-student-grid mb-4" style="grid-template-columns: repeat({{ $isJadwalAlternatifTerpisah ? 4 : 3 }}, minmax(0, 1fr));">
                        <div class="pj-info-cell">
                            <div class="pj-info-label">Jenis Kelas</div>
                            <div class="pj-info-val pj-info-val--green">{{ $kategoriTampil }}</div>
                        </div>
                        <div class="pj-info-cell">
                            <div class="pj-info-label">Level</div>
                            <div class="pj-info-val pj-info-val--green">{{ $levelTampil }}</div>
                        </div>
                        @if($isJadwalAlternatifTerpisah)
                            <div class="pj-info-cell">
                                <div class="pj-info-label">Jadwal Pilihan Awal</div>
                                <div class="pj-info-val">{{ $jadwalAwalTampil }}</div>
                            </div>
                            <div class="pj-info-cell">
                                <div class="pj-info-label">Jadwal Alternatif Disetujui</div>
                                <div class="pj-info-val pj-info-val--green">{{ $jadwalDipilihAkhir }}</div>
                            </div>
                        @else
                            <div class="pj-info-cell">
                                <div class="pj-info-label">Jadwal</div>
                                <div class="pj-info-val">{{ $jadwalDipilihAkhir }}</div>
                            </div>
                        @endif
                    </div>

                    <!-- SATU tombol utama di bagian paling bawah kartu (bukan di samping info jadwal) -->
                    <div class="text-center pt-2 border-top">
                        @if(!empty($isPlaced))
                            <a href="{{ route('siswa.informasi-kelas') }}" class="pj-btn-primary px-5">
                                <span>Lihat Informasi Kelas</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @elseif(!empty($isInWaitingList))
                            <a href="{{ route('siswa.posisi-antrean') }}" class="pj-btn-primary px-5">
                                <span>Lihat Antrean Saya</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <a href="{{ route('siswa.pembayaran') }}" class="pj-btn-primary px-5">
                                <span>Lanjut ke Pembayaran</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>
                </section>

            @elseif(!empty($isWaitingOfferFromOwner))
                <!-- Status: Sudah Dievaluasi Owner, Menunggu Penawaran Jadwal Dikirim -->
                <section class="pj-card" style="border-left: 5px solid #2563EB; background: #F8FAFF;" aria-label="Menunggu Penawaran Jadwal Owner">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <span class="badge rounded-pill text-bg-primary px-3 py-1 fw-bold">Menunggu Penawaran Jadwal</span>
                    </div>
                    <h2 class="pj-hero-title">Hasil tes sudah dievaluasi — menunggu penawaran jadwal dari Owner</h2>
                    <p class="pj-hero-desc mb-0">
                        Owner IEC telah menetapkan kategori dan level Anda pada <strong>{{ $kategoriTampil }} {{ $levelTampil }}</strong>.
                        Jadwal pilihan awal Anda (<strong>{{ $jadwalAwalTampil }}</strong>) saat ini berstatus <strong>{{ $statusJadwalAwal }}</strong>.
                        Mohon tunggu hingga Owner mengirimkan penawaran jadwal resmi agar Anda dapat melakukan konfirmasi keikutsertaan atau memilih opsi lanjutan.
                    </p>
                </section>

            @else
                <!-- Status: Siswa Pernah Kursus yang Masih Menunggu Tes & Keputusan Owner -->
                <div class="pj-next-strip">
                    <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                    <span>Kategori kelas dan levelmu sedang menunggu hasil tes penempatan offline dan keputusan dari <strong>Owner IEC</strong>. Setelah ditetapkan, status ketersediaan jadwal akan otomatis tampil di halaman ini.</span>
                </div>
                <section class="pj-card mt-3" aria-label="Informasi Pelaksanaan Tes Offline" style="background: #F4FAF6; border: 1px solid #CBE7D8;">
                    <div class="fw-bold text-success mb-2" style="font-size: 0.92rem;">
                        <i class="bi bi-geo-alt-fill me-1" aria-hidden="true"></i>Informasi Pelaksanaan Tes Penempatan Offline
                    </div>
                    <div class="d-flex flex-column gap-1" style="font-size: 0.84rem; color: #1F3B2E;">
                        <div><strong>Metode Tes:</strong> Offline (tatap muka), tidak dilakukan secara online melalui website.</div>
                        <div><strong>Tempat:</strong> Bimbingan Belajar International English Course (IEC).</div>
                        <div><strong>Tanggal &amp; Waktu Tes:</strong> Sesuai jadwal yang ditentukan dan dikonfirmasi pihak IEC &bull; <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold">Menunggu Penjadwalan Tes</span></div>
                        <div><strong>Petunjuk:</strong> Calon siswa wajib datang langsung ke tempat bimbel IEC sesuai jadwal tes yang telah ditentukan.</div>
                    </div>
                </section>
            @endif
        @else
            <section class="pj-card d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="fw-semibold">Belum ada data pendaftaran pada akun ini.</div>
                <a href="{{ route('pendaftaran') }}" class="pj-btn-primary">Isi Form Pendaftaran</a>
            </section>
        @endif

        @if($latestOffer)
            @php
                $lvl = $latestOffer->kelas && $latestOffer->kelas->level ? $latestOffer->kelas->level : null;
                $jdw = $latestOffer->kelas && $latestOffer->kelas->jadwal ? $latestOffer->kelas->jadwal : null;
                $jadwalFull = $jdw
                    ? $jdw->hari . ' (' . substr((string) $jdw->jam_mulai, 0, 5) . '–' . substr((string) $jdw->jam_selesai, 0, 5) . ' WITA)'
                    : '-';
            @endphp

            <section class="pj-card" aria-label="Penawaran Jadwal dari Owner">
                <div class="pj-card-head">
                    <h3 class="pj-card-title">
                        <i class="bi bi-envelope-paper" aria-hidden="true"></i>
                        <span>Penawaran Jadwal #{{ $latestOffer->urutan_penawaran }}</span>
                    </h3>
                    @include('partials.status-badge', ['status' => $latestOffer->status_penawaran, 'size' => 'sm'])
                </div>

                <div class="row g-3 mb-3" style="font-size: 0.9rem;">
                    <div class="col-6 col-md-4">
                        <div class="pj-info-label">Jenis Kelas</div>
                        <div class="pj-info-val">{{ $lvl ? $lvl->jenis_kelas : '-' }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="pj-info-label">Level</div>
                        <div class="pj-info-val">{{ $lvl ? $lvl->nama_level : '-' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="pj-info-label">Jadwal</div>
                        <div class="pj-info-val pj-info-val--green">{{ $jadwalFull }}</div>
                    </div>
                </div>

                @if($latestOffer->status_penawaran === 'Menunggu Respons Siswa')
                    @php
                        $handledByUnifiedOptions = (!empty($canSelfSelectSchedule)
                            && empty($isInitialScheduleAvailable)
                            && !empty($alternativeClassesForLevel)
                            && $alternativeClassesForLevel->contains('id', $latestOffer->kelas_id))
                            || (!empty($isInitialScheduleAvailable) && !empty($matchedInitialClass) && (int) $matchedInitialClass->id === (int) $latestOffer->kelas_id);
                    @endphp
                    @if($handledByUnifiedOptions)
                        <div class="pj-next-strip mb-0">
                            <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                            <span>Silakan gunakan pilihan <strong>Opsi A (Terima Jadwal dan Konfirmasi Keikutsertaan)</strong>, <strong>Opsi B (Tetap Tunggu Jadwal Pilihan Saya)</strong>, atau <strong>Opsi C (Batalkan Pendaftaran)</strong> di atas untuk merespons penawaran dari Owner IEC.</span>
                        </div>
                    @else
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <form action="{{ route('siswa.penawaran-jadwal.terima', $latestOffer->id) }}" method="POST" class="m-0 pj-full-mobile">
                                @csrf
                                <button type="submit" class="pj-btn-primary">
                                    <i class="bi bi-check-circle" aria-hidden="true"></i>
                                    <span>Terima Jadwal dan Konfirmasi Keikutsertaan</span>
                                </button>
                            </form>
                            <button type="button" class="btn btn-outline-danger rounded-pill px-4 py-2 fw-semibold pj-full-mobile" onclick="document.getElementById('formTolakJadwal').classList.toggle('d-none')">
                                <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Tidak Bisa Mengikuti
                            </button>
                        </div>

                        <form id="formTolakJadwal" action="{{ route('siswa.penawaran-jadwal.tolak', $latestOffer->id) }}" method="POST" class="p-3 mt-3 rounded-3 border d-none" style="background-color: #FFFBF2;">
                            @csrf
                            <div class="mb-3">
                                <label for="alasan_penolakan" class="form-label iec-label">Alasan <span class="text-danger">*</span></label>
                                <textarea id="alasan_penolakan" name="alasan_penolakan" rows="2" class="form-control iec-input" required>{{ old('alasan_penolakan') }}</textarea>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <select name="alternatif_hari" class="form-select iec-select">
                                        <option value="">Alternatif hari (opsional)</option>
                                        <option value="Senin / Rabu / Jumat">Senin / Rabu / Jumat</option>
                                        <option value="Selasa / Kamis / Sabtu">Selasa / Kamis / Sabtu</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <select name="alternatif_waktu" class="form-select iec-select">
                                        <option value="">Alternatif jam (opsional)</option>
                                        <option value="15.00–16.30">15.00–16.30</option>
                                        <option value="16.30–18.00">16.30–18.00</option>
                                        <option value="19.00–20.30">19.00–20.30</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-iec rounded-pill px-4">Kirim</button>
                        </form>
                    @endif
                @elseif($latestOffer->status_penawaran === 'Diterima Siswa')
                    @if(empty($canShowRegistrationActionCard) && empty($isAlreadyAwaitingDpOrFurther) && empty($keputusanLocked))
                        <div class="text-center pt-3 border-top">
                            <a href="{{ route('siswa.pembayaran') }}" class="pj-btn-primary px-5">
                                <span>Lanjut ke Pembayaran</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    @endif
                @elseif($latestOffer->status_penawaran === \App\Models\PenawaranJadwal::STATUS_DITUTUP)
                    <form action="{{ route('siswa.daftar-ulang') }}" method="POST" class="pt-3 border-top d-flex flex-wrap gap-2 align-items-center">
                        @csrf
                        <select name="pilihan_hari" class="form-select form-select-sm iec-select" style="width: auto;">
                            <option value="">Preferensi hari sebelumnya</option>
                            <option value="Senin / Rabu / Jumat">Senin / Rabu / Jumat</option>
                            <option value="Selasa / Kamis / Sabtu">Selasa / Kamis / Sabtu</option>
                        </select>
                        <select name="pilihan_waktu" class="form-select form-select-sm iec-select" style="width: auto;">
                            <option value="">Preferensi jam sebelumnya</option>
                            <option value="15.00–16.30">15.00–16.30 WITA</option>
                            <option value="16.30–18.00">16.30–18.00 WITA</option>
                            <option value="19.00–20.30">19.00–20.30 WITA</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-iec rounded-pill px-3">Daftar Ulang</button>
                    </form>
                @endif
            </section>
        @endif
    </div>
@endsection
