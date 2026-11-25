@extends('layouts.dashboard')

@section('title', 'Data Calon Siswa - Admin IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner">
        <h2 class="fw-bold mb-1">Data Calon Siswa</h2>
        <p class="mb-0 text-white-50">Kelola pendaftaran dan data calon siswa baru IEC.</p>
    </div>

    <!-- Filter & Search Bar -->
    <div class="dash-box mb-4">
        <form method="GET" action="{{ route('admin.candidate-students.index') }}" class="row g-2.5 align-items-center">
            <div class="col-md-8 col-lg-8">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted ps-3">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" 
                           name="search" 
                           value="{{ request('search') }}" 
                           class="form-control border-start-0 py-2 ps-2" 
                           placeholder="Cari nama lengkap, nomor registrasi, atau nomor WhatsApp..."
                           style="border-radius: 0 8px 8px 0;">
                </div>
            </div>
            <div class="col-md-4 col-lg-4">
                <div class="d-flex align-items-center gap-2">
                    <select name="status" class="form-select py-2 fw-medium" onchange="this.form.submit()" style="border-radius: 8px;">
                        <option value="all">Semua status</option>
                        <option value="menunggu" {{ request('status') === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                        <option value="menunggu_tes" {{ request('status') === 'menunggu_tes' ? 'selected' : '' }}>Menunggu Tes</option>
                        <option value="diproses_saw" {{ request('status') === 'diproses_saw' ? 'selected' : '' }}>Diproses SAW</option>
                        <option value="ditempatkan" {{ request('status') === 'ditempatkan' ? 'selected' : '' }}>Ditempatkan</option>
                        <option value="dikonfirmasi" {{ request('status') === 'dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi</option>
                    </select>
                    @if(request()->filled('search') || (request()->filled('status') && request('status') !== 'all'))
                        <a href="{{ route('admin.candidate-students.index') }}" class="btn btn-light border text-secondary py-2 px-3 flex-shrink-0" title="Reset Pencarian & Filter" style="border-radius: 8px;">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- 3 Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Total Pendaftar</div>
                <div class="dash-stat-value text-dark">{{ $totalCandidates }}</div>
                <div class="dash-stat-desc">Calon siswa terdata</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Waiting List</div>
                <div class="dash-stat-value text-dark">{{ $totalWaiting }}</div>
                <div class="dash-stat-desc">Dalam daftar tunggu</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Kelompok Kelas</div>
                <div class="dash-stat-value text-dark">{{ $totalGroups }}</div>
                <div class="dash-stat-desc">Kelompok operasional</div>
            </div>
        </div>
    </div>

    <!-- Table Daftar Calon Siswa -->
    <div class="dash-box mb-4">
        <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Daftar calon siswa</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Nama</th>
                        <th>Pendidikan</th>
                        <th>Pengalaman</th>
                        <th>Kelompok tujuan</th>
                        <th>Jadwal Pilihan</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($candidates as $cand)
                        <tr>
                            <td class="fw-semibold text-dark">
                                {{ $cand->name }}
                                <div class="text-muted" style="font-size: 0.74rem;">{{ $cand->registration_number }} &bull; WA: {{ $cand->whatsapp }}</div>
                            </td>
                            <td>{{ $cand->education_level }}</td>
                            <td>
                                @if($cand->has_course_experience)
                                    @if($cand->placement_test_status === 'menunggu_tes')
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pernah kursus (Menunggu Tes Owner)</span>
                                    @elseif($cand->placement_test_status === 'selesai')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Pernah kursus (Tes Selesai: {{ $cand->placement_test_score ?? '-' }})</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pernah kursus</span>
                                    @endif
                                @else
                                    <span class="badge bg-light text-secondary border">Belum pernah</span>
                                @endif
                            </td>
                            <td>{{ $cand->targetLevel?->name ?? 'Belum ditentukan' }}</td>
                            <td>{{ $cand->preferredSchedule?->label ?? '—' }}</td>
                            <td class="text-center">
                                @if($cand->status === 'menunggu_tes')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                        Menunggu Tes
                                    </span>
                                @elseif($cand->status === 'ditempatkan')
                                    <span class="badge bg-success text-white">
                                        Ditempatkan
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle text-capitalize">
                                        {{ str_replace('_', ' ', $cand->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 me-1" data-bs-toggle="modal" data-bs-target="#accountModal{{ $cand->id }}" title="Lihat / Berikan USN & Password">
                                    <i class="bi bi-key-fill me-1"></i> Akun Login
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success py-1 px-2.5" data-bs-toggle="modal" data-bs-target="#candidateDetailModal{{ $cand->id }}">
                                    <i class="bi bi-eye me-1"></i> Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Tidak ada data calon siswa yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @foreach($candidates as $cand)
            <!-- Modal Berikan Kembali USN & Password Siswa -->
            <div class="modal fade" id="accountModal{{ $cand->id }}" tabindex="-1" aria-labelledby="accountModalLabel{{ $cand->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content rounded-4 border-0 shadow">
                        <div class="modal-header border-bottom pb-3">
                            <h5 class="modal-title fw-bold text-dark" id="accountModalLabel{{ $cand->id }}">
                                <i class="bi bi-shield-lock-fill text-success me-2"></i> Akun Login Siswa
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="p-3 rounded-3 bg-light border mb-3">
                                <div class="fw-bold text-dark fs-6">{{ $cand->name }}</div>
                                <div class="small text-muted">{{ $cand->registration_number }} &bull; WhatsApp: <strong>{{ $cand->whatsapp }}</strong></div>
                                <div class="small text-success mt-1"><i class="bi bi-info-circle-fill me-1"></i> Berikan informasi username dan password ini jika siswa lupa akses akunnya.</div>
                            </div>

                            <!-- Username -->
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary mb-1">Username Siswa:</label>
                                <div class="input-group">
                                    <input type="text" class="form-control fw-bold bg-white" id="usn_{{ $cand->id }}" value="{{ $cand->user?->username ?? '—' }}" readonly>
                                    <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText('{{ $cand->user?->username }}'); alert('Username {{ $cand->user?->username }} berhasil disalin!');">
                                        <i class="bi bi-clipboard me-1"></i> Salin
                                    </button>
                                </div>
                            </div>

                            <!-- Password Saat Ini -->
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary mb-1">Password Siswa (Saat Ini):</label>
                                <div class="input-group">
                                    <input type="text" class="form-control fw-bold bg-white font-monospace" id="pass_{{ $cand->id }}" value="{{ $cand->user?->plain_password ?? 'password123' }}" readonly>
                                    <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText('{{ $cand->user?->plain_password ?? 'password123' }}'); alert('Password berhasil disalin!');">
                                        <i class="bi bi-clipboard me-1"></i> Salin
                                    </button>
                                </div>
                                <div class="form-text text-muted" style="font-size: 0.76rem;">Default akun siswa: <code>password123</code></div>
                            </div>

                            <!-- Tombol Salin Format Lengkap -->
                            <div class="d-grid gap-2 mb-3">
                                <button type="button" class="btn btn-outline-success btn-sm py-2" onclick="
                                    const text = `Halo {{ $cand->name }},\nBerikut adalah username dan password akun International English Course (IEC) Anda:\n\nUsername: {{ $cand->user?->username }}\nPassword: {{ $cand->user?->plain_password ?? 'password123' }}\n\nSilakan masuk melalui link: {{ route('login') }}`;
                                    navigator.clipboard.writeText(text);
                                    alert('Format pesan akun lengkap berhasil disalin ke clipboard!');
                                ">
                                    <i class="bi bi-clipboard-check me-1"></i> Salin Format Pesan Lengkap (Untuk Siswa)
                                </button>
                            </div>

                            <!-- Reset Password Form -->
                            <div class="border-top pt-3 mt-3">
                                <a class="text-decoration-none small fw-semibold text-warning d-inline-flex align-items-center gap-1 mb-2" data-bs-toggle="collapse" href="#collapseReset{{ $cand->id }}" role="button" aria-expanded="false" aria-controls="collapseReset{{ $cand->id }}">
                                    <i class="bi bi-key"></i> Atur ulang kata sandi baru (Reset Password) <i class="bi bi-chevron-down small"></i>
                                </a>
                                <div class="collapse" id="collapseReset{{ $cand->id }}">
                                    <form action="{{ route('admin.candidate-students.reset-password', $cand->id) }}" method="POST" class="p-3 bg-light rounded-3 border">
                                        @csrf
                                        <label class="form-label small fw-semibold text-dark mb-1">Password baru (opsional):</label>
                                        <div class="mb-2">
                                            <input type="text" name="new_password" class="form-control form-control-sm" placeholder="Kosongkan untuk mereset ke 'password123'">
                                        </div>
                                        <button type="submit" class="btn btn-warning btn-sm w-100 fw-bold">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Simpan Password Baru
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-top pt-2">
                            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Standar Detail Calon Siswa (Sesuai Standar UI/UX SYNVORA) -->
            <div class="modal fade" id="candidateDetailModal{{ $cand->id }}" tabindex="-1" aria-labelledby="candidateDetailLabel{{ $cand->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                        <div class="modal-header py-3 px-4 text-white" style="background-color: var(--iec-green);">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-person-badge fs-5"></i>
                                <div>
                                    <h6 class="modal-title fw-bold text-white mb-0" id="candidateDetailLabel{{ $cand->id }}">
                                        Detail Calon Siswa — {{ $cand->name }}
                                    </h6>
                                    <span class="font-monospace small text-white-50" style="font-size: 0.78rem;">{{ $cand->registration_number }}</span>
                                </div>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4 text-start">
                            <!-- 1. Identitas & Informasi Utama -->
                            <div class="mb-3">
                                <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                    <i class="bi bi-person-fill text-success"></i> Identitas Calon Siswa
                                </h6>
                                <div class="p-3 rounded-3 bg-light border">
                                    <div class="row g-2.5 small">
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Nama Lengkap:</span>
                                            <strong class="text-dark">{{ $cand->name }}</strong>
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Nomor Registrasi:</span>
                                            <strong class="font-monospace text-dark">{{ $cand->registration_number }}</strong>
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Nomor WhatsApp:</span>
                                            <span class="text-dark fw-semibold"><i class="bi bi-whatsapp text-success me-1"></i> {{ $cand->whatsapp }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Jenjang Pendidikan:</span>
                                            <strong class="text-dark">{{ $cand->education_level }}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Informasi Pendaftaran & Pilihan -->
                            <div class="mb-3">
                                <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                    <i class="bi bi-card-checklist text-success"></i> Informasi Pendaftaran
                                </h6>
                                <div class="p-3 rounded-3 bg-light border">
                                    <div class="row g-2.5 small">
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Riwayat Kursus:</span>
                                            @if($cand->has_course_experience)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                    Pernah Kursus
                                                </span>
                                            @else
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                    Belum Pernah Kursus
                                                </span>
                                            @endif
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Kelompok Tujuan:</span>
                                            <strong class="text-dark">{{ $cand->targetLevel?->name ?? 'Belum ditentukan' }}</strong>
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Jadwal Pilihan:</span>
                                            <strong class="text-dark">{{ $cand->preferredSchedule?->label ?? 'Fleksibel' }}</strong>
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Tanggal Pendaftaran:</span>
                                            <span class="text-secondary">{{ $cand->registered_at ? $cand->registered_at->format('d/m/Y H:i') : ($cand->created_at ? $cand->created_at->format('d/m/Y H:i') : '—') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Status Proses & Antrean -->
                            <div class="mb-3">
                                <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                    <i class="bi bi-clock-history text-success"></i> Status Proses &amp; Antrean
                                </h6>
                                <div class="p-3 rounded-3 bg-light border">
                                    <div class="row g-2.5 small">
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Status Pendaftaran:</span>
                                            @if($cand->status === 'menunggu_tes')
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle fw-bold">Menunggu Tes Owner</span>
                                            @elseif($cand->status === 'ditempatkan')
                                                <span class="badge bg-success text-white fw-bold">Diterima di Kelas</span>
                                            @elseif($cand->status === 'diproses_saw')
                                                <span class="badge bg-info-subtle text-info border border-info-subtle fw-bold">Diproses SAW</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fw-bold text-capitalize">{{ str_replace('_', ' ', $cand->status) }}</span>
                                            @endif
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Status Waiting List:</span>
                                            @if($cand->waitingList)
                                                <span class="badge bg-light text-dark border">
                                                    Terdaftar (Urutan #{{ $cand->waitingList->queue_number }}) &bull; Status: {{ $cand->waitingList->status }}
                                                </span>
                                            @else
                                                <span class="text-muted">Belum Masuk Waiting List (Menunggu Tes Owner)</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Hasil Tes Owner / Hasil SAW / Status Penempatan -->
                            <div>
                                <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                    <i class="bi bi-award text-success"></i> Hasil Penilaian &amp; Penempatan
                                </h6>
                                <div class="p-3 rounded-3 bg-light border">
                                    <div class="row g-2.5 small">
                                        <!-- Hasil Tes Owner & Jadwal -->
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Tes Penempatan (Owner):</span>
                                            @if($cand->has_course_experience)
                                                @if($cand->placement_test_status === 'selesai' && $cand->placement_test_score !== null)
                                                    <strong class="text-success">{{ (int) $cand->placement_test_score }} Poin</strong>
                                                    <div class="text-muted" style="font-size: 0.72rem;">Penilai: {{ $cand->assessedByOwner?->name ?? 'Owner IEC' }}</div>
                                                    @if($cand->placement_test_notes)
                                                        <div class="text-muted fst-italic mt-0.5" style="font-size: 0.72rem;">"{{ $cand->placement_test_notes }}"</div>
                                                    @endif
                                                    <div class="mt-1">
                                                        <span class="text-muted small" style="font-size: 0.72rem;">Konfirmasi Siswa: </span>
                                                        @if($cand->confirmation_status === 'bersedia')
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle small">Bersedia</span>
                                                        @else
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle small">Menunggu</span>
                                                        @endif
                                                    </div>
                                                @elseif($cand->placement_test_date)
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                        Jadwal: {{ \Carbon\Carbon::parse($cand->placement_test_date)->translatedFormat('d/m/Y H:i') }}
                                                    </span>
                                                    @if($cand->placement_test_info)
                                                        <div class="text-muted small mt-0.5" style="font-size: 0.72rem;">{{ $cand->placement_test_info }}</div>
                                                    @endif
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Menunggu Jadwal Tes</span>
                                                @endif
                                            @else
                                                <span class="text-muted">Tidak Perlu Tes (Siswa Baru)</span>
                                            @endif
                                        </div>

                                        <!-- Hasil SAW -->
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Hasil Perhitungan SAW:</span>
                                            @php $latestScore = $cand->sawScores->first(); @endphp
                                            @if($latestScore)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">
                                                    Rank #{{ $latestScore->rank }} (Skor: {{ number_format($latestScore->final_score, 4, ',', '.') }})
                                                </span>
                                            @else
                                                <span class="text-muted">Belum ada riwayat SAW</span>
                                            @endif
                                        </div>

                                        <!-- Status Penempatan -->
                                        <div class="col-12 border-top pt-2 mt-2">
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">Status Penempatan Kelas:</span>
                                            @if($cand->placement)
                                                <div class="d-flex align-items-center gap-2 mt-1">
                                                    <span class="badge bg-success text-white px-2.5 py-1">
                                                        <i class="bi bi-check-circle-fill me-1"></i> Diterima di Kelas
                                                    </span>
                                                    <strong class="text-dark">{{ $cand->placement->classGroup?->name }}</strong>
                                                    <span class="text-muted" style="font-size: 0.75rem;">
                                                        ({{ $cand->placement->placement_date ? $cand->placement->placement_date->format('d/m/Y') : '-' }})
                                                    </span>
                                                </div>
                                            @else
                                                <span class="badge bg-light text-secondary border">Belum Ditempatkan ke Kelas</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top py-2.5 px-4">
                            <button type="button" class="btn btn-secondary btn-sm px-4 rounded-3" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="mt-4">
            {{ $candidates->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection

