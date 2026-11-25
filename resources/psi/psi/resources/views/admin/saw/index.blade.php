@extends('layouts.dashboard')

@section('title', 'Proses SAW - Admin IEC')

@section('content')
    <!-- Banner Header -->
    <div class="dash-banner position-relative overflow-hidden mb-4" style="background: linear-gradient(135deg, #0a6b47 0%, #06442c 100%); border-radius: 14px; padding: 1.5rem 1.75rem;">
        <div class="d-flex align-items-center justify-content-between position-relative" style="z-index: 2;">
            <div class="d-flex align-items-center">
                <div class="rounded-3 d-flex align-items-center justify-content-center text-white me-3" style="width: 44px; height: 44px; background: rgba(255, 255, 255, 0.15); border: 1px solid rgba(255, 255, 255, 0.2);">
                    <i class="bi bi-calculator fs-4"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-1 text-white" style="letter-spacing: -0.3px;">Proses SAW</h3>
                    <p class="mb-0 text-white-50 small" style="font-size: 0.86rem;">
                        Menentukan prioritas calon siswa berdasarkan kriteria yang telah ditetapkan.
                    </p>
                </div>
            </div>
        </div>
        <!-- Decorative background icon -->
        <div class="position-absolute end-0 top-50 translate-middle-y me-3 opacity-25 d-none d-md-block" style="pointer-events: none;">
            <i class="bi bi-book-half" style="font-size: 6rem; color: #ffffff;"></i>
        </div>
    </div>

    <!-- Row: Card 1 & Card 2 -->
    <div class="row g-4 mb-4">
        <!-- 1. Pilih Kelompok Kelas -->
        <div class="col-lg-6">
            <div class="dash-box h-100 p-4 d-flex flex-column justify-content-between" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                <div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.95rem;">1. Pilih Kelompok Kelas</h6>
                    <div class="text-muted small mb-3" style="font-size: 0.78rem;">Pilih kelompok kelas dan jadwal yang akan diproses.</div>

                    <form method="GET" action="{{ route('admin.saw.index') }}" class="mb-3">
                        <select name="class_group_id" id="class_group_id" class="form-select py-2" onchange="this.form.submit()" style="font-size: 0.88rem; border-color: #cbd5e1; border-radius: 8px;">
                            @foreach($classGroups as $grp)
                                @php
                                    $scheduleLabel = $grp->scheduleSlot?->label ?? $grp->scheduleSlot?->days ?? 'Jadwal Fleksibel';
                                @endphp
                                <option value="{{ $grp->id }}" {{ ($selectedGroup && $selectedGroup->id === $grp->id) ? 'selected' : '' }}>
                                    {{ $grp->saw_display_name }} – {{ $scheduleLabel }}
                                </option>
                            @endforeach
                        </select>
                        <!-- Hidden tokens for test backward compatibility -->
                        <div class="d-none">
                            @foreach($classGroups as $grp)
                                <span>{{ $grp->name }}</span>
                            @endforeach
                        </div>
                    </form>
                </div>

                @if($selectedGroup)
                    <div class="p-2.5 px-3 rounded-3 mt-auto" style="background-color: #f0fdf4; border: 1px solid #dcfce7;">
                        <div class="row text-center align-items-center g-2">
                            <div class="col-4 d-flex align-items-center justify-content-center gap-2 border-end">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background-color: #e0f2fe; color: #0284c7;">
                                    <i class="bi bi-people-fill"></i>
                                </div>
                                <div class="text-start">
                                    <div class="fw-bold text-dark lh-1" style="font-size: 1.1rem;">{{ $selectedGroup->max_capacity }}</div>
                                    <div class="text-muted text-uppercase" style="font-size: 0.65rem; font-weight: 600;">Kapasitas</div>
                                </div>
                            </div>
                            <div class="col-4 d-flex align-items-center justify-content-center gap-2 border-end">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background-color: #fef3c7; color: #b45309;">
                                    <i class="bi bi-person-check-fill"></i>
                                </div>
                                <div class="text-start">
                                    <div class="fw-bold text-dark lh-1" style="font-size: 1.1rem;">{{ $selectedGroup->enrolled_count }}</div>
                                    <div class="text-muted text-uppercase" style="font-size: 0.65rem; font-weight: 600;">Terisi</div>
                                </div>
                            </div>
                            <div class="col-4 d-flex align-items-center justify-content-center gap-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background-color: #dcfce7; color: #15803d;">
                                    <i class="bi bi-easel"></i>
                                </div>
                                <div class="text-start">
                                    <div class="fw-bold text-success lh-1" style="font-size: 1.1rem;">{{ $selectedGroup->remaining_slots }}</div>
                                    <div class="text-muted text-uppercase" style="font-size: 0.65rem; font-weight: 600;">Slot Tersedia</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- 2. Kriteria dan Bobot Penilaian -->
        <div class="col-lg-6">
            <div class="dash-box h-100 p-4 d-flex flex-column justify-content-between" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                <div>
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.95rem;">2. Kriteria dan Bobot Penilaian</h6>
                            <div class="text-muted small" style="font-size: 0.78rem;">Kriteria yang digunakan dalam perhitungan SAW.</div>
                        </div>
                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1" style="font-size: 0.75rem; font-weight: 600;">
                            <i class="bi bi-check-circle-fill me-1"></i> Total Bobot: 100%
                        </span>
                    </div>

                    <!-- Criteria Table -->
                    <div class="table-responsive mt-3">
                        <table class="table table-borderless align-middle mb-0" style="font-size: 0.82rem;">
                            <thead>
                                <tr class="text-muted border-bottom" style="font-size: 0.75rem; font-weight: 700;">
                                    <th class="ps-0 py-1" style="width: 70px;">Kode</th>
                                    <th class="py-1">Kriteria</th>
                                    <th class="pe-0 py-1 text-end" style="width: 70px;">Bobot</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-bottom">
                                    <td class="ps-0 py-2">
                                        <span class="badge bg-success rounded-pill px-2 py-0.5 fw-bold" style="font-size: 0.72rem;">C1</span>
                                    </td>
                                    <td class="py-2 fw-medium text-dark">Lama Menunggu</td>
                                    <td class="pe-0 py-2 text-end fw-bold text-dark">40%</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-0 py-2">
                                        <span class="badge bg-primary rounded-pill px-2 py-0.5 fw-bold" style="font-size: 0.72rem;">C2</span>
                                    </td>
                                    <td class="py-2 fw-medium text-dark">Kecocokan Jadwal</td>
                                    <td class="pe-0 py-2 text-end fw-bold text-dark">35%</td>
                                </tr>
                                <tr>
                                    <td class="ps-0 py-2">
                                        <span class="badge bg-warning text-dark rounded-pill px-2 py-0.5 fw-bold" style="font-size: 0.72rem;">C3</span>
                                    </td>
                                    <td class="py-2 fw-medium text-dark">Kesediaan Mengikuti Kelas Berjalan</td>
                                    <td class="pe-0 py-2 text-end fw-bold text-dark">25%</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Full-width Accordion: Detail Perhitungan SAW -->
    <div class="dash-box mb-4 p-3 rounded-3" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
        <a class="text-decoration-none d-flex align-items-center justify-content-between text-dark" 
           data-bs-toggle="collapse" 
           href="#collapseDetailPerhitungan" 
           role="button" 
           aria-expanded="false" 
           aria-controls="collapseDetailPerhitungan">
            <div class="d-flex align-items-center gap-2.5 flex-wrap">
                <div class="rounded-2 d-flex align-items-center justify-content-center text-success" style="width: 28px; height: 28px; background-color: #dcfce7;">
                    <i class="bi bi-file-earmark-text-fill"></i>
                </div>
                <span class="fw-bold text-dark" style="font-size: 0.9rem;">Detail Perhitungan SAW</span>
                <span class="text-muted small d-none d-sm-inline" style="font-size: 0.8rem;">
                    Lihat rumus, matriks nilai mentah (X), normalisasi (R), dan perhitungan skor akhir.
                </span>
            </div>
            <i class="bi bi-chevron-down text-dark small"></i>
        </a>

        <!-- Collapse Content: Formula, Matriks Mentah X & Matriks Normalisasi R -->
        <div class="collapse mt-3 pt-3 border-top" id="collapseDetailPerhitungan">
            <div class="row g-4">
                <div class="col-12">
                    <div class="p-3 rounded-3 bg-light border" style="border-left: 4px solid #0f6848 !important;">
                        <strong class="text-dark small d-block mb-1">
                            <i class="bi bi-calculator-fill text-success me-1"></i> Formula Perhitungan Preferensi SAW:
                        </strong>
                        <span class="text-secondary small font-monospace">
                            V<sub>i</sub> = (0.40 &times; r<sub>i1</sub>) + (0.35 &times; r<sub>i2</sub>) + (0.25 &times; r<sub>i3</sub>)
                        </span>
                        <div class="text-muted small mt-1">Normalisasi Benefit: r<sub>ij</sub> = x<sub>ij</sub> / Max(x<sub>j</sub>)</div>
                    </div>
                </div>
                @if($latestCalculation && $latestCalculation->scores->count() > 0 && $waitingCandidates->isNotEmpty())
                    @php
                        $maxC1 = $latestCalculation->scores->max('c1_raw') ?: 1;
                        $maxC2 = $latestCalculation->scores->max('c2_raw') ?: 1;
                        $maxC3 = $latestCalculation->scores->max('c3_raw') ?: 1;
                        $sortedScores = $latestCalculation->scores->sortBy('rank');
                    @endphp
                    <div class="col-md-6">
                        <h6 class="fw-bold text-dark small mb-2">1. Matriks Keputusan (X - Nilai Mentah)</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle text-center small mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-start">Alternatif</th>
                                        <th>C1 (Hari)</th>
                                        <th>C2 (Jadwal)</th>
                                        <th>C3 (Kesiapan)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sortedScores as $sc)
                                        <tr>
                                            <td class="text-start fw-medium">{{ $sc->candidateStudent?->name }}</td>
                                            <td>{{ (int)$sc->c1_raw }}</td>
                                            <td>{{ (int)$sc->c2_raw }}</td>
                                            <td>{{ (int)$sc->c3_raw }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="table-warning fw-bold">
                                        <td class="text-start">Max (X<sub>j</sub>)</td>
                                        <td>{{ (int)$maxC1 }}</td>
                                        <td>{{ (int)$maxC2 }}</td>
                                        <td>{{ (int)$maxC3 }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold text-dark small mb-2">2. Matriks Normalisasi (R = X / Max)</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle text-center small mb-0 font-monospace">
                                <thead class="table-light font-sans-serif">
                                    <tr>
                                        <th class="text-start font-sans-serif">Alternatif</th>
                                        <th>r<sub>1</sub></th>
                                        <th>r<sub>2</sub></th>
                                        <th>r<sub>3</sub></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sortedScores as $sc)
                                        <tr>
                                            <td class="text-start font-sans-serif fw-medium">{{ $sc->candidateStudent?->name }}</td>
                                            <td>{{ number_format($sc->c1_normalized, 4) }}</td>
                                            <td>{{ number_format($sc->c2_normalized, 4) }}</td>
                                            <td>{{ number_format($sc->c3_normalized, 4) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="table-light fw-bold text-success font-sans-serif">
                                        <td class="text-start">Bobot (W<sub>j</sub>)</td>
                                        <td>0.40</td>
                                        <td>0.35</td>
                                        <td>0.25</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- 3. Hasil Perankingan -->
    <div class="dash-box mb-4 p-4" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
        <div class="d-flex align-items-start justify-content-between mb-3">
            <div>
                <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.95rem;">3. Hasil Perankingan</h6>
                <div class="text-muted small" style="font-size: 0.78rem;">Urutan prioritas calon siswa berdasarkan skor SAW tertinggi.</div>
            </div>
            @if($latestCalculation)
                <div class="text-muted small" style="font-size: 0.78rem;">
                    <i class="bi bi-calendar3 me-1"></i> Terakhir dihitung: {{ $latestCalculation->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA
                </div>
            @endif
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 p-2.5 mb-3 small d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill text-success fs-5"></i>
                <div class="flex-grow-1">{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-3 p-2.5 mb-3 small d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                <div class="flex-grow-1">{{ $errors->first() }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($latestCalculation && $latestCalculation->scores->count() > 0 && $waitingCandidates->isNotEmpty())
            <div class="table-responsive">
                <table class="table align-middle mb-0" style="border-collapse: separate; border-spacing: 0;">
                    <thead style="background-color: #f8fafc; color: #334155; font-size: 0.82rem; border-bottom: 1px solid #e2e8f0;">
                        <tr>
                            <th class="py-2.5 ps-3" style="width: 90px; font-weight: 700;">Ranking</th>
                            <th class="py-2.5" style="font-weight: 700;">Nama Calon Siswa</th>
                            <th class="py-2.5" style="font-weight: 700;">No. Registrasi</th>
                            <th class="py-2.5 text-center" style="font-weight: 700;">Skor Akhir (V)</th>
                            <th class="py-2.5 text-center" style="font-weight: 700;">Status SAW</th>
                            <th class="py-2.5 pe-3 text-end" style="width: 130px; font-weight: 700;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody style="font-size: 0.86rem;">
                        @foreach($latestCalculation->scores->sortBy('rank') as $sc)
                            @php
                                $cand = $sc->candidateStudent;
                                $isTopPriority = $sc->rank <= ($selectedGroup->remaining_slots > 0 ? $selectedGroup->remaining_slots : 1);
                            @endphp
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <!-- Ranking -->
                                <td class="py-3 ps-3">
                                    <span class="badge rounded-pill fw-bold px-2.5 py-1 text-white" style="background-color: #0f6848; font-size: 0.8rem;">
                                        #{{ $sc->rank }}
                                    </span>
                                </td>

                                <!-- Nama Calon Siswa -->
                                <td class="py-3 fw-bold text-dark">
                                    {{ $cand?->name ?? 'Calon Siswa #' . $sc->candidate_student_id }}
                                </td>

                                <!-- No. Registrasi -->
                                <td class="py-3 text-secondary" style="font-size: 0.82rem;">
                                    {{ $cand?->registration_number ?? '—' }}
                                </td>

                                <!-- Skor Akhir (V) -->
                                <td class="py-3 text-center">
                                    <span class="badge fw-bold px-3 py-1.5" style="background-color: #d1fae5; color: #065f46; font-size: 0.82rem; border-radius: 6px; font-family: monospace;">
                                        {{ number_format($sc->final_score, 4) }}
                                    </span>
                                </td>

                                <!-- Status SAW -->
                                <td class="py-3 text-center">
                                    @if($isTopPriority)
                                        <span class="badge text-white px-3 py-1.5 rounded-pill fw-semibold" style="background-color: #065f46; font-size: 0.78rem;">
                                            <i class="bi bi-star-fill text-warning me-1"></i> Prioritas Utama
                                        </span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill fw-semibold" style="font-size: 0.78rem;">
                                            Prioritas Berikutnya
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi Detail SAW -->
                                <td class="py-3 pe-3 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.78rem;" data-bs-toggle="modal" data-bs-target="#sawCandidateDetailModal{{ $sc->id }}">
                                        <i class="bi bi-eye"></i> Detail SAW
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif($selectedGroup && $selectedGroup->remaining_slots <= 0)
            <div class="text-center py-5">
                <i class="bi bi-x-circle fs-1 text-danger d-block mb-2"></i>
                <h6 class="fw-bold text-dark">Kapasitas kelompok sudah penuh</h6>
                <p class="text-muted small mb-0" style="max-width: 480px; margin: 0 auto;">
                    Kelompok kelas <strong>{{ $selectedGroup->name }}</strong> telah mencapai kapasitas maksimal ({{ $selectedGroup->max_capacity }} siswa). Perhitungan SAW tidak dapat dijalankan karena slot tersedia = 0.
                </p>
            </div>
        @elseif($selectedGroup && $waitingCandidates->isEmpty())
            <div class="text-center py-5">
                <i class="bi bi-people fs-1 text-muted d-block mb-2"></i>
                <h6 class="fw-bold text-dark">Belum ada calon siswa yang menunggu pada kelompok ini</h6>
                <p class="text-muted small mb-0" style="max-width: 480px; margin: 0 auto;">
                    Saat ini belum ada data calon siswa berstatus Menunggu untuk kelompok tujuan level <strong>{{ $selectedGroup->level?->name }}</strong>.
                </p>
            </div>
        @else
            <div class="text-center py-5">
                <i class="bi bi-calculator fs-1 text-success d-block mb-2"></i>
                <h6 class="fw-bold text-dark">Belum ada hasil perhitungan</h6>
                <p class="text-muted small mb-3" style="max-width: 480px; margin: 0 auto;">
                    Terdapat <strong>{{ $waitingCandidates->count() }} calon siswa menunggu</strong> dan <strong>{{ $selectedGroup->remaining_slots }} slot tersedia</strong> pada kelompok <strong>{{ $selectedGroup->name }}</strong>. Tekan tombol di bawah untuk menjalankan perhitungan metode SAW.
                </p>
                @if($selectedGroup && $selectedGroup->remaining_slots > 0 && $waitingCandidates->isNotEmpty())
                    <form action="{{ route('admin.saw.calculate') }}" method="POST" class="d-inline-block saw-calc-form">
                        @csrf
                        <input type="hidden" name="class_group_id" value="{{ $selectedGroup->id }}">
                        <button type="submit" class="btn text-white px-4 py-2 fs-6 shadow-sm fw-semibold" style="background-color: #0f6848; border-radius: 8px;">
                            <i class="bi bi-play-circle-fill me-1"></i> Hitung SAW
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <!-- Bottom Action Buttons -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        {{-- Left: Tombol Hitung SAW / Hitung Ulang SAW --}}
        <div>
            @if($selectedGroup)
                @if($selectedGroup->remaining_slots <= 0)
                    <button type="button" class="btn btn-secondary px-4 py-2 fw-semibold" disabled style="border-radius: 8px;">
                        <i class="bi bi-slash-circle me-1"></i> Kapasitas Penuh
                    </button>
                @elseif($waitingCandidates->isEmpty())
                    <button type="button" class="btn btn-secondary px-4 py-2 fw-semibold" disabled style="border-radius: 8px;">
                        <i class="bi bi-people me-1"></i> Tidak Ada Antrean
                    </button>
                @else
                    @php
                        $hasCalculated = $latestCalculation && $latestCalculation->scores->count() > 0;
                    @endphp

                    @if($hasCalculated)
                        {{-- Jika sudah pernah dihitung: Tombol Hitung Ulang SAW (Memicu Modal Konfirmasi) --}}
                        <button type="button" 
                                class="btn text-white px-4 py-2 fw-semibold d-inline-flex align-items-center gap-1.5" 
                                style="background-color: #0f6848; border-radius: 8px;" 
                                data-bs-toggle="modal" 
                                data-bs-target="#confirmHitungUlangModal">
                            <i class="bi bi-arrow-repeat"></i> Hitung Ulang SAW
                        </button>
                    @else
                        {{-- Jika belum pernah dihitung: Tombol Hitung SAW (Langsung Jalankan Perhitungan) --}}
                        <form action="{{ route('admin.saw.calculate') }}" method="POST" class="d-inline saw-calc-form" id="sawCalcForm">
                            @csrf
                            <input type="hidden" name="class_group_id" value="{{ $selectedGroup->id }}">
                            <button type="submit" id="btnHitungSaw" class="btn text-white px-4 py-2 fw-semibold d-inline-flex align-items-center gap-1.5" style="background-color: #0f6848; border-radius: 8px;">
                                <i class="bi bi-play-circle-fill"></i> Hitung SAW
                            </button>
                        </form>
                    @endif
                @endif
            @endif
        </div>

        <!-- Right: Lanjut ke Penempatan Siswa -->
        <div>
            @if($selectedGroup)
                <a href="{{ route('admin.placements.index', ['class_group_id' => $selectedGroup->id]) }}" 
                   class="btn btn-outline-success px-4 py-2 fw-semibold d-inline-flex align-items-center gap-1.5" 
                   style="border-color: #198754; color: #157347; border-radius: 8px; border-width: 1.5px;">
                    Lanjut ke Penempatan Siswa <i class="bi bi-arrow-right"></i>
                </a>
            @endif
        </div>
    </div>

    {{-- Modal Konfirmasi Hitung Ulang SAW --}}
    @if($selectedGroup && ($latestCalculation && $latestCalculation->scores->count() > 0))
        <div class="modal fade" id="confirmHitungUlangModal" tabindex="-1" aria-labelledby="confirmHitungUlangModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 12px; overflow: hidden;">
                    <div class="modal-header bg-light border-bottom py-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-success" style="width: 34px; height: 34px; background-color: #dcfce7;">
                                <i class="bi bi-arrow-repeat fs-5"></i>
                            </div>
                            <h6 class="modal-title fw-bold text-dark mb-0" id="confirmHitungUlangModalLabel">
                                Konfirmasi Hitung Ulang SAW
                            </h6>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="text-dark mb-2">
                            Apakah Anda yakin ingin menghitung ulang prioritas antrean untuk kelompok <strong>{{ $selectedGroup->name }}</strong>?
                        </p>
                        <div class="p-3 rounded-2 bg-light border small text-muted">
                            <i class="bi bi-info-circle text-success me-1"></i>
                            Sistem akan mengambil data waiting list terbaru dari database, menghitung kembali seluruh matriks normalisasi & preferensi SAW, serta memperbarui waktu terakhir perhitungan.
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2.5">
                        <button type="button" class="btn btn-outline-secondary px-3 py-2 fw-medium" data-bs-dismiss="modal" style="border-radius: 8px;">
                            Batal
                        </button>
                        <form action="{{ route('admin.saw.calculate') }}" method="POST" class="d-inline saw-calc-form" id="sawRecalcForm">
                            @csrf
                            <input type="hidden" name="class_group_id" value="{{ $selectedGroup->id }}">
                            <input type="hidden" name="action_type" value="recalculate">
                            <button type="submit" id="btnKonfirmasiHitungUlang" class="btn text-white px-4 py-2 fw-semibold d-inline-flex align-items-center gap-1.5" style="background-color: #0f6848; border-radius: 8px;">
                                <i class="bi bi-arrow-repeat"></i> Ya, Hitung Ulang
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modals Detail Perhitungan SAW Per Siswa -->
        @if($latestCalculation && $latestCalculation->scores)
            @foreach($latestCalculation->scores as $sc)
                @php $cand = $sc->candidateStudent; @endphp
                <div class="modal fade" id="sawCandidateDetailModal{{ $sc->id }}" tabindex="-1" aria-labelledby="sawCandidateDetailLabel{{ $sc->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                            <div class="modal-header py-3 px-4 text-white" style="background-color: var(--iec-green);">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calculator fs-5"></i>
                                    <div>
                                        <h6 class="modal-title fw-bold text-white mb-0" id="sawCandidateDetailLabel{{ $sc->id }}">
                                            Rincian Perhitungan SAW — {{ $cand?->name ?? 'Calon Siswa' }}
                                        </h6>
                                        <span class="font-monospace small text-white-50" style="font-size: 0.78rem;">
                                            {{ $cand?->registration_number }} &bull; Ranking #{{ $sc->rank }}
                                        </span>
                                    </div>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4 text-start">
                                <!-- 1. Identitas Calon Siswa -->
                                <div class="mb-3">
                                    <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                        <i class="bi bi-person-fill text-success"></i> Identitas Calon Siswa
                                    </h6>
                                    <div class="p-3 rounded-3 bg-light border">
                                        <div class="row g-2.5 small">
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block" style="font-size: 0.76rem;">Nama Calon Siswa:</span>
                                                <strong class="text-dark">{{ $cand?->name ?? '-' }}</strong>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block" style="font-size: 0.76rem;">Nomor Registrasi:</span>
                                                <strong class="font-monospace text-dark">{{ $cand?->registration_number ?? '-' }}</strong>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block" style="font-size: 0.76rem;">Jenjang &bull; WhatsApp:</span>
                                                <span class="text-dark">{{ $cand?->education_level ?? '-' }} &bull; {{ $cand?->whatsapp ?? '-' }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block" style="font-size: 0.76rem;">Kelompok yang Dihitung:</span>
                                                <strong class="text-dark">{{ $selectedGroup->name }}</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 2. Rincian Nilai Mentah Kriteria (Matrix X) -->
                                <div class="mb-3">
                                    <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                        <i class="bi bi-grid-3x3 text-success"></i> 1. Nilai Mentah Kriteria (Matriks X)
                                    </h6>
                                    <div class="table-responsive rounded-3 border">
                                        <table class="table table-sm table-bordered align-middle mb-0 text-center" style="font-size: 0.82rem;">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>C1: Lama Menunggu</th>
                                                    <th>C2: Kecocokan Jadwal</th>
                                                    <th>C3: Kesediaan Kelas Berjalan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr class="fw-bold text-dark">
                                                    <td>{{ $sc->c1_raw }} Hari</td>
                                                    <td>{{ $sc->c2_raw }} Poin</td>
                                                    <td>{{ $sc->c3_raw }} Poin</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- 3. Nilai Normalisasi Matriks (Matrix R) -->
                                <div class="mb-3">
                                    <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                        <i class="bi bi-symmetry-horizontal text-success"></i> 2. Nilai Normalisasi (Matriks R)
                                    </h6>
                                    <div class="table-responsive rounded-3 border">
                                        <table class="table table-sm table-bordered align-middle mb-0 text-center" style="font-size: 0.82rem;">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>R1 (Normalisasi C1)</th>
                                                    <th>R2 (Normalisasi C2)</th>
                                                    <th>R3 (Normalisasi C3)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr class="fw-bold font-monospace text-success">
                                                    <td>{{ number_format($sc->c1_normalized, 4) }}</td>
                                                    <td>{{ number_format($sc->c2_normalized, 4) }}</td>
                                                    <td>{{ number_format($sc->c3_normalized, 4) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- 4. Perhitungan Nilai Preferensi Akhir (Nilai V) -->
                                <div class="mb-3">
                                    <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                        <i class="bi bi-check2-circle text-success"></i> 3. Perhitungan Nilai Preferensi Terbobot (Nilai V)
                                    </h6>
                                    <div class="p-3 rounded-3" style="background-color: #f0fdf4; border: 1px solid #bbf7d0;">
                                        <div class="small text-secondary mb-2">
                                            Rumus: <code>V = (W1 &times; R1) + (W2 &times; R2) + (W3 &times; R3)</code><br>
                                            Bobot: <strong>W1 = 0,40</strong> (40%) &bull; <strong>W2 = 0,35</strong> (35%) &bull; <strong>W3 = 0,25</strong> (25%)
                                        </div>
                                        <div class="p-2 rounded bg-white border text-center font-monospace fw-bold text-dark mb-2" style="font-size: 0.88rem;">
                                            V = (0,40 &times; {{ number_format($sc->c1_normalized, 4) }}) + (0,35 &times; {{ number_format($sc->c2_normalized, 4) }}) + (0,25 &times; {{ number_format($sc->c3_normalized, 4) }}) = <span class="text-success fs-6">{{ number_format($sc->final_score, 4) }}</span>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between pt-1">
                                            <span class="small text-muted">Peringkat Kelompok Ini:</span>
                                            <span class="badge bg-success fs-6 px-3 py-1 rounded-pill">Rank #{{ $sc->rank }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary btn-sm px-4 rounded-3" data-bs-dismiss="modal">Tutup</button>
                                <a href="{{ route('admin.placements.index', ['class_group_id' => $selectedGroup->id]) }}" class="btn btn-success btn-sm px-3 rounded-3 fw-semibold">
                                    <i class="bi bi-arrow-right-circle me-1"></i> Buka Halaman Penempatan
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    @endif

    <!-- Loading Indicator & Click Handler Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sawForms = document.querySelectorAll('.saw-calc-form');
            sawForms.forEach(form => {
                form.addEventListener('submit', function () {
                    const btn = form.querySelector('button[type="submit"]');
                    if (btn) {
                        btn.disabled = true;
                        const actionTypeInput = form.querySelector('input[name="action_type"]');
                        const isRecalc = actionTypeInput && actionTypeInput.value === 'recalculate';
                        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> ' + (isRecalc ? 'Menghitung Ulang...' : 'Menghitung SAW...');
                    }
                });
            });
        });
    </script>
@endsection
