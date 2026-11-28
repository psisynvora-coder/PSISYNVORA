@extends('layouts.public')

@section('title', 'Login — International English Course')

@push('styles')
<style>
    .iec-login-stage {
        position: relative;
        border-radius: 28px;
        background:
            radial-gradient(circle at 8% 12%, rgba(15, 107, 58, 0.10) 0%, transparent 42%),
            radial-gradient(circle at 92% 88%, rgba(21, 41, 75, 0.10) 0%, transparent 44%),
            linear-gradient(135deg, #fbf9f3 0%, #f4f8f5 52%, #eef3f8 100%);
        border: 1px solid rgba(21, 41, 75, 0.08);
        padding: clamp(1.5rem, 3.2vw, 2.75rem);
        overflow: hidden;
    }

    .iec-login-stage::before {
        content: "";
        position: absolute;
        top: -90px;
        right: -90px;
        width: 240px;
        height: 240px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(15, 107, 58, 0.08) 0%, transparent 70%);
        pointer-events: none;
    }

    .iec-login-kicker {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.38rem 0.85rem;
        border-radius: 999px;
        background: rgba(21, 41, 75, 0.08);
        color: #15294b;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .iec-login-kicker-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #0f6b3a;
    }

    .iec-login-title {
        color: #15294b;
        font-weight: 800;
        font-size: clamp(1.65rem, 2.8vw, 2.25rem);
        line-height: 1.2;
        letter-spacing: -0.02em;
    }

    .iec-login-tagline {
        color: #0f6b3a;
        font-weight: 700;
        font-size: clamp(1rem, 1.45vw, 1.15rem);
        line-height: 1.45;
    }

    .iec-login-desc {
        color: #475569;
        font-size: 0.93rem;
        line-height: 1.65;
        max-width: 540px;
    }

    .iec-login-photo-frame {
        background: #ffffff;
        border-radius: 22px;
        padding: 12px;
        border: 1px solid rgba(21, 41, 75, 0.09);
        box-shadow:
            0 20px 44px rgba(21, 41, 75, 0.13),
            0 4px 12px rgba(15, 107, 58, 0.07);
        max-width: 490px;
    }

    .iec-login-photo-inner {
        background: #f8f6f0;
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .iec-login-photo-img {
        display: block;
        width: 100%;
        height: auto;
        max-height: 410px;
        object-fit: contain;
        border-radius: 14px;
    }

    .iec-login-photo-caption {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.7rem 0.4rem 0.15rem;
        font-size: 0.8rem;
        color: #475569;
    }

    .iec-login-photo-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        color: #15294b;
        font-weight: 600;
    }

    .iec-login-card {
        position: relative;
        background: #ffffff;
        border-radius: 22px;
        border: 1px solid rgba(21, 41, 75, 0.09);
        box-shadow:
            0 22px 48px rgba(21, 41, 75, 0.10),
            0 4px 14px rgba(15, 107, 58, 0.05);
        overflow: hidden;
    }

    .iec-login-card-accent {
        height: 5px;
        background: linear-gradient(90deg, #0f6b3a 0%, #198754 55%, #15294b 100%);
    }

    .iec-login-role-strip {
        background: #faf8f2;
        border: 1px solid rgba(15, 107, 58, 0.12);
        border-radius: 12px;
        padding: 0.7rem 0.9rem;
        font-size: 0.79rem;
        color: #475569;
    }

    .iec-login-role-strip strong {
        color: #15294b;
    }

    @media (max-width: 991.98px) {
        .iec-login-photo-frame {
            max-width: 100%;
        }

        .iec-login-photo-img {
            max-height: 360px;
        }
    }
</style>
@endpush

@section('content')
<div class="container py-2 py-lg-3">
    <div class="iec-login-stage">
        <div class="row g-4 g-xl-5 align-items-center position-relative">
            <!-- Left Welcome Section & Main Visual -->
            <div class="col-lg-6 col-xl-7">
                <div class="iec-login-kicker mb-3">
                    <span class="iec-login-kicker-dot" aria-hidden="true"></span>
                    <span>Portal Akademik &amp; Pendaftaran IEC</span>
                </div>

                <h1 class="iec-login-title mb-2">
                    Welcome to International English Course
                </h1>

                <p class="iec-login-tagline mb-2">
                    Belajar Bahasa Inggris, Membuka Peluang Masa Depan.
                </p>

                <p class="iec-login-desc mb-4">
                    Temukan pengalaman belajar bahasa Inggris yang menyenangkan bersama International English Course.
                </p>

                <!-- Gambar Utama Dokumentasi Gowa Discovery Park -->
                <div class="iec-login-photo-frame">
                    <div class="iec-login-photo-inner">
                        <img
                            src="{{ asset('images/login-gowa-discovery-park.jpg') }}"
                            alt="Dokumentasi Kegiatan International English Course di Gowa Discovery Park"
                            class="iec-login-photo-img"
                        >
                    </div>
                    <div class="iec-login-photo-caption">
                        <span class="iec-login-photo-badge">
                            <i class="bi bi-camera-fill text-iec" aria-hidden="true"></i>
                            <span>Dokumentasi Kegiatan IEC &bull; Gowa Discovery Park</span>
                        </span>
                        <span class="text-iec fw-semibold d-none d-sm-inline">IEC Parepare</span>
                    </div>
                </div>
            </div>

            <!-- Right Login Form -->
            <div class="col-lg-6 col-xl-5">
                <div class="iec-login-card">
                    <div class="iec-login-card-accent" aria-hidden="true"></div>
                    <div class="p-4 p-sm-5">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" style="width: 34px; height: 34px; object-fit: contain;">
                            <div>
                                <h2 class="fw-bold mb-0" style="font-size: 1.45rem; color: #15294b;">Login</h2>
                                <p class="text-iec-muted mb-0" style="font-size: 0.85rem;">Masuk ke akun IEC Anda sesuai peran.</p>
                            </div>
                        </div>

                        <div class="mt-3">
                            @include('partials.flash-alerts')
                        </div>

                        <form action="{{ route('iec.login.submit') }}" method="POST" class="mt-3">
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

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                    <label class="form-check-label text-iec-muted" for="remember" style="font-size: 0.86rem;">Ingat saya</label>
                                </div>
                                <a href="{{ route('account.recovery') }}" class="text-iec fw-semibold text-decoration-none" style="font-size: 0.85rem;">
                                    Lupa Username / Password?
                                </a>
                            </div>

                            <button type="submit" class="btn btn-iec w-100 py-2 fw-semibold mb-3" style="border-radius: 10px;">
                                Masuk
                            </button>

                            <div class="text-center mb-3" style="font-size: 0.85rem;">
                                <span class="text-iec-muted">Belum terdaftar?</span>
                                <a href="{{ route('pendaftaran') }}" class="text-iec fw-bold text-decoration-none ms-1">Daftar calon siswa baru</a>
                            </div>

                            <div class="iec-login-role-strip">
                                <div><strong>Siswa:</strong> status pendaftaran, pembayaran &amp; antrean.</div>
                                <div><strong>Admin:</strong> data kelas, verifikasi, SAW &amp; penempatan.</div>
                                <div><strong>Owner:</strong> penawaran jadwal, monitoring &amp; evaluasi.</div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
