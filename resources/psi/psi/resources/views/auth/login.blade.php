@extends('layouts.app')

@section('title', 'Login - International English Course (IEC)')

@section('content')
<div class="container py-5 my-auto">
    <div class="row g-5 align-items-center justify-content-center">
        <!-- Left Side -->
        <div class="col-lg-5">
            <h1 class="display-6 fw-extrabold text-dark mb-3" style="font-weight: 800;">
                Selamat datang<br>kembali di IEC.
            </h1>
            <p class="text-secondary mb-4" style="font-size: 1.05rem;">
                Masuk untuk mengakses informasi dan fitur sesuai peran Anda.
            </p>

            <div class="p-4 rounded-4" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
                <h6 class="fw-bold mb-3" style="color: var(--iec-green);">
                    <i class="bi bi-key-fill me-1"></i> Satu akses, sesuai peran
                </h6>
                <div class="d-flex flex-column gap-2 small text-secondary">
                    <div><strong>Siswa:</strong> status pendaftaran dan antrean.</div>
                    <div><strong>Admin:</strong> data, kelas, SAW, dan penempatan.</div>
                    <div><strong>Owner:</strong> monitoring, evaluasi, dan laporan.</div>
                </div>
            </div>
        </div>

        <!-- Right Side Card -->
        <div class="col-lg-5 col-md-8">
            <div class="iec-card p-4 p-md-5">
                <div class="mb-4">
                    <h3 class="fw-bold text-dark mb-1">Login</h3>
                    <p class="text-muted small mb-0">Masuk ke akun IEC Anda.</p>
                </div>

                @if(session('success'))
                    <div class="alert alert-success py-2 px-3 mb-3 rounded-3 small">
                        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger py-2 px-3 mb-3 rounded-3 small">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST">
                    @csrf

                    <!-- Peran Pengguna -->
                    <div class="mb-3">
                        <label for="role" class="form-label fw-semibold small text-dark">Peran pengguna <span class="text-danger">*</span></label>
                        <select class="form-select py-2 @error('role') is-invalid @enderror" id="role" name="role" required>
                            <option value="siswa" {{ old('role', 'siswa') === 'siswa' ? 'selected' : '' }}>Siswa</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="owner" {{ old('role') === 'owner' ? 'selected' : '' }}>Owner</option>
                        </select>
                        @error('role')
                            <div class="invalid-feedback small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Nama Pengguna -->
                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold small text-dark">Nama pengguna <span class="text-danger">*</span></label>
                        <input type="text" class="form-control py-2 @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan nama pengguna" required autofocus>
                        @error('username')
                            <div class="invalid-feedback small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Kata Sandi -->
                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold small text-dark">Kata sandi <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control py-2 @error('password') is-invalid @enderror" id="password" name="password" placeholder="Masukkan kata sandi" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <div class="invalid-feedback small d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Ingat Saya & Lupa Akun -->
                    <div class="mb-4 d-flex justify-content-between align-items-center">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label small text-secondary" for="remember">
                                Ingat saya
                            </label>
                        </div>
                        <a href="javascript:void(0)" class="small text-muted text-decoration-none" data-bs-toggle="modal" data-bs-target="#forgotAccountModal">
                            Lupa username / password?
                        </a>
                    </div>

                    <!-- Tombol Masuk -->
                    <button type="submit" class="btn btn-iec-primary w-100 py-2 fs-6 mb-3">
                        Masuk
                    </button>

                    <!-- Link Daftar -->
                    <div class="text-center small text-muted">
                        Belum terdaftar? <a href="{{ route('register') }}" class="text-success fw-bold text-decoration-none">Daftar calon siswa baru</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Bantuan Lupa Username / Password Siswa -->
<div class="modal fade" id="forgotAccountModal" tabindex="-1" aria-labelledby="forgotAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom pb-3">
                <h5 class="modal-title fw-bold text-dark" id="forgotAccountModalLabel">
                    <i class="bi bi-question-circle-fill text-warning me-2"></i> Lupa Username atau Password?
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-secondary">
                <p class="mb-3">
                    Bagi calon siswa yang <strong>lupa Username (USN)</strong> atau <strong>Password</strong> akun IEC, Anda dapat meminta bantuan Admin IEC untuk mendapatkan kembali kredensial akun Anda.
                </p>
                <div class="p-3 rounded-3 bg-light border mb-3">
                    <h6 class="fw-bold text-dark mb-1"><i class="bi bi-shield-check text-success me-1"></i> Bantuan Pemulihan oleh Admin</h6>
                    <p class="small text-muted mb-0">
                        Admin dapat melihat kembali username Anda dan memberikan atau mengatur ulang (*reset*) password akun Anda.
                    </p>
                </div>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-geo-alt-fill text-success"></i>
                        <span>Kantor IEC: Jln. H. Agussalim No. 150, Kota Parepare</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-clock-fill text-success"></i>
                        <span>Jam Buka: 14.30 – 20.30 WITA</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-whatsapp text-success"></i>
                        <span>Nomor Kontak Admin: <strong>+62 822-9325-9049</strong></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top pt-2">
                <button type="button" class="btn btn-secondary px-4 py-2" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.getElementById('togglePassword')?.addEventListener('click', function() {
        const pass = document.getElementById('password');
        const icon = this.querySelector('i');
        if (pass.type === 'password') {
            pass.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            pass.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    });
</script>
@endpush
@endsection

