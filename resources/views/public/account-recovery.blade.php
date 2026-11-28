@extends('layouts.public')

@section('title', 'Pemulihan Akun — International English Course')

@push('styles')
<style>
    .iec-recovery-stage {
        border-radius: 24px;
        background:
            radial-gradient(circle at 10% 10%, rgba(15, 107, 58, 0.09) 0%, transparent 45%),
            radial-gradient(circle at 90% 90%, rgba(21, 41, 75, 0.09) 0%, transparent 45%),
            linear-gradient(135deg, #fbf9f3 0%, #f4f8f5 55%, #eef3f8 100%);
        border: 1px solid rgba(21, 41, 75, 0.08);
        padding: clamp(1.5rem, 3vw, 2.5rem);
    }

    .iec-recovery-card {
        background: #ffffff;
        border-radius: 20px;
        border: 1px solid rgba(21, 41, 75, 0.09);
        box-shadow: 0 20px 44px rgba(21, 41, 75, 0.10);
        overflow: hidden;
    }

    .iec-recovery-accent {
        height: 5px;
        background: linear-gradient(90deg, #0f6b3a 0%, #198754 55%, #15294b 100%);
    }

    .iec-recovery-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
        background: #faf8f2;
        padding: 0.35rem;
        border-radius: 12px;
        border: 1px solid rgba(21, 41, 75, 0.08);
    }

    .iec-recovery-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.6rem 0.75rem;
        border-radius: 9px;
        font-size: 0.88rem;
        font-weight: 700;
        text-decoration: none;
        color: #475569;
        transition: all 0.15s ease;
    }

    .iec-recovery-tab.active {
        background: #0f6b3a;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(15, 107, 58, 0.22);
    }
</style>
@endpush

@section('content')
<div class="container py-2 py-lg-3">
    <div class="iec-recovery-stage">
        <div class="row justify-content-center">
            <div class="col-md-9 col-lg-7 col-xl-6">
                <div class="iec-recovery-card">
                    <div class="iec-recovery-accent" aria-hidden="true"></div>
                    <div class="p-4 p-sm-5">
                        <div class="text-center mb-4">
                            <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" style="width: 52px; height: 52px; object-fit: contain;" class="mb-2">
                            <div class="text-iec fw-bold" style="font-size: 0.82rem; letter-spacing: 0.04em; text-transform: uppercase;">
                                International English Course
                            </div>
                            <h1 class="fw-bold mt-1 mb-1" style="font-size: 1.5rem; color: #15294b;">Pemulihan Akun IEC</h1>
                            <p class="text-iec-muted mb-0" style="font-size: 0.88rem;">
                                Berlaku untuk seluruh akun <strong>Siswa</strong>, <strong>Admin</strong>, dan <strong>Owner</strong> yang memiliki email terverifikasi.
                            </p>
                        </div>

                        <div class="iec-recovery-tabs mb-4" role="tablist">
                            <a href="{{ route('account.recovery', ['tab' => 'password']) }}" class="iec-recovery-tab {{ $activeTab === 'password' ? 'active' : '' }}" role="tab" aria-selected="{{ $activeTab === 'password' ? 'true' : 'false' }}">
                                <i class="bi bi-key-fill" aria-hidden="true"></i>
                                <span>Lupa Password</span>
                            </a>
                            <a href="{{ route('account.recovery', ['tab' => 'username']) }}" class="iec-recovery-tab {{ $activeTab === 'username' ? 'active' : '' }}" role="tab" aria-selected="{{ $activeTab === 'username' ? 'true' : 'false' }}">
                                <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
                                <span>Lupa Username</span>
                            </a>
                        </div>

                        @include('partials.flash-alerts')

                        @if($activeTab === 'username')
                            <form action="{{ route('account.recovery.username') }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label for="email-username" class="form-label iec-label">Alamat Email Terdaftar <span class="text-danger">*</span></label>
                                    <input type="email" id="email-username" name="email" value="{{ old('email') }}" class="form-control iec-input @error('email') is-invalid @enderror" placeholder="Masukkan alamat email terverifikasi Anda" required autocomplete="email">
                                    <div class="form-text">Kami akan mengirimkan username akun Anda ke alamat email yang telah terverifikasi.</div>
                                    @error('email')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-iec w-100 py-2 fw-semibold mb-3" style="border-radius: 10px;">
                                    <i class="bi bi-envelope-paper me-1" aria-hidden="true"></i>Kirim Username ke Email
                                </button>
                            </form>
                        @else
                            <form action="{{ route('account.recovery.password') }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label for="email-password" class="form-label iec-label">Alamat Email Terdaftar <span class="text-danger">*</span></label>
                                    <input type="email" id="email-password" name="email" value="{{ old('email') }}" class="form-control iec-input @error('email') is-invalid @enderror" placeholder="Masukkan alamat email terverifikasi Anda" required autocomplete="email">
                                    <div class="form-text">Tautan reset kata sandi (berlaku 30 menit, sekali pakai) akan dikirim ke email terverifikasi Anda.</div>
                                    @error('email')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-iec w-100 py-2 fw-semibold mb-3" style="border-radius: 10px;">
                                    <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Kirim Tautan Reset Password
                                </button>
                            </form>
                        @endif

                        <div class="p-3 rounded-3 mb-3" style="background: #faf8f2; border: 1px solid rgba(15, 107, 58, 0.14); font-size: 0.8rem; color: #475569; line-height: 1.55;">
                            <div class="fw-semibold mb-1" style="color: #15294b;">
                                <i class="bi bi-info-circle-fill text-iec me-1" aria-hidden="true"></i>Belum melengkapi atau memverifikasi email?
                            </div>
                            Akun lama yang belum memiliki email terverifikasi wajib melengkapi dan memverifikasi email terlebih dahulu melalui menu <strong>Pengaturan Akun &amp; Email</strong> setelah masuk ke sistem.
                        </div>

                        <div class="text-center">
                            <a href="{{ route('iec.login') }}" class="text-iec fw-bold text-decoration-none" style="font-size: 0.88rem;">
                                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke halaman Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
