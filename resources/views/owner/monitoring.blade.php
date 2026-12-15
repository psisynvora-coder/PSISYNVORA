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
        gap: 0.45rem;
        padding: 0.55rem 1.05rem;
        border-radius: 10px;
        background: #0A683B;
        color: #FFFFFF;
        font-size: 0.84rem;
        font-weight: 700;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }

    .own-next-link:hover {
        background: #085430;
        color: #FFFFFF;
        text-decoration: none;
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
        <!-- 1. Header Banner Hijau -->
        <div class="iec-banner">
            <h1>Monitoring Periode &amp; Ujian</h1>
            <p>
                Pantau perkembangan pembelajaran, penyelesaian periode, dan pelaksanaan ujian setiap kelompok kelas.
            </p>
        </div>

        @include('partials.flash-alerts')

        @if(isset($materialWarnings) && $materialWarnings->isNotEmpty())
            <div class="alert alert-warning border-warning-subtle mb-0" role="alert" style="border-radius: 12px; font-size: 0.84rem;">
                <div class="fw-bold text-dark mb-1">
                    <i class="bi bi-exclamation-triangle-fill text-warning me-1" aria-hidden="true"></i>
                    Peringatan Perkembangan Materi ({{ $materialWarnings->count() }} kelompok)
                </div>
                <ul class="mb-0 ps-3">
                    @foreach($materialWarnings as $mwRow)
                        <li>{{ $mwRow['material_summary']['warning_message'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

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

            <!-- Tabel Pemantauan Kelas Berjalan (6 Kolom Ringkas) -->
            <div class="mon-table-wrap">
                <table class="mon-table">
                    <thead>
                        <tr>
                            <th>Nama Kelas</th>
                            <th>Jadwal</th>
                            <th>Jumlah Siswa</th>
                            <th>Periode</th>
                            <th>Status Ujian</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="monTableBody">
                        @forelse($monitoringRows as $row)
                            @php
                                $isHistoris = (bool) ($row['is_kelas_historis'] ?? empty($row['jenjang_pendidikan']));
                                $jenjangRow = $row['jenjang_pendidikan'] ?? null;
                                $displayNamaKelompok = $row['nama_kelompok_lengkap'] ?? $row['nama_kelompok'];
                                $legacyInspection = $row['legacy_inspection'] ?? null;

                                $matSum = $row['material_summary'] ?? null;
                                $matLabel = $matSum['label'] ?? 'Belum dicatat';
                                $matLimitText = ($matSum && ($matSum['batas_peringatan'] || $matSum['batas_penutupan']))
                                    ? 'Peringatan: ' . ($matSum['batas_peringatan'] ? 'pertemuan ' . $matSum['batas_peringatan'] : '—')
                                      . ' • Tutup otomatis: ' . ($matSum['batas_penutupan'] ? 'pertemuan ' . $matSum['batas_penutupan'] : '—')
                                    : 'Belum ditetapkan Owner';

                                $detailRows = [
                                    ['label' => 'Nama Kelas', 'value' => $displayNamaKelompok],
                                    ['label' => 'Jenjang Pendidikan', 'value' => $jenjangRow ?: '—'],
                                    ['label' => 'Jadwal Belajar', 'value' => $row['jadwal']],
                                    ['label' => 'Guru Pengajar', 'value' => $row['nama_guru']],
                                    ['label' => 'Jumlah Siswa', 'value' => $row['jumlah_siswa'] . '/' . $row['kapasitas'] . ' siswa'],
                                    ['label' => 'Status Penerimaan', 'value' => $row['status_penerimaan']],
                                    ['label' => 'Perkembangan Materi', 'value' => $matLabel],
                                    ['label' => 'Batas Materi (Owner)', 'value' => $matLimitText],
                                    ['label' => 'Periode Belajar', 'value' => $row['tgl_mulai'] . ' – ' . $row['tgl_selesai']],
                                    ['label' => 'Status Periode', 'value' => $row['status_periode']],
                                    ['label' => 'Status Ujian Akhir', 'value' => $row['status_ujian']],
                                    ['label' => 'Tanggal Ujian', 'value' => $row['tgl_ujian']],
                                    ['label' => 'Hasil / Ringkasan Ujian', 'value' => $row['ringkasan_ujian']],
                                    ['label' => 'Catatan Evaluasi', 'value' => $row['catatan_evaluasi']],
                                ];
                                if ($isHistoris && !empty($legacyInspection['reason'])) {
                                    $detailRows[] = ['label' => 'Keterangan Data Lama', 'value' => $legacyInspection['reason']];
                                }

                                $assignJenjangPayload = ($isHistoris && !empty($legacyInspection['can_assign_jenjang']))
                                    ? [
                                        'action' => route('owner.kelas.tetapkan-jenjang', $row['id']),
                                        'detected' => $legacyInspection['detected_jenjang_group'] ?? '',
                                        'nama' => $displayNamaKelompok,
                                    ]
                                    : null;

                                $editPayload = [
                                    'action' => route('owner.monitoring.update', $row['id']),
                                    'nama' => $displayNamaKelompok . ' (' . $row['jadwal'] . ')',
                                    'guru' => $row['raw_nama_guru'],
                                    'mulai' => $row['raw_periode_mulai'],
                                    'selesai' => $row['raw_periode_selesai'],
                                    'status_periode' => $row['raw_status_periode'],
                                    'status_ujian' => $row['raw_status_ujian'],
                                    'status_penerimaan' => $row['raw_status_penerimaan'] ?? 'Dibuka',
                                    'total_pertemuan' => $row['raw_total_pertemuan'] ?? '',
                                    'pertemuan_terlaksana' => $row['raw_pertemuan_terlaksana'] ?? 0,
                                    'batas_peringatan_materi' => $row['raw_batas_peringatan_materi'] ?? '',
                                    'batas_penutupan_materi' => $row['raw_batas_penutupan_materi'] ?? '',
                                    'tgl_ujian' => $row['raw_tgl_ujian'],
                                    'lulus' => $row['raw_jumlah_lulus'] ?? '',
                                    'tidak_lulus' => $row['raw_jumlah_tidak_lulus'] ?? '',
                                    'catatan' => $row['raw_catatan_monitoring'],
                                ];

                                $periodeDotClass = match($row['status_periode_tone']) {
                                    'green' => 'mon-status-dot--green',
                                    'yellow' => 'mon-status-dot--amber',
                                    'blue' => 'mon-status-dot--blue',
                                    default => 'mon-status-dot--gray',
                                };

                                $isExamDone = $row['status_ujian'] === 'Terlaksana';
                                $examLabel = $isExamDone ? 'Terlaksana' : 'Belum Terlaksana';
                            @endphp
                            <tr class="js-mon-row" data-state="{{ $row['perlu_tindak_lanjut'] ? 'pending' : 'done' }}">
                                <td>
                                    <div class="mon-class-name">{{ $displayNamaKelompok }}</div>
                                    @if($jenjangRow)
                                        <div class="mon-sub-text">{{ $jenjangRow }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold" style="font-size: 0.83rem;">{{ $row['jadwal'] }}</div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <div class="mon-student-count">{{ $row['jumlah_siswa'] }}/{{ $row['kapasitas'] }} siswa</div>
                                    <div class="mon-sub-text">Materi: {{ $matLabel }}</div>
                                    @if(!empty($matSum['is_warning']))
                                        <div class="mon-admission-note is-full">Hampir selesai</div>
                                    @elseif($row['status_penerimaan'] === 'Ditutup')
                                        <div class="mon-admission-note is-closed">Penerimaan Ditutup</div>
                                    @endif
                                </td>
                                <td style="white-space: nowrap;">
                                    <div class="fw-semibold" style="font-size: 0.83rem;">{{ $row['tgl_mulai'] }} &ndash; {{ $row['tgl_selesai'] }}</div>
                                    <div class="mt-1">
                                        <span class="mon-status-dot {{ $periodeDotClass }}">{{ $row['status_periode'] }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="mon-exam-chip {{ $isExamDone ? 'mon-exam-chip--done' : 'mon-exam-chip--pending' }}">
                                        <i class="bi {{ $isExamDone ? 'bi-check-circle-fill' : 'bi-clock-fill' }}" aria-hidden="true"></i>
                                        <span>{{ $examLabel }}</span>
                                    </span>
                                </td>
                                <td class="text-end" style="white-space: nowrap;">
                                    <button
                                        type="button"
                                        class="mon-detail-btn js-open-mon-detail"
                                        data-title="Detail Kelompok — {{ $displayNamaKelompok }}"
                                        data-rows='@json($detailRows)'
                                        data-edit='@json($editPayload)'
                                        data-assign-jenjang='@json($assignJenjangPayload)'
                                    >
                                        <i class="bi bi-eye me-1" aria-hidden="true"></i>Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="iec-empty-state">
                                        <i class="bi bi-journal-text" aria-hidden="true"></i>
                                        <p class="mb-0">Belum ada data kelompok kelas pada periode yang dipilih.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                        <tr id="monFilterEmptyRow" class="d-none">
                            <td colspan="6">
                                <div class="iec-empty-state py-4">
                                    <p class="mb-0">Tidak ada kelompok kelas yang cocok dengan filter status ini.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Ringkas -->
            <div class="own-panel-foot justify-content-end">
                <a href="{{ route('owner.evaluasi') }}" class="own-next-link">
                    <span>Lanjut ke Evaluasi Pembukaan Kelas</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </section>
    </div>

    <!-- Modal Detail Kelompok Kelas (dengan tombol Perbarui di dalamnya) -->
    <div class="modal fade" id="modalDetailMonitoring" tabindex="-1" aria-labelledby="modalDetailMonitoringLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec mb-0" id="modalDetailMonitoringLabel">Detail Kelompok Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="monDetailRowsWrap" class="row g-2" style="font-size: 0.85rem;"></div>
                    <form id="monAssignJenjangWrap" method="POST" action="" class="mt-3 p-3 rounded-3 border bg-light d-none">
                        @csrf
                        <div class="fw-semibold text-iec mb-2" style="font-size: 0.84rem;">
                            <i class="bi bi-tag me-1" aria-hidden="true"></i>Tetapkan Kelompok Jenjang
                        </div>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-7">
                                <label for="monAssignJenjangSelect" class="form-label iec-label mb-1">Pilih Kelompok Jenjang</label>
                                <select id="monAssignJenjangSelect" name="jenjang_pendidikan" class="form-select form-select-sm iec-select" required>
                                    <option value="">-- Pilih Jenjang --</option>
                                    <option value="SD">SD</option>
                                    <option value="SMP">SMP</option>
                                    <option value="SMA/SMK">SMA/SMK</option>
                                    <option value="Umum">Umum</option>
                                </select>
                            </div>
                            <div class="col-md-5 text-end">
                                <button type="submit" class="btn btn-sm btn-iec w-100">
                                    <i class="bi bi-check2 me-1" aria-hidden="true"></i>Simpan Jenjang
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" id="btnOpenPerbaruiFromDetail" class="btn btn-iec px-4">
                        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Perbarui Periode &amp; Ujian
                    </button>
                </div>
            </div>
        </div>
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

                        <div class="col-md-4">
                            <label for="monStatusPeriode" class="form-label iec-label">Status Periode <span class="text-danger">*</span></label>
                            <select id="monStatusPeriode" name="status_periode" class="form-select iec-select" required>
                                <option value="Belum Dimulai">Belum Dimulai</option>
                                <option value="Berjalan">Sedang Berjalan</option>
                                <option value="Selesai">Selesai (Tuntas 1 Periode)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="monStatusPenerimaan" class="form-label iec-label">Penerimaan Siswa Baru</label>
                            <select id="monStatusPenerimaan" name="status_penerimaan" class="form-select iec-select">
                                <option value="Dibuka">Dibuka (Selama &lt; 13 &amp; belum batas materi)</option>
                                <option value="Ditutup">Ditutup</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="monStatusUjian" class="form-label iec-label">Status Ujian Akhir <span class="text-danger">*</span></label>
                            <select id="monStatusUjian" name="status_ujian" class="form-select iec-select" required>
                                <option value="Belum">Belum Terlaksana</option>
                                <option value="Terlaksana">Terlaksana</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="monTotalPertemuan" class="form-label iec-label">Total Pertemuan</label>
                            <input type="number" id="monTotalPertemuan" name="total_pertemuan" min="1" max="200" class="form-control iec-input" placeholder="Misal: 24">
                        </div>
                        <div class="col-md-3">
                            <label for="monPertemuanTerlaksana" class="form-label iec-label">Pertemuan Berjalan</label>
                            <input type="number" id="monPertemuanTerlaksana" name="pertemuan_terlaksana" min="0" max="200" class="form-control iec-input" placeholder="Misal: 12">
                        </div>
                        <div class="col-md-3">
                            <label for="monBatasPeringatan" class="form-label iec-label">Batas Peringatan</label>
                            <input type="number" id="monBatasPeringatan" name="batas_peringatan_materi" min="1" max="200" class="form-control iec-input" placeholder="Opsional">
                        </div>
                        <div class="col-md-3">
                            <label for="monBatasPenutupan" class="form-label iec-label">Batas Tutup Otomatis</label>
                            <input type="number" id="monBatasPenutupan" name="batas_penutupan_materi" min="1" max="200" class="form-control iec-input" placeholder="Opsional">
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
            const statusPenerimaanEl = document.getElementById('monStatusPenerimaan');
            const statusUjianEl = document.getElementById('monStatusUjian');
            const totalPertemuanEl = document.getElementById('monTotalPertemuan');
            const pertemuanTerlaksanaEl = document.getElementById('monPertemuanTerlaksana');
            const batasPeringatanEl = document.getElementById('monBatasPeringatan');
            const batasPenutupanEl = document.getElementById('monBatasPenutupan');
            const tglUjianEl = document.getElementById('monTglUjian');
            const lulusEl = document.getElementById('monJumlahLulus');
            const tidakLulusEl = document.getElementById('monJumlahTidakLulus');
            const catatanEl = document.getElementById('monCatatan');

            let pendingEditPayload = null;
            const detailModalEl = document.getElementById('modalDetailMonitoring');
            const detailTitleEl = document.getElementById('modalDetailMonitoringLabel');
            const detailWrapEl = document.getElementById('monDetailRowsWrap');
            const assignJenjangWrap = document.getElementById('monAssignJenjangWrap');
            const assignJenjangSelect = document.getElementById('monAssignJenjangSelect');
            const btnPerbaruiFromDetail = document.getElementById('btnOpenPerbaruiFromDetail');

            function openPerbaruiModal(payload) {
                if (!payload) return;
                formEl.action = payload.action || '';
                if (subEl) subEl.textContent = payload.nama || 'Kelompok Kelas IEC';
                if (guruEl) guruEl.value = payload.guru || '';
                if (mulaiEl) mulaiEl.value = payload.mulai || '';
                if (selesaiEl) selesaiEl.value = payload.selesai || '';
                if (statusPeriodeEl) statusPeriodeEl.value = payload.status_periode || 'Berjalan';
                if (statusPenerimaanEl) statusPenerimaanEl.value = payload.status_penerimaan || 'Dibuka';
                if (statusUjianEl) statusUjianEl.value = payload.status_ujian || 'Belum';
                if (totalPertemuanEl) totalPertemuanEl.value = payload.total_pertemuan !== undefined && payload.total_pertemuan !== null ? String(payload.total_pertemuan) : '';
                if (pertemuanTerlaksanaEl) pertemuanTerlaksanaEl.value = payload.pertemuan_terlaksana !== undefined && payload.pertemuan_terlaksana !== null ? String(payload.pertemuan_terlaksana) : '0';
                if (batasPeringatanEl) batasPeringatanEl.value = payload.batas_peringatan_materi !== undefined && payload.batas_peringatan_materi !== null ? String(payload.batas_peringatan_materi) : '';
                if (batasPenutupanEl) batasPenutupanEl.value = payload.batas_penutupan_materi !== undefined && payload.batas_penutupan_materi !== null ? String(payload.batas_penutupan_materi) : '';
                if (tglUjianEl) tglUjianEl.value = payload.tgl_ujian || '';
                if (lulusEl) lulusEl.value = payload.lulus !== undefined && payload.lulus !== null ? String(payload.lulus) : '';
                if (tidakLulusEl) tidakLulusEl.value = payload.tidak_lulus !== undefined && payload.tidak_lulus !== null ? String(payload.tidak_lulus) : '';
                if (catatanEl) catatanEl.value = payload.catatan || '';
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }

            document.addEventListener('click', function (e) {
                const detailBtn = e.target.closest('.js-open-mon-detail');
                if (detailBtn && detailModalEl && detailWrapEl) {
                    const title = detailBtn.getAttribute('data-title') || 'Detail Kelompok Kelas';
                    if (detailTitleEl) detailTitleEl.textContent = title;
                    let rowsData = [];
                    try { rowsData = JSON.parse(detailBtn.getAttribute('data-rows') || '[]'); } catch (err) { rowsData = []; }
                    try { pendingEditPayload = JSON.parse(detailBtn.getAttribute('data-edit') || 'null'); } catch (err) { pendingEditPayload = null; }

                    detailWrapEl.innerHTML = '';
                    rowsData.forEach(function (item) {
                        const col = document.createElement('div');
                        col.className = 'col-md-6';
                        col.innerHTML =
                            '<div class="p-2 px-3 rounded-3 border bg-light h-100">' +
                                '<div class="text-iec-muted" style="font-size: 0.72rem;">' + String(item.label || '') + '</div>' +
                                '<div class="fw-semibold text-dark mt-1">' + String(item.value || '-') + '</div>' +
                            '</div>';
                        detailWrapEl.appendChild(col);
                    });

                    let assignPayload = null;
                    try { assignPayload = JSON.parse(detailBtn.getAttribute('data-assign-jenjang') || 'null'); } catch (err) { assignPayload = null; }
                    if (assignJenjangWrap) {
                        if (assignPayload && assignPayload.action) {
                            assignJenjangWrap.action = assignPayload.action;
                            if (assignJenjangSelect) {
                                assignJenjangSelect.value = assignPayload.detected || '';
                            }
                            assignJenjangWrap.classList.remove('d-none');
                        } else {
                            assignJenjangWrap.action = '';
                            assignJenjangWrap.classList.add('d-none');
                        }
                    }

                    bootstrap.Modal.getOrCreateInstance(detailModalEl).show();
                    return;
                }

                const btn = e.target.closest('.js-open-monitoring-modal');
                if (!btn) return;
                openPerbaruiModal({
                    action: btn.getAttribute('data-action') || '',
                    nama: btn.getAttribute('data-nama') || 'Kelompok Kelas IEC',
                    guru: btn.getAttribute('data-guru') || '',
                    mulai: btn.getAttribute('data-mulai') || '',
                    selesai: btn.getAttribute('data-selesai') || '',
                    status_periode: btn.getAttribute('data-status-periode') || 'Berjalan',
                    status_ujian: btn.getAttribute('data-status-ujian') || 'Belum',
                    tgl_ujian: btn.getAttribute('data-tgl-ujian') || '',
                    lulus: btn.getAttribute('data-lulus') || '',
                    tidak_lulus: btn.getAttribute('data-tidak-lulus') || '',
                    catatan: btn.getAttribute('data-catatan') || '',
                });
            });

            if (btnPerbaruiFromDetail && detailModalEl) {
                btnPerbaruiFromDetail.addEventListener('click', function () {
                    const inst = bootstrap.Modal.getInstance(detailModalEl);
                    if (inst) inst.hide();
                    openPerbaruiModal(pendingEditPayload);
                });
            }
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
