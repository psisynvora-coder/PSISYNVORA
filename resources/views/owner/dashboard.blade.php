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
    }
</style>
@endpush

@section('content')
    <div class="own-wrap">
        <!-- 1. HEADER SAMBUTAN OWNER -->
        <section class="own-hero" aria-label="Sambutan Dashboard Owner">
            <div class="own-hero-text">
                <h1 class="own-hero-title">Dashboard Owner</h1>
                <p class="own-hero-greet">Selamat datang, {{ Auth::user()->name ?? 'Owner IEC' }}</p>
                <p class="own-hero-sub">
                    Monitoring operasional IEC, pemeriksaan ketersediaan kelas, penawaran penempatan, dan tindak lanjut perubahan jadwal siswa.
                </p>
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
                    <p class="own-card-sub">
                        Setiap pembayaran yang telah dicocokkan dan diverifikasi final oleh Admin otomatis tampil lengkap di sini beserta identitas siswa, nominal, bukti bayar, dan nama Admin verifikator. Owner tidak perlu menekan tombol persetujuan lagi.
                    </p>
                    <div class="d-inline-flex align-items-center gap-2 mt-2" style="font-size: 0.76rem; color: #085A34; font-weight: 600;">
                        <span style="width: 7px; height: 7px; border-radius: 50%; background: #097A4A; flex-shrink: 0;" aria-hidden="true"></span>
                        <span>Mode Pantau Otomatis &mdash; hanya informasi, tidak memerlukan persetujuan ulang</span>
                    </div>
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
                    <p class="own-card-sub">
                        Periksa kebutuhan calon siswa, buka kelompok kelas jika syarat terpenuhi (min. {{ $openingRules['min_siswa'] ?? 5 }} siswa DP terverifikasi, maks. {{ $openingRules['max_siswa'] ?? 13 }} siswa), kirim penawaran jadwal aktif, atau hubungi siswa melalui chat.
                    </p>
                </div>
                @if($menungguOwnerCount > 0)
                    <span class="own-pill-soft own-pill-soft--rose">{{ $menungguOwnerCount }} Perlu Tindakan</span>
                @endif
            </div>

            <div class="own-table-wrap">
                <table class="own-table">
                    <thead>
                        <tr>
                            <th>Identitas Siswa &amp; Jenjang</th>
                            <th>Riwayat &amp; Level Tujuan</th>
                            <th>Preferensi &amp; Ketersediaan</th>
                            <th style="min-width: 290px;">Tindakan Owner</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingOwnerCandidates as $p)
                            @php
                                $meta = $candidateMeta[$p->id] ?? [];
                                $isPriorCandidate = (bool) ($meta['is_prior'] ?? (str_contains(mb_strtolower((string) $p->riwayat_kursus), 'pernah') && !str_contains(mb_strtolower((string) $p->riwayat_kursus), 'belum')));
                                $resolvedLevelId = $meta['resolved_level_id'] ?? $p->level_id;
                                $resolvedLevelLabel = $meta['resolved_level_label'] ?? ($p->level ? trim($p->level->jenis_kelas . ' ' . $p->level->nama_level) : null);
                                $isAutoBeginnerWithClass = !$isPriorCandidate && $p->level_id !== null && $p->kelas_id !== null && $p->kelas !== null;
                                $availStatus = $meta['avail_status'] ?? 'Belum Dibuka';
                                $availTone = $meta['avail_tone'] ?? 'amber';
                                $availDetail = $meta['avail_detail'] ?? '';
                                $chatStat = $chatSummaryBySiswa[$p->siswa_id ?? 0] ?? ['total' => 0, 'unread' => 0];
                                $siswaNama = $p->siswa ? $p->siswa->nama : '-';
                                $siswaWa = $p->siswa ? $p->siswa->no_whatsapp : '-';
                                $siswaWaConsent = $p->siswa ? $p->siswa->hasActiveWhatsappConsent() : false;
                                $jadwalLabel = $p->jadwal ? $p->jadwal->deskripsi : '-';
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <span class="fw-bold text-dark">{{ $siswaNama }}</span>
                                        <span class="badge bg-light text-dark border" style="font-size: 0.72rem;">{{ $p->jenjang_pendidikan }}</span>
                                    </div>
                                    <div class="text-iec-muted mt-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-whatsapp me-1 text-success" aria-hidden="true"></i>{{ $siswaWa }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 0.78rem;" class="fw-semibold text-dark">
                                        {{ $isPriorCandidate ? 'Pernah Kursus' : 'Belum Pernah Kursus' }}
                                    </div>
                                    <div class="mt-1">
                                        @if($isPriorCandidate && !$resolvedLevelId)
                                            <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold" style="font-size: 0.72rem;">
                                                Wajib Tes Penempatan Offline
                                            </span>
                                        @elseif($resolvedLevelLabel)
                                            <span class="badge bg-success-subtle text-success fw-semibold" style="font-size: 0.72rem;">
                                                {{ !$isPriorCandidate ? 'Otomatis: ' : '' }}{{ $resolvedLevelLabel }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold" style="font-size: 0.81rem;">{{ $jadwalLabel }}</div>
                                    <div class="mt-1">
                                        @include('partials.status-badge', ['status' => $availStatus, 'tone' => $availTone, 'size' => 'sm'])
                                    </div>
                                    @if($availDetail !== '')
                                        <div class="text-iec-muted mt-1" style="font-size: 0.72rem;">{{ $availDetail }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="own-action-group">
                                        {{-- 1. Tombol Buka Kelompok Kelas (Selalu tersedia, membuka #modalBukaKelasBaru) --}}
                                        <button
                                            type="button"
                                            class="btn own-action-btn own-action-btn--open js-open-buka-kelas"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalBukaKelasBaru"
                                            data-siswa-nama="{{ $siswaNama }}"
                                            data-jenjang="{{ $p->jenjang_pendidikan }}"
                                            data-level-id="{{ $resolvedLevelId ?? '' }}"
                                            data-level-label="{{ $resolvedLevelLabel ?? 'Belum ditentukan (Tes Offline)' }}"
                                            data-jadwal-id="{{ $p->jadwal_id ?? '' }}"
                                            data-jadwal-label="{{ $jadwalLabel }}"
                                        >
                                            <i class="bi bi-plus-circle" aria-hidden="true"></i>
                                            <span>Buka Kelompok Kelas</span>
                                        </button>

                                        {{-- 2. Tombol Kirim Penawaran Jadwal (1 klik: simpan penawaran & kirim otomatis ke WA siswa) --}}
                                        <button
                                            type="button"
                                            class="btn own-action-btn own-action-btn--offer js-open-penawaran-modal"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalKirimPenawaranJadwal"
                                            data-pendaftaran-id="{{ $p->id }}"
                                            data-action-url="{{ route('owner.penawaran.kirim', $p->id) }}"
                                            data-siswa-nama="{{ $siswaNama }}"
                                            data-siswa-wa="{{ $siswaWa }}"
                                            data-jenjang="{{ $p->jenjang_pendidikan }}"
                                            data-level-id="{{ $resolvedLevelId ?? '' }}"
                                            data-level-label="{{ $resolvedLevelLabel ?? 'Belum ditentukan (Tes Offline)' }}"
                                            data-jadwal-label="{{ $jadwalLabel }}"
                                            data-is-prior="{{ $isPriorCandidate ? '1' : '0' }}"
                                            data-wa-consent="{{ $siswaWaConsent ? '1' : '0' }}"
                                        >
                                            <i class="bi bi-send" aria-hidden="true"></i>
                                            <span>Kirim Penawaran Jadwal</span>
                                        </button>
                                    </div>

                                    {{-- Tindakan kontekstual tambahan tanpa mengganti 3 tombol utama --}}
                                    @if($isPriorCandidate && !$resolvedLevelId)
                                        <div class="mt-2">
                                            <a href="{{ route('owner.tes-penempatan') }}" class="btn btn-sm btn-iec-outline rounded-pill px-3" style="font-size: 0.74rem;">
                                                <i class="bi bi-clipboard2-check me-1" aria-hidden="true"></i>Input Hasil Tes Penempatan
                                            </a>
                                        </div>
                                    @elseif($isAutoBeginnerWithClass)
                                        <form action="{{ route('owner.penempatan.tetapkan', $p->id) }}" method="POST" class="mt-2 m-0">
                                            @csrf
                                            <input type="hidden" name="kelas_id" value="{{ $p->kelas_id }}">
                                            <button type="submit" class="btn btn-sm btn-iec rounded-pill px-3" style="font-size: 0.74rem;">
                                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Konfirmasi Kelas
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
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
                                        <form action="{{ route('owner.penawaran.batalkan', $ao->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan penawaran kelas ini? Siswa tidak akan dapat membayar DP sebelum menerima penawaran baru.');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Batalkan Penawaran</button>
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
                <button type="button" class="own-btn-pill" data-bs-toggle="modal" data-bs-target="#modalBukaKelasBaru">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Buka Kelompok Baru</span>
                </button>
            </div>

            <div class="own-table-wrap">
                <table class="own-table">
                    <thead>
                        <tr>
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
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $k->level ? $k->level->jenis_kelas : '-' }}</td>
                                <td>{{ $k->level ? $k->level->nama_level : '-' }}</td>
                                <td>{{ $k->jadwal ? $k->jadwal->hari : '-' }}</td>
                                <td class="text-nowrap">{{ $k->jadwal ? substr((string) $k->jadwal->jam_mulai, 0, 5) . '–' . substr((string) $k->jadwal->jam_selesai, 0, 5) : '-' }}</td>
                                <td>{{ $k->nama_guru ?: '—' }}</td>
                                <td class="text-nowrap">{{ (int) $k->jumlah_siswa }} / {{ $kap }}</td>
                                <td class="fw-bold text-iec">{{ $sisa }}</td>
                                <td>@include('partials.status-badge', ['status' => 'Aktif', 'tone' => 'green', 'size' => 'sm'])</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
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
                        Pembukaan kelompok baru wajib memenuhi aturan Rule-Based IEC: minimum <strong>{{ $openingRules['min_siswa'] ?? 5 }} siswa</strong> dengan DP terverifikasi Admin, maksimum <strong>{{ $openingRules['max_siswa'] ?? 13 }} siswa</strong>, dan ujian kelas sebelumnya wajib berstatus <strong>Terlaksana</strong>.
                    </p>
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
                    <div id="bukaKelasEligibilityBox" class="alert alert-warning border-0 mb-3" style="border-radius: 10px; font-size: 0.82rem;">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <strong>Status Kelayakan Pembukaan</strong>
                            <span id="bukaKelasStatusBadge" class="badge bg-danger">Tidak Dapat Dibuka</span>
                        </div>
                        <div id="bukaKelasMetrics" class="mb-1">Jumlah siswa saat ini: 0 siswa &bull; Minimum: 5 siswa &bull; Kekurangan: 5 siswa</div>
                        <div id="bukaKelasReason">Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum 5 orang.</div>
                        <div id="bukaKelasEvalWrap" class="mt-2">
                            <a href="{{ route('owner.evaluasi') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3" style="font-size: 0.76rem;">
                                <i class="bi bi-clipboard2-data me-1" aria-hidden="true"></i>Buka Halaman Evaluasi Pembukaan Kelas
                            </a>
                        </div>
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

    <!-- Modal Kirim Penawaran Jadwal -->
    <div class="modal fade" id="modalKirimPenawaranJadwal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formKirimPenawaranJadwal" action="#" method="POST" class="modal-content" style="border-radius: 14px;">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec">
                        <i class="bi bi-send me-2" aria-hidden="true"></i>Kirim Penawaran Jadwal
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border mb-3" style="border-radius: 10px; font-size: 0.82rem;">
                        <div class="fw-bold text-dark" id="penawaranSiswaNama">-</div>
                        <div class="text-iec-muted mt-1" id="penawaranSiswaMeta">-</div>
                        <div class="text-iec-muted mt-1" style="font-size: 0.76rem;">
                            <i class="bi bi-whatsapp text-success me-1" aria-hidden="true"></i>WhatsApp Siswa: <strong id="penawaranSiswaWa">-</strong>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="penawaranKelasSelect" class="form-label iec-label">Pilih Kelompok Kelas Aktif (Sesuai Level &amp; Syarat)</label>
                        <select id="penawaranKelasSelect" name="kelas_id" class="form-select iec-select" required>
                            <option value="" disabled selected>Pilih kelompok kelas aktif</option>
                        </select>
                        <div id="penawaranEmptyHint" class="alert alert-warning border-0 mt-2 d-none" style="border-radius: 10px; font-size: 0.8rem;">
                            Belum ada kelompok kelas aktif (&lt; 13 siswa dan berjalan &lt; 2 bulan) yang sesuai untuk level siswa ini.
                            <div class="mt-2">
                                <a href="{{ route('owner.evaluasi') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3" style="font-size: 0.75rem;">
                                    Cek Evaluasi Pembukaan Kelas
                                </a>
                            </div>
                        </div>
                    </div>
                    <div id="penawaranWaInfo" class="text-iec-muted" style="font-size: 0.78rem;">
                        Penawaran disimpan terlebih dahulu di sistem lalu otomatis dikirim ke WhatsApp siswa via Fonnte. Siswa akan memilih Opsi A, B, atau C sebelum ditempatkan.
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitPenawaranJadwal" class="btn btn-iec">
                        <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Penawaran
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
@php
    $eligibleClassesPayload = $eligibleKelasList->map(function ($k) {
        $kap = min((int) ($k->kuota ?? 13), 13);
        $sisa = max(0, $kap - (int) $k->jumlah_siswa);
        return [
            'id' => (int) $k->id,
            'level_id' => (int) $k->level_id,
            'level_label' => $k->level ? trim($k->level->jenis_kelas . ' ' . $k->level->nama_level) : ('Kelas #' . $k->id),
            'jadwal_label' => $k->jadwal ? $k->jadwal->deskripsi : '-',
            'nama_guru' => $k->nama_guru ?: 'Belum ditetapkan',
            'sisa' => $sisa,
            'terisi' => (int) $k->jumlah_siswa,
            'kuota' => $kap,
        ];
    })->values();
@endphp
<script>
    (function () {
        const eligibilityMap = @json($openingEligibilityMap ?? []);
        const eligibleClassesData = @json($eligibleClassesPayload);
        const fonnteConfigured = @json((bool) ($fonnteConfigured ?? false));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // 1. MODAL BUKA KELOMPOK KELAS (#modalBukaKelasBaru) + AUTO-PREFILL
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

            const key = String(levelSel.value || '') + ':' + String(jadwalSel.value || '');
            const info = eligibilityMap[key] || {
                jumlah_calon_siswa: 0,
                min_siswa: 5,
                max_siswa: 13,
                kekurangan_siswa: 5,
                memenuhi_batas_minimum: false,
                melebihi_kuota_maksimal: false,
                status_pembukaan: 'Tidak Dapat Dibuka',
                is_layak: false,
                alasan: 'Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum 5 orang.'
            };

            const jumlah = Number(info.jumlah_calon_siswa || 0);
            const minReq = Number(info.min_siswa || 5);
            const maxReq = Number(info.max_siswa || 13);
            const kurang = Math.max(0, Number(info.kekurangan_siswa !== undefined ? info.kekurangan_siswa : (minReq - jumlah)));

            if (badgeEl) {
                badgeEl.textContent = info.status_pembukaan || (info.is_layak ? 'Layak Dibuka' : 'Tidak Dapat Dibuka');
                badgeEl.className = 'badge ' + (info.is_layak
                    ? 'bg-success'
                    : ((jumlah < minReq || jumlah > maxReq) ? 'bg-danger' : 'bg-warning text-dark'));
            }

            if (metricsEl) {
                let text = 'Jumlah siswa DP terverifikasi: ' + jumlah + ' siswa \u2022 Minimum: ' + minReq + ' siswa \u2022 Maksimum: ' + maxReq + ' siswa';
                if (kurang > 0) {
                    text += ' \u2022 Kekurangan: ' + kurang + ' siswa';
                } else if (jumlah > maxReq) {
                    text += ' \u2022 Melebihi kuota maksimal (' + maxReq + ' siswa)';
                } else {
                    text += ' \u2022 Memenuhi batas minimum';
                }
                metricsEl.textContent = text;
            }

            if (reasonEl) {
                reasonEl.textContent = info.alasan || (jumlah < minReq
                    ? 'Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum ' + minReq + ' orang.'
                    : '');
            }

            if (evalWrapEl) {
                evalWrapEl.classList.toggle('d-none', Boolean(info.is_layak));
            }

            boxEl.className = 'alert border-0 mb-3 ' + (info.is_layak
                ? 'alert-success'
                : ((jumlah < minReq || jumlah > maxReq) ? 'alert-danger' : 'alert-warning'));

            submitBtn.disabled = !Boolean(info.is_layak);
            submitBtn.textContent = info.is_layak
                ? 'Buka Kelompok Baru'
                : (jumlah < minReq ? 'Tidak Dapat Dibuka' : 'Buka Kelompok Baru');
        }

        if (levelSel && jadwalSel) {
            levelSel.addEventListener('change', refreshBukaKelasState);
            jadwalSel.addEventListener('change', refreshBukaKelasState);
            refreshBukaKelasState();
        }

        const modalBukaEl = document.getElementById('modalBukaKelasBaru');
        if (modalBukaEl) {
            modalBukaEl.addEventListener('show.bs.modal', function (event) {
                const trigger = event.relatedTarget;
                if (trigger && trigger.classList.contains('js-open-buka-kelas')) {
                    const sNama = trigger.getAttribute('data-siswa-nama') || '';
                    const jenjang = trigger.getAttribute('data-jenjang') || '';
                    const lvlId = trigger.getAttribute('data-level-id') || '';
                    const lvlLabel = trigger.getAttribute('data-level-label') || '';
                    const jdwId = trigger.getAttribute('data-jadwal-id') || '';
                    const jdwLabel = trigger.getAttribute('data-jadwal-label') || '';

                    if (lvlId && levelSel && levelSel.querySelector('option[value="' + lvlId + '"]')) {
                        levelSel.value = lvlId;
                    }
                    if (jdwId && jadwalSel && jadwalSel.querySelector('option[value="' + jdwId + '"]')) {
                        jadwalSel.value = jdwId;
                    }
                    if (contextBoxEl && contextTextEl) {
                        contextTextEl.textContent = sNama + ' (' + jenjang + ') \u2022 Target: ' + lvlLabel + ' \u2022 Preferensi: ' + jdwLabel;
                        contextBoxEl.classList.remove('d-none');
                    }
                } else if (contextBoxEl) {
                    contextBoxEl.classList.add('d-none');
                }
                refreshBukaKelasState();
            });
        }

        // 2. MODAL KIRIM PENAWARAN JADWAL (#modalKirimPenawaranJadwal)
        const modalPenawaranEl = document.getElementById('modalKirimPenawaranJadwal');
        const formPenawaran = document.getElementById('formKirimPenawaranJadwal');
        const penawaranSelect = document.getElementById('penawaranKelasSelect');
        const penawaranEmptyHint = document.getElementById('penawaranEmptyHint');
        const penawaranSiswaNama = document.getElementById('penawaranSiswaNama');
        const penawaranSiswaMeta = document.getElementById('penawaranSiswaMeta');
        const penawaranSiswaWa = document.getElementById('penawaranSiswaWa');
        const penawaranWaInfo = document.getElementById('penawaranWaInfo');
        const btnSubmitPenawaran = document.getElementById('btnSubmitPenawaranJadwal');

        if (modalPenawaranEl && formPenawaran && penawaranSelect) {
            modalPenawaranEl.addEventListener('show.bs.modal', function (event) {
                const trigger = event.relatedTarget;
                if (!trigger) return;

                const actionUrl = trigger.getAttribute('data-action-url') || '#';
                const siswaNama = trigger.getAttribute('data-siswa-nama') || '-';
                const siswaWa = trigger.getAttribute('data-siswa-wa') || '-';
                const jenjang = trigger.getAttribute('data-jenjang') || '-';
                const levelId = trigger.getAttribute('data-level-id') || '';
                const levelLabel = trigger.getAttribute('data-level-label') || '-';
                const jadwalLabel = trigger.getAttribute('data-jadwal-label') || '-';
                const waConsent = trigger.getAttribute('data-wa-consent') === '1';

                formPenawaran.setAttribute('action', actionUrl);
                if (penawaranSiswaNama) penawaranSiswaNama.textContent = siswaNama + ' (' + jenjang + ')';
                if (penawaranSiswaMeta) penawaranSiswaMeta.textContent = 'Target: ' + levelLabel + ' \u2022 Preferensi: ' + jadwalLabel;
                if (penawaranSiswaWa) penawaranSiswaWa.textContent = siswaWa;

                const filtered = levelId
                    ? eligibleClassesData.filter(function (c) { return String(c.level_id) === String(levelId); })
                    : eligibleClassesData;

                penawaranSelect.innerHTML = '<option value="" disabled selected>Pilih kelompok kelas aktif</option>';
                filtered.forEach(function (c) {
                    const opt = document.createElement('option');
                    opt.value = String(c.id);
                    opt.textContent = c.level_label + ' \u2014 ' + c.jadwal_label + ' (Sisa ' + c.sisa + ' slot, Guru: ' + c.nama_guru + ')';
                    penawaranSelect.appendChild(opt);
                });

                const hasOptions = filtered.length > 0;
                penawaranSelect.disabled = !hasOptions;
                if (btnSubmitPenawaran) btnSubmitPenawaran.disabled = !hasOptions;
                if (penawaranEmptyHint) penawaranEmptyHint.classList.toggle('d-none', hasOptions);

                if (penawaranWaInfo) {
                    if (waConsent && fonnteConfigured) {
                        penawaranWaInfo.textContent = 'Penawaran akan disimpan di sistem terlebih dahulu, lalu pemberitahuan WhatsApp dikirim via Fonnte (izin WhatsApp siswa aktif).';
                    } else if (!waConsent) {
                        penawaranWaInfo.textContent = 'Penawaran akan disimpan di portal siswa. Notifikasi WhatsApp tidak dikirim karena izin WhatsApp siswa belum aktif.';
                    } else {
                        penawaranWaInfo.textContent = 'Penawaran akan disimpan di portal siswa. Integrasi Fonnte belum aktif sehingga notifikasi WhatsApp tidak diklaim terkirim.';
                    }
                }
            });
        }

        // 3. MODAL CHAT SISWA (#modalChatSiswa)
        const modalChatEl = document.getElementById('modalChatSiswa');
        const chatNamaEl = document.getElementById('chatModalSiswaNama');
        const chatWaEl = document.getElementById('chatModalSiswaWa');
        const chatConsentBadge = document.getElementById('chatModalWaConsentBadge');
        const chatHistoryEl = document.getElementById('chatModalHistory');
        const chatFeedbackEl = document.getElementById('chatModalFeedback');
        const formChat = document.getElementById('formChatSiswa');
        const chatPendaftaranInput = document.getElementById('chatModalPendaftaranId');
        const chatPesanInput = document.getElementById('chatModalPesan');
        const chatTopikInput = document.getElementById('chatModalTopik');
        const chatKirimWaInput = document.getElementById('chatModalKirimWa');
        const btnSubmitChat = document.getElementById('btnSubmitChatSiswa');
        const btnApplyChatTemplate = document.getElementById('btnApplyChatTemplate');
        let currentChatSendUrl = '#';
        let currentChatContext = { nama: '-', level: 'kelas tujuan Anda', jadwal: '-', availStatus: 'Belum Dibuka' };
        let lastAppliedTemplate = '';

        function buildChatTemplate(topik) {
            const nama = currentChatContext.nama || 'Calon Siswa';
            const level = currentChatContext.level || 'kelas tujuan Anda';
            const jadwal = currentChatContext.jadwal || 'jadwal pilihan Anda';
            const status = currentChatContext.availStatus || 'Belum Dibuka';

            switch (topik) {
                case 'Ketersediaan Jadwal':
                    return 'Halo ' + nama + ', terkait pilihan jadwal Anda (' + jadwal + ') untuk ' + level + ', status kelompok saat ini: ' + status + '. Mohon konfirmasi apakah Anda ingin menunggu jadwal tersebut atau bersedia memilih jadwal aktif lainnya.';
                case 'Jadwal Alternatif':
                    return 'Halo ' + nama + ', karena jadwal pilihan awal Anda (' + jadwal + ') untuk ' + level + ' belum tersedia, kami dapat menawarkan jadwal alternatif pada kelompok kelas aktif yang sesuai. Silakan buka menu Penawaran Jadwal di portal siswa IEC untuk memilih Opsi A, B, atau C.';
                case 'Konfirmasi Keikutsertaan':
                    return 'Halo ' + nama + ', mohon konfirmasi keikutsertaan Anda untuk kelompok ' + level + ' (jadwal ' + jadwal + ') melalui portal siswa IEC agar proses pembayaran DP dan penempatan kelas dapat segera dilanjutkan. Terima kasih.';
                case 'Pendaftaran':
                default:
                    return 'Halo ' + nama + ', terima kasih telah mendaftar di International English Course (IEC) untuk ' + level + '. Data pendaftaran Anda telah kami terima dan sedang kami evaluasi. Silakan balas pesan ini jika ada pertanyaan.';
            }
        }

        function applyChatTemplate(force) {
            if (!chatPesanInput || !chatTopikInput) return;
            const currentVal = chatPesanInput.value.trim();
            if (force || currentVal === '' || currentVal === lastAppliedTemplate.trim()) {
                const tpl = buildChatTemplate(chatTopikInput.value);
                chatPesanInput.value = tpl;
                lastAppliedTemplate = tpl;
            }
        }

        if (chatTopikInput) {
            chatTopikInput.addEventListener('change', function () {
                applyChatTemplate(false);
            });
        }
        if (btnApplyChatTemplate) {
            btnApplyChatTemplate.addEventListener('click', function () {
                applyChatTemplate(true);
            });
        }

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderWaStatusBadge(msg) {
            if (!msg.kirim_whatsapp && msg.wa_status === 'Tidak Dikirim') {
                return '<span class="badge bg-light text-dark border" style="font-size: 0.68rem;">Chat Internal</span>';
            }
            if (msg.wa_status === 'Terkirim') {
                return '<span class="badge bg-success-subtle text-success" style="font-size: 0.68rem;">WA: Terkirim</span>';
            }
            if (msg.wa_status === 'Dilewati') {
                return '<span class="badge bg-warning-subtle text-warning-emphasis" style="font-size: 0.68rem;" title="' + escapeHtml(msg.wa_error || '') + '">WA: Dilewati</span>';
            }
            return '<span class="badge bg-danger-subtle text-danger" style="font-size: 0.68rem;" title="' + escapeHtml(msg.wa_error || '') + '">WA: Gagal</span>';
        }

        function renderChatMessages(messages) {
            if (!chatHistoryEl) return;
            if (!messages || messages.length === 0) {
                chatHistoryEl.innerHTML = '<div class="text-center text-iec-muted py-4 small">Belum ada riwayat percakapan dengan siswa ini.</div>';
                return;
            }
            chatHistoryEl.innerHTML = messages.map(function (m) {
                const isOwner = m.pengirim_role === 'Owner';
                const errHtml = (m.wa_status === 'Gagal' || m.wa_status === 'Dilewati') && m.wa_error
                    ? '<div class="mt-1" style="font-size: 0.7rem; opacity: 0.9;">' + escapeHtml(m.wa_error) + '</div>'
                    : '';
                return '<div class="own-chat-bubble ' + (isOwner ? 'own-chat-bubble--owner' : 'own-chat-bubble--siswa') + '">'
                    + '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1" style="font-size: 0.72rem; opacity: 0.9;">'
                    + '<strong>' + escapeHtml(isOwner ? 'Owner IEC' : m.pengirim_nama) + '</strong>'
                    + '<span class="badge ' + (isOwner ? 'bg-light text-dark' : 'bg-success-subtle text-success') + '" style="font-size: 0.67rem;">' + escapeHtml(m.topik) + '</span>'
                    + '</div>'
                    + '<div style="white-space: pre-line;">' + escapeHtml(m.pesan) + '</div>'
                    + '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2" style="font-size: 0.7rem; opacity: 0.85;">'
                    + '<span>' + escapeHtml(m.waktu) + '</span>'
                    + (isOwner ? renderWaStatusBadge(m) : '')
                    + '</div>'
                    + errHtml
                    + '</div>';
            }).join('');
            chatHistoryEl.scrollTop = chatHistoryEl.scrollHeight;
        }

        function showChatFeedback(message, isError) {
            if (!chatFeedbackEl) return;
            chatFeedbackEl.textContent = message;
            chatFeedbackEl.className = 'alert border-0 py-2 px-3 mb-3 ' + (isError ? 'alert-warning' : 'alert-success');
            chatFeedbackEl.classList.remove('d-none');
        }

        if (modalChatEl && formChat) {
            modalChatEl.addEventListener('show.bs.modal', function (event) {
                const trigger = event.relatedTarget;
                if (!trigger) return;

                const chatUrl = trigger.getAttribute('data-chat-url') || '';
                currentChatSendUrl = trigger.getAttribute('data-send-url') || '#';
                const siswaNama = trigger.getAttribute('data-siswa-nama') || '-';
                const siswaWa = trigger.getAttribute('data-siswa-wa') || '-';
                const pendaftaranId = trigger.getAttribute('data-pendaftaran-id') || '';
                const waConsent = trigger.getAttribute('data-wa-consent') === '1';

                currentChatContext = {
                    nama: siswaNama,
                    level: trigger.getAttribute('data-level-label') || 'kelas tujuan Anda',
                    jadwal: trigger.getAttribute('data-jadwal-label') || '-',
                    availStatus: trigger.getAttribute('data-avail-status') || 'Belum Dibuka'
                };

                formChat.setAttribute('action', currentChatSendUrl);
                if (chatNamaEl) chatNamaEl.textContent = siswaNama;
                if (chatWaEl) chatWaEl.textContent = siswaWa;
                if (chatPendaftaranInput) chatPendaftaranInput.value = pendaftaranId;
                if (chatTopikInput) chatTopikInput.value = 'Pendaftaran';
                if (chatPesanInput) chatPesanInput.value = '';
                lastAppliedTemplate = '';
                applyChatTemplate(true);
                if (chatKirimWaInput) chatKirimWaInput.checked = Boolean(fonnteConfigured && waConsent);
                if (chatFeedbackEl) chatFeedbackEl.classList.add('d-none');

                if (chatConsentBadge) {
                    chatConsentBadge.textContent = waConsent ? 'Izin WA: Aktif' : 'Izin WA: Belum Aktif';
                    chatConsentBadge.className = 'badge ms-2 ' + (waConsent ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary');
                }

                if (chatHistoryEl) {
                    chatHistoryEl.innerHTML = '<div class="text-center text-iec-muted py-4 small">Memuat riwayat percakapan...</div>';
                }

                if (chatUrl) {
                    fetch(chatUrl, { headers: { 'Accept': 'application/json' } })
                        .then(function (res) { return res.json(); })
                        .then(function (data) { renderChatMessages(data.messages || []); })
                        .catch(function () {
                            if (chatHistoryEl) {
                                chatHistoryEl.innerHTML = '<div class="text-center text-danger py-3 small">Gagal memuat riwayat percakapan.</div>';
                            }
                        });
                }
            });

            formChat.addEventListener('submit', function (e) {
                e.preventDefault();
                const pesan = (chatPesanInput ? chatPesanInput.value.trim() : '');
                if (!pesan || !currentChatSendUrl || currentChatSendUrl === '#') return;

                if (btnSubmitChat) btnSubmitChat.disabled = true;

                const payload = new FormData(formChat);
                fetch(currentChatSendUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: payload
                })
                    .then(function (res) { return res.json().then(function (body) { return { ok: res.ok, body: body }; }); })
                    .then(function (result) {
                        if (!result.ok) {
                            showChatFeedback(result.body.message || 'Gagal mengirim pesan.', true);
                            return;
                        }
                        if (chatPesanInput) chatPesanInput.value = '';
                        const waFailed = result.body.chat && (result.body.chat.wa_status === 'Gagal' || result.body.chat.wa_status === 'Dilewati');
                        showChatFeedback(result.body.message || 'Pesan terkirim.', waFailed);

                        // Reload full conversation to stay accurately synced
                        const loadUrl = currentChatSendUrl;
                        fetch(loadUrl, { headers: { 'Accept': 'application/json' } })
                            .then(function (res) { return res.json(); })
                            .then(function (data) { renderChatMessages(data.messages || []); });
                    })
                    .catch(function () {
                        showChatFeedback('Terjadi kesalahan jaringan saat mengirim pesan.', true);
                    })
                    .finally(function () {
                        if (btnSubmitChat) btnSubmitChat.disabled = false;
                    });
            });
        }
    })();
</script>
@endpush
