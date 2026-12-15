@extends('layouts.dashboard')

@section('title', 'Laporan Operasional & Keuangan IEC — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .lap-page {
        display: flex;
        flex-direction: column;
        gap: 1.2rem;
    }

    /* 1. Header Bersih */
    .lap-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.85rem;
        padding: 0.15rem 0.1rem;
    }

    .lap-title {
        font-size: 1.42rem;
        font-weight: 800;
        color: #102A1E;
        letter-spacing: -0.02em;
        margin: 0;
        line-height: 1.25;
    }

    .lap-header-actions {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.55rem;
    }

    .lap-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        height: 38px;
        padding: 0 15px;
        border-radius: 10px;
        font-size: 0.84rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .lap-btn--outline {
        border: 1px solid #CBE0D4;
        background: #FFFFFF;
        color: #0D5634;
    }

    .lap-btn--outline:hover {
        background: #F1F9F4;
        border-color: #0A683B;
        color: #084E2C;
    }

    .lap-btn--primary {
        border: 1px solid #0A683B;
        background: #0A683B;
        color: #FFFFFF;
    }

    .lap-btn--primary:hover {
        background: #085430;
        border-color: #085430;
        color: #FFFFFF;
    }

    /* Card Umum */
    .lap-card {
        background: #FFFFFF;
        border: 1px solid #E2ECE6;
        border-radius: 16px;
        padding: 1.25rem 1.35rem;
        box-shadow: 0 2px 8px rgba(16, 42, 30, 0.03);
    }

    .lap-section-title {
        font-size: 0.96rem;
        font-weight: 800;
        color: #102A1E;
        margin: 0 0 0.9rem 0;
    }

    /* 2. Filter Bar */
    .lap-filter-row {
        display: grid;
        grid-template-columns: minmax(190px, 1.5fr) repeat(3, minmax(140px, 1fr)) auto;
        gap: 0.65rem;
        align-items: end;
    }

    .lap-filter-actions {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }

    .lap-extra-toggle {
        border: none;
        background: transparent;
        padding: 0;
        font-size: 0.8rem;
        font-weight: 700;
        color: #0A683B;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        cursor: pointer;
    }

    .lap-extra-toggle:hover {
        text-decoration: underline;
    }

    /* 3. Ringkasan Keuangan */
    .lap-finance-hero {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-end;
        gap: 0.85rem;
        padding-bottom: 1rem;
        margin-bottom: 1rem;
        border-bottom: 1px solid #E8F0EB;
    }

    .lap-finance-label {
        font-size: 0.82rem;
        font-weight: 700;
        color: #4D6559;
        margin-bottom: 0.2rem;
    }

    .lap-finance-total {
        font-size: 1.85rem;
        font-weight: 800;
        color: #085A34;
        line-height: 1.15;
        letter-spacing: -0.02em;
    }

    .lap-finance-meta {
        font-size: 0.8rem;
        color: #5C7267;
        margin-top: 0.25rem;
    }

    .lap-pending-note {
        font-size: 0.79rem;
        color: #7A5412;
        background: #FFFBF0;
        border: 1px solid #F3E4BC;
        border-radius: 8px;
        padding: 0.35rem 0.7rem;
    }

    .lap-sub-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .lap-sub-card {
        background: #F8FBF9;
        border: 1px solid #E2ECE6;
        border-radius: 12px;
        padding: 0.9rem 1rem;
    }

    .lap-sub-label {
        font-size: 0.78rem;
        font-weight: 700;
        color: #4D6559;
        margin-bottom: 0.25rem;
    }

    .lap-sub-value {
        font-size: 1.15rem;
        font-weight: 800;
        color: #102A1E;
        line-height: 1.25;
    }

    .lap-sub-count {
        font-size: 0.76rem;
        color: #647A6F;
        margin-top: 0.15rem;
    }

    .lap-track-line {
        display: flex;
        flex-wrap: wrap;
        gap: 1.2rem;
        margin-top: 0.9rem;
        padding-top: 0.8rem;
        border-top: 1px solid #EDF3EF;
        font-size: 0.8rem;
        color: #566C61;
    }

    /* 4. Ringkasan Operasional */
    .lap-ops-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .lap-ops-card {
        background: #FFFFFF;
        border: 1px solid #E2ECE6;
        border-radius: 14px;
        padding: 1rem 1.15rem;
        box-shadow: 0 2px 6px rgba(16, 42, 30, 0.025);
    }

    .lap-ops-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: #546A5F;
        margin-bottom: 0.25rem;
    }

    .lap-ops-value {
        font-size: 1.48rem;
        font-weight: 800;
        color: #085A34;
        line-height: 1.2;
    }

    /* 5. Tabel Transaksi */
    .lap-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #E4EEE8;
        border-radius: 12px;
    }

    .lap-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 0.85rem;
        min-width: 780px;
    }

    .lap-table thead th {
        background: #EFF7F2;
        color: #1A3A2B;
        font-weight: 700;
        font-size: 0.8rem;
        padding: 0.78rem 0.95rem;
        border-bottom: 1px solid #DCEAE1;
        white-space: nowrap;
        text-align: left;
    }

    .lap-table tbody td {
        padding: 0.82rem 0.95rem;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #1A3025;
        background: #FFFFFF;
    }

    .lap-table tbody tr:last-child td {
        border-bottom: none;
    }

    .lap-table tbody tr:hover td {
        background: #FAFCFB;
    }

    .lap-detail-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 32px;
        padding: 0 11px;
        border-radius: 8px;
        border: 1px solid #CBDAD2;
        background: #FFFFFF;
        color: #0F4B2F;
        font-size: 0.79rem;
        font-weight: 600;
        white-space: nowrap;
        cursor: pointer;
    }

    .lap-detail-btn:hover {
        background: #F1F9F4;
        border-color: #0A683B;
        color: #084E2C;
    }

    /* 6. Ringkasan Waiting List */
    .lap-wl-list {
        display: flex;
        flex-direction: column;
        gap: 0.7rem;
    }

    .lap-wl-row {
        display: grid;
        grid-template-columns: 185px 1fr 72px;
        align-items: center;
        gap: 0.9rem;
    }

    .lap-wl-name {
        font-size: 0.85rem;
        font-weight: 700;
        color: #163024;
    }

    .lap-wl-track {
        height: 8px;
        border-radius: 999px;
        background: #EAF2ED;
        overflow: hidden;
    }

    .lap-wl-fill {
        height: 100%;
        border-radius: 999px;
        background: #0A683B;
    }

    .lap-wl-count {
        font-size: 0.84rem;
        font-weight: 700;
        color: #085A34;
        text-align: right;
        white-space: nowrap;
    }

    @media (max-width: 1199.98px) {
        .lap-filter-row {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .lap-sub-grid,
        .lap-ops-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .lap-card {
            padding: 1rem;
        }

        .lap-filter-row,
        .lap-sub-grid,
        .lap-ops-grid {
            grid-template-columns: 1fr;
        }

        .lap-wl-row {
            grid-template-columns: 135px 1fr 56px;
            gap: 0.55rem;
        }
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }

        body {
            background: #FFFFFF !important;
            font-size: 10px !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .iec-navbar,
        .iec-sidebar,
        #mobileSidebar,
        .iec-skip-link,
        .lap-header-actions,
        #ownerLaporanFilterForm,
        .lap-detail-btn,
        .lap-table th:last-child,
        .lap-table td:last-child {
            display: none !important;
        }

        .iec-app-shell,
        .iec-main {
            display: block !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            min-height: auto !important;
        }

        .lap-page {
            gap: 8px !important;
        }

        .iec-banner {
            background: transparent !important;
            border: none !important;
            border-bottom: 2px solid #0A683B !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 0 6px 0 !important;
            margin-bottom: 2px !important;
        }

        .iec-banner h1 {
            color: #0A683B !important;
            font-size: 15px !important;
            margin: 0 0 2px 0 !important;
        }

        .iec-banner p {
            color: #475569 !important;
            font-size: 10px !important;
            margin: 0 !important;
        }

        .lap-card {
            padding: 8px 10px !important;
            border-radius: 8px !important;
            box-shadow: none !important;
            break-inside: avoid;
        }

        .lap-section-title {
            font-size: 11px !important;
            margin-bottom: 6px !important;
        }

        .lap-total-row {
            margin-bottom: 6px !important;
        }

        .lap-total-label {
            font-size: 10px !important;
        }

        .lap-total-value {
            font-size: 18px !important;
        }

        .lap-total-meta {
            font-size: 9.5px !important;
        }

        .lap-pending-note {
            font-size: 9px !important;
            padding: 2px 7px !important;
        }

        .lap-sub-grid,
        .lap-ops-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 6px !important;
        }

        .lap-sub-card,
        .lap-ops-card {
            padding: 6px 8px !important;
            border-radius: 6px !important;
            box-shadow: none !important;
        }

        .lap-sub-label,
        .lap-ops-label {
            font-size: 9px !important;
            margin-bottom: 2px !important;
        }

        .lap-sub-value,
        .lap-ops-value {
            font-size: 12.5px !important;
        }

        .lap-sub-count {
            font-size: 8.5px !important;
        }

        .lap-track-line {
            margin-top: 6px !important;
            padding-top: 5px !important;
            font-size: 9px !important;
            gap: 10px !important;
        }

        .lap-table-wrap {
            overflow: visible !important;
            border-radius: 6px !important;
        }

        .lap-table {
            min-width: 0 !important;
            width: 100% !important;
            font-size: 9px !important;
        }

        .lap-table thead th,
        .lap-table tbody td {
            padding: 4px 6px !important;
            font-size: 9px !important;
        }

        .lap-wl-list {
            gap: 4px !important;
        }

        .lap-wl-row {
            grid-template-columns: 145px 1fr 55px !important;
            gap: 8px !important;
        }

        .lap-wl-name,
        .lap-wl-count {
            font-size: 9.5px !important;
        }

        .lap-wl-track {
            height: 6px !important;
        }
    }
