@extends('layouts.dashboard')

@section('title', 'Waiting List — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@push('styles')
<style>
    .wl-wrap {
        display: flex;
        flex-direction: column;
        gap: 1.05rem;
    }

    /* 1. Banner Header Hijau IEC */
    .wl-banner {
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, #065F3E 0%, #097A4A 60%, #10945C 100%);
        border-radius: 18px;
        padding: 1.2rem 1.5rem;
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        box-shadow: 0 8px 24px rgba(6, 95, 62, 0.14);
    }

    .wl-banner-left {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 0.9rem;
        min-width: 0;
    }

    .wl-banner-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.25);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .wl-banner-title {
        font-size: 1.35rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        margin: 0 0 0.15rem;
        color: #FFFFFF;
    }

    .wl-banner-sub {
        font-size: 0.84rem;
        color: rgba(255, 255, 255, 0.9);
        margin: 0;
        max-width: 660px;
    }

    .wl-banner-art {
        position: absolute;
        right: 0;
        bottom: 0;
        height: 100%;
        width: 280px;
        pointer-events: none;
        z-index: 1;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        opacity: 0.9;
    }

    .wl-banner-art svg {
        height: 100%;
        width: auto;
        display: block;
    }

    /* 2. 4 Kartu Statistik Pastel */
    .wl-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .wl-stat-card {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        border-radius: 14px;
        padding: 0.95rem 1.05rem;
        border: 1px solid transparent;
        text-decoration: none;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        min-width: 0;
    }

    .wl-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.06);
    }

    .wl-stat-card--green { background: #ECFDF5; border-color: #C7F0DC; }
    .wl-stat-card--yellow { background: #FFFBEB; border-color: #FDE68A; }
    .wl-stat-card--blue { background: #EFF6FF; border-color: #BFDBFE; }
    .wl-stat-card--mint { background: #F0FDF4; border-color: #BBF7D0; }

    .wl-stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .wl-stat-card--green .wl-stat-icon { background: #D1FAE5; color: #047857; }
    .wl-stat-card--yellow .wl-stat-icon { background: #FEF3C7; color: #B45309; }
    .wl-stat-card--blue .wl-stat-icon { background: #DBEAFE; color: #1D4ED8; }
    .wl-stat-card--mint .wl-stat-icon { background: #DCFCE7; color: #15803D; }

    .wl-stat-label {
        font-size: 0.77rem;
        font-weight: 700;
        color: #334155;
        line-height: 1.25;
        margin-bottom: 0.12rem;
    }

    .wl-stat-num {
        font-size: 1.48rem;
        font-weight: 800;
        line-height: 1.1;
        color: #0F172A;
    }

    .wl-stat-hint {
        font-size: 0.7rem;
        color: #64748B;
        margin-top: 2px;
    }

    /* 3. Strip Ringkas Kelas Terbuka */
    .wl-classes-strip {
        background: #FFFFFF;
        border: 1px solid #E2ECE6;
        border-radius: 14px;
        padding: 0.75rem 1rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
    }

    .wl-class-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.32rem 0.72rem;
        border-radius: 999px;
        background: #F3FAF6;
        border: 1px solid #CDE8D7;
        color: #16402B;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .wl-class-chip:hover,
    .wl-class-chip.active {
        background: #097A4A;
        border-color: #097A4A;
        color: #FFFFFF;
    }

    .wl-class-chip .wl-chip-count {
        background: rgba(9, 122, 74, 0.12);
        color: #065F3E;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
    }

    .wl-class-chip:hover .wl-chip-count,
    .wl-class-chip.active .wl-chip-count {
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF;
    }

    /* 4. Bar Filter 1 Baris */
    .wl-filter-bar {
        background: #FFFFFF;
        border: 1px solid #E2ECE6;
        border-radius: 14px;
        padding: 0.72rem 0.9rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.6rem;
    }

    .wl-search {
        position: relative;
        flex: 1.35 1 200px;
        min-width: 170px;
    }

    .wl-search-icon {
        position: absolute;
        left: 0.78rem;
        top: 50%;
        transform: translateY(-50%);
        color: #64748B;
        pointer-events: none;
        display: inline-flex;
    }

    .wl-search input {
        padding-left: 2.25rem;
        height: 38px;
        font-size: 0.84rem;
        border-radius: 10px;
    }

    .wl-select {
        flex: 1 1 170px;
        min-width: 150px;
        height: 38px;
        font-size: 0.83rem;
        border-radius: 10px;
    }

    .wl-filter-btns {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        flex-shrink: 0;
    }

    .wl-btn-apply {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 38px;
        padding: 0 0.95rem;
        border-radius: 10px;
        background: #097A4A;
        border: 1px solid #097A4A;
        color: #FFFFFF;
        font-size: 0.83rem;
        font-weight: 700;
    }

    .wl-btn-apply:hover {
        background: #07633C;
        color: #FFFFFF;
    }

    .wl-btn-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 38px;
        padding: 0 0.85rem;
        border-radius: 10px;
        background: #FFFFFF;
        border: 1px solid #D3E2DA;
        color: #334155;
        font-size: 0.83rem;
        font-weight: 600;
        text-decoration: none;
    }

    .wl-btn-reset:hover {
        background: #F4FAF6;
        border-color: #097A4A;
        color: #097A4A;
    }

    /* 5. Catatan SAW 1 Baris */
    .wl-saw-note {
        background: #F4FBF7;
        border: 1px solid #D5EBDF;
        border-radius: 12px;
        padding: 0.65rem 0.95rem;
        font-size: 0.81rem;
        color: #1E4632;
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }

    /* 6. Tab & Tabel Penuh */
    .wl-main-card {
        background: #FFFFFF;
        border: 1px solid #E2ECE6;
        border-radius: 16px;
        padding: 1rem 1.15rem 1.15rem;
        box-shadow: 0 3px 12px rgba(19, 42, 31, 0.03);
    }

    .wl-tabs-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        border-bottom: 1px solid #E7F0EA;
        padding-bottom: 0.75rem;
        margin-bottom: 0.85rem;
    }

    .wl-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
    }

    .wl-tab-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.44rem 0.88rem;
        border-radius: 10px;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        color: #475569;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        transition: all 0.15s ease;
    }

    .wl-tab-link:hover {
        border-color: #097A4A;
        color: #097A4A;
        background: #F0FAF4;
    }

    .wl-tab-link.active {
        background: #097A4A;
        border-color: #097A4A;
        color: #FFFFFF;
    }

    .wl-tab-count {
        font-size: 0.72rem;
        padding: 1px 7px;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.08);
        color: inherit;
    }

    .wl-tab-link.active .wl-tab-count {
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF;
    }

    .wl-rank-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 26px;
        padding: 0 8px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        background: #ECFDF5;
        color: #065F3E;
        border: 1px solid #BBF7D0;
    }

    .wl-rank-pill--top {
        background: #FEF3C7;
        color: #92400E;
        border-color: #FDE68A;
    }

    .wl-btn-eye {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid #D3E2DA;
        background: #FFFFFF;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .wl-btn-eye:hover {
        background: #EFF9F3;
        border-color: #097A4A;
        color: #097A4A;
    }

    @media (max-width: 1199.98px) {
        .wl-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .wl-banner-art {
            display: none;
        }

        .wl-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.65rem;
        }

        .wl-filter-bar {
            flex-direction: column;
            align-items: stretch;
        }

        .wl-search,
        .wl-select,
        .wl-filter-btns {
            width: 100%;
            flex: 1 1 auto;
        }

        .wl-btn-apply,
        .wl-btn-reset {
            flex: 1 1 0;
        }
    }
</style>
@endpush

@section('content')
    <div class="wl-wrap">
        <!-- 1. HEADER HALAMAN -->
        <section class="wl-banner" aria-label="Header Waiting List">
            <div class="wl-banner-left">
                <div class="wl-banner-icon" aria-hidden="true"><i class="bi bi-list-check"></i></div>
                <div class="min-w-0">
                    <h1 class="wl-banner-title">Waiting List</h1>
                    <p class="wl-banner-sub">Pantau antrean resmi siswa terverifikasi, siswa menunggu pembayaran DP, daftar minat, dan kapasitas kelas terbuka IEC.</p>
                </div>
            </div>
            <div class="wl-banner-art" aria-hidden="true">
                <svg viewBox="0 0 280 100" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
                    <path d="M10 100C65 76 130 74 195 88C235 96 260 82 280 70V100H10Z" fill="#0A5C3B" opacity="0.6"/>
                    <path d="M210 100V28L216 14L220 4L224 14L230 28V100H210Z" fill="#D1FAE5" opacity="0.85"/>
                    <circle cx="220" cy="43" r="5" fill="#FEF3C7"/>
                    <g transform="translate(142, 62)">
                        <rect x="0" y="5" width="46" height="26" rx="5" fill="#DC2626"/>
                        <rect x="4" y="9" width="10" height="7" rx="1.5" fill="#FEE2E2"/>
                        <rect x="17" y="9" width="10" height="7" rx="1.5" fill="#FEE2E2"/>
                        <rect x="30" y="9" width="11" height="7" rx="1.5" fill="#FEE2E2"/>
                        <circle cx="11" cy="32" r="4" fill="#1E293B"/>
                        <circle cx="35" cy="32" r="4" fill="#1E293B"/>
                    </g>
                </svg>
            </div>
        </section>

        @include('partials.flash-alerts')

        <!-- 2. EMPAT KARTU STATISTIK PASTEL -->
        <section class="wl-stats-grid" aria-label="Ringkasan Waiting List">
            <a href="{{ route('admin.waiting-list', ['tab' => 'resmi', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter]) }}" class="wl-stat-card wl-stat-card--green">
                <div class="wl-stat-icon" aria-hidden="true"><i class="bi bi-people-fill"></i></div>
                <div class="min-w-0">
                    <div class="wl-stat-label">Waiting List Resmi</div>
                    <div class="wl-stat-num">{{ $statWlResmi }}</div>
                    <div class="wl-stat-hint">DP terverifikasi &bull; siap SAW</div>
                </div>
            </a>

            <a href="{{ route('admin.waiting-list', ['tab' => 'menunggu_dp', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter]) }}" class="wl-stat-card wl-stat-card--yellow">
                <div class="wl-stat-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></div>
                <div class="min-w-0">
                    <div class="wl-stat-label">Menunggu Pembayaran DP</div>
                    <div class="wl-stat-num">{{ $statMenungguDp }}</div>
                    <div class="wl-stat-hint">Sudah ditetapkan Owner</div>
                </div>
            </a>

            <a href="{{ route('admin.waiting-list', ['tab' => 'daftar_minat', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter]) }}" class="wl-stat-card wl-stat-card--blue">
                <div class="wl-stat-icon" aria-hidden="true"><i class="bi bi-bookmark-star"></i></div>
                <div class="min-w-0">
                    <div class="wl-stat-label">Daftar Minat (Non-SAW)</div>
                    <div class="wl-stat-num">{{ $statDaftarMinat }}</div>
                    <div class="wl-stat-hint">Tunggu buka kelas (min. 5)</div>
                </div>
            </a>

            <a href="{{ route('admin.data-kelas') }}" class="wl-stat-card wl-stat-card--mint">
                <div class="wl-stat-icon" aria-hidden="true"><i class="bi bi-door-open"></i></div>
                <div class="min-w-0">
                    <div class="wl-stat-label">Kelas Terbuka</div>
                    <div class="wl-stat-num">{{ $statKelasTerbuka }}</div>
                    <div class="wl-stat-hint">Menerima siswa (maks. 13)</div>
                </div>
            </a>
        </section>

        <!-- 3. STRIP RINGKAS KELAS TERBUKA & KAPASITAS -->
        <section class="wl-classes-strip" aria-label="Kelas Terbuka IEC">
            @if($selectedKelasInfo)
                <div class="d-flex flex-wrap align-items-center gap-2" style="font-size: 0.83rem;">
                    <span class="badge bg-success-subtle text-success fw-bold px-2 py-1">Kelas Terbuka</span>
                    <strong class="text-dark">{{ $selectedKelasInfo['nama'] }}</strong>
                    <span class="text-iec-muted">&bull; {{ $selectedKelasInfo['jadwal'] }}</span>
                    <span class="text-dark fw-semibold">&bull; {{ $selectedKelasInfo['aktif'] }} / {{ $selectedKelasInfo['kuota'] }} siswa</span>
                    <span class="text-iec fw-bold">({{ $selectedKelasInfo['sisa'] }} kursi kosong)</span>
                    <span class="text-iec-muted">&bull; Usia {{ $selectedKelasInfo['usia_text'] }}</span>
                </div>
                <a href="{{ route('admin.proses-saw', ['kelas_id' => $selectedKelasInfo['id']]) }}" class="btn btn-sm btn-iec fw-semibold">
                    <i class="bi bi-calculator me-1" aria-hidden="true"></i>Hitung SAW
                </a>
            @else
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fw-bold text-iec-muted text-uppercase me-1">Kelas Terbuka:</span>
                    @forelse($openClasses as $oc)
                        <a href="{{ route('admin.waiting-list', ['tab' => $activeTab, 'level_id' => $oc['level_id'], 'jadwal_id' => $oc['jadwal_id']]) }}"
                           class="wl-class-chip {{ (string) $levelFilter === (string) $oc['level_id'] && (string) $jadwalFilter === (string) $oc['jadwal_id'] ? 'active' : '' }}">
                            <span>{{ $oc['nama'] }}</span>
                            <span class="wl-chip-count">{{ $oc['aktif'] }}/{{ $oc['kuota'] }} &bull; {{ $oc['sisa'] }} kosong</span>
                        </a>
                    @empty
                        <span class="small text-iec-muted">Belum ada kelompok kelas terbuka saat ini.</span>
                    @endforelse
                </div>
                <a href="{{ route('admin.data-kelas') }}" class="small fw-semibold text-iec text-decoration-none">
                    Lihat Data Kelas &rarr;
                </a>
            @endif
        </section>

        <!-- 4. BAR FILTER 1 BARIS -->
        <form method="GET" action="{{ route('admin.waiting-list') }}" class="wl-filter-bar" role="search">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="wl-search">
                <span class="wl-search-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </span>
                <input type="text" name="q" value="{{ $search }}" class="form-control iec-input" placeholder="Cari nama siswa atau nomor WhatsApp..." aria-label="Cari nama siswa">
            </div>

            <select name="level_id" class="form-select iec-select wl-select" aria-label="Filter kategori kelas">
                <option value="">Semua Kategori Kelas</option>
                @foreach($levels as $lvl)
                    <option value="{{ $lvl->id }}" {{ (string) $levelFilter === (string) $lvl->id ? 'selected' : '' }}>
                        {{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}
                    </option>
                @endforeach
            </select>

            <select name="jadwal_id" class="form-select iec-select wl-select" aria-label="Filter jadwal">
                <option value="">Semua Jadwal</option>
                @foreach($jadwals as $jdw)
                    <option value="{{ $jdw->id }}" {{ (string) $jadwalFilter === (string) $jdw->id ? 'selected' : '' }}>
                        {{ $jdw->deskripsi }}
                    </option>
                @endforeach
            </select>

            <div class="wl-filter-btns">
                <button type="submit" class="wl-btn-apply">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    <span>Terapkan</span>
                </button>
                <a href="{{ route('admin.waiting-list', ['tab' => $activeTab]) }}" class="wl-btn-reset">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    <span>Reset</span>
                </a>
            </div>
        </form>

        <!-- 5. CATATAN SINGKAT ATURAN PRIORITAS SAW -->
        <div class="wl-saw-note">
            <i class="bi bi-info-circle-fill text-iec" aria-hidden="true"></i>
            <span>
                <strong>Catatan Prioritas SAW:</strong> Siswa yang paling dulu mendaftar belum tentu berada di urutan teratas — prioritas penempatan ditentukan oleh perhitungan kriteria <strong>SAW</strong> (Lama Menunggu, Kecocokan Jadwal, dan Ketersediaan Guru) khusus bagi siswa di <strong>Waiting List Resmi</strong>.
            </span>
        </div>

        <!-- 6. TAB NAVIGASI + 1 TABEL PENUH (FULL-WIDTH) -->
        <section class="wl-main-card" aria-label="Tabel Waiting List">
            <div class="wl-tabs-head">
                <div class="wl-tabs" role="tablist">
                    <a href="{{ route('admin.waiting-list', ['tab' => 'resmi', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'q' => $search]) }}"
                       class="wl-tab-link {{ $activeTab === 'resmi' ? 'active' : '' }}" role="tab">
                        <i class="bi bi-check-circle" aria-hidden="true"></i>
                        <span>Waiting List Resmi</span>
                        <span class="wl-tab-count">{{ $waitingLists->count() }}</span>
                    </a>
                    <a href="{{ route('admin.waiting-list', ['tab' => 'menunggu_dp', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'q' => $search]) }}"
                       class="wl-tab-link {{ $activeTab === 'menunggu_dp' ? 'active' : '' }}" role="tab">
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        <span>Menunggu Pembayaran DP</span>
                        <span class="wl-tab-count">{{ $menungguDpList->count() }}</span>
                    </a>
                    <a href="{{ route('admin.waiting-list', ['tab' => 'daftar_minat', 'level_id' => $levelFilter, 'jadwal_id' => $jadwalFilter, 'q' => $search]) }}"
                       class="wl-tab-link {{ $activeTab === 'daftar_minat' ? 'active' : '' }}" role="tab">
                        <i class="bi bi-bookmark" aria-hidden="true"></i>
                        <span>Daftar Minat</span>
                        <span class="wl-tab-count">{{ $openingWaitingLists->count() }}</span>
                    </a>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.proses-saw', $selectedKelasInfo ? ['kelas_id' => $selectedKelasInfo['id']] : []) }}" class="btn btn-sm btn-iec fw-semibold">
                        <i class="bi bi-bar-chart me-1" aria-hidden="true"></i>Buka Pengurutan Prioritas
                    </a>
                    <a href="{{ route('admin.penempatan-siswa', $selectedKelasInfo ? ['kelas_id' => $selectedKelasInfo['id']] : []) }}" class="btn btn-sm btn-iec-outline fw-semibold">
                        <i class="bi bi-mortarboard me-1" aria-hidden="true"></i>Buka Penempatan Siswa
                    </a>
                </div>
            </div>

            @if($activeTab === 'resmi')
                <div class="table-responsive iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th style="width: 115px;">Peringkat SAW</th>
                                <th>Nama Calon Siswa</th>
                                <th>Kelompok &amp; Jadwal</th>
                                <th>Lama Menunggu</th>
                                <th class="iec-num">Nilai SAW</th>
                                <th>Status</th>
                                <th class="text-end">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($waitingLists as $wl)
                                @php
                                    $nama = $wl->pendaftaran && $wl->pendaftaran->siswa ? $wl->pendaftaran->siswa->nama : '-';
                                    $wa = $wl->pendaftaran && $wl->pendaftaran->siswa ? $wl->pendaftaran->siswa->no_whatsapp : '-';
                                    $lvl = $wl->kelas && $wl->kelas->level ? $wl->kelas->level : null;
                                    $kelompok = $lvl ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) : '-';
                                    $jadwal = $wl->kelas && $wl->kelas->jadwal ? $wl->kelas->jadwal->deskripsi : '-';
                                    $lamaHari = $wl->lama_menunggu > 0
                                        ? $wl->lama_menunggu
                                        : ($wl->tgl_masuk ? max(1, (int) \Carbon\Carbon::parse($wl->tgl_masuk)->diffInDays(now()) + 1) : 1);
                                    $skorText = $wl->skor_saw !== null ? number_format((float) $wl->skor_saw, 4, ',', '.') : 'Belum dihitung';
                                    $wlDetailRows = [
                                        ['label' => 'Peringkat SAW', 'value' => $wl->ranking !== null ? '#' . $wl->ranking : 'Belum dihitung'],
                                        ['label' => 'Nama Calon Siswa', 'value' => $nama],
                                        ['label' => 'WhatsApp', 'value' => $wa],
                                        ['label' => 'Kelompok Tujuan', 'value' => $kelompok],
                                        ['label' => 'Jadwal', 'value' => $jadwal],
                                        ['label' => 'Lama Menunggu', 'value' => $lamaHari . ' hari'],
                                        ['label' => 'Nilai SAW', 'value' => $skorText],
                                        ['label' => 'Status', 'value' => $wl->status],
                                    ];
                                @endphp
                                <tr>
                                    <td>
                                        @if($wl->ranking !== null)
                                            <span class="wl-rank-pill {{ (int) $wl->ranking <= 3 ? 'wl-rank-pill--top' : '' }}">
                                                #{{ $wl->ranking }}
                                            </span>
                                        @else
                                            <span class="text-iec-muted small fw-semibold">Belum dihitung</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $nama }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $wa }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $kelompok }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $jadwal }}</div>
                                    </td>
                                    <td class="text-nowrap">{{ $lamaHari }} hari</td>
                                    <td class="iec-num fw-semibold text-iec text-nowrap">{{ $skorText }}</td>
                                    <td>@include('partials.status-badge', ['status' => $wl->status, 'tone' => 'green', 'size' => 'sm'])</td>
                                    <td class="text-end">
                                        <button
                                            type="button"
                                            class="wl-btn-eye js-iec-detail"
                                            title="Lihat Detail"
                                            aria-label="Lihat Detail {{ $nama }}"
                                            data-detail-title="Detail Waiting List Resmi"
                                            data-detail-rows='@json($wlDetailRows)'
                                        >
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="iec-empty-state py-4">
                                            <i class="bi bi-list-ul" aria-hidden="true"></i>
                                            <p class="mb-2">Belum ada siswa yang memenuhi syarat untuk masuk Waiting List pada kelompok ini.</p>
                                            @if($levelFilter || $jadwalFilter || $search !== '')
                                                <a href="{{ route('admin.waiting-list', ['tab' => 'resmi']) }}" class="btn btn-sm btn-iec-outline">Reset Filter</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif($activeTab === 'menunggu_dp')
                <div class="table-responsive iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th style="width: 48px;">No</th>
                                <th>Nama Siswa</th>
                                <th>Kelompok &amp; Jadwal</th>
                                <th>Status Pembayaran</th>
                                <th>Status Alur</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($menungguDpList as $idx => $p)
                                @php
                                    $pNama = $p->siswa ? $p->siswa->nama : '-';
                                    $pWa = $p->siswa ? $p->siswa->no_whatsapp : '-';
                                    $pLvl = ($p->kelas && $p->kelas->level) ? $p->kelas->level : $p->level;
                                    $pJdw = ($p->kelas && $p->kelas->jadwal) ? $p->kelas->jadwal : $p->jadwal;
                                    $pKelompok = $pLvl ? trim($pLvl->jenis_kelas . ' ' . $pLvl->nama_level) : 'Belum Ditentukan';
                                    $pJadwal = $pJdw ? $pJdw->deskripsi : '-';
                                    $isExpiredOpening = ($p->status_alur ?? '') === \App\Models\Pendaftaran::STATUS_ALUR_KEDALUWARSA
                                        && (bool) ($p->sumber_dp_pembukaan_kelas ?? false);
                                    $payLabel = $p->status_pembayaran ?: 'Belum Bayar';
                                    $payTone = match ($payLabel) {
                                        'Menunggu Konfirmasi Owner' => 'blue',
                                        'Perlu Perbaikan' => 'red',
                                        'Menunggu Pemeriksaan Admin', 'Menunggu Verifikasi' => 'yellow',
                                        default => 'gray',
                                    };
                                    $alurLabel = $p->status_alur ?: $p->status;
                                    $alurTone = $alurLabel === 'Kedaluwarsa' ? 'red' : 'yellow';
                                    $dpDetailRows = [
                                        ['label' => 'Nama Siswa', 'value' => $pNama],
                                        ['label' => 'WhatsApp', 'value' => $pWa],
                                        ['label' => 'Kelompok & Jadwal', 'value' => $pKelompok . ' • ' . $pJadwal],
                                        ['label' => 'Status Pembayaran', 'value' => $payLabel],
                                        ['label' => 'Status Alur', 'value' => $alurLabel],
                                    ];
                                @endphp
                                <tr>
                                    <td class="text-iec-muted fw-semibold">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $pNama }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $pWa }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $pKelompok }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $pJadwal }}</div>
                                    </td>
                                    <td>@include('partials.status-badge', ['status' => $payLabel, 'tone' => $payTone, 'size' => 'sm'])</td>
                                    <td>@include('partials.status-badge', ['status' => $alurLabel, 'tone' => $alurTone, 'size' => 'sm'])</td>
                                    <td class="text-end">
                                        @if($isExpiredOpening)
                                            <form action="{{ route('admin.waiting-list.kirim-ulang-dp', $p->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-iec">
                                                    <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Ulang Notifikasi
                                                </button>
                                            </form>
                                        @else
                                            <button
                                                type="button"
                                                class="wl-btn-eye js-iec-detail"
                                                title="Lihat Detail"
                                                aria-label="Lihat Detail {{ $pNama }}"
                                                data-detail-title="Detail Menunggu Pembayaran DP"
                                                data-detail-rows='@json($dpDetailRows)'
                                            >
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="iec-empty-state py-4">
                                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                            <p class="mb-0">Tidak ada siswa yang sedang menunggu pembayaran DP untuk filter ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="small text-iec-muted">
                        Calon siswa pada <strong>Daftar Minat (Opsi B)</strong> menunggu pembukaan kelompok kelas baru (minimal 5 peminat). Belum membayar DP dan tidak masuk perhitungan SAW.
                    </div>
                    <span class="badge bg-primary-subtle text-primary">Non-SAW &bull; Tanpa DP</span>
                </div>
                <div class="table-responsive iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th style="width: 48px;">No</th>
                                <th>Nama Calon Siswa</th>
                                <th>Kategori &amp; Level</th>
                                <th>Jadwal Pilihan Awal</th>
                                <th>Tanggal Masuk</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($openingWaitingLists as $idx => $owl)
                                <tr>
                                    <td class="text-iec-muted fw-semibold">{{ $idx + 1 }}</td>
                                    <td class="fw-bold text-dark">{{ $owl->pendaftaran && $owl->pendaftaran->siswa ? $owl->pendaftaran->siswa->nama : '-' }}</td>
                                    <td>{{ $owl->level ? trim($owl->level->jenis_kelas . ' ' . $owl->level->nama_level) : '-' }}</td>
                                    <td>{{ $owl->jadwal ? $owl->jadwal->deskripsi : '-' }}</td>
                                    <td style="white-space: nowrap;">{{ $owl->tgl_masuk ? \Carbon\Carbon::parse($owl->tgl_masuk)->format('d M Y') : '-' }}</td>
                                    <td>@include('partials.status-badge', ['status' => $owl->status, 'tone' => 'yellow', 'size' => 'sm'])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="iec-empty-state py-4">
                                            <i class="bi bi-bookmark" aria-hidden="true"></i>
                                            <p class="mb-0">Belum ada calon siswa pada Daftar Minat untuk filter ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
