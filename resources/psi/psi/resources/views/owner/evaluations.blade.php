@extends('layouts.dashboard')

@section('title', 'Evaluasi Pembukaan Kelas - IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner mb-4">
        <h2 class="fw-bold mb-1">Evaluasi Pembukaan Kelas</h2>
        <p class="mb-0 text-white-50">Tinjau antrean, kesiapan periode, dan hasil evaluasi setiap kelompok.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Filters & Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form method="GET" action="{{ route('owner.evaluations') }}" class="d-flex flex-wrap align-items-center gap-2">
            <select name="class_group_id" class="form-select bg-white border shadow-none" style="min-width: 200px;" onchange="this.form.submit()">
                <option value="all">Semua kelompok</option>
                @foreach($classGroups as $cg)
                    <option value="{{ $cg->id }}" {{ request('class_group_id') == $cg->id ? 'selected' : '' }}>
                        {{ $cg->name }}
                    </option>
                @endforeach
            </select>

            <select name="result" class="form-select bg-white border shadow-none" style="min-width: 160px;" onchange="this.form.submit()">
                <option value="all">Semua hasil</option>
                <option value="layak" {{ request('result') === 'layak' ? 'selected' : '' }}>Layak</option>
                <option value="belum_layak" {{ request('result') === 'belum_layak' ? 'selected' : '' }}>Belum Layak</option>
            </select>
        </form>

        <form method="POST" action="{{ route('owner.evaluations.process') }}">
            @csrf
            <button type="submit" class="btn btn-iec-primary px-4 py-2">
                <i class="bi bi-arrow-repeat me-1"></i> Evaluasi ulang
            </button>
        </form>
    </div>

    <!-- Hasil evaluasi per kelompok -->
    <div class="dash-box mb-4">
        <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Hasil evaluasi per kelompok</h5>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-secondary">
                        <th class="ps-3">Kelompok kelas</th>
                        <th class="text-center">Antrean</th>
                        <th>Periode / ujian</th>
                        <th class="text-center">Hasil</th>
                        <th class="text-center pe-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($evaluations as $eval)
                        @php
                            $isSelected = $selectedGroup && $selectedGroup->id === $eval->class_group_id;
                        @endphp
                        <tr class="{{ $isSelected ? 'table-success-subtle' : '' }}" style="cursor: pointer;" 
                            onclick="window.location.href='{{ route('owner.evaluations', ['selected_group_id' => $eval->class_group_id]) }}'">
                            <td class="ps-3 py-3">
                                <a href="{{ route('owner.evaluations', ['selected_group_id' => $eval->class_group_id]) }}" class="text-decoration-none text-dark fw-bold">
                                    {{ $eval->classGroup?->name }}
                                </a>
                                <small class="text-muted d-block">{{ $eval->classGroup?->code }}</small>
                            </td>
                            <td class="text-center fw-semibold">
                                {{ $eval->waiting_count > 0 ? $eval->waiting_count : '—' }}
                            </td>
                            <td>
                                @if($eval->is_period_completed && $eval->is_exam_completed)
                                    <span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i> Selesai / terlaksana</span>
                                @else
                                    <span class="text-warning small fw-semibold"><i class="bi bi-clock-history me-1"></i> Belum lengkap</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="fw-bold {{ $eval->result === 'layak' ? 'text-success' : 'text-danger' }}">
                                    {{ $eval->result === 'layak' ? 'Layak' : 'Belum' }}
                                </span>
                            </td>
                            <td class="text-center pe-3">
                                <span class="badge {{ $eval->status === 'diproses' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} text-capitalize px-3 py-1.5">
                                    {{ $eval->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada evaluasi tersimpan. Klik "Evaluasi ulang" untuk memproses data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Rincian Kelompok Terpilih -->
    @if($selectedGroup)
        @php
            $waitingCount = $selectedEvaluation ? $selectedEvaluation->waiting_count : $selectedGroup->waiting_list_count;
            $isPeriodDone = $selectedEvaluation ? $selectedEvaluation->is_period_completed : ($selectedGroup->period_status === 'selesai');
            $isExamDone = $selectedEvaluation ? $selectedEvaluation->is_exam_completed : ($selectedGroup->exam_status === 'terlaksana');
            $isQuotaValid = ($waitingCount >= $minQuota && $waitingCount <= $maxQuota);
        @endphp
        <div class="dash-box mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--iec-green);">Rincian: {{ $selectedGroup->name }}</h5>
                <a href="{{ route('admin.placements.index', ['class_group_id' => $selectedGroup->id]) }}" class="btn btn-iec-primary px-4 py-2 small">
                    Tinjau penempatan
                </a>
            </div>

            <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                <li class="d-flex align-items-center">
                    <i class="bi {{ $isQuotaValid ? 'bi-check-lg text-success' : 'bi-x-lg text-danger' }} fs-5 me-2"></i>
                    <span class="{{ $isQuotaValid ? 'text-dark' : 'text-muted' }}">
                        <strong>{{ $waitingCount }}</strong> calon siswa menunggu (batas {{ $minQuota }}–{{ $maxQuota }})
                    </span>
                </li>
                <li class="d-flex align-items-center">
                    <i class="bi {{ $isPeriodDone ? 'bi-check-lg text-success' : 'bi-x-lg text-danger' }} fs-5 me-2"></i>
                    <span class="{{ $isPeriodDone ? 'text-dark' : 'text-muted' }}">
                        Periode sebelumnya selesai (Status: <span class="text-capitalize fw-semibold">{{ $selectedGroup->period_status }}</span>)
                    </span>
                </li>
                <li class="d-flex align-items-center">
                    <i class="bi {{ $isExamDone ? 'bi-check-lg text-success' : 'bi-x-lg text-danger' }} fs-5 me-2"></i>
                    <span class="{{ $isExamDone ? 'text-dark' : 'text-muted' }}">
                        Ujian periode sebelumnya terlaksana (Status: <span class="text-capitalize fw-semibold">{{ $selectedGroup->exam_status }}</span>)
                    </span>
                </li>
            </ul>
        </div>
    @endif

    <!-- Footnote Notice -->
    <div class="p-3 rounded-3" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
        <span class="small" style="color: var(--iec-green);">
            *Kelayakan kelompok kelas mengikuti kriteria kuota (5–13 siswa), penyelesaian periode, dan kelulusan/pelaksanaan ujian. Verifikasi data sebelum persetujuan pembukaan.
        </span>
    </div>
@endsection

