@extends('layouts.public')

@section('title', 'Login — International English Course')

@section('content')
<div class="container">
    <div class="row g-4 g-lg-5 align-items-center py-lg-3">
        <!-- Left Welcome -->
        <div class="col-lg-6">
            <h1 class="fw-bold mb-3" style="font-size: clamp(2rem, 4vw, 2.6rem); line-height: 1.2;">
                Selamat datang<br>kembali di IEC.
            </h1>
            <p class="text-iec-muted mb-4" style="font-size: 0.94rem; max-width: 440px; line-height: 1.6;">
                Masuk untuk mengakses informasi dan fitur sesuai peran Anda.
            </p>

            <div class="iec-card-soft" style="max-width: 460px;">
                <div class="text-iec fw-bold mb-2" style="font-size: 0.96rem;">Satu akses, sesuai peran</div>
                <div class="text-iec-secondary" style="font-size: 0.86rem; line-height: 1.75;">
                    <div>Siswa: status pendaftaran dan antrean.</div>
                    <div>Admin: data, kelas, SAW, dan penempatan.</div>
                    <div>Owner: monitoring, evaluasi, dan laporan.</div>
                </div>
            </div>
        </div>

        <!-- Right Login Form -->
        <div class="col-lg-6">
            <div class="iec-card p-4 p-lg-5">
                <h2 class="fw-bold mb-1" style="font-size: 1.55rem;">Login</h2>
                <p class="text-iec-muted mb-4" style="font-size: 0.88rem;">Masuk ke akun IEC Anda.</p>

                @include('partials.flash-alerts')

                <form action="{{ route('iec.login.submit') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="role" class="form-label iec-label">Peran pengguna <span class="text-danger">*</span></label>
                        <select id="role" name="role" class="form-select iec-select @error('role') is-invalid @enderror">
                            <option value="siswa" {{ old('role') === 'siswa' ? 'selected' : '' }}>Siswa</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="owner" {{ old('role') === 'owner' ? 'selected' : '' }}>Owner</option>
                        </select>
                        <div class="form-text">Pilih peran sesuai akun IEC Anda.</div>
                        @error('role')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label iec-label">Nama pengguna <span class="text-danger">*</span></label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}" class="form-control iec-input @error('username') is-invalid @enderror" placeholder="Masukkan nama pengguna" required>
                        <div class="form-text">Masukkan username yang digunakan saat mendaftar.</div>
                        @error('username')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label iec-label">Kata sandi <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" class="form-control iec-input @error('password') is-invalid @enderror" placeholder="Masukkan kata sandi" required>
                            <button type="button" class="btn iec-pw-toggle js-toggle-password" data-target="password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember">
                        <label class="form-check-label text-iec-muted" for="remember" style="font-size: 0.86rem;">Ingat saya</label>
                    </div>

                    <button type="submit" class="btn btn-iec w-100 py-2 mb-3">Masuk</button>

                    <div class="text-center" style="font-size: 0.85rem;">
                        <span class="text-iec-muted">Belum terdaftar?</span>
                        <a href="{{ route('pendaftaran') }}" class="text-iec fw-bold text-decoration-none ms-1">Daftar calon siswa baru</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
