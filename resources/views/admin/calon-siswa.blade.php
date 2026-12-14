@extends('layouts.dashboard')

@section('title', $onlyPendingOwner ? 'Calon Siswa Menunggu Keputusan Owner — Admin IEC' : 'Data Calon Siswa — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@push('styles')
<style>
    .cs-wrap {
        width: 100%;
        max-width: 1260px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 1.05rem;
    }

    /* 1. Header Modern Hijau IEC (Ringkas, Tidak Terlalu Tinggi) */
    .cs-header {
        border-radius: 16px;
        background: linear-gradient(112deg, #06523A 0%, #097A4A 68%, #0E8F58 100%);
        color: #FFFFFF;
        padding: 1.15rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        box-shadow: 0 4px 14px rgba(6, 82, 58, 0.14);
    }

    .cs-header-title {
        font-size: clamp(1.25rem, 1.4vw + 0.85rem, 1.55rem);
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.2;
        margin: 0 0 0.22rem 0;
        color: #FFFFFF;
    }

    .cs-header-sub {
        font-size: 0.86rem;
        color: rgba(236, 253, 245, 0.9);
        margin: 0;
        line-height: 1.4;
    }

    /* 2. Tab Navigasi */
    .cs-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 14px;
        padding: 0.45rem;
        width: fit-content;
        max-width: 100%;
    }

    .cs-tab {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.5rem 1rem;
        border-radius: 10px;
        font-size: 0.87rem;
        font-weight: 700;
        color: #46584E;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .cs-tab:hover {
        background: #EEF8F2;
        color: #097A4A;
    }

    .cs-tab.active {
        background: #097A4A;
        color: #FFFFFF;
    }

    .cs-tab-count {
        font-size: 0.74rem;
        font-weight: 800;
        padding: 0.12rem 0.5rem;
        border-radius: 999px;
        background: rgba(9, 122, 74, 0.12);
        color: #097A4A;
    }

    .cs-tab.active .cs-tab-count {
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF;
    }

    /* 3. Bar Pencarian & Filter Satu Baris */
    .cs-filter-bar {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 14px;
        padding: 0.9rem 1.05rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem;
    }

    .cs-search-wrap {
        flex: 1 1 260px;
        position: relative;
        min-width: 0;
    }

    .cs-search-wrap input {
        padding-left: 2.3rem;
        min-height: 42px;
        font-size: 0.88rem;
    }

    .cs-search-icon {
        position: absolute;
        left: 0.8rem;
        top: 50%;
        transform: translateY(-50%);
        color: #64748B;
        pointer-events: none;
        display: inline-flex;
    }

    .cs-status-wrap {
        flex: 0 1 240px;
        min-width: 190px;
    }

    .cs-status-wrap select {
        min-height: 42px;
        font-size: 0.88rem;
    }

    .cs-filter-actions {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        flex-shrink: 0;
    }

    .cs-btn-apply {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 42px;
        padding: 0.5rem 1.15rem;
        border-radius: 10px;
        background: #097A4A;
        border: 1px solid #097A4A;
        color: #FFFFFF;
        font-size: 0.88rem;
        font-weight: 700;
        transition: background-color 0.15s ease;
    }

    .cs-btn-apply:hover,
    .cs-btn-apply:focus-visible {
        background: #07633C;
        border-color: #07633C;
        color: #FFFFFF;
    }

    .cs-btn-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 42px;
        padding: 0.5rem 1rem;
        border-radius: 10px;
        background: #FFFFFF;
        border: 1px solid #CFDAD3;
        color: #334155;
        font-size: 0.88rem;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .cs-btn-reset:hover,
    .cs-btn-reset:focus-visible {
        background: #F4FAF6;
        border-color: #097A4A;
        color: #097A4A;
    }

    /* 4. Enam Kartu Statistik Compact */
    .cs-stats-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0.75rem;
    }

    .cs-stat-card {
        border-radius: 14px;
        padding: 0.85rem 0.95rem;
        border: 1px solid #E3ECE6;
        background: #FFFFFF;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.35rem;
        min-width: 0;
    }

    .cs-stat-card--green  { background: #EFFAF3; border-color: #D5ECE0; }
    .cs-stat-card--yellow { background: #FFFBF0; border-color: #F4E2B6; }
    .cs-stat-card--cream  { background: #FDF7EC; border-color: #F3E4C6; }
    .cs-stat-card--blue   { background: #EFF5FE; border-color: #D4E4FA; }
    .cs-stat-card--red    { background: #FFF5F5; border-color: #F5CCCC; }
    .cs-stat-card--mint   { background: #ECF8F2; border-color: #D1EAD9; }

    .cs-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    .cs-stat-label {
        font-size: 0.74rem;
        font-weight: 700;
        color: #46584E;
        line-height: 1.25;
    }

    .cs-stat-icon {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
        background: rgba(255, 255, 255, 0.78);
        color: #097A4A;
    }

    .cs-stat-card--yellow .cs-stat-icon,
    .cs-stat-card--cream .cs-stat-icon { color: #B45309; }
    .cs-stat-card--blue .cs-stat-icon  { color: #1D4ED8; }
    .cs-stat-card--red .cs-stat-icon   { color: #B91C1C; }

    .cs-stat-val {
        font-size: 1.45rem;
        font-weight: 800;
        color: #132A3A;
        line-height: 1.1;
    }

    .cs-stat-card--red .cs-stat-val { color: #B91C1C; }

    /* 5. Informasi Kewenangan (Hijau Pastel Ringkas) */
    .cs-authority-note {
        background: #EFF9F3;
        border: 1px solid #D3EAE0;
        border-radius: 12px;
        padding: 0.68rem 1rem;
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 0.82rem;
        color: #1F4432;
        line-height: 1.45;
    }

    .cs-authority-note i {
        color: #097A4A;
        font-size: 0.98rem;
        flex-shrink: 0;
    }

    /* 6. Kartu Tabel 10 Kolom */
    .cs-table-card {
        background: #FFFFFF;
        border: 1px solid #E1ECE5;
        border-radius: 16px;
        padding: 1.15rem 1.25rem;
        box-shadow: 0 3px 12px rgba(19, 42, 31, 0.03);
    }

    .cs-table-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 0.85rem;
    }

    .cs-table-title {
        font-size: 0.98rem;
        font-weight: 800;
        color: #132A3A;
        margin: 0;
    }

    .cs-table {
        font-size: 0.84rem;
        min-width: 1060px;
    }

    .cs-table thead th {
        font-size: 0.76rem;
        font-weight: 700;
        white-space: nowrap;
        padding: 10px 11px;
    }

    .cs-table tbody td {
        padding: 10px 11px;
        vertical-align: middle;
        border-bottom: 1px solid #EDF3EF;
    }

    /* 8. Tombol Ikon Mata (Lihat Detail) */
    .cs-eye-btn {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        border: 1px solid #D4E4DB;
        background: #FFFFFF;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .cs-eye-btn:hover,
    .cs-eye-btn:focus-visible {
        background: #EAF7EF;
        border-color: #097A4A;
        color: #064E3B;
    }

    /* Responsive Breakpoints */
    @media (max-width: 1199.98px) {
        .cs-stats-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .cs-header {
            padding: 1rem 1.1rem;
        }

        .cs-tabs {
            width: 100%;
        }

        .cs-tab {
            flex: 1 1 auto;
            justify-content: center;
        }

        .cs-filter-bar {
            flex-direction: column;
            align-items: stretch;
        }

        .cs-search-wrap,
        .cs-status-wrap {
            flex: 1 1 auto;
            width: 100%;
            min-width: 0;
        }

        .cs-filter-actions {
            width: 100%;
        }

        .cs-btn-apply,
        .cs-btn-reset {
            flex: 1 1 0;
        }

        .cs-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.65rem;
        }

        .cs-table-card {
            padding: 1rem 0.9rem;
        }
    }
</style>
@endpush

@section('content')
    <div class="cs-wrap">
        <!-- 1. HEADER HALAMAN -->
        <section class="cs-header" aria-label="Header Data Calon Siswa">
            <div>
                <h1 class="cs-header-title">{{ $onlyPendingOwner ? 'Calon Siswa Menunggu Keputusan Owner' : 'Data Calon Siswa' }}</h1>
                <p class="cs-header-sub">
                    @if($onlyPendingOwner)
                        Daftar calon siswa yang menunggu keputusan penempatan kelas, level, dan jadwal dari Owner IEC.
                    @else
                        Pantau data pendaftaran calon siswa, status penempatan oleh Owner, dan status pembayaran secara terpisah.
                    @endif
                </p>
            </div>
        </section>

        <!-- 2. TAB DATA CALON SISWA -->
        <nav class="cs-tabs" aria-label="Kategori Data Calon Siswa">
            <a href="{{ route('admin.calon-siswa') }}" class="cs-tab {{ !$onlyPendingOwner ? 'active' : '' }}">
                <span>Semua Calon Siswa</span>
                <span class="cs-tab-count">{{ $totalPendaftar }}</span>
            </a>
            <a href="{{ route('admin.calon-siswa', ['filter' => 'menunggu_owner']) }}" class="cs-tab {{ $onlyPendingOwner ? 'active' : '' }}">
                <span>Menunggu Keputusan Owner</span>
                <span class="cs-tab-count">{{ $menungguOwnerCount }}</span>
            </a>
        </nav>

        <!-- 3. BAGIAN PENCARIAN DAN FILTER (SATU BARIS, TANPA EXPORT) -->
        <form method="GET" action="{{ route('admin.calon-siswa') }}" class="cs-filter-bar" role="search">
            @if($onlyPendingOwner)
                <input type="hidden" name="filter" value="menunggu_owner">
            @endif

            <div class="cs-search-wrap">
                <span class="cs-search-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </span>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    class="form-control iec-input"
                    placeholder="Cari nama atau nomor WhatsApp..."
                    aria-label="Cari nama atau nomor WhatsApp"
                >
            </div>

            @if(!$onlyPendingOwner)
                <div class="cs-status-wrap">
                    <select name="status" class="form-select iec-select" aria-label="Filter status calon siswa">
                        <option value="">Semua Status</option>
                        @foreach([
                            'Menunggu Penempatan Owner',
                            'Menunggu Pembayaran',
                            'Menunggu Verifikasi Pembayaran',
                            'Menunggu Konfirmasi Owner',
                            'Perlu Perbaikan Pembayaran',
                            'Menunggu dalam Waiting List',
                            'Ditempatkan',
                        ] as $st)
                            <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="cs-filter-actions">
                <button type="submit" class="cs-btn-apply">
                    <!-- Lucide filter icon (15px) -->
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    <span>Terapkan</span>
                </button>
                <a href="{{ route('admin.calon-siswa', $onlyPendingOwner ? ['filter' => 'menunggu_owner'] : []) }}" class="cs-btn-reset">
                    <!-- Lucide rotate-ccw icon (15px) -->
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    <span>Reset</span>
                </a>
            </div>
        </form>

        <!-- 4. ENAM KARTU STATISTIK COMPACT -->
        <section class="cs-stats-grid" aria-label="Ringkasan Statistik Calon Siswa">
            <div class="cs-stat-card cs-stat-card--green">
                <div class="cs-stat-top">
                    <span class="cs-stat-label">Total Pendaftar</span>
                    <span class="cs-stat-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                </div>
                <div class="cs-stat-val">{{ $totalPendaftar }}</div>
            </div>

            <div class="cs-stat-card cs-stat-card--yellow">
                <div class="cs-stat-top">
                    <span class="cs-stat-label">Menunggu Owner</span>
                    <span class="cs-stat-icon" aria-hidden="true"><i class="bi bi-person-check"></i></span>
                </div>
                <div class="cs-stat-val">{{ $menungguOwnerCount }}</div>
            </div>

            <div class="cs-stat-card cs-stat-card--cream">
                <div class="cs-stat-top">
                    <span class="cs-stat-label">Menunggu Bayar</span>
                    <span class="cs-stat-icon" aria-hidden="true"><i class="bi bi-wallet2"></i></span>
                </div>
                <div class="cs-stat-val">{{ $menungguPembayaranCount }}</div>
            </div>

            <div class="cs-stat-card cs-stat-card--blue">
                <div class="cs-stat-top">
                    <span class="cs-stat-label">Menunggu Verifikasi</span>
                    <span class="cs-stat-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                </div>
                <div class="cs-stat-val">{{ $menungguVerifikasiCount }}</div>
            </div>

            <div class="cs-stat-card cs-stat-card--red">
                <div class="cs-stat-top">
                    <span class="cs-stat-label">Perlu Perbaikan</span>
                    <span class="cs-stat-icon" aria-hidden="true"><i class="bi bi-exclamation-circle"></i></span>
                </div>
                <div class="cs-stat-val">{{ $perluPerbaikanCount }}</div>
            </div>

            <div class="cs-stat-card cs-stat-card--mint">
                <div class="cs-stat-top">
                    <span class="cs-stat-label">Resmi Waiting List</span>
                    <span class="cs-stat-icon" aria-hidden="true"><i class="bi bi-list-check"></i></span>
                </div>
                <div class="cs-stat-val">{{ $waitingListCount }}</div>
            </div>
        </section>

        <!-- 5. INFORMASI KEWENANGAN -->
        <div class="cs-authority-note">
            <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
            <span>Penetapan jenis kelas, level, dan kelompok jadwal merupakan kewenangan <strong>Owner IEC</strong>. Admin memantau data dan status calon siswa serta menjalankan pemeriksaan awal sesuai tugas Admin.</span>
        </div>

        <!-- 6. TABEL DATA CALON SISWA (10 KOLOM TERPISAH, READ-ONLY + IKON MATA) -->
        <section class="cs-table-card" aria-label="Tabel Data Calon Siswa">
            <div class="cs-table-head">
                <h2 class="cs-table-title">
                    {{ $onlyPendingOwner ? 'Daftar Calon Siswa Menunggu Keputusan Owner' : 'Daftar Calon Siswa' }}
                    <span class="text-iec-muted fw-semibold">({{ $pendaftarans->total() }})</span>
                </h2>
            </div>

            <div class="table-responsive iec-table-wrap">
                <table class="iec-table cs-table">
                    <thead>
                        <tr>
                            <th style="width: 44px;">No</th>
                            <th>Nama Calon Siswa</th>
                            <th>Nomor WhatsApp</th>
                            <th>Jenjang Pendidikan</th>
                            <th>Riwayat Kursus</th>
                            <th>Preferensi Hari &amp; Waktu</th>
                            <th>Status Tes Penempatan</th>
                            <th>Status Penempatan</th>
                            <th>Status Pembayaran</th>
                            <th class="text-center" style="width: 68px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendaftarans as $idx => $p)
                            @php
                                $rowNum = $pendaftarans->firstItem() + $idx;
                                $nama = $p->siswa ? $p->siswa->nama : '-';
                                $wa = $p->siswa ? $p->siswa->no_whatsapp : '-';
                                $lvl = ($p->kelas && $p->kelas->level) ? $p->kelas->level : $p->level;
                                $kelompokInfo = ($p->has_owner_complete && $lvl)
                                    ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level)
                                    : null;
                                $detailRows = [
                                    ['label' => 'Nama Calon Siswa', 'value' => $nama],
                                    ['label' => 'Nomor WhatsApp', 'value' => $wa],
                                    ['label' => 'Jenjang Pendidikan', 'value' => $p->jenjang_pendidikan ?: '-'],
                                    ['label' => 'Riwayat Kursus', 'value' => $p->riwayat_kursus ?: '-'],
                                    ['label' => 'Preferensi Hari & Waktu', 'value' => $p->preferensi_jadwal ?: '-'],
                                    ['label' => 'Status Tes Penempatan', 'value' => $p->status_tes_penempatan],
                                    ['label' => 'Status Penempatan', 'value' => $p->status_penempatan_owner . ($kelompokInfo ? ' (' . $kelompokInfo . ')' : '')],
                                    ['label' => 'Status Pembayaran', 'value' => $p->status_pembayaran_label],
                                ];
                            @endphp
                            <tr>
                                <td class="text-iec-muted fw-semibold">{{ $rowNum }}</td>
                                <td class="fw-semibold text-dark">{{ $nama }}</td>
                                <td class="text-nowrap">{{ $wa }}</td>
                                <td>{{ $p->jenjang_pendidikan ?: '-' }}</td>
                                <td>{{ $p->riwayat_kursus ?: '-' }}</td>
                                <td>{{ $p->preferensi_jadwal ?: '-' }}</td>
                                <td>
                                    @include('partials.status-badge', ['status' => $p->status_tes_penempatan, 'size' => 'sm'])
                                </td>
                                <td>
                                    <div>
                                        @include('partials.status-badge', [
                                            'status' => $p->status_penempatan_owner,
                                            'tone' => $p->has_owner_complete ? 'green' : 'yellow',
                                            'size' => 'sm',
                                        ])
                                    </div>
                                    @if($kelompokInfo)
                                        <div class="text-iec-muted mt-1" style="font-size: 0.72rem;">{{ $kelompokInfo }}</div>
                                    @endif
                                </td>
                                <td>
                                    @include('partials.status-badge', ['status' => $p->status_pembayaran_label, 'size' => 'sm'])
                                </td>
                                <td class="text-center">
                                    <button
                                        type="button"
                                        class="cs-eye-btn js-iec-detail"
                                        title="Lihat Detail"
                                        aria-label="Lihat Detail {{ $nama }}"
                                        data-detail-title="Detail Calon Siswa"
                                        data-detail-rows='@json($detailRows)'
                                    >
                                        <!-- Lucide eye icon (17px) -->
                                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">
                                    <div class="iec-empty-state">
                                        <i class="bi bi-people" aria-hidden="true"></i>
                                        <p>
                                            @if($onlyPendingOwner)
                                                Tidak ada calon siswa yang menunggu keputusan penempatan Owner.
                                            @elseif($statusFilter !== '' || $search !== '')
                                                Tidak ada data calon siswa yang sesuai dengan filter
                                                @if($statusFilter !== '') status <strong>{{ $statusFilter }}</strong>@endif
                                                @if($search !== '') pencarian <strong>"{{ $search }}"</strong>@endif.
                                            @else
                                                Belum ada data calon siswa yang terdaftar.
                                            @endif
                                        </p>
                                        @if($statusFilter !== '' || $search !== '')
                                            <a href="{{ route('admin.calon-siswa', $onlyPendingOwner ? ['filter' => 'menunggu_owner'] : []) }}" class="cs-btn-reset">Reset Filter</a>
                                        @else
                                            <a href="{{ route('admin.dashboard') }}" class="cs-btn-reset">Kembali ke Dashboard</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($pendaftarans->hasPages())
                <div class="d-flex justify-content-end mt-3">
                    {{ $pendaftarans->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </section>
    </div>
@endsection
