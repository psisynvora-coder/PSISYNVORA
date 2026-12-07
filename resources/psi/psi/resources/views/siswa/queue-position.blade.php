@extends('layouts.dashboard')

@section('title', 'Posisi Antrean - Siswa IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner">
        <h2 class="fw-bold mb-1">Posisi Antrean</h2>
        <p class="mb-0 text-white-50">Informasi antrean pribadi Anda pada kelompok tujuan yang dipilih.</p>
    </div>

    @php
        $levelName = $candidate?->targetLevel?->name ?? 'Belum ditentukan';
        $prefSchedule = $candidate?->preferredSchedule?->label ?? 'Sesuai jadwal tersedia';
        $pct = $totalQueue > 0 ? min(100, round(($queuePos / $totalQueue) * 100)) : 0;
    @endphp

    <!-- Card Posisi Anda -->
    <div class="dash-box mb-4 p-4 p-md-5">
        <span class="text-uppercase small fw-bold text-secondary" style="letter-spacing: 0.8px;">POSISI ANDA</span>
        
        <div class="display-3 fw-extrabold text-success mt-1 mb-2">
            @if($totalQueue > 0)
                {{ $queuePos }} <span class="fs-3 text-secondary fw-normal">dari {{ $totalQueue }}</span>
            @else
                <span class="fs-2 text-muted">—</span>
            @endif
        </div>

        <p class="text-secondary small mb-3">
            {{ $levelName }} &bull; {{ $prefSchedule }}
        </p>

        <!-- Progress Bar Antrean -->
        <div class="progress" style="height: 10px; background-color: #e2e8f0; border-radius: 999px;">
            <div class="progress-bar bg-success rounded-pill" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
    </div>

    <!-- 3 Stat Cards: Di depan Anda, Setelah Anda, Status -->
    <div class="row g-3 mb-4">
        <!-- Di depan Anda -->
        <div class="col-md-4">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Di depan Anda</div>
                <div class="dash-stat-value text-success">{{ $aheadCount }} <span class="fs-5 text-muted fw-normal">pendaftar</span></div>
                <div class="dash-stat-desc">Calon siswa mendaftar lebih awal</div>
            </div>
        </div>

        <!-- Setelah Anda -->
        <div class="col-md-4">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Setelah Anda</div>
                <div class="dash-stat-value text-dark">{{ $behindCount }} <span class="fs-5 text-muted fw-normal">pendaftar</span></div>
                <div class="dash-stat-desc">Calon siswa di antrean berikutnya</div>
            </div>
        </div>

        <!-- Status -->
        <div class="col-md-4">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Status</div>
                <div class="dash-stat-value text-success text-capitalize">
                    {{ $candidate ? $candidate->status : 'Menunggu' }}
                </div>
                <div class="dash-stat-desc">Status pendaftaran saat ini</div>
            </div>
        </div>
    </div>

    <!-- Bagaimana urutan ditentukan Box -->
    <div class="dash-box mb-4">
        <h5 class="fw-bold mb-2" style="color: var(--iec-green);">Bagaimana urutan ditentukan?</h5>
        <p class="text-secondary small mb-0">
            Posisi antrean mengikuti waktu pendaftaran pada kelompok yang dipilih. Anda hanya dapat melihat status dan posisi antrean Anda sendiri sesuai kebijakan privasi sistem IEC.
        </p>
    </div>

    <!-- Footnote Alert -->
    <div class="p-3.5 px-4 rounded-4" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
        <span class="small fw-semibold text-secondary">
            <i class="bi bi-info-circle-fill text-success me-1"></i>
            Posisi antrean bukan keputusan akhir penempatan. Hasil penempatan kelas akan ditentukan melalui evaluasi aturan IEC dan disampaikan melalui notifikasi.
        </span>
    </div>
@endsection

