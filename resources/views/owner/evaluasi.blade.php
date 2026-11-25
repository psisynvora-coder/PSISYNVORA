@extends('layouts.dashboard')

@section('title', 'Evaluasi Pembukaan Kelas — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Evaluasi Pembukaan Kelas</h1>
        <p>Tinjau antrean, kesiapan periode, dan hasil evaluasi setiap kelompok.</p>
    </div>

    <div id="evaluasiAlert" class="alert alert-success alert-dismissible fade show border-0 mb-3 d-none align-items-center gap-2" role="alert" style="border-radius: 12px; font-size: 14px;">
        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
        <span>Evaluasi pembukaan kelas berhasil diperbarui sesuai data terbaru.</span>
        <button type="button" class="btn-close" onclick="document.getElementById('evaluasiAlert').classList.add('d-none')" aria-label="Tutup"></button>
    </div>

    <!-- Filter & Action Bar -->
    <div class="row g-3 align-items-center mb-3">
        <div class="col-md-4">
            <select class="form-select iec-select">
                <option selected>Semua kelompok</option>
                <option>Elementary Level 1</option>
                <option>Children Level 1</option>
                <option>Intermediate Level 2</option>
            </select>
        </div>
        <div class="col-md-4">
            <select class="form-select iec-select">
                <option selected>Semua hasil</option>
                <option>Layak</option>
                <option>Belum</option>
            </select>
        </div>
        <div class="col-md-4">
            <button type="button" class="btn btn-iec w-100" onclick="var el = document.getElementById('evaluasiAlert'); el.classList.remove('d-none'); el.classList.add('d-flex');">
                Evaluasi ulang
            </button>
        </div>
    </div>

    <!-- Evaluation Table -->
    <div class="iec-card mb-4">
        <div class="iec-card-title">Hasil evaluasi per kelompok</div>
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Kelompok kelas</th>
                        <th>Antrean</th>
                        <th>Periode / ujian</th>
                        <th>Hasil</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Elementary Level 1</td>
                        <td>7</td>
                        <td>Selesai / terlaksana</td>
                        <td>@include('partials.status-badge', ['status' => 'Layak', 'size' => 'sm'])</td>
                        <td>@include('partials.status-badge', ['status' => 'Diproses', 'size' => 'sm'])</td>
                    </tr>
                    <tr>
                        <td>Children Level 1</td>
                        <td>3</td>
                        <td>Belum lengkap</td>
                        <td>@include('partials.status-badge', ['status' => 'Belum', 'size' => 'sm'])</td>
                        <td>@include('partials.status-badge', ['status' => 'Menunggu', 'size' => 'sm'])</td>
                    </tr>
                    <tr>
                        <td>Intermediate Level 2</td>
                        <td>—</td>
                        <td>Selesai / terlaksana</td>
                        <td>@include('partials.status-badge', ['status' => 'Layak*', 'size' => 'sm'])</td>
                        <td>@include('partials.status-badge', ['status' => 'Diproses', 'size' => 'sm'])</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Detail Card -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-3">Rincian: Elementary Level 1</div>
        <div class="row g-3 align-items-end">
            <div class="col-lg-8">
                <div class="d-flex flex-column gap-2" style="font-size: 0.9rem;">
                    <div><i class="bi bi-check2 me-2"></i>7 calon siswa menunggu (batas 5–13)</div>
                    <div><i class="bi bi-check2 me-2"></i>Periode sebelumnya selesai</div>
                    <div><i class="bi bi-check2 me-2"></i>Ujian periode sebelumnya terlaksana</div>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('admin.penempatan-siswa') }}" class="btn btn-iec w-100">Tinjau penempatan</a>
            </div>
        </div>
    </div>

    <div class="iec-info-box">
        *Kelayakan Intermediate Level 2 mengikuti ringkasan awal. Jumlah antrean belum tercantum; verifikasi data sebelum persetujuan.
    </div>
@endsection
