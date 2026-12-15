@extends('layouts.dashboard')

@section('title', 'Dashboard Owner — International English Course')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .own-wrap {
        width: 100%;
        max-width: 100%;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 1.2rem;
    }

    /* 1. HEADER BANNER SAMBUTAN OWNER */
    .own-hero {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background: linear-gradient(112deg, #F6FBF8 0%, #EDF8F1 56%, #E2F3E8 100%);
        border: 1px solid #DCECE2;
        padding: 1.25rem 1.65rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        box-shadow: 0 4px 14px rgba(19, 42, 31, 0.03);
    }

    .own-hero-text {
        position: relative;
        z-index: 2;
        border-left: 4px solid #097A4A;
        padding-left: 1rem;
        min-width: 0;
    }

    .own-hero-title {
        font-size: clamp(1.32rem, 1.5vw + 0.85rem, 1.72rem);
        font-weight: 800;
        color: #132A3A;
        letter-spacing: -0.02em;
        line-height: 1.2;
        margin: 0 0 0.22rem 0;
    }

    .own-hero-greet {
        font-size: clamp(0.92rem, 0.35vw + 0.84rem, 1.04rem);
        font-weight: 700;
        color: #097A4A;
        margin: 0 0 0.2rem 0;
    }

    .own-hero-sub {
        font-size: clamp(0.82rem, 0.2vw + 0.78rem, 0.9rem);
        color: #4A5E54;
        margin: 0;
        line-height: 1.48;
        max-width: 660px;
    }

    .own-hero-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 310px;
        max-width: 36%;
        margin: -1.25rem -1.65rem -1.25rem 0;
        align-self: stretch;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .own-hero-art svg {
        width: 100%;
        height: 100%;
        min-height: 108px;
        display: block;
    }

    /* 2. EMPAT KARTU STATISTIK PASTEL */
    .own-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
    }

    .own-stat-card {
        display: flex;
        align-items: center;
        gap: 0.9rem;
        padding: 1.1rem 1.25rem;
        border-radius: 16px;
        text-decoration: none;
        border: 1px solid transparent;
        box-shadow: 0 3px 10px rgba(19, 42, 31, 0.03);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
        min-width: 0;
    }

    .own-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(19, 42, 31, 0.065);
    }

    .own-stat-card--green { background: #EDF9F1; border-color: #D6EFE0; }
    .own-stat-card--cream { background: #FEF6E6; border-color: #F6E2BA; }
    .own-stat-card--blue  { background: #EFF2FE; border-color: #DBE2FA; }
    .own-stat-card--mint  { background: #EEF8F3; border-color: #D5ECE0; }

    .own-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .own-stat-card--green .own-stat-icon,
    .own-stat-card--mint .own-stat-icon  { background: rgba(9, 122, 74, 0.13); color: #097A4A; }
    .own-stat-card--cream .own-stat-icon { background: rgba(217, 119, 6, 0.14); color: #B45309; }
    .own-stat-card--blue .own-stat-icon  { background: rgba(67, 56, 202, 0.12); color: #3730A3; }

    .own-stat-label {
        font-size: 0.8rem;
        font-weight: 700;
        color: #374F43;
        line-height: 1.25;
        margin-bottom: 0.2rem;
    }

    .own-stat-num {
        font-size: 1.62rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.1;
        letter-spacing: -0.02em;
    }

    .own-stat-sub {
        font-size: 0.72rem;
        color: #5C7066;
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* 3. KARTU KONTEN MODERN */
    .own-card {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 18px;
        padding: 1.3rem 1.45rem;
        box-shadow: 0 4px 14px rgba(19, 42, 31, 0.035);
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .own-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 0.9rem;
    }

    .own-card-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 1rem;
        font-weight: 800;
        color: #132A3A;
        margin: 0;
        line-height: 1.3;
    }

    .own-card-title i {
        color: #097A4A;
        font-size: 1.08rem;
        flex-shrink: 0;
    }

    .own-card-sub {
        font-size: 0.81rem;
        color: #5C6E64;
        margin: 0.25rem 0 0 0;
        line-height: 1.45;
    }

    .own-pill-soft {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.3rem 0.78rem;
        border-radius: 999px;
        white-space: nowrap;
    }

    .own-pill-soft--mint {
        background: #E8F6EE;
        color: #085A34;
        border: 1px solid #CBE7D6;
    }

    .own-pill-soft--rose {
        background: #FEE2E2;
        color: #B91C1C;
        border: 1px solid #FECACA;
    }

    .own-pill-soft--blue {
        background: #DBEAFE;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
    }

    .own-btn-pill {
        background-color: #06523A;
        color: #FFFFFF;
        border: 1px solid #06523A;
        border-radius: 999px;
        font-weight: 700;
        font-size: 0.83rem;
        padding: 0.5rem 1.15rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }

    .own-btn-pill:hover,
    .own-btn-pill:focus {
        background-color: #097A4A;
        border-color: #097A4A;
        color: #FFFFFF;
        transform: translateY(-1px);
    }

    /* Tombol ringkas Lihat Penawaran (WA) khusus tabel Evaluasi & Penawaran */
    .own-offer-wa-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: fit-content;
        max-width: 100%;
        height: 36px;
        padding: 0 14px;
        border-radius: 999px;
        border: 1px solid #0A683B;
        background-color: #FFFFFF;
        color: #0A683B;
        font-size: 13px;
        font-weight: 600;
        line-height: 1;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .own-offer-wa-btn:hover,
    .own-offer-wa-btn:focus {
        background-color: #EFF9F3;
        border-color: #085430;
        color: #085430;
    }

    /* 4. GRID 2 KOLOM TENGAH */
    .own-row-mid {
        display: grid;
        grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr);
        gap: 1.15rem;
        align-items: stretch;
    }

    /* 5. TABEL BERSIH & PROPORSIONAL */
    .own-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 12px;
    }

    .own-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 0.84rem;
        margin: 0;
    }

    .own-table thead th {
        background-color: #EFF7F2;
        color: #1D4433;
        font-weight: 700;
        font-size: 0.77rem;
        letter-spacing: 0.015em;
        padding: 10px 13px;
        border-bottom: 1px solid #DCEBE2;
        white-space: nowrap;
    }

    .own-table thead th:first-child {
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
    }

    .own-table thead th:last-child {
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
    }

    .own-table tbody td {
        padding: 12px 13px;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #1E3228;
    }

    .own-table tbody tr:last-child td {
        border-bottom: none;
    }

    .own-table tbody tr:hover td {
        background-color: #F8FCF9;
    }

    .own-empty-box {
        text-align: center;
        padding: 2rem 1rem;
        color: #6B7D74;
        font-size: 0.86rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        flex: 1;
    }

    .own-empty-box i {
        font-size: 1.75rem;
        color: #A3C1B1;
    }

    /* 6. RINGKASAN WAITING LIST (8 KARTU KECIL) */
    .own-wl-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
    }

    .own-wl-tile {
        background: #F8FBF9;
        border: 1px solid #E3EFE8;
        border-radius: 12px;
        padding: 0.85rem 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .own-wl-tile:hover {
        border-color: #B9DEC8;
        background: #F2FAF5;
    }

    .own-wl-tile-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .own-wl-name {
        font-size: 0.83rem;
        font-weight: 700;
        color: #1F362B;
        line-height: 1.25;
    }

    .own-wl-count {
        font-size: 0.96rem;
        font-weight: 800;
        color: #132A3A;
        min-width: 24px;
        text-align: right;
    }

    .own-wl-tile.has-items .own-wl-count {
        color: #097A4A;
    }

    .own-wl-bar {
        height: 4px;
        width: 100%;
        border-radius: 999px;
        background: #E4EFE8;
        overflow: hidden;
    }

    .own-wl-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: #097A4A;
    }

    /* Alert Pemberitahuan Pembayaran */
    .own-pay-alert {
        background: #EFF6FF;
        border: 1px solid #BFDBFE;
        border-left: 4px solid #2563EB;
        border-radius: 14px;
        padding: 0.95rem 1.2rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    /* Grup 3 Tindakan pada Evaluasi & Penawaran Pertama */
    .own-action-group {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }

    .own-action-btn {
        font-size: 0.76rem;
        font-weight: 700;
        padding: 0.36rem 0.72rem;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        line-height: 1.25;
        transition: all 0.15s ease;
    }

    .own-action-btn--open {
        background: #ECFDF5;
        color: #065F46;
        border: 1px solid #A7F3D0;
    }
    .own-action-btn--open:hover {
        background: #065F46;
        color: #FFFFFF;
        border-color: #065F46;
    }

    .own-action-btn--offer {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
    }
    .own-action-btn--offer:hover {
        background: #1D4ED8;
        color: #FFFFFF;
        border-color: #1D4ED8;
    }

    .own-action-btn--chat {
        background: #FEF3C7;
        color: #92400E;
        border: 1px solid #FDE68A;
    }
    .own-action-btn--chat:hover {
        background: #B45309;
        color: #FFFFFF;
        border-color: #B45309;
    }

    /* Chat Modal History */
    .own-chat-history {
        background: #F4F9F6;
        border: 1px solid #DFECE4;
        border-radius: 12px;
        padding: 0.9rem;
        max-height: 300px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
    }

    .own-chat-bubble {
        max-width: 85%;
        padding: 0.65rem 0.85rem;
        border-radius: 12px;
        font-size: 0.83rem;
        line-height: 1.45;
    }

    .own-chat-bubble--owner {
        align-self: flex-end;
        background: #097A4A;
        color: #FFFFFF;
    }

    .own-chat-bubble--siswa {
        align-self: flex-start;
        background: #FFFFFF;
        color: #132A3A;
        border: 1px solid #DCEBE2;
    }

    /* 7. RESPONSIVE BREAKPOINTS */
    @media (max-width: 1199.98px) {
        .own-row-mid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 991.98px) {
        .own-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .own-wl-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .own-hero-art {
            width: 220px;
        }
    }

    @media (max-width: 767.98px) {
        .own-hero {
            padding: 1.1rem 1.15rem;
        }

        .own-hero-art {
            display: none;
        }

        .own-card {
            padding: 1.05rem 1rem;
            border-radius: 15px;
        }
    }

    @media (max-width: 575.98px) {
        .own-stats-grid {
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }

        .own-wl-grid {
            grid-template-columns: 1fr;
        }

        .own-card-head .own-btn-pill {
            width: 100%;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')
    <div class="own-wrap">
        <!-- 1. HEADER SAMBUTAN OWNER -->
        <section class="own-hero" aria-label="Sambutan Dashboard Owner">
            <div class="own-hero-text">
                <h1 class="own-hero-title">Dashboard Owner</h1>
                <p class="own-hero-greet mb-0">Selamat datang, {{ Auth::user()->name ?? 'Owner IEC' }} (Owner)</p>
            </div>
            <div class="own-hero-art" aria-hidden="true">
                <svg viewBox="0 0 360 120" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <path d="M12 120C72 86 152 80 232 98C288 110 330 92 360 76V120H12Z" fill="#097A4A" opacity="0.14"/>
                    <path d="M118 120V82H134V72L139 62L144 72V82H166V120H118Z" fill="#7AC79A" opacity="0.5"/>
                    <path d="M236 120V38L244 20L250 6L256 20L264 38V120H236Z" fill="#6BBF8E" opacity="0.78"/>
                    <rect x="240" y="44" width="20" height="20" rx="2" fill="#06523A" opacity="0.58"/>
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

        @if(isset($pendingOwnerPayments) && $pendingOwnerPayments->isNotEmpty())
            <div class="own-pay-alert" role="alert">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                          style="width: 38px; height: 38px; background: #DBEAFE; color: #1D4ED8; flex-shrink: 0;">
                        <i class="bi bi-bell-fill" aria-hidden="true"></i>
                    </span>
                    <div>
                        <div class="fw-bold" style="color: #1E3A8A; font-size: 0.92rem;">
                            Pemberitahuan Pengajuan Pembayaran dari Admin
                        </div>
                        <div style="color: #334155; font-size: 0.84rem;">
                            Terdapat <strong>{{ $pendingOwnerPayments->count() }}</strong> pembayaran yang telah diperiksa Admin dan menunggu keputusan final Owner.
                        </div>
                    </div>
                </div>
                <a href="#section-konfirmasi-pembayaran" class="btn btn-sm btn-iec fw-semibold">
                    <i class="bi bi-arrow-down-circle me-1" aria-hidden="true"></i>Periksa Pengajuan
                </a>
            </div>
        @endif

        <!-- 2. EMPAT KARTU STATISTIK -->
        <section class="own-stats-grid" aria-label="Ringkasan Statistik Owner">
            <a href="#section-penawaran-pertama" class="own-stat-card own-stat-card--green">
                <div class="own-stat-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                <div class="min-w-0">
                    <div class="own-stat-label">Calon Siswa</div>
                    <div class="own-stat-num">{{ $totalPendaftar }}</div>
                    <div class="own-stat-sub">Total pendaftaran masuk</div>
                </div>
            </a>

            <a href="#section-penawaran-pertama" class="own-stat-card own-stat-card--cream">
                <div class="own-stat-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></div>
                <div class="min-w-0">
                    <div class="own-stat-label">Menunggu Penawaran</div>
                    <div class="own-stat-num">{{ $menungguOwnerCount }}</div>
                    <div class="own-stat-sub">Belum diberi penawaran</div>
                </div>
            </a>

            <a href="#section-ubah-jadwal" class="own-stat-card own-stat-card--blue">
                <div class="own-stat-icon" aria-hidden="true"><i class="bi bi-calendar2-event"></i></div>
                <div class="min-w-0">
                    <div class="own-stat-label">Ubah Jadwal</div>
                    <div class="own-stat-num">{{ $scheduleChangeRequests->count() }}</div>
                    <div class="own-stat-sub">Menunggu tindak lanjut</div>
                </div>
            </a>

            <a href="{{ route('owner.monitoring') }}" class="own-stat-card own-stat-card--mint">
                <div class="own-stat-icon" aria-hidden="true"><i class="bi bi-layers"></i></div>
                <div class="min-w-0">
                    <div class="own-stat-label">Kelompok Aktif</div>
                    <div class="own-stat-num">{{ $kelompokAktifCount }}</div>
                    <div class="own-stat-sub">Menerima siswa (maks. 13)</div>
                </div>
            </a>
        </section>

        <!-- 3. LAPORAN VERIFIKASI PEMBAYARAN TERBARU DARI ADMIN (READ-ONLY) -->
        <section id="section-konfirmasi-pembayaran" class="own-card" aria-label="Laporan Pembayaran Terverifikasi dari Admin">
            <div class="own-card-head align-items-center">
                <div style="flex: 1 1 420px; min-width: 0;">
                    <h2 class="own-card-title">
                        <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                        <span>Laporan Pembayaran Terverifikasi dari Admin ({{ isset($recentVerifiedPayments) ? $recentVerifiedPayments->count() : 0 }})</span>
                    </h2>
                </div>
                <a href="{{ route('owner.laporan') }}" class="own-btn-pill flex-shrink-0">
                    <i class="bi bi-file-earmark-bar-graph" aria-hidden="true"></i>
                    <span>Lihat Laporan Lengkap</span>
                    <i class="bi bi-arrow-right-short" style="font-size: 1.05rem; line-height: 1;" aria-hidden="true"></i>
                </a>
            </div>

            @if(isset($pendingOwnerPayments) && $pendingOwnerPayments->isNotEmpty())
                <div class="alert alert-info border-0 py-2 px-3 mb-3" style="font-size: 0.82rem; border-radius: 10px;">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Terdapat <strong>{{ $pendingOwnerPayments->count() }}</strong> transaksi lama berstatus <strong>Menunggu Konfirmasi Owner</strong>. Admin dapat memeriksa ulang dan memverifikasi final transaksi tersebut langsung dari halaman Verifikasi Pembayaran Admin.
                </div>
            @endif

            <div class="own-table-wrap">
                <table class="own-table">
                    <thead>
                        <tr>
                            <th>Identitas Siswa &amp; Kelas</th>
                            <th>Jenis &amp; Metode</th>
                            <th>Nominal</th>
                            <th>Admin Verifikator &amp; Waktu</th>
                            <th>Bukti</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($recentVerifiedPayments ?? collect()) as $tx)
                            @php
                                $pTx = $tx->pendaftaran;
                                $txNama = ($pTx && $pTx->siswa) ? $pTx->siswa->nama : '-';
                                $txWa = ($pTx && $pTx->siswa) ? $pTx->siswa->no_whatsapp : '-';
                                $txLvl = ($pTx && $pTx->kelas && $pTx->kelas->level)
                                    ? $pTx->kelas->level
                                    : ($pTx ? $pTx->level : null);
                                $txJdw = ($pTx && $pTx->kelas && $pTx->kelas->jadwal)
                                    ? $pTx->kelas->jadwal
                                    : ($pTx ? $pTx->jadwal : null);
                                $txKelasText = $txLvl ? trim($txLvl->jenis_kelas . ' ' . $txLvl->nama_level) : 'Belum Ditentukan';
                                $txJadwalText = $txJdw ? $txJdw->deskripsi : '-';
                                $txNominalText = 'Rp' . number_format((int) $tx->nominal, 0, ',', '.');
                                $txVerifierName = $tx->verifier
                                    ? $tx->verifier->name
                                    : ($tx->adminReviewer ? $tx->adminReviewer->name : 'Admin IEC');
                                $txVerifiedAt = ($tx->verified_at ?? $tx->admin_reviewed_at)
                                    ? ($tx->verified_at ?? $tx->admin_reviewed_at)->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                                    : '-';
                                $txNote = trim((string) ($tx->catatan ?: $tx->admin_review_note ?: ''));
                                $txJalurPernah = $pTx && str_contains(mb_strtolower((string) $pTx->riwayat_kursus), 'pernah')
                                    && !str_contains(mb_strtolower((string) $pTx->riwayat_kursus), 'belum');
                                $txJalurLabel = $txJalurPernah ? 'Pernah Kursus' : 'Siswa Baru';
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">
                                        <span class="text-iec-muted me-1" style="font-size: 0.75rem;">{{ $tx->formattedCode() }}</span>{{ $txNama }}
                                    </div>
                                    <div class="text-iec-muted" style="font-size: 0.75rem;">
                                        <span class="fw-semibold" style="color: {{ $txJalurPernah ? '#1D4ED8' : '#085A34' }};">{{ $txJalurLabel }}</span>
                                        &bull; {{ $txWa }} &bull; {{ $txKelasText }}
                                    </div>
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">{{ $txJadwalText }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ in_array($tx->jenis_pembayaran, ['Lunas', 'Pelunasan'], true) ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }}">
                                        {{ $tx->jenis_pembayaran }}
                                    </span>
                                    <div class="text-iec-muted mt-1" style="font-size: 0.75rem;">
                                        {{ $tx->metode_pembayaran }}
                                        @if(!empty($tx->nomor_kuitansi))
                                            &bull; {{ $tx->nomor_kuitansi }}
                                        @endif
                                    </div>
                                </td>
                                <td class="fw-bold text-iec text-nowrap">{{ $txNominalText }}</td>
                                <td style="font-size: 0.8rem; max-width: 240px;">
                                    <div class="fw-semibold text-dark">{{ $txVerifierName }}</div>
                                    <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $txVerifiedAt }}</div>
                                    @if($txNote !== '')
                                        <div class="text-iec-muted mt-1" style="font-size: 0.73rem;">{{ $txNote }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if(!empty($tx->bukti_pembayaran))
                                        <a href="{{ route('owner.verifikasi-pembayaran.transaksi.bukti', $tx->id) }}" target="_blank" class="btn btn-sm btn-iec-outline">
                                            <i class="bi bi-image me-1" aria-hidden="true"></i>Lihat
                                        </a>
                                    @else
                                        <span class="text-iec-muted small">-</span>
                                    @endif
                                </td>
                                <td>
                                    @include('partials.status-badge', ['status' => 'Terverifikasi', 'tone' => 'green', 'size' => 'sm'])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="own-empty-box">
                                        <i class="bi bi-receipt" aria-hidden="true"></i>
                                        <span>Belum ada transaksi pembayaran yang diverifikasi Admin.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 4. EVALUASI & PENAWARAN PERTAMA (FULL-WIDTH AGAR 3 TINDAKAN RAPI & TIDAK PADAT) -->
        <section id="section-penawaran-pertama" class="own-card" aria-label="Evaluasi dan Penawaran Pertama">
            <div class="own-card-head">
                <div>
                    <h2 class="own-card-title">
                        <i class="bi bi-check2-square" aria-hidden="true"></i>
                        <span>Evaluasi &amp; Penawaran Pertama ({{ $menungguOwnerCount }})</span>
                    </h2>
                </div>
            </div>

                <div class="own-table-wrap">
                    <table class="own-table">
                        <thead>
                            <tr>
                                <th>Calon Siswa</th>
                                <th>Preferensi</th>
                                <th>Penawaran</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pendingOwnerCandidates as $p)
                                @php
                                    $isPriorCandidate = str_contains(mb_strtolower((string) $p->riwayat_kursus), 'pernah')
                                        && !str_contains(mb_strtolower((string) $p->riwayat_kursus), 'belum');
                                    $isAutoBeginnerWithClass = !$isPriorCandidate && $p->level_id !== null && $p->kelas_id !== null && $p->kelas !== null;
                                    $candidateJenjangGroup = \App\Models\Kelas::normalizeJenjangGroup($p->jenjang_pendidikan);
                                    $candidateEligibleKelas = ($p->level_id !== null)
                                        ? $eligibleKelasList
                                            ->where('level_id', (int) $p->level_id)
                                            ->filter(fn ($k) => $k->matchesStudentJenjang($p->jenjang_pendidikan))
                                            ->values()
                                        : $eligibleKelasList
                                            ->filter(fn ($k) => $k->matchesStudentJenjang($p->jenjang_pendidikan))
                                            ->values();
                                    $matchedInitialKelas = $candidateEligibleKelas->first(
                                        fn ($k) => $p->jadwal_id && (int) $k->jadwal_id === (int) $p->jadwal_id
                                    );
                                    if (!$matchedInitialKelas && $isAutoBeginnerWithClass && $p->kelas && $p->kelas->matchesStudentJenjang($p->jenjang_pendidikan)) {
                                        $matchedInitialKelas = $p->kelas;
                                    }
                                    $candidatePayload = [
                                        'pendaftaran_id' => (int) $p->id,
                                        'nama' => $p->siswa ? $p->siswa->nama : '-',
                                        'no_whatsapp' => $p->siswa ? ($p->siswa->no_whatsapp ?: '-') : '-',
                                        'jenjang' => (string) ($p->jenjang_pendidikan ?: '-'),
                                        'jenjang_group' => (string) ($candidateJenjangGroup ?: ''),
                                        'riwayat' => (string) ($p->riwayat_kursus ?: '-'),
                                        'level_id' => $p->level_id ? (int) $p->level_id : null,
                                        'kategori_level' => $p->level ? trim($p->level->jenis_kelas . ' ' . $p->level->nama_level) : 'Belum ditentukan',
                                        'jadwal_id' => $p->jadwal_id ? (int) $p->jadwal_id : null,
                                        'preferensi_jadwal' => $p->jadwal ? $p->jadwal->deskripsi : '-',
                                        'matched_initial_kelas_id' => $matchedInitialKelas ? (int) $matchedInitialKelas->id : null,
                                        'action_url' => route('owner.penawaran.kirim', $p->id),
                                        'preview_url' => route('owner.penawaran.preview-wa', $p->id),
                                    ];
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                            <span class="fw-bold text-dark">{{ $p->siswa ? $p->siswa->nama : '-' }}</span>
                                            <span class="text-iec-muted" style="font-size: 0.76rem;">&bull; {{ $p->jenjang_pendidikan }}</span>
                                        </div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">
                                            {{ $p->siswa ? $p->siswa->no_whatsapp : '-' }} &bull; {{ $p->riwayat_kursus }}
                                        </div>
                                        <div class="mt-1">
                                            @if($isPriorCandidate && !$p->level_id)
                                                <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold" style="font-size: 0.72rem;">
                                                    Wajib Tes Penempatan Offline
                                                </span>
                                            @elseif($p->level)
                                                <span class="badge bg-success-subtle text-success fw-semibold" style="font-size: 0.72rem;">
                                                    {{ $p->level->jenis_kelas }} {{ $p->level->nama_level }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold" style="font-size: 0.82rem;">{{ $p->jadwal ? $p->jadwal->deskripsi : '-' }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.73rem;">
                                            {{ $isAutoBeginnerWithClass ? 'Jadwal tersedia — siap dikonfirmasi' : 'Preferensi ketersediaan' }}
                                        </div>
                                    </td>
                                    <td>
                                        @if($isPriorCandidate && !$p->level_id)
                                            <a href="{{ route('owner.tes-penempatan') }}" class="btn btn-sm btn-iec-outline rounded-pill px-3">
                                                <i class="bi bi-clipboard2-check me-1" aria-hidden="true"></i>Evaluasi Tes
                                            </a>
                                        @else
                                            <div class="d-flex flex-column align-items-start gap-2" style="min-width: 200px;">
                                                @if($matchedInitialKelas)
                                                    <div class="small text-success fw-semibold">
                                                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Jadwal awal tersedia ({{ $matchedInitialKelas->displayGroupName() }})
                                                    </div>
                                                @elseif($candidateEligibleKelas->isNotEmpty())
                                                    <div class="small text-warning-emphasis fw-semibold">
                                                        <i class="bi bi-calendar2-range me-1" aria-hidden="true"></i>Jadwal awal belum tersedia &bull; {{ $candidateEligibleKelas->count() }} alternatif aktif
                                                    </div>
                                                @else
                                                    <div class="text-iec-muted small">Jadwal pilihan belum memiliki kelompok aktif (&lt; 2 bln &amp; &lt; 13 siswa).</div>
                                                @endif

                                                <button
                                                    type="button"
                                                    class="own-offer-wa-btn js-open-penawaran-modal"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalKirimPenawaranJadwal"
                                                    data-pendaftaran-id="{{ $p->id }}"
                                                >
                                                    <i class="bi bi-send" aria-hidden="true"></i><span>Kirim Penawaran</span>
                                                </button>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3">
                                        <div class="own-empty-box">
                                            <i class="bi bi-check-circle" aria-hidden="true"></i>
                                            <span>Seluruh calon siswa yang terdaftar sudah mendapatkan penawaran penempatan Owner.</span>
                                            <a href="{{ route('owner.laporan') }}" class="btn btn-sm btn-iec-outline rounded-pill px-3 mt-1">Lihat Laporan Operasional</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        <!-- Pengajuan Perubahan Jadwal -->
        <section id="section-ubah-jadwal" class="own-card" aria-label="Pengajuan Perubahan Jadwal">
            <div class="own-card-head">
                <div>
                    <h2 class="own-card-title">
                        <i class="bi bi-calendar-event" aria-hidden="true"></i>
                        <span>Perubahan Jadwal ({{ $scheduleChangeRequests->count() }})</span>
                    </h2>
                    <p class="own-card-sub">
                        Siswa yang menolak penawaran sebelumnya dan menunggu jadwal alternatif.
                    </p>
                </div>
            </div>

            @if($scheduleChangeRequests->isEmpty())
                <div class="own-empty-box">
                    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                    <span>Tidak ada pengajuan perubahan jadwal yang menunggu.</span>
                </div>
            @else
                <div class="own-table-wrap">
                    <table class="own-table">
                        <thead>
                            <tr>
                                <th>Siswa &amp; Kelas</th>
                                <th>Alasan &amp; Alternatif</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($scheduleChangeRequests as $req)
                                @php
                                    $sNama = $req->pendaftaran && $req->pendaftaran->siswa ? $req->pendaftaran->siswa->nama : '-';
                                    $lvlText = $req->kelas && $req->kelas->level ? $req->kelas->level->jenis_kelas . ' ' . $req->kelas->level->nama_level : '-';
                                    $jdwPrev = $req->kelas && $req->kelas->jadwal ? $req->kelas->jadwal->deskripsi : '-';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $sNama }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $lvlText }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.72rem;">Sebelumnya: {{ $jdwPrev }}</div>
                                        <div class="mt-1">
                                            @include('partials.status-badge', ['status' => $req->status_pengajuan, 'size' => 'sm'])
                                        </div>
                                    </td>
                                    <td style="font-size: 0.8rem; max-width: 320px;">
                                        <div>{{ $req->alasan_penolakan }}</div>
                                        @if($req->alternatif_hari || $req->alternatif_waktu)
                                            <div class="text-iec mt-1">
                                                Alternatif: <strong>{{ trim(($req->alternatif_hari ?? '') . ' ' . ($req->alternatif_waktu ?? '')) }}</strong>
                                            </div>
                                        @endif
                                        <div class="text-iec-muted mt-1" style="font-size: 0.72rem;">
                                            {{ $req->responded_at ? $req->responded_at->format('d M Y, H.i') . ' WITA' : '-' }}
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('owner.pengajuan-jadwal.detail', $req->id) }}" class="btn btn-sm btn-iec rounded-pill px-3 text-nowrap">
                                            Tawarkan Baru
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <!-- Penawaran Kelas Aktif (Tampil saat ada penawaran aktif) -->
        @if(isset($activeOffers) && $activeOffers->isNotEmpty())
            <section id="section-penawaran-aktif" class="own-card" aria-label="Penawaran Kelas Aktif">
                <div class="own-card-head">
                    <div>
                        <h2 class="own-card-title">
                            <i class="bi bi-send-check" aria-hidden="true"></i>
                            <span>Penawaran Kelas Aktif ({{ $activeOffers->count() }})</span>
                        </h2>
                        <p class="own-card-sub">
                            Daftar penawaran kelas yang sedang menunggu persetujuan siswa atau menunggu pembayaran DP. Owner dapat membatalkan penawaran apabila jadwal kelas berubah.
                        </p>
                    </div>
                </div>
                <div class="own-table-wrap">
                    <table class="own-table">
                        <thead>
                            <tr>
                                <th>Nama Siswa</th>
                                <th>Kelas &amp; Jadwal Ditawarkan</th>
                                <th>Status Penawaran</th>
                                <th class="text-end">Aksi Owner</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeOffers as $ao)
                                <tr>
                                    <td class="fw-bold">{{ $ao->pendaftaran && $ao->pendaftaran->siswa ? $ao->pendaftaran->siswa->nama : '-' }}</td>
                                    <td>
                                        @if($ao->kelas && $ao->kelas->level)
                                            <span class="fw-semibold">{{ $ao->kelas->level->jenis_kelas }} {{ $ao->kelas->level->nama_level }}</span>
                                            <div class="text-iec-muted small">{{ $ao->kelas->jadwal ? $ao->kelas->jadwal->deskripsi : '-' }}</div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>@include('partials.status-badge', ['status' => $ao->status_penawaran, 'size' => 'sm'])</td>
                                    <td class="text-end">
                                        <form action="{{ route('owner.penawaran.batalkan', $ao->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-confirm-title="Konfirmasi Batalkan Penawaran" data-confirm="Batalkan penawaran kelas ini? Siswa tidak akan dapat membayar DP sebelum menerima penawaran baru.">Batalkan Penawaran</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <!-- Persetujuan Buka Kembali Penerimaan Kelas (Tampil saat ada kelas memenuhi syarat) -->
        @if(isset($reopenableKelas) && $reopenableKelas->isNotEmpty())
            <section class="own-card" aria-label="Persetujuan Buka Kembali Penerimaan Kelas">
                <div class="own-card-head">
                    <div>
                        <h2 class="own-card-title">
                            <i class="bi bi-unlock" aria-hidden="true"></i>
                            <span>Persetujuan Buka Kembali Penerimaan Kelas ({{ $reopenableKelas->count() }})</span>
                        </h2>
                        <p class="own-card-sub">
                            Kelompok kelas berikut sebelumnya penuh dan kini memiliki siswa kurang dari 13 (belum mencapai 2 bulan). Penerimaan hanya dibuka kembali setelah disetujui Owner.
                        </p>
                    </div>
                </div>
                <div class="own-table-wrap">
                    <table class="own-table">
                        <thead>
                            <tr>
                                <th>Kelompok Kelas</th>
                                <th>Jadwal</th>
                                <th>Tgl Mulai</th>
                                <th>Siswa Aktif</th>
                                <th class="text-end">Aksi Owner</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reopenableKelas as $rk)
                                <tr>
                                    <td class="fw-semibold">{{ $rk->level ? $rk->level->jenis_kelas . ' ' . $rk->level->nama_level : '-' }}</td>
                                    <td>{{ $rk->jadwal ? $rk->jadwal->deskripsi : '-' }}</td>
                                    <td>{{ $rk->periode_mulai ?: '-' }}</td>
                                    <td>{{ (int) $rk->jumlah_siswa }} / {{ min((int) ($rk->kuota ?? 13), 13) }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('owner.kelas.reopen', $rk->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-iec rounded-pill px-3">Setujui Buka Penerimaan</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <!-- 5. KETERSEDIAAN KELOMPOK KELAS -->
        <section class="own-card" aria-label="Ketersediaan Kelompok Kelas">
            <div class="own-card-head align-items-center">
                <div>
                    <h2 class="own-card-title">
                        <i class="bi bi-mortarboard" aria-hidden="true"></i>
                        <span>Ketersediaan Kelompok Kelas ({{ $eligibleKelasList->count() }})</span>
                    </h2>
                    <p class="own-card-sub">Kelompok aktif yang dapat ditawarkan kepada calon siswa.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('owner.monitoring') }}" class="own-btn-pill" style="background: #FFFFFF; color: #097A4A; border: 1px solid #C6DFD1;">
                        <i class="bi bi-sliders" aria-hidden="true"></i>
                        <span>Kelola Periode Kelas</span>
                    </a>
                    <button type="button" class="own-btn-pill" data-bs-toggle="modal" data-bs-target="#modalBukaKelasBaru">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Buka Kelompok Baru</span>
                    </button>
                </div>
            </div>

            <div class="own-table-wrap">
                <table class="own-table">
                    <thead>
                        <tr>
                            <th>Jenjang</th>
                            <th>Jenis</th>
                            <th>Level</th>
                            <th>Hari</th>
                            <th>Jam</th>
                            <th>Guru</th>
                            <th>Terisi</th>
                            <th>Sisa Slot</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($eligibleKelasList as $k)
                            @php
                                $kap = min((int) ($k->kuota ?? 13), 13);
                                $sisa = max(0, $kap - (int) $k->jumlah_siswa);
                                $jenjangK = $k->jenjang_pendidikan;
                            @endphp
                            <tr>
                                <td>
                                    @if($jenjangK)
                                        <span class="badge bg-success-subtle text-success fw-semibold">{{ $jenjangK }}</span>
                                    @else
                                        <span class="text-iec-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $k->level ? $k->level->jenis_kelas : '-' }}</td>
                                <td>
                                    <div>{{ $k->level ? $k->level->nama_level : '-' }}</div>
                                    @if(!empty($k->nama_kelompok))
                                        <div class="text-iec-muted" style="font-size: 0.72rem;">{{ $k->nama_kelompok }}</div>
                                    @endif
                                </td>
                                <td>{{ $k->jadwal ? $k->jadwal->hari : '-' }}</td>
                                <td class="text-nowrap">{{ $k->jadwal ? substr((string) $k->jadwal->jam_mulai, 0, 5) . '–' . substr((string) $k->jadwal->jam_selesai, 0, 5) : '-' }}</td>
                                <td>{{ $k->nama_guru ?: '—' }}</td>
                                <td class="text-nowrap">{{ (int) $k->jumlah_siswa }} / {{ $kap }}</td>
                                <td class="fw-bold text-iec">{{ $sisa }}</td>
                                <td>@include('partials.status-badge', ['status' => 'Aktif', 'tone' => 'green', 'size' => 'sm'])</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    <div class="own-empty-box">
                                        <i class="bi bi-collection" aria-hidden="true"></i>
                                        <span>Belum ada kelompok kelas aktif yang menerima siswa baru.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 5b. GRAFIK PERKEMBANGAN PENDAFTARAN -->
        <section class="own-card" aria-label="Perkembangan Pendaftaran">
            <div class="own-card-head">
                <div>
                    <h2 class="own-card-title">
                        <i class="bi bi-bar-chart-fill" aria-hidden="true"></i>
                        <span>Perkembangan Pendaftaran</span>
                    </h2>
                </div>
                <select id="ownChartPeriod" class="form-select form-select-sm iec-select" style="width: auto; min-width: 150px;" aria-label="Pilih periode grafik pendaftaran">
                    <option value="7days" selected>7 Hari Terakhir</option>
                    <option value="monthly">6 Bulan Terakhir</option>
                </select>
            </div>
            <div style="position: relative; height: 230px; width: 100%;">
                <div id="ownChartEmpty" class="text-center text-iec-muted py-5 d-none" style="font-size: 0.85rem;">
                    <i class="bi bi-bar-chart d-block fs-3 mb-1 opacity-50" aria-hidden="true"></i>
                    Belum ada data pendaftaran
                </div>
                <canvas id="ownRegistrationChart" aria-label="Grafik perkembangan pendaftaran"></canvas>
            </div>
        </section>

        <!-- 6. RINGKASAN WAITING LIST (8 KATEGORI DALAM KARTU KECIL) -->
        <section class="own-card" aria-label="Ringkasan Waiting List">
            <div class="own-card-head">
                <div>
                    <h2 class="own-card-title">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        <span>Ringkasan Waiting List ({{ $waitingListCount }} siswa)</span>
                    </h2>
                    <p class="own-card-sub">Per 8 kategori kelas resmi IEC.</p>
                </div>
            </div>

            <div class="own-wl-grid">
                @foreach($waitingListPerKategori as $row)
                    <div class="own-wl-tile {{ (int) $row['count'] > 0 ? 'has-items' : '' }}">
                        <div class="own-wl-tile-top">
                            <span class="own-wl-name">{{ $row['nama'] }}</span>
                            <span class="own-wl-count">{{ $row['count'] }}</span>
                        </div>
                        @if((int) $row['count'] > 0)
                            <div class="own-wl-bar" aria-hidden="true">
                                <div class="own-wl-bar-fill" style="width: {{ max(8, (int) $row['pct']) }}%;"></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <!-- Modal Buka Kelompok Kelas Baru (Wewenang Owner) -->
    <div class="modal fade" id="modalBukaKelasBaru" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('owner.kelas.store') }}" method="POST" class="modal-content" style="border-radius: 14px;">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec">Buka Kelompok Kelas Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="bukaKelasContextInfo" class="alert alert-light border d-none mb-3" style="border-radius: 10px; font-size: 0.82rem;">
                        <div class="fw-bold text-iec mb-1"><i class="bi bi-person-badge me-1" aria-hidden="true"></i>Data Referensi Calon Siswa</div>
                        <div id="bukaKelasContextText"></div>
                    </div>
                    <p class="text-iec-muted mb-3" style="font-size: 0.82rem;">
                        Pembukaan kelompok baru wajib memenuhi aturan Rule-Based IEC: minimum <strong>{{ $openingRules['min_siswa'] ?? 5 }} siswa</strong>, maksimum <strong>{{ $openingRules['max_siswa'] ?? 13 }} siswa</strong>, dan ujian kelas sebelumnya wajib berstatus <strong>Terlaksana</strong>.
                    </p>
                    <div class="mb-3">
                        <label for="bukaKelasJenjang" class="form-label iec-label">Kelompok Jenjang Pendidikan</label>
                        <select id="bukaKelasJenjang" name="jenjang_pendidikan" class="form-select iec-select" required>
                            @foreach(($kelolaJenjangOptions ?? \App\Models\Kelas::KELOMPOK_JENJANG) as $jOpt)
                                <option value="{{ $jOpt }}">{{ $jOpt }}</option>
                            @endforeach
                        </select>
                        <div class="text-iec-muted mt-1" style="font-size: 0.74rem;">Siswa SMA dan SMK digabung ke dalam satu kelompok <strong>SMA/SMK</strong>.</div>
                    </div>
                    <div class="mb-3">
                        <label for="bukaKelasLevelId" class="form-label iec-label">Jenis Kelas &amp; Level</label>
                        <select id="bukaKelasLevelId" name="level_id" class="form-select iec-select" required>
                            @foreach($levels as $lvl)
                                <option value="{{ $lvl->id }}">{{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="bukaKelasJadwalId" class="form-label iec-label">Jadwal (Kelompok Hari &amp; Waktu)</label>
                        <select id="bukaKelasJadwalId" name="jadwal_id" class="form-select iec-select" required>
                            @foreach($jadwals as $jdw)
                                <option value="{{ $jdw->id }}">{{ $jdw->deskripsi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="bukaKelasNamaKelompok" class="form-label iec-label">Nama Kelompok Kelas (Opsional)</label>
                        <input type="text" id="bukaKelasNamaKelompok" name="nama_kelompok" class="form-control iec-input" placeholder="Contoh: Elementary Level 1 – SMA/SMK Sore">
                    </div>
                    <div id="bukaKelasEligibilityBox" class="alert alert-warning border-0 mb-3" style="border-radius: 10px; font-size: 0.82rem;">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <strong>Status Kelayakan Pembukaan</strong>
                            <span id="bukaKelasStatusBadge" class="badge bg-danger">Tidak Dapat Dibuka</span>
                        </div>
                        <div id="bukaKelasMetrics" class="mb-1">Jumlah siswa saat ini: 0 siswa &bull; Minimum: 5 siswa &bull; Kekurangan: 5 siswa</div>
                        <div id="bukaKelasReason">Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum 5 orang.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label iec-label">Nama Guru</label>
                        <input type="text" name="nama_guru" class="form-control iec-input" placeholder="Contoh: Miss Sarah" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label iec-label">Tanggal Mulai Kelas Baru</label>
                        <input type="date" name="periode_mulai" class="form-control iec-input" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label iec-label">Kapasitas Maksimal (5–13 siswa)</label>
                        <input type="number" name="kuota" class="form-control iec-input" value="13" min="5" max="13" required>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitBukaKelas" class="btn btn-iec" disabled>Buka Kelompok Baru</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Lihat Penawaran & Pratinjau WhatsApp (2 Langkah Terkontrol) -->
    <div class="modal fade" id="modalKirimPenawaranJadwal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form id="formKirimPenawaranJadwal" action="#" method="POST" class="modal-content" style="border-radius: 16px;">
                @csrf
                <input type="hidden" id="penawaranModeInput" name="mode" value="kirim_kelas">
                <input type="hidden" id="penawaranKelasIdHidden" name="kelas_id" value="">

                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold text-iec mb-0">
                            <i class="bi bi-send-check me-2" aria-hidden="true"></i>Penawaran Jadwal Siswa
                        </h5>
                        <div class="text-iec-muted" id="penawaranStepSub" style="font-size: 0.78rem;">
                            Periksa data siswa dan pilih penawaran. Notifikasi akan langsung tampil di Dashboard Siswa.
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body" style="background: #F8FBFA;">
                    <!-- LANGKAH 1: PILIH PENAWARAN & JADWAL -->
                    <div id="penawaranStep1">
                        <!-- Identitas Siswa -->
                        <div class="p-3 bg-white border rounded-3 mb-3">
                            <div class="fw-bold text-iec mb-2" style="font-size: 0.85rem;">
                                <i class="bi bi-person-vcard me-1" aria-hidden="true"></i>Identitas Siswa
                            </div>
                            <div class="row g-2" style="font-size: 0.82rem;">
                                <div class="col-md-6">
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">Nama &amp; WhatsApp</div>
                                    <div class="fw-bold text-dark"><span id="penawaranSiswaNama">-</span> &bull; <span id="penawaranSiswaWa" class="text-success">-</span></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">Jenjang &amp; Riwayat Kursus</div>
                                    <div class="fw-semibold text-dark" id="penawaranSiswaJenjangRiwayat">-</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">Kategori &amp; Level</div>
                                    <div class="fw-semibold text-dark" id="penawaranSiswaLevel">-</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">Jadwal Pilihan Awal</div>
                                    <div class="fw-semibold text-success" id="penawaranSiswaJadwal">-</div>
                                </div>
                            </div>
                        </div>

                        <!-- Ketersediaan Jadwal -->
                        <div class="p-3 bg-white border rounded-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="fw-bold text-iec" style="font-size: 0.85rem;">
                                    <i class="bi bi-calendar2-check me-1" aria-hidden="true"></i>Ketersediaan Jadwal
                                </div>
                                <span id="penawaranKondisiBadge" class="badge bg-success-subtle text-success">-</span>
                            </div>
                            <div id="penawaranKelasListWrap" class="d-flex flex-column gap-2" style="font-size: 0.8rem;"></div>
                        </div>

                        <!-- Jenis Penawaran -->
                        <div class="p-3 bg-white border rounded-3">
                            <div class="fw-bold text-iec mb-2" style="font-size: 0.85rem;">
                                <i class="bi bi-ui-radios me-1" aria-hidden="true"></i>Jenis Penawaran
                            </div>

                            <!-- Kondisi 1: Jadwal Awal Tersedia -->
                            <div id="penawaranKondisi1Box" class="d-none">
                                <div class="p-2 px-3 rounded-3 mb-2" style="background: #EFF9F3; border: 1px solid #D3ECE0; font-size: 0.81rem; color: #0F4B2F;">
                                    Jadwal pilihan awal siswa tersedia. Notifikasi akan langsung ditampilkan di Dashboard Siswa untuk konfirmasi.
                                </div>
                            </div>

                            <!-- Kondisi 2: Jadwal Awal Belum Tersedia (3 Pilihan Sederhana) -->
                            <div id="penawaranKondisi2Box" class="d-none">
                                <div class="d-flex flex-column gap-2 mb-2">
                                    <label class="form-check p-2 px-3 border rounded-3 mb-0 d-flex align-items-center gap-2" for="choiceOpsiA" id="opsiARadioWrap" style="cursor: pointer;">
                                        <input class="form-check-input m-0" type="radio" name="owner_offer_choice" id="choiceOpsiA" value="opsi_a">
                                        <span class="fw-semibold text-dark" style="font-size: 0.84rem;">Penawaran Jadwal Alternatif</span>
                                    </label>

                                    <label class="form-check p-2 px-3 border rounded-3 mb-0 d-flex align-items-center gap-2" for="choiceOpsiB" style="cursor: pointer;">
                                        <input class="form-check-input m-0" type="radio" name="owner_offer_choice" id="choiceOpsiB" value="opsi_b">
                                        <span class="fw-semibold text-dark" style="font-size: 0.84rem;">Menunggu Kelas Dibuka</span>
                                    </label>

                                    <label class="form-check p-2 px-3 border rounded-3 mb-0 d-flex align-items-center gap-2" for="choiceOpsiC" style="cursor: pointer;">
                                        <input class="form-check-input m-0" type="radio" name="owner_offer_choice" id="choiceOpsiC" value="opsi_c">
                                        <span class="fw-semibold text-dark" style="font-size: 0.84rem;">Informasi Pembatalan</span>
                                    </label>
                                </div>

                                <div id="penawaranOpsiSummaryBox" class="p-2 px-3 rounded-3 border bg-light d-none" style="font-size: 0.8rem; color: #364F42;"></div>
                            </div>

                            <div id="penawaranKelasSelectWrap" class="mt-2">
                                <label for="penawaranKelasSelect" class="form-label iec-label mb-1">Pilih Kelompok Kelas</label>
                                <select id="penawaranKelasSelect" class="form-select iec-select">
                                    <option value="" disabled selected>Pilih kelompok kelas aktif</option>
                                </select>
                                <div id="penawaranSelectedClassInfo" class="mt-2 p-2 px-3 rounded-3 border bg-light d-none" style="font-size: 0.79rem;"></div>
                                <div id="penawaranNoAltNotice" class="mt-2 p-2 px-3 rounded-3 border d-none" style="background: #FFFBF0; border-color: #F3E2BA !important; font-size: 0.8rem; color: #7A5412;">
                                    Belum ada jadwal alternatif yang tersedia untuk jenjang dan level ini.
                                </div>
                            </div>

                            <div id="penawaranPreviewError" class="alert alert-danger border-0 mt-2 mb-0 py-2 px-3 d-none" style="font-size: 0.8rem;"></div>
                        </div>
                    </div>

                    <!-- LANGKAH 2: PRATINJAU PESAN WHATSAPP (WAJIB SEBELUM KIRIM) -->
                    <div id="penawaranStep2" class="d-none">
                        <div class="p-3 bg-white border rounded-3 mb-3">
                            <div class="fw-bold text-iec mb-2" style="font-size: 0.85rem;">
                                <i class="bi bi-eye me-1" aria-hidden="true"></i>Ringkasan Pengiriman WhatsApp
                            </div>
                            <div class="row g-2" style="font-size: 0.82rem;">
                                <div class="col-md-6">
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">Nama Penerima</div>
                                    <div class="fw-bold text-dark" id="prevNamaPenerima">-</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">Nomor WhatsApp Tujuan</div>
                                    <div class="fw-bold text-success" id="prevNomorWa">-</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">Jenis Penawaran</div>
                                    <div class="fw-semibold text-dark" id="prevJenisPenawaran">-</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">Jadwal yang Ditawarkan</div>
                                    <div class="fw-semibold text-dark" id="prevJadwalDitawarkan">-</div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 bg-white border rounded-3">
                            <div class="fw-bold text-iec mb-2" style="font-size: 0.85rem;">
                                <i class="bi bi-chat-left-text me-1" aria-hidden="true"></i>Pratinjau Isi Pesan WhatsApp (Identik dengan yang Dikirim)
                            </div>
                            <pre id="prevIsiPesan" class="p-3 rounded-3 mb-2" style="background: #ECFDF5; border: 1px solid #B7EAD2; white-space: pre-wrap; font-family: inherit; font-size: 0.82rem; color: #162E24;"></pre>
                            <div class="text-iec-muted" style="font-size: 0.76rem;">
                                <i class="bi bi-shield-check text-success me-1" aria-hidden="true"></i>Pesan belum dikirim sebelum Anda menekan <strong>Kirim WhatsApp</strong>. Penawaran akan disimpan ke sistem terlebih dahulu dan siswa tetap wajib mengonfirmasi melalui website Synvora IEC.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <div id="penawaranFooterStep1" class="d-flex justify-content-end gap-2 w-100">
                        <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="button" id="btnNextPreviewWa" class="btn btn-iec">
                            <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Penawaran ke Dashboard Siswa
                        </button>
                    </div>
                    <div id="penawaranFooterStep2" class="d-none d-flex justify-content-between align-items-center gap-2 w-100">
                        <button type="button" id="btnBackToStep1" class="btn btn-iec-outline">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali
                        </button>
                        <button type="submit" id="btnSubmitPenawaranJadwal" class="btn btn-iec">
                            <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Penawaran
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
@php
    $pendingCandidatesMap = $pendingOwnerCandidates->mapWithKeys(function ($p) use ($eligibleKelasList) {
        $isPriorCandidate = str_contains(mb_strtolower((string) $p->riwayat_kursus), 'pernah')
            && !str_contains(mb_strtolower((string) $p->riwayat_kursus), 'belum');
        $isAutoBeginnerWithClass = !$isPriorCandidate && $p->level_id !== null && $p->kelas_id !== null && $p->kelas !== null;
        $candidateJenjangGroup = \App\Models\Kelas::normalizeJenjangGroup($p->jenjang_pendidikan);
        $candidateEligibleKelas = ($p->level_id !== null)
            ? $eligibleKelasList
                ->where('level_id', (int) $p->level_id)
                ->filter(fn ($k) => $k->matchesStudentJenjang($p->jenjang_pendidikan))
                ->values()
            : $eligibleKelasList
                ->filter(fn ($k) => $k->matchesStudentJenjang($p->jenjang_pendidikan))
                ->values();
        $matchedInitialKelas = $candidateEligibleKelas->first(
            fn ($k) => $p->jadwal_id && (int) $k->jadwal_id === (int) $p->jadwal_id
        );
        if (!$matchedInitialKelas && $isAutoBeginnerWithClass && $p->kelas && $p->kelas->matchesStudentJenjang($p->jenjang_pendidikan)) {
            $matchedInitialKelas = $p->kelas;
        }

        return [
            (string) $p->id => [
                'pendaftaran_id' => (int) $p->id,
                'nama' => $p->siswa ? $p->siswa->nama : '-',
                'no_whatsapp' => $p->siswa ? ($p->siswa->no_whatsapp ?: '-') : '-',
                'jenjang' => (string) ($p->jenjang_pendidikan ?: '-'),
                'jenjang_group' => (string) ($candidateJenjangGroup ?: ''),
                'riwayat' => (string) ($p->riwayat_kursus ?: '-'),
                'level_id' => $p->level_id ? (int) $p->level_id : null,
                'kategori_level' => $p->level ? trim($p->level->jenis_kelas . ' ' . $p->level->nama_level) : 'Belum ditentukan',
                'jadwal_id' => $p->jadwal_id ? (int) $p->jadwal_id : null,
                'preferensi_jadwal' => $p->jadwal ? $p->jadwal->deskripsi : '-',
                'matched_initial_kelas_id' => $matchedInitialKelas ? (int) $matchedInitialKelas->id : null,
                'action_url' => route('owner.penawaran.kirim', $p->id),
                'preview_url' => route('owner.penawaran.preview-wa', $p->id),
            ],
        ];
    });

    $eligibleClassesPayload = $eligibleKelasList->map(function ($k) {
        $kap = min((int) ($k->kuota ?? 13), 13);
        $sisa = max(0, $kap - (int) $k->jumlah_siswa);
        $dpVerifKelas = \App\Models\Pendaftaran::where('kelas_id', $k->id)
            ->where('status_pembayaran', 'Terverifikasi')
            ->count();
        return [
            'id' => (int) $k->id,
            'level_id' => (int) $k->level_id,
            'jadwal_id' => (int) ($k->jadwal_id ?? 0),
            'jenjang_group' => (string) (\App\Models\Kelas::normalizeJenjangGroup($k->jenjang_pendidikan) ?? ''),
            'group_name' => $k->displayGroupName(),
            'level_label' => $k->level ? trim($k->level->jenis_kelas . ' ' . $k->level->nama_level) : ('Kelas #' . $k->id),
            'jadwal_label' => $k->jadwal ? $k->jadwal->deskripsi : '-',
            'hari' => $k->jadwal ? $k->jadwal->hari : '-',
            'waktu' => $k->jadwal ? (substr((string) $k->jadwal->jam_mulai, 0, 5) . '–' . substr((string) $k->jadwal->jam_selesai, 0, 5) . ' WITA') : '-',
            'nama_guru' => $k->nama_guru ?: 'Belum ditetapkan',
            'sisa' => $sisa,
            'terisi' => (int) $k->jumlah_siswa,
            'dp_terverifikasi' => $dpVerifKelas,
            'kuota' => $kap,
            'status_kelas' => (string) ($k->status ?: 'Dibuka'),
        ];
    })->values();
@endphp
            'kuota' => $kap,
        ];
    })->values();
@endphp
<script>
    (function () {
        const eligibilityMap = @json($openingEligibilityMap ?? []);
        const levelSel = document.getElementById('bukaKelasLevelId');
        const jadwalSel = document.getElementById('bukaKelasJadwalId');
        const boxEl = document.getElementById('bukaKelasEligibilityBox');
        const badgeEl = document.getElementById('bukaKelasStatusBadge');
        const metricsEl = document.getElementById('bukaKelasMetrics');
        const reasonEl = document.getElementById('bukaKelasReason');
        const evalWrapEl = document.getElementById('bukaKelasEvalWrap');
        const submitBtn = document.getElementById('btnSubmitBukaKelas');
        const contextBoxEl = document.getElementById('bukaKelasContextInfo');
        const contextTextEl = document.getElementById('bukaKelasContextText');

        function refreshBukaKelasState() {
            if (!levelSel || !jadwalSel || !boxEl || !submitBtn) return;

            const jenjangSel = document.getElementById('bukaKelasJenjang');
            const jenjangVal = jenjangSel ? String(jenjangSel.value || '') : '';
            const baseKey = String(levelSel.value || '') + ':' + String(jadwalSel.value || '');
            const scopedKey = jenjangVal ? (baseKey + ':' + jenjangVal) : baseKey;
            const info = eligibilityMap[scopedKey] || eligibilityMap[baseKey] || {
                jumlah_calon_siswa: 0,
                jumlah_peminat: 0,
                min_siswa: 5,
                max_siswa: 13,
                kekurangan_siswa: 5,
                memenuhi_batas_minimum: false,
                melebihi_kuota_maksimal: false,
                status_pembukaan: 'Tidak Dapat Dibuka',
                is_layak: false,
                alasan: 'Kelas tidak dapat dibuka karena jumlah siswa DP terverifikasi belum memenuhi batas minimum 5 orang.'
            };

            const jumlah = Number(info.jumlah_calon_siswa || 0);
            const peminat = Number(info.jumlah_peminat || 0);
            const minReq = Number(info.min_siswa || 5);
            const maxReq = Number(info.max_siswa || 13);
            const kurang = Math.max(0, Number(info.kekurangan_siswa !== undefined ? info.kekurangan_siswa : (minReq - jumlah)));

            if (badgeEl) {
                badgeEl.textContent = info.status_pembukaan || (info.is_layak ? 'Layak Dibuka' : 'Tidak Dapat Dibuka');
                badgeEl.className = 'badge ' + (info.is_layak
                    ? 'bg-success'
                    : (jumlah < minReq ? 'bg-danger' : 'bg-warning text-dark'));
            }

            if (metricsEl) {
                let text = 'Jumlah siswa saat ini: ' + jumlah + ' siswa \u2022 Minimum: ' + minReq + ' siswa \u2022 Maksimum: ' + maxReq + ' siswa';
                if (kurang > 0) {
                    text += ' \u2022 Kekurangan: ' + kurang + ' DP terverifikasi';
                } else {
                    text += ' \u2022 Memenuhi batas minimum';
                }
                metricsEl.textContent = text;
            }

            if (reasonEl) {
                reasonEl.textContent = jumlah < minReq
                    ? 'Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum ' + minReq + ' orang.'
                    : (info.alasan || '');
            }

            boxEl.className = 'alert border-0 mb-3 ' + (info.is_layak
                ? 'alert-success'
                : (jumlah < minReq ? 'alert-danger' : 'alert-warning'));

            const evalHintEl = document.getElementById('bukaKelasEvalHint');
            if (evalHintEl) {
                evalHintEl.classList.toggle('d-none', Boolean(info.is_layak));
            }

            submitBtn.disabled = !Boolean(info.is_layak);
            submitBtn.textContent = info.is_layak
                ? 'Buka Kelompok Baru'
                : (jumlah < minReq ? 'Tidak Dapat Dibuka' : 'Buka Kelompok Baru');
        }

        const jenjangSelBuka = document.getElementById('bukaKelasJenjang');
        if (jenjangSelBuka) jenjangSelBuka.addEventListener('change', refreshBukaKelasState);
        if (levelSel) levelSel.addEventListener('change', refreshBukaKelasState);
        if (jadwalSel) jadwalSel.addEventListener('change', refreshBukaKelasState);
        document.addEventListener('click', function (e) {
            const trigger = e.target.closest('.js-open-buka-kelas-modal');
            if (!trigger) return;
            const dJenjang = trigger.getAttribute('data-jenjang') || '';
            const dLevel = trigger.getAttribute('data-level-id') || '';
            const dJadwal = trigger.getAttribute('data-jadwal-id') || '';
            if (jenjangSelBuka && dJenjang) jenjangSelBuka.value = dJenjang;
            if (levelSel && dLevel) levelSel.value = dLevel;
            if (jadwalSel && dJadwal) jadwalSel.value = dJadwal;
            refreshBukaKelasState();
        });
        refreshBukaKelasState();
    })();

    // Modal Lihat Penawaran & Pratinjau WhatsApp (2 Langkah)
    (function () {
        const pendingCandidatesMap = @json($pendingCandidatesMap);
        const eligibleClasses = @json($eligibleClassesPayload);
        const modalEl = document.getElementById('modalKirimPenawaranJadwal');
        if (!modalEl) return;

        const formEl = document.getElementById('formKirimPenawaranJadwal');
        const modeInput = document.getElementById('penawaranModeInput');
        const kelasHidden = document.getElementById('penawaranKelasIdHidden');
        const stepSub = document.getElementById('penawaranStepSub');
        const step1 = document.getElementById('penawaranStep1');
        const step2 = document.getElementById('penawaranStep2');
        const footer1 = document.getElementById('penawaranFooterStep1');
        const footer2 = document.getElementById('penawaranFooterStep2');

        const namaEl = document.getElementById('penawaranSiswaNama');
        const waEl = document.getElementById('penawaranSiswaWa');
        const jenjangRiwayatEl = document.getElementById('penawaranSiswaJenjangRiwayat');
        const levelEl = document.getElementById('penawaranSiswaLevel');
        const jadwalEl = document.getElementById('penawaranSiswaJadwal');
        const kondisiBadge = document.getElementById('penawaranKondisiBadge');
        const kelasListWrap = document.getElementById('penawaranKelasListWrap');
        const kondisi1Box = document.getElementById('penawaranKondisi1Box');
        const kondisi2Box = document.getElementById('penawaranKondisi2Box');
        const opsiARadioWrap = document.getElementById('opsiARadioWrap');
        const choiceOpsiA = document.getElementById('choiceOpsiA');
        const choiceOpsiB = document.getElementById('choiceOpsiB');
        const choiceOpsiC = document.getElementById('choiceOpsiC');
        const opsiSummaryBox = document.getElementById('penawaranOpsiSummaryBox');
        const kelasSelectWrap = document.getElementById('penawaranKelasSelectWrap');
        const kelasSelect = document.getElementById('penawaranKelasSelect');
        const selectedClassInfo = document.getElementById('penawaranSelectedClassInfo');
        const noAltNotice = document.getElementById('penawaranNoAltNotice');
        const previewErr = document.getElementById('penawaranPreviewError');

        const prevNama = document.getElementById('prevNamaPenerima');
        const prevWa = document.getElementById('prevNomorWa');
        const prevJenis = document.getElementById('prevJenisPenawaran');
        const prevJadwal = document.getElementById('prevJadwalDitawarkan');
        const prevPesan = document.getElementById('prevIsiPesan');

        const btnNext = document.getElementById('btnNextPreviewWa');
        const btnBack = document.getElementById('btnBackToStep1');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        let activeCandidate = null;
        let activeMatchingClasses = [];

        function showStep(stepNum) {
            const isStep2 = stepNum === 2;
            step1.classList.toggle('d-none', isStep2);
            step2.classList.toggle('d-none', !isStep2);
            footer1.classList.toggle('d-none', isStep2);
            footer2.classList.toggle('d-none', !isStep2);
            stepSub.textContent = isStep2
                ? 'Periksa isi pesan WhatsApp sebelum menekan Kirim WhatsApp.'
                : 'Periksa data siswa dan pilih penawaran.';
        }

        function showError(msg) {
            if (!msg) {
                previewErr.classList.add('d-none');
                previewErr.textContent = '';
                return;
            }
            previewErr.textContent = msg;
            previewErr.classList.remove('d-none');
        }

        function renderSelectedClassInfo() {
            if (!selectedClassInfo) return;
            const pickedId = Number(kelasSelect.value || 0);
            const found = activeMatchingClasses.find(function (k) { return Number(k.id) === pickedId; });
            if (!found) {
                selectedClassInfo.classList.add('d-none');
                selectedClassInfo.innerHTML = '';
                return;
            }
            selectedClassInfo.innerHTML =
                '<div class="fw-bold text-dark">' + found.group_name + '</div>' +
                '<div class="text-iec-muted">' +
                    'Jadwal: <strong>' + found.hari + ' ' + found.waktu + '</strong> &bull; ' +
                    'Jenjang: <strong>' + (found.jenjang_group || '-') + '</strong> &bull; ' +
                    'Kapasitas: <strong>' + found.terisi + '/' + found.kuota + ' siswa</strong> (Sisa ' + found.sisa + ')' +
                '</div>';
            selectedClassInfo.classList.remove('d-none');
        }

        function syncSelectVisibility() {
            if (!activeCandidate) return;
            const hasInitialMatch = Boolean(activeCandidate.matched_initial_kelas_id);
            if (hasInitialMatch) {
                kelasSelectWrap.classList.remove('d-none');
                kelasSelect.classList.remove('d-none');
                if (noAltNotice) noAltNotice.classList.add('d-none');
                if (opsiSummaryBox) opsiSummaryBox.classList.add('d-none');
                modeInput.value = 'kirim_kelas';
                renderSelectedClassInfo();
                return;
            }
            const useOpsiA = choiceOpsiA && choiceOpsiA.checked;
            const useOpsiC = choiceOpsiC && choiceOpsiC.checked;
            const hasAlt = activeMatchingClasses.length > 0;

            modeInput.value = useOpsiA ? 'opsi_a' : (useOpsiC ? 'opsi_c' : 'opsi_b');
            kelasSelectWrap.classList.toggle('d-none', !useOpsiA);
            kelasSelect.classList.toggle('d-none', !useOpsiA || !hasAlt);
            if (noAltNotice) {
                noAltNotice.classList.toggle('d-none', !(useOpsiA && !hasAlt));
            }
            if (useOpsiA && hasAlt) {
                renderSelectedClassInfo();
            } else if (selectedClassInfo) {
                selectedClassInfo.classList.add('d-none');
            }

            if (opsiSummaryBox) {
                if (useOpsiA) {
                    opsiSummaryBox.classList.add('d-none');
                } else if (useOpsiC) {
                    opsiSummaryBox.textContent = 'Notifikasi di Dashboard Siswa akan memberitahukan bahwa siswa dapat membatalkan pendaftaran melalui website IEC. Pembatalan tidak dilakukan otomatis.';
                    opsiSummaryBox.classList.remove('d-none');
                } else {
                    opsiSummaryBox.textContent = 'Notifikasi di Dashboard Siswa akan memberitahukan bahwa jadwal awal (' + (activeCandidate.preferensi_jadwal || '-') + ') belum tersedia dan siswa dapat menunggu pembukaan kelas (belum perlu membayar DP).';
                    opsiSummaryBox.classList.remove('d-none');
                }
            }
        }

        function populateModal(cand) {
            activeCandidate = cand;
            showError('');
            showStep(1);

            formEl.setAttribute('action', cand.action_url || '#');
            namaEl.textContent = cand.nama || '-';
            waEl.textContent = cand.no_whatsapp || '-';
            const grpSuffix = (cand.jenjang_group && cand.jenjang_group !== cand.jenjang) ? (' (Kelompok ' + cand.jenjang_group + ')') : '';
            jenjangRiwayatEl.textContent = (cand.jenjang || '-') + grpSuffix + ' \u2022 ' + (cand.riwayat || '-');
            levelEl.textContent = cand.kategori_level || '-';
            jadwalEl.textContent = cand.preferensi_jadwal || '-';

            activeMatchingClasses = eligibleClasses.filter(function (k) {
                const jenjangOk = !cand.jenjang_group || (k.jenjang_group === cand.jenjang_group);
                const levelOk = !cand.level_id || (Number(k.level_id) === Number(cand.level_id));
                return jenjangOk && levelOk;
            });

            kelasListWrap.innerHTML = '';
            kelasSelect.innerHTML = '<option value="" disabled selected>Pilih kelompok kelas aktif</option>';

            if (activeMatchingClasses.length === 0) {
                kelasListWrap.innerHTML = '<div class="text-iec-muted">Belum ada jadwal alternatif yang tersedia untuk jenjang <strong>' + (cand.jenjang_group || cand.jenjang) + '</strong> dan level <strong>' + cand.kategori_level + '</strong>.</div>';
            } else {
                activeMatchingClasses.forEach(function (k) {
                    const isInit = Number(k.id) === Number(cand.matched_initial_kelas_id);
                    const row = document.createElement('div');
                    row.className = 'p-2 px-3 border rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 ' + (isInit ? 'bg-success-subtle border-success-subtle' : 'bg-light');
                    row.innerHTML =
                        '<div>' +
                            '<div class="fw-bold text-dark">' + k.group_name + (isInit ? ' <span class="badge bg-success ms-1">Jadwal Awal</span>' : '') + '</div>' +
                            '<div class="text-iec-muted" style="font-size: 0.74rem;">' + k.hari + ' &bull; ' + k.waktu + ' &bull; Guru: ' + k.nama_guru + '</div>' +
                        '</div>' +
                        '<div class="text-end" style="font-size: 0.74rem;">' +
                            '<span class="badge bg-white text-dark border">' + k.terisi + '/' + k.kuota + ' siswa</span> ' +
                            '<span class="badge bg-success-subtle text-success">Sisa ' + k.sisa + '</span>' +
                        '</div>';
                    kelasListWrap.appendChild(row);

                    const opt = document.createElement('option');
                    opt.value = String(k.id);
                    opt.textContent = k.group_name + ' — ' + k.jadwal_label + ' (' + k.terisi + '/' + k.kuota + ' siswa, sisa ' + k.sisa + ')';
                    if (isInit) opt.selected = true;
                    kelasSelect.appendChild(opt);
                });
            }

            const hasInitialMatch = Boolean(cand.matched_initial_kelas_id);
            if (hasInitialMatch) {
                kondisiBadge.className = 'badge bg-success-subtle text-success';
                kondisiBadge.textContent = 'Jadwal Awal Tersedia';
                kondisi1Box.classList.remove('d-none');
                kondisi2Box.classList.add('d-none');
                kelasSelect.value = String(cand.matched_initial_kelas_id);
            } else {
                kondisiBadge.className = 'badge bg-warning-subtle text-warning-emphasis';
                kondisiBadge.textContent = 'Jadwal Awal Belum Tersedia';
                kondisi1Box.classList.add('d-none');
                kondisi2Box.classList.remove('d-none');

                // Jangan menonaktifkan Opsi A secara otomatis; Owner tetap bebas memilih jenis penawaran
                choiceOpsiA.disabled = false;
                if (opsiARadioWrap) opsiARadioWrap.classList.remove('opacity-50');
                const hasAlt = activeMatchingClasses.length > 0;
                if (hasAlt) {
                    choiceOpsiA.checked = true;
                    kelasSelect.value = String(activeMatchingClasses[0].id);
                } else if (choiceOpsiB) {
                    choiceOpsiB.checked = true;
                }
            }

            syncSelectVisibility();
        }

        function openCandidateById(pendaftaranId) {
            const key = String(pendaftaranId || '');
            const cand = pendingCandidatesMap[key];
            if (cand) {
                populateModal(cand);
            }
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-open-penawaran-modal');
            if (!btn) return;
            openCandidateById(btn.getAttribute('data-pendaftaran-id'));
        });

        modalEl.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (trigger) {
                const pid = trigger.getAttribute('data-pendaftaran-id');
                if (pid) openCandidateById(pid);
            }
        });

        if (choiceOpsiA) choiceOpsiA.addEventListener('change', syncSelectVisibility);
        if (choiceOpsiB) choiceOpsiB.addEventListener('change', syncSelectVisibility);
        if (choiceOpsiC) choiceOpsiC.addEventListener('change', syncSelectVisibility);
        if (kelasSelect) kelasSelect.addEventListener('change', renderSelectedClassInfo);

        if (btnNext) {
            btnNext.addEventListener('click', function () {
                if (!activeCandidate) return;
                showError('');
                syncSelectVisibility();

                const mode = modeInput.value;
                const needsKelas = (mode === 'kirim_kelas' || mode === 'opsi_a');
                const selectedKelasId = kelasSelect.value || '';
                if (needsKelas && !selectedKelasId) {
                    showError('Silakan pilih kelompok kelas aktif terlebih dahulu.');
                    return;
                }

                kelasHidden.value = needsKelas ? selectedKelasId : '';
                btnNext.disabled = true;
                btnNext.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengirim...';
                formEl.submit();
            });
        }

        if (btnBack) {
            btnBack.addEventListener('click', function () {
                showStep(1);
            });
        }
    })();

    (function () {
        const canvas = document.getElementById('ownRegistrationChart');
        const periodSelect = document.getElementById('ownChartPeriod');
        const emptyEl = document.getElementById('ownChartEmpty');
        if (!canvas || typeof Chart === 'undefined') return;

        const ctx2d = canvas.getContext('2d');
        const datasetsByPeriod = {
            '7days': {
                labels: @json($chart7DaysLabels ?? []),
                values: @json($chart7DaysValues ?? [])
            },
            'monthly': {
                labels: @json($chartMonthlyLabels ?? []),
                values: @json($chartMonthlyValues ?? [])
            }
        };

        function makeGradient(topColor, bottomColor) {
            if (!ctx2d) return topColor;
            const grad = ctx2d.createLinearGradient(0, 0, 0, 230);
            grad.addColorStop(0, topColor);
            grad.addColorStop(1, bottomColor);
            return grad;
        }

        function buildColors(len) {
            const softGrad = makeGradient('#7AE2AE', '#67CE9B');
            const activeGrad = makeGradient('#129463', '#086442');
            return Array.from({ length: len }, (_, idx) => idx === len - 1 ? activeGrad : softGrad);
        }

        function syncEmptyState(vals) {
            const total = (vals || []).reduce((acc, v) => acc + Number(v || 0), 0);
            if (emptyEl) emptyEl.classList.toggle('d-none', total > 0);
            canvas.classList.toggle('d-none', total === 0);
        }

        const initial = datasetsByPeriod['7days'];
        syncEmptyState(initial.values);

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
                syncEmptyState(chosen.values);
                chart.data.labels = chosen.labels;
                chart.data.datasets[0].data = chosen.values;
                chart.data.datasets[0].backgroundColor = buildColors(chosen.values.length);
                chart.update();
            });
        }
    })();
</script>
@endpush
