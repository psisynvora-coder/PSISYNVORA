@extends('layouts.dashboard')

@section('title', 'Laporan Operasional - IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner mb-4">
        <h2 class="fw-bold mb-1">Laporan Operasional IEC</h2>
        <p class="mb-0 text-white-50">Ringkasan pendaftaran, antrean, kelompok kelas, dan evaluasi pembukaan.</p>
    </div>

    <!-- Filters & Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form method="GET" action="{{ route('owner.reports') }}" class="d-flex flex-wrap align-items-center gap-2">
            <select class="form-select bg-white border shadow-none" style="min-width: 220px;" onchange="this.form.submit()">
                <option value="all" selected>Periode: sesuai data IEC</option>
            </select>

            <select name="level_id" class="form-select bg-white border shadow-none" style="min-width: 200px;" onchange="this.form.submit()">
                <option value="all">Semua kelompok</option>
                @foreach($levelsSummary as $lvl)
                    <option value="{{ $lvl['id'] }}" {{ request('level_id') == $lvl['id'] ? 'selected' : '' }}>
                        {{ $lvl['name'] }}
                    </option>
                @endforeach
            </select>
        </form>

        <div>
            <a href="{{ route('owner.reports', ['print' => 1]) }}" target="_blank" class="btn btn-iec-primary px-4 py-2">
                <i class="bi bi-printer me-1"></i> Unduh laporan
            </a>
        </div>
    </div>

    <!-- 4 Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Calon siswa baru</div>
                <div class="dash-stat-value text-dark">{{ $totalCandidates }}</div>
                <div class="dash-stat-desc">Total terdaftar</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Waiting list</div>
                <div class="dash-stat-value text-dark">{{ $totalWaiting }}</div>
                <div class="dash-stat-desc">Calon siswa aktif</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Kelompok kelas</div>
                <div class="dash-stat-value text-dark">{{ $totalGroups }}</div>
                <div class="dash-stat-desc">Total kelas aktif</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Kapasitas kelompok</div>
                <div class="dash-stat-value text-dark">{{ $maxCapacity }}</div>
                <div class="dash-stat-desc">Maksimal siswa</div>
            </div>
        </div>
    </div>

    <!-- Ringkasan waiting list per kelompok -->
    <div class="dash-box mb-4">
        <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Ringkasan waiting list per kelompok</h5>
        <div class="d-flex flex-column gap-3">
            @forelse($levelsSummary as $lvl)
                <div>
                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                        <span>{{ $lvl['name'] }}</span>
                        <span class="fw-bold" style="color: var(--iec-green);">{{ $lvl['waiting_count'] }}</span>
                    </div>
                    <div class="progress" style="height: 10px; background-color: #e9ecef; border-radius: 999px;">
                        <div class="progress-bar" role="progressbar" 
                             style="width: {{ $lvl['percentage'] }}%; background-color: var(--iec-green); border-radius: 999px;" 
                             aria-valuenow="{{ $lvl['waiting_count'] }}" aria-valuemin="0" aria-valuemax="{{ $maxCapacity }}"></div>
                    </div>
                </div>
            @empty
                <p class="text-muted small mb-0">Belum ada data antrean waiting list.</p>
            @endforelse
        </div>
    </div>

    <!-- Catatan laporan -->
    <div class="dash-box mb-4">
        <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Catatan laporan</h5>
        <ul class="text-secondary small mb-0 d-flex flex-column gap-2 ps-3">
            <li>Kapasitas maksimal {{ $maxCapacity }} siswa pada setiap kelompok jadwal.</li>
            <li>Kenaikan Level 1 ke Level 2 memerlukan kelulusan ujian.</li>
            <li>Evaluasi pembukaan mempertimbangkan antrean, periode, dan ujian.</li>
        </ul>
    </div>

    <!-- Tabel Detail Operasional Kelompok Kelas -->
    <div class="dash-box mb-4">
        <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Rincian Operasional Kelompok Kelas</h5>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th class="ps-3">Kode & Nama Kelompok</th>
                        <th>Jadwal Belajar</th>
                        <th class="text-center">Siswa Aktif</th>
                        <th class="text-center">Antrean Menunggu</th>
                        <th class="text-center">Sisa Slot</th>
                        <th class="text-center pe-3">Status Kelas</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($classGroups as $group)
                        <tr>
                            <td class="ps-3 py-3">
                                <span class="fw-bold text-dark">{{ $group->name }}</span>
                                <span class="badge bg-light text-secondary border ms-1">{{ $group->code }}</span>
                            </td>
                            <td>
                                {{ $group->scheduleSlot?->day_group }} &bull; {{ $group->scheduleSlot?->time_slot }}
                            </td>
                            <td class="text-center fw-semibold">
                                {{ $group->enrolled_count }} / {{ $group->max_capacity }}
                            </td>
                            <td class="text-center fw-semibold text-success">
                                {{ $group->waiting_list_count }}
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $group->remaining_slots > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ $group->remaining_slots }} slot
                                </span>
                            </td>
                            <td class="text-center pe-3">
                                <span class="badge {{ $group->status === 'dibuka' ? 'bg-success' : 'bg-secondary' }} text-capitalize px-3 py-1">
                                    {{ $group->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Tidak ada kelompok kelas ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

