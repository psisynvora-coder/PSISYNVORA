@extends('layouts.dashboard')

@section('title', 'Bantuan Akun Siswa - Admin IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner" style="background: #0f6848;">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center">
                <span class="me-3 fs-2" style="display: inline-flex; align-items: center; justify-content: center;">
                    <i class="bi bi-shield-fill text-warning" style="color: #f59e0b !important;"></i>
                </span>
                <div>
                    <h2 class="fw-bold mb-1 text-white">Bantuan Akun Siswa</h2>
                    <p class="mb-0 text-white-50">
                        Cari akun siswa untuk melihat informasi username dan melakukan reset password jika siswa lupa kata sandi.
                    </p>
                </div>
            </div>
            <div>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-light btn-sm px-3 py-2 text-nowrap" style="border-radius: 6px; border-color: rgba(255,255,255,0.7);">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Search Box -->
    <div class="dash-box mb-4">
        <form method="GET" action="{{ route('admin.student-accounts.index') }}" class="row g-2 align-items-center">
            <div class="col-md-9 col-lg-10">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted ps-3">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" 
                           name="search" 
                           value="{{ request('search') }}" 
                           class="form-control border-start-0 py-2 ps-2" 
                           placeholder="Cari berdasarkan nama siswa, nomor WhatsApp, atau username..." 
                           style="border-radius: 0 8px 8px 0;">
                </div>
            </div>
            <div class="col-md-3 col-lg-2">
                <button type="submit" class="btn text-white w-100 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2" style="background-color: #0f6848; border-radius: 8px;">
                    <i class="bi bi-search"></i> Cari Akun
                </button>
            </div>
        </form>
    </div>

    <!-- Panduan Lupa Password -->
    <div class="p-3 rounded-3 mb-4" style="background-color: #eaf7ef; border: 1px solid #ccebdc;">
        <div class="d-flex flex-wrap align-items-center gap-2 text-dark" style="font-size: 0.85rem;">
            <div class="d-inline-flex align-items-center me-2 fw-bold text-success">
                <i class="bi bi-info-circle-fill fs-5 me-2"></i>
                <span class="text-dark">Panduan Lupa Password:</span>
            </div>
            <div class="d-inline-flex align-items-center me-3">
                <span class="badge rounded-circle fw-bold me-1.5" style="background-color: #d1fae5; color: #065f46; width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem;">1</span>
                <span>Cari akun siswa.</span>
            </div>
            <div class="d-inline-flex align-items-center me-3">
                <span class="badge rounded-circle fw-bold me-1.5" style="background-color: #d1fae5; color: #065f46; width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem;">2</span>
                <span>Klik Reset Password.</span>
            </div>
            <div class="d-inline-flex align-items-center me-3">
                <span class="badge rounded-circle fw-bold me-1.5" style="background-color: #d1fae5; color: #065f46; width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem;">3</span>
                <span>Konfirmasi tindakan.</span>
            </div>
            <div class="d-inline-flex align-items-center">
                <span class="badge rounded-circle fw-bold me-1.5" style="background-color: #d1fae5; color: #065f46; width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem;">4</span>
                <span>Berikan password sementara kepada siswa.</span>
            </div>
        </div>
    </div>

    <!-- Table Daftar Akun Siswa -->
    <div class="dash-box mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0" style="color: #0f6848;">
                Daftar Akun Siswa (Total: {{ $totalStudents }})
            </h5>
            <span class="badge rounded-pill bg-light text-secondary border px-3 py-2 fw-medium" style="font-size: 0.8rem;">
                Password Default Pendaftaran: <strong class="text-dark">password123</strong>
            </span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0" style="border-collapse: separate; border-spacing: 0;">
                <thead style="background-color: #f8fafc; color: #334155; font-size: 0.84rem; border-bottom: 1px solid #e2e8f0;">
                    <tr>
                        <th class="py-3 ps-3" style="width: 50px; font-weight: 700;">No.</th>
                        <th class="py-3" style="font-weight: 700;">Nama Siswa</th>
                        <th class="py-3" style="font-weight: 700;">WhatsApp</th>
                        <th class="py-3" style="font-weight: 700;">Username (USN)</th>
                        <th class="py-3 text-center" style="font-weight: 700;">Status Password</th>
                        <th class="py-3 text-center" style="font-weight: 700;">Status Akun</th>
                        <th class="py-3 text-center" style="font-weight: 700;">Aksi</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.88rem;">
                    @forelse($students as $index => $st)
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <!-- No. -->
                            <td class="py-3 ps-3 fw-bold text-dark">
                                {{ ($students->currentPage() - 1) * $students->perPage() + $loop->iteration }}
                            </td>

                            <!-- Nama Siswa & Level -->
                            <td class="py-3">
                                <div class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $st->name }}</div>
                                <div class="text-muted" style="font-size: 0.76rem;">
                                    {{ $st->registration_number }} &bull; {{ $st->targetLevel?->name ?? 'Elementary Level 1' }}
                                </div>
                            </td>

                            <!-- WhatsApp -->
                            <td class="py-3">
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $st->whatsapp) }}" target="_blank" class="text-decoration-none fw-semibold" style="color: #0f6848;">
                                    <i class="bi bi-whatsapp text-success me-1"></i> {{ $st->whatsapp }}
                                </a>
                            </td>

                            <!-- Username (USN) -->
                            <td class="py-3">
                                <div class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded bg-light border" style="font-size: 0.85rem;">
                                    <span class="fw-semibold text-dark">{{ $st->user?->username ?? '—' }}</span>
                                    <button type="button" class="btn btn-sm btn-link p-0 text-muted ms-1" title="Salin Username" onclick="navigator.clipboard.writeText('{{ $st->user?->username }}'); alert('Username {{ $st->user?->username }} berhasil disalin!');">
                                        <i class="bi bi-copy"></i>
                                    </button>
                                </div>
                            </td>

                            <!-- Status Password -->
                            <td class="py-3 text-center">
                                <span class="badge rounded-pill fw-semibold px-3 py-2" style="background-color: #d1fae5; color: #065f46; font-size: 0.78rem;">
                                    <i class="bi bi-lock-fill me-1"></i> Tersimpan Aman
                                </span>
                            </td>

                            <!-- Status Akun -->
                            <td class="py-3 text-center">
                                <span class="badge rounded-pill fw-semibold px-3 py-2" style="background-color: #d1fae5; color: #065f46; font-size: 0.78rem;">
                                    <i class="bi bi-check-circle-fill me-1"></i> Aktif
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="py-3 text-center">
                                <div class="d-inline-flex gap-1.5 align-items-center">
                                    <!-- Tombol Detail Akun -->
                                    <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1 px-2.5 py-1 fw-medium" style="border-radius: 6px; font-size: 0.8rem;" data-bs-toggle="modal" data-bs-target="#accountDetailModal{{ $st->id }}">
                                        <i class="bi bi-eye"></i> Detail
                                    </button>

                                    <!-- Tombol Salin USN -->
                                    <button type="button" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1 px-2.5 py-1 fw-medium" style="border-radius: 6px; font-size: 0.8rem; border-color: #198754; color: #157347;" onclick="navigator.clipboard.writeText('{{ $st->user?->username }}'); alert('Username {{ $st->user?->username }} berhasil disalin!');">
                                        <i class="bi bi-copy"></i> Salin USN
                                    </button>

                                    <!-- Tombol Reset Password -->
                                    <button type="button" class="btn btn-sm btn-outline-warning d-inline-flex align-items-center gap-1 px-2.5 py-1 fw-medium" style="border-radius: 6px; font-size: 0.8rem; border-color: #f59e0b; color: #d97706;" data-bs-toggle="modal" data-bs-target="#resetModal{{ $st->id }}">
                                        <i class="bi bi-arrow-counterclockwise"></i> Reset Password
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Tidak ada data akun siswa yang cocok dengan pencarian Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination & Footer -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-3 pt-2">
            <div class="small text-muted mb-2 mb-md-0">
                Menampilkan {{ $students->firstItem() ?? 0 }} – {{ $students->lastItem() ?? 0 }} dari {{ $totalStudents }} data
            </div>
            <div>
                {{ $students->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <!-- Modals Reset Password -->
    @foreach($students as $st)
        <div class="modal fade" id="resetModal{{ $st->id }}" tabindex="-1" aria-labelledby="resetModalLabel{{ $st->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <form action="{{ route('admin.student-accounts.reset-password', $st->id) }}" method="POST">
                        @csrf
                        <div class="modal-header border-bottom pb-3">
                            <h5 class="modal-title fw-bold text-dark" id="resetModalLabel{{ $st->id }}">
                                <i class="bi bi-key-fill text-warning me-2"></i> Reset Password Siswa
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="p-3 rounded-3 bg-light border mb-3">
                                <div class="fw-bold text-dark">{{ $st->name }}</div>
                                <div class="small text-muted">{{ $st->registration_number }} &bull; WhatsApp: {{ $st->whatsapp }}</div>
                                <div class="small text-secondary mt-1">Username: <strong>{{ $st->user?->username }}</strong></div>
                            </div>

                            <div class="mb-3">
                                <label for="new_password_{{ $st->id }}" class="form-label small fw-semibold text-dark">Password Baru (Opsional):</label>
                                <input type="text" name="new_password" id="new_password_{{ $st->id }}" class="form-control" placeholder="Biarkan kosong untuk kembali ke 'password123'">
                                <div class="form-text text-muted small">Jika dikosongkan, password akan otomatis diatur ulang ke default <code>password123</code>.</div>
                            </div>
                        </div>
                        <div class="modal-footer border-top pt-2">
                            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-warning btn-sm px-3 fw-bold">
                                <i class="bi bi-check2-circle me-1"></i> Simpan &amp; Perbarui Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Standar Detail Akun Siswa -->
        <div class="modal fade" id="accountDetailModal{{ $st->id }}" tabindex="-1" aria-labelledby="accountDetailLabel{{ $st->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                    <div class="modal-header py-3 px-4 text-white" style="background-color: var(--iec-green);">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock-fill fs-5"></i>
                            <div>
                                <h6 class="modal-title fw-bold text-white mb-0" id="accountDetailLabel{{ $st->id }}">
                                    Detail Akun Siswa — {{ $st->name }}
                                </h6>
                                <span class="font-monospace small text-white-50" style="font-size: 0.78rem;">{{ $st->registration_number }}</span>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 text-start">
                        <!-- 1. Identitas Siswa -->
                        <div class="mb-3">
                            <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                <i class="bi bi-person-fill text-success"></i> Identitas &amp; Kontak
                            </h6>
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="row g-2.5 small">
                                    <div class="col-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">Nama Siswa:</span>
                                        <strong class="text-dark">{{ $st->name }}</strong>
                                    </div>
                                    <div class="col-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">Nomor Registrasi:</span>
                                        <strong class="font-monospace text-dark">{{ $st->registration_number }}</strong>
                                    </div>
                                    <div class="col-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">WhatsApp:</span>
                                        <span class="text-dark fw-semibold">{{ $st->whatsapp }}</span>
                                    </div>
                                    <div class="col-6">
                                        <span class="text-muted d-block" style="font-size: 0.76rem;">Jenjang Pendidikan:</span>
                                        <strong class="text-dark">{{ $st->education_level ?? '-' }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Kredensial Akun -->
                        <div class="mb-3">
                            <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.88rem;">
                                <i class="bi bi-key-fill text-success"></i> Kredensial Login
                            </h6>
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="mb-2.5">
                                    <label class="form-label small text-muted mb-1" style="font-size: 0.76rem;">Username Siswa:</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control fw-bold font-monospace bg-white" value="{{ $st->user?->username ?? '—' }}" readonly>
                                        <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText('{{ $st->user?->username }}'); alert('Username disalin!');">
                                            <i class="bi bi-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label small text-muted mb-1" style="font-size: 0.76rem;">Password Saat Ini:</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control fw-bold font-monospace bg-white" value="{{ $st->user?->plain_password ?? 'password123' }}" readonly>
                                        <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText('{{ $st->user?->plain_password ?? 'password123' }}'); alert('Password disalin!');">
                                            <i class="bi bi-copy"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tombol Salin Format Pesan Lengkap -->
                        <div class="d-grid mb-2">
                            <button type="button" class="btn btn-outline-success btn-sm py-2" onclick="
                                const text = `Halo {{ $st->name }},\nBerikut adalah kredensial akun International English Course (IEC) Anda:\n\nUsername: {{ $st->user?->username }}\nPassword: {{ $st->user?->plain_password ?? 'password123' }}\n\nSilakan masuk melalui link: {{ route('login') }}`;
                                navigator.clipboard.writeText(text);
                                alert('Format pesan akun lengkap berhasil disalin ke clipboard!');
                            ">
                                <i class="bi bi-whatsapp me-1"></i> Salin Format Pesan WhatsApp untuk Siswa
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between">
                        <button type="button" class="btn btn-secondary btn-sm px-4 rounded-3" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-warning btn-sm px-3 rounded-3 fw-bold" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#resetModal{{ $st->id }}">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Atur Password Baru
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
