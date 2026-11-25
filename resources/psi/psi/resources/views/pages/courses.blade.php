@extends('layouts.app')

@section('title', 'Informasi Kelas & Biaya - International English Course (IEC)')

@section('content')
<!-- Header Banner Sederhana & Elegan -->
<section class="py-5" style="background: linear-gradient(180deg, #f0fdf4 0%, #f8fafc 100%); border-bottom: 1px solid #e2e8f0;">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" style="background-color: #dcfce7; border: 1px solid #bbf7d0;">
                    <i class="bi bi-info-circle-fill text-success small"></i>
                    <span class="text-uppercase fw-bold text-success" style="font-size: 0.75rem; letter-spacing: 0.8px;">
                        PROGRAM RESMI IEC PAREPARE
                    </span>
                </div>
                <h1 class="fw-extrabold text-dark mb-2" style="font-weight: 800;">Informasi Kelas IEC</h1>
                <p class="text-secondary mb-0" style="font-size: 1.05rem; max-width: 650px;">
                    Informasi program, biaya pendaftaran, dan biaya kursus bulanan IEC (kapasitas maksimal 13 siswa per kelompok).
                </p>
            </div>
            <div>
                <a href="{{ route('login') }}" class="btn btn-iec-primary px-4 py-2.5">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Akun Anda
                </a>
            </div>
        </div>
    </div>
</section>

<div class="container py-5">
    <!-- Grid 4 Program Kelas Resmi dari Database -->
    <div class="row g-4 mb-5">
        @foreach($courses as $course)
            <div class="col-lg-6" id="{{ strtolower($course->name) }}">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100" style="border: 1px solid #e2e8f0 !important;">
                    <!-- Card Header: Nama Program & Kotak Biaya Rapi -->
                    <div class="p-4 text-white d-flex justify-content-between align-items-center flex-wrap gap-3" style="background: linear-gradient(135deg, var(--iec-green-dark) 0%, var(--iec-green) 100%);">
                        <div>
                            <span class="badge bg-warning text-dark fw-bold px-2.5 py-1 rounded-pill small mb-1.5 d-inline-block">
                                Level 1 &amp; 2
                            </span>
                            <h3 class="fw-bold mb-0 text-white">{{ $course->name }}</h3>
                        </div>
                        <div class="d-flex flex-column align-items-end gap-1.5">
                            <span class="badge bg-white text-dark small px-3 py-1.5 fw-semibold shadow-xs rounded-2">
                                <i class="bi bi-file-earmark-text text-muted me-1"></i> Pendaftaran: <strong>{{ $course->formatted_registration_fee }}</strong>
                            </span>
                            <span class="badge bg-white text-dark small px-3 py-1.5 fw-bold shadow-xs rounded-2">
                                <i class="bi bi-tag-fill text-success me-1"></i> Kursus: <strong class="text-success">{{ $course->formatted_price }}</strong> <small class="text-muted fw-normal">/ {{ $course->price_unit }}</small>
                            </span>
                        </div>
                    </div>

                    <!-- Card Body: Deskripsi & 2 Level Sederhana Tanpa Jadwal -->
                    <div class="card-body p-4 bg-white d-flex flex-column justify-content-between gap-3">
                        <p class="text-muted small mb-0">{{ $course->description }}</p>

                        <div class="d-flex flex-column gap-3">
                            <!-- Level 1 Card -->
                            <div class="p-3.5 rounded-3" style="background-color: #f1f8f5; border: 1px solid #d4ece1;">
                                <div class="d-flex justify-content-between align-items-center mb-1.5">
                                    <h5 class="fw-bold mb-0 text-dark">Level 1</h5>
                                    <span class="badge bg-white text-success border border-success-subtle px-2.5 py-1 fw-semibold">Tingkat Dasar</span>
                                </div>
                                <p class="text-secondary small mb-2">
                                    Pembelajaran materi dasar terstruktur untuk membangun pondasi kemahiran bahasa Inggris.
                                </p>
                                <div class="pt-2 border-top border-success-subtle d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold small" style="color: var(--iec-green);">
                                        <i class="bi bi-people-fill me-1"></i> Maksimal 13 siswa per kelompok
                                    </span>
                                </div>
                            </div>

                            <!-- Level 2 Card -->
                            <div class="p-3.5 rounded-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                <div class="d-flex justify-content-between align-items-center mb-1.5">
                                    <h5 class="fw-bold mb-0 text-dark">Level 2</h5>
                                    <span class="badge bg-white text-secondary border px-2.5 py-1 fw-semibold">Tingkat Lanjutan</span>
                                </div>
                                <p class="text-secondary small mb-2">
                                    Pendalaman materi dan percakapan aktif untuk penguasaan bahasa Inggris tingkat lanjut.
                                </p>
                                <div class="pt-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span class="fw-semibold small text-secondary">
                                        <i class="bi bi-people-fill me-1"></i> Maksimal 13 siswa per kelompok
                                    </span>
                                    <span class="small fw-semibold" style="color: var(--iec-green);">
                                        <i class="bi bi-patch-check-fill me-1"></i> Syarat lulus ujian Level 1
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- CTA Box -->
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center text-white" style="background: linear-gradient(135deg, var(--iec-green-dark) 0%, var(--iec-green) 100%);">
        <h3 class="fw-bold mb-2 text-white">Butuh Informasi Lebih Lengkap Mengenai Kelas?</h3>
        <p class="text-white-50 mb-0 mx-auto" style="max-width: 600px;">
            Silakan login ke portal akun Anda untuk memantau status antrean kelas, jadwal belajar, dan informasi penempatan.
        </p>
    </div>
</div>
@endsection
