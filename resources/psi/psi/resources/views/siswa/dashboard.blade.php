@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa - IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner">
        <h2 class="fw-bold mb-1">Selamat datang, {{ auth()->user()->name }}!</h2>
        <p class="mb-0 text-white-50">Pantau status pendaftaran dan informasi kelas IEC Anda.</p>
    </div>

    <!-- Registration Alert if just registered -->
    @if(session('registration_success'))
        @php $reg = session('registration_success'); @endphp
        <div class="alert alert-success border-0 shadow-sm rounded-4 p-4 mb-4">
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-check-circle-fill text-success fs-2 lh-1"></i>
                <div>
                    <h5 class="fw-bold text-success mb-1">Pendaftaran Berhasil Dicatat!</h5>
                    <p class="text-secondary small mb-2">
                        Selamat, Anda telah terdaftar dalam sistem waiting list IEC dengan nomor registrasi <strong>{{ $reg['reg_number'] }}</strong> untuk kelompok <strong>{{ $reg['level'] }}</strong>.
                    </p>
                    <div class="p-3 bg-white rounded-3 border small">
                        <strong>Kredensial Akun Siswa Anda:</strong><br>
                        Username: <code>{{ $reg['username'] }}</code> | Password Default: <code>{{ $reg['default_password'] }}</code>
                        <div class="text-muted mt-1" style="font-size: 0.78rem;">Simpan informasi ini untuk login kembali di kemudian hari.</div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @php
        $levelName = $candidate?->targetLevel?->name ?? ($candidate?->status === 'menunggu_tes' ? 'Menunggu Hasil Tes' : 'Belum ditentukan');
        $prefSchedule = $candidate?->preferredSchedule?->label ?? 'Sesuai jadwal tersedia';
    @endphp

    @if($candidate?->has_course_experience)
        <div class="dash-box mb-4 p-3 p-md-4" style="background-color: #f0fdf4; border: 1px solid #86efac;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 42px; height: 42px; background-color: var(--iec-green);">
                        <i class="bi bi-file-earmark-person fs-4"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h6 class="fw-bold mb-0 text-dark">Jalur Hasil Tes Penempatan (Keputusan Owner)</h6>
                            @if($candidate->placement_test_status === 'selesai')
                                <span class="badge bg-success-subtle text-success border border-success-subtle small">Hasil Tes Tersedia</span>
                            @elseif($candidate->placement_test_date)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle small">Tes Dijadwalkan</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle small">Menunggu Jadwal Tes</span>
                            @endif
                        </div>
                        <p class="text-secondary small mb-0">
                            @if($candidate->placement_test_status === 'selesai')
                                Owner telah menilai tes penempatan Anda (Skor: {{ number_format($candidate->placement_test_score, 0) }} Poin) dan menetapkan kelompok tujuan.
                                @if($candidate->confirmation_status === 'bersedia')
                                    <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i> Konfirmasi keikutsertaan telah berhasil diterima.</span>
                                @else
                                    <span class="text-warning-emphasis fw-semibold"><i class="bi bi-exclamation-circle-fill me-1"></i> Silakan lakukan konfirmasi keikutsertaan Anda.</span>
                                @endif
                            @elseif($candidate->placement_test_date)
                                Tes penempatan dijadwalkan pada: <strong>{{ \Carbon\Carbon::parse($candidate->placement_test_date)->translatedFormat('l, d F Y - H:i') }} WIB</strong>.
                            @else
                                Pendaftaran tercatat. Anda sedang menunggu penetapan tanggal dan waktu tes penempatan oleh Owner.
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('siswa.registration-status') }}" class="btn btn-sm btn-iec-primary px-3 py-2 flex-shrink-0 text-nowrap">
                    <i class="bi bi-arrow-right-circle me-1"></i> Buka Status Pendaftaran
                </a>
            </div>
        </div>
    @endif

    <!-- 4 Metric Cards (Clickable) -->
    <div class="row g-3 mb-4">
        <!-- Status Waiting List -->
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('siswa.waiting-list') }}" class="text-decoration-none">
                <div class="dash-stat-card">
                    <div class="dash-stat-label">Status Waiting List</div>
                    <div class="dash-stat-value {{ $candidate?->status === 'menunggu_tes' ? 'text-warning' : 'text-success' }} text-capitalize">
                        {{ $candidate ? str_replace('_', ' ', $candidate->status) : 'Belum Terdaftar' }}
                    </div>
                    <div class="dash-stat-desc">Pendaftaran tercatat &rarr;</div>
                </div>
            </a>
        </div>

        <!-- Posisi Antrean -->
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('siswa.queue-position') }}" class="text-decoration-none">
                <div class="dash-stat-card">
                    <div class="dash-stat-label">Posisi Antrean</div>
                    <div class="dash-stat-value text-dark">
                        @if($totalQueue > 0)
                            {{ $queuePos }} <span class="fs-5 text-muted fw-normal">dari {{ $totalQueue }}</span>
                        @elseif($candidate?->status === 'menunggu_tes')
                            <span class="fs-6 text-warning fw-semibold">Menunggu Tes Owner</span>
                        @else
                            —
                        @endif
                    </div>
                    <div class="dash-stat-desc">Urutan daftar antrean &rarr;</div>
                </div>
            </a>
        </div>

        <!-- Kelompok Tujuan -->
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('siswa.courses') }}" class="text-decoration-none">
                <div class="dash-stat-card">
                    <div class="dash-stat-label">Kelompok Tujuan</div>
                    <div class="dash-stat-value text-dark fs-4">
                        {{ $levelName }}
                    </div>
                    <div class="dash-stat-desc">Kelompok penempatan awal &rarr;</div>
                </div>
            </a>
        </div>

        <!-- Keterangan -->
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('siswa.confirmation') }}" class="text-decoration-none">
                <div class="dash-stat-card">
                    <div class="dash-stat-label">Keterangan</div>
                    <div class="dash-stat-value fs-4">
                        @if($placement)
                            @if($placement->confirmation_status === 'bersedia')
                                <span class="text-success"><i class="bi bi-check-circle me-1"></i> Bersedia</span>
                            @elseif($placement->confirmation_status === 'tidak_bersedia')
                                <span class="text-danger"><i class="bi bi-x-circle me-1"></i> Menolak</span>
                            @else
                                <span class="text-warning"><i class="bi bi-hourglass me-1"></i> Menunggu Konfirmasi</span>
                            @endif
                        @else
                            <span class="text-muted">Belum tersedia</span>
                        @endif
                    </div>
                    <div class="dash-stat-desc">Buka keterangan &rarr;</div>
                </div>
            </a>
        </div>
    </div>

    <!-- 2 Detail Boxes -->
    <div class="row g-4 mb-4">
        <!-- Informasi Kelompok Kelas -->
        <div class="col-lg-6">
            <div class="dash-box h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: var(--iec-green);">Informasi Kelompok Kelas</h5>
                    <a href="{{ route('siswa.courses') }}" class="btn btn-sm btn-outline-success">
                        Rincian Kelas <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <h4 class="fw-bold text-dark mb-2">{{ $levelName }}</h4>
                <p class="text-secondary small mb-2">
                    <i class="bi bi-clock me-1 text-success"></i> Jadwal pilihan: <strong>{{ $prefSchedule }}</strong>
                </p>
                <p class="text-secondary small mb-3">
                    <i class="bi bi-people me-1 text-success"></i> Kapasitas kelompok: <strong>Maksimal 13 siswa</strong>
                </p>
                <p class="text-muted small mb-4">
                    Informasi penempatan akan ditampilkan setelah kelompok tujuan diverifikasi & diproses.
                </p>

                <div class="p-3 rounded-3" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
                    <span class="small fw-semibold" style="color: var(--iec-green);">
                        <i class="bi bi-info-circle-fill me-1"></i> Posisi antrean dihitung dari urutan pendaftaran pada kelompok yang dipilih.
                    </span>
                </div>
            </div>
        </div>

        <!-- Notifikasi -->
        <div class="col-lg-6">
            <div class="dash-box h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: var(--iec-green);">Notifikasi</h5>
                    <a href="{{ route('siswa.notifications') }}" class="btn btn-sm btn-outline-success">
                        Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>

                <div class="d-flex flex-column gap-3">
                    @forelse($notifications as $notif)
                        <div class="d-flex align-items-start gap-2 pb-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <span class="d-inline-block rounded-circle bg-success mt-1.5 flex-shrink-0" style="width: 10px; height: 10px;"></span>
                            <div>
                                <h6 class="fw-bold text-dark mb-1 small">{{ $notif->title }}</h6>
                                <p class="text-muted mb-0" style="font-size: 0.82rem;">{{ $notif->message }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">
                            <i class="bi bi-bell-slash fs-3 d-block mb-1"></i>
                            Belum ada notifikasi baru saat ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Tahapan Pendaftaran -->
    <div class="dash-box">
        <h5 class="fw-bold mb-4" style="color: var(--iec-green);">Tahapan Pendaftaran</h5>
        <div class="row text-center g-3">
            <div class="col-6 col-md-3">
                <div class="d-flex flex-column align-items-center">
                    <span class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center mb-2" style="width: 42px; height: 42px;">
                        <i class="bi bi-check-lg fs-5"></i>
                    </span>
                    <strong class="small text-dark">Terdaftar</strong>
                    <span class="text-muted" style="font-size: 0.75rem;">Data masuk</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="d-flex flex-column align-items-center">
                    <span class="rounded-circle {{ in_array($candidate?->status, ['menunggu', 'diproses_saw', 'ditempatkan', 'dikonfirmasi']) ? 'bg-success text-white' : 'bg-light text-secondary border' }} d-flex align-items-center justify-content-center mb-2" style="width: 42px; height: 42px;">
                        <i class="bi bi-hourglass-split fs-5"></i>
                    </span>
                    <strong class="small text-dark">Menunggu</strong>
                    <span class="text-muted" style="font-size: 0.75rem;">Antrean kelompok</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="d-flex flex-column align-items-center">
                    <span class="rounded-circle {{ in_array($candidate?->status, ['ditempatkan', 'dikonfirmasi']) ? 'bg-success text-white' : 'bg-light text-secondary border' }} d-flex align-items-center justify-content-center mb-2" style="width: 42px; height: 42px;">
                        <i class="bi bi-person-check fs-5"></i>
                    </span>
                    <strong class="small {{ in_array($candidate?->status, ['ditempatkan', 'dikonfirmasi']) ? 'text-dark' : 'text-muted' }}">Ditempatkan</strong>
                    <span class="text-muted" style="font-size: 0.75rem;">Setelah diproses Admin</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="d-flex flex-column align-items-center">
                    <span class="rounded-circle {{ $candidate?->status === 'dikonfirmasi' ? 'bg-success text-white' : 'bg-light text-secondary border' }} d-flex align-items-center justify-content-center mb-2" style="width: 42px; height: 42px;">
                        <i class="bi bi-hand-thumbs-up fs-5"></i>
                    </span>
                    <strong class="small {{ $candidate?->status === 'dikonfirmasi' ? 'text-dark' : 'text-muted' }}">Keterangan</strong>
                    <span class="text-muted" style="font-size: 0.75rem;">Bersedia / Tidak</span>
                </div>
            </div>
        </div>
        <p class="text-muted small mt-4 mb-0 text-center" style="font-size: 0.78rem;">
            Catatan: siswa hanya dapat melihat status dan posisi antreannya sendiri sesuai kebijakan privasi sistem IEC.
        </p>
    </div>
@endsection
