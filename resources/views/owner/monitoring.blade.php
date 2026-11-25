@extends('layouts.dashboard')

@section('title', 'Monitoring Periode & Ujian — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Monitoring Periode &amp; Ujian</h1>
        <p>Pantau penyelesaian pembelajaran dan ujian sebelum membuka kelompok baru.</p>
    </div>

    <!-- Top Filter Row -->
    <div class="row g-3 align-items-center justify-content-between mb-3">
        <div class="col-md-6">
            <select class="form-select iec-select">
                <option selected>Periode aktif: sesuai data IEC</option>
                <option>Periode sebelumnya</option>
            </select>
        </div>
        <div class="col-md-3 text-md-end">
            <a href="{{ route('owner.laporan') }}" class="btn btn-iec-outline w-100">Lihat laporan</a>
        </div>
    </div>

    <!-- 3 Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Periode pembelajaran</div>
                <div class="iec-stat-value" style="font-size: 1.25rem;">Sesuai data IEC</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Status periode sebelumnya</div>
                <div class="iec-stat-value" style="font-size: 1.25rem;">Dicatat Admin</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Pelaksanaan ujian</div>
                <div class="iec-stat-value" style="font-size: 1.25rem;">Dicatat Admin</div>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="iec-card mb-4">
        <div class="iec-card-title">Pemantauan kelompok kelas</div>
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Kelompok kelas</th>
                        <th>Periode sebelumnya</th>
                        <th>Ujian</th>
                        <th>Tindak lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Children Level 1</td>
                        <td>@include('partials.status-badge', ['status' => 'Menunggu konfirmasi', 'size' => 'sm'])</td>
                        <td>@include('partials.status-badge', ['status' => 'Menunggu', 'size' => 'sm'])</td>
                        <td><a href="{{ route('owner.evaluasi') }}" class="text-iec fw-bold text-decoration-none">Pantau periode</a></td>
                    </tr>
                    <tr>
                        <td>Elementary Level 1</td>
                        <td>@include('partials.status-badge', ['status' => 'Selesai', 'size' => 'sm'])</td>
                        <td>@include('partials.status-badge', ['status' => 'Terlaksana', 'size' => 'sm'])</td>
                        <td><a href="{{ route('owner.evaluasi') }}" class="text-iec fw-bold text-decoration-none">Evaluasi kelas</a></td>
                    </tr>
                    <tr>
                        <td>Intermediate Level 2</td>
                        <td>@include('partials.status-badge', ['status' => 'Selesai', 'size' => 'sm'])</td>
                        <td>@include('partials.status-badge', ['status' => 'Terlaksana', 'size' => 'sm'])</td>
                        <td><a href="{{ route('owner.evaluasi') }}" class="text-iec fw-bold text-decoration-none">Evaluasi kelas</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="iec-info-box mb-4">
        Status penyelesaian periode dan ujian dicatat Admin. Owner meninjau kesiapan pembukaan kelompok kelas berikutnya.
    </div>

    <a href="{{ route('owner.evaluasi') }}" class="btn btn-iec px-4">Evaluasi pembukaan kelas</a>
@endsection
