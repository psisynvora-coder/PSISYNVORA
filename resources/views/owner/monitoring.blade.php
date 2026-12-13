@extends('layouts.dashboard')

@section('title', 'Monitoring Periode & Ujian — Owner IEC')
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

    /* Header operasional bersih (identitas IEC) */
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

    /* Stepper 2 langkah: Monitoring -> Evaluasi */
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

    /* Kontainer utama: KPI strip + Toolbar + Tabel */
    .own-panel {
        background: #FFFFFF;
        border: 1px solid #DFECE4;
        border-radius: 16px;
        overflow: hidden;
    }

    /* KPI Strip 1 baris (ringkas, tanpa kartu ikon besar) */
    .own-kpi-strip {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        border-bottom: 1px solid #E8F0EB;
        background: #FAFDFB;
    }

    .own-kpi-item {
        padding: 1rem 1.35rem;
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
        font-size: 1.55rem;
        font-weight: 800;
        color: #06523A;
        line-height: 1;
        flex-shrink: 0;
    }

    .own-kpi-num.is-amber {
        color: #B45309;
    }

    /* Toolbar Filter Sebaris */
    .own-toolbar {
        padding: 0.9rem 1.35rem;
        border-bottom: 1px solid #E8F0EB;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.8rem;
    }

    .own-filter-pills {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.35rem;
    }

    .own-filter-pill {
        border: 1px solid #D5E4DC;
        background: #FFFFFF;
        color: #385245;
        font-size: 0.79rem;
        font-weight: 600;
        padding: 0.38rem 0.85rem;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .own-filter-pill:hover {
        border-color: #097A4A;
        color: #06523A;
        background: #F3FAF6;
    }

    .own-filter-pill.is-active {
        background: #06523A;
        border-color: #06523A;
        color: #FFFFFF;
    }

    .own-period-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .own-period-form .form-select {
        min-width: 215px;
        font-size: 0.82rem;
        border-radius: 10px;
        border-color: #D5E4DC;
        padding-top: 0.38rem;
        padding-bottom: 0.38rem;
    }

    /* Tabel bersih & lapang */
    .mon-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .mon-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.84rem;
        margin: 0;
    }

    .mon-table thead th {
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

    .mon-table tbody td {
        padding: 0.95rem 1.15rem;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #1A2F24;
    }

    .mon-table tbody tr:last-child td {
        border-bottom: none;
    }

    .mon-table tbody tr:hover td {
        background: #FAFCFB;
    }

    .mon-class-name {
        font-weight: 700;
        color: #102A1E;
        font-size: 0.9rem;
    }

    .mon-sub-text {
        font-size: 0.77rem;
        color: #5E7368;
        margin-top: 2px;
    }

    .mon-student-count {
        font-weight: 700;
        color: #102A1E;
        font-size: 0.88rem;
        white-space: nowrap;
    }

    .mon-admission-note {
        font-size: 0.74rem;
        font-weight: 600;
        margin-top: 2px;
    }

    .mon-admission-note.is-open {
        color: #087A4A;
    }

    .mon-admission-note.is-closed {
        color: #6B7280;
    }

    .mon-admission-note.is-full {
        color: #B45309;
    }

    /* Status teks + titik rapi (hindari badge berlebihan) */
    .mon-status-dot {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 700;
    }

    .mon-status-dot::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .mon-status-dot--green { color: #085A34; }
    .mon-status-dot--green::before { background: #10B981; }

    .mon-status-dot--amber { color: #92400E; }
    .mon-status-dot--amber::before { background: #F59E0B; }

    .mon-status-dot--blue { color: #1D4ED8; }
    .mon-status-dot--blue::before { background: #3B82F6; }

    .mon-status-dot--gray { color: #5B6B63; }
    .mon-status-dot--gray::before { background: #9CA3AF; }

    /* Chip status ujian (fokus utama Monitoring) */
    .mon-exam-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.24rem 0.65rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .mon-exam-chip--done {
        background: #E8F6EE;
        color: #085A34;
    }

    .mon-exam-chip--pending {
        background: #FEF3C7;
        color: #92400E;
    }

    /* Tombol detail ringan agar tidak menyaingi tombol Perbarui */
    .mon-detail-btn {
        border: none;
        background: transparent;
        color: #486154;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.34rem 0.55rem;
        border-radius: 8px;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .mon-detail-btn:hover {
        background: #EEF6F1;
        color: #06523A;
    }

    /* Footer panel ringkas 1 baris */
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

    .own-next-link {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-weight: 700;
        color: #06523A;
        text-decoration: none;
    }

    .own-next-link:hover {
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
        .own-page-head {
            padding: 1rem 1.05rem;
        }

        .own-toolbar {
            padding: 0.85rem 1.05rem;
        }

        .own-period-form {
            width: 100%;
        }

        .own-period-form .form-select {
            width: 100%;
            min-width: 0;
        }

        .own-panel-foot {
            padding: 0.85rem 1.05rem;
        }
    }
</style>
@endpush

@section('content')
    @php
        $totalMonCount = $monitoringRows->count();
        $selesaiLengkapCount = $monitoringRows->where('perlu_tindak_lanjut', false)->count();
    @endphp

    <div class="own-page-wrap">
        <!-- 1. Header Bersih + Stepper Alur 2 Langkah -->
        <header class="own-page-head">
            <div>
                <h1 class="own-page-title">Monitoring Periode &amp; Ujian</h1>
                <p class="own-page-sub">
                    Pantau perkembangan pembelajaran, penyelesaian periode, dan pelaksanaan ujian setiap kelompok kelas.
                </p>
            </div>
            <nav class="own-flow-steps" aria-label="Alur Pembukaan Kelompok Kelas">
                <span class="own-flow-step is-active" aria-current="step">
                    <span class="own-flow-num">1</span>
                    <span>Monitoring &amp; Ujian</span>
                </span>
                <i class="bi bi-chevron-right own-flow-arrow" aria-hidden="true"></i>
                <a href="{{ route('owner.evaluasi') }}" class="own-flow-step">
                    <span class="own-flow-num">2</span>
                    <span>Evaluasi Pembukaan Kelas</span>
                </a>
            </nav>
        </header>

        @include('partials.flash-alerts')

        <!-- 2. Panel Utama: KPI Strip + Filter + Tabel Tunggal -->
        <section class="own-panel" aria-label="Pemantauan Kelompok Kelas Berjalan">
            <!-- KPI Strip (100% data aktual controller) -->
            <div class="own-kpi-strip">
                <div class="own-kpi-item">
                    <div>
                        <div class="own-kpi-label">Perlu Tindak Lanjut</div>
                        <div class="own-kpi-hint">Periode atau ujian belum tuntas</div>
                    </div>
                    <div class="own-kpi-num {{ $perluTindakLanjutCount > 0 ? 'is-amber' : '' }}">{{ $perluTindakLanjutCount }}</div>
                </div>
                <div class="own-kpi-item">
                    <div>
                        <div class="own-kpi-label">Periode Belajar Selesai</div>
                        <div class="own-kpi-hint">Kelompok tuntas masa belajar</div>
                    </div>
                    <div class="own-kpi-num">{{ $periodeSelesaiCount }}</div>
                </div>
                <div class="own-kpi-item">
                    <div>
                        <div class="own-kpi-label">Ujian Terlaksana</div>
                        <div class="own-kpi-hint">Siap menjadi prasyarat evaluasi</div>
                    </div>
                    <div class="own-kpi-num">{{ $ujianTerlaksanaCount }}</div>
                </div>
            </div>

            <!-- Toolbar Filter Cepat Status + Filter Periode Aktual -->
            <div class="own-toolbar">
                <div class="own-filter-pills" role="tablist" aria-label="Filter status kelompok">
                    <button type="button" class="own-filter-pill is-active js-mon-status-filter" data-filter="all">
                        Semua ({{ $totalMonCount }})
                    </button>
                    <button type="button" class="own-filter-pill js-mon-status-filter" data-filter="pending">
                        Perlu Tindak Lanjut ({{ $perluTindakLanjutCount }})
                    </button>
                    <button type="button" class="own-filter-pill js-mon-status-filter" data-filter="done">
                        Selesai &amp; Ujian Terlaksana ({{ $selesaiLengkapCount }})
                    </button>
                </div>

                <form method="GET" action="{{ route('owner.monitoring') }}" class="own-period-form">
                    <label for="filter-periode" class="visually-hidden">Filter Periode Mulai Kelas</label>
                    <select id="filter-periode" name="periode" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Periode ({{ $totalMonCount }} kelompok)</option>
                        @foreach($periodeOptions as $opt)
                            <option value="{{ $opt['value'] }}" {{ $selectedPeriode === $opt['value'] ? 'selected' : '' }}>
                                Periode {{ $opt['label'] }}
                            </option>
                        @endforeach
                    </select>
                    @if($selectedPeriode !== '')
                        <a href="{{ route('owner.monitoring') }}" class="btn btn-sm btn-iec-outline">Reset</a>
                    @endif
                </form>
            </div>

            <!-- Tabel Pemantauan Kelas Berjalan (5 Kolom Bersih) -->
            <div class="mon-table-wrap">
                <table class="mon-table">
                    <thead>
                        <tr>
                            <th>Kelompok &amp; Jadwal</th>
                            <th>Siswa Kelas Berjalan</th>
                            <th>Periode Belajar</th>
                            <th>Ujian Akhir Periode</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="monTableBody">
                        @forelse($monitoringRows as $row)
                            @php
                                $isHistoris = (bool) ($row['is_kelas_historis'] ?? empty($row['jenjang_pendidikan']));
                                $jenjangRow = $row['jenjang_pendidikan'] ?? null;
                                $displayNamaKelompok = $row['nama_kelompok_lengkap'] ?? $row['nama_kelompok'];
                                $legacyReason = $row['legacy_inspection']['reason'] ?? null;

                                $detailRows = [
                                    ['label' => 'Kelompok Kelas', 'value' => $displayNamaKelompok],
                                    ['label' => 'Identitas Jenjang', 'value' => $jenjangRow ?: 'Data Historis (Jenjang NULL — Tidak Menerima Siswa Baru)'],
                                    ['label' => 'Jadwal', 'value' => $row['jadwal']],
                                    ['label' => 'Guru Pengajar', 'value' => $row['nama_guru']],
                                    ['label' => 'Siswa Kelas Berjalan / Kapasitas', 'value' => $row['jumlah_siswa'] . ' / ' . $row['kapasitas'] . ' siswa (Penerimaan: ' . ($isHistoris ? 'Historis' : $row['status_penerimaan']) . ')'],
                                    ['label' => 'Tanggal Mulai', 'value' => $row['tgl_mulai']],
                                    ['label' => 'Tanggal Selesai Periode', 'value' => $row['tgl_selesai']],
                                    ['label' => 'Status Periode', 'value' => $row['status_periode']],
                                    ['label' => 'Tanggal Ujian', 'value' => $row['tgl_ujian']],
                                    ['label' => 'Status Ujian', 'value' => $row['status_ujian']],
                                    ['label' => 'Ringkasan Ujian', 'value' => $row['ringkasan_ujian']],
                                    ['label' => 'Catatan Evaluasi', 'value' => $row['catatan_evaluasi']],
                                ];
                                if ($isHistoris && $legacyReason) {
                                    $detailRows[] = ['label' => 'Audit Data Historis', 'value' => $legacyReason];
                                }

                                $admRaw = mb_strtolower(trim((string) $row['status_penerimaan']));
                                $admClass = $isHistoris
                                    ? 'is-closed'
                                    : ($admRaw === 'aktif' ? 'is-open' : ($admRaw === 'penuh' ? 'is-full' : 'is-closed'));
                                $admLabel = $isHistoris
                                    ? 'Data Historis (Tidak Ditawarkan)'
                                    : ($admRaw === 'aktif'
                                        ? 'Penerimaan Aktif'
                                        : ($admRaw === 'penuh' ? 'Kuota Penuh (13/13)' : 'Ditutup (≥ 2 bln / Selesai)'));

                                $periodeDotClass = match($row['status_periode_tone']) {
                                    'green' => 'mon-status-dot--green',
                                    'yellow' => 'mon-status-dot--amber',
                                    'blue' => 'mon-status-dot--blue',
                                    default => 'mon-status-dot--gray',
                                };

                                $isExamDone = $row['status_ujian'] === 'Terlaksana';
                                $hasRealExamSummary = $row['ringkasan_ujian'] !== 'Belum ada data hasil ujian tercatat.'
                                    && $row['ringkasan_ujian'] !== 'Ujian terlaksana (rekap jumlah lulus belum diinput).';
                            @endphp
                            <tr class="js-mon-row" data-state="{{ $row['perlu_tindak_lanjut'] ? 'pending' : 'done' }}">
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <span class="mon-class-name">{{ $displayNamaKelompok }}</span>
                                        @if($jenjangRow)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.7rem;">{{ $jenjangRow }}</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size: 0.7rem;">Data Historis (Jenjang NULL)</span>
                                        @endif
                                    </div>
                                    <div class="mon-sub-text">
                                        {{ $row['jadwal'] }}
                                        @if($row['nama_guru'] !== '—')
                                            &bull; {{ $row['nama_guru'] }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="mon-student-count">{{ $row['jumlah_siswa'] }} / {{ $row['kapasitas'] }} siswa</div>
                                    <div class="mon-admission-note {{ $admClass }}">{{ $admLabel }}</div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <div class="fw-semibold" style="font-size: 0.83rem;">{{ $row['tgl_mulai'] }} &ndash; {{ $row['tgl_selesai'] }}</div>
                                    <div class="mt-1">
                                        <span class="mon-status-dot {{ $periodeDotClass }}">{{ $row['status_periode'] }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <span class="mon-exam-chip {{ $isExamDone ? 'mon-exam-chip--done' : 'mon-exam-chip--pending' }}">
                                            <i class="bi {{ $isExamDone ? 'bi-check-circle-fill' : 'bi-clock-fill' }}" aria-hidden="true"></i>
                                            <span>{{ $row['status_ujian'] }}</span>
                                        </span>
                                    </div>
                                    @if($row['tgl_ujian'] !== '—')
                                        <div class="mon-sub-text">Tgl Ujian: <strong class="text-dark">{{ $row['tgl_ujian'] }}</strong></div>
                                    @endif
                                    @if($hasRealExamSummary)
                                        <div class="mon-sub-text text-iec fw-semibold">{{ $row['ringkasan_ujian'] }}</div>
                                    @endif
                                </td>
                                <td class="text-end" style="white-space: nowrap;">
                                    <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-iec js-open-monitoring-modal"
                                            data-action="{{ route('owner.monitoring.update', $row['id']) }}"
                                            data-nama="{{ $row['nama_kelompok'] }} ({{ $row['jadwal'] }})"
                                            data-guru="{{ $row['raw_nama_guru'] }}"
                                            data-mulai="{{ $row['raw_periode_mulai'] }}"
                                            data-selesai="{{ $row['raw_periode_selesai'] }}"
                                            data-status-periode="{{ $row['raw_status_periode'] }}"
                                            data-status-ujian="{{ $row['raw_status_ujian'] }}"
                                            data-tgl-ujian="{{ $row['raw_tgl_ujian'] }}"
                                            data-lulus="{{ $row['raw_jumlah_lulus'] ?? '' }}"
                                            data-tidak-lulus="{{ $row['raw_jumlah_tidak_lulus'] ?? '' }}"
                                            data-catatan="{{ $row['raw_catatan_monitoring'] }}"
                                        >
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Perbarui
                                        </button>
                                        <button
                                            type="button"
                                            class="mon-detail-btn js-iec-detail"
                                            data-detail-title="Detail Pemantauan — {{ $row['nama_kelompok'] }}"
                                            data-detail-rows='@json($detailRows)'
                                            title="Lihat Detail"
                                        >
                                            <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat Detail
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="iec-empty-state">
                                        <i class="bi bi-journal-text" aria-hidden="true"></i>
                                        <p class="mb-0">Belum ada data kelompok kelas pada periode yang dipilih.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                        <tr id="monFilterEmptyRow" class="d-none">
                            <td colspan="5">
                                <div class="iec-empty-state py-4">
                                    <p class="mb-0">Tidak ada kelompok kelas yang cocok dengan filter status ini.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Ringkas 1 Baris (Penegasan Perbedaan Data + Tautan Langkah Berikutnya) -->
            <div class="own-panel-foot">
                <span>
                    <i class="bi bi-info-circle me-1 text-iec" aria-hidden="true"></i>
                    Kolom <strong>Siswa Kelas Berjalan</strong> menampilkan siswa pada angkatan berjalan/lama (bukan calon siswa baru yang mengantre pembukaan kelompok).
                </span>
                <a href="{{ route('owner.evaluasi') }}" class="own-next-link">
                    <span>Lanjut ke Evaluasi Pembukaan Kelas</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </section>
    </div>

    <!-- Modal Perbarui Periode & Ujian oleh Owner (Tetap Menggunakan Backend Eksisting) -->
    <div class="modal fade" id="modalPerbaruiMonitoring" tabindex="-1" aria-labelledby="modalPerbaruiMonitoringLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form id="formPerbaruiMonitoring" method="POST" action="" class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                @csrf
                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold text-iec mb-0" id="modalPerbaruiMonitoringLabel">Perbarui Periode &amp; Ujian</h5>
                        <div id="monModalKelompokSub" class="text-iec-muted small">Kelompok Kelas IEC</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label for="monNamaGuru" class="form-label iec-label">Nama Guru Pengajar</label>
                            <input type="text" id="monNamaGuru" name="nama_guru" class="form-control iec-input" placeholder="Contoh: Miss Clara / Mr. Andi">
                        </div>

                        <div class="col-md-6">
                            <label for="monPeriodeMulai" class="form-label iec-label">Tanggal Mulai Periode</label>
                            <input type="date" id="monPeriodeMulai" name="periode_mulai" class="form-control iec-input">
                        </div>
                        <div class="col-md-6">
                            <label for="monPeriodeSelesai" class="form-label iec-label">Tanggal Selesai Periode</label>
                            <input type="date" id="monPeriodeSelesai" name="periode_selesai" class="form-control iec-input">
                        </div>

                        <div class="col-md-6">
                            <label for="monStatusPeriode" class="form-label iec-label">Status Periode <span class="text-danger">*</span></label>
                            <select id="monStatusPeriode" name="status_periode" class="form-select iec-select" required>
                                <option value="Belum Dimulai">Belum Dimulai</option>
                                <option value="Berjalan">Sedang Berjalan</option>
                                <option value="Selesai">Selesai (Tuntas 1 Periode)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="monStatusUjian" class="form-label iec-label">Status Ujian Akhir Periode <span class="text-danger">*</span></label>
                            <select id="monStatusUjian" name="status_ujian" class="form-select iec-select" required>
                                <option value="Belum">Belum Terlaksana</option>
                                <option value="Terlaksana">Terlaksana</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="monTglUjian" class="form-label iec-label">Tanggal Ujian</label>
                            <input type="date" id="monTglUjian" name="tgl_ujian" class="form-control iec-input">
                        </div>
                        <div class="col-md-4">
                            <label for="monJumlahLulus" class="form-label iec-label">Siswa Lulus (Naik Level)</label>
                            <input type="number" id="monJumlahLulus" name="jumlah_lulus" min="0" max="13" class="form-control iec-input" placeholder="0–13">
                        </div>
                        <div class="col-md-4">
                            <label for="monJumlahTidakLulus" class="form-label iec-label">Tidak Lulus (Mengulang)</label>
                            <input type="number" id="monJumlahTidakLulus" name="jumlah_tidak_lulus" min="0" max="13" class="form-control iec-input" placeholder="0–13">
                        </div>

                        <div class="col-md-12">
                            <label for="monCatatan" class="form-label iec-label">Catatan Monitoring Owner (Opsional)</label>
                            <textarea id="monCatatan" name="catatan_monitoring" rows="2" class="form-control iec-input" placeholder="Contoh: Seluruh siswa telah mengikuti ujian akhir dan siap lanjut ke Level 2..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-iec px-4">
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        // 1. Modal Perbarui Monitoring (fungsi backend eksisting)
        const modalEl = document.getElementById('modalPerbaruiMonitoring');
        const formEl = document.getElementById('formPerbaruiMonitoring');
        if (modalEl && formEl) {
            const subEl = document.getElementById('monModalKelompokSub');
            const guruEl = document.getElementById('monNamaGuru');
            const mulaiEl = document.getElementById('monPeriodeMulai');
            const selesaiEl = document.getElementById('monPeriodeSelesai');
            const statusPeriodeEl = document.getElementById('monStatusPeriode');
            const statusUjianEl = document.getElementById('monStatusUjian');
            const tglUjianEl = document.getElementById('monTglUjian');
            const lulusEl = document.getElementById('monJumlahLulus');
            const tidakLulusEl = document.getElementById('monJumlahTidakLulus');
            const catatanEl = document.getElementById('monCatatan');

            document.addEventListener('click', function (e) {
                const btn = e.target.closest('.js-open-monitoring-modal');
                if (!btn) return;

                formEl.action = btn.getAttribute('data-action') || '';
                if (subEl) subEl.textContent = btn.getAttribute('data-nama') || 'Kelompok Kelas IEC';
                if (guruEl) guruEl.value = btn.getAttribute('data-guru') || '';
                if (mulaiEl) mulaiEl.value = btn.getAttribute('data-mulai') || '';
                if (selesaiEl) selesaiEl.value = btn.getAttribute('data-selesai') || '';
                if (statusPeriodeEl) statusPeriodeEl.value = btn.getAttribute('data-status-periode') || 'Berjalan';
                if (statusUjianEl) statusUjianEl.value = btn.getAttribute('data-status-ujian') || 'Belum';
                if (tglUjianEl) tglUjianEl.value = btn.getAttribute('data-tgl-ujian') || '';
                if (lulusEl) lulusEl.value = btn.getAttribute('data-lulus') || '';
                if (tidakLulusEl) tidakLulusEl.value = btn.getAttribute('data-tidak-lulus') || '';
                if (catatanEl) catatanEl.value = btn.getAttribute('data-catatan') || '';

                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });
        }

        // 2. Filter cepat status di sisi frontend (tanpa mengubah query backend)
        const pills = document.querySelectorAll('.js-mon-status-filter');
        const rows = document.querySelectorAll('.js-mon-row');
        const emptyFilterRow = document.getElementById('monFilterEmptyRow');

        if (pills.length && rows.length) {
            pills.forEach(function (pill) {
                pill.addEventListener('click', function () {
                    const target = pill.getAttribute('data-filter') || 'all';
                    pills.forEach(function (p) { p.classList.remove('is-active'); });
                    pill.classList.add('is-active');

                    let visibleCount = 0;
                    rows.forEach(function (row) {
                        const state = row.getAttribute('data-state');
                        const show = target === 'all' || state === target;
                        row.classList.toggle('d-none', !show);
                        if (show) visibleCount++;
                    });

                    if (emptyFilterRow) {
                        emptyFilterRow.classList.toggle('d-none', visibleCount > 0);
                    }
                });
            });
        }
    })();
</script>
@endpush
