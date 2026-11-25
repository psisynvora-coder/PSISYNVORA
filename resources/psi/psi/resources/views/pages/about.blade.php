@extends('layouts.app')

@section('title', 'Tentang Kami - International English Course (IEC)')

@section('content')
<!-- Header Banner (Gaya Asri) -->
<section class="py-5" style="background: linear-gradient(180deg, #f0fdf4 0%, #f8fafc 100%); border-bottom: 1px solid #e2e8f0;">
    <div class="container">
        <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" style="background-color: #dcfce7; border: 1px solid #bbf7d0;">
            <i class="bi bi-patch-check-fill text-success small"></i>
            <span class="text-uppercase fw-bold text-success" style="font-size: 0.75rem; letter-spacing: 0.8px;">
                PROFIL LEMBAGA
            </span>
        </div>
        <h1 class="fw-extrabold text-dark mb-2" style="font-weight: 800;">Tentang International English Course</h1>
        <p class="text-secondary mb-0" style="font-size: 1.05rem; max-width: 650px;">
            Lembaga pendidikan dan pelatihan bahasa Inggris terpercaya di Kota Parepare dengan dedikasi mencetak generasi fasih berbahasa Inggris.
        </p>
    </div>
</section>

<div class="container py-5">
    <!-- Cards Row -->
    <div class="row g-4 mb-4">
        <!-- Program Pembelajaran -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 48px; height: 48px; font-size: 1.3rem;">
                    <i class="bi bi-book"></i>
                </div>
                <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Program pembelajaran</h5>
                <p class="text-secondary mb-4">
                    Children, Elementary, Intermediate, dan Conversation tersedia dalam Level 1 dan Level 2 dengan silabus terstandarisasi.
                </p>
                <div class="mt-auto pt-3 border-top">
                    <span class="fw-semibold small d-inline-block" style="color: var(--iec-green);">
                        <i class="bi bi-award-fill me-1"></i> Kenaikan level memerlukan kelulusan ujian.
                    </span>
                </div>
            </div>
        </div>

        <!-- Jadwal & Kapasitas -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 48px; height: 48px; font-size: 1.3rem;">
                    <i class="bi bi-calendar-event"></i>
                </div>
                <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Jadwal &amp; kapasitas</h5>
                <p class="text-secondary mb-1">
                    Senin / Rabu / Jumat atau Selasa / Kamis / Sabtu
                </p>
                <p class="small text-muted mb-4">
                    15.00–16.30 &bull; 16.30–18.00 &bull; 19.00–20.30
                </p>
                <div class="mt-auto pt-3 border-top">
                    <span class="fw-semibold small d-inline-block" style="color: var(--iec-green);">
                        <i class="bi bi-people-fill me-1"></i> Maksimal 13 siswa per kelompok jadwal.
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Bagaimana Kelas Ditentukan Card -->
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4 bg-white" style="border: 1px solid #e2e8f0 !important;">
        <h4 class="fw-bold mb-4" style="color: var(--iec-green);">Bagaimana kelas ditentukan?</h4>
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="p-3.5 rounded-3 bg-light border h-100">
                    <h6 class="fw-bold text-dark mb-2">Belum pernah kursus</h6>
                    <p class="text-secondary small mb-0">
                        Penempatan awal dilakukan secara objektif berdasarkan jenjang pendidikan (SD &rarr; Children, SMP/SMA &rarr; Elementary, Umum &rarr; Intermediate).
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3.5 rounded-3 bg-light border h-100">
                    <h6 class="fw-bold text-dark mb-2">Pernah mengikuti kursus</h6>
                    <p class="text-secondary small mb-0">
                        Mengikuti tes penempatan (placement test) terlebih dahulu untuk mengukur kecocokan level keahlian dan materi.
                    </p>
                </div>
            </div>
        </div>
        <div class="p-3 rounded-3" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
            <span class="fw-semibold small d-inline-block" style="color: var(--iec-green);">
                <i class="bi bi-info-circle-fill me-1"></i> Kelas, level, dan jadwal ditentukan sesuai aturan operasional IEC.
            </span>
        </div>
    </div>
</div>
@endsection
