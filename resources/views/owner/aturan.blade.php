@extends('layouts.dashboard')

@section('title', 'Aturan Pembukaan Kelas — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Aturan Pembukaan Kelas</h1>
        <p>Atur prasyarat pembukaan kelompok dan ketentuan penempatan siswa.</p>
    </div>

    <div id="aturanAlert" class="alert alert-success alert-dismissible fade show border-0 mb-3 d-none align-items-center gap-2" role="alert" style="border-radius: 12px; font-size: 14px;">
        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
        <span>Aturan pembukaan kelas berhasil disimpan.</span>
        <button type="button" class="btn-close" onclick="document.getElementById('aturanAlert').classList.add('d-none')" aria-label="Tutup"></button>
    </div>

    <form action="#" method="POST" onsubmit="event.preventDefault(); var el = document.getElementById('aturanAlert'); el.classList.remove('d-none'); el.classList.add('d-flex');">
        @csrf
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="iec-card h-100">
                    <div class="iec-card-title">Jumlah calon siswa menunggu</div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label iec-label">Minimal calon siswa</label>
                            <input type="text" class="form-control iec-input" value="5 siswa">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label iec-label">Maksimal per kelompok</label>
                            <input type="text" class="form-control iec-input" value="13 siswa">
                        </div>
                    </div>
                    <div class="text-iec-muted" style="font-size: 0.84rem; line-height: 1.5;">
                        Pembukaan kelompok dipertimbangkan saat jumlah calon siswa mencapai 5–13.
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="iec-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="iec-card-title">Prasyarat periode &amp; ujian</div>
                        <div class="d-flex flex-column gap-3 mb-3">
                            <div class="fw-bold" style="font-size: 0.92rem;">
                                <i class="bi bi-check2 me-2"></i>Periode sebelumnya selesai
                            </div>
                            <div class="fw-bold" style="font-size: 0.92rem;">
                                <i class="bi bi-check2 me-2"></i>Ujian periode sebelumnya terlaksana
                            </div>
                        </div>
                    </div>
                    <div class="text-iec-muted" style="font-size: 0.84rem;">
                        Keduanya wajib ditinjau sebelum evaluasi.
                    </div>
                </div>
            </div>
        </div>

        <!-- Tes / Penentuan Penempatan -->
        <div class="iec-card mb-4">
            <div class="iec-card-title mb-3">Tes / Penentuan Penempatan</div>
            <div class="row g-4 mb-3">
                <div class="col-md-6">
                    <div class="fw-bold mb-1" style="font-size: 0.92rem;">Belum pernah kursus</div>
                    <div class="text-iec-muted" style="font-size: 0.86rem;">
                        Penempatan awal berdasarkan jenjang pendidikan.
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="fw-bold mb-1" style="font-size: 0.92rem;">Pernah mengikuti kursus</div>
                    <div class="text-iec-muted" style="font-size: 0.86rem;">
                        Wajib mengikuti tes penempatan terlebih dahulu.
                    </div>
                </div>
            </div>
            <div class="iec-info-box fw-bold">
                Owner menentukan kelas, level, dan jadwal berdasarkan hasil tes.
            </div>
        </div>

        <div class="iec-info-box mb-4">
            Kenaikan dari Level 1 ke Level 2 mensyaratkan lulus ujian. Kuota dihitung untuk setiap kelompok jadwal.
        </div>

        <div class="d-flex flex-wrap gap-3">
            <button type="submit" class="btn btn-iec px-4">Simpan aturan</button>
            <button type="reset" class="btn btn-iec-outline px-4">Batal</button>
        </div>
    </form>
@endsection
