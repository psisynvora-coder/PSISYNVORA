@extends('layouts.dashboard')

@section('title', 'Status Waiting List - Siswa IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner">
        <h2 class="fw-bold mb-1">Status Waiting List</h2>
        <p class="mb-0 text-white-50">Pantau perkembangan pendaftaran Anda hingga konfirmasi keikutsertaan.</p>
    </div>

    <!-- Big Top Card -->
    <div class="dash-box mb-4 p-4 p-md-5" style="background-color: var(--iec-green-subtle); border-color: #ccebdc;">
        <div class="row align-items-center g-4">
            <div class="col-md-7">
                <span class="text-uppercase small fw-bold text-success" style="letter-spacing: 0.8px;">STATUS SAAT INI</span>
                <h1 class="display-5 fw-extrabold text-success mt-1 mb-2 text-capitalize">
                    {{ $candidate ? ($candidate->status === 'menunggu_tes' ? 'Menunggu Tes Penempatan' : str_replace('_', ' ', $candidate->status)) : 'Belum Terdaftar' }}
                </h1>
                <p class="text-secondary small mb-0">
                    @if($candidate?->status === 'menunggu_tes')
                        Pendaftaran Anda telah tercatat. Sebagai calon siswa dengan pengalaman kursus, Anda dijadwalkan mengikuti tes penempatan yang dikoordinasikan oleh Owner IEC sebelum masuk ke waiting list.
                    @else
                        Pendaftaran Anda telah tercatat dalam sistem antrean IEC.
                    @endif
                </p>
            </div>
            <div class="col-md-5 text-md-end">
                <div class="display-4 fw-extrabold text-success lh-1 mb-1">
                    @if($totalQueue > 0)
                        {{ $queuePos }} <span class="fs-4 text-secondary fw-normal">dari {{ $totalQueue }}</span>
                    @elseif($candidate?->status === 'menunggu_tes')
                        <span class="fs-4 text-warning fw-bold">Menunggu Tes</span>
                    @else
                        —
                    @endif
                </div>
                <span class="text-muted small fw-semibold">Posisi antrean Anda</span>
            </div>
        </div>
    </div>

    <!-- 2 Detail Boxes -->
    <div class="row g-4 mb-4">
        <!-- Data Pendaftaran -->
        <div class="col-md-6">
            <div class="dash-box h-100">
                <h5 class="fw-bold mb-4" style="color: var(--iec-green);">Data pendaftaran</h5>
                
                <div class="mb-3">
                    <span class="text-muted small d-block mb-1">Nama calon siswa</span>
                    <h5 class="fw-bold text-dark mb-0">{{ $candidate?->name ?? auth()->user()->name }}</h5>
                </div>

                <div class="mb-3">
                    <span class="text-muted small d-block mb-1">Kelompok tujuan</span>
                    <h5 class="fw-bold text-dark mb-0">{{ $candidate?->targetLevel?->name ?? ($candidate?->status === 'menunggu_tes' ? 'Menunggu Hasil Tes Penempatan' : 'Belum ditentukan') }}</h5>
                </div>

                <div class="mb-3">
                    <span class="text-muted small d-block mb-1">Nomor Registrasi</span>
                    <span class="fw-semibold text-dark">{{ $candidate?->registration_number ?? '—' }}</span>
                </div>

                <div>
                    <span class="text-muted small d-block mb-1">Jadwal pilihan</span>
                    <span class="fw-semibold text-dark">{{ $candidate?->preferredSchedule?->label ?? '—' }}</span>
                </div>
            </div>
        </div>

        <!-- Tahapan Pendaftaran Stepper -->
        <div class="col-md-6">
            <div class="dash-box h-100">
                <h5 class="fw-bold mb-4" style="color: var(--iec-green);">Tahapan pendaftaran</h5>

                <div class="d-flex flex-column gap-3">
                    <!-- 1. Terdaftar -->
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 0.75rem;">
                                <i class="bi bi-check"></i>
                            </span>
                            <strong class="small text-dark">Terdaftar</strong>
                        </div>
                        <span class="text-muted small">Data masuk</span>
                    </div>

                    <!-- 2. Menunggu -->
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle {{ in_array($candidate?->status, ['menunggu', 'diproses_saw', 'ditempatkan', 'dikonfirmasi']) ? 'bg-success text-white' : 'bg-light text-secondary border' }} d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 0.75rem;">
                                <i class="bi bi-check"></i>
                            </span>
                            <strong class="small text-dark">Menunggu</strong>
                        </div>
                        <span class="text-muted small">Antrean kelompok</span>
                    </div>

                    <!-- 3. Ditempatkan -->
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle {{ in_array($candidate?->status, ['ditempatkan', 'dikonfirmasi']) ? 'bg-success text-white' : 'bg-light text-secondary border' }} d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 0.75rem;">
                                <i class="bi bi-check"></i>
                            </span>
                            <strong class="small {{ in_array($candidate?->status, ['ditempatkan', 'dikonfirmasi']) ? 'text-dark' : 'text-muted' }}">Ditempatkan</strong>
                        </div>
                        <span class="text-muted small">Setelah diproses Admin</span>
                    </div>

                    <!-- 4. Konfirmasi -->
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle {{ $candidate?->status === 'dikonfirmasi' ? 'bg-success text-white' : 'bg-light text-secondary border' }} d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 0.75rem;">
                                <i class="bi bi-check"></i>
                            </span>
                            <strong class="small {{ $candidate?->status === 'dikonfirmasi' ? 'text-dark' : 'text-muted' }}">Konfirmasi</strong>
                        </div>
                        <span class="text-muted small">Bersedia / Tidak</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Green Information Footnote -->
    <div class="p-3.5 px-4 rounded-4 mb-4" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
        <span class="small fw-semibold text-secondary">
            <i class="bi bi-info-circle-fill text-success me-1"></i>
            Penempatan ditentukan berdasarkan aturan IEC, hasil tes bila diperlukan, dan kapasitas kelompok jadwal (maksimal 13 siswa).
        </span>
    </div>

    <!-- Navigation Buttons -->
    <div class="d-flex flex-wrap gap-3">
        <a href="{{ route('siswa.notifications') }}" class="btn btn-iec-primary px-4 py-2">
            Lihat Notifikasi
        </a>
    </div>
@endsection

