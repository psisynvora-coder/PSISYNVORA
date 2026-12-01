@extends('layouts.public')

@section('title', 'Login — International English Course')

@push('styles')
<style>
    .iec-topbar {
        display: none !important;
    }

    body {
        background: linear-gradient(180deg, #f5f9f6 0%, #eef5f0 100%);
    }

    .iec-auth-wrap {
        max-width: 460px;
        margin: 0 auto;
    }

    .iec-auth-card {
        background: #ffffff;
        border-radius: 20px;
        border: 1px solid #dce8e1;
        box-shadow: 0 14px 36px rgba(10, 56, 33, 0.08);
        overflow: hidden;
    }

    .iec-auth-accent {
        height: 5px;
        background: linear-gradient(90deg, #0f6b3a 0%, #198754 60%, #15294b 100%);
    }

    .iec-auth-body {
        padding: clamp(1.5rem, 4vw, 2.25rem);
    }

    .iec-auth-input,
    .iec-auth-select {
        min-height: 46px;
        font-size: 0.96rem;
        border-radius: 10px;
    }

    .iec-show-pw-btn {
        border: 1px solid #cedbd3;
        border-left: 0;
        background: #f8fbf9;
        color: #0f6b3a;
        font-size: 0.84rem;
        font-weight: 700;
        padding: 0 14px;
        border-radius: 0 10px 10px 0 !important;
        white-space: nowrap;
    }

    .iec-show-pw-btn:hover {
        background: #eaf5ee;
        color: #085a34;
    }

    .iec-bottom-info-bar {
        margin-top: 1.25rem;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.8);
        border: 1px solid #e1ece5;
        font-size: 0.8rem;
        color: #4b5d53;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.45rem 1.1rem;
        text-align: center;
    }

    .iec-bottom-info-bar a {
        color: #0f6b3a;
        font-weight: 600;
        text-decoration: none;
    }
</style>
@endpush

@section('content')
<div class="container py-3 py-lg-4">
    <div class="iec-auth-wrap">
        <div class="iec-auth-card">
            <div class="iec-auth-accent" aria-hidden="true"></div>
            <div class="iec-auth-body">
                <div class="text-center mb-4">
                    <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" style="width: 52px; height: 52px; object-fit: contain;" class="mb-2">
                    <h1 class="fw-bold mb-1" style="font-size: 1.5rem; color: #15294b;">Masuk ke Akun IEC</h1>
                    <p class="text-iec-muted mb-0" style="font-size: 0.9rem;">International English Course Parepare</p>
                </div>

                @include('partials.flash-alerts')

                <form action="{{ route('iec.login.submit') }}" method="POST" class="mt-3">
                    @csrf
                    @php
                        $selectedRole = old('role', 'siswa');
                    @endphp

                    <div class="mb-3">
                        <label for="role" class="form-label iec-label">Peran pengguna</label>
                        <select id="role" name="role" class="form-select iec-select iec-auth-select @error('role') is-invalid @enderror">
                            <option value="siswa" {{ $selectedRole === 'siswa' ? 'selected' : '' }}>Siswa</option>
                            <option value="admin" {{ $selectedRole === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="owner" {{ $selectedRole === 'owner' ? 'selected' : '' }}>Owner</option>
                        </select>
                        @error('role')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label iec-label">Nama pengguna</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="{{ old('username') }}"
                            class="form-control iec-input iec-auth-input @error('username') is-invalid @enderror"
                            placeholder="Masukkan username Anda"
                            required
                            autocomplete="username"
                        >
                        @error('username')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label iec-label">Kata sandi</label>
                        <div class="input-group">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control iec-input iec-auth-input @error('password') is-invalid @enderror"
                                placeholder="Masukkan kata sandi"
                                required
                                autocomplete="current-password"
                            >
                            <button type="button" id="toggleLoginPassword" class="btn iec-show-pw-btn" aria-label="Tampilkan kata sandi">
                                Tampilkan
                            </button>
                        </div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember">
                            <label class="form-check-label text-iec-muted" for="remember" style="font-size: 0.88rem;">Ingat saya</label>
                        </div>
                        <a href="{{ route('account.recovery') }}" class="text-iec fw-semibold text-decoration-none" style="font-size: 0.88rem;">
                            Lupa Username / Password?
                        </a>
                    </div>

                    <button type="submit" class="btn btn-iec w-100 py-2 fw-bold mb-3" style="min-height: 46px; border-radius: 10px; font-size: 0.98rem;">
                        Masuk
                    </button>

                    <div class="position-relative text-center my-3">
                        <hr class="m-0" style="border-color: #e2ece6;">
                        <span class="position-absolute top-50 start-50 translate-middle px-3 bg-white text-iec-muted" style="font-size: 0.82rem;">
                            Belum punya akun?
                        </span>
                    </div>

                    <a href="{{ route('pendaftaran') }}" class="btn btn-iec-outline w-100 py-2 fw-bold d-inline-flex align-items-center justify-content-center gap-2" style="min-height: 46px; border-radius: 10px; font-size: 0.95rem;">
                        <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                        <span>Daftar Calon Siswa Baru</span>
                    </a>
                </form>
            </div>
        </div>

        <div class="iec-bottom-info-bar">
            <span><i class="bi bi-geo-alt-fill text-iec me-1" aria-hidden="true"></i>Jln. H. Agussalim No. 150, Parepare</span>
            <span><i class="bi bi-clock text-iec me-1" aria-hidden="true"></i>14.30–20.30 WITA</span>
            <a href="https://wa.me/6282293259049" target="_blank" rel="noopener">
                <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>+62 822-9325-9049
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const pwInput = document.getElementById('password');
        const toggleBtn = document.getElementById('toggleLoginPassword');
        if (pwInput && toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                const isHidden = pwInput.type === 'password';
                pwInput.type = isHidden ? 'text' : 'password';
                toggleBtn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
            });
        }
    })();
</script>
@endpush
