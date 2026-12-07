@extends('layouts.dashboard')

@section('title', 'Data Kelas - Admin IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner">
        <h2 class="fw-bold mb-1">Data Kelas</h2>
        <p class="mb-0 text-white-50">Atur kelompok, jadwal pembelajaran, dan kapasitas kelas.</p>
    </div>

    <!-- Filter Bar (Gabungan Jenis Kelas & Level Jadi 1 Tombol Dropdown, Tombol Tambah Kelompok Dihapus) -->
    <div class="dash-box mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <!-- Dropdown Button Gabungan Jenis Kelas & Level -->
                <div class="dropdown">
                    <button class="btn btn-outline-success dropdown-toggle px-3.5 py-2 fw-semibold d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-funnel-fill text-success"></i>
                        <span>
                            @if(request()->filled('level_id') && request('level_id') !== 'all')
                                {{ $levels->firstWhere('id', request('level_id'))?->course?->name ?? 'Kelas' }} - {{ $levels->firstWhere('id', request('level_id'))?->name ?? 'Level' }}
                            @else
                                Semua Jenis Kelas &amp; Level
                            @endif
                        </span>
                    </button>
                    <ul class="dropdown-menu shadow-sm" style="max-height: 380px; overflow-y: auto;">
                        <li>
                            <a class="dropdown-item py-2 {{ (!request()->filled('level_id') || request('level_id') === 'all') ? 'active fw-bold' : '' }}" href="{{ route('admin.class-groups.index') }}">
                                <i class="bi bi-grid-fill me-1"></i> Semua Jenis Kelas &amp; Level
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        @foreach($courses as $course)
                            <li class="dropdown-header fw-bold text-uppercase text-dark pt-2" style="font-size: 0.72rem; letter-spacing: 0.8px;">
                                Program {{ $course->name }}
                            </li>
                            @foreach($course->levels as $lvl)
                                <li>
                                    <a class="dropdown-item py-1.5 ps-3 {{ request('level_id') == $lvl->id ? 'active fw-bold' : '' }}" href="{{ route('admin.class-groups.index', ['level_id' => $lvl->id]) }}">
                                        {{ $course->name }} &bull; {{ $lvl->name }}
                                    </a>
                                </li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>

                @if(request()->filled('level_id') && request('level_id') !== 'all')
                    <a href="{{ route('admin.class-groups.index') }}" class="btn btn-sm btn-light border text-secondary px-3 py-2">
                        <i class="bi bi-x-circle me-1"></i> Reset Filter
                    </a>
                @endif
            </div>

            <div class="text-muted small">
                Jumlah Kelas: <strong>{{ $classGroups->count() }}</strong> kelas aktif
            </div>
        </div>
    </div>

    <!-- Summary Pill -->
    <div class="p-3 rounded-3 mb-4" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
        <span class="small fw-semibold text-dark">
            <i class="bi bi-info-circle-fill text-success me-1"></i>
            {{ $classGroups->count() }} kelompok kelas &bull; 4 jenis kelas &times; 2 level &bull; Kapasitas maksimal 13 siswa per kelompok.
        </span>
    </div>

    <!-- Table Kelompok Kelas IEC -->
    <div class="dash-box mb-4">
        <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Kelompok kelas IEC</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Kelompok</th>
                        <th>Jadwal</th>
                        <th class="text-center">Periode / Ujian</th>
                        <th class="text-center">Jumlah Siswa</th>
                        <th class="text-center">Sisa slot</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($classGroups as $grp)
                        <tr>
                            <td class="fw-semibold text-dark">
                                {{ $grp->name }}
                                <div class="text-muted" style="font-size: 0.74rem;">Kode: {{ $grp->code }}</div>
                            </td>
                            <td>
                                {{ $grp->scheduleSlot?->label ?? 'Sesuai jadwal tersedia' }}
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $grp->period_status === 'selesai' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} border">
                                    Periode: {{ $grp->period_status }}
                                </span>
                                <span class="badge {{ $grp->exam_status === 'terlaksana' ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary' }} border ms-1">
                                    Ujian: {{ $grp->exam_status }}
                                </span>
                            </td>
                            <td class="text-center fw-bold">{{ $grp->enrolled_count }}</td>
                            <td class="text-center fw-bold text-success fs-6">{{ $grp->remaining_slots }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 me-1" data-bs-toggle="modal" data-bs-target="#classGroupDetailModal{{ $grp->id }}">
                                    <i class="bi bi-info-circle me-1"></i> Detail Kelas
                                </button>
                                <a href="{{ route('admin.placements.index', ['class_group_id' => $grp->id]) }}" class="btn btn-sm btn-outline-success py-1 px-2.5">
                                    Lihat Penempatan
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Belum ada kelompok kelas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="text-muted small">
        Menampilkan {{ $classGroups->count() }} kelompok &bull; Kuota dihitung untuk setiap kelompok jadwal.
    </div>

    <!-- Modals Detail Kelas -->
    @foreach($classGroups as $grp)
        <div class="modal fade" id="classGroupDetailModal{{ $grp->id }}" tabindex="-1" aria-labelledby="classGroupModalLabel{{ $grp->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                    <div class="modal-header py-3 px-4 text-white" style="background-color: var(--iec-green);">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-building fs-5"></i>
                            <div>
                                <h6 class="modal-title fw-bold text-white mb-0" id="classGroupModalLabel{{ $grp->id }}">
                                    Detail Kelompok Kelas — {{ $grp->name }}
                                </h6>
                                <span class="font-monospace small text-white-50" style="font-size: 0.78rem;">Kode: {{ $grp->code }}</span>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 text-start">
                        <!-- 1. Informasi Utama Kelas -->
                        <div class="mb-3">
                            <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                <i class="bi bi-journal-bookmark-fill text-success"></i> Informasi Kelas &amp; Jadwal
                            </h6>
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="row g-2.5 small">
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">Program Kursus:</span>
                                        <strong class="text-dark">{{ $grp->level?->course?->name ?? 'Course' }}</strong>
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">Level:</span>
                                        <strong class="text-dark">{{ $grp->level?->name ?? 'Level 1' }}</strong>
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">Jadwal Belajar:</span>
                                        <span class="text-dark fw-semibold">{{ $grp->scheduleSlot?->label ?? 'Jadwal Fleksibel' }} ({{ $grp->scheduleSlot?->start_time ?? '16:00' }} – {{ $grp->scheduleSlot?->end_time ?? '17:30' }})</span>
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">Tanggal Mulai Kelas:</span>
                                        <strong class="text-dark">{{ $grp->start_date ? $grp->start_date->format('d/m/Y') : 'Belum diatur' }}</strong>
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">Status Kelas:</span>
                                        @if($grp->is_open)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">Dibuka</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold">Ditutup (telah berjalan 2 bulan)</span>
                                        @endif
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">Status Ujian:</span>
                                        <span class="badge bg-light text-secondary border text-capitalize">{{ $grp->exam_status ?? 'belum' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Kapasitas & Slot -->
                        <div class="mb-3">
                            <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                <i class="bi bi-pie-chart-fill text-success"></i> Kapasitas Kelas (Aturan 13 Siswa)
                            </h6>
                            <div class="p-3 rounded-3" style="background-color: #f0fdf4; border: 1px solid #bbf7d0;">
                                <div class="row text-center align-items-center g-2">
                                    <div class="col-4 border-end">
                                        <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem;">Kapasitas Maksimal</div>
                                        <div class="fw-bold fs-5 text-dark">{{ $grp->max_capacity }}</div>
                                    </div>
                                    <div class="col-4 border-end">
                                        <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem;">Sudah Terisi</div>
                                        <div class="fw-bold fs-5 text-dark">{{ $grp->enrolled_count }}</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem;">Slot Tersedia</div>
                                        <div class="fw-bold fs-5 text-success">{{ $grp->remaining_slots }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Daftar Siswa Aktif yang Sudah Ditempatkan -->
                        <div>
                            <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                <i class="bi bi-people-fill text-success"></i> Siswa Aktif di Kelas Ini ({{ $grp->placements->count() }} Siswa)
                            </h6>
                            <div class="table-responsive rounded-3 border">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.82rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3 py-2" style="width: 40px;">No.</th>
                                            <th class="py-2">Nama Siswa</th>
                                            <th class="py-2">No. Registrasi</th>
                                            <th class="py-2">WhatsApp</th>
                                            <th class="py-2">Tanggal Masuk</th>
                                            <th class="pe-3 py-2 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($grp->placements as $pIdx => $pl)
                                            @php $pCand = $pl->candidateStudent; @endphp
                                            <tr>
                                                <td class="ps-3 fw-semibold text-secondary">{{ $pIdx + 1 }}</td>
                                                <td class="fw-bold text-dark">{{ $pCand?->name ?? 'Siswa' }}</td>
                                                <td class="font-monospace text-secondary">{{ $pCand?->registration_number ?? '-' }}</td>
                                                <td>{{ $pCand?->whatsapp ?? '-' }}</td>
                                                <td class="text-muted">{{ $pl->placement_date ? $pl->placement_date->format('d/m/Y') : '-' }}</td>
                                                <td class="pe-3 text-center">
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5">
                                                        Diterima di Kelas
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-3 text-muted">
                                                    Belum ada siswa yang ditempatkan pada kelompok kelas ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between">
                        <button type="button" class="btn btn-secondary btn-sm px-4 rounded-3" data-bs-dismiss="modal">Tutup</button>
                        <a href="{{ route('admin.placements.index', ['class_group_id' => $grp->id]) }}" class="btn btn-success btn-sm px-3 rounded-3 fw-semibold">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Kelola Penempatan Kelas Ini
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection

