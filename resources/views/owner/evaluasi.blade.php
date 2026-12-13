@extends('layouts.dashboard')

@section('title', 'Evaluasi Pembukaan Kelas — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .own-page-wrap {
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
    }

    /* Header operasional bersih (selaras Monitoring & identitas IEC) */
    .own-page-head {
        background: #FFFFFF;
        border: 1px solid #DFECE4;
        border-radius: 16px;
        padding: 1.2rem 1.4rem;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
    }

    .own-page-title {
        font-size: 1.38rem;
        font-weight: 800;
        color: #102A1E;
        letter-spacing: -0.02em;
        margin: 0 0 0.25rem 0;
        line-height: 1.25;
    }

    .own-page-sub {
        font-size: 0.86rem;
        color: #566B60;
        margin: 0;
        max-width: 640px;
    }

    .own-head-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem;
    }

    /* Stepper 2 langkah */
    .own-flow-steps {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem;
        background: #F4F9F6;
        border: 1px solid #DCEAE2;
        border-radius: 999px;
        padding: 0.28rem;
    }

    .own-flow-step {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        padding: 0.36rem 0.82rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        color: #486154;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .own-flow-step:hover {
        color: #06523A;
        background: #E8F3EC;
    }

    .own-flow-step.is-active {
        background: #06523A;
        color: #FFFFFF;
    }

    .own-flow-num {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.68rem;
        font-weight: 800;
        background: rgba(6, 82, 58, 0.12);
        color: #06523A;
    }

    .own-flow-step.is-active .own-flow-num {
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF;
    }

    .own-flow-arrow {
        color: #8BA396;
        font-size: 0.75rem;
    }

    /* Panel utama */
    .own-panel {
        background: #FFFFFF;
        border: 1px solid #DFECE4;
        border-radius: 16px;
        overflow: hidden;
    }

    /* KPI Strip 1 baris */
    .own-kpi-strip {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        border-bottom: 1px solid #E8F0EB;
        background: #FAFDFB;
    }

    .own-kpi-item {
        padding: 0.95rem 1.35rem;
        border-right: 1px solid #E8F0EB;
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .own-kpi-item:last-child {
        border-right: none;
    }

    .own-kpi-label {
        font-size: 0.78rem;
        font-weight: 700;
        color: #4D6559;
    }

    .own-kpi-hint {
        font-size: 0.73rem;
        color: #71867B;
        margin-top: 2px;
    }

    .own-kpi-num {
        font-size: 1.48rem;
        font-weight: 800;
        color: #06523A;
        line-height: 1;
        white-space: nowrap;
    }

    .own-kpi-num.is-amber {
        color: #B45309;
    }

    /* Bar Tab + Filter sebaris */
    .own-toolbar {
        padding: 0.85rem 1.35rem;
        border-bottom: 1px solid #E8F0EB;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.85rem;
    }

    .eval-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        border: none;
        margin: 0;
    }

    .eval-tabs .nav-link {
        border: 1px solid #D5E4DC;
        background: #FFFFFF;
        color: #385245;
        font-size: 0.8rem;
        font-weight: 700;
        padding: 0.42rem 0.9rem;
        border-radius: 999px;
        transition: all 0.15s ease;
    }

    .eval-tabs .nav-link:hover {
        border-color: #097A4A;
        color: #06523A;
        background: #F3FAF6;
    }

    .eval-tabs .nav-link.active {
        background: #06523A;
        border-color: #06523A;
        color: #FFFFFF;
    }

    .eval-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
    }

    .eval-filter-form .form-select {
        font-size: 0.81rem;
        border-radius: 10px;
        border-color: #D5E4DC;
        padding-top: 0.38rem;
        padding-bottom: 0.38rem;
        width: auto;
        min-width: 175px;
    }

    /* Tabel bersih & proporsional */
    .eval-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .eval-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.84rem;
        margin: 0;
    }

    .eval-table thead th {
        background: #F4F9F6;
        color: #264837;
        font-weight: 700;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 0.78rem 1.15rem;
        border-bottom: 1px solid #DFECE4;
        white-space: nowrap;
    }

    .eval-table tbody td {
        padding: 0.95rem 1.15rem;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #1A2F24;
    }

    .eval-table tbody tr:last-child td {
        border-bottom: none;
    }

    .eval-table tbody tr:hover td {
        background: #FAFCFB;
    }

    .eval-class-name {
        font-weight: 700;
        color: #102A1E;
        font-size: 0.9rem;
    }

    .eval-sub-text {
        font-size: 0.77rem;
        color: #5E7368;
        margin-top: 2px;
    }

    /* Progres tipis calon siswa baru menuju minimum 5 */
    .eval-progress-track {
        width: 130px;
        max-width: 100%;
        height: 5px;
        border-radius: 999px;
        background: #E6EFEA;
        overflow: hidden;
        margin: 5px 0;
    }

    .eval-progress-fill {
        height: 100%;
        border-radius: 999px;
        background: #097A4A;
    }

    .eval-progress-fill.is-short {
        background: #DC2626;
    }

    .eval-progress-fill.is-over {
        background: #DC2626;
    }

    /* Status chip tunggal per baris */
    .eval-status-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.24rem 0.65rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .eval-status-chip--green {
        background: #E8F6EE;
        color: #085A34;
    }

    .eval-status-chip--red {
        background: #FEE2E2;
        color: #B91C1C;
    }

    .eval-status-chip--amber {
        background: #FEF3C7;
        color: #92400E;
    }

    .eval-reason {
        font-size: 0.76rem;
        margin-top: 4px;
        line-height: 1.45;
        max-width: 340px;
    }

    .eval-detail-btn {
        border: 1px solid #D5E4DC;
        background: #FFFFFF;
        color: #385245;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.34rem 0.72rem;
        border-radius: 8px;
        transition: all 0.15s ease;
    }

    .eval-detail-btn:hover {
        border-color: #097A4A;
        color: #06523A;
        background: #F3FAF6;
    }

    /* Footer ringkas 1 baris */
    .own-panel-foot {
        padding: 0.85rem 1.35rem;
        border-top: 1px solid #E8F0EB;
        background: #FAFDFB;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        font-size: 0.8rem;
        color: #546A5E;
    }

    .own-back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-weight: 700;
        color: #06523A;
        text-decoration: none;
    }

    .own-back-link:hover {
        color: #097A4A;
        text-decoration: underline;
    }

    @media (max-width: 991.98px) {
        .own-kpi-strip {
            grid-template-columns: 1fr;
        }

        .own-kpi-item {
            border-right: none;
            border-bottom: 1px solid #E8F0EB;
            padding: 0.85rem 1.15rem;
        }

        .own-kpi-item:last-child {
            border-bottom: none;
        }
    }

    @media (max-width: 767.98px) {
        .own-page-head,
        .own-toolbar,
        .own-panel-foot {
            padding-left: 1.05rem;
            padding-right: 1.05rem;
        }

        .eval-filter-form {
            width: 100%;
        }

        .eval-filter-form .form-select {
            flex: 1 1 140px;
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
        $hasGroupQueue = $groups->isNotEmpty();
    @endphp

    <div class="own-page-wrap">
        <!-- 1. Header Bersih + Stepper 2 Langkah + Evaluasi Ulang -->
        <header class="own-page-head">
            <div>
                <h1 class="own-page-title">Evaluasi Pembukaan Kelas</h1>
                <p class="own-page-sub">
                    Tinjau jumlah siswa DP terverifikasi (minimal {{ $minRule }} siswa untuk pembukaan, kapasitas kelas maksimal {{ $maxRule }} siswa saat penempatan SAW) serta kesiapan ujian kelas lama.
                </p>
            </div>
            <div class="own-head-actions">
                <nav class="own-flow-steps" aria-label="Alur Pembukaan Kelompok Kelas">
                    <a href="{{ route('owner.monitoring') }}" class="own-flow-step">
                        <span class="own-flow-num">1</span>
                        <span>Monitoring &amp; Ujian</span>
                    </a>
                    <i class="bi bi-chevron-right own-flow-arrow" aria-hidden="true"></i>
                    <span class="own-flow-step is-active" aria-current="step">
                        <span class="own-flow-num">2</span>
                        <span>Evaluasi &amp; Buka Kelas</span>
                    </span>
                </nav>
                <form method="POST" action="{{ route('owner.evaluasi.run') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-iec-outline px-3 py-2 fw-semibold">
                        <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Evaluasi Ulang
                    </button>
                </form>
            </div>
        </header>

        @include('partials.flash-alerts')

        <!-- 2. Panel Utama: KPI Strip + Tab (Antrean per Jadwal vs Ringkasan 8 Kategori) + Filter -->
        <section class="own-panel" aria-label="Evaluasi dan Pembukaan Kelompok Kelas">
            <!-- KPI Strip (100% data aktual) -->
            <div class="own-kpi-strip">
                <div class="own-kpi-item">
                    <div>
                        <div class="own-kpi-label">Kelompok Layak Dibuka</div>
                        <div class="own-kpi-hint">Minimal {{ $minRule }} DP terverifikasi &amp; ujian terlaksana</div>
                    </div>
                    <div class="own-kpi-num">{{ $layakGroupCount }}</div>
                </div>
                <div class="own-kpi-item">
                    <div>
                        <div class="own-kpi-label">Belum Memenuhi Syarat</div>
                        <div class="own-kpi-hint">DP terverifikasi kurang dari {{ $minRule }} atau tunggu ujian</div>
                    </div>
                    <div class="own-kpi-num {{ $belumLayakGroupCount > 0 ? 'is-amber' : '' }}">{{ $belumLayakGroupCount }}</div>
                </div>
                <div class="own-kpi-item">
                    <div>
                        <div class="own-kpi-label">Buka &amp; Kapasitas Kelas</div>
                        <div class="own-kpi-hint">Min. {{ $minRule }} DP terverifikasi &bull; Kapasitas maks. {{ $maxRule }}</div>
                    </div>
                    <div class="own-kpi-num">{{ $minRule }}&ndash;{{ $maxRule }}</div>
                </div>
            </div>

            <!-- Toolbar Tab + Filter Aktual -->
            <div class="own-toolbar">
                <ul class="nav eval-tabs" id="evalViewTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link active"
                            id="tab-antrean-btn"
                            data-bs-toggle="tab"
                            data-bs-target="#pane-antrean"
                            type="button"
                            role="tab"
                            aria-controls="pane-antrean"
                            aria-selected="true"
                        >
                            Antrean per Jadwal ({{ $groups->count() }})
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link"
                            id="tab-kategori-btn"
                            data-bs-toggle="tab"
                            data-bs-target="#pane-kategori"
                            type="button"
                            role="tab"
                            aria-controls="pane-kategori"
                            aria-selected="false"
                        >
                            Ringkasan 8 Kategori ({{ $filteredRows->count() }})
                        </button>
                    </li>
                </ul>

                <form method="GET" action="{{ route('owner.evaluasi') }}" class="eval-filter-form">
                    <label for="filter-jenjang" class="visually-hidden">Kelompok Jenjang Pendidikan</label>
                    <select id="filter-jenjang" name="jenjang" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Jenjang (4)</option>
                        @foreach(\App\Models\Kelas::KELOMPOK_JENJANG as $jOpt)
                            <option value="{{ $jOpt }}" {{ ($selectedJenjang ?? '') === $jOpt ? 'selected' : '' }}>
                                Jenjang {{ $jOpt }}
                            </option>
                        @endforeach
                    </select>

                    <label for="filter-level" class="visually-hidden">Kategori Kelompok Kelas</label>
                    <select id="filter-level" name="level_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Kategori (8)</option>
                        @foreach($levels as $lvl)
                            <option value="{{ $lvl->id }}" {{ $selectedLevelId === (int) $lvl->id ? 'selected' : '' }}>
                                {{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}
                            </option>
                        @endforeach
                    </select>

                    <label for="filter-hasil" class="visually-hidden">Hasil Evaluasi</label>
                    <select id="filter-hasil" name="hasil" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Hasil</option>
                        <option value="Layak" {{ $selectedHasil === 'Layak' ? 'selected' : '' }}>Layak</option>
                        <option value="Belum" {{ $selectedHasil === 'Belum' ? 'selected' : '' }}>Belum</option>
                    </select>

                    @if($selectedLevelId || ($selectedJenjang ?? '') !== '' || $selectedHasil !== '')
                        <a href="{{ route('owner.evaluasi') }}" class="btn btn-sm btn-iec-outline">Reset</a>
                    @endif
                </form>
            </div>

            <!-- Isi Kedua Tab -->
            <div class="tab-content" id="evalViewTabContent">
                <!-- TAB 1: ANTREAN PER JADWAL (LEVEL + JADWAL, CALON SISWA BARU BELUM DITEMPATKAN) -->
                <div class="tab-pane fade show active" id="pane-antrean" role="tabpanel" aria-labelledby="tab-antrean-btn" tabindex="0">
                    @if($hasGroupQueue)
                        <div class="eval-table-wrap">
                            <table class="eval-table">
                                <thead>
                                    <tr>
                                        <th>Kelompok &amp; Jadwal</th>
                                        <th>Progress DP</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($groups as $grp)
                                        @php
                                            $minReq = (int) ($grp['min_siswa'] ?? $minRule);
                                            $maxReq = (int) ($grp['max_siswa'] ?? $maxRule);
                                            $jumlahSaatIni = (int) $grp['jumlah_calon_siswa'];
                                            $kekurangan = (int) ($grp['kekurangan_siswa'] ?? max(0, $minReq - $jumlahSaatIni));
                                            $statusLabel = $grp['status_pembukaan'] ?? ($grp['is_layak'] ? 'Layak Dibuka' : ($jumlahSaatIni < $minReq ? 'Tidak Dapat Dibuka' : 'Belum Memenuhi Prasyarat'));
                                            $chipClass = ($grp['is_layak'] || $statusLabel === 'Sudah Dibuka')
                                                ? 'eval-status-chip--green'
                                                : ($jumlahSaatIni < $minReq ? 'eval-status-chip--red' : 'eval-status-chip--amber');
                                            $pctToMin = $minReq > 0 ? min(100, (int) round(($jumlahSaatIni / $minReq) * 100)) : 0;
                                            $fillClass = $jumlahSaatIni < $minReq ? 'is-short' : '';
                                            $needsExamUpdate = $jumlahSaatIni >= $minReq && empty($grp['ujian_terpenuhi']);
                                            $activePeriode = $grp['active_periode'] ?? null;
                                            $dpVerifiedCount = (int) ($grp['jumlah_dp_terverifikasi'] ?? $jumlahSaatIni);
                                            $konfBerminatCount = (int) ($grp['jumlah_konfirmasi_berminat'] ?? 0);

                                            if ($grp['is_layak']) {
                                                $shortReason = 'Syarat terpenuhi, siap dibuka.';
                                            } elseif ($statusLabel === 'Sudah Dibuka') {
                                                $shortReason = 'Kelas sudah aktif berjalan.';
                                            } elseif ($needsExamUpdate) {
                                                $shortReason = 'Tunggu ujian kelas lama terlaksana.';
                                            } elseif ($dpVerifiedCount < $minReq) {
                                                $shortReason = 'Belum mencapai minimal ' . $minReq . ' siswa DP.';
                                            } else {
                                                $shortReason = \Illuminate\Support\Str::limit((string) ($grp['alasan'] ?? ''), 85);
                                            }
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="d-flex flex-wrap align-items-center gap-1">
                                                    <span class="eval-class-name">{{ $grp['nama_kelompok'] }}</span>
                                                    @if(!empty($grp['jenjang_pendidikan']))
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $grp['jenjang_pendidikan'] }}</span>
                                                    @endif
                                                </div>
                                                <div class="eval-sub-text">{{ $grp['jadwal_deskripsi'] }}</div>
                                                <div class="eval-sub-text">
                                                    Minat: <strong>{{ $grp['jumlah_peminat'] }}</strong>
                                                    @if($konfBerminatCount > 0)
                                                        &bull; Konfirmasi: <strong>{{ $konfBerminatCount }}</strong>
                                                    @endif
                                                    &bull; DP: <strong>{{ $dpVerifiedCount }}</strong>
                                                </div>
                                                @if($activePeriode)
                                                    <div class="eval-sub-text text-iec fw-semibold mt-1">
                                                        Periode 48 Jam:
                                                        {{ $activePeriode->batas_akhir_at ? $activePeriode->batas_akhir_at->timezone('Asia/Makassar')->format('d M, H.i') . ' WITA' : '-' }}
                                                        ({{ $activePeriode->isActiveWindow() ? 'Aktif' : 'Berakhir' }})
                                                    </div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-bold" style="font-size: 0.9rem;">{{ $dpVerifiedCount }} / {{ $minReq }} DP</div>
                                                <div class="eval-progress-track" aria-hidden="true">
                                                    <div class="eval-progress-fill {{ $fillClass }}" style="width: {{ max(6, $pctToMin) }}%;"></div>
                                                </div>
                                                @if($kekurangan > 0)
                                                    <div class="text-danger fw-semibold" style="font-size: 0.75rem;">Kekurangan {{ $kekurangan }} siswa</div>
                                                @else
                                                    <div class="text-success fw-semibold" style="font-size: 0.75rem;">Memenuhi minimal</div>
                                                @endif
                                            </td>
                                            <td>
                                                <div>
                                                    <span class="eval-status-chip {{ $chipClass }}">{{ $statusLabel }}</span>
                                                </div>
                                                <div class="eval-sub-text mt-1" title="{{ $grp['alasan'] }}">
                                                    {{ $shortReason }}
                                                </div>
                                                @if($needsExamUpdate)
                                                    <div class="mt-1">
                                                        <a href="{{ route('owner.monitoring') }}" class="own-back-link" style="font-size: 0.75rem;">
                                                            <span>Update di Monitoring</span>
                                                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                                        </a>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="text-end" style="white-space: nowrap;">
                                                <div class="d-inline-flex flex-column align-items-end gap-1">
                                                    @if(!empty($grp['can_open_confirmation_period']))
                                                        <form method="POST" action="{{ route('owner.kelas.buka-periode-konfirmasi') }}" class="m-0">
                                                            @csrf
                                                            <input type="hidden" name="level_id" value="{{ $grp['level_id'] }}">
                                                            <input type="hidden" name="jadwal_id" value="{{ $grp['jadwal_id'] }}">
                                                            <input type="hidden" name="jenjang_pendidikan" value="{{ $grp['jenjang_pendidikan'] ?? '' }}">
                                                            <button type="submit" class="btn btn-sm btn-iec-outline px-3 fw-semibold">
                                                                <i class="bi bi-clock-history me-1" aria-hidden="true"></i>Konfirmasi 48 Jam
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if(!empty($grp['can_extend_confirmation_period']) && $activePeriode)
                                                        <form method="POST" action="{{ route('owner.kelas.perpanjang-periode', $activePeriode->id) }}" class="m-0">
                                                            @csrf
                                                            <input type="hidden" name="reopen_expired" value="1">
                                                            <button type="submit" class="btn btn-sm btn-outline-warning text-dark px-3 fw-semibold">
                                                                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Perpanjang +48 Jam
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if($grp['is_layak'])
                                                        <form method="POST" action="{{ route('owner.kelas.buka-kelompok') }}" class="m-0">
                                                            @csrf
                                                            <input type="hidden" name="level_id" value="{{ $grp['level_id'] }}">
                                                            <input type="hidden" name="jadwal_id" value="{{ $grp['jadwal_id'] }}">
                                                            <input type="hidden" name="jenjang_pendidikan" value="{{ $grp['jenjang_pendidikan'] ?? '' }}">
                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-iec px-3"
                                                                data-confirm="Buka kelas {{ $grp['nama_kelompok'] }} ({{ $grp['jadwal_deskripsi'] }}) dengan {{ $dpVerifiedCount }} siswa DP terverifikasi?"
                                                            >
                                                                <i class="bi bi-door-open me-1" aria-hidden="true"></i>Buka Kelas
                                                            </button>
                                                        </form>
                                                    @elseif($statusLabel === 'Sudah Dibuka')
                                                        <button type="button" class="btn btn-sm btn-outline-success px-3" disabled title="Kelompok kelas pada level dan jadwal ini sudah dibuka dan sedang aktif.">
                                                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Sudah Dibuka
                                                        </button>
                                                    @else
                                                        <button type="button" class="btn btn-sm btn-iec-outline px-3" disabled title="{{ $grp['alasan'] }}">
                                                            <i class="bi bi-lock me-1" aria-hidden="true"></i>Tidak Dapat Dibuka
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="iec-empty-state py-5">
                            <i class="bi bi-people" aria-hidden="true"></i>
                            <p class="fw-semibold text-dark mb-1">Belum ada antrean calon siswa baru untuk pembukaan kelompok pada filter ini.</p>
                            <p class="text-iec-muted mb-3" style="font-size: 0.82rem;">
                                Data siswa yang sudah aktif belajar berada di halaman <strong>Monitoring Periode &amp; Ujian</strong>, bukan pada antrean pembukaan kelompok baru.
                            </p>
                            <button type="button" class="btn btn-sm btn-iec-outline js-switch-to-kategori">
                                Lihat Ringkasan 8 Kategori
                            </button>
                        </div>
                    @endif
                </div>

                <!-- TAB 2: RINGKASAN 8 KATEGORI RESMI IEC (TETAP DIPERTAHANKAN UTUH) -->
                <div class="tab-pane fade" id="pane-kategori" role="tabpanel" aria-labelledby="tab-kategori-btn" tabindex="0">
                    <div class="eval-table-wrap">
                        <table class="eval-table">
                            <thead>
                                <tr>
                                    <th>Kategori Kelas (8 Kategori)</th>
                                    <th>Calon Siswa Baru</th>
                                    <th>Periode / Ujian</th>
                                    <th>Hasil &amp; Status</th>
                                    <th class="text-end">Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($filteredRows as $row)
                                    @php
                                        $rowMin = (int) ($row['min_siswa'] ?? $minRule);
                                        $rowMax = (int) ($row['max_siswa'] ?? $maxRule);
                                        $rowAntrean = (int) $row['antrean'];
                                        $rowKurang = (int) ($row['kekurangan_siswa'] ?? max(0, $rowMin - $rowAntrean));
                                        $rowChipClass = $row['hasil'] === 'Layak'
                                            ? 'eval-status-chip--green'
                                            : ($row['status'] === 'Tidak Dapat Dibuka' ? 'eval-status-chip--red' : 'eval-status-chip--amber');
                                        $detailRows = [
                                            ['label' => 'Kategori Kelas', 'value' => $row['nama']],
                                            ['label' => 'Jumlah Kelompok Terdaftar', 'value' => $row['jumlah_kelompok'] . ' kelompok'],
                                            ['label' => 'DP Terverifikasi Admin', 'value' => $rowAntrean . ' siswa'],
                                            ['label' => 'Daftar Minat Opsi B (Belum DP)', 'value' => (int) ($row['peminat'] ?? 0) . ' siswa'],
                                            ['label' => 'Syarat Buka / Kapasitas Kelas', 'value' => 'Minimum ' . $rowMin . ' DP terverifikasi, Kapasitas kelas maksimal ' . $rowMax . ' siswa'],
                                            ['label' => 'Kekurangan Siswa', 'value' => $rowKurang > 0 ? 'Kekurangan ' . $rowKurang . ' siswa DP terverifikasi' : '0 (Memenuhi batas minimum)'],
                                            ['label' => 'Kondisi Periode / Ujian', 'value' => $row['periode_ujian']],
                                            ['label' => 'Hasil Evaluasi', 'value' => $row['hasil']],
                                            ['label' => 'Status', 'value' => $row['status']],
                                            ['label' => 'Catatan Evaluasi', 'value' => $row['ringkasan_catatan']],
                                        ];
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="eval-class-name">{{ $row['nama'] }}</div>
                                            <div class="eval-sub-text">{{ $row['jumlah_kelompok'] }} kelompok terdaftar</div>
                                        </td>
                                        <td>
                                            <div class="fw-bold">{{ $rowAntrean }} DP terverifikasi</div>
                                            <div class="eval-sub-text">Min. {{ $rowMin }} DP &bull; Daftar Minat Opsi B: {{ (int) ($row['peminat'] ?? 0) }}</div>
                                            @if($rowKurang > 0)
                                                <div class="text-danger fw-semibold" style="font-size: 0.74rem;">Kekurangan {{ $rowKurang }} DP terverifikasi</div>
                                            @else
                                                <div class="text-success fw-semibold" style="font-size: 0.74rem;">Memenuhi minimum {{ $rowMin }} DP terverifikasi</div>
                                            @endif
                                        </td>
                                        <td>{{ $row['periode_ujian'] }}</td>
                                        <td>
                                            <div>
                                                <span class="eval-status-chip {{ $rowChipClass }}">{{ $row['status'] }}</span>
                                            </div>
                                            <div class="eval-sub-text">Hasil: <strong>{{ $row['hasil'] }}</strong></div>
                                        </td>
                                        <td class="text-end" style="white-space: nowrap;">
                                            <button
                                                type="button"
                                                class="eval-detail-btn js-iec-detail"
                                                data-detail-title="Rincian Evaluasi — {{ $row['nama'] }}"
                                                data-detail-rows='@json($detailRows)'
                                            >
                                                <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat Detail
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5">
                                            <div class="iec-empty-state">
                                                <i class="bi bi-clipboard2-check" aria-hidden="true"></i>
                                                <p class="mb-0">Tidak ada kategori kelas yang cocok dengan filter ini.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Footer Ringkas 1 Baris -->
            <div class="own-panel-foot">
                <span>
                    <i class="bi bi-info-circle me-1 text-iec" aria-hidden="true"></i>
                    Menampilkan antrean calon siswa baru yang belum ditempatkan.
                </span>
                <a href="{{ route('owner.monitoring') }}" class="own-back-link">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>Kembali ke Monitoring Periode &amp; Ujian</span>
                </a>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-switch-to-kategori');
            if (!btn) return;
            const tabBtn = document.getElementById('tab-kategori-btn');
            if (tabBtn && window.bootstrap && bootstrap.Tab) {
                bootstrap.Tab.getOrCreateInstance(tabBtn).show();
            }
        });
    })();
</script>
@endpush
