@extends('layouts.dashboard')

@section('title', 'Aturan Pembukaan Kelas - IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner mb-4">
        <h2 class="fw-bold mb-1">Aturan Pembukaan Kelas</h2>
        <p class="mb-0 text-white-50">Atur prasyarat pembukaan kelompok dan ketentuan penempatan siswa.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form action="{{ route('owner.rules.update') }}" method="POST">
        @csrf

        <!-- Row 1: Quota & Prasyarat Periode/Ujian -->
        <div class="row g-4 mb-4">
            <!-- Jumlah Calon Siswa Menunggu -->
            <div class="col-lg-6">
                <div class="dash-box h-100">
                    <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Jumlah calon siswa menunggu</h5>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-secondary">Minimal calon siswa</label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="min_students" min="1" max="50" 
                                       value="{{ old('min_students', $rules->min_students ?? 5) }}" required>
                                <span class="input-group-text bg-light text-muted small">siswa</span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-secondary">Maksimal per kelompok</label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="max_students" min="1" max="50" 
                                       value="{{ old('max_students', $rules->max_students ?? 13) }}" required>
                                <span class="input-group-text bg-light text-muted small">siswa</span>
                            </div>
                        </div>
                    </div>

                    <p class="small text-muted mb-0">
                        Pembukaan kelompok dipertimbangkan saat jumlah calon siswa mencapai {{ $rules->min_students ?? 5 }}–{{ $rules->max_students ?? 13 }}.
                    </p>
                </div>
            </div>

            <!-- Prasyarat Periode & Ujian -->
            <div class="col-lg-6">
                <div class="dash-box h-100 d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Prasyarat periode & ujian</h5>
                        
                        <div class="d-flex flex-column gap-3 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="require_previous_period_completed" value="1" id="reqPeriod"
                                       {{ old('require_previous_period_completed', $rules->require_previous_period_completed) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold text-dark small" for="reqPeriod">
                                    Periode sebelumnya selesai
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="require_previous_exam_completed" value="1" id="reqExam"
                                       {{ old('require_previous_exam_completed', $rules->require_previous_exam_completed) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold text-dark small" for="reqExam">
                                    Ujian periode sebelumnya terlaksana
                                </label>
                            </div>
                        </div>
                    </div>

                    <p class="small text-muted mb-0">
                        Keduanya wajib ditinjau sebelum evaluasi.
                    </p>
                </div>
            </div>
        </div>

        <!-- Row 2: Tes / Penentuan Penempatan -->
        <div class="dash-box mb-4">
            <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Tes / Penentuan Penempatan</h5>
            
            <div class="row g-4 mb-3">
                <div class="col-md-6">
                    <div class="p-3 border rounded-3 bg-light h-100">
                        <strong class="d-block text-dark small mb-1">Belum pernah kursus</strong>
                        <p class="small text-muted mb-0">{{ $rules->rule_no_experience_placement ?? 'Penempatan awal berdasarkan jenjang pendidikan.' }}</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 border rounded-3 bg-light h-100">
                        <strong class="d-block text-dark small mb-1">Pernah mengikuti kursus</strong>
                        <p class="small text-muted mb-0">{{ $rules->rule_with_experience_placement ?? 'Wajib mengikuti tes penempatan terlebih dahulu.' }}</p>
                    </div>
                </div>
            </div>

            <div class="p-3 rounded-3" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
                <span class="small fw-semibold" style="color: var(--iec-green);">
                    Owner menentukan kelas, level, dan jadwal berdasarkan hasil tes.
                </span>
            </div>
        </div>

        <!-- Information Alert Box -->
        <div class="p-3 rounded-3 mb-4" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
            <span class="small text-muted">
                Kenaikan dari Level 1 ke Level 2 mensyaratkan lulus ujian. Kuota dihitung untuk setiap kelompok jadwal.
            </span>
        </div>

        <!-- Buttons -->
        <div class="d-flex align-items-center gap-3">
            <button type="submit" class="btn btn-iec-primary px-4 py-2">
                Simpan aturan
            </button>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-secondary px-4 py-2">
                Batal
            </a>
        </div>
    </form>
@endsection

