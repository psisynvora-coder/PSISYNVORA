@extends('layouts.dashboard')

@section('title', 'Dashboard Admin - IEC')

@push('styles')
<style>
    .action-card {
        background-color: var(--iec-green-subtle);
        border: 1px solid #ccebdc;
        border-radius: 10px;
        padding: 1rem 1.25rem;
        transition: all 0.2s ease-in-out;
        text-decoration: none;
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
    }
    .action-card:hover {
        background-color: #dcf2e5;
        border-color: var(--iec-green);
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(10, 107, 71, 0.12);
    }
    .action-card:active {
        transform: translateY(0);
    }
</style>
@endpush

@section('content')
    <!-- Banner -->
    <div class="dash-banner">
        <h2 class="fw-bold mb-1">Dashboard Admin</h2>
        <p class="mb-0 text-white-50">Kelola calon siswa baru, waiting list, kelompok kelas, dan proses SAW.</p>
    </div>

    <!-- 4 Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.candidate-students.index') }}" class="text-decoration-none">
                <div class="dash-stat-card">
                    <div class="dash-stat-label">Calon Siswa Baru</div>
                    <div class="dash-stat-value text-dark">{{ $totalCandidates }}</div>
                    <div class="dash-stat-desc">Data pendaftar baru &rarr;</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.waiting-lists.index') }}" class="text-decoration-none">
                <div class="dash-stat-card">
                    <div class="dash-stat-label">Waiting List</div>
                    <div class="dash-stat-value text-dark">{{ $totalWaiting }}</div>
                    <div class="dash-stat-desc">Calon siswa menunggu &rarr;</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.class-groups.index') }}" class="text-decoration-none">
                <div class="dash-stat-card">
                    <div class="dash-stat-label">Jumlah Kelas</div>
                    <div class="dash-stat-value text-dark">{{ $totalGroups }}</div>
                    <div class="dash-stat-desc">Total kelompok kelas tersedia &rarr;</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dash-stat-card">
                <div class="dash-stat-label">Kapasitas Maks.</div>
                <div class="dash-stat-value text-dark">13</div>
                <div class="dash-stat-desc">Siswa per kelompok kelas</div>
            </div>
        </div>
    </div>

    <!-- Waiting List Calon Siswa Baru Table -->
    <div class="dash-box" id="waiting-list">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0" style="color: var(--iec-green);">Waiting List Calon Siswa Baru</h5>
            <a href="{{ route('admin.waiting-lists.index') }}" class="btn btn-sm btn-outline-success">
                Lihat Semua Antrean <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light text-secondary small">
                    <tr>
                        <th>Nama calon siswa</th>
                        <th>Kelompok tujuan</th>
                        <th>Jadwal pilihan</th>
                        <th class="text-center">Urutan daftar</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($waitingListTop as $wl)
                        <tr>
                            <td class="fw-semibold text-dark">{{ $wl->candidateStudent?->name }}</td>
                            <td>{{ $wl->level?->name }}</td>
                            <td>{{ $wl->scheduleSlot?->label }}</td>
                            <td class="text-center fw-bold">{{ $wl->queue_number }}</td>
                            <td>
                                <span class="badge bg-success-subtle text-success fw-bold text-capitalize">
                                    {{ $wl->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada antrean waiting list.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tempat Pengecekan Akun Siswa (Bantuan Lupa Password / Username) -->
    <div class="dash-box mb-4" id="cek-akun-siswa" style="border: 2px solid #bbf7d0;">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1" style="color: var(--iec-green);">
                    <i class="bi bi-shield-lock-fill text-warning me-1.5"></i> Cek Akun Siswa (Lupa Username / Password)
                </h5>
                <p class="text-muted small mb-0">Tempat bagi Admin untuk mengecek username dan password siswa secara langsung jika siswa lupa akses login.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.student-accounts.index') }}" class="btn btn-sm btn-iec-primary">
                    <i class="bi bi-search me-1"></i> Buka Pencarian Akun Lengkap <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <!-- Quick Search Bar di Dashboard -->
        <form method="GET" action="{{ route('admin.student-accounts.index') }}" class="mb-3">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0 py-2 small" placeholder="Cari nama siswa, nomor WhatsApp, atau username yang lupa password...">
                <button type="submit" class="btn btn-warning px-4 fw-bold">
                    <i class="bi bi-key-fill me-1"></i> Cek Akun
                </button>
            </div>
        </form>

        <!-- Tabel Akun Siswa Terkini -->
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light text-secondary small">
                    <tr>
                        <th>Nama Siswa</th>
                        <th>WhatsApp</th>
                        <th>Username (USN)</th>
                        <th>Password Saat Ini</th>
                        <th class="text-end">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($studentAccounts as $st)
                        <tr>
                            <td class="fw-semibold text-dark">
                                {{ $st->name }}
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $st->registration_number }} &bull; {{ $st->targetLevel?->name ?? 'Belum ditentukan' }}</div>
                            </td>
                            <td>
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $st->whatsapp) }}" target="_blank" class="text-decoration-none text-success fw-semibold">
                                    <i class="bi bi-whatsapp me-1"></i> {{ $st->whatsapp }}
                                </a>
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-1.5 p-1 px-2.5 rounded-2 bg-light border">
                                    <code class="fw-bold text-dark">{{ $st->user?->username ?? '—' }}</code>
                                    <button type="button" class="btn btn-sm btn-link p-0 text-secondary" title="Salin Username" onclick="navigator.clipboard.writeText('{{ $st->user?->username }}'); alert('Username {{ $st->user?->username }} disalin!');">
                                        <i class="bi bi-clipboard"></i>
                                    </button>
                                </div>
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-1.5 p-1 px-2.5 rounded-2 bg-light border">
                                    <code class="fw-bold text-success">{{ $st->user?->plain_password ?? 'password123' }}</code>
                                    <button type="button" class="btn btn-sm btn-link p-0 text-secondary" title="Salin Password" onclick="navigator.clipboard.writeText('{{ $st->user?->plain_password ?? 'password123' }}'); alert('Password disalin!');">
                                        <i class="bi bi-clipboard"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-success py-1 px-2.5" onclick="
                                    const msg = `Halo {{ $st->name }},\nBerikut adalah username dan password akun International English Course (IEC) Anda:\n\nUsername: {{ $st->user?->username }}\nPassword: {{ $st->user?->plain_password ?? 'password123' }}\n\nSilakan masuk melalui link: {{ route('login') }}`;
                                    navigator.clipboard.writeText(msg);
                                    alert('Format akun untuk {{ $st->name }} berhasil disalin ke clipboard!');
                                ">
                                    <i class="bi bi-clipboard-check me-1"></i> Salin Info
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-3 text-muted">Belum ada akun siswa terdata.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bottom Row: Data Kelompok Kelas & Aksi Pengelolaan -->
    <div class="row g-4">
        <!-- Data Kelompok Kelas -->
        <div class="col-lg-6" id="data-kelas">
            <div class="dash-box h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: var(--iec-green);">Data Kelompok Kelas</h5>
                    <a href="{{ route('admin.class-groups.index') }}" class="btn btn-sm btn-outline-success">
                        Kelola Kelas <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Kelompok</th>
                                <th class="text-center">Jumlah Siswa</th>
                                <th class="text-center">Sisa slot</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($groups as $grp)
                                <tr>
                                    <td class="fw-semibold">{{ $grp->name }}</td>
                                    <td class="text-center">{{ $grp->enrolled_count }}</td>
                                    <td class="text-center fw-bold text-success">{{ $grp->remaining_slots }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Aksi Pengelolaan (Clickable) -->
        <div class="col-lg-6">
            <div class="dash-box h-100">
                <h5 class="fw-bold mb-3" style="color: var(--iec-green);">Aksi Pengelolaan</h5>
                <p class="text-muted small mb-3">Pilih aksi di bawah ini untuk mengelola proses seleksi dan data kelas:</p>
                <div class="d-flex flex-column gap-3">
                    <!-- 1. Proses SAW -->
                    <a href="{{ route('admin.saw.index') }}" class="action-card">
                        <div>
                            <strong class="d-block text-dark small fs-6 mb-1">
                                <i class="bi bi-calculator-fill text-success me-1.5"></i> Proses SAW
                            </strong>
                            <span class="text-muted small">Pilih kelompok kelas tujuan dan hitung normalisasi nilai prioritas antrean.</span>
                        </div>
                        <div class="ps-3 flex-shrink-0">
                            <span class="badge bg-success rounded-pill px-3 py-2 small fw-semibold">
                                Buka <i class="bi bi-arrow-right ms-1"></i>
                            </span>
                        </div>
                    </a>

                    <!-- 2. Penempatan Siswa -->
                    <a href="{{ route('admin.placements.index') }}" class="action-card">
                        <div>
                            <strong class="d-block text-dark small fs-6 mb-1">
                                <i class="bi bi-person-check-fill text-success me-1.5"></i> Penempatan Siswa
                            </strong>
                            <span class="text-muted small">Tempatkan calon siswa ke kelas berdasarkan hasil ranking SAW & batas kuota.</span>
                        </div>
                        <div class="ps-3 flex-shrink-0">
                            <span class="badge bg-success rounded-pill px-3 py-2 small fw-semibold">
                                Buka <i class="bi bi-arrow-right ms-1"></i>
                            </span>
                        </div>
                    </a>

                    <!-- 3. Kelola Data Kelas -->
                    <a href="{{ route('admin.class-groups.index') }}" class="action-card">
                        <div>
                            <strong class="d-block text-dark small fs-6 mb-1">
                                <i class="bi bi-building-fill text-success me-1.5"></i> Kelola Data Kelas
                            </strong>
                            <span class="text-muted small">Atur kelompok jadwal, kuota batas 5–13 siswa, dan status ujian/periode.</span>
                        </div>
                        <div class="ps-3 flex-shrink-0">
                            <span class="badge bg-success rounded-pill px-3 py-2 small fw-semibold">
                                Buka <i class="bi bi-arrow-right ms-1"></i>
                            </span>
                        </div>
                    </a>

                    <!-- 4. Cek Akun & Lupa Password Siswa -->
                    <a href="{{ route('admin.student-accounts.index') }}" class="action-card" style="border-color: #fde68a; background-color: #fefce8;">
                        <div>
                            <strong class="d-block text-dark small fs-6 mb-1">
                                <i class="bi bi-key-fill text-warning me-1.5"></i> Cek Akun &amp; Password Siswa
                            </strong>
                            <span class="text-muted small">Cek username dan password saat siswa lupa akses login, atau reset kata sandi.</span>
                        </div>
                        <div class="ps-3 flex-shrink-0">
                            <span class="badge bg-warning text-dark rounded-pill px-3 py-2 small fw-semibold">
                                Cek Akun <i class="bi bi-arrow-right ms-1"></i>
                            </span>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
