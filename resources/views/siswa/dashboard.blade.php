@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa — International English Course')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .siswa-stat-value {
        font-size: 1.25rem;
        font-weight: 800;
        line-height: 1.25;
        margin-bottom: 5px;
    }

    .siswa-stat-value.tone-green {
        color: #097A4A;
    }

    .siswa-stat-value.tone-amber {
        color: #B45309;
    }

    .siswa-stat-value.tone-danger {
        color: #B42318;
    }

    .siswa-stat-value.tone-muted {
        color: #475467;
    }

    .siswa-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 999px;
        margin-bottom: 14px;
    }

    .siswa-status-pill.waiting {
        background-color: #FEF3C7;
        color: #92400E;
    }

    .siswa-status-pill.placed {
        background-color: #EBF6F0;
        color: #097A4A;
    }

    .siswa-placement-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .siswa-placement-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 9px 0;
        border-bottom: 1px solid #EAEFED;
        font-size: 0.88rem;
    }

    .siswa-placement-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .siswa-placement-label {
        color: #667085;
        font-weight: 500;
    }

    .siswa-placement-val {
        color: #162E24;
        font-weight: 700;
        text-align: right;
    }

    .siswa-msg-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 10px;
        background-color: #F8FAF9;
        border: 1px solid #E6EFEA;
    }

    .siswa-msg-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        flex-shrink: 0;
        margin-top: 6px;
    }

    .siswa-msg-dot.tone-green {
        background-color: #097A4A;
    }

    .siswa-msg-dot.tone-amber {
        background-color: #D97706;
    }

    .siswa-msg-dot.tone-danger {
        background-color: #B42318;
    }

    /* 4-Step Progress Indicator */
    .siswa-steps-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
    }

    .siswa-step-card {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .siswa-step-top {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .siswa-step-badge {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        font-weight: 700;
        flex-shrink: 0;
    }

    .siswa-step-badge.done {
        background-color: #097A4A;
        color: #FFFFFF;
    }

    .siswa-step-badge.current {
        background-color: #F59E0B;
        color: #FFFFFF;
    }

    .siswa-step-badge.pending {
        background-color: #CBD5E1;
        color: #475569;
    }

    .siswa-step-connector {
        height: 2px;
        flex: 1;
        background-color: #DCE6E0;
    }

    .siswa-step-connector.done {
        background-color: #097A4A;
    }

    .siswa-step-title {
        font-size: 0.9rem;
        font-weight: 700;
        color: #162E24;
        margin-bottom: 3px;
    }

    .siswa-step-desc {
        font-size: 0.79rem;
        color: #667085;
        line-height: 1.5;
        margin: 0;
    }

    .siswa-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        padding-top: 16px;
        margin-top: 20px;
        border-top: 1px solid #EAEFED;
        font-size: 0.78rem;
        color: #667085;
    }

    .siswa-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .siswa-legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
    }

    @media (max-width: 991.98px) {
        .siswa-steps-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .siswa-step-connector {
            display: none;
        }
    }

    @media (max-width: 575.98px) {
        .siswa-steps-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    <!-- 1. Banner Selamat Datang -->
    <div class="iec-banner">
        <h1>Selamat datang, {{ $namaSiswa }}!</h1>
        <p>Pantau status pendaftaran dan informasi kelas IEC.</p>
    </div>

    <!-- 2. Empat Kartu Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">STATUS PENDAFTARAN</div>
                <div class="siswa-stat-value tone-{{ $statusPendaftaranTone }}">{{ $statusPendaftaran }}</div>
                <div class="iec-stat-sub">{{ $statusPendaftaranSub }}</div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">POSISI ANTREAN</div>
                <div class="siswa-stat-value tone-{{ $posisiAntreanTone }}">{{ $posisiAntrean }}</div>
                <div class="iec-stat-sub">{{ $posisiAntreanSub }}</div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">KELOMPOK KELAS</div>
                <div class="siswa-stat-value tone-{{ $kelompokKelasTone }}">{{ $kelompokKelas }}</div>
                <div class="iec-stat-sub">{{ $kelompokKelasSub }}</div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">KONFIRMASI KEIKUTSERTAAN</div>
                <div class="siswa-stat-value tone-{{ $statusKonfirmasiTone }}">{{ $statusKonfirmasi }}</div>
                <div class="iec-stat-sub">{{ $statusKonfirmasiSub }}</div>
            </div>
        </div>
    </div>

    <!-- 3. Informasi Penempatan & Informasi untuk Anda -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="iec-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="iec-card-title">Informasi Penempatan</div>

                    @if($isPlaced && $penempatanDetail)
                        <div class="siswa-status-pill placed">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Sudah Ditempatkan</span>
                        </div>

                        <div class="siswa-placement-list">
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Jenis Kelas</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['jenis_kelas'] }}</span>
                            </div>
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Level Kelas</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['level_kelas'] }}</span>
                            </div>
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Hari Pembelajaran</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['hari'] }}</span>
                            </div>
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Jam Pembelajaran</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['jam'] }}</span>
                            </div>
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Kelompok Kelas</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['kelompok'] }} (Maks. {{ $penempatanDetail['kuota'] }} siswa)</span>
                            </div>
                        </div>
                    @else
                        <div class="siswa-status-pill waiting">
                            <i class="bi bi-clock-fill"></i>
                            <span>Menunggu Penempatan</span>
                        </div>
                        <p class="mb-0" style="font-size: 0.9rem; line-height: 1.7; color: #344054;">
                            Jenis kelas, level, dan jadwal pembelajaran Anda masih menunggu keputusan Owner IEC. Informasi penempatan akan ditampilkan setelah ditentukan.
                        </p>
                    @endif
                </div>

                @if($isPlaced && !$konfirmasi)
                    <div class="mt-3 pt-3 border-top" style="border-color: #EAEFED !important;">
                        <a href="{{ route('siswa.konfirmasi') }}" class="btn btn-iec btn-sm px-3">
                            Lakukan Konfirmasi Keikutsertaan
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="iec-card h-100">
                <div class="iec-card-title">Informasi untuk Anda</div>
                <div class="d-flex flex-column gap-2">
                    @foreach($informasiSiswa as $info)
                        <div class="siswa-msg-item">
                            <span class="siswa-msg-dot tone-{{ $info['tone'] }}"></span>
                            <div>
                                <div class="fw-bold mb-1" style="font-size: 0.88rem; color: #162E24;">{{ $info['judul'] }}</div>
                                <div class="text-iec-muted" style="font-size: 0.83rem; line-height: 1.55;">{{ $info['pesan'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Tahapan Pendaftaran (4 Tahapan) -->
    <div class="iec-card">
        <div class="iec-card-title mb-4">Tahapan Pendaftaran</div>

        <div class="siswa-steps-grid">
            @foreach($tahapan as $idx => $step)
                <div class="siswa-step-card">
                    <div class="siswa-step-top">
                        <span class="siswa-step-badge {{ $step['state'] }}">
                            @if($step['state'] === 'done')
                                <i class="bi bi-check-lg"></i>
                            @else
                                {{ $idx + 1 }}
                            @endif
                        </span>
                        @if($idx < count($tahapan) - 1)
                            <div class="siswa-step-connector {{ $step['state'] === 'done' ? 'done' : '' }}"></div>
                        @endif
                    </div>
                    <div>
                        <div class="siswa-step-title">{{ $step['judul'] }}</div>
                        <p class="siswa-step-desc">{{ $step['deskripsi'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="siswa-legend">
            <span class="siswa-legend-item">
                <span class="siswa-legend-dot" style="background-color: #097A4A;"></span>
                Selesai
            </span>
            <span class="siswa-legend-item">
                <span class="siswa-legend-dot" style="background-color: #F59E0B;"></span>
                Sedang berlangsung
            </span>
            <span class="siswa-legend-item">
                <span class="siswa-legend-dot" style="background-color: #CBD5E1;"></span>
                Belum dilakukan
            </span>
        </div>
    </div>
@endsection
