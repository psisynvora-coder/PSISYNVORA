@extends('layouts.dashboard')

@section('title', 'Status Pendaftaran - IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner mb-4">
        <h2 class="fw-bold mb-1">Status Pendaftaran</h2>
        <p class="mb-0 text-white-50">Pantau perkembangan status tes penempatan, keputusan kelompok kelas, dan konfirmasi keikutsertaan.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-4 p-3 mb-4 d-flex align-items-center gap-3">
            <i class="bi bi-check-circle-fill text-success fs-3"></i>
            <div>
                <strong class="d-block text-success">Berhasil!</strong>
                <span class="small">{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info border-0 shadow-sm rounded-4 p-3 mb-4 d-flex align-items-center gap-3">
            <i class="bi bi-info-circle-fill text-info fs-3"></i>
            <div>
                <span class="small">{{ session('info') }}</span>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-4 p-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
        </div>
    @endif

    <div class="row g-4">
        <!-- Kolom Kiri: Informasi Calon Siswa & Progres -->
        <div class="col-lg-7">
            <div class="dash-box mb-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <span class="badge bg-light text-secondary border px-2 py-1 small mb-2">No. Registrasi: {{ $candidate?->registration_number ?? 'REG-—' }}</span>
                        <h4 class="fw-bold text-dark mb-1">{{ $candidate?->name ?? auth()->user()->name }}</h4>
                        <div class="text-secondary small">
                            Jenjang: <strong>{{ $candidate?->education_level ?? '—' }}</strong> &bull;
                            Riwayat: <strong>{{ $candidate?->has_course_experience ? 'Pernah Kursus (Jalur Tes Penempatan)' : 'Siswa Baru (Jalur SAW)' }}</strong>
                        </div>
                    </div>
                    <div>
                        @if(!$candidate?->has_course_experience)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                                <i class="bi bi-check-circle me-1"></i> Jalur Siswa Baru
                            </span>
                        @elseif($candidate?->placement_test_status === 'selesai')
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                                <i class="bi bi-check-circle-fill me-1"></i> Tes Selesai &bull; Keputusan Tersedia
                            </span>
                        @elseif($candidate?->placement_test_date)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                                <i class="bi bi-calendar-event me-1"></i> Tes Dijadwalkan
                            </span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
                                <i class="bi bi-hourglass-split me-1"></i> Menunggu Tes Penempatan
                            </span>
                        @endif
                    </div>
                </div>

                <hr class="my-3 text-muted">

                <!-- FASE 1: BELUM ADA JADWAL TES -->
                @if($candidate?->has_course_experience && $candidate?->placement_test_status === 'menunggu_tes' && !$candidate?->placement_test_date)
                    <div class="p-4 rounded-4" style="background-color: #fffbeb; border: 1px solid #fde68a;">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-warning bg-white shadow-xs flex-shrink-0" style="width: 44px; height: 44px; border: 1px solid #fde68a;">
                                <i class="bi bi-hourglass-split fs-4"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-1">Status: Menunggu Tes Penempatan</h6>
                                <p class="text-secondary small mb-2" style="line-height: 1.5;">
                                    Pendaftaran Anda telah tercatat. Karena Anda pernah mengikuti kursus bahasa Inggris sebelumnya, Anda harus menunggu penetapan tanggal dan waktu tes penempatan oleh <strong>Owner</strong>.
                                </p>
                                <div class="text-muted small" style="font-size: 0.8rem;">
                                    <i class="bi bi-info-circle me-1 text-warning"></i> Jadwal pelaksanaan tes akan ditampilkan pada halaman ini dan notifikasi akun Anda begitu ditetapkan.
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- FASE 2: JADWAL TES SUDAH DITENTUKAN -->
                @elseif($candidate?->has_course_experience && $candidate?->placement_test_status === 'menunggu_tes' && $candidate?->placement_test_date)
                    <div class="p-4 rounded-4" style="background-color: #f0fdf4; border: 1px solid #86efac;">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 44px; height: 44px; background-color: var(--iec-green);">
                                <i class="bi bi-calendar-check fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold text-dark mb-1" style="color: var(--iec-green);">Jadwal Tes Penempatan Telah Ditetapkan</h6>
                                <p class="text-secondary small mb-3">
                                    Silakan mengikuti tes penempatan sesuai waktu dan informasi yang ditentukan oleh Owner berikut:
                                </p>
                                <div class="bg-white p-3 rounded-3 border">
                                    <div class="row g-2 small">
                                        <div class="col-sm-4 text-muted">Tanggal & Waktu Tes</div>
                                        <div class="col-sm-8 fw-bold text-dark">
                                            {{ \Carbon\Carbon::parse($candidate->placement_test_date)->translatedFormat('l, d F Y - H:i') }} WIB
                                        </div>
                                        <div class="col-sm-4 text-muted">Keterangan / Lokasi</div>
                                        <div class="col-sm-8 text-secondary">
                                            {{ $candidate->placement_test_info ?? 'Gedung International English Course (IEC) / Ditentukan Penguji' }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-muted small mt-2" style="font-size: 0.78rem;">
                                    <i class="bi bi-shield-check text-success me-1"></i> Setelah tes selesai diikuti, hasil nilai dan penetapan kelompok kelas akan dicatat langsung oleh Owner.
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- FASE 3: HASIL TES SUDAH DICATAT & KEPUTUSAN TERSEDIA -->
                @elseif($candidate?->has_course_experience && $candidate?->placement_test_status === 'selesai')
                    <div class="p-4 rounded-4" style="background-color: #f0fdf4; border: 1px solid #86efac;">
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 44px; height: 44px; background-color: var(--iec-green);">
                                <i class="bi bi-award-fill fs-4"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1" style="color: var(--iec-green);">Keputusan Hasil Tes Penempatan Owner</h6>
                                <p class="text-secondary small mb-0">
                                    Owner telah menyelesaikan evaluasi tes penempatan Anda dengan rincian keputusan resmi berikut:
                                </p>
                            </div>
                        </div>

                        <div class="bg-white p-3 rounded-3 border mb-3">
                            <div class="row g-3 small">
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Nilai Tes</div>
                                    <div class="fs-5 fw-bold text-success">{{ number_format($candidate->placement_test_score, 0) }} Poin</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Jenis Kelas</div>
                                    <div class="fw-bold text-dark">{{ $candidate->targetLevel?->course?->name ?? 'IEC Program' }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Level Tujuan</div>
                                    <div class="fw-bold text-dark">{{ $candidate->targetLevel?->name ?? 'Level' }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Jadwal Ditentukan</div>
                                    <div class="fw-bold text-dark">{{ $candidate->preferredSchedule?->label ?? 'Jadwal Reguler' }}</div>
                                </div>
                                @if($candidate->placement_test_notes)
                                    <div class="col-12 pt-2 border-top">
                                        <div class="text-muted">Catatan Evaluasi Owner:</div>
                                        <div class="text-secondary fst-italic">"{{ $candidate->placement_test_notes }}"</div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Status Konfirmasi Siswa -->
                        @if($candidate->confirmation_status === 'bersedia')
                            <div class="p-3 bg-white rounded-3 border d-flex align-items-start gap-2">
                                <i class="bi bi-check-circle-fill text-success fs-5 lh-1 mt-0.5"></i>
                                <div>
                                    <strong class="text-success d-block small">Konfirmasi Keikutsertaan Berhasil Diterima</strong>
                                    <span class="text-secondary small" style="font-size: 0.82rem;">
                                        Anda telah mengonfirmasi kesediaan pada {{ $candidate->confirmed_at ? \Carbon\Carbon::parse($candidate->confirmed_at)->translatedFormat('d F Y - H:i') . ' WIB' : 'hari ini' }}.
                                        Data Anda saat ini berada dalam antrean penempatan oleh Admin sesuai kapasitas kelompok.
                                    </span>
                                </div>
                            </div>
                        @else
                            <div class="p-3 bg-white rounded-3 border mb-3">
                                <div class="d-flex align-items-start gap-2">
                                    <i class="bi bi-exclamation-circle text-warning fs-5 lh-1 mt-0.5"></i>
                                    <div>
                                        <strong class="text-dark small d-block">Konfirmasi Diperlukan Sebelum Penempatan</strong>
                                        <span class="text-secondary small" style="font-size: 0.82rem;">
                                            Siswa tidak dapat mengubah sendiri jenis kelas, level, atau jadwal yang telah ditentukan Owner. Mohon periksa keputusan di atas dan lakukan konfirmasi keikutsertaan Anda.
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <form action="{{ route('siswa.registration-status.confirm') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-iec-primary w-100 py-2.5 fw-semibold shadow-xs">
                                    <i class="bi bi-check2-circle me-1"></i> Konfirmasi Keikutsertaan
                                </button>
                            </form>
                        @endif
                    </div>
                @else
                    <!-- JALUR SISWA BARU -->
                    <div class="p-4 rounded-4" style="background-color: #f0fdf4; border: 1px solid #86efac;">
                        <h6 class="fw-bold text-success mb-2"><i class="bi bi-info-circle me-1"></i> Jalur Siswa Baru (SAW)</h6>
                        <p class="text-secondary small mb-0">
                            Sebagai calon siswa baru yang belum pernah kursus, kelompok kelas Anda telah ditentukan otomatis ke <strong>{{ $candidate?->targetLevel?->name ?? 'Elementary Level 1' }}</strong> dan diproses prioritas antreannya melalui metode SAW.
                        </p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Kolom Kanan: Rincian Aturan Penempatan -->
        <div class="col-lg-5">
            <div class="dash-box mb-4">
                <h5 class="fw-bold mb-3" style="color: var(--iec-green);">
                    <i class="bi bi-shield-check me-1"></i> Aturan Alur Penempatan
                </h5>
                <ul class="list-unstyled mb-0 d-flex flex-column gap-3 text-secondary small">
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-check2 text-success fs-5 lh-1"></i>
                        <span><strong>Penetapan Resmi Owner:</strong> Siswa yang pernah kursus diwajibkan mengikuti tes penempatan. Jenis kelas, level, dan jadwal sepenuhnya ditentukan oleh Owner berdasarkan hasil tes.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-check2 text-success fs-5 lh-1"></i>
                        <span><strong>Konfirmasi Keikutsertaan:</strong> Siswa hanya dapat mengonfirmasi setelah keputusan Owner tersedia, dan tidak dapat mengubah pilihan kelompok kelas secara mandiri.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-check2 text-success fs-5 lh-1"></i>
                        <span><strong>Syarat Penempatan Admin:</strong> Admin hanya dapat menempatkan siswa ke dalam kelas jika siswa telah mengonfirmasi keikutsertaan dan kelompok memiliki sisa slot.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-check2 text-success fs-5 lh-1"></i>
                        <span><strong>Batas Kapasitas:</strong> Kapasitas maksimal per kelompok kelas adalah 13 siswa. Jika kapasitas penuh, siswa tetap menunggu slot pada kelompok yang telah ditentukan Owner.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-check2 text-success fs-5 lh-1"></i>
                        <span><strong>Tanpa SAW & Tanpa FIFO:</strong> Jalur hasil tes penempatan diproses berdasarkan keputusan evaluasi Owner dan ketersediaan kapasitas kelas.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
@endsection
