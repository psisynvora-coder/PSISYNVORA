@extends('layouts.dashboard')

@section('title', 'Dashboard Owner - IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner mb-4">
        <h2 class="fw-bold mb-1">Dashboard Owner</h2>
        <p class="mb-0 text-white-50">Monitoring operasional IEC dan evaluasi pembukaan kelompok kelas.</p>
    </div>

    @if(isset($totalWaitingTest) && $totalWaitingTest > 0)
        <div class="alert alert-warning border-0 shadow-sm rounded-4 p-3.5 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-person-check-fill text-warning fs-3"></i>
                <div>
                    <strong class="d-block text-dark">{{ $totalWaitingTest }} Calon Siswa Pernah Kursus Menunggu Tes Penempatan</strong>
                    <span class="small text-secondary">Sesuai SRS FR-025 & FR-026, calon siswa memerlukan penilaian dan penetapan level/jadwal oleh Owner sebelum dapat masuk ke Waiting List.</span>
                </div>
            </div>
            <a href="{{ route('owner.placement-tests.index') }}" class="btn btn-warning text-dark fw-bold px-3 py-1.5 rounded-pill small text-nowrap">
                Lihat & Nilai Tes &rarr;
            </a>
        </div>
    @endif

    <!-- 4 Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="dash-stat-card">
                <div class="dash-stat-label">CALON SISWA BARU</div>
                <div class="dash-stat-value text-dark">{{ $totalCandidates }}</div>
                <div class="dash-stat-desc">Total pendaftar</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dash-stat-card">
                <div class="dash-stat-label">WAITING LIST</div>
                <div class="dash-stat-value text-dark">{{ $totalWaiting }}</div>
                <div class="dash-stat-desc">Calon siswa baru</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dash-stat-card">
                <div class="dash-stat-label">KELOMPOK KELAS</div>
                <div class="dash-stat-value text-dark">{{ $totalGroups }}</div>
                <div class="dash-stat-desc">4 jenis kelas &times; 2 level</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dash-stat-card">
                <div class="dash-stat-label">KAPASITAS PER KELOMPOK</div>
                <div class="dash-stat-value text-dark">{{ $rules->max_students ?? 13 }}</div>
                <div class="dash-stat-desc">Maksimal siswa</div>
            </div>
        </div>
    </div>

    <!-- Middle Row: Monitoring Periode & Ringkasan Waiting List -->
    <div class="row g-4 mb-4">
        <!-- Monitoring Periode & Ujian -->
        <div class="col-lg-6">
            <div class="dash-box h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0" style="color: var(--iec-green);">Monitoring Periode & Ujian</h5>
                        <a href="{{ route('owner.monitoring') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            Detail <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <label class="text-muted small fw-semibold d-block mb-1">Periode pembelajaran</label>
                    <h4 class="fw-bold text-dark mb-3">Periode aktif: sesuai data IEC</h4>
                    <label class="text-muted small fw-semibold d-block mb-1">Status periode sebelumnya</label>
                    <div class="p-3 rounded-3 mb-3" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
                        <span class="small fw-semibold" style="color: var(--iec-green);">
                            <i class="bi bi-info-circle-fill me-1"></i> Status penyelesaian periode dan ujian dicatat Admin.
                        </span>
                    </div>
                </div>
                <div class="pt-2 border-top">
                    <a href="{{ route('owner.monitoring') }}" class="small fw-bold text-decoration-none" style="color: var(--iec-green);">
                        Pantau kelayakan buka kelompok &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- Ringkasan Waiting List per Kelompok -->
        <div class="col-lg-6">
            <div class="dash-box h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: var(--iec-green);">Ringkasan Waiting List per Kelompok</h5>
                    <a href="{{ route('owner.reports') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                        Lihat Laporan
                    </a>
                </div>
                <div class="d-flex flex-column gap-3">
                    @forelse($levelsSummary->take(4) as $lvl)
                        <div>
                            <div class="d-flex justify-content-between small fw-semibold mb-1">
                                <span>{{ $lvl['name'] }}</span>
                                <span class="fw-bold" style="color: var(--iec-green);">
                                    {{ $lvl['waiting_count'] }}
                                    @if($lvl['is_quota_eligible'])
                                        <span class="badge bg-success-subtle text-success ms-1">Batas 5-13 Terpenuhi</span>
                                    @endif
                                </span>
                            </div>
                            <div class="progress" style="height: 10px; background-color: #e9ecef; border-radius: 999px;">
                                <div class="progress-bar" role="progressbar" 
                                     style="width: {{ $lvl['percentage'] }}%; background-color: var(--iec-green); border-radius: 999px;" 
                                     aria-valuenow="{{ $lvl['waiting_count'] }}" aria-valuemin="0" aria-valuemax="13"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Belum ada data antrean waiting list.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Row: Hasil Evaluasi & Aturan Pembukaan Kelas -->
    <div class="row g-4">
        <!-- Hasil Evaluasi Pembukaan Kelas -->
        <div class="col-lg-6">
            <div class="dash-box h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: var(--iec-green);">Hasil Evaluasi Pembukaan Kelas</h5>
                    <a href="{{ route('owner.evaluations') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                        Kelola Evaluasi
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Kelompok kelas</th>
                                <th class="text-center">Hasil</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse($evaluations as $eval)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $eval->classGroup?->name ?? 'Kelompok #' . $eval->class_group_id }}</td>
                                    <td class="text-center">
                                        <span class="fw-bold {{ $eval->result === 'layak' ? 'text-success' : 'text-danger' }}">
                                            {{ $eval->result === 'layak' ? 'Layak' : 'Belum' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $eval->status === 'diproses' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} text-capitalize px-2 py-1">
                                            {{ $eval->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-3 text-muted">Belum ada evaluasi pembukaan kelas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Aturan Pembukaan Kelas -->
        <div class="col-lg-6">
            <div class="dash-box h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0" style="color: var(--iec-green);">Aturan Pembukaan Kelas</h5>
                        <a href="{{ route('owner.rules') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            Ubah Aturan
                        </a>
                    </div>
                    <ul class="list-unstyled d-flex flex-column gap-2 small text-secondary mb-3">
                        <li class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <span><strong>Jumlah calon siswa menunggu:</strong> {{ $rules->min_students ?? 5 }}–{{ $rules->max_students ?? 13 }}</span>
                        </li>
                        <li class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <span>Periode sebelumnya telah selesai</span>
                        </li>
                        <li class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <span>Ujian periode sebelumnya telah dilaksanakan</span>
                        </li>
                    </ul>

                    <div class="p-3 rounded-3" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
                        <strong class="d-block small text-dark mb-1">Tes / Penentuan Penempatan:</strong>
                        <p class="small text-muted mb-0">Owner menentukan kelas, level, dan jadwal dari hasil tes.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
