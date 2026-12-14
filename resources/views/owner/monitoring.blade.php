@extends('layouts.dashboard')

@section('title', 'Monitoring Periode & Ujian — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .mon-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 12px;
    }

    .mon-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 0.84rem;
        margin: 0;
    }

    .mon-table thead th {
        background-color: #EFF7F2;
        color: #1D4433;
        font-weight: 700;
        font-size: 0.77rem;
        padding: 11px 12px;
        border-bottom: 1px solid #DCEBE2;
        white-space: nowrap;
    }

    .mon-table thead th:first-child {
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
    }

    .mon-table thead th:last-child {
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
    }

    .mon-table tbody td {
        padding: 13px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #1E3228;
    }

    .mon-table tbody tr:last-child td {
        border-bottom: none;
    }

    .mon-table tbody tr:hover td {
        background-color: #F8FCF9;
    }

    .mon-meta-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        background: #EDF7F1;
        color: #085A34;
    }
</style>
@endpush

@section('content')
    <!-- Header Halaman -->
    <div class="iec-banner mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="mb-1">Monitoring Periode &amp; Ujian</h1>
                <p class="mb-0">Pantau perkembangan pembelajaran, penyelesaian periode, dan pelaksanaan ujian setiap kelompok kelas.</p>
            </div>
            <a href="{{ route('owner.laporan') }}" class="btn btn-light fw-semibold px-3 py-2" style="color: #0f6b3a; border-radius: 10px; font-size: 0.86rem;">
                <i class="bi bi-file-earmark-bar-graph me-1" aria-hidden="true"></i>Lihat Laporan
            </a>
        </div>
    </div>

    @include('partials.flash-alerts')

    <!-- Filter Periode (berdasarkan data aktual database) -->
    <div class="iec-card mb-4" style="padding: 16px 20px;">
        <form method="GET" action="{{ route('owner.monitoring') }}" class="row g-3 align-items-end">
            <div class="col-md-6 col-lg-5">
                <label for="filter-periode" class="form-label iec-label mb-1">Filter Periode Mulai Kelas</label>
                <select id="filter-periode" name="periode" class="form-select iec-select" onchange="this.form.submit()">
                    <option value="">Semua Periode Tersedia ({{ $monitoringRows->count() }} kelompok)</option>
                    @foreach($periodeOptions as $opt)
                        <option value="{{ $opt['value'] }}" {{ $selectedPeriode === $opt['value'] ? 'selected' : '' }}>
                            Periode {{ $opt['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-lg-7 d-flex flex-wrap align-items-center justify-content-md-end gap-2">
                @if($selectedPeriode !== '')
                    <a href="{{ route('owner.monitoring') }}" class="btn btn-iec-outline">
                        <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset Filter
                    </a>
                @endif
                <span class="text-iec-muted" style="font-size: 0.82rem;">
                    Menampilkan <strong>{{ $monitoringRows->count() }}</strong> kelompok kelas aktif &amp; lulusan IEC.
                </span>
            </div>
        </form>
    </div>

    <!-- Ringkasan Monitoring (3 Kartu Konsisten) -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="iec-stat-card h-100 d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px; background: #e8f5ee; color: #0f6b3a;">
                    <i class="bi bi-calendar-check-fill fs-5" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="iec-stat-label">PERIODE BELAJAR SELESAI</div>
                    <div class="iec-stat-value">{{ $periodeSelesaiCount }}</div>
                    <div class="iec-stat-sub">Kelompok yang telah menuntaskan periode</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card h-100 d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px; background: #e8f5ee; color: #0f6b3a;">
                    <i class="bi bi-patch-check-fill fs-5" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="iec-stat-label">UJIAN TERLAKSANA</div>
                    <div class="iec-stat-value">{{ $ujianTerlaksanaCount }}</div>
                    <div class="iec-stat-sub">Kelompok dengan pelaksanaan ujian tercatat</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card h-100 d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px; background: #fef3c7; color: #b45309;">
                    <i class="bi bi-clipboard-check fs-5" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="iec-stat-label">PERLU TINDAK LANJUT</div>
                    <div class="iec-stat-value amber">{{ $perluTindakLanjutCount }}</div>
                    <div class="iec-stat-sub">Periode atau ujian belum selesai sepenuhnya</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Pemantauan Kelompok Kelas -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="iec-card-title mb-1">Pemantauan Kelompok Kelas Kursus IEC</div>
                <div class="text-iec-muted" style="font-size: 0.82rem;">
                    Daftar kelompok siswa yang sedang atau telah menyelesaikan periode kursus dan ujian kenaikan level di IEC. Klik <strong>Perbarui</strong> untuk mencatat selesai periode, tanggal ujian, serta rekap kelulusan.
                </div>
            </div>
        </div>

        <div class="mon-table-wrap">
            <table class="mon-table">
                <thead>
                    <tr>
                        <th>Kelompok Kelas IEC</th>
                        <th>Periode Belajar</th>
                        <th>Status Periode</th>
                        <th>Ujian Akhir Periode</th>
                        <th class="text-end">Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($monitoringRows as $row)
                        @php
                            $detailRows = [
                                ['label' => 'Kelompok Kelas', 'value' => $row['nama_kelompok']],
                                ['label' => 'Jadwal', 'value' => $row['jadwal']],
                                ['label' => 'Guru Pengajar', 'value' => $row['nama_guru']],
                                ['label' => 'Siswa Aktif / Kapasitas', 'value' => $row['jumlah_siswa'] . ' / ' . $row['kapasitas'] . ' siswa (Penerimaan: ' . $row['status_penerimaan'] . ')'],
                                ['label' => 'Tanggal Mulai', 'value' => $row['tgl_mulai']],
                                ['label' => 'Tanggal Selesai Periode', 'value' => $row['tgl_selesai']],
                                ['label' => 'Status Periode', 'value' => $row['status_periode']],
                                ['label' => 'Tanggal Ujian', 'value' => $row['tgl_ujian']],
                                ['label' => 'Status Ujian', 'value' => $row['status_ujian']],
                                ['label' => 'Ringkasan Ujian', 'value' => $row['ringkasan_ujian']],
                                ['label' => 'Catatan Evaluasi', 'value' => $row['catatan_evaluasi']],
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $row['nama_kelompok'] }}</div>
                                <div class="text-iec-muted" style="font-size: 0.76rem;">
                                    {{ $row['jadwal'] }}
                                    @if($row['nama_guru'] !== '—')
                                        &bull; Pengajar: <strong>{{ $row['nama_guru'] }}</strong>
                                    @endif
                                </div>
                                <div class="mt-1">
                                    <span class="mon-meta-pill">
                                        <i class="bi bi-people-fill" aria-hidden="true"></i>
                                        {{ $row['jumlah_siswa'] }}/{{ $row['kapasitas'] }} siswa kursus IEC
                                    </span>
                                </div>
                            </td>
                            <td style="white-space: nowrap;">
                                <div class="fw-semibold">{{ $row['tgl_mulai'] }}</div>
                                <div class="text-iec-muted" style="font-size: 0.75rem;">s/d {{ $row['tgl_selesai'] }}</div>
                            </td>
                            <td>
                                @include('partials.status-badge', [
                                    'status' => $row['status_periode'],
                                    'tone' => $row['status_periode_tone'],
                                    'size' => 'sm',
                                ])
                            </td>
                            <td>
                                <div class="mb-1">
                                    @include('partials.status-badge', [
                                        'status' => $row['status_ujian'],
                                        'tone' => $row['status_ujian_tone'],
                                        'size' => 'sm',
                                    ])
                                </div>
                                <div class="text-iec-muted" style="font-size: 0.76rem;">
                                    Tgl Ujian: <strong class="text-dark">{{ $row['tgl_ujian'] }}</strong>
                                </div>
                                @if($row['ringkasan_ujian'] !== 'Belum ada data hasil ujian tercatat.')
                                    <div class="text-iec" style="font-size: 0.74rem;">{{ $row['ringkasan_ujian'] }}</div>
                                @endif
                            </td>
                            <td class="text-end" style="white-space: nowrap;">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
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
                                        class="btn btn-sm btn-iec-outline js-iec-detail"
                                        data-detail-title="Detail Pemantauan — {{ $row['nama_kelompok'] }}"
                                        data-detail-rows='@json($detailRows)'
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
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bagian Terpisah: Evaluasi Pembukaan Kelas -->
    <div class="iec-card" style="border-left: 4px solid #0f6b3a;">
        <div class="row g-3 align-items-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-mortarboard-fill text-iec" aria-hidden="true"></i>
                    <div class="iec-card-title mb-0">Evaluasi Pembukaan Kelas</div>
                </div>
                <p class="text-iec-muted mb-0" style="font-size: 0.86rem; line-height: 1.55;">
                    Owner menggunakan informasi penyelesaian periode pembelajaran dan pelaksanaan ujian di atas sebagai bahan pertimbangan sebelum membuka kelompok kelas berikutnya. Sistem tidak membuka kelas secara otomatis; setiap keputusan pembukaan kelompok kelas baru tetap dilakukan langsung oleh Owner.
                </p>
            </div>
            <div class="col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
                <a href="{{ route('owner.evaluasi') }}" class="btn btn-iec px-3">
                    Evaluasi Pembukaan Kelas
                </a>
                <a href="{{ route('owner.dashboard') }}" class="btn btn-iec-outline px-3">
                    Dashboard Owner
                </a>
            </div>
        </div>
    </div>

    <!-- Modal Perbarui Periode & Ujian oleh Owner -->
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
        const modalEl = document.getElementById('modalPerbaruiMonitoring');
        const formEl = document.getElementById('formPerbaruiMonitoring');
        if (!modalEl || !formEl) return;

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
    })();
</script>
@endpush
