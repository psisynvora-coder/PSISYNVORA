@extends('layouts.dashboard')

@section('title', 'Posisi Antrean — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Posisi Antrean</h1>
        <p>Informasi posisi antrean pribadi Anda pada waiting list International English Course.</p>
    </div>

    @if(($isInWaitingList || ($stateKey ?? '') === 'menunggu_pembukaan_kelas') && $queuePosition !== null)
        <!-- Resmi Masuk Waiting List: tampilkan detail posisi antrean berdasarkan ranking SAW -->
        <div class="iec-card mb-4">
            <div class="iec-stat-label mb-2">POSISI ANTREAN ANDA</div>
            <div class="text-iec fw-bold mb-2" style="font-size: 2.45rem; line-height: 1.15;">{{ $posisiAntrean }}</div>
            <div class="text-iec-secondary mb-3" style="font-size: 0.92rem;">
                Total siswa dalam kelompok yang sama: <strong>{{ $queueTotal }} siswa</strong>
            </div>

            <div class="row g-3 pt-3 border-top" style="border-color: #EAEFED !important; font-size: 0.88rem;">
                <div class="col-sm-4">
                    <div class="text-iec-muted" style="font-size: 0.78rem;">Jenis Kelas</div>
                    <div class="fw-bold">{{ $jenisKelas }}</div>
                </div>
                <div class="col-sm-4">
                    <div class="text-iec-muted" style="font-size: 0.78rem;">Level Kelas</div>
                    <div class="fw-bold">{{ $levelKelas }}</div>
                </div>
                <div class="col-sm-4">
                    <div class="text-iec-muted" style="font-size: 0.78rem;">Hari &amp; Waktu Pembelajaran</div>
                    <div class="fw-bold">{{ $jadwalPembelajaran }}</div>
                </div>
            </div>
        </div>

        <!-- 3 Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="iec-stat-card">
                    <div class="iec-stat-label-normal">Pendaftar di depan Anda</div>
                    <div class="iec-stat-value">{{ $queueAhead }} pendaftar</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="iec-stat-card">
                    <div class="iec-stat-label-normal">Pendaftar setelah Anda</div>
                    <div class="iec-stat-value">{{ $queueBehind }} pendaftar</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="iec-stat-card">
                    <div class="iec-stat-label-normal">Status Waiting List</div>
                    <div class="mt-1">@include('partials.status-badge', ['status' => $statusSaatIni])</div>
                </div>
            </div>
        </div>

        <div class="iec-info-box">
            Anda hanya dapat melihat posisi antrean milik Anda sendiri. Silakan pantau pembaruan posisi antrean dan penempatan kelas secara berkala.
        </div>
    @elseif($isPlaced && $penempatanDetail)
        <!-- Sudah Ditempatkan -->
        <div class="iec-card mb-4">
            <div class="iec-stat-label mb-2">STATUS ANTREAN</div>
            <div class="text-iec fw-bold mb-2" style="font-size: 1.8rem;">Sudah Ditempatkan</div>
            <p class="text-iec-secondary mb-3" style="font-size: 0.92rem;">
                Anda sudah mendapatkan penempatan kelas di <strong>{{ $penempatanDetail['kelompok'] }}</strong> ({{ $penempatanDetail['hari'] }} &bull; {{ $penempatanDetail['jam'] }}).
            </p>
            <a href="{{ route('siswa.konfirmasi') }}" class="btn btn-iec btn-sm px-3">Lihat Konfirmasi Keikutsertaan</a>
        </div>
    @else
        <!-- Belum Resmi Masuk Waiting List: JANGAN tampilkan angka, total, depan, belakang, atau progress bar -->
        <div class="iec-card mb-4">
            <div class="iec-stat-label mb-2">STATUS ANTREAN</div>
            <h2 class="fw-bold mb-2" style="font-size: 1.75rem; color: #92400E;">Belum Masuk Antrean</h2>
            <p class="text-iec-secondary mb-0" style="font-size: 0.93rem; line-height: 1.7;">
                Posisi antrean belum tersedia. Posisi akan muncul setelah Owner menentukan penempatan dan pembayaran DP Anda diverifikasi oleh Admin.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-3">
            <a href="{{ route('siswa.status-waiting-list') }}" class="btn btn-iec">Lihat Status Waiting List</a>
            <a href="{{ route('siswa.dashboard') }}" class="btn btn-iec-outline">Kembali ke Dashboard</a>
        </div>
    @endif
@endsection
