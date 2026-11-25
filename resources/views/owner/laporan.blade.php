@extends('layouts.dashboard')

@section('title', 'Laporan Operasional IEC — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Laporan Operasional IEC</h1>
        <p>Ringkasan pendaftaran, antrean, kelompok kelas, dan evaluasi pembukaan.</p>
    </div>

    <!-- Filter & Download -->
    <div class="row g-3 align-items-center mb-4">
        <div class="col-md-5">
            <select class="form-select iec-select">
                <option selected>Periode: sesuai data IEC</option>
                <option>Periode sebelumnya</option>
            </select>
        </div>
        <div class="col-md-4">
            <select class="form-select iec-select">
                <option selected>Semua kelompok</option>
                <option>Children Level 1</option>
                <option>Elementary Level 1</option>
                <option>Elementary Level 2</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="button" class="btn btn-iec w-100" onclick="window.print()">Unduh laporan</button>
        </div>
    </div>

    <!-- 4 Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Calon siswa baru</div>
                <div class="iec-stat-value">20</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Waiting list</div>
                <div class="iec-stat-value">12</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Kelompok kelas</div>
                <div class="iec-stat-value">8</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Kapasitas kelompok</div>
                <div class="iec-stat-value">13</div>
            </div>
        </div>
    </div>

    <!-- Waiting List Bars -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-3">Ringkasan waiting list per kelompok</div>
        <div class="d-flex flex-column gap-4">
            <div class="d-flex align-items-center gap-3">
                <div class="fw-bold" style="width: 170px; font-size: 0.9rem;">Children Level 1</div>
                <div class="iec-bar-track flex-grow-1">
                    <div class="iec-bar-fill" style="width: 42%;"></div>
                </div>
                <div class="text-iec fw-bold text-end" style="width: 28px;">3</div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="fw-bold" style="width: 170px; font-size: 0.9rem;">Elementary Level 1</div>
                <div class="iec-bar-track flex-grow-1">
                    <div class="iec-bar-fill" style="width: 100%;"></div>
                </div>
                <div class="text-iec fw-bold text-end" style="width: 28px;">7</div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="fw-bold" style="width: 170px; font-size: 0.9rem;">Elementary Level 2</div>
                <div class="iec-bar-track flex-grow-1">
                    <div class="iec-bar-fill" style="width: 28%;"></div>
                </div>
                <div class="text-iec fw-bold text-end" style="width: 28px;">2</div>
            </div>
        </div>
    </div>

    <!-- Catatan Laporan -->
    <div class="iec-card">
        <div class="iec-card-title mb-3">Catatan laporan</div>
        <ul class="list-unstyled mb-0 text-iec-secondary" style="font-size: 0.88rem; line-height: 1.85;">
            <li>&bull; Kapasitas maksimal 13 siswa pada setiap kelompok jadwal.</li>
            <li>&bull; Kenaikan Level 1 ke Level 2 memerlukan kelulusan ujian.</li>
            <li>&bull; Evaluasi pembukaan mempertimbangkan antrean, periode, dan ujian.</li>
        </ul>
    </div>
@endsection
