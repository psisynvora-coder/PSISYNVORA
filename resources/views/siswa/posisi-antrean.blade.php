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
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 1.3rem;
    }

    /* Banner Utama Selaras Dashboard IEC */
    .qa-banner {
        position: relative;
        overflow: hidden;
        border-radius: 20px;
        background: linear-gradient(112deg, #F5FBF7 0%, #EAF7EE 54%, #DEF2E5 100%);
        border: 1px solid #D8EBE0;
        padding: 1.55rem 1.9rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        box-shadow: 0 4px 16px rgba(6, 78, 59, 0.04);
    }

    .qa-banner-title {
        font-size: clamp(1.4rem, 1.7vw + 0.92rem, 1.92rem);
        font-weight: 800;
        color: #132A3A;
        letter-spacing: -0.02em;
        line-height: 1.22;
        margin: 0 0 0.35rem 0;
    }

    .qa-banner-sub {
        font-size: clamp(0.9rem, 0.25vw + 0.84rem, 0.98rem);
        color: #42564C;
        line-height: 1.5;
        margin: 0;
        max-width: 640px;
    }

    /* Grid 2 Kolom Seimbang (Status & Detail Kiri | Progress Vertikal Kanan) */
    .qa-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.32fr) minmax(0, 1fr);
        gap: 1.35rem;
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
        border: 1px solid #E1ECE5;
        border-radius: 18px;
        padding: 1.5rem 1.7rem;
        box-shadow: 0 4px 16px rgba(19, 42, 31, 0.038);
    }

    .qa-hero-card {
        border-radius: 18px;
        padding: 1.55rem 1.75rem;
        border: 1px solid #D8EBE0;
        border-left: 5px solid #097A4A;
        background: #FFFFFF;
        box-shadow: 0 4px 16px rgba(19, 42, 31, 0.04);
    }

    .qa-hero-card--green {
        background: linear-gradient(135deg, #F3FBF6 0%, #E9F7EE 100%);
        border-color: #C5E6D3;
        border-left-color: #097A4A;
    }

    .qa-hero-card--amber {
        background: linear-gradient(135deg, #FFFBF2 0%, #FDF4E2 100%);
        border-color: #F2DFB8;
        border-left-color: #F59E0B;
    }

    .qa-hero-card--blue {
        background: linear-gradient(135deg, #F3F7FE 0%, #EBF2FD 100%);
        border-color: #CBDDF9;
        border-left-color: #1E3A5F;
    }

    .qa-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.34rem 0.92rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .qa-pill--green { background: #097A4A; color: #FFFFFF; }
    .qa-pill--amber { background: #F59E0B; color: #FFFFFF; }
    .qa-pill--blue  { background: #1E3A5F; color: #FFFFFF; }
    .qa-pill--muted { background: #E2E8F0; color: #334155; }

    .qa-hero-title {
        font-size: clamp(1.2rem, 0.9vw + 0.95rem, 1.5rem);
        font-weight: 800;
        color: #132A3A;
        line-height: 1.28;
        letter-spacing: -0.015em;
        margin: 0.7rem 0 0.45rem 0;
    }

    .qa-hero-desc {
        font-size: clamp(0.9rem, 0.2vw + 0.86rem, 0.97rem);
        color: #42564C;
        line-height: 1.55;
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

    /* Grid Detail Informasi */
    .qa-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .qa-info-item {
        background: #F8FBF9;
        border: 1px solid #E6F0EA;
        border-radius: 12px;
        padding: 0.88rem 1rem;
        min-width: 0;
    }

    .qa-info-label {
        font-size: 0.75rem;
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
        color: #097A4A;
        font-size: 1.18rem;
    }

    .qa-cta-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 1.15rem;
        min-height: 46px;
        padding: 0.65rem 1.5rem;
        border-radius: 999px;
        background: #097A4A;
        border: 1px solid #097A4A;
        color: #FFFFFF;
        font-size: 0.94rem;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(9, 122, 74, 0.22);
        transition: background-color 0.16s ease, transform 0.16s ease;
    }

    .qa-cta-btn:hover,
    .qa-cta-btn:focus-visible {
        background: #07633C;
        border-color: #07633C;
        color: #FFFFFF;
        transform: translateY(-1px);
    }

    /* ==================== PROGRESS PERJALANAN VERTIKAL (REFERENSI UI/UX) ==================== */
    .qa-timeline {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
    }

    .qa-step {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 0.95rem;
        padding-bottom: 1.25rem;
    }

    .qa-step:last-child {
        padding-bottom: 0;
    }

    /* Garis Penghubung Vertikal */
    .qa-step:not(:last-child)::before {
        content: "";
        position: absolute;
        left: 17px;
        top: 38px;
        bottom: 4px;
        width: 2.5px;
        background: #DFE8E2;
    }

    .qa-step.is-done:not(:last-child)::before {
        background: #16A34A;
    }

    .qa-step-node {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.86rem;
        font-weight: 800;
        flex-shrink: 0;
        position: relative;
        z-index: 1;
        background: #F1F5F9;
        border: 2px solid #CBD5E1;
        color: #64748B;
    }

    .qa-step.is-done .qa-step-node {
        background: #16A34A;
        border-color: #16A34A;
        color: #FFFFFF;
    }

    .qa-step.is-current .qa-step-node {
        background: #FEF3C7;
        border-color: #F59E0B;
        color: #B45309;
        box-shadow: 0 0 0 5px rgba(245, 158, 11, 0.16);
    }

    .qa-step.is-error .qa-step-node {
        background: #FEE2E2;
        border-color: #DC2626;
        color: #B91C1C;
    }

    .qa-step-content {
        flex: 1 1 auto;
        min-width: 0;
        padding-top: 2px;
    }

    .qa-step-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 0.2rem;
    }

    .qa-step-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.3;
    }

    .qa-step.is-pending .qa-step-title {
        color: #64748B;
        font-weight: 700;
    }

    .qa-step-badge {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.18rem 0.6rem;
        border-radius: 999px;
        white-space: nowrap;
    }

    .qa-step.is-done .qa-step-badge { background: #E6F6EC; color: #085A34; }
    .qa-step.is-current .qa-step-badge { background: #FEF3C7; color: #92400E; }
    .qa-step.is-error .qa-step-badge { background: #FEE2E2; color: #B91C1C; }
    .qa-step.is-pending .qa-step-badge { background: #F1F5F9; color: #64748B; }

    .qa-step-desc {
        font-size: 0.85rem;
        color: #52635A;
        line-height: 1.48;
        margin: 0;
    }

    /* Responsive Breakpoints */
    @media (max-width: 1023.98px) {
        .qa-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767.98px) {
        .qa-banner,
        .qa-card,
        .qa-hero-card {
            padding: 1.2rem 1.15rem;
            border-radius: 16px;
        }

        .qa-metrics-grid,
        .qa-info-grid {
            grid-template-columns: 1fr;
        }

        .qa-cta-btn {
            width: 100%;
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
    @endphp

    <div class="qa-wrap">
        <!-- BANNER UTAMA -->
        <section class="qa-banner" aria-label="Header Posisi Antrean">
            <div>
                <h1 class="qa-banner-title">Posisi Antrean</h1>
                <p class="qa-banner-sub">Pantau status pendaftaran, Daftar Minat, posisi Waiting List, dan perkembangan penempatan kelasmu secara langsung.</p>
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
                        <span class="qa-pill qa-pill--amber">
                            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                            <span>Menunggu Pembukaan Kelas</span>
                        </span>
                        <h2 class="qa-hero-title">Kamu Terdaftar dalam Daftar Minat</h2>
                        <p class="qa-hero-desc">
                            Pilihanmu sudah tercatat. Saat ini kamu sedang menunggu informasi pembukaan kelas dari IEC. IEC akan mempertimbangkan pembukaan kelas berdasarkan jumlah peminat, kapasitas, ketersediaan pengajar, dan kondisi operasional.
                        </p>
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
                    </section>

                    <section class="qa-card" aria-label="Ringkasan Status Pendaftaran">
                        <div class="qa-section-head">
                            <h3 class="qa-section-title">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                <span>Ringkasan Status Saat Ini</span>
                            </h3>
                            <span class="badge bg-light text-secondary border">Belum Masuk Antrean</span>
                        </div>
                        <div class="qa-info-grid">
                            @if($jenisKelas !== 'Belum ditentukan')
                                <div class="qa-info-item">
                                    <div class="qa-info-label">Jenis Kelas</div>
                                    <div class="qa-info-val">{{ $jenisKelas }}</div>
                                </div>
                            @endif
                            @if($levelKelas !== 'Belum ditentukan')
                                <div class="qa-info-item">
                                    <div class="qa-info-label">Level</div>
                                    <div class="qa-info-val">{{ $levelKelas }}</div>
                                </div>
                            @endif
                            <div class="qa-info-item">
                                <div class="qa-info-label">Status Penempatan</div>
                                <div class="qa-info-val">{{ $statusPendaftaran ?? 'Menunggu Proses' }}</div>
                            </div>
                            @if($hasOwnerPlacement || in_array($paymentCondition ?? '', ['menunggu_verifikasi', 'menunggu_konfirmasi_owner', 'perlu_perbaikan'], true))
                                <div class="qa-info-item">
                                    <div class="qa-info-label">Status Pembayaran</div>
                                    <div class="qa-info-val">{{ $statusPembayaran }}</div>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif
            </div>

            <!-- KOLOM KANAN: PROGRESS PERJALANAN PENDAFTARAN VERTIKAL (100% DINAMIS SESUAI ALUR IEC) -->
            <aside class="qa-col">
                <section class="qa-card" aria-label="Perjalanan Pendaftaran">
                    <div class="qa-section-head">
                        <h3 class="qa-section-title">
                            <i class="bi bi-signpost-split" aria-hidden="true"></i>
                            <span>Perjalanan Pendaftaran</span>
                        </h3>
                    </div>

                    <ol class="qa-timeline">
                        @foreach($queueJourneySteps ?? [] as $idx => $step)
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
