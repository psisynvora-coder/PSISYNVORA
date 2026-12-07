@extends('layouts.dashboard')

@section('title', 'Informasi Kelas - Siswa IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner">
        <h2 class="fw-bold mb-1">Informasi Kelas</h2>
        <p class="mb-0 text-white-50">Lihat kelompok tujuan, jadwal pilihan, dan ketentuan pembelajaran IEC.</p>
    </div>

    <!-- Kelompok Tujuan Anda -->
    <div class="dash-box mb-4">
        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Kelompok tujuan Anda</span>
        <h3 class="fw-bold text-dark mb-2">{{ $candidate?->targetLevel?->name ?? 'Belum Ditentukan' }}</h3>
        <p class="text-secondary small mb-2">
            <i class="bi bi-clock me-1 text-success"></i> Jadwal pilihan: 
            <strong>{{ $candidate?->preferredSchedule?->days ?? 'Senin, Rabu, Jumat' }} &bull; {{ $candidate?->preferredSchedule?->time_start ?? '15.00' }}–{{ $candidate?->preferredSchedule?->time_end ?? '16.30' }}</strong>
        </p>
        <span class="text-muted small">
            <i class="bi bi-people me-1 text-success"></i> Kapasitas maksimal: <strong>13 siswa per kelompok</strong>
        </span>
    </div>

    <!-- Status Alert -->
    <div class="p-3.5 px-4 rounded-4 mb-4" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
        <span class="small fw-semibold text-dark">
            @if($candidate?->placement)
                <i class="bi bi-check-circle-fill text-success me-1.5"></i>
                Selamat! Anda telah ditempatkan pada kelompok <strong>{{ $candidate->placement->classGroup?->name }}</strong>. 
                <a href="{{ route('siswa.confirmation') }}" class="text-success fw-bold ms-1 text-decoration-underline">Konfirmasi sekarang &rarr;</a>
            @else
                <i class="bi bi-info-circle-fill text-success me-1.5"></i>
                Anda masih dalam waiting list. Informasi kelas final muncul setelah penempatan ditentukan oleh Admin.
            @endif
        </span>
    </div>
@endsection

