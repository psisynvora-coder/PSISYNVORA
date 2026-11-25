@extends('layouts.dashboard')

@section('title', 'Konfirmasi Keikutsertaan — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Konfirmasi Keikutsertaan</h1>
        <p>Konfirmasi kesediaan mengikuti kelas setelah penempatan tersedia.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- Status Konfirmasi Card -->
    <div class="iec-card mb-4">
        @if($isPlaced && $konfirmasi)
            <div class="mb-2">@include('partials.status-badge', ['status' => 'Sudah Dikonfirmasi', 'tone' => 'green'])</div>
            <h2 class="text-iec fw-bold mb-2" style="font-size: 1.5rem;">Sudah Dikonfirmasi</h2>
            <div class="fw-bold mb-2 d-flex align-items-center flex-wrap gap-2" style="font-size: 0.96rem;">
                <span>Pilihan Anda:</span>
                @include('partials.status-badge', ['status' => $konfirmasi->status_konfirmasi, 'size' => 'sm'])
            </div>
            <p class="text-iec-muted mb-0" style="font-size: 0.9rem; line-height: 1.6;">
                Konfirmasi keikutsertaan Anda telah tercatat. Terima kasih telah memberikan konfirmasi kepada IEC.
            </p>
        @elseif($isPlaced && $penempatanRecord)
            <div class="mb-2">@include('partials.status-badge', ['status' => 'Menunggu Konfirmasi', 'tone' => 'yellow'])</div>
            <h2 class="text-iec-amber fw-bold mb-2" style="font-size: 1.5rem;">Menunggu Konfirmasi</h2>
            <div class="fw-bold mb-2" style="font-size: 1rem;">Penempatan kelas Anda sudah tersedia.</div>
            <p class="text-iec-muted mb-4" style="font-size: 0.9rem; line-height: 1.6;">
                Silakan tinjau informasi penempatan kelas Anda di bawah ini, lalu pilih apakah Anda bersedia atau tidak bersedia mengikuti kelas yang ditetapkan.
            </p>

            <form action="{{ route('siswa.konfirmasi.submit') }}" method="POST" class="d-flex flex-wrap gap-3">
                @csrf
                <button type="submit" name="status_konfirmasi" value="Bersedia" class="btn btn-iec px-4">
                    <i class="bi bi-check-circle me-1"></i>Bersedia Mengikuti Kelas
                </button>
                <button
                    type="submit"
                    name="status_konfirmasi"
                    value="Tidak Bersedia"
                    class="btn btn-iec-outline text-danger px-4"
                    data-confirm-title="Konfirmasi Tidak Bersedia"
                    data-confirm="Jika Anda memilih Tidak Bersedia, penempatan kelas Anda saat ini akan dibatalkan dan kursi dapat dialihkan ke siswa berikutnya. Lanjutkan?"
                >
                    Tidak Bersedia
                </button>
            </form>
        @else
            <div class="mb-2">@include('partials.status-badge', ['status' => $statusSaatIni])</div>
            <h2 class="text-iec-amber fw-bold mb-2" style="font-size: 1.5rem;">Belum tersedia</h2>
            <div class="fw-bold mb-2" style="font-size: 1rem;">Status saat ini: {{ $statusSaatIni }}.</div>
            <p class="text-iec-muted mb-0" style="font-size: 0.9rem; line-height: 1.6;">
                Konfirmasi keikutsertaan baru dapat dilakukan setelah Owner IEC menetapkan penempatan kelas dan jadwal pembelajaran Anda.
            </p>
        @endif
    </div>

    <!-- Ringkasan Pendaftaran -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-3">Ringkasan Penempatan Anda</div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="text-iec-muted" style="font-size: 0.8rem;">Nama calon siswa</div>
                <div class="fw-bold" style="font-size: 1rem;">{{ $namaSiswa }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-iec-muted" style="font-size: 0.8rem;">Jenis kelas</div>
                <div class="fw-bold" style="font-size: 1rem;">{{ $jenisKelas }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-iec-muted" style="font-size: 0.8rem;">Level</div>
                <div class="fw-bold" style="font-size: 1rem;">{{ $levelKelas }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-iec-muted" style="font-size: 0.8rem;">Jadwal pembelajaran</div>
                <div class="fw-bold" style="font-size: 1rem;">{{ $jadwalPembelajaran }}</div>
            </div>
        </div>
    </div>

    <div class="iec-info-box mb-4">
        Setelah mendapatkan penempatan, Anda akan diminta memilih "Bersedia" atau "Tidak Bersedia" mengikuti kelas yang telah ditetapkan oleh Owner IEC.
    </div>

    <div class="d-flex flex-wrap gap-3">
        <a href="{{ route('siswa.status-waiting-list') }}" class="btn btn-iec">Lihat Status Waiting List</a>
        <a href="{{ route('siswa.dashboard') }}" class="btn btn-iec-outline">Kembali ke Dashboard</a>
    </div>
@endsection
