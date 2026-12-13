@extends('layouts.dashboard')

@section('title', 'Verifikasi Pembayaran — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@push('styles')
<style>
    .vp-wrap {
        width: 100%;
        max-width: 100%;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 1.1rem;
    }

    /* 1. Header Banner Hijau IEC */
    .vp-banner {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background: linear-gradient(115deg, #06523A 0%, #097A4A 62%, #10965E 100%);
        color: #FFFFFF;
        padding: 1.35rem 1.7rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        box-shadow: 0 6px 18px rgba(6, 82, 58, 0.14);
    }

    .vp-banner-left {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
    }

    .vp-banner-icon {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.28);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        flex-shrink: 0;
    }

    .vp-banner-title {
        font-size: clamp(1.3rem, 1.5vw + 0.85rem, 1.65rem);
        font-weight: 800;
        color: #FFFFFF;
        letter-spacing: -0.02em;
        line-height: 1.2;
        margin: 0 0 0.28rem 0;
    }

    .vp-banner-sub {
        font-size: 0.87rem;
        color: rgba(236, 253, 245, 0.93);
        margin: 0;
        line-height: 1.45;
        max-width: 680px;
    }

    .vp-banner-art {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        width: 300px;
        max-width: 36%;
        margin: -1.35rem -1.7rem -1.35rem 0;
        align-self: stretch;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        pointer-events: none;
    }

    .vp-banner-art svg {
        width: 100%;
        height: 100%;
        min-height: 104px;
        display: block;
    }

    /* 2. Empat Kartu Statistik Pastel */
    .vp-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.9rem;
    }

    .vp-stat-card {
        border-radius: 16px;
        padding: 1.05rem 1.2rem;
        display: flex;
        align-items: center;
        gap: 0.9rem;
        border: 1px solid transparent;
        text-decoration: none;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        min-width: 0;
    }

    .vp-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(19, 42, 31, 0.06);
    }

    .vp-stat-card--yellow { background: #FFF8E5; border-color: #F4E2B6; }
    .vp-stat-card--blue   { background: #ECF4FE; border-color: #D2E3FA; }
    .vp-stat-card--red    { background: #FEEFEF; border-color: #F6CDCD; }
    .vp-stat-card--green  { background: #EAF8EF; border-color: #CEEBD8; }

    .vp-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
        background: rgba(255, 255, 255, 0.85);
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }

    .vp-stat-card--yellow .vp-stat-icon { color: #B45309; }
    .vp-stat-card--blue .vp-stat-icon   { color: #1D4ED8; }
    .vp-stat-card--red .vp-stat-icon    { color: #DC2626; }
    .vp-stat-card--green .vp-stat-icon  { color: #097A4A; }

    .vp-stat-label {
        font-size: 0.8rem;
        font-weight: 700;
        color: #364B41;
        line-height: 1.28;
        margin-bottom: 0.18rem;
    }

    .vp-stat-num {
        font-size: 1.6rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.1;
    }

    /* Info Batas Akses Mutasi */
    .vp-access-note {
        background: #F4FBF7;
        border: 1px solid #D3EAE0;
        border-left: 4px solid #097A4A;
        border-radius: 12px;
        padding: 0.65rem 1rem;
        display: flex;
        align-items: center;
        gap: 0.65rem;
        font-size: 0.82rem;
        color: #1F3D2E;
    }

    .vp-access-note i {
        color: #097A4A;
        font-size: 1rem;
        flex-shrink: 0;
    }

    /* 3. Bar Pencarian & Filter Ringkas (Tidak Terlalu Banyak Dropdown) */
    .vp-filter-bar {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 14px;
        padding: 0.85rem 1rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem;
        box-shadow: 0 2px 8px rgba(19, 42, 31, 0.02);
    }

    .vp-search {
        flex: 1.6 1 260px;
        position: relative;
        min-width: 0;
    }

    .vp-search input {
        padding-left: 2.3rem;
        min-height: 41px;
        font-size: 0.86rem;
        border-radius: 10px;
    }

    .vp-search-icon {
        position: absolute;
        left: 0.8rem;
        top: 50%;
        transform: translateY(-50%);
        color: #64748B;
        pointer-events: none;
        display: inline-flex;
    }

    .vp-select {
        flex: 1 1 210px;
        min-height: 41px;
        font-size: 0.85rem;
        border-radius: 10px;
    }

    .vp-filter-btns {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        flex-shrink: 0;
    }

    .vp-btn-apply {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 41px;
        padding: 0.45rem 1.15rem;
        border-radius: 10px;
        background: #097A4A;
        border: 1px solid #097A4A;
        color: #FFFFFF;
        font-size: 0.86rem;
        font-weight: 700;
        transition: background 0.15s ease;
    }

    .vp-btn-apply:hover {
        background: #065E39;
        border-color: #065E39;
        color: #FFFFFF;
    }

    .vp-btn-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 41px;
        padding: 0.45rem 1rem;
        border-radius: 10px;
        background: #FFFFFF;
        border: 1px solid #CFDAD3;
        color: #334155;
        font-size: 0.86rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .vp-btn-reset:hover {
        background: #F4FAF6;
        border-color: #097A4A;
        color: #097A4A;
    }

    /* 4. Kartu & Tabel Pembayaran Modern (Header Emerald Solid) */
    .vp-table-card {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 16px;
        padding: 1.1rem 1.2rem 1.2rem;
        box-shadow: 0 4px 14px rgba(19, 42, 31, 0.03);
    }

    .vp-table-header {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.85rem;
    }

    .vp-table-title {
        font-size: 1.02rem;
        font-weight: 800;
        color: #132A1F;
        margin: 0;
    }

    .vp-table-sub {
        font-size: 0.8rem;
        color: #64748B;
    }

    .vp-table-wrap {
        border-radius: 12px;
        overflow-x: auto;
        border: 1px solid #E4EDE8;
    }

    .vp-table {
        width: 100%;
        font-size: 0.85rem;
        min-width: 1040px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .vp-table thead th {
        background: #0B5D3B !important;
        color: #FFFFFF !important;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.01em;
        white-space: nowrap;
        padding: 12px 12px;
        border: none !important;
    }

    .vp-table tbody tr {
        transition: background 0.12s ease;
    }

    .vp-table tbody tr:hover {
        background: #F8FCFA;
    }

    .vp-table tbody td {
        padding: 11px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #EDF3EF;
    }

    .vp-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Badge Jalur Antrean (Siswa Baru vs Pernah Kursus) */
    .vp-jalur-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 0.24rem 0.62rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .vp-jalur-badge--baru {
        background: #E0F2FE;
        color: #0369A1;
        border: 1px solid #BAE6FD;
    }

    .vp-jalur-badge--pernah {
        background: #DCFCE7;
        color: #15803D;
        border: 1px solid #BBF7D0;
    }

    /* Chip Jenis & Metode */
    .vp-method-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.22rem 0.58rem;
        border-radius: 7px;
        font-size: 0.76rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .vp-method-chip--qris {
        background: #F3E8FF;
        color: #7E22CE;
    }

    .vp-method-chip--tunai {
        background: #DCFCE7;
        color: #15803D;
    }

    .vp-btn-proof {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.3rem 0.68rem;
        border-radius: 8px;
        background: #F8FAFC;
        border: 1px solid #D3E2DA;
        color: #1E293B;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .vp-btn-proof:hover {
        background: #EFF9F3;
        border-color: #097A4A;
        color: #097A4A;
    }

    .vp-btn-periksa {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 0.36rem 0.85rem;
        border-radius: 8px;
        background: #097A4A;
        border: 1px solid #097A4A;
        color: #FFFFFF;
        font-size: 0.78rem;
        font-weight: 700;
        white-space: nowrap;
        transition: background 0.15s ease;
    }

    .vp-btn-periksa:hover {
        background: #065E39;
        color: #FFFFFF;
    }

    .vp-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 0.36rem 0.8rem;
        border-radius: 8px;
        background: #FFFFFF;
        border: 1px solid #D3E2DA;
        color: #334155;
        font-size: 0.78rem;
        font-weight: 600;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .vp-btn-secondary:hover {
        background: #F4FAF6;
        border-color: #097A4A;
        color: #097A4A;
    }

    /* Responsive Breakpoints */
    @media (max-width: 1199.98px) {
        .vp-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .vp-banner {
            padding: 1.1rem 1.15rem;
        }

        .vp-banner-art {
            display: none;
        }

        .vp-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.65rem;
        }

        .vp-stat-card {
            padding: 0.9rem 0.85rem;
            gap: 0.65rem;
        }

        .vp-stat-icon {
            width: 38px;
            height: 38px;
            font-size: 1.1rem;
        }

        .vp-stat-num {
            font-size: 1.35rem;
        }

        .vp-filter-bar {
            flex-direction: column;
            align-items: stretch;
        }

        .vp-search,
        .vp-select {
            flex: 1 1 auto;
            width: 100%;
        }

        .vp-filter-btns {
            width: 100%;
        }

        .vp-btn-apply,
        .vp-btn-reset {
            flex: 1 1 0;
        }
    }

    @media (max-width: 575.98px) {
        .vp-stats-grid {
            grid-template-columns: 1fr;
        }

        #adminPeriksaModal .modal-footer > .btn,
        #adminCatatTunaiModal .modal-footer > .btn {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
    <div class="vp-wrap">
        <!-- 1. HEADER HALAMAN -->
        <section class="vp-banner" aria-label="Header Verifikasi Pembayaran">
            <div class="vp-banner-left">
                <div class="vp-banner-icon" aria-hidden="true"><i class="bi bi-file-earmark-check"></i></div>
                <div class="min-w-0">
                    <h1 class="vp-banner-title">Verifikasi Pembayaran</h1>
                    <p class="vp-banner-sub">Cocokkan bukti transfer/QRIS siswa dengan mutasi pembayaran masuk, lalu konfirmasi kelayakan pembayaran untuk masuk ke antrean Waiting List.</p>
                </div>
            </div>
            <div class="vp-banner-art" aria-hidden="true">
                <svg viewBox="0 0 320 110" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <path d="M10 110C70 82 142 78 214 94C262 104 294 88 320 74V110H10Z" fill="#0A5C3B" opacity="0.6"/>
                    <path d="M222 110V32L229 16L234 4L239 16L246 32V110H222Z" fill="#D1FAE5" opacity="0.85"/>
                    <circle cx="234" cy="48" r="6" fill="#FEF3C7"/>
                    <g transform="translate(148, 66)">
                        <rect x="0" y="6" width="52" height="30" rx="6" fill="#DC2626"/>
                        <rect x="5" y="10" width="11" height="8" rx="2" fill="#FEE2E2"/>
                        <rect x="19" y="10" width="11" height="8" rx="2" fill="#FEE2E2"/>
                        <rect x="33" y="10" width="13" height="8" rx="2" fill="#FEE2E2"/>
                        <circle cx="12" cy="37" r="4.5" fill="#1E293B"/>
                        <circle cx="40" cy="37" r="4.5" fill="#1E293B"/>
                    </g>
                    <line x1="268" y1="92" x2="276" y2="26" stroke="#E2E8F0" stroke-width="2.2" stroke-linecap="round"/>
                    <g transform="translate(276, 28) rotate(8)">
                        <rect x="0" y="0" width="38" height="24" rx="2.5" fill="#1E3A8A"/>
                        <path d="M0 0L38 24M38 0L0 24" stroke="#FFFFFF" stroke-width="4"/>
                        <path d="M0 0L38 24M38 0L0 24" stroke="#DC2626" stroke-width="1.6"/>
                        <path d="M19 0V24M0 12H38" stroke="#FFFFFF" stroke-width="6.5"/>
                        <path d="M19 0V24M0 12H38" stroke="#DC2626" stroke-width="3.2"/>
                    </g>
                </svg>
            </div>
        </section>

        @include('partials.flash-alerts')

        <!-- 2. EMPAT KARTU STATISTIK -->
        <section class="vp-stats-grid" aria-label="Ringkasan Status Pembayaran">
            <a href="{{ route('admin.verifikasi-pembayaran', ['status' => 'Menunggu Pemeriksaan Admin']) }}" class="vp-stat-card vp-stat-card--yellow">
                <div class="vp-stat-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></div>
                <div class="min-w-0">
                    <div class="vp-stat-label">Menunggu Pemeriksaan Admin</div>
                    <div class="vp-stat-num">{{ $statMenungguAdmin }}</div>
                </div>
            </a>

            <a href="{{ route('admin.verifikasi-pembayaran', ['status' => 'Menunggu Konfirmasi Owner']) }}" class="vp-stat-card vp-stat-card--blue">
                <div class="vp-stat-icon" aria-hidden="true"><i class="bi bi-clock-history"></i></div>
                <div class="min-w-0">
                    <div class="vp-stat-label">Transaksi Lama (Perlu Cek Ulang)</div>
                    <div class="vp-stat-num">{{ $statMenungguOwner }}</div>
                </div>
            </a>

            <a href="{{ route('admin.verifikasi-pembayaran', ['status' => 'Perlu Perbaikan']) }}" class="vp-stat-card vp-stat-card--red">
                <div class="vp-stat-icon" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></div>
                <div class="min-w-0">
                    <div class="vp-stat-label">Perlu Perbaikan</div>
                    <div class="vp-stat-num">{{ $statPerluPerbaikan }}</div>
                </div>
            </a>

            <a href="{{ route('admin.verifikasi-pembayaran', ['status' => 'Terverifikasi']) }}" class="vp-stat-card vp-stat-card--green">
                <div class="vp-stat-icon" aria-hidden="true"><i class="bi bi-check-circle"></i></div>
                <div class="min-w-0">
                    <div class="vp-stat-label">Sudah Terverifikasi</div>
                    <div class="vp-stat-num">{{ $statTerverifikasi }}</div>
                </div>
            </a>
        </section>

        <!-- CATATAN BATAS AKSES MUTASI ADMIN -->
        <div class="vp-access-note" role="note">
            <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
            <div>
                <strong>Akses Mutasi Terbatas:</strong> Admin hanya memeriksa kecocokan bukti bayar dengan mutasi pembayaran masuk (tanpa akses ke saldo maupun laporan keuangan penuh Owner).
            </div>
        </div>

        <!-- 3. BAR PENCARIAN & FILTER RINGKAS (2 DROPDOWN UTAMA) -->
        <form method="GET" action="{{ route('admin.verifikasi-pembayaran') }}" class="vp-filter-bar" role="search">
            <div class="vp-search">
                <span class="vp-search-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </span>
                <input type="text" name="q" value="{{ $search }}" class="form-control iec-input" placeholder="Cari nama siswa atau nomor WhatsApp..." aria-label="Cari nama siswa atau nomor WhatsApp">
            </div>

            <select name="jalur" class="form-select iec-select vp-select" aria-label="Filter jalur siswa">
                <option value="">Semua Jalur ({{ ($statJalurBaru ?? 0) + ($statJalurPernah ?? 0) }})</option>
                <option value="{{ \App\Services\WaitingListService::JALUR_SISWA_BARU }}" {{ ($jalurFilter ?? '') === \App\Services\WaitingListService::JALUR_SISWA_BARU ? 'selected' : '' }}>
                    Siswa Baru ({{ $statJalurBaru ?? 0 }})
                </option>
                <option value="{{ \App\Services\WaitingListService::JALUR_PERNAH_KURSUS }}" {{ ($jalurFilter ?? '') === \App\Services\WaitingListService::JALUR_PERNAH_KURSUS ? 'selected' : '' }}>
                    Pernah Kursus ({{ $statJalurPernah ?? 0 }})
                </option>
            </select>

            <select name="status" class="form-select iec-select vp-select" aria-label="Filter status pembayaran">
                <option value="">Semua Status Pembayaran</option>
                @foreach(['Menunggu Pemeriksaan Admin', 'Menunggu Konfirmasi Owner', 'Perlu Perbaikan', 'Terverifikasi', 'Menunggu Pembayaran'] as $st)
                    <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>

            <div class="vp-filter-btns">
                <button type="submit" class="vp-btn-apply">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    <span>Terapkan</span>
                </button>
                <a href="{{ route('admin.verifikasi-pembayaran') }}" class="vp-btn-reset">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    <span>Reset</span>
                </a>
            </div>
        </form>

        <!-- 4. TABEL PEMBAYARAN -->
        <section class="vp-table-card" aria-label="Daftar Verifikasi Pembayaran">
            <div class="vp-table-header">
                <h2 class="vp-table-title">Daftar Pembayaran Calon Siswa</h2>
                @if($pendaftarans->total() > 0)
                    <span class="vp-table-sub">Menampilkan {{ $pendaftarans->firstItem() }}–{{ $pendaftarans->lastItem() }} dari {{ $pendaftarans->total() }} data</span>
                @endif
            </div>

            <div class="vp-table-wrap">
                <table class="vp-table">
                    <thead>
                        <tr>
                            <th style="width: 44px;">No</th>
                            <th>Nama Siswa &amp; Kelas</th>
                            <th>Jalur Antrean</th>
                            <th>Jenis Pembayaran</th>
                            <th>Metode</th>
                            <th>Total Tagihan</th>
                            <th>Nominal Dibayar</th>
                            <th>Bukti</th>
                            <th>Status Pembayaran</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendaftarans as $idx => $p)
                            @php
                                $rowNum = $pendaftarans->firstItem() + $idx;
                                $nama = $p->siswa ? $p->siswa->nama : '-';
                                $wa = $p->siswa ? $p->siswa->no_whatsapp : '-';
                                $lvl = ($p->kelas && $p->kelas->level) ? $p->kelas->level : $p->level;
                                $jdw = ($p->kelas && $p->kelas->jadwal) ? $p->kelas->jadwal : $p->jadwal;
                                $hasOwnerPlace = $hasEligibilityCols
                                    ? ((bool) $p->penempatan_oleh_owner && $p->kelas_id !== null)
                                    : ($lvl !== null);
                                $kelompok = $hasOwnerPlace && $lvl
                                    ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level)
                                    : 'Belum Ditentukan';
                                $jadwalText = $jdw ? $jdw->deskripsi : '-';

                                $totalBiayaText = !empty($p->resolved_total_biaya)
                                    ? 'Rp ' . number_format($p->resolved_total_biaya, 0, ',', '.')
                                    : '-';
                                $nominalTxText = !empty($p->resolved_nominal_transaksi)
                                    ? 'Rp ' . number_format($p->resolved_nominal_transaksi, 0, ',', '.')
                                    : '-';
                                $sisaText = 'Rp ' . number_format((int) ($p->resolved_sisa_tagihan ?? 0), 0, ',', '.');

                                $hasAnyTxOrProof = $p->pending_tx !== null || $p->latest_tx !== null || $p->has_proof_file;
                                $jenisBayarText = $hasAnyTxOrProof ? ($p->resolved_jenis_pembayaran ?? 'DP') : '-';
                                $metodeText = $p->resolved_metode;
                                $statusBayar = $p->resolved_status_pembayaran;
                                $activeTx = $p->pending_tx ?? $p->latest_tx;
                                $proofUrl = $activeTx && !empty($activeTx->bukti_pembayaran)
                                    ? route('admin.verifikasi-pembayaran.transaksi.bukti', $activeTx->id)
                                    : ($p->has_proof_file ? route('admin.verifikasi-pembayaran.bukti', $p->id) : null);

                                $alasanText = ($activeTx && trim((string) ($activeTx->catatan ?? '')) !== '')
                                    ? $activeTx->catatan
                                    : ($p->catatan_pembayaran ?: '—');

                                $adminReviewerName = ($activeTx && $activeTx->adminReviewer)
                                    ? $activeTx->adminReviewer->name
                                    : null;
                                $adminReviewedAtText = ($activeTx && $activeTx->admin_reviewed_at)
                                    ? $activeTx->admin_reviewed_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                                    : null;
                                $diperiksaOlehText = $adminReviewerName
                                    ? ($adminReviewerName . ($adminReviewedAtText ? ' (' . $adminReviewedAtText . ')' : ''))
                                    : '—';

                                $verifierName = ($activeTx && $activeTx->verifier)
                                    ? $activeTx->verifier->name
                                    : ($p->verifier ? $p->verifier->name : null);
                                $verifiedAtText = ($activeTx && $activeTx->verified_at)
                                    ? $activeTx->verified_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                                    : ($p->verified_at ? $p->verified_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : null);
                                $diverifikasiOlehText = $verifierName
                                    ? ($verifierName . ($verifiedAtText ? ' (' . $verifiedAtText . ')' : ''))
                                    : '—';

                                $isPernahKursus = ($p->jalur_key ?? '') === \App\Services\WaitingListService::JALUR_PERNAH_KURSUS;

                                $statusTone = match ($statusBayar) {
                                    'Terverifikasi' => 'green',
                                    'Menunggu Konfirmasi Owner' => 'blue',
                                    'Perlu Perbaikan' => 'red',
                                    'Menunggu Pemeriksaan Admin' => 'yellow',
                                    default => 'gray',
                                };

                                $payDetailRows = [
                                    ['label' => 'Nama Siswa', 'value' => $nama],
                                    ['label' => 'Jalur Antrean SAW', 'value' => $p->jalur_label ?? 'Siswa Baru'],
                                    ['label' => 'Nomor WhatsApp', 'value' => $wa],
                                    ['label' => 'Kelas & Jadwal', 'value' => $kelompok . ' • ' . $jadwalText],
                                    ['label' => 'Jenis Pembayaran', 'value' => $jenisBayarText],
                                    ['label' => 'Metode Pembayaran', 'value' => $metodeText],
                                    ['label' => 'Total Tagihan', 'value' => $totalBiayaText],
                                    ['label' => 'Nominal Dibayar', 'value' => $nominalTxText],
                                    ['label' => 'Sisa Tagihan', 'value' => $sisaText],
                                    ['label' => 'Status Pembayaran', 'value' => $statusBayar],
                                    ['label' => 'Diverifikasi Oleh', 'value' => $diverifikasiOlehText],
                                    ['label' => 'Diperiksa Admin', 'value' => $diperiksaOlehText],
                                    ['label' => 'Alasan / Catatan', 'value' => $alasanText],
                                ];
                            @endphp
                            <tr>
                                <td class="fw-semibold text-iec-muted">{{ $rowNum }}</td>
                                <td>
                                    <div class="fw-bold text-dark" style="line-height: 1.25;">{{ $nama }}</div>
                                    <div class="text-iec-muted" style="font-size: 0.75rem; line-height: 1.3;">{{ $kelompok }}</div>
                                </td>
                                <td>
                                    @if($isPernahKursus)
                                        <span class="vp-jalur-badge vp-jalur-badge--pernah">{{ $p->jalur_label ?? 'Pernah Kursus' }}</span>
                                    @else
                                        <span class="vp-jalur-badge vp-jalur-badge--baru">{{ $p->jalur_label ?? 'Siswa Baru' }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($jenisBayarText === '-')
                                        <span class="text-iec-muted small">—</span>
                                    @else
                                        <span class="badge {{ in_array($jenisBayarText, ['Lunas', 'Pelunasan'], true) ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }}">
                                            {{ $jenisBayarText }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($metodeText === 'QRIS')
                                        <span class="vp-method-chip vp-method-chip--qris"><i class="bi bi-qr-code" aria-hidden="true"></i>QRIS</span>
                                    @elseif($metodeText === 'Tunai')
                                        <span class="vp-method-chip vp-method-chip--tunai"><i class="bi bi-cash-stack" aria-hidden="true"></i>Tunai</span>
                                    @else
                                        <span class="text-iec-muted small">—</span>
                                    @endif
                                </td>
                                <td class="fw-semibold text-dark text-nowrap">{{ $totalBiayaText }}</td>
                                <td class="fw-bold text-iec text-nowrap">{{ $nominalTxText }}</td>
                                <td>
                                    @if($proofUrl)
                                        <a href="{{ $proofUrl }}" target="_blank" class="vp-btn-proof">
                                            <i class="bi bi-image text-iec" aria-hidden="true"></i>
                                            <span>Lihat</span>
                                        </a>
                                    @else
                                        <span class="text-iec-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    @include('partials.status-badge', ['status' => $statusBayar, 'tone' => $statusTone, 'size' => 'sm'])
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        @if($p->can_admin_verify)
                                            <button
                                                type="button"
                                                class="vp-btn-periksa js-open-periksa-modal"
                                                data-action-url="{{ route('admin.verifikasi-pembayaran.proses', $p->id) }}"
                                                data-transaksi-id="{{ $activeTx ? $activeTx->id : '' }}"
                                                data-nama="{{ $nama }}"
                                                data-wa="{{ $wa }}"
                                                data-kelas="{{ $kelompok }} • {{ $jadwalText }} ({{ $p->jalur_label ?? 'Siswa Baru' }})"
                                                data-jenis="{{ $jenisBayarText }}"
                                                data-metode="{{ $metodeText }}"
                                                data-total="{{ $totalBiayaText }}"
                                                data-nominal="{{ $nominalTxText }}"
                                                data-sisa="{{ $sisaText }}"
                                                data-proof-url="{{ $proofUrl ?? '' }}"
                                            >
                                                <i class="bi bi-search" aria-hidden="true"></i>
                                                <span>Detail &amp; Periksa</span>
                                            </button>
                                        @elseif($statusBayar === 'Perlu Perbaikan')
                                            <button
                                                type="button"
                                                class="vp-btn-secondary js-iec-detail"
                                                data-detail-title="Alasan Perlu Perbaikan"
                                                data-detail-rows='@json($payDetailRows)'
                                            >
                                                <i class="bi bi-chat-dots" aria-hidden="true"></i>
                                                <span>Detail</span>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                class="vp-btn-secondary js-iec-detail"
                                                data-detail-title="Detail Pembayaran"
                                                data-detail-rows='@json($payDetailRows)'
                                            >
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                                <span>Detail</span>
                                            </button>
                                        @endif

                                        @if(!empty($p->can_record_cash))
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-iec-outline fw-semibold js-open-tunai-modal"
                                                style="border-radius: 8px; font-size: 0.78rem;"
                                                data-action-url="{{ route('admin.verifikasi-pembayaran.tunai', $p->id) }}"
                                                data-nama="{{ $nama }}"
                                                data-jalur="{{ $p->jalur_label ?? 'Siswa Baru' }}"
                                                data-kelas="{{ $kelompok }} • {{ $jadwalText }}"
                                                data-has-dp="{{ !empty($p->cash_has_verified_dp) ? '1' : '0' }}"
                                                data-nominal-dp="{{ (int) ($p->cash_nominal_dp ?? 0) }}"
                                                data-nominal-lunas="{{ (int) ($p->cash_nominal_lunas ?? 0) }}"
                                                data-nominal-pelunasan="{{ (int) ($p->cash_nominal_pelunasan ?? 0) }}"
                                            >
                                                <i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Catat Tunai
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">
                                    <div class="iec-empty-state py-4">
                                        <i class="bi bi-credit-card" aria-hidden="true"></i>
                                        <p class="mb-0">Belum ada data pembayaran yang sesuai dengan filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($pendaftarans->hasPages())
                <div class="d-flex justify-content-end mt-3 pt-2 border-top" style="border-color: #EEF4F0 !important;">
                    {{ $pendaftarans->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </section>
    </div>

    <!-- MODAL VERIFIKASI FINAL ADMIN (VERIFIKASI PEMBAYARAN | TOLAK / MINTA PERBAIKAN) -->
    <div class="modal fade" id="adminPeriksaModal" tabindex="-1" aria-labelledby="adminPeriksaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec" id="adminPeriksaModalLabel">
                        <i class="bi bi-file-earmark-check me-1" aria-hidden="true"></i>Pemeriksaan &amp; Verifikasi Pembayaran
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form id="adminPeriksaForm" method="POST" action="">
                    @csrf
                    <input type="hidden" name="transaksi_id" id="periksaTransaksiId" value="">
                    <input type="hidden" name="keputusan" id="periksaKeputusanInput" value="">
                    <div class="modal-body">
                        <div class="row g-3 mb-3" style="font-size: 0.88rem;">
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 border bg-light h-100">
                                    <div class="text-iec-muted small fw-bold text-uppercase mb-2">Informasi Transaksi</div>
                                    <div class="mb-1"><strong>Siswa:</strong> <span id="periksaNama">-</span></div>
                                    <div class="mb-1"><strong>WhatsApp:</strong> <span id="periksaWa">-</span></div>
                                    <div class="mb-1"><strong>Kelas:</strong> <span id="periksaKelas">-</span></div>
                                    <div class="mb-1"><strong>Jenis &amp; Metode:</strong> <span id="periksaJenis">-</span> &bull; <span id="periksaMetode">-</span></div>
                                    <div class="mb-1"><strong>Total Tagihan:</strong> <span id="periksaTotal">-</span></div>
                                    <div class="mb-1"><strong>Nominal Dibayar:</strong> <span id="periksaNominal" class="fw-bold text-iec">-</span></div>
                                    <div><strong>Sisa Tagihan:</strong> <span id="periksaSisa">-</span></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 border text-center h-100 d-flex flex-column justify-content-between" style="background: #FAFDFB;">
                                    <div class="text-iec-muted small fw-bold text-uppercase mb-2">Bukti Pembayaran</div>
                                    <div id="periksaProofPreviewWrap" class="my-auto">
                                        <img id="periksaProofImg" src="" alt="Bukti Pembayaran" style="max-width: 100%; max-height: 200px; border-radius: 8px; object-fit: contain; border: 1px solid #DCE8E1;">
                                    </div>
                                    <div class="mt-2">
                                        <a id="periksaProofLink" href="#" target="_blank" class="btn btn-sm btn-iec-outline">
                                            <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Buka Ukuran Penuh
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-3 mb-3" style="background: #F4FBF7; border: 1px solid #CDE8D7;">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" value="1" id="periksaChecklistSesuai">
                                <label class="form-check-label fw-semibold" for="periksaChecklistSesuai" style="font-size: 0.85rem; color: #16402B;">
                                    Saya telah mencocokkan bukti pembayaran ini dengan mutasi pembayaran masuk yang dibagikan Owner (atau kas tunai IEC) dan memastikan nominal serta metode pembayaran sudah sesuai.
                                </label>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="periksaReferensi" class="form-label iec-label mb-1">
                                    Referensi Mutasi Transaksi <span class="text-iec-muted fw-normal">(opsional)</span>
                                </label>
                                <input type="text" id="periksaReferensi" name="referensi_transaksi" maxlength="100" class="form-control iec-input" placeholder="Contoh: RRN / ID Mutasi Masuk">
                            </div>
                            <div class="col-md-6">
                                <label for="periksaTanggalBayar" class="form-label iec-label mb-1">
                                    Tanggal &amp; Waktu Bayar <span class="text-iec-muted fw-normal">(opsional)</span>
                                </label>
                                <input type="datetime-local" id="periksaTanggalBayar" name="tanggal_bayar" class="form-control iec-input">
                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="periksaCatatan" class="form-label iec-label mb-1">
                                Alasan / Catatan Pemeriksaan <span class="text-iec-muted fw-normal">(wajib diisi jika Tolak / Minta Perbaikan)</span>
                            </label>
                            <textarea id="periksaCatatan" name="catatan_pembayaran" rows="2" class="form-control iec-input" placeholder="Contoh: Cocok dengan mutasi masuk pukul 14.20, atau alasan jika minta perbaikan..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button
                            type="submit"
                            class="btn btn-outline-danger fw-semibold"
                            id="btnTolakPerbaikan"
                        >
                            <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Tolak / Minta Perbaikan
                        </button>
                        <button
                            type="button"
                            class="btn btn-iec fw-semibold"
                            id="btnAjukanOwner"
                            disabled
                        >
                            <i class="bi bi-patch-check me-1" aria-hidden="true"></i>Verifikasi Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI VERIFIKASI FINAL ADMIN -->
    <div class="modal fade" id="adminConfirmAjukanModal" tabindex="-1" aria-labelledby="adminConfirmAjukanLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-body p-4">
                    <h5 class="fw-bold mb-2" id="adminConfirmAjukanLabel" style="font-size: 1.05rem; color: #132A1F;">Konfirmasi Verifikasi Pembayaran</h5>
                    <p class="mb-4" style="font-size: 0.9rem; color: #475569; line-height: 1.55;">
                        Pastikan transaksi sudah cocok dengan mutasi pembayaran masuk. Setelah diverifikasi, status pembayaran menjadi <strong>Terverifikasi</strong> dan siswa otomatis masuk ke antrean <strong>Waiting List Resmi</strong> sesuai jalurnya.
                    </p>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light border flex-fill fw-semibold" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                        <button type="button" class="btn btn-iec flex-fill fw-semibold" id="btnConfirmAjukanSubmit" style="border-radius: 10px;">Ya, Verifikasi</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PENCATATAN & VERIFIKASI PEMBAYARAN TUNAI (CASH) OLEH ADMIN -->
    <div class="modal fade" id="adminCatatTunaiModal" tabindex="-1" aria-labelledby="adminCatatTunaiLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec" id="adminCatatTunaiLabel">
                        <i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Catat &amp; Verifikasi Pembayaran Tunai
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form id="adminCatatTunaiForm" method="POST" action="">
                    @csrf
                    <div class="modal-body" style="font-size: 0.88rem;">
                        <div class="p-3 rounded-3 border bg-light mb-3">
                            <div class="mb-1"><strong>Siswa:</strong> <span id="tunaiNama">-</span> (<span id="tunaiJalur">-</span>)</div>
                            <div class="mb-0"><strong>Kelas &amp; Jadwal:</strong> <span id="tunaiKelas">-</span></div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="tunaiJenis" class="form-label iec-label mb-1">Jenis Pembayaran</label>
                                <select id="tunaiJenis" name="jenis_pembayaran" class="form-select iec-select" required>
                                    <option value="DP">DP</option>
                                    <option value="Lunas">Lunas</option>
                                    <option value="Pelunasan">Pelunasan</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label iec-label mb-1">Nominal Resmi (Terkunci)</label>
                                <input type="text" id="tunaiNominalDisplay" class="form-control iec-input fw-bold text-iec" readonly value="Rp 0">
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="tunaiTanggal" class="form-label iec-label mb-1">Tanggal &amp; Waktu Terima</label>
                                <input type="datetime-local" id="tunaiTanggal" name="tanggal_bayar" class="form-control iec-input" value="{{ now()->timezone('Asia/Makassar')->format('Y-m-d\TH:i') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="tunaiKuitansi" class="form-label iec-label mb-1">Nomor Kuitansi <span class="text-iec-muted fw-normal">(opsional)</span></label>
                                <input type="text" id="tunaiKuitansi" name="nomor_kuitansi" maxlength="60" class="form-control iec-input" placeholder="Kosongkan untuk otomatis (KWT-...)">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="tunaiPenerima" class="form-label iec-label mb-1">Petugas Penerima Uang</label>
                            <input type="text" id="tunaiPenerima" name="penerima_tunai" maxlength="150" class="form-control iec-input" value="{{ auth()->user()->name ?? '' }}" placeholder="Nama petugas yang menerima uang tunai">
                        </div>

                        <div class="mb-3">
                            <label for="tunaiCatatan" class="form-label iec-label mb-1">Catatan Penerimaan <span class="text-iec-muted fw-normal">(opsional)</span></label>
                            <textarea id="tunaiCatatan" name="catatan_pembayaran" rows="2" class="form-control iec-input" placeholder="Contoh: Dibayar tunai di front office IEC..."></textarea>
                        </div>

                        <div class="p-3 rounded-3" style="background: #F4FBF7; border: 1px solid #CDE8D7;">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" value="1" name="konfirmasi_tunai_diterima" id="tunaiKonfirmasi" required>
                                <label class="form-check-label fw-semibold" for="tunaiKonfirmasi" style="font-size: 0.84rem; color: #16402B;">
                                    Saya memastikan uang tunai sesuai nominal di atas telah benar-benar diterima di IEC dan siap dicatat ke sistem.
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-iec fw-semibold">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan &amp; Verifikasi Tunai
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const modalEl = document.getElementById('adminPeriksaModal');
        const confirmModalEl = document.getElementById('adminConfirmAjukanModal');
        const formEl = document.getElementById('adminPeriksaForm');
        const keputusanInput = document.getElementById('periksaKeputusanInput');
        const catatanEl = document.getElementById('periksaCatatan');
        const checklistEl = document.getElementById('periksaChecklistSesuai');
        const btnTolak = document.getElementById('btnTolakPerbaikan');
        const btnAjukan = document.getElementById('btnAjukanOwner');
        const btnConfirmAjukanSubmit = document.getElementById('btnConfirmAjukanSubmit');
        if (!modalEl || !formEl) return;

        function syncAjukanButton() {
            if (!btnAjukan || !checklistEl) return;
            btnAjukan.disabled = !checklistEl.checked;
        }

        if (checklistEl) {
            checklistEl.addEventListener('change', syncAjukanButton);
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-open-periksa-modal');
            if (!btn) return;

            formEl.action = btn.getAttribute('data-action-url') || '';
            document.getElementById('periksaTransaksiId').value = btn.getAttribute('data-transaksi-id') || '';
            if (keputusanInput) keputusanInput.value = '';
            document.getElementById('periksaNama').textContent = btn.getAttribute('data-nama') || '-';
            document.getElementById('periksaWa').textContent = btn.getAttribute('data-wa') || '-';
            document.getElementById('periksaKelas').textContent = btn.getAttribute('data-kelas') || '-';
            document.getElementById('periksaJenis').textContent = btn.getAttribute('data-jenis') || '-';
            document.getElementById('periksaMetode').textContent = btn.getAttribute('data-metode') || '-';
            document.getElementById('periksaTotal').textContent = btn.getAttribute('data-total') || '-';
            document.getElementById('periksaNominal').textContent = btn.getAttribute('data-nominal') || '-';
            document.getElementById('periksaSisa').textContent = btn.getAttribute('data-sisa') || '-';

            const proofUrl = btn.getAttribute('data-proof-url') || '';
            const imgEl = document.getElementById('periksaProofImg');
            const linkEl = document.getElementById('periksaProofLink');
            if (proofUrl) {
                imgEl.src = proofUrl;
                imgEl.classList.remove('d-none');
                linkEl.href = proofUrl;
                linkEl.classList.remove('d-none');
            } else {
                imgEl.src = '';
                imgEl.classList.add('d-none');
                linkEl.classList.add('d-none');
            }

            if (checklistEl) {
                checklistEl.checked = false;
                syncAjukanButton();
            }

            if (catatanEl) {
                catatanEl.value = '';
                catatanEl.required = false;
            }
            const refEl = document.getElementById('periksaReferensi');
            if (refEl) refEl.value = '';
            const tglEl = document.getElementById('periksaTanggalBayar');
            if (tglEl) tglEl.value = '';

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });

        if (btnTolak && catatanEl) {
            btnTolak.addEventListener('click', function (e) {
                if (catatanEl.value.trim().length < 5) {
                    e.preventDefault();
                    catatanEl.required = true;
                    catatanEl.focus();
                    catatanEl.reportValidity();
                    return;
                }
                if (keputusanInput) keputusanInput.value = 'perbaikan';
            });
        }

        if (btnAjukan && confirmModalEl) {
            btnAjukan.addEventListener('click', function () {
                if (checklistEl && !checklistEl.checked) return;
                bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
            });
        }

        if (btnConfirmAjukanSubmit) {
            btnConfirmAjukanSubmit.addEventListener('click', function () {
                if (!formEl.action || btnConfirmAjukanSubmit.disabled) return;
                if (catatanEl) catatanEl.required = false;
                if (keputusanInput) keputusanInput.value = 'valid';
                btnConfirmAjukanSubmit.disabled = true;
                btnConfirmAjukanSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
                if (btnAjukan) btnAjukan.disabled = true;
                formEl.submit();
            });
        }
    })();

    (function () {
        const tunaiModalEl = document.getElementById('adminCatatTunaiModal');
        const tunaiFormEl = document.getElementById('adminCatatTunaiForm');
        const jenisSel = document.getElementById('tunaiJenis');
        const nominalDisplay = document.getElementById('tunaiNominalDisplay');
        if (!tunaiModalEl || !tunaiFormEl || !jenisSel) return;

        let activeNominals = { DP: 0, Lunas: 0, Pelunasan: 0 };

        function fmtRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }

        function syncNominal() {
            const val = jenisSel.value;
            if (nominalDisplay) {
                nominalDisplay.value = fmtRp(activeNominals[val] || 0);
            }
        }

        jenisSel.addEventListener('change', syncNominal);

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-open-tunai-modal');
            if (!btn) return;

            tunaiFormEl.action = btn.getAttribute('data-action-url') || '';
            document.getElementById('tunaiNama').textContent = btn.getAttribute('data-nama') || '-';
            document.getElementById('tunaiJalur').textContent = btn.getAttribute('data-jalur') || 'Siswa Baru';
            document.getElementById('tunaiKelas').textContent = btn.getAttribute('data-kelas') || '-';

            const hasDp = btn.getAttribute('data-has-dp') === '1';
            activeNominals = {
                DP: Number(btn.getAttribute('data-nominal-dp') || 0),
                Lunas: Number(btn.getAttribute('data-nominal-lunas') || 0),
                Pelunasan: Number(btn.getAttribute('data-nominal-pelunasan') || 0),
            };

            jenisSel.innerHTML = '';
            if (hasDp) {
                jenisSel.innerHTML = '<option value="Pelunasan">Pelunasan (Sisa Tagihan)</option>';
                jenisSel.value = 'Pelunasan';
            } else {
                jenisSel.innerHTML = '<option value="DP">DP (Uang Muka)</option><option value="Lunas">Bayar Lunas Langsung</option>';
                jenisSel.value = 'DP';
            }
            syncNominal();

            const kwtEl = document.getElementById('tunaiKuitansi');
            if (kwtEl) kwtEl.value = '';
            const noteEl = document.getElementById('tunaiCatatan');
            if (noteEl) noteEl.value = '';
            const chkEl = document.getElementById('tunaiKonfirmasi');
            if (chkEl) chkEl.checked = false;

            bootstrap.Modal.getOrCreateInstance(tunaiModalEl).show();
        });
    })();
</script>
@endpush