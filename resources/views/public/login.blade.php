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
            background:
                radial-gradient(circle at 84% 48%, rgba(20, 184, 122, 0.42) 0%, rgba(7, 102, 64, 0) 54%),
                radial-gradient(circle at 16% 18%, rgba(16, 185, 129, 0.2) 0%, rgba(3, 52, 33, 0) 46%),
                linear-gradient(135deg, #033220 0%, #065B3A 50%, #0D8A58 100%);
            color: #FFFFFF;
            position: relative;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }

        /* Aksen garis gelombang & cahaya transparan halus */
        .login-bg-waves {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .login-bg-waves svg {
            width: 100%;
            height: 100%;
            display: block;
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
            gap: 0.78rem;
            max-width: 420px;
        }

        .login-feature-item {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            padding: 0.85rem 1.05rem;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 8px 20px rgba(2, 32, 20, 0.12);
            transition: transform 0.18s ease, background-color 0.18s ease;
        }

        .login-feature-item:hover {
            transform: translateX(4px);
            background: rgba(255, 255, 255, 0.14);
        }

        .login-feature-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.18);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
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
            color: rgba(255, 255, 255, 0.78);
            line-height: 1.3;
        }

        .login-hero-illus {
            max-width: 400px;
            margin-top: 1.65rem;
            filter: drop-shadow(0 14px 24px rgba(2, 28, 18, 0.28));
        }

        .login-hero-illus svg {
            width: 100%;
            height: auto;
            display: block;
        }

        /* Kolom Kanan — Kartu Login Putih */
        .login-card {
            background: #FFFFFF;
            color: var(--login-text);
            border-radius: 22px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.22);
            overflow: hidden;
        }

        .login-card-top-bar {
            height: 6px;
            background: linear-gradient(90deg, #0D9468 0%, #10B981 54%, #F59E0B 100%);
        }

        .login-card-body {
            padding: 1.95rem 1.9rem 1.6rem;
        }

        .login-logo-badge {
            width: 68px;
            height: 68px;
            border-radius: 18px;
            background: #FFFFFF;
            border: 1px solid #E6EFEA;
            box-shadow: 0 8px 22px rgba(15, 35, 26, 0.08);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
            margin-bottom: 0.9rem;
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
            border-radius: 12px;
            background: linear-gradient(135deg, #16B37E 0%, #0D9468 55%, #097A52 100%);
            color: #FFFFFF;
            font-size: 0.95rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            box-shadow: 0 8px 20px rgba(13, 148, 104, 0.28);
            transition: transform 0.16s ease, box-shadow 0.16s ease, filter 0.16s ease;
        }

        .btn-login-submit:hover {
            filter: brightness(1.04);
            transform: translateY(-1px);
            box-shadow: 0 12px 26px rgba(13, 148, 104, 0.35);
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
            border-radius: 11px;
            border: 1.5px solid #0D9468;
            background: #FFFFFF;
            color: #087A53;
            font-size: 0.88rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            transition: background-color 0.15s ease, color 0.15s ease;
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

            .login-feature-list,
            .login-hero-illus {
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

<div class="login-bg-waves" aria-hidden="true">
    <svg viewBox="0 0 1440 900" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
        <path d="M-80 620C140 540 310 730 560 690C810 650 960 470 1520 540" stroke="#FFFFFF" stroke-opacity="0.08" stroke-width="1.4"/>
        <path d="M-80 665C160 585 330 775 585 730C840 685 985 510 1520 585" stroke="#A7F3D0" stroke-opacity="0.1" stroke-width="1.2"/>
        <path d="M-80 710C180 630 350 820 610 770C870 720 1015 550 1520 630" stroke="#FFFFFF" stroke-opacity="0.06" stroke-width="1.2"/>
        <path d="M980 280C1140 245 1290 300 1490 260" stroke="#FFFFFF" stroke-opacity="0.07" stroke-width="1.2"/>
        <path d="M1000 320C1160 285 1300 340 1490 300" stroke="#A7F3D0" stroke-opacity="0.08" stroke-width="1.1"/>
        <circle cx="90" cy="740" r="3" fill="#A7F3D0" fill-opacity="0.28"/>
        <circle cx="540" cy="640" r="2.5" fill="#FDE047" fill-opacity="0.25"/>
        <circle cx="1340" cy="240" r="3.5" fill="#A7F3D0" fill-opacity="0.22"/>
    </svg>
</div>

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

                <!-- Ilustrasi Karakter Pelajar Lintas Jenjang (SD, SMP/SMA Buku English, & Umum Bertoga Wisuda) -->
                <div class="login-hero-illus" aria-hidden="true">
                    <svg viewBox="0 0 420 225" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <!-- Bintang & Aksen Cahaya -->
                        <circle cx="46" cy="56" r="2.5" fill="#A7F3D0" fill-opacity="0.65"/>
                        <circle cx="386" cy="48" r="2.8" fill="#FDE047" fill-opacity="0.7"/>
                        <path d="M214 22L216 27L221 29L216 31L214 36L212 31L207 29L212 27L214 22Z" fill="#A7F3D0" fill-opacity="0.6"/>

                        <!-- Balon Teks "Hello!" -->
                        <g transform="translate(88, 22)">
                            <rect x="0" y="0" width="58" height="28" rx="9" fill="#FFFFFF" stroke="#A7F3D0" stroke-width="1.2"/>
                            <polygon points="18,28 26,28 19,35" fill="#FFFFFF"/>
                            <text x="29" y="18.5" text-anchor="middle" fill="#0F231A" font-size="11.5" font-weight="800" font-family="Plus Jakarta Sans, Arial, sans-serif">Hello!</text>
                        </g>

                        <!-- Balon Teks "Let's Learn!" -->
                        <g transform="translate(322, 46)">
                            <rect x="0" y="0" width="76" height="38" rx="10" fill="#FFFFFF" stroke="#A7F3D0" stroke-width="1.2"/>
                            <polygon points="8,38 17,38 5,45" fill="#FFFFFF"/>
                            <text x="38" y="16.5" text-anchor="middle" fill="#0F231A" font-size="11" font-weight="800" font-family="Plus Jakarta Sans, Arial, sans-serif">Let's</text>
                            <text x="38" y="29.5" text-anchor="middle" fill="#0D9468" font-size="11" font-weight="800" font-family="Plus Jakarta Sans, Arial, sans-serif">Learn!</text>
                        </g>

                        <!-- 1. Siswa SD Berseragam Merah-Putih (Kiri) -->
                        <g transform="translate(52, 68)">
                            <!-- Tas Ransel Merah -->
                            <rect x="6" y="64" width="52" height="52" rx="13" fill="#DC2626"/>
                            <!-- Telinga & Wajah -->
                            <circle cx="17" cy="40" r="4" fill="#FDBA74"/>
                            <circle cx="53" cy="40" r="4" fill="#FDBA74"/>
                            <circle cx="35" cy="38" r="18" fill="#FED7AA"/>
                            <!-- Rambut & Topi SD Merah-Putih -->
                            <path d="M17 33C17 20 24.5 13 35 13C45.5 13 53 20 53 33H17Z" fill="#DC2626"/>
                            <path d="M17 28.5H53V34H17V28.5Z" fill="#FFFFFF"/>
                            <path d="M22 14C26 9.5 44 9.5 48 14L45 20H25L22 14Z" fill="#FFFFFF" fill-opacity="0.92"/>
                            <ellipse cx="35" cy="33" rx="20" ry="4" fill="#B91C1C"/>
                            <!-- Mata & Senyum -->
                            <circle cx="29" cy="40" r="2.1" fill="#1E293B"/>
                            <circle cx="41" cy="40" r="2.1" fill="#1E293B"/>
                            <path d="M30 47C32.5 49.8 37.5 49.8 40 47" stroke="#9A3412" stroke-width="2" stroke-linecap="round"/>
                            <!-- Kemeja Putih & Dasi Merah SD -->
                            <path d="M14 64C14 58.5 21 56 35 56C49 56 56 58.5 56 64V116H14V64Z" fill="#FFFFFF"/>
                            <!-- Tali Ransel -->
                            <path d="M20 58V96" stroke="#B91C1C" stroke-width="5" stroke-linecap="round"/>
                            <path d="M50 58V96" stroke="#B91C1C" stroke-width="5" stroke-linecap="round"/>
                            <!-- Kerah & Dasi -->
                            <polygon points="35,58 29,66 35,63 41,66" fill="#E2E8F0"/>
                            <polygon points="35,62 31,73 35,92 39,73" fill="#DC2626"/>
                            <!-- Lengan -->
                            <path d="M14 66L9 98" stroke="#FFFFFF" stroke-width="9" stroke-linecap="round"/>
                            <circle cx="9" cy="102" r="5" fill="#FED7AA"/>
                            <path d="M56 66L61 98" stroke="#FFFFFF" stroke-width="9" stroke-linecap="round"/>
                            <circle cx="61" cy="102" r="5" fill="#FED7AA"/>
                            <!-- Celana Merah SD -->
                            <rect x="17" y="114" width="36" height="36" rx="4" fill="#B91C1C"/>
                            <line x1="35" y1="124" x2="35" y2="150" stroke="#991B1B" stroke-width="2"/>
                        </g>

                        <!-- 2. Pelajar SMP/SMA/SMK Memegang Buku "English" (Tengah) -->
                        <g transform="translate(136, 46)">
                            <!-- Rambut Panjang Rapi -->
                            <path d="M18 36C18 17 28 8 44 8C60 8 70 17 70 36V72H18V36Z" fill="#4A2E20"/>
                            <circle cx="44" cy="35" r="18" fill="#FED7AA"/>
                            <path d="M26 30C30 19 37 15 45 15C53 15 59 19 62 30C56 25.5 50 24 44 24C37 24 31 26 26 30Z" fill="#4A2E20"/>
                            <!-- Wajah Ceria -->
                            <path d="M35.5 34C36.8 32.3 39.2 32.3 40.5 34" stroke="#1E293B" stroke-width="2" stroke-linecap="round"/>
                            <path d="M47.5 34C48.8 32.3 51.2 32.3 52.5 34" stroke="#1E293B" stroke-width="2" stroke-linecap="round"/>
                            <path d="M39 42C41.8 45.2 46.5 45.2 49.2 42" stroke="#9A3412" stroke-width="2" stroke-linecap="round"/>
                            <!-- Seragam Kemeja Putih & Dasi/Rok Biru SMP/SMA -->
                            <path d="M20 64C20 57.5 28 55 44 55C60 55 68 57.5 68 64V118H20V64Z" fill="#F8FAFC"/>
                            <path d="M26 57V95" stroke="#3B82F6" stroke-width="4.5" stroke-linecap="round"/>
                            <path d="M62 57V95" stroke="#3B82F6" stroke-width="4.5" stroke-linecap="round"/>
                            <polygon points="44,58 39.5,69 44,88 48.5,69" fill="#3B82F6"/>
                            <!-- Rok Biru Pelajar -->
                            <path d="M21 116H67L72 172H16L21 116Z" fill="#3B5998"/>
                            <!-- Buku Oranye "English" yang Dipeluk -->
                            <rect x="30" y="79" width="30" height="38" rx="4" fill="#F59E0B" stroke="#FFFFFF" stroke-width="1.6"/>
                            <rect x="34" y="86" width="22" height="9" rx="2" fill="#FEF3C7"/>
                            <text x="45" y="92.8" text-anchor="middle" fill="#B45309" font-size="5.6" font-weight="800" font-family="Plus Jakarta Sans, Arial, sans-serif">English</text>
                            <!-- Tangan Memeluk Buku -->
                            <circle cx="30" cy="99" r="5" fill="#FED7AA"/>
                            <circle cx="59" cy="99" r="5" fill="#FED7AA"/>
                        </g>

                        <!-- 3. Peserta Umum / Mahasiswa Bertoga Wisuda & Berkacamata (Kanan) -->
                        <g transform="translate(222, 34)">
                            <!-- Tas Ransel Kuning Emas di Kanan -->
                            <rect x="64" y="80" width="38" height="58" rx="14" fill="#F59E0B"/>
                            <path d="M74 88C84 92 92 102 92 122" stroke="#D97706" stroke-width="2.5" stroke-linecap="round"/>
                            <!-- Kepala & Rambut -->
                            <circle cx="52" cy="46" r="19" fill="#FDBA74"/>
                            <path d="M33 41C33 28 41 22 52 22C63 22 71 28 71 41C66 36 59 34 52 34C45 34 38 36 33 41Z" fill="#292524"/>
                            <!-- Topi Toga Wisuda -->
                            <polygon points="52,6 86,17 52,28 18,17" fill="#1E293B"/>
                            <path d="M37 22V30C37 33 43.5 35.5 52 35.5C60.5 35.5 67 33 67 30V22" fill="#334155"/>
                            <line x1="77" y1="20" x2="77" y2="38" stroke="#FACC15" stroke-width="2.2" stroke-linecap="round"/>
                            <circle cx="77" cy="39" r="2.2" fill="#FACC15"/>
                            <!-- Kacamata Bulat Ramah -->
                            <circle cx="45" cy="46" r="5.5" stroke="#1E293B" stroke-width="2" fill="#FFFFFF" fill-opacity="0.28"/>
                            <circle cx="59" cy="46" r="5.5" stroke="#1E293B" stroke-width="2" fill="#FFFFFF" fill-opacity="0.28"/>
                            <line x1="50.5" y1="46" x2="53.5" y2="46" stroke="#1E293B" stroke-width="2"/>
                            <circle cx="45" cy="46" r="1.6" fill="#1E293B"/>
                            <circle cx="59" cy="46" r="1.6" fill="#1E293B"/>
                            <path d="M47 55C50 58 54.5 58 57.5 55" stroke="#9A3412" stroke-width="2" stroke-linecap="round"/>
                            <!-- Kaos Dalam Putih & Jaket Kasual Biru Muda -->
                            <path d="M24 76C24 68.5 34 65 52 65C70 65 80 68.5 80 76V138H24V76Z" fill="#FFFFFF"/>
                            <path d="M22 76C22 69 30 65.5 41 65.5V138H22V76Z" fill="#5BA4CF"/>
                            <path d="M63 65.5C74 65.5 82 69 82 76V138H63V65.5Z" fill="#5BA4CF"/>
                            <!-- Tali Ransel Kuning -->
                            <path d="M68 68V110" stroke="#F59E0B" stroke-width="5" stroke-linecap="round"/>
                            <!-- Kaki Duduk Bersila -->
                            <path d="M12 152C12 141 28 136 52 136C76 136 92 141 92 152C92 162 76 168 52 168C28 168 12 162 12 152Z" fill="#334155"/>
                            <ellipse cx="38" cy="144" rx="7" ry="5" fill="#FDBA74"/>
                            <ellipse cx="66" cy="144" rx="7" ry="5" fill="#FDBA74"/>
                        </g>
                    </svg>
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

                        <button type="submit" class="btn-login-submit" id="btnLoginSubmit">
                            <span>Masuk</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>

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
