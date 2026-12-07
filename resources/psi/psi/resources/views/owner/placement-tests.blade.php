@extends('layouts.dashboard')

@section('title', 'Tes Penempatan - Owner IEC')

@section('content')
    <!-- Banner (Gaya IEC Sesuai Desain Mockup) -->
    <div class="dash-banner mb-4" style="background: #0d6e43; border-radius: 0 0 16px 16px; padding: 26px 32px;">
        <h2 class="fw-bold mb-1 text-white" style="font-size: 1.85rem; letter-spacing: -0.5px;">Tes Penempatan Calon Siswa</h2>
        <p class="mb-0 text-white-50" style="font-size: 0.95rem;">Kelola proses tes dan penentuan kelas bagi calon siswa yang pernah mengikuti kursus.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 p-3 mb-4 small d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <div class="flex-grow-1">{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-3 p-3 mb-4 small d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
            <div class="flex-grow-1">{{ $errors->first() }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- 3 Kategori Tabs Sesuai Gambar Mockup Panel 2 -->
    <ul class="nav nav-tabs border-bottom mb-4" id="ownerTestTabs" role="tablist" style="border-color: #e2e8f0;">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-bold border-0 border-bottom border-3 border-success pb-2.5 px-3 bg-transparent text-dark" 
                    id="waiting-test-tab" data-bs-toggle="tab" data-bs-target="#tab-waiting-test" type="button" role="tab" aria-selected="true" 
                    style="font-size: 0.95rem; border-color: #0d6e43 !important;">
                Menunggu Tes
                <span class="badge rounded-pill ms-2 px-2.5 py-1 text-white" id="waiting-test-badge" style="font-size: 0.78rem; background-color: #0d6e43;">
                    {{ $totalWaitingTest }}
                </span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold text-secondary border-0 pb-2.5 px-3 bg-transparent" 
                    id="finished-test-tab" data-bs-toggle="tab" data-bs-target="#tab-finished-test" type="button" role="tab" aria-selected="false" 
                    style="font-size: 0.95rem;">
                Tes Selesai
                <span class="badge rounded-pill ms-2 px-2.5 py-1 text-secondary border" id="finished-test-badge" style="font-size: 0.78rem; background-color: #f1f5f9; border-color: #cbd5e1 !important;">
                    {{ $totalFinishedTest }}
                </span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold text-secondary border-0 pb-2.5 px-3 bg-transparent" 
                    id="saved-decision-tab" data-bs-toggle="tab" data-bs-target="#tab-saved-decision" type="button" role="tab" aria-selected="false" 
                    style="font-size: 0.95rem;">
                Keputusan Tersimpan
                <span class="badge rounded-pill ms-2 px-2.5 py-1 text-secondary border" id="saved-decision-badge" style="font-size: 0.78rem; background-color: #f1f5f9; border-color: #cbd5e1 !important;">
                    {{ $totalSavedDecisions }}
                </span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="ownerTestTabsContent">
        <!-- ========================================== -->
        <!-- Tab 1: Menunggu Tes (Belum Dinilai)        -->
        <!-- ========================================== -->
        <div class="tab-pane fade show active" id="tab-waiting-test" role="tabpanel">
            <div class="card border-0 shadow-xs rounded-4 p-4 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <h5 class="fw-bold mb-0" style="color: #0d6e43; font-size: 1.05rem;">
                        Daftar Calon Siswa Menunggu Tes
                    </h5>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.8rem;">
                        {{ $totalWaitingTest }} Calon Siswa Memerlukan Tes
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr style="background-color: #f0fdf4 !important; color: #166534; font-size: 0.85rem; border-bottom: 2px solid #bbf7d0;">
                                <th class="text-center py-2.5" style="width: 55px;">No.</th>
                                <th class="py-2.5">Nama Siswa</th>
                                <th class="text-center py-2.5">No. Registrasi</th>
                                <th class="text-center py-2.5">Jadwal Tes</th>
                                <th class="text-center py-2.5" style="width: 220px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse($waitingTestCandidates as $wIdx => $wCand)
                                <tr>
                                    <td class="text-center fw-semibold text-secondary">{{ $wIdx + 1 }}</td>
                                    <td>
                                        <strong class="text-dark d-block" style="font-size: 0.92rem;">{{ $wCand->name }}</strong>
                                        <span class="text-muted" style="font-size: 0.76rem;">WA: {{ $wCand->whatsapp }} &bull; {{ $wCand->education_level }}</span>
                                    </td>
                                    <td class="text-center font-monospace text-dark fw-medium" style="font-size: 0.85rem;">
                                        {{ $wCand->registration_number }}
                                    </td>
                                    <td class="text-center">
                                        @if($wCand->placement_test_date)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill" style="font-size: 0.76rem;">
                                                <i class="bi bi-calendar-check me-1"></i> {{ \Carbon\Carbon::parse($wCand->placement_test_date)->translatedFormat('d/m/Y H:i') }}
                                            </span>
                                            @if($wCand->placement_test_info)
                                                <div class="text-muted small mt-0.5" style="font-size: 0.72rem;">{{ Str::limit($wCand->placement_test_info, 25) }}</div>
                                            @endif
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1 rounded-pill" style="font-size: 0.76rem;">
                                                <i class="bi bi-clock me-1"></i> Belum Dijadwalkan
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1.5 flex-wrap">
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 btn-open-schedule-modal"
                                                    style="font-size: 0.8rem;"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#scheduleTestModal"
                                                    data-candidate-id="{{ $wCand->id }}"
                                                    data-candidate-name="{{ $wCand->name }}"
                                                    data-candidate-reg="{{ $wCand->registration_number }}"
                                                    data-test-date="{{ $wCand->placement_test_date ? \Carbon\Carbon::parse($wCand->placement_test_date)->format('Y-m-d\TH:i') : '' }}"
                                                    data-test-info="{{ $wCand->placement_test_info ?? '' }}"
                                                    data-action-url="{{ route('owner.placement-tests.schedule', $wCand->id) }}">
                                                <i class="bi bi-calendar-plus"></i> Jadwalkan
                                            </button>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 btn-open-test-modal"
                                                    style="border-color: #10b981; color: #0d6e43; font-size: 0.8rem;"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#inputTestScoreModal"
                                                    data-candidate-id="{{ $wCand->id }}"
                                                    data-candidate-name="{{ $wCand->name }}"
                                                    data-candidate-reg="{{ $wCand->registration_number }}"
                                                    data-action-url="{{ route('owner.placement-tests.assess', $wCand->id) }}">
                                                <i class="bi bi-clipboard-plus"></i> Input Hasil Tes
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-check2-circle fs-2 text-success d-block mb-2"></i>
                                        Tidak ada calon siswa yang menunggu tes penempatan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- Tab 2: Tes Selesai (Masuk Waiting List)    -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-finished-test" role="tabpanel">
            <div class="card border-0 shadow-xs rounded-4 p-4 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <h5 class="fw-bold mb-0" style="color: #0d6e43; font-size: 1.05rem;">
                        Daftar Calon Siswa Tes Selesai (Menunggu Penempatan Admin)
                    </h5>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.8rem;">
                        {{ $totalFinishedTest }} Siswa di Waiting List
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr style="background-color: #f0fdf4 !important; color: #166534; font-size: 0.85rem; border-bottom: 2px solid #bbf7d0;">
                                <th class="text-center py-2.5" style="width: 55px;">No.</th>
                                <th class="py-2.5">Nama Siswa</th>
                                <th class="text-center py-2.5">No. Registrasi</th>
                                <th class="text-center py-2.5">Skor Tes</th>
                                <th class="py-2.5">Kelompok Tujuan</th>
                                <th class="text-center py-2.5">Konfirmasi Siswa</th>
                                <th class="text-center py-2.5">Status</th>
                                <th class="text-center py-2.5" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse($finishedTestCandidates as $fIdx => $fCand)
                                <tr>
                                    <td class="text-center fw-semibold text-secondary">{{ $fIdx + 1 }}</td>
                                    <td>
                                        <strong class="text-dark d-block" style="font-size: 0.92rem;">{{ $fCand->name }}</strong>
                                        <span class="text-muted" style="font-size: 0.76rem;">WA: {{ $fCand->whatsapp }} &bull; {{ $fCand->education_level }}</span>
                                    </td>
                                    <td class="text-center font-monospace text-dark fw-medium" style="font-size: 0.85rem;">
                                        {{ $fCand->registration_number }}
                                    </td>
                                    <td class="text-center font-monospace fw-bold text-success fs-6">
                                        {{ number_format($fCand->placement_test_score, 0) }}
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $fCand->target_group_display }}</div>
                                        <span class="text-muted" style="font-size: 0.75rem;">Dinilai oleh: {{ $fCand->assessedByOwner?->name ?? 'Owner IEC' }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if($fCand->confirmation_status === 'bersedia')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-semibold" style="font-size: 0.78rem;">
                                                <i class="bi bi-check-circle-fill me-1"></i> Bersedia
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1 rounded-pill fw-semibold" style="font-size: 0.78rem;">
                                                <i class="bi bi-hourglass-split me-1"></i> Menunggu
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge px-3 py-1.5 fw-semibold rounded-pill d-inline-flex align-items-center gap-1.5" style="background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a; font-size: 0.78rem;">
                                            <i class="bi bi-clock"></i> Menunggu
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1.5"
                                                style="border-color: #10b981; color: #0d6e43; font-size: 0.82rem;"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#detailOwnerDecisionModal{{ $fCand->id }}">
                                            <i class="bi bi-eye"></i> Detail
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-2 text-secondary d-block mb-2"></i>
                                        Belum ada calon siswa pernah kursus yang selesai dinilai.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- Tab 3: Keputusan Tersimpan (Riwayat Log)   -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-saved-decision" role="tabpanel">
            <div class="card border-0 shadow-xs rounded-4 p-4 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <h5 class="fw-bold mb-0" style="color: #0d6e43; font-size: 1.05rem;">
                        Riwayat Seluruh Keputusan Tes Penempatan Owner
                    </h5>
                    <span class="badge bg-light text-secondary border rounded-pill px-3 py-1.5 fw-normal" style="font-size: 0.8rem;">
                        {{ $totalSavedDecisions }} Keputusan Dicatat
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr style="background-color: #f0fdf4 !important; color: #166534; font-size: 0.85rem; border-bottom: 2px solid #bbf7d0;">
                                <th class="text-center py-2.5" style="width: 55px;">No.</th>
                                <th class="py-2.5">Nama Siswa</th>
                                <th class="text-center py-2.5">No. Registrasi</th>
                                <th class="text-center py-2.5">Skor Tes</th>
                                <th class="py-2.5">Kelompok Keputusan</th>
                                <th class="text-center py-2.5">Waktu Penetapan</th>
                                <th class="text-center py-2.5">Status Penempatan</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse($savedDecisionCandidates as $sIdx => $sCand)
                                <tr>
                                    <td class="text-center fw-semibold text-secondary">{{ $sIdx + 1 }}</td>
                                    <td>
                                        <strong class="text-dark d-block" style="font-size: 0.92rem;">{{ $sCand->name }}</strong>
                                        <span class="text-muted" style="font-size: 0.76rem;">WA: {{ $sCand->whatsapp }} &bull; {{ $sCand->education_level }}</span>
                                    </td>
                                    <td class="text-center font-monospace text-dark fw-medium" style="font-size: 0.85rem;">
                                        {{ $sCand->registration_number }}
                                    </td>
                                    <td class="text-center font-monospace fw-bold text-dark">
                                        {{ number_format($sCand->placement_test_score, 0) }}
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $sCand->target_group_display }}</div>
                                        <span class="text-muted" style="font-size: 0.74rem;">Catatan: {{ Str::limit($sCand->placement_test_notes ?? '—', 35) }}</span>
                                    </td>
                                    <td class="text-center text-muted" style="font-size: 0.82rem;">
                                        {{ $sCand->assessed_at ? $sCand->assessed_at->format('d/m/Y H:i') : ($sCand->updated_at ? $sCand->updated_at->format('d/m/Y H:i') : '—') }}
                                    </td>
                                    <td class="text-center">
                                        @if($sCand->status === 'ditempatkan' || $sCand->placement)
                                            <span class="badge px-3 py-1.5 rounded-pill fw-semibold d-inline-flex align-items-center gap-1.5" style="background-color: #dcfce7; color: #15803d; border: 1px solid #86efac; font-size: 0.78rem;">
                                                <i class="bi bi-check-circle-fill"></i> Diterima di Kelas
                                            </span>
                                        @else
                                            <span class="badge px-3 py-1.5 fw-semibold rounded-pill d-inline-flex align-items-center gap-1.5" style="background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a; font-size: 0.78rem;">
                                                <i class="bi bi-clock"></i> Waiting List
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        Belum ada riwayat keputusan tes penempatan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- Modal Jadwalkan Tes Penempatan OLEH OWNER                 -->
    <!-- ======================================================== -->
    <div class="modal fade" id="scheduleTestModal" tabindex="-1" aria-labelledby="scheduleTestModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
            <div class="modal-content border-0 shadow" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header text-white py-3" style="background-color: #0d6e43;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-calendar-event fs-5"></i>
                        <h6 class="modal-title fw-bold text-white mb-0" id="scheduleTestModalLabel">
                            Jadwalkan Tes Penempatan
                        </h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formScheduleTest" method="POST" action="">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="row g-2 small">
                                <div class="col-sm-4 text-muted">Nama Siswa :</div>
                                <div class="col-sm-8 fw-bold text-dark" id="modalScheduleStudentName">—</div>

                                <div class="col-sm-4 text-muted">No. Registrasi :</div>
                                <div class="col-sm-8 fw-semibold text-dark font-monospace" id="modalScheduleStudentReg">—</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="inputScheduleDate" class="form-label small fw-semibold text-dark mb-1">
                                Tanggal & Waktu Tes : <span class="text-danger">*</span>
                            </label>
                            <input type="datetime-local" name="placement_test_date" id="inputScheduleDate" class="form-control form-control-sm py-2 rounded-3" required style="border-color: #cbd5e1; font-size: 0.88rem;">
                            <div class="form-text text-muted" style="font-size: 0.75rem;">Jadwal akan muncul secara realtime pada Dashboard Siswa.</div>
                        </div>

                        <div class="mb-3">
                            <label for="inputScheduleInfo" class="form-label small fw-semibold text-dark mb-1">
                                Informasi Pelaksanaan Tes :
                            </label>
                            <textarea name="placement_test_info" id="inputScheduleInfo" rows="3" class="form-control form-control-sm rounded-3" placeholder="Contoh: Gedung IEC Lt. 2 Ruang B, harap membawa tanda pengenal & alat tulis..." style="border-color: #cbd5e1; font-size: 0.85rem;"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2.5 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary px-3 py-1.5 fw-medium" data-bs-dismiss="modal" style="border-radius: 8px; font-size: 0.85rem;">
                            Batal
                        </button>
                        <button type="submit" class="btn text-white px-4 py-1.5 fw-semibold" style="background-color: #0d6e43; border-radius: 8px; font-size: 0.85rem;">
                            Simpan Jadwal Tes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- Modal Input Hasil Tes Penempatan (Sesuai Gambar Mockup)  -->
    <!-- ======================================================== -->
    <div class="modal fade" id="inputTestScoreModal" tabindex="-1" aria-labelledby="inputTestScoreModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header text-white py-3" style="background-color: #0d6e43;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-pencil-square fs-5"></i>
                        <h6 class="modal-title fw-bold text-white mb-0" id="inputTestScoreModalLabel">
                            Input Hasil Tes Penempatan
                        </h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST" id="formAssessTest">
                    @csrf
                    <div class="modal-body p-4">
                        <!-- Read-only Info Siswa Sesuai Mockup -->
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="row g-2 small">
                                <div class="col-sm-4 text-muted">Nama Siswa :</div>
                                <div class="col-sm-8 fw-bold text-dark" id="modalStudentName">—</div>

                                <div class="col-sm-4 text-muted">No. Registrasi :</div>
                                <div class="col-sm-8 fw-semibold text-dark font-monospace" id="modalStudentReg">—</div>

                                <div class="col-sm-4 text-muted">Riwayat Kursus :</div>
                                <div class="col-sm-8">
                                    <span class="badge px-2 py-0.5 rounded-pill" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 0.74rem;">
                                        Pernah Kursus
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Skor Tes -->
                        <div class="mb-3">
                            <label for="inputScore" class="form-label small fw-semibold text-dark mb-1">
                                Skor Tes : <span class="text-danger">*</span>
                            </label>
                            <input type="number" step="0.01" min="0" max="100" name="placement_test_score" id="inputScore" class="form-control form-control-sm py-2 rounded-3" placeholder="Contoh: 85" required style="border-color: #cbd5e1; font-size: 0.88rem;">
                        </div>

                        <!-- Jenis Kelas (Children, Elementary, Intermediate, Conversation) -->
                        <div class="mb-3">
                            <label for="selectCourse" class="form-label small fw-semibold text-dark mb-1">
                                Jenis Kelas : <span class="text-danger">*</span>
                            </label>
                            <select id="selectCourse" class="form-select form-select-sm py-2 rounded-3" style="border-color: #cbd5e1; font-size: 0.88rem;" required>
                                <option value="">-- Pilih Jenis Kelas --</option>
                                @foreach($courses as $crs)
                                    <option value="{{ $crs->id }}">{{ $crs->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Level (Level 1, Level 2) -->
                        <div class="mb-3">
                            <label for="selectLevel" class="form-label small fw-semibold text-dark mb-1">
                                Level : <span class="text-danger">*</span>
                            </label>
                            <select name="target_level_id" id="selectLevel" class="form-select form-select-sm py-2 rounded-3" style="border-color: #cbd5e1; font-size: 0.88rem;" required>
                                <option value="">-- Pilih Jenis Kelas Terlebih Dahulu --</option>
                                @foreach($levels as $lvl)
                                    <option value="{{ $lvl->id }}" data-course-id="{{ $lvl->course_id }}">
                                        {{ $lvl->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Kelompok Jadwal -->
                        <div class="mb-3">
                            <label for="selectSchedule" class="form-label small fw-semibold text-dark mb-1">
                                Kelompok Jadwal : <span class="text-danger">*</span>
                            </label>
                            <select name="preferred_schedule_id" id="selectSchedule" class="form-select form-select-sm py-2 rounded-3" style="border-color: #cbd5e1; font-size: 0.88rem;" required>
                                <option value="">-- Pilih Kelompok Jadwal --</option>
                                @foreach($scheduleSlots as $slot)
                                    <option value="{{ $slot->id }}">
                                        {{ $slot->label }} ({{ $slot->days }} {{ $slot->time }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Catatan (Opsional) -->
                        <div class="mb-3">
                            <label for="inputNotes" class="form-label small fw-semibold text-dark mb-1">
                                Catatan (Opsional) :
                            </label>
                            <textarea name="placement_test_notes" id="inputNotes" rows="2" class="form-control form-control-sm rounded-3" placeholder="Tambahkan catatan hasil observasi tes..." style="border-color: #cbd5e1; font-size: 0.85rem;"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2.5 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary px-3 py-1.5 fw-medium" data-bs-dismiss="modal" style="border-radius: 8px; font-size: 0.85rem;">
                            Batal
                        </button>
                        <button type="submit" class="btn text-white px-4 py-1.5 fw-semibold" style="background-color: #0d6e43; border-radius: 8px; font-size: 0.85rem;">
                            Simpan Keputusan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- Modal Sukses Keputusan Tersimpan (Sesuai Mockup Hijau)    -->
    <!-- ======================================================== -->
    @if(session('success'))
        <div class="modal fade" id="successSavedModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content border-0 shadow-lg text-center p-4" style="border-radius: 16px;">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; border-radius: 50%; background-color: #dcfce7; color: #16a34a; font-size: 2rem;">
                        <i class="bi bi-check-lg"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Keputusan Berhasil Disimpan</h5>
                    <p class="text-secondary small mb-4" style="line-height: 1.5; font-size: 0.85rem;">
                        Siswa telah dimasukkan ke Waiting List (Pernah Kursus) dan menunggu penempatan oleh Admin.
                    </p>
                    <button type="button" class="btn text-white fw-bold px-4 py-2 w-100" data-bs-dismiss="modal" style="background-color: #0d6e43; border-radius: 10px;">
                        OK
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modals Rincian Keputusan Owner -->
    @foreach($finishedTestCandidates as $cand)
        <div class="modal fade" id="detailOwnerDecisionModal{{ $cand->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px; overflow: hidden;">
                    <div class="modal-header text-white py-3" style="background-color: #0d6e43;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-clipboard-check fs-5"></i>
                            <h6 class="modal-title fw-bold text-white mb-0">Rincian Keputusan Owner</h6>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="row g-2 small">
                                <div class="col-sm-5 text-muted">Nama Calon Siswa:</div>
                                <div class="col-sm-7 fw-bold text-dark">{{ $cand->name }}</div>

                                <div class="col-sm-5 text-muted">No. Registrasi:</div>
                                <div class="col-sm-7 fw-semibold text-dark font-monospace">{{ $cand->registration_number }}</div>

                                <div class="col-sm-5 text-muted">Skor Tes Penempatan:</div>
                                <div class="col-sm-7 fw-bold text-success fs-6 font-monospace">{{ number_format($cand->placement_test_score, 0) }} Poin</div>

                                <div class="col-sm-5 text-muted">Penetapan Level:</div>
                                <div class="col-sm-7 fw-bold text-dark">{{ $cand->targetLevel?->name ?? '—' }}</div>

                                <div class="col-sm-5 text-muted">Penetapan Jadwal:</div>
                                <div class="col-sm-7 fw-semibold text-dark">{{ $cand->preferredSchedule?->label ?? '—' }}</div>

                                <div class="col-sm-5 text-muted">Dinilai oleh Owner:</div>
                                <div class="col-sm-7 text-secondary">{{ $cand->assessedByOwner?->name ?? 'Owner IEC' }}</div>

                                <div class="col-sm-5 text-muted">Waktu Penilaian:</div>
                                <div class="col-sm-7 text-secondary">{{ $cand->assessed_at ? $cand->assessed_at->format('d/m/Y H:i') : ($cand->updated_at ? $cand->updated_at->format('d/m/Y H:i') : '—') }}</div>
                            </div>
                        </div>

                        @if($cand->placement_test_notes)
                            <div class="p-3 rounded-3 border bg-white mb-0">
                                <span class="text-muted small d-block mb-1 fw-semibold">Catatan Owner:</span>
                                <div class="small text-dark">{{ $cand->placement_test_notes }}</div>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer bg-light border-top py-2.5">
                        <button type="button" class="btn btn-secondary px-4 py-1.5" data-bs-dismiss="modal" style="border-radius: 8px;">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <!-- JavaScript Handlers -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Tab Switch Styles
            const waitingTab = document.getElementById('waiting-test-tab');
            const finishedTab = document.getElementById('finished-test-tab');
            const savedTab = document.getElementById('saved-decision-tab');

            const waitingBadge = document.getElementById('waiting-test-badge');
            const finishedBadge = document.getElementById('finished-test-badge');
            const savedBadge = document.getElementById('saved-decision-badge');

            function applyOwnerTabStyle(activeId) {
                [waitingTab, finishedTab, savedTab].forEach(tab => {
                    if (!tab) return;
                    if (tab.id === activeId) {
                        tab.style.setProperty('border-bottom', '3px solid #0d6e43', 'important');
                        tab.style.color = '#0d6e43';
                        tab.classList.add('fw-bold');
                        tab.classList.remove('text-secondary');
                    } else {
                        tab.style.setProperty('border-bottom', '3px solid transparent', 'important');
                        tab.style.color = '#64748b';
                        tab.classList.remove('fw-bold');
                        tab.classList.add('text-secondary');
                    }
                });

                if (waitingBadge && finishedBadge && savedBadge) {
                    if (activeId === 'waiting-test-tab') {
                        waitingBadge.style.backgroundColor = '#0d6e43';
                        waitingBadge.style.color = '#fff';
                        waitingBadge.classList.remove('border', 'text-secondary', 'bg-light');

                        finishedBadge.style.backgroundColor = '#f1f5f9';
                        finishedBadge.style.color = '#64748b';
                        finishedBadge.classList.add('border');

                        savedBadge.style.backgroundColor = '#f1f5f9';
                        savedBadge.style.color = '#64748b';
                        savedBadge.classList.add('border');
                    } else if (activeId === 'finished-test-tab') {
                        finishedBadge.style.backgroundColor = '#0d6e43';
                        finishedBadge.style.color = '#fff';
                        finishedBadge.classList.remove('border', 'text-secondary', 'bg-light');

                        waitingBadge.style.backgroundColor = '#f1f5f9';
                        waitingBadge.style.color = '#64748b';
                        waitingBadge.classList.add('border');

                        savedBadge.style.backgroundColor = '#f1f5f9';
                        savedBadge.style.color = '#64748b';
                        savedBadge.classList.add('border');
                    } else {
                        savedBadge.style.backgroundColor = '#0d6e43';
                        savedBadge.style.color = '#fff';
                        savedBadge.classList.remove('border', 'text-secondary', 'bg-light');

                        waitingBadge.style.backgroundColor = '#f1f5f9';
                        waitingBadge.style.color = '#64748b';
                        waitingBadge.classList.add('border');

                        finishedBadge.style.backgroundColor = '#f1f5f9';
                        finishedBadge.style.color = '#64748b';
                        finishedBadge.classList.add('border');
                    }
                }
            }

            if (waitingTab) waitingTab.addEventListener('shown.bs.tab', () => applyOwnerTabStyle('waiting-test-tab'));
            if (finishedTab) finishedTab.addEventListener('shown.bs.tab', () => applyOwnerTabStyle('finished-test-tab'));
            if (savedTab) savedTab.addEventListener('shown.bs.tab', () => applyOwnerTabStyle('saved-decision-tab'));

            // Modal Jadwalkan Tes Setup
            const scheduleModal = document.getElementById('scheduleTestModal');
            if (scheduleModal) {
                scheduleModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    if (!button) return;

                    const candName = button.getAttribute('data-candidate-name');
                    const candReg = button.getAttribute('data-candidate-reg');
                    const actionUrl = button.getAttribute('data-action-url');
                    const testDate = button.getAttribute('data-test-date');
                    const testInfo = button.getAttribute('data-test-info');

                    document.getElementById('modalScheduleStudentName').textContent = candName;
                    document.getElementById('modalScheduleStudentReg').textContent = candReg;
                    document.getElementById('inputScheduleDate').value = testDate || '';
                    document.getElementById('inputScheduleInfo').value = testInfo || '';
                    document.getElementById('formScheduleTest').setAttribute('action', actionUrl);
                });
            }

            // Modal Input Hasil Tes Setup
            const inputModal = document.getElementById('inputTestScoreModal');
            if (inputModal) {
                inputModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    if (!button) return;

                    const candName = button.getAttribute('data-candidate-name');
                    const candReg = button.getAttribute('data-candidate-reg');
                    const actionUrl = button.getAttribute('data-action-url');

                    document.getElementById('modalStudentName').textContent = candName;
                    document.getElementById('modalStudentReg').textContent = candReg;
                    document.getElementById('formAssessTest').setAttribute('action', actionUrl);
                });
            }

            // Cascading Select: Jenis Kelas -> Level
            const selectCourse = document.getElementById('selectCourse');
            const selectLevel = document.getElementById('selectLevel');
            if (selectCourse && selectLevel) {
                const allLevelOptions = Array.from(selectLevel.querySelectorAll('option[data-course-id]'));
                selectCourse.addEventListener('change', function () {
                    const courseId = this.value;
                    selectLevel.innerHTML = '<option value="">-- Pilih Level --</option>';
                    allLevelOptions.forEach(opt => {
                        if (!courseId || opt.getAttribute('data-course-id') === courseId) {
                            selectLevel.appendChild(opt.cloneNode(true));
                        }
                    });
                });
            }

            // Tampilkan popup sukses jika ada session
            const successModalEl = document.getElementById('successSavedModal');
            if (successModalEl) {
                const successModal = new bootstrap.Modal(successModalEl);
                successModal.show();
            }
        });
    </script>
@endsection
