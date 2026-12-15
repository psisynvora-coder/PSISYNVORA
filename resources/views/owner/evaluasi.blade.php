@extends('layouts.dashboard')

@section('title', 'Evaluasi Pembukaan Kelas — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .ev-page {
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
    }

    /* Header bersih sesuai acuan */
    .ev-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 0.2rem 0.1rem;
    }

    .ev-title {
        font-size: 1.42rem;
        font-weight: 800;
        color: #102A1E;
        letter-spacing: -0.02em;
        margin: 0 0 0.2rem 0;
        line-height: 1.25;
    }

    .ev-subtitle {
        font-size: 0.87rem;
        color: #556B60;
        margin: 0;
    }

    /* Stepper 2 langkah */
    .ev-stepper {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem;
        background: #F4F8F6;
        border: 1px solid #DFECE4;
        border-radius: 999px;
        padding: 0.28rem 0.35rem;
    }

    .ev-step {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        padding: 0.38rem 0.88rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
        color: #466053;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .ev-step:hover {
        color: #06523A;
        background: #E6F2EB;
    }

    .ev-step.is-active {
        background: #0A683B;
        color: #FFFFFF;
    }

    .ev-step-num {
        width: 19px;
        height: 19px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.69rem;
        font-weight: 800;
        background: rgba(10, 104, 59, 0.13);
        color: #0A683B;
    }

    .ev-step.is-active .ev-step-num {
        background: rgba(255, 255, 255, 0.24);
        color: #FFFFFF;
    }

    .ev-step-sep {
        color: #93A89C;
        font-size: 0.76rem;
    }

    /* Panel utama putih */
    .ev-card {
        background: #FFFFFF;
        border: 1px solid #E2ECE6;
        border-radius: 18px;
        padding: 1.35rem;
        box-shadow: 0 2px 10px rgba(16, 42, 30, 0.03);
    }

    /* 3 Kartu Ringkasan */
    .ev-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.2rem;
    }

    .ev-kpi-card {
        display: flex;
        align-items: center;
        gap: 0.95rem;
        padding: 1.05rem 1.2rem;
        border-radius: 14px;
        border: 1px solid transparent;
    }

    .ev-kpi-card--green {
        background: #EFF9F3;
        border-color: #DCEFE3;
    }

    .ev-kpi-card--amber {
        background: #FFF9EC;
        border-color: #F8ECCB;
    }

    .ev-kpi-card--neutral {
        background: #F4F7F6;
        border-color: #E4ECE9;
    }

    .ev-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .ev-kpi-card--green .ev-kpi-icon {
        background: #DDF3E6;
        color: #0A683B;
    }

    .ev-kpi-card--amber .ev-kpi-icon {
        background: #FCEEC9;
        color: #B45309;
    }

    .ev-kpi-card--neutral .ev-kpi-icon {
        background: #E5ECE9;
        color: #475569;
    }

    .ev-kpi-label {
        font-size: 0.8rem;
        font-weight: 700;
        color: #2B4237;
        margin-bottom: 0.15rem;
    }

    .ev-kpi-value {
        font-size: 1.4rem;
        font-weight: 800;
        color: #085A34;
        line-height: 1.15;
    }

    .ev-kpi-card--amber .ev-kpi-value {
        color: #0F4B2F;
    }

    .ev-kpi-card--neutral .ev-kpi-value {
        color: #163A2A;
    }

    /* Baris Filter */
    .ev-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.7rem;
        margin-bottom: 1.05rem;
    }

    .ev-filter-label {
        font-size: 0.86rem;
        font-weight: 700;
        color: #0A683B;
        margin-right: 0.15rem;
    }

    .ev-filter-select {
        font-size: 0.84rem;
        font-weight: 500;
        color: #1B3327;
        background-color: #FFFFFF;
        border: 1px solid #D5E2DB;
        border-radius: 10px;
        padding: 0.44rem 2.1rem 0.44rem 0.85rem;
        width: auto;
        min-width: 175px;
    }

    .ev-filter-select:focus {
        border-color: #0A683B;
        box-shadow: 0 0 0 0.18rem rgba(10, 104, 59, 0.12);
    }

    /* Tabel Kelompok Kelas */
    .ev-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #E4EEE8;
        border-radius: 14px;
    }

    .ev-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 0.87rem;
        min-width: 760px;
    }

    .ev-table thead th {
        background: #EFF7F2;
        color: #1A3A2B;
        font-weight: 700;
        font-size: 0.82rem;
        padding: 0.85rem 1.1rem;
        border-bottom: 1px solid #DCEAE1;
        white-space: nowrap;
        text-align: left;
    }

    .ev-table thead th.ev-th-aksi {
        width: 268px;
        min-width: 268px;
        text-align: right;
        padding-right: 1.25rem;
    }

    .ev-table tbody td {
        padding: 0.92rem 1.1rem;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #193125;
        background: #FFFFFF;
    }

    .ev-table tbody tr:last-child td {
        border-bottom: none;
    }

    .ev-table tbody tr:hover td {
        background: #FAFCFB;
    }

    .ev-group-name {
        font-weight: 700;
        color: #102A1E;
        font-size: 0.9rem;
    }

    .ev-schedule-text {
        color: #364F42;
        font-weight: 500;
        white-space: nowrap;
    }

    .ev-dp-count {
        font-weight: 700;
        color: #102A1E;
        white-space: nowrap;
    }

    /* Status Pill */
    .ev-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        padding: 0.3rem 0.78rem;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .ev-status-pill--ready {
        background: #E8F6EE;
        color: #086538;
    }

    .ev-status-pill--wait {
        background: #FEF3D6;
        color: #8A5306;
    }

    /* Kolom Aksi — sejajar horizontal, lebar & posisi konsisten antarbaris */
    .ev-td-aksi {
        width: 268px;
        min-width: 268px;
        text-align: right;
        white-space: nowrap;
        padding-right: 1.1rem !important;
    }

    .ev-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        width: 248px;
    }

    .ev-action-group form {
        margin: 0;
        display: inline-flex;
    }

    .ev-btn-open {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 144px;
        height: 36px;
        padding: 0 12px;
        border-radius: 8px;
        border: 1px solid #0A683B;
        background: #0A683B;
        color: #FFFFFF;
        font-size: 0.81rem;
        font-weight: 700;
        line-height: 1;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .ev-btn-open:hover {
        background: #085430;
        border-color: #085430;
        color: #FFFFFF;
    }

    .ev-btn-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 96px;
        height: 36px;
        padding: 0 12px;
        border-radius: 8px;
        border: 1px solid #B7DFC8;
        background: #EAF6EF;
        color: #0A683B;
        font-size: 0.81rem;
        font-weight: 700;
        line-height: 1;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .ev-btn-detail:hover {
        background: #0A683B;
        border-color: #0A683B;
        color: #FFFFFF;
    }

    /* Footer ringkas */
    .ev-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        margin-top: 1.05rem;
        padding-top: 0.9rem;
        border-top: 1px solid #ECF2EE;
        font-size: 0.82rem;
        color: #566C61;
    }

    .ev-footer-link {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.52rem 1rem;
        border-radius: 10px;
        background: #EAF6EF;
        border: 1px solid #B7DFC8;
        font-size: 0.83rem;
        font-weight: 700;
        color: #0A683B;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .ev-footer-link:hover {
        background: #0A683B;
        border-color: #0A683B;
        color: #FFFFFF;
        text-decoration: none;
    }

    /* Badge status DP di modal detail */
    .ev-dp-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .ev-dp-badge--green {
        background: #E8F6EE;
        color: #086538;
    }

    .ev-dp-badge--amber {
        background: #FEF3D6;
        color: #8A5306;
    }

    .ev-dp-badge--red {
        background: #FEE2E2;
        color: #B91C1C;
    }

    .ev-dp-badge--gray {
        background: #F1F5F3;
        color: #4B6056;
    }

    @media (max-width: 991.98px) {
        .ev-kpi-grid {
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }
    }

    @media (max-width: 767.98px) {
        .ev-card {
            padding: 1rem;
        }

        .ev-filter-select {
            flex: 1 1 150px;
            min-width: 0;
        }
    }
