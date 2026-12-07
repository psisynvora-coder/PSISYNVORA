@extends('layouts.public')

@section('title', 'Buat Kata Sandi Baru — International English Course')

@section('content')
<div class="container py-3 py-lg-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="iec-card p-4 p-sm-5" style="border-top: 4px solid #0f6b3a;">
                <div class="text-center mb-4">
                    <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" style="width: 52px; height: 52px; object-fit: contain;" class="mb-2">
                    <h1 class="fw-bold mb-1" style="font-size: 1.45rem; color: #15294b;">Buat Kata Sandi Baru</h1>
                    <p class="text-iec-muted mb-0" style="font-size: 0.86rem;">
                        Masukkan kata sandi baru minimal 8 karakter untuk mengamankan akun IEC Anda.
                    </p>
                </div>

                @include('partials.flash-alerts')

                <form action="{{ route('account.recovery.reset.submit', ['token' => $token]) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="password" class="form-label iec-label">Kata Sandi Baru <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" class="form-control iec-input @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required autocomplete="new-password">
                            <button type="button" class="btn iec-pw-toggle js-toggle-password" data-target="password" aria-label="Tampilkan kata sandi">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label iec-label">Konfirmasi Kata Sandi Baru <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control iec-input" placeholder="Ulangi kata sandi baru" required autocomplete="new-password">
                            <button type="button" class="btn iec-pw-toggle js-toggle-password" data-target="password_confirmation" aria-label="Tampilkan konfirmasi kata sandi">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-iec w-100 py-2 fw-semibold mb-3">
                        Simpan Kata Sandi Baru
                    </button>

                    <div class="text-center">
                        <a href="{{ route('iec.login') }}" class="text-iec fw-semibold text-decoration-none" style="font-size: 0.86rem;">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke halaman Login
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
