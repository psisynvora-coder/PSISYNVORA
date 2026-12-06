<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk ke Akun IEC — International English Course Parepare</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --login-green-deep: #043C26;
            --login-green: #097A4A;
            --login-green-mid: #0E8F58;
            --login-mint: #4ADE80;
            --login-text: #0F231A;
            --login-muted: #5C7066;
            --login-input-bg: #F4F7F5;
            --login-border: #DCE6E0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            margin: 0;
            background: linear-gradient(135deg, #033723 0%, #075F3B 50%, #0E8F58 100%);
            color: #FFFFFF;
            position: relative;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }

        /* Dekorasi lingkaran transparan lembut */
        .login-bg-orb {
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .login-bg-orb--1 {
            width: 440px;
            height: 440px;
            top: -120px;
            left: -100px;
            background: rgba(255, 255, 255, 0.045);
        }

        .login-bg-orb--2 {
            width: 340px;
            height: 340px;
            bottom: -110px;
            right: -60px;
            background: rgba(134, 239, 172, 0.14);
        }

        .login-top-back {
            position: relative;
            z-index: 2;
            padding: 1.1rem 0 0;
        }

        .login-back-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            color: rgba(255, 255, 255, 0.88);
            text-decoration: none;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 0.42rem 0.9rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.16);
            transition: background-color 0.15s ease;
        }

        .login-back-pill:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #FFFFFF;
        }

        .login-main {
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            align-items: center;
            padding: 1.5rem 0 2.5rem;
        }

        .login-grid {
            max-width: 1040px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 440px);
            gap: 3rem;
            align-items: center;
        }

        /* Kolom Kiri */
        .login-hero-title {
            font-size: clamp(2.15rem, 4.2vw, 3.15rem);
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -0.03em;
            margin: 0 0 1rem;
            color: #FFFFFF;
        }

        .login-hero-title span {
            color: var(--login-mint);
        }

        .login-hero-sub {
            font-size: 0.96rem;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.84);
            max-width: 440px;
            margin-bottom: 1.85rem;
        }

        .login-feature-list {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
            max-width: 410px;
        }

        .login-feature-item {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            padding: 0.9rem 1.05rem;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.085);
            border: 1px solid rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(6px);
        }

        .login-feature-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.13);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.08rem;
            color: #A7F3D0;
            flex-shrink: 0;
        }

        .login-feature-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: #FFFFFF;
            line-height: 1.25;
        }

        .login-feature-sub {
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.76);
            line-height: 1.3;
        }

        /* Kolom Kanan — Kartu Login Putih */
        .login-card {
            background: #FFFFFF;
            color: var(--login-text);
            border-radius: 26px;
            box-shadow: 0 26px 60px rgba(2, 32, 20, 0.34);
            overflow: hidden;
        }

        .login-card-top-bar {
            height: 4px;
            background: linear-gradient(90deg, #F09A0A 0%, #10B981 55%, #097A4A 100%);
        }

        .login-card-body {
            padding: 1.9rem 1.85rem 1.6rem;
        }

        .login-logo-badge {
            width: 66px;
            height: 66px;
            border-radius: 18px;
            background: #FFFFFF;
            border: 1px solid #E2ECE6;
            box-shadow: 0 8px 20px rgba(9, 122, 74, 0.14);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            margin-bottom: 0.85rem;
        }

        .login-logo-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 12px;
        }

        .login-card-title {
            font-size: 1.38rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--login-text);
            margin: 0 0 0.2rem;
        }

        .login-card-sub {
            font-size: 0.84rem;
            color: var(--login-muted);
            margin: 0 0 1.25rem;
        }

        .login-select {
            width: 100%;
            min-height: 46px;
            padding: 0.58rem 2.25rem 0.58rem 2.55rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--login-text);
            background-color: var(--login-input-bg);
            border: 1.5px solid var(--login-border);
            border-radius: 12px;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .login-select:focus {
            background-color: #FFFFFF;
            border-color: var(--login-green);
            box-shadow: 0 0 0 3px rgba(9, 122, 74, 0.12);
            outline: none;
        }

        /* Inputs */
        .login-label {
            display: block;
            font-size: 0.84rem;
            font-weight: 700;
            color: #1A3126;
            margin-bottom: 0.38rem;
        }

        .login-input-wrap {
            position: relative;
        }

        .login-input-icon {
            position: absolute;
            left: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6B7F75;
            font-size: 0.96rem;
            pointer-events: none;
        }

        .login-input {
            width: 100%;
            min-height: 46px;
            padding: 0.58rem 0.95rem 0.58rem 2.55rem;
            font-size: 0.9rem;
            color: var(--login-text);
            background-color: var(--login-input-bg);
            border: 1.5px solid var(--login-border);
            border-radius: 12px;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .login-input--pw {
            padding-right: 5.8rem;
        }

        .login-input:focus {
            background-color: #FFFFFF;
            border-color: var(--login-green);
            box-shadow: 0 0 0 3px rgba(9, 122, 74, 0.12);
            outline: none;
        }

        .login-input.is-invalid {
            border-color: #DC2626;
        }

        .login-toggle-pw {
            position: absolute;
            right: 0.45rem;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: #E8F3EC;
            color: var(--login-green);
            font-size: 0.76rem;
            font-weight: 700;
            padding: 0.32rem 0.7rem;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .login-toggle-pw:hover {
            background: #D5EBDF;
            color: var(--login-green-deep);
        }

        .btn-login-submit {
            width: 100%;
            min-height: 48px;
            border: 0;
            border-radius: 999px;
            background: linear-gradient(90deg, #054F32 0%, #097A4A 55%, #12995E 100%);
            color: #FFFFFF;
            font-size: 0.95rem;
            font-weight: 700;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .btn-login-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(9, 122, 74, 0.3);
            color: #FFFFFF;
        }

        .login-divider {
            position: relative;
            text-align: center;
            margin: 1.05rem 0;
        }

        .login-divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #E4EEE8;
        }

        .login-divider span {
            position: relative;
            background: #FFFFFF;
            padding: 0 0.75rem;
            font-size: 0.78rem;
            color: var(--login-muted);
        }

        .btn-login-register {
            width: 100%;
            min-height: 44px;
            border-radius: 999px;
            border: 1.5px solid #097A4A;
            background: #FFFFFF;
            color: #065F3E;
            font-size: 0.88rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            transition: background-color 0.15s ease;
        }

        .btn-login-register:hover {
            background: #ECFDF5;
            color: #043C26;
        }

        .login-card-footer {
            margin-top: 1.2rem;
            padding-top: 0.95rem;
            border-top: 1px solid #EEF4F0;
            text-align: center;
            font-size: 0.74rem;
            color: var(--login-muted);
            line-height: 1.6;
        }

        .login-card-footer a {
            color: var(--login-green);
            font-weight: 600;
            text-decoration: none;
        }

        @media (max-width: 991.98px) {
            .login-grid {
                grid-template-columns: 1fr;
                gap: 1.75rem;
                max-width: 460px;
            }

            .login-hero-sub {
                margin-bottom: 1.25rem;
            }

            .login-feature-list {
                display: none;
            }
        }
    </style>
</head>
<body>
@php
    $selectedRole = old('role', 'siswa');
    $waRaw = (string) config('iec_payment.office.whatsapp', '6282293259049');
    $waNumber = preg_replace('/[^0-9]/', '', $waRaw);
    $waUrl = $waNumber !== '' ? 'https://wa.me/' . $waNumber : null;
@endphp

<div class="login-bg-orb login-bg-orb--1" aria-hidden="true"></div>
<div class="login-bg-orb login-bg-orb--2" aria-hidden="true"></div>

<div class="login-top-back">
    <div class="container d-flex justify-content-end">
        <a href="{{ route('beranda') }}" class="login-back-pill">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Beranda</span>
        </a>
    </div>
</div>

<main class="login-main">
    <div class="container">
        <div class="login-grid">
            <!-- KOLOM KIRI -->
            <div>
                <h1 class="login-hero-title">
                    Selamat datang kembali, <span>ayo lanjut belajar.</span>
                </h1>
                <p class="login-hero-sub">
                    Masuk ke portal IEC untuk melihat jadwal, antrean penempatan kelas, dan hasil evaluasi Anda.
                </p>

                <div class="login-feature-list">
                    <div class="login-feature-item">
                        <span class="login-feature-icon" aria-hidden="true"><i class="bi bi-calendar2-week-fill"></i></span>
                        <div>
                            <div class="login-feature-title">Jadwal belajar</div>
                            <div class="login-feature-sub">Hari dan sesi kelas Anda</div>
                        </div>
                    </div>
                    <div class="login-feature-item">
                        <span class="login-feature-icon" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
                        <div>
                            <div class="login-feature-title">Antrean &amp; penempatan</div>
                            <div class="login-feature-sub">Pantau status secara real-time</div>
                        </div>
                    </div>
                    <div class="login-feature-item">
                        <span class="login-feature-icon" aria-hidden="true"><i class="bi bi-award-fill"></i></span>
                        <div>
                            <div class="login-feature-title">Evaluasi &amp; sertifikat</div>
                            <div class="login-feature-sub">Lihat hasil ujian tiap level</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: KARTU LOGIN -->
            <section class="login-card" aria-label="Formulir Masuk Akun IEC">
                <div class="login-card-top-bar" aria-hidden="true"></div>
                <div class="login-card-body">
                    <div class="text-center">
                        <div class="login-logo-badge">
                            <img src="{{ asset('images/logo-iec.png') }}" alt="Logo International English Course">
                        </div>
                        <h2 class="login-card-title">Masuk ke akun IEC</h2>
                        <p class="login-card-sub">International English Course Parepare</p>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success border-0 py-2 px-3 mb-3" style="border-radius: 10px; font-size: 0.83rem;">
                            <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>{{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any() && !$errors->has('username') && !$errors->has('password') && !$errors->has('role'))
                        <div class="alert alert-danger border-0 py-2 px-3 mb-3" style="border-radius: 10px; font-size: 0.83rem;">
                            <i class="bi bi-exclamation-circle-fill me-1" aria-hidden="true"></i>{{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('iec.login.submit') }}" method="POST" id="iecLoginForm">
                        @csrf

                        <div class="mb-3">
                            <label for="role" class="login-label">Peran pengguna</label>
                            <div class="login-input-wrap">
                                <i class="bi bi-person-badge-fill login-input-icon" aria-hidden="true"></i>
                                <select id="role" name="role" class="form-select login-select @error('role') is-invalid @enderror">
                                    <option value="siswa" {{ $selectedRole === 'siswa' ? 'selected' : '' }}>Siswa</option>
                                    <option value="admin" {{ $selectedRole === 'admin' ? 'selected' : '' }}>Admin</option>
                                    <option value="owner" {{ $selectedRole === 'owner' ? 'selected' : '' }}>Owner</option>
                                </select>
                            </div>
                            @error('role')
                                <div class="text-danger small fw-semibold mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="username" class="login-label">Nama pengguna</label>
                            <div class="login-input-wrap">
                                <i class="bi bi-person-fill login-input-icon" aria-hidden="true"></i>
                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    value="{{ old('username') }}"
                                    class="login-input @error('username') is-invalid @enderror"
                                    placeholder="Masukkan nama pengguna"
                                    required
                                    autocomplete="username"
                                >
                            </div>
                            @error('username')
                                <div class="text-danger small fw-semibold mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="login-label">Kata sandi</label>
                            <div class="login-input-wrap">
                                <i class="bi bi-lock-fill login-input-icon" aria-hidden="true"></i>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="login-input login-input--pw @error('password') is-invalid @enderror"
                                    placeholder="Masukkan kata sandi"
                                    required
                                    autocomplete="current-password"
                                >
                                <button type="button" id="toggleLoginPassword" class="login-toggle-pw" aria-label="Tampilkan kata sandi">
                                    Tampilkan
                                </button>
                            </div>
                            @error('password')
                                <div class="text-danger small fw-semibold mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="remember" name="remember" style="accent-color: #097A4A;">
                                <label class="form-check-label" for="remember" style="font-size: 0.82rem; color: var(--login-muted);">Ingat saya</label>
                            </div>
                            <a href="{{ route('account.recovery') }}" style="font-size: 0.82rem; font-weight: 700; color: var(--login-green); text-decoration: none;">
                                Lupa username / password?
                            </a>
                        </div>

                        <button type="submit" class="btn-login-submit" id="btnLoginSubmit">Masuk</button>

                        <div class="login-divider"><span>Belum punya akun?</span></div>

                        <a href="{{ route('pendaftaran') }}" class="btn-login-register">
                            <span>+ Daftar calon siswa baru</span>
                        </a>
                    </form>

                    <div class="login-card-footer">
                        <div>
                            <i class="bi bi-geo-alt-fill text-danger me-1" aria-hidden="true"></i>Jln. H. Agussalim No. 150, Parepare
                            &middot;
                            <i class="bi bi-clock me-1" aria-hidden="true"></i>14.30&ndash;20.30 WITA
                        </div>
                        @if($waUrl)
                            <div>
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">
                                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>+62 822-9325-9049
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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

        const loginForm = document.getElementById('iecLoginForm');
        const submitBtn = document.getElementById('btnLoginSubmit');
        if (loginForm && submitBtn) {
            loginForm.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
            });
        }
    })();
</script>
</body>
</html>
