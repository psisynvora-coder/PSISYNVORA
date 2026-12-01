@extends('layouts.public')

@section('title', 'Buat Akun Siswa — International English Course')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="iec-card p-4 p-lg-5">
                <div class="text-center mb-4">
                    <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" class="iec-logo-img mb-2" style="width: 68px; height: 68px;">
                    <div class="text-iec fw-bold" style="font-size: 0.9rem;">International English Course</div>
                    <h2 class="fw-bold mt-2 mb-1" style="font-size: 1.4rem;">Buat Akun Siswa</h2>
                    <p class="text-iec-muted mb-0" style="font-size: 0.84rem;">
                        Buat akun untuk memantau status waiting list dan posisi antrean Anda.
                    </p>
                </div>

                @include('partials.flash-alerts')

                <form action="{{ route('buat-akun.submit') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="username" class="form-label iec-label">Username <span class="text-danger">*</span></label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}" class="form-control iec-input @error('username') is-invalid @enderror" placeholder="Masukkan username" required>
                        <div class="form-text">Gunakan huruf dan angka tanpa spasi untuk masuk ke akun Anda.</div>
                        @error('username')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label iec-label">Alamat Email <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email', session('registered_siswa_email')) }}" class="form-control iec-input @error('email') is-invalid @enderror" placeholder="contoh@email.com" required autocomplete="email">
                        <div class="form-text">Wajib diisi dengan email aktif &amp; unik. Digunakan untuk verifikasi serta pemulihan username atau password.</div>
                        @error('email')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label iec-label">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" class="form-control iec-input @error('password') is-invalid @enderror" placeholder="Masukkan password" required>
                            <button type="button" class="btn iec-pw-toggle js-toggle-password" data-target="password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="form-text">Minimal 6 karakter yang mudah Anda ingat.</div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label iec-label">Konfirmasi Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control iec-input" placeholder="Ulangi password" required>
                            <button type="button" class="btn iec-pw-toggle js-toggle-password" data-target="password_confirmation" aria-label="Tampilkan konfirmasi kata sandi" title="Tampilkan konfirmasi kata sandi">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="form-text">Ketik ulang kata sandi yang sama persis.</div>
                    </div>

                    <button type="submit" class="btn btn-iec w-100 py-2 mb-3">Buat Akun</button>

                    <div class="text-center" style="font-size: 0.85rem;">
                        <span class="text-iec-muted">Sudah punya akun?</span>
                        <a href="{{ route('iec.login') }}" class="text-iec fw-bold text-decoration-none ms-1">Login di sini</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