</style>
@endpush

@section('content')
    @php
        $minRule = (int) ($rules['min_siswa'] ?? 5);
        $maxRule = (int) ($rules['max_siswa'] ?? 13);
        $groups = $groupEvaluations ?? collect();
        $layakGroupCount = $groups->where('is_layak', true)->count();
        $belumLayakGroupCount = $groups->where('is_layak', false)->count();
    @endphp

    <div class="ev-page">
        <!-- 1. Header Banner Hijau -->
        <div class="iec-banner">
            <h1>Evaluasi Pembukaan Kelas</h1>
            <p>
                Kelola pembukaan kelompok kelas berdasarkan jumlah pendaftaran terverifikasi (minimal {{ $minRule }} siswa).
            </p>
        </div>

        @include('partials.flash-alerts')

        <!-- 2. Panel Utama: 3 Kartu Ringkasan + Filter + Tabel Kelompok -->
        <section class="ev-card" aria-label="Evaluasi Kelompok Kelas">
            <!-- Tiga Kartu Ringkasan (100% Data Aktual) -->
            <div class="ev-kpi-grid">
                <div class="ev-kpi-card ev-kpi-card--green">
                    <div class="ev-kpi-icon" aria-hidden="true">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <div class="ev-kpi-label">Dapat Dibuka</div>
                        <div class="ev-kpi-value">{{ $layakGroupCount }} kelompok</div>
                    </div>
                </div>

                <div class="ev-kpi-card ev-kpi-card--amber">
                    <div class="ev-kpi-icon" aria-hidden="true">
                        <i class="bi bi-clock"></i>
                    </div>
                    <div>
                        <div class="ev-kpi-label">Menunggu Syarat</div>
                        <div class="ev-kpi-value">{{ $belumLayakGroupCount }} kelompok</div>
                    </div>
                </div>

                <div class="ev-kpi-card ev-kpi-card--neutral">
                    <div class="ev-kpi-icon" aria-hidden="true">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <div class="ev-kpi-label">Kuota per Kelas</div>
                        <div class="ev-kpi-value">{{ $minRule }} &ndash; {{ $maxRule }} siswa</div>
                    </div>
                </div>
            </div>

            <!-- Filter Jenjang & Kategori -->
            <form method="GET" action="{{ route('owner.evaluasi') }}" class="ev-filter-bar">
                <span class="ev-filter-label">Filter:</span>

                <label for="filter-jenjang" class="visually-hidden">Semua Jenjang</label>
                <select id="filter-jenjang" name="jenjang" class="form-select ev-filter-select" onchange="this.form.submit()">
                    <option value="">Semua Jenjang</option>
                    @foreach(\App\Models\Kelas::KELOMPOK_JENJANG as $jOpt)
                        <option value="{{ $jOpt }}" {{ ($selectedJenjang ?? '') === $jOpt ? 'selected' : '' }}>
                            {{ $jOpt }}
                        </option>
                    @endforeach
                </select>

                <label for="filter-level" class="visually-hidden">Semua Kategori</label>
                <select id="filter-level" name="level_id" class="form-select ev-filter-select" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($levels as $lvl)
                        <option value="{{ $lvl->id }}" {{ $selectedLevelId === (int) $lvl->id ? 'selected' : '' }}>
                            {{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}
                        </option>
                    @endforeach
                </select>

                @if($selectedLevelId || ($selectedJenjang ?? '') !== '' || ($selectedHasil ?? '') !== '')
                    <a href="{{ route('owner.evaluasi') }}" class="btn btn-sm btn-iec-outline">Reset</a>
                @endif
            </form>

            <!-- Tabel Kelompok Kelas -->
            <div class="ev-table-wrap">
                <table class="ev-table">
                    <thead>
                        <tr>
                            <th>Kelompok (Jenjang)</th>
                            <th>Jadwal</th>
                            <th>Pendaftaran Terverifikasi</th>
                            <th>Status</th>
                            <th class="ev-th-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($groups as $grp)
                            @php
                                $minReq = (int) ($grp['min_siswa'] ?? $minRule);
                                $maxReq = (int) ($grp['max_siswa'] ?? $maxRule);
                                $dpVerifiedCount = (int) ($grp['jumlah_dp_terverifikasi'] ?? $grp['jumlah_calon_siswa'] ?? 0);
                                $peminatCount = (int) ($grp['jumlah_peminat'] ?? 0);
                                $menungguVerifDp = (int) ($grp['jumlah_menunggu_verifikasi'] ?? 0);
                                $kekurangan = (int) ($grp['kekurangan_siswa'] ?? max(0, $minReq - $dpVerifiedCount));
                                $statusRaw = (string) ($grp['status_pembukaan'] ?? '');
                                $isReady = (bool) ($grp['is_layak'] ?? false);
                                $isAlreadyOpen = $statusRaw === 'Sudah Dibuka';
                                $activePeriode = $grp['active_periode'] ?? null;

                                $groupDisplayTitle = $grp['nama_kelompok_tabel']
                                    ?? (($grp['level_nama'] ?? $grp['nama_kelompok']) . (!empty($grp['jenjang_pendidikan']) ? ' (' . $grp['jenjang_pendidikan'] . ')' : ''));
                                $jadwalDisplay = $grp['jadwal_ringkas'] ?? $grp['jadwal_deskripsi'];

                                $detailPayload = [
                                    'title' => $groupDisplayTitle,
                                    'jadwal' => $jadwalDisplay,
                                    'jenjang' => $grp['jenjang_pendidikan'] ?? '-',
                                    'dp_terverifikasi' => $dpVerifiedCount,
                                    'min_siswa' => $minReq,
                                    'max_siswa' => $maxReq,
                                    'kekurangan' => $kekurangan,
                                    'peminat_opsi_b' => $peminatCount,
                                    'menunggu_verif_dp' => $menungguVerifDp,
                                    'status_label' => $isReady ? 'Dapat Dibuka' : ($isAlreadyOpen ? 'Sudah Dibuka' : 'Menunggu Syarat'),
                                    'is_ready' => $isReady,
                                    'alasan' => (string) ($grp['alasan'] ?? ''),
                                    'needs_exam_update' => ($dpVerifiedCount >= $minReq && empty($grp['ujian_terpenuhi'])),
                                    'periode_48_text' => $activePeriode
                                        ? (($activePeriode->batas_akhir_at ? $activePeriode->batas_akhir_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : '-') . ' (' . ($activePeriode->isActiveWindow() ? 'Aktif' : 'Berakhir') . ')')
                                        : null,
                                    'can_open_periode' => !empty($grp['can_open_confirmation_period']),
                                    'can_extend_periode' => (!empty($grp['can_extend_confirmation_period']) && $activePeriode !== null),
                                    'extend_action' => $activePeriode ? route('owner.kelas.perpanjang-periode', $activePeriode->id) : '',
                                    'level_id' => (int) $grp['level_id'],
                                    'jadwal_id' => (int) $grp['jadwal_id'],
                                    'calon_siswas' => $grp['calon_siswas'] ?? [],
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <span class="ev-group-name">{{ $groupDisplayTitle }}</span>
                                </td>
                                <td>
                                    <span class="ev-schedule-text">{{ $jadwalDisplay }}</span>
                                </td>
                                <td>
                                    <span class="ev-dp-count">{{ $dpVerifiedCount }} / {{ $maxReq }} siswa</span>
                                </td>
                                <td>
                                    @if($isReady)
                                        <span class="ev-status-pill ev-status-pill--ready">
                                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                            <span>Dapat Dibuka</span>
                                        </span>
                                    @elseif($isAlreadyOpen)
                                        <span class="ev-status-pill ev-status-pill--ready">
                                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                            <span>Sudah Dibuka</span>
                                        </span>
                                    @else
                                        <span class="ev-status-pill ev-status-pill--wait">
                                            <i class="bi bi-clock" aria-hidden="true"></i>
                                            <span>Menunggu Syarat</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="ev-td-aksi">
                                    <div class="ev-action-group">
                                        @if($isReady)
                                            <form method="POST" action="{{ route('owner.kelas.buka-kelompok') }}">
                                                @csrf
                                                <input type="hidden" name="level_id" value="{{ $grp['level_id'] }}">
                                                <input type="hidden" name="jadwal_id" value="{{ $grp['jadwal_id'] }}">
                                                <input type="hidden" name="jenjang_pendidikan" value="{{ $grp['jenjang_pendidikan'] ?? '' }}">
                                                <button
                                                    type="submit"
                                                    class="ev-btn-open"
                                                    data-confirm="Buka kelompok {{ $groupDisplayTitle }} ({{ $jadwalDisplay }}) dengan {{ $dpVerifiedCount }} siswa DP terverifikasi?"
                                                >
                                                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                                    <span>Buka Kelompok</span>
                                                </button>
                                            </form>
                                        @endif

                                        <button
                                            type="button"
                                            class="ev-btn-detail js-open-eval-detail"
                                            data-group='@json($detailPayload)'
                                        >
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                            <span>Detail</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="iec-empty-state py-4">
                                        <i class="bi bi-people" aria-hidden="true"></i>
                                        <p class="fw-semibold text-dark mb-1">Belum ada kelompok calon siswa pada filter yang dipilih.</p>
                                        <p class="text-iec-muted mb-0" style="font-size: 0.82rem;">
                                            Kelompok akan muncul otomatis saat calon siswa mendaftar dan memilih jadwal belajar.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Ringkas (Navigasi Monitoring & Evaluasi Ulang Eksisting) -->
            <div class="ev-footer">
                <a href="{{ route('owner.monitoring') }}" class="ev-footer-link">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>Kembali ke Monitoring &amp; Ujian</span>
                </a>
                <form method="POST" action="{{ route('owner.evaluasi.run') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-iec px-3 py-2 fw-semibold" style="border-radius: 10px;">
                        <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Evaluasi Ulang
                    </button>
                </form>
            </div>
        </section>
    </div>

    <!-- Modal Detail Kelompok & Daftar Calon Siswa -->
    <div class="modal fade" id="modalDetailEvaluasi" tabindex="-1" aria-labelledby="modalDetailEvaluasiLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold text-iec mb-0" id="modalDetailEvaluasiLabel">Detail Kelompok Kelas</h5>
                        <div id="evDetailSubtitle" class="text-iec-muted small"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="evDetailSummaryGrid" class="row g-2 mb-3" style="font-size: 0.84rem;"></div>

                    <div id="evDetailReasonBox" class="p-3 rounded-3 border bg-light mb-3" style="font-size: 0.83rem;"></div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.88rem;">Daftar Calon Siswa &amp; Status DP</h6>
                        <span id="evDetailStudentCount" class="text-iec-muted" style="font-size: 0.78rem;"></span>
                    </div>
                    <div class="table-responsive border rounded-3">
                        <table class="table table-sm align-middle mb-0" style="font-size: 0.82rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Nama Siswa</th>
                                    <th>Jenjang</th>
                                    <th>Jalur</th>
                                    <th class="pe-3 text-end">Status DP</th>
                                </tr>
                            </thead>
                            <tbody id="evDetailStudentsBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top d-flex flex-wrap justify-content-between gap-2">
                    <div class="d-flex flex-wrap gap-2">
                        <form id="evFormKonfirmasi48" method="POST" action="{{ route('owner.kelas.buka-periode-konfirmasi') }}" class="m-0 d-none">
                            @csrf
                            <input type="hidden" name="level_id" id="evKonfLevelId">
                            <input type="hidden" name="jadwal_id" id="evKonfJadwalId">
                            <input type="hidden" name="jenjang_pendidikan" id="evKonfJenjang">
                            <button type="submit" class="btn btn-sm btn-iec-outline px-3 fw-semibold">
                                <i class="bi bi-clock-history me-1" aria-hidden="true"></i>Buka Periode Konfirmasi 48 Jam
                            </button>
                        </form>
                        <form id="evFormPerpanjang48" method="POST" action="" class="m-0 d-none">
                            @csrf
                            <input type="hidden" name="reopen_expired" value="1">
                            <button type="submit" class="btn btn-sm btn-outline-warning text-dark px-3 fw-semibold">
                                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Perpanjang +48 Jam
                            </button>
                        </form>
                    </div>
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const modalEl = document.getElementById('modalDetailEvaluasi');
        if (!modalEl) return;

        const titleEl = document.getElementById('modalDetailEvaluasiLabel');
        const subEl = document.getElementById('evDetailSubtitle');
        const summaryGrid = document.getElementById('evDetailSummaryGrid');
        const reasonBox = document.getElementById('evDetailReasonBox');
        const studentCountEl = document.getElementById('evDetailStudentCount');
        const studentsBody = document.getElementById('evDetailStudentsBody');
        const formKonf = document.getElementById('evFormKonfirmasi48');
        const formPerpanjang = document.getElementById('evFormPerpanjang48');

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-open-eval-detail');
            if (!btn) return;

            let data = null;
            try { data = JSON.parse(btn.getAttribute('data-group') || 'null'); } catch (err) { data = null; }
            if (!data) return;

            if (titleEl) titleEl.textContent = 'Detail Kelompok — ' + (data.title || '');
            if (subEl) subEl.textContent = data.jadwal || '';

            const summaryItems = [
                { label: 'Kelompok & Jenjang', value: data.title || '-' },
                { label: 'Jadwal Belajar', value: data.jadwal || '-' },
                { label: 'DP Terverifikasi Admin', value: (data.dp_terverifikasi ?? 0) + ' / ' + (data.max_siswa ?? 13) + ' siswa (Min. ' + (data.min_siswa ?? 5) + ')' },
                { label: 'Status Pembukaan', value: data.status_label || '-' },
                { label: 'Menunggu Verifikasi DP', value: (data.menunggu_verif_dp ?? 0) + ' siswa' },
                { label: 'Peminat Jadwal (Belum DP)', value: (data.peminat_opsi_b ?? 0) + ' siswa' },
            ];
            if (data.periode_48_text) {
                summaryItems.push({ label: 'Periode Konfirmasi 48 Jam', value: data.periode_48_text });
            }

            if (summaryGrid) {
                summaryGrid.innerHTML = summaryItems.map(function (item) {
                    return '<div class="col-md-6">' +
                        '<div class="p-2 px-3 rounded-3 border bg-light h-100">' +
                            '<div class="text-iec-muted" style="font-size: 0.72rem;">' + escapeHtml(item.label) + '</div>' +
                            '<div class="fw-semibold text-dark mt-1">' + escapeHtml(item.value) + '</div>' +
                        '</div>' +
                    '</div>';
                }).join('');
            }

            if (reasonBox) {
                let reasonHtml = '<div class="text-iec-muted mb-1" style="font-size: 0.74rem; font-weight: 700;">Keterangan Evaluasi</div>' +
                    '<div class="text-dark">' + escapeHtml(data.alasan || '-') + '</div>';
                if (data.needs_exam_update) {
                    reasonHtml += '<div class="mt-2"><a href="{{ route('owner.monitoring') }}" class="ev-footer-link" style="font-size: 0.78rem;">Perbarui Status Ujian di Monitoring &amp; Ujian <i class="bi bi-arrow-right"></i></a></div>';
                }
                reasonBox.innerHTML = reasonHtml;
            }

            const students = Array.isArray(data.calon_siswas) ? data.calon_siswas : [];
            if (studentCountEl) {
                studentCountEl.textContent = students.length + ' calon siswa';
            }

            if (studentsBody) {
                if (students.length === 0) {
                    studentsBody.innerHTML = '<tr><td colspan="4" class="text-center text-iec-muted py-3">Belum ada calon siswa terdaftar pada kelompok ini.</td></tr>';
                } else {
                    studentsBody.innerHTML = students.map(function (st) {
                        const tone = ['green', 'amber', 'red', 'gray'].includes(st.dp_tone) ? st.dp_tone : 'gray';
                        return '<tr>' +
                            '<td class="ps-3 fw-semibold text-dark">' + escapeHtml(st.nama) + '</td>' +
                            '<td>' + escapeHtml(st.jenjang) + '</td>' +
                            '<td>' + escapeHtml(st.jalur) + '</td>' +
                            '<td class="pe-3 text-end"><span class="ev-dp-badge ev-dp-badge--' + tone + '">' + escapeHtml(st.dp_label) + '</span></td>' +
                        '</tr>';
                    }).join('');
                }
            }

            if (formKonf) {
                if (data.can_open_periode) {
                    document.getElementById('evKonfLevelId').value = data.level_id || '';
                    document.getElementById('evKonfJadwalId').value = data.jadwal_id || '';
                    document.getElementById('evKonfJenjang').value = data.jenjang || '';
                    formKonf.classList.remove('d-none');
                } else {
                    formKonf.classList.add('d-none');
                }
            }

            if (formPerpanjang) {
                if (data.can_extend_periode && data.extend_action) {
                    formPerpanjang.action = data.extend_action;
                    formPerpanjang.classList.remove('d-none');
                } else {
                    formPerpanjang.action = '';
                    formPerpanjang.classList.add('d-none');
                }
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    })();
</script>
@endpush
