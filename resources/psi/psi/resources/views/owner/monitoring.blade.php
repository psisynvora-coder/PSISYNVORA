@extends('layouts.dashboard')

@section('title', 'Monitoring Periode & Ujian - IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner mb-4">
        <h2 class="fw-bold mb-1">Monitoring Periode & Ujian</h2>
        <p class="mb-0 text-white-50">Pantau penyelesaian pembelajaran dan ujian sebelum membuka kelompok baru.</p>
    </div>

    <!-- Filters & Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-2">
            <select class="form-select bg-white border shadow-none" style="min-width: 260px;" onchange="window.location.href=this.value">
                <option value="{{ route('owner.monitoring') }}" selected>Periode aktif: sesuai data IEC</option>
                <option value="{{ route('owner.monitoring', ['period_status' => 'selesai']) }}">Periode: Selesai</option>
                <option value="{{ route('owner.monitoring', ['period_status' => 'berjalan']) }}">Periode: Sedang Berjalan</option>
            </select>
        </div>
        <div>
            <a href="{{ route('owner.reports') }}" class="btn btn-outline-success px-4 py-2 rounded-3 fw-semibold">
                Lihat laporan
            </a>
        </div>
    </div>

    <!-- 3 Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Periode pembelajaran</div>
                <div class="dash-stat-value fs-4" style="color: var(--iec-green);">Sesuai data IEC</div>
                <div class="dash-stat-desc">{{ $totalGroups }} kelompok terdaftar</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Status periode sebelumnya</div>
                <div class="dash-stat-value fs-4" style="color: var(--iec-green);">Dicatat Admin</div>
                <div class="dash-stat-desc">{{ $completedPeriods }} kelompok berstatus 'Selesai'</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Pelaksanaan ujian</div>
                <div class="dash-stat-value fs-4" style="color: var(--iec-green);">Dicatat Admin</div>
                <div class="dash-stat-desc">{{ $completedExams }} kelompok ujian 'Terlaksana'</div>
            </div>
        </div>
    </div>

    <!-- Pemantauan Kelompok Kelas Table Box -->
    <div class="dash-box mb-4">
        <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Pemantauan kelompok kelas</h5>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-secondary">
                        <th class="ps-3">Kelompok kelas</th>
                        <th>Periode sebelumnya</th>
                        <th>Ujian</th>
                        <th class="text-end pe-3">Tindak lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classGroups as $group)
                        <tr>
                            <td class="ps-3 py-3">
                                <div class="fw-bold text-dark">{{ $group->name }}</div>
                                <small class="text-muted">{{ $group->code }} &bull; {{ $group->scheduleSlot?->day_group }} {{ $group->scheduleSlot?->time_slot }}</small>
                            </td>
                            <td>
                                @if($group->period_status === 'selesai')
                                    <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i> Selesai</span>
                                @elseif($group->period_status === 'berjalan')
                                    <span class="text-primary fw-semibold"><i class="bi bi-play-circle-fill me-1"></i> Berjalan</span>
                                @else
                                    <span class="text-secondary fw-semibold">Menunggu konfirmasi</span>
                                @endif
                            </td>
                            <td>
                                @if($group->exam_status === 'terlaksana')
                                    <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i> Terlaksana</span>
                                @elseif($group->exam_status === 'belum')
                                    <span class="text-danger fw-semibold"><i class="bi bi-x-circle-fill me-1"></i> Belum terlaksana</span>
                                @else
                                    <span class="text-secondary fw-semibold">Menunggu</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                @if($group->period_status === 'selesai' && $group->exam_status === 'terlaksana')
                                    <a href="{{ route('owner.evaluations', ['selected_group_id' => $group->id]) }}" class="btn btn-sm btn-link text-success fw-bold text-decoration-none">
                                        Evaluasi kelas &rarr;
                                    </a>
                                @else
                                    <span class="text-success fw-bold small">Pantau periode</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Tidak ada data kelompok kelas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Notice Box -->
    <div class="p-3 rounded-3 mb-4" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
        <span class="small fw-semibold" style="color: var(--iec-green);">
            Status penyelesaian periode dan ujian dicatat Admin. Owner meninjau kesiapan pembukaan kelompok kelas berikutnya.
        </span>
    </div>

    <!-- Action Button -->
    <div>
        <a href="{{ route('owner.evaluations') }}" class="btn btn-iec-primary px-4 py-2 fs-6">
            Evaluasi pembukaan kelas
        </a>
    </div>
@endsection