</style>
@endpush

@section('content')
    @php
        $hasExtraFilter = ($selectedJenis ?? '') !== ''
            || ($selectedJalur ?? '') !== ''
            || !empty($selectedLevelId);
        $pelunasanTotalNominal = ($totalPelunasan ?? 0) + ($totalLunasLangsung ?? 0);
        $pelunasanTotalCount = ($txPelunasanCount ?? 0) + ($txLunasLangsungCount ?? 0);
    @endphp

    <div class="lap-page">
        <!-- 1. Header Banner Hijau -->
        <div class="iec-banner d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="mb-1">Laporan Operasional &amp; Keuangan IEC</h1>
                <p class="mb-0">Ringkasan penerimaan biaya pendaftaran, kursus bulanan, dan status transaksi.</p>
            </div>
            <div class="lap-header-actions">
                <a href="{{ route('owner.pengaturan-qris') }}" class="lap-btn" style="background: rgba(255,255,255,0.14); color: #FFFFFF; border: 1px solid rgba(255,255,255,0.32);">
                    <i class="bi bi-qr-code" aria-hidden="true"></i>
                    <span>Pengaturan QRIS</span>
                </a>
                <button type="button" class="lap-btn" style="background: #FFFFFF; color: #0A683B; border: 1px solid #FFFFFF;" onclick="window.print()">
                    <i class="bi bi-printer" aria-hidden="true"></i>
                    <span>Cetak / Unduh</span>
                </button>
            </div>
        </div>

        <!-- 2. Filter Laporan -->
        <form method="GET" action="{{ route('owner.laporan') }}" class="lap-card" id="ownerLaporanFilterForm">
            <div class="lap-filter-row">
                <div>
                    <label for="filter-q" class="form-label iec-label mb-1">Cari Siswa / ID Transaksi</label>
                    <input type="text" id="filter-q" name="q" value="{{ $search ?? '' }}" class="form-control iec-input" placeholder="Nama siswa atau TX-00001">
                </div>

                <div>
                    <label for="filter-periode" class="form-label iec-label mb-1">Periode</label>
                    <select id="filter-periode" name="periode" class="form-select iec-select">
                        <option value="" {{ ($selectedPeriode ?? '') === '' ? 'selected' : '' }}>Semua Periode</option>
                        <option value="harian" {{ ($selectedPeriode ?? '') === 'harian' ? 'selected' : '' }}>Harian</option>
                        <option value="bulanan" {{ ($selectedPeriode ?? '') === 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                        <option value="tahunan" {{ ($selectedPeriode ?? '') === 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                        <option value="rentang" {{ ($selectedPeriode ?? '') === 'rentang' ? 'selected' : '' }}>Rentang Tanggal</option>
                    </select>
                </div>

                <div>
                    <label for="filter-metode" class="form-label iec-label mb-1">Metode Pembayaran</label>
                    <select id="filter-metode" name="metode" class="form-select iec-select">
                        <option value="">Semua Metode</option>
                        <option value="QRIS" {{ ($selectedMetode ?? '') === 'QRIS' ? 'selected' : '' }}>QRIS BSI</option>
                        <option value="Tunai" {{ ($selectedMetode ?? '') === 'Tunai' ? 'selected' : '' }}>Tunai</option>
                    </select>
                </div>

                <div>
                    <label for="filter-status" class="form-label iec-label mb-1">Status Pembayaran</label>
                    <select id="filter-status" name="status" class="form-select iec-select">
                        <option value="">Semua Status</option>
                        @foreach(['Terverifikasi', 'Menunggu Pemeriksaan Admin', 'Perlu Perbaikan'] as $stOpt)
                            <option value="{{ $stOpt }}" {{ ($selectedStatus ?? '') === $stOpt ? 'selected' : '' }}>{{ $stOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lap-filter-actions">
                    <button type="submit" class="lap-btn lap-btn--primary">Terapkan</button>
                    <a href="{{ route('owner.laporan') }}" class="lap-btn lap-btn--outline">Reset</a>
                </div>
            </div>

            <!-- Input tanggal dinamis sesuai periode -->
            <div class="row g-2 mt-2 {{ ($selectedPeriode ?? '') === '' ? 'd-none' : '' }}" id="ownerPeriodDateRow">
                <div class="col-sm-6 col-md-3 js-period-field {{ ($selectedPeriode ?? '') === 'harian' ? '' : 'd-none' }}" data-period="harian">
                    <label for="filter-tanggal" class="form-label iec-label mb-1">Tanggal</label>
                    <input type="date" id="filter-tanggal" name="tanggal" value="{{ $filterTanggal ?? now()->toDateString() }}" class="form-control iec-input">
                </div>
                <div class="col-sm-6 col-md-3 js-period-field {{ ($selectedPeriode ?? '') === 'bulanan' ? '' : 'd-none' }}" data-period="bulanan">
                    <label for="filter-bulan" class="form-label iec-label mb-1">Bulan</label>
                    <input type="month" id="filter-bulan" name="bulan" value="{{ $filterBulan ?? now()->format('Y-m') }}" class="form-control iec-input">
                </div>
                <div class="col-sm-6 col-md-3 js-period-field {{ ($selectedPeriode ?? '') === 'tahunan' ? '' : 'd-none' }}" data-period="tahunan">
                    <label for="filter-tahun" class="form-label iec-label mb-1">Tahun</label>
                    <input type="number" id="filter-tahun" name="tahun" min="2020" max="2100" value="{{ $filterTahun ?? now()->format('Y') }}" class="form-control iec-input">
                </div>
                <div class="col-sm-6 col-md-3 js-period-field {{ ($selectedPeriode ?? '') === 'rentang' ? '' : 'd-none' }}" data-period="rentang">
                    <label for="filter-mulai" class="form-label iec-label mb-1">Dari Tanggal</label>
                    <input type="date" id="filter-mulai" name="tanggal_mulai" value="{{ $filterMulai ?? '' }}" class="form-control iec-input">
                </div>
                <div class="col-sm-6 col-md-3 js-period-field {{ ($selectedPeriode ?? '') === 'rentang' ? '' : 'd-none' }}" data-period="rentang">
                    <label for="filter-selesai" class="form-label iec-label mb-1">Sampai Tanggal</label>
                    <input type="date" id="filter-selesai" name="tanggal_selesai" value="{{ $filterSelesai ?? '' }}" class="form-control iec-input">
                </div>
            </div>

            <!-- Filter Lainnya (dapat dibuka jika diperlukan) -->
            <div class="mt-2 pt-2 border-top" style="border-color: #EDF3EF !important;">
                <button
                    type="button"
                    class="lap-extra-toggle"
                    data-bs-toggle="collapse"
                    data-bs-target="#ownerLaporanExtraFilters"
                    aria-expanded="{{ $hasExtraFilter ? 'true' : 'false' }}"
                    aria-controls="ownerLaporanExtraFilters"
                >
                    <i class="bi bi-sliders" aria-hidden="true"></i>
                    <span>Filter Lainnya</span>
                    <i class="bi bi-chevron-down" aria-hidden="true" style="font-size: 0.72rem;"></i>
                </button>

                <div class="collapse {{ $hasExtraFilter ? 'show' : '' }}" id="ownerLaporanExtraFilters">
                    <div class="row g-2 mt-2">
                        <div class="col-sm-4">
                            <label for="filter-jenis" class="form-label iec-label mb-1">Jenis Pembayaran</label>
                            <select id="filter-jenis" name="jenis" class="form-select iec-select">
                                <option value="">Semua Jenis</option>
                                <option value="Pendaftaran" {{ ($selectedJenis ?? '') === 'Pendaftaran' ? 'selected' : '' }}>Pendaftaran</option>
                                <option value="Kursus Bulanan" {{ ($selectedJenis ?? '') === 'Kursus Bulanan' ? 'selected' : '' }}>Kursus Bulanan</option>
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label for="filter-jalur" class="form-label iec-label mb-1">Jalur Siswa</label>
                            <select id="filter-jalur" name="jalur" class="form-select iec-select">
                                <option value="">Semua Jalur</option>
                                <option value="{{ \App\Services\WaitingListService::JALUR_SISWA_BARU }}" {{ ($selectedJalur ?? '') === \App\Services\WaitingListService::JALUR_SISWA_BARU ? 'selected' : '' }}>Siswa Baru</option>
                                <option value="{{ \App\Services\WaitingListService::JALUR_PERNAH_KURSUS }}" {{ ($selectedJalur ?? '') === \App\Services\WaitingListService::JALUR_PERNAH_KURSUS ? 'selected' : '' }}>Pernah Kursus</option>
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label for="filter-level" class="form-label iec-label mb-1">Kelompok Kelas</label>
                            <select id="filter-level" name="level_id" class="form-select iec-select">
                                <option value="">Semua Kelompok</option>
                                @foreach($levels as $lvl)
                                    <option value="{{ $lvl->id }}" {{ (int) ($selectedLevelId ?? 0) === (int) $lvl->id ? 'selected' : '' }}>
                                        {{ trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- 3. Ringkasan Keuangan -->
        <section class="lap-card" aria-label="Ringkasan Keuangan">
            <div class="lap-finance-hero">
                <div>
                    <div class="lap-finance-label">Total Pembayaran Terverifikasi</div>
                    <div class="lap-finance-total">Rp {{ number_format($danaTerverifikasi ?? 0, 0, ',', '.') }}</div>
                    <div class="lap-finance-meta">
                        <strong>{{ $txTerverifikasiCount ?? 0 }}</strong> transaksi terverifikasi Admin
                        &bull; {{ $txDpCount ?? 0 }} pendaftaran
                        &bull; {{ $txPelunasanCount ?? 0 }} kursus bulanan
                    </div>
                </div>

                @if(($txMenungguCount ?? 0) > 0 || ($txPerluPerbaikanCount ?? 0) > 0)
                    <div class="lap-pending-note">
                        @if(($txMenungguCount ?? 0) > 0)
                            {{ $txMenungguCount }} transaksi menunggu pemeriksaan Admin
                        @endif
                        @if(($txMenungguCount ?? 0) > 0 && ($txPerluPerbaikanCount ?? 0) > 0)
                            &bull;
                        @endif
                        @if(($txPerluPerbaikanCount ?? 0) > 0)
                            {{ $txPerluPerbaikanCount }} perlu perbaikan
                        @endif
                    </div>
                @endif
            </div>

            <div class="lap-sub-grid">
                <div class="lap-sub-card">
                    <div class="lap-sub-label">Pembayaran QRIS</div>
                    <div class="lap-sub-value">Rp {{ number_format($totalQris ?? 0, 0, ',', '.') }}</div>
                    <div class="lap-sub-count">{{ $txQrisCount ?? 0 }} transaksi</div>
                </div>
                <div class="lap-sub-card">
                    <div class="lap-sub-label">Pembayaran Tunai</div>
                    <div class="lap-sub-value">Rp {{ number_format($totalTunai ?? 0, 0, ',', '.') }}</div>
                    <div class="lap-sub-count">{{ $txTunaiCount ?? 0 }} transaksi</div>
                </div>
                <div class="lap-sub-card">
                    <div class="lap-sub-label">Biaya Pendaftaran</div>
                    <div class="lap-sub-value">Rp {{ number_format($totalDp ?? 0, 0, ',', '.') }}</div>
                    <div class="lap-sub-count">{{ $txDpCount ?? 0 }} transaksi</div>
                </div>
                <div class="lap-sub-card">
                    <div class="lap-sub-label">Kursus Bulanan</div>
                    <div class="lap-sub-value">Rp {{ number_format($totalPelunasan ?? 0, 0, ',', '.') }}</div>
                    <div class="lap-sub-count">{{ $txPelunasanCount ?? 0 }} transaksi</div>
                </div>
            </div>

            <div class="lap-track-line">
                <div>
                    Siswa Baru: <strong class="text-dark">Rp {{ number_format($totalJalurBaru ?? 0, 0, ',', '.') }}</strong> ({{ $txJalurBaruCount ?? 0 }})
                </div>
                <div>
                    Pernah Kursus: <strong class="text-dark">Rp {{ number_format($totalJalurPernah ?? 0, 0, ',', '.') }}</strong> ({{ $txJalurPernahCount ?? 0 }})
                </div>
            </div>
        </section>

        <!-- 4. Ringkasan Operasional -->
        <section class="lap-ops-grid" aria-label="Ringkasan Operasional">
            <div class="lap-ops-card">
                <div class="lap-ops-label">Total Calon Siswa</div>
                <div class="lap-ops-value">{{ $totalCalonSiswa }}</div>
            </div>
            <div class="lap-ops-card">
                <div class="lap-ops-label">Waiting List Aktif</div>
                <div class="lap-ops-value">{{ $totalWaitingList }}</div>
            </div>
            <div class="lap-ops-card">
                <div class="lap-ops-label">Jumlah Kelompok Kelas</div>
                <div class="lap-ops-value">{{ $totalKelompokKelas }}</div>
            </div>
            <div class="lap-ops-card">
                <div class="lap-ops-label">Kapasitas Maksimal per Kelompok</div>
                <div class="lap-ops-value">{{ $kapasitasMaksimal }} siswa</div>
            </div>
        </section>

        <!-- 5. Riwayat Transaksi Pembayaran -->
        <section class="lap-card" aria-label="Riwayat Transaksi Pembayaran">
            <h2 class="lap-section-title">Riwayat Transaksi Pembayaran</h2>

            <div class="lap-table-wrap">
                <table class="lap-table">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Nama Siswa</th>
                            <th>Jenis Pembayaran</th>
                            <th>Metode</th>
                            <th class="text-end">Nominal</th>
                            <th>Tanggal Pembayaran</th>
                            <th>Status</th>
                            <th class="text-end">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksiTerbaru as $tx)
                            @php
                                $p = $tx->pendaftaran;
                                $namaSiswa = ($p && $p->siswa) ? $p->siswa->nama : '-';
                                $tone = $tx->status === 'Terverifikasi'
                                    ? 'green'
                                    : ($tx->status === 'Perlu Perbaikan' ? 'red' : 'yellow');
                                $payMoment = $tx->tanggal_bayar ?? $tx->created_at;
                            @endphp
                            <tr>
                                <td class="fw-bold text-dark text-nowrap">{{ $tx->formattedCode() }}</td>
                                <td class="fw-semibold">{{ $namaSiswa }}</td>
                                <td>{{ \App\Models\PembayaranTransaksi::displayJenisLabel($tx->jenis_pembayaran) }}</td>
                                <td>{{ $tx->metode_pembayaran === 'QRIS' ? 'QRIS' : 'Tunai' }}</td>
                                <td class="text-end fw-bold text-iec text-nowrap">
                                    Rp {{ number_format((int) $tx->nominal, 0, ',', '.') }}
                                </td>
                                <td class="text-nowrap">
                                    {{ $payMoment ? \Carbon\Carbon::parse($payMoment)->timezone('Asia/Makassar')->format('d M Y, H.i') : '-' }}
                                </td>
                                <td>
                                    @include('partials.status-badge', ['status' => $tx->status, 'tone' => $tone, 'size' => 'sm'])
                                </td>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="lap-detail-btn js-open-owner-tx-detail"
                                        @if(!empty($tx->bukti_pembayaran))
                                            data-proof-url="{{ route('owner.verifikasi-pembayaran.transaksi.bukti', $tx->id) }}"
                                        @endif
                                        data-detail='@json($tx->detail_payload)'
                                    >
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        <span>Detail</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-iec-muted py-4">
                                    Belum ada transaksi pembayaran yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($transaksiTerbaru, 'total') && $transaksiTerbaru->total() > 0)
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top" style="border-color: #EDF3EF !important;">
                    <div class="small text-iec-muted">
                        Menampilkan {{ $transaksiTerbaru->firstItem() }} – {{ $transaksiTerbaru->lastItem() }} dari {{ $transaksiTerbaru->total() }} transaksi
                    </div>
                    @if($transaksiTerbaru->hasPages())
                        <div>{{ $transaksiTerbaru->links('pagination::bootstrap-5') }}</div>
                    @endif
                </div>
            @endif
        </section>

        <!-- 6. Ringkasan Waiting List -->
        <section class="lap-card" aria-label="Ringkasan Waiting List">
            <h2 class="lap-section-title">Ringkasan Waiting List</h2>
            @if($wlSummaryRows->isNotEmpty())
                <div class="lap-wl-list">
                    @foreach($wlSummaryRows as $row)
                        <div class="lap-wl-row">
                            <div class="lap-wl-name">{{ $row['nama'] }}</div>
                            <div class="lap-wl-track" aria-hidden="true">
                                <div class="lap-wl-fill" style="width: {{ $row['pct'] }}%;"></div>
                            </div>
                            <div class="lap-wl-count">{{ $row['count'] }} siswa</div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-iec-muted" style="font-size: 0.86rem;">Belum ada data kelompok kelas.</div>
            @endif
        </section>
    </div>

    <!-- Modal Detail Transaksi Pembayaran Owner (Bukti QRIS / Tunai, Verifikator, Riwayat Perbaikan) -->
    <div class="modal fade" id="ownerDetailTransaksiModal" tabindex="-1" aria-labelledby="ownerDetailTxLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold text-iec mb-0" id="ownerDetailTxLabel">Detail Transaksi Pembayaran</h5>
                        <div class="small text-iec-muted" id="ownerDetailTxSub">-</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" style="font-size: 0.87rem;">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="text-iec-muted small fw-bold text-uppercase mb-2">Informasi Transaksi</div>
                                <div class="mb-1"><strong>ID Transaksi:</strong> <span id="detKode">-</span></div>
                                <div class="mb-1"><strong>Nama Siswa:</strong> <span id="detNama">-</span></div>
                                <div class="mb-1"><strong>WhatsApp:</strong> <span id="detWa">-</span></div>
                                <div class="mb-1"><strong>Jalur Siswa:</strong> <span id="detJalur">-</span></div>
                                <div class="mb-1"><strong>Kelas &amp; Jadwal:</strong> <span id="detKelas">-</span></div>
                                <div class="mb-1"><strong>Jenis &amp; Metode:</strong> <span id="detJenisMetode">-</span></div>
                                <div class="mb-1"><strong>Nominal:</strong> <span id="detNominal" class="fw-bold text-iec">-</span></div>
                                <div class="mb-1"><strong>Tanggal Pembayaran:</strong> <span id="detTglBayar">-</span></div>
                                <div class="mb-0"><strong>Status:</strong> <span id="detStatus" class="fw-bold">-</span></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border h-100" style="background: #FAFDFB;">
                                <div class="text-iec-muted small fw-bold text-uppercase mb-2" id="detMethodHeading">Detail Verifikasi</div>
                                <div class="mb-1"><strong>Admin Verifikator:</strong> <span id="detVerifikator">-</span></div>
                                <div class="mb-1"><strong>Waktu Verifikasi:</strong> <span id="detWaktuVerif">-</span></div>

                                <div id="detQrisFields" class="mt-2 pt-2 border-top d-none">
                                    <div class="mb-1"><strong>Referensi Transaksi:</strong> <span id="detRefBsi">—</span></div>
                                    <div class="mb-2"><strong>Catatan:</strong> <span id="detCatatanQris">—</span></div>
                                    <div id="detProofWrap" class="text-center d-none">
                                        <img id="detProofImg" src="" alt="Bukti Pembayaran QRIS" style="max-width: 100%; max-height: 170px; border-radius: 8px; object-fit: contain; border: 1px solid #DCE8E1;">
                                        <div class="mt-2">
                                            <a id="detProofLink" href="#" target="_blank" class="btn btn-sm btn-iec-outline">
                                                <i class="bi bi-box-arrow-up-right me-1"></i>Lihat Bukti Penuh
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div id="detTunaiFields" class="mt-2 pt-2 border-top d-none">
                                    <div class="mb-1"><strong>Nomor Kuitansi:</strong> <span id="detKuitansi" class="fw-bold">—</span></div>
                                    <div class="mb-1"><strong>Petugas Penerima:</strong> <span id="detPenerimaTunai">—</span></div>
                                    <div class="mb-0"><strong>Catatan:</strong> <span id="detCatatanTunai">—</span></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border mb-3">
                        <div class="text-iec-muted small fw-bold text-uppercase mb-2">Riwayat Transaksi Siswa</div>
                        <div id="detAllTxList" class="small"></div>
                    </div>

                    <div class="p-3 rounded-3 border">
                        <div class="text-iec-muted small fw-bold text-uppercase mb-2">Riwayat Perubahan Status Pembayaran</div>
                        <div id="detHistoryList" class="small"></div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const periodeSel = document.getElementById('filter-periode');
        const periodRow = document.getElementById('ownerPeriodDateRow');
        const periodFields = document.querySelectorAll('.js-period-field');
        function syncPeriodFields() {
            if (!periodeSel) return;
            const mode = periodeSel.value;
            if (periodRow) {
                periodRow.classList.toggle('d-none', mode === '');
            }
            periodFields.forEach(function (el) {
                el.classList.toggle('d-none', el.getAttribute('data-period') !== mode);
            });
        }
        if (periodeSel) {
            periodeSel.addEventListener('change', syncPeriodFields);
            syncPeriodFields();
        }

        const modalEl = document.getElementById('ownerDetailTransaksiModal');
        if (!modalEl) return;

        function esc(str) {
            return String(str || '').replace(/[&<>"']/g, function (c) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
            });
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-open-owner-tx-detail');
            if (!btn) return;

            let data = {};
            try {
                data = JSON.parse(btn.getAttribute('data-detail') || '{}');
            } catch (err) {
                return;
            }

            document.getElementById('ownerDetailTxLabel').textContent = 'Detail Transaksi ' + (data.kode || '');
            document.getElementById('ownerDetailTxSub').textContent = (data.nama_siswa || '-') + ' • ' + (data.jalur || '-');
            document.getElementById('detKode').textContent = data.kode || '-';
            document.getElementById('detNama').textContent = data.nama_siswa || '-';
            document.getElementById('detWa').textContent = data.wa_siswa || '-';
            document.getElementById('detJalur').textContent = data.jalur || '-';
            document.getElementById('detKelas').textContent = (data.kelas || '-') + ' • ' + (data.jadwal || '-');
            document.getElementById('detJenisMetode').textContent = (data.jenis || '-') + ' • ' + (data.metode || '-');
            document.getElementById('detNominal').textContent = data.nominal || '-';
            document.getElementById('detTglBayar').textContent = (data.tanggal_bayar || '-') + ' ' + (data.waktu_bayar || '');
            document.getElementById('detStatus').textContent = data.status || '-';
            document.getElementById('detVerifikator').textContent = data.verifikator || '—';
            document.getElementById('detWaktuVerif').textContent = data.waktu_verifikasi || '—';

            const isTunai = String(data.metode || '').toLowerCase() === 'tunai';
            const qrisBox = document.getElementById('detQrisFields');
            const tunaiBox = document.getElementById('detTunaiFields');
            document.getElementById('detMethodHeading').textContent = isTunai ? 'Detail Pembayaran Tunai' : 'Detail Pembayaran QRIS';

            if (isTunai) {
                qrisBox.classList.add('d-none');
                tunaiBox.classList.remove('d-none');
                document.getElementById('detKuitansi').textContent = data.nomor_kuitansi || '—';
                document.getElementById('detPenerimaTunai').textContent = data.penerima_tunai || data.verifikator || '—';
                document.getElementById('detCatatanTunai').textContent = data.catatan || '—';
            } else {
                tunaiBox.classList.add('d-none');
                qrisBox.classList.remove('d-none');
                document.getElementById('detRefBsi').textContent = data.referensi_transaksi || '—';
                document.getElementById('detCatatanQris').textContent = data.catatan || '—';
                const proofWrap = document.getElementById('detProofWrap');
                if (data.proof_url) {
                    document.getElementById('detProofImg').src = data.proof_url;
                    document.getElementById('detProofLink').href = data.proof_url;
                    proofWrap.classList.remove('d-none');
                } else {
                    proofWrap.classList.add('d-none');
                }
            }

            const txListEl = document.getElementById('detAllTxList');
            const allTx = Array.isArray(data.all_transactions) ? data.all_transactions : [];
            if (allTx.length === 0) {
                txListEl.innerHTML = '<div class="text-iec-muted">Belum ada riwayat transaksi lain.</div>';
            } else {
                txListEl.innerHTML = allTx.map(function (t) {
                    const proofBtn = t.proof_url
                        ? ' <a href="' + esc(t.proof_url) + '" target="_blank" class="ms-1 text-iec fw-semibold">[Lihat Bukti]</a>'
                        : (t.kuitansi ? ' <span class="text-iec-muted">(' + esc(t.kuitansi) + ')</span>' : '');
                    return '<div class="py-1 border-bottom"><strong>' + esc(t.kode) + '</strong> &bull; ' + esc(t.jenis) + ' (' + esc(t.metode) + ') &bull; ' + esc(t.nominal) + ' &bull; <span class="fw-semibold">' + esc(t.status) + '</span> <span class="text-iec-muted">(' + esc(t.waktu) + ')</span>' + proofBtn + '</div>';
                }).join('');
            }

            const histEl = document.getElementById('detHistoryList');
            const hists = Array.isArray(data.histories) ? data.histories : [];
            if (hists.length === 0) {
                histEl.innerHTML = '<div class="text-iec-muted">Belum ada catatan perubahan status.</div>';
            } else {
                histEl.innerHTML = hists.map(function (h) {
                    return '<div class="py-1 border-bottom"><span class="text-iec-muted">' + esc(h.waktu) + '</span> &bull; <strong>' + esc(h.dari) + ' &rarr; ' + esc(h.ke) + '</strong> oleh <strong>' + esc(h.pelaku) + '</strong><div class="text-iec-muted">' + esc(h.catatan) + '</div></div>';
                }).join('');
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    })();
</script>
@endpush
