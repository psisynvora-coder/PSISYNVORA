<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pendaftaran Calon Siswa Baru — International English Course</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --reg-green-dark: #05472E;
            --reg-green: #097A4A;
            --reg-green-hover: #07633C;
            --reg-green-soft: #ECFDF5;
            --reg-bg: #F3F8F5;
            --reg-text: #0F231A;
            --reg-muted: #5B6F65;
            --reg-border: #D9E5DF;
            --reg-danger: #DC2626;
            --reg-danger-bg: #FEF2F2;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background:
                radial-gradient(circle at 84% 26%, rgba(20, 184, 122, 0.38) 0%, rgba(7, 102, 64, 0) 52%),
                radial-gradient(circle at 16% 76%, rgba(16, 185, 129, 0.24) 0%, rgba(3, 52, 33, 0) 48%),
                linear-gradient(135deg, #033421 0%, #07613D 50%, #0D8C59 100%);
            color: var(--reg-text);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* Aksen garis gelombang transparan halus */
        .reg-bg-waves {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .reg-bg-waves svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        /* Ilustrasi Pelajar Lintas Jenjang di Sisi Kiri Bawah & Kanan Bawah */
        .reg-side-illus {
            position: fixed;
            bottom: 0;
            pointer-events: none;
            z-index: 1;
            display: none;
            filter: drop-shadow(0 16px 28px rgba(2, 28, 18, 0.3));
        }

        .reg-side-illus svg {
            width: 100%;
            height: auto;
            display: block;
        }

        .reg-side-illus--left {
            left: max(0.5rem, calc(50% - 620px));
            width: 280px;
        }

        .reg-side-illus--right {
            right: max(0.5rem, calc(50% - 625px));
            width: 290px;
        }

        @media (min-width: 1200px) {
            .reg-side-illus {
                display: block;
            }
        }

        /* Minimalist Top Bar (Glass on Emerald) */
        .reg-topbar {
            position: relative;
            z-index: 3;
            padding: 0.9rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(3, 52, 33, 0.18);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .reg-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none;
            color: #FFFFFF;
        }

        .reg-brand img {
            width: 38px;
            height: 38px;
            object-fit: contain;
            border-radius: 50%;
            background: #FFFFFF;
            padding: 2px;
            flex-shrink: 0;
        }

        .reg-brand-name {
            font-size: 0.98rem;
            font-weight: 800;
            line-height: 1.15;
            color: #FFFFFF;
        }

        .reg-brand-sub {
            display: block;
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.78);
            font-weight: 500;
        }

        .reg-back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.83rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.94);
            text-decoration: none;
            padding: 0.46rem 1rem;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.24);
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .reg-back-link:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.42);
            color: #FFFFFF;
        }

        /* Centered Single-Card Layout on Full Emerald Gradient */
        .reg-page {
            position: relative;
            z-index: 2;
            padding: 1.85rem 0 3.25rem;
        }

        .reg-center-wrap {
            position: relative;
            z-index: 2;
            max-width: 640px;
            margin: 0 auto;
        }

        .reg-page-head {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .reg-head-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.34rem 0.92rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.13);
            border: 1px solid rgba(255, 255, 255, 0.24);
            color: #ECFDF5;
            font-size: 0.76rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
        }

        .reg-head-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #4ADE80;
            box-shadow: 0 0 0 3px rgba(74, 222, 128, 0.24);
            flex-shrink: 0;
        }

        .reg-page-title {
            font-size: clamp(1.6rem, 3.3vw, 2.08rem);
            font-weight: 800;
            letter-spacing: -0.025em;
            color: #FFFFFF;
            margin: 0 0 0.35rem;
        }

        .reg-page-sub {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.85);
            margin: 0;
        }

        /* Kartu Formulir Putih */
        .reg-form-card {
            background: #FFFFFF;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
        }

        .reg-card-top-bar {
            height: 6px;
            background: linear-gradient(90deg, #0D9468 0%, #10B981 52%, #F59E0B 100%);
        }

        .reg-form-body {
            padding: clamp(1.5rem, 3.2vw, 2.3rem);
        }

        .reg-bottom-bar {
            margin-top: 1.35rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.5rem 1.35rem;
            font-size: 0.84rem;
            color: rgba(255, 255, 255, 0.82);
            text-align: center;
        }

        .reg-bottom-bar a {
            color: #86EFAC;
            font-weight: 700;
            text-decoration: none;
        }

        .reg-bottom-bar a:hover {
            color: #FFFFFF;
            text-decoration: underline;
        }

        /* Progress 3 Langkah dengan Garis Penghubung */
        .reg-progress {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 1.85rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid #EEF4F0;
        }

        .reg-prog-step {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.84rem;
            font-weight: 600;
            color: #84968D;
            white-space: nowrap;
            transition: color 0.2s ease;
        }

        .reg-prog-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #EDF3EF;
            color: #6B7F75;
            font-size: 0.82rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .reg-prog-line {
            flex: 1 1 24px;
            height: 2px;
            background: #E2ECE6;
            border-radius: 999px;
            transition: background-color 0.25s ease;
        }

        .reg-prog-line.is-done {
            background: var(--reg-green);
        }

        .reg-prog-step.is-active {
            color: var(--reg-text);
            font-weight: 700;
        }

        .reg-prog-step.is-active .reg-prog-circle {
            background: #0D9468;
            color: #FFFFFF;
            box-shadow: 0 0 0 3px #FFFFFF, 0 0 0 5px rgba(13, 148, 104, 0.35);
        }

        .reg-prog-step.is-done {
            color: var(--reg-green);
        }

        .reg-prog-step.is-done .reg-prog-circle {
            background: #D1FAE5;
            color: var(--reg-green);
        }

        /* Transisi Halus Antar Tahap */
        .reg-step-pane {
            animation: regStepFade 0.22s ease;
        }

        @keyframes regStepFade {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .reg-step-title {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--reg-text);
            margin: 0 0 0.25rem;
        }

        .reg-step-sub {
            font-size: 0.87rem;
            color: var(--reg-muted);
            margin: 0 0 1.45rem;
        }

        /* Field & Input dengan Ikon Kiri */
        .reg-field {
            margin-bottom: 1.15rem;
        }

        .reg-label {
            display: block;
            font-size: 0.86rem;
            font-weight: 700;
            color: #1A3126;
            margin-bottom: 0.42rem;
        }

        .reg-input-wrap {
            position: relative;
        }

        .reg-input-icon {
            position: absolute;
            left: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            color: #7B8E85;
            font-size: 1rem;
            pointer-events: none;
            transition: color 0.15s ease;
        }

        .reg-control,
        .reg-select {
            width: 100%;
            min-height: 48px;
            padding: 0.62rem 0.95rem 0.62rem 2.65rem;
            font-size: 0.92rem;
            color: var(--reg-text);
            background-color: #FFFFFF;
            border: 1.5px solid var(--reg-border);
            border-radius: 12px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .reg-control:focus,
        .reg-select:focus {
            border-color: var(--reg-green);
            box-shadow: 0 0 0 3px rgba(9, 122, 74, 0.12);
            outline: none;
        }

        .reg-input-wrap:focus-within .reg-input-icon {
            color: var(--reg-green);
        }

        .reg-helper {
            font-size: 0.78rem;
            color: var(--reg-muted);
            margin-top: 0.34rem;
        }

        /* Validasi Standar: Normal (Abu), Error (Merah), Valid (Hijau) */
        .reg-field.is-error .reg-control,
        .reg-field.is-error .reg-select {
            border-color: var(--reg-danger);
            background-color: #FFFDFD;
        }

        .reg-field.is-error .reg-control:focus,
        .reg-field.is-error .reg-select:focus {
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
        }

        .reg-field.is-error .reg-input-icon {
            color: var(--reg-danger);
        }

        .reg-field.is-valid .reg-control,
        .reg-field.is-valid .reg-select {
            border-color: var(--reg-green);
        }

        .reg-field.is-valid .reg-input-icon {
            color: var(--reg-green);
        }

        .reg-error-msg {
            font-size: 0.79rem;
            font-weight: 600;
            color: var(--reg-danger);
            margin-top: 0.34rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        /* Kartu Pilihan Riwayat Kursus (Step 2) */
        .reg-radio-card {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            padding: 1.05rem 1.15rem;
            border-radius: 14px;
            border: 1.5px solid var(--reg-border);
            background: #FFFFFF;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .reg-radio-card:hover {
            border-color: #7BC59D;
            background: #FAFDFB;
        }

        .reg-radio-card input[type="radio"] {
            width: 20px;
            height: 20px;
            accent-color: var(--reg-green);
            margin-top: 3px;
            flex-shrink: 0;
            cursor: pointer;
        }

        .reg-radio-card:has(input:checked) {
            border-color: var(--reg-green);
            background: #F1FAF4;
            box-shadow: 0 4px 14px rgba(9, 122, 74, 0.09);
        }

        /* Kartu Pilihan Jadwal (Step 3) */
        .reg-choice-grid {
            display: grid;
            gap: 0.7rem;
        }

        .reg-choice-grid.cols-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .reg-choice-grid.cols-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .reg-choice-card {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 0.9rem 0.75rem;
            border-radius: 13px;
            border: 1.5px solid var(--reg-border);
            background: #FFFFFF;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.89rem;
            color: var(--reg-text);
            transition: all 0.15s ease;
            min-height: 60px;
        }

        .reg-choice-card input[type="radio"] {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .reg-choice-card:hover {
            border-color: #7BC59D;
            background: #FAFDFB;
        }

        .reg-choice-card:has(input:checked) {
            border-color: var(--reg-green);
            background: #EDF8F1;
            color: var(--reg-green-dark);
            box-shadow: 0 4px 12px rgba(9, 122, 74, 0.11);
        }

        /* Info Banner Lembut */
        .reg-info-soft {
            background: #F2FAF5;
            border: 1px solid #CCE7D7;
            border-radius: 12px;
            padding: 0.85rem 1rem;
            font-size: 0.83rem;
            color: #1F4733;
            line-height: 1.55;
        }

        .reg-info-amber {
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 12px;
            padding: 0.85rem 1rem;
            font-size: 0.83rem;
            color: #714E0A;
            line-height: 1.55;
        }

        /* Tombol Konsisten */
        .btn-reg-primary {
            background: linear-gradient(135deg, #16B37E 0%, #0D9468 58%, #097A52 100%);
            border: 0;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 0.68rem 1.45rem;
            border-radius: 10px;
            min-height: 46px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            box-shadow: 0 6px 16px rgba(13, 148, 104, 0.25);
            transition: filter 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
        }

        .btn-reg-primary:hover,
        .btn-reg-primary:focus {
            filter: brightness(1.04);
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(13, 148, 104, 0.32);
        }

        .btn-reg-secondary {
            background-color: #FFFFFF;
            border: 1.5px solid #D5E2DB;
            color: #263B31;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 0.66rem 1.25rem;
            border-radius: 10px;
            min-height: 46px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .btn-reg-secondary:hover {
            background-color: #F4FAF6;
            border-color: #0D9468;
            color: #0D9468;
        }

        /* Responsive */
        @media (max-width: 575.98px) {
            .reg-page {
                padding: 1.15rem 0 2.25rem;
            }

            .reg-prog-step span:last-child {
                font-size: 0.76rem;
            }

            .reg-prog-circle {
                width: 28px;
                height: 28px;
                font-size: 0.76rem;
            }

            .reg-choice-grid.cols-2,
            .reg-choice-grid.cols-3 {
                grid-template-columns: 1fr;
            }

            .reg-actions-row {
                flex-direction: column-reverse;
            }

            .reg-actions-row .btn-reg-primary,
            .reg-actions-row .btn-reg-secondary {
                width: 100%;
            }
        }
    </style>
</head>
<body>
@php
    $waRaw = (string) config('iec_payment.office.whatsapp', '6282293259049');
    $waNumber = preg_replace('/[^0-9]/', '', $waRaw);
    $waUrl = $waNumber !== ''
        ? 'https://wa.me/' . $waNumber . '?text=' . rawurlencode('Halo Admin IEC, saya butuh bantuan mengenai pendaftaran kursus.')
        : null;

    $initialStep = 1;
    if ($errors->hasAny(['riwayat_kursus', 'tempat_kursus_sebelumnya', 'level_id'])) {
        $initialStep = 2;
    } elseif ($errors->hasAny(['pilihan_hari', 'pilihan_waktu'])) {
        $initialStep = 3;
    }
@endphp

<!-- Aksen Gelombang Latar Belakang -->
<div class="reg-bg-waves" aria-hidden="true">
    <svg viewBox="0 0 1440 900" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
        <path d="M960 -40C1060 150 1240 280 1500 320" stroke="#FFFFFF" stroke-opacity="0.08" stroke-width="1.3"/>
        <path d="M990 -60C1090 130 1270 260 1510 295" stroke="#A7F3D0" stroke-opacity="0.1" stroke-width="1.2"/>
        <path d="M1030 -70C1130 110 1300 235 1520 265" stroke="#FFFFFF" stroke-opacity="0.06" stroke-width="1.2"/>
        <path d="M-80 540C130 555 280 680 390 920" stroke="#FFFFFF" stroke-opacity="0.08" stroke-width="1.3"/>
        <path d="M-90 585C110 600 250 715 350 930" stroke="#A7F3D0" stroke-opacity="0.1" stroke-width="1.2"/>
        <path d="M-95 630C95 645 220 755 310 940" stroke="#FFFFFF" stroke-opacity="0.06" stroke-width="1.1"/>
        <circle cx="1160" cy="210" r="3" fill="#A7F3D0" fill-opacity="0.28"/>
        <circle cx="240" cy="590" r="2.8" fill="#FDE047" fill-opacity="0.25"/>
    </svg>
</div>

<!-- Ilustrasi Sisi Kiri Bawah: Anak SD Merah-Putih & Pelajar SMP/SMA Membawa Buku -->
<div class="reg-side-illus reg-side-illus--left" aria-hidden="true">
    <svg viewBox="0 0 310 315" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- 1. Anak SD Berseragam Merah-Putih (Kiri) -->
        <g transform="translate(18, 86)">
            <!-- Tangan Kanan Melambai Ceria -->
            <path d="M24 94L6 56" stroke="#FED7AA" stroke-width="11" stroke-linecap="round"/>
            <circle cx="5" cy="52" r="7" fill="#FED7AA"/>
            <!-- Tas Ransel Pink/Merah -->
            <rect x="24" y="84" width="66" height="68" rx="16" fill="#F43F5E"/>
            <!-- Rambut Anak SD -->
            <circle cx="29" cy="48" r="11" fill="#4A2E20"/>
            <circle cx="91" cy="48" r="11" fill="#4A2E20"/>
            <circle cx="60" cy="52" r="25" fill="#4A2E20"/>
            <!-- Wajah -->
            <circle cx="60" cy="55" r="21" fill="#FED7AA"/>
            <path d="M39 46C43 34 52 30 60 30C68 30 77 34 81 46C75 41 68 39 60 39C52 39 45 41 39 46Z" fill="#4A2E20"/>
            <circle cx="52" cy="55" r="2.4" fill="#1E293B"/>
            <circle cx="68" cy="55" r="2.4" fill="#1E293B"/>
            <path d="M54 64C57 68 63 68 66 64" stroke="#9A3412" stroke-width="2.2" stroke-linecap="round"/>
            <!-- Kemeja Putih & Dasi Merah SD -->
            <path d="M31 89C31 81 41 78 60 78C79 78 89 81 89 89V152H31V89Z" fill="#FFFFFF"/>
            <!-- Tali Ransel -->
            <path d="M38 82V132" stroke="#FB7185" stroke-width="6.5" stroke-linecap="round"/>
            <path d="M82 82V132" stroke="#FB7185" stroke-width="6.5" stroke-linecap="round"/>
            <polygon points="60,81 52,91 60,88 68,91" fill="#E2E8F0"/>
            <polygon points="60,87 55,101 60,126 65,101" fill="#DC2626"/>
            <!-- Rok Merah SD -->
            <path d="M31 150H89L97 228H23L31 150Z" fill="#DC2626"/>
            <line x1="50" y1="158" x2="46" y2="226" stroke="#B91C1C" stroke-width="2"/>
            <line x1="70" y1="158" x2="74" y2="226" stroke="#B91C1C" stroke-width="2"/>
        </g>

        <!-- 2. Pelajar SMP/SMA/SMK Membawa Buku & Tas Selempang (Kanan) -->
        <g transform="translate(132, 22)">
            <!-- Ekor Kuda & Rambut -->
            <path d="M86 38C102 36 112 52 106 76C99 67 93 58 86 52V38Z" fill="#292524"/>
            <circle cx="62" cy="52" r="27" fill="#292524"/>
            <!-- Wajah -->
            <circle cx="62" cy="56" r="22" fill="#FED7AA"/>
            <path d="M40 46C44 33 53 28 63 28C73 28 81 33 84 46C77 40 70 38 62 38C54 38 46 40 40 46Z" fill="#292524"/>
            <circle cx="54" cy="55" r="2.4" fill="#1E293B"/>
            <circle cx="70" cy="55" r="2.4" fill="#1E293B"/>
            <path d="M56 65C59.2 68.8 65 68.8 68.2 65" stroke="#9A3412" stroke-width="2.2" stroke-linecap="round"/>
            <!-- Kemeja Putih & Dasi Abu/Biru -->
            <path d="M29 94C29 85 40 81 62 81C84 81 95 85 95 94V174H29V94Z" fill="#F8FAFC"/>
            <polygon points="62,84 53,95 62,92 71,95" fill="#CBD5E1"/>
            <polygon points="62,91 57,108 62,136 67,108" fill="#64748B"/>
            <!-- Tali Tas Selempang -->
            <path d="M82 83L32 172" stroke="#D97706" stroke-width="7" stroke-linecap="round"/>
            <!-- Rok Biru/Abu SMA -->
            <path d="M30 172H94L103 292H21L30 172Z" fill="#64748B"/>
            <line x1="51" y1="180" x2="46" y2="290" stroke="#475569" stroke-width="2"/>
            <line x1="73" y1="180" x2="78" y2="290" stroke="#475569" stroke-width="2"/>
            <!-- Tas Selempang Cokelat Muda -->
            <rect x="16" y="158" width="40" height="44" rx="8" transform="rotate(-6 16 158)" fill="#F59E0B" stroke="#B45309" stroke-width="2"/>
            <!-- Buku Modul Biru yang Dipeluk -->
            <rect x="64" y="120" width="38" height="48" rx="5" transform="rotate(-12 64 120)" fill="#2563EB" stroke="#FFFFFF" stroke-width="2"/>
            <circle cx="67" cy="148" r="6.5" fill="#FED7AA"/>
            <circle cx="98" cy="144" r="6.5" fill="#FED7AA"/>
        </g>
    </svg>
</div>

<!-- Ilustrasi Sisi Kanan Bawah: Peserta Umum/Mahasiswa dengan Laptop & Buku "English" -->
<div class="reg-side-illus reg-side-illus--right" aria-hidden="true">
    <svg viewBox="0 0 320 310" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- 1. Peserta Umum / Mahasiswi Membawa Laptop & Buku "English" (Kiri) -->
        <g transform="translate(18, 28)">
            <!-- Rambut Bob Rapi -->
            <path d="M30 52C30 28 43 17 63 17C83 17 96 28 96 52V84C96 89 91 93 85 93H41C35 93 30 89 30 84V52Z" fill="#5C3A28"/>
            <circle cx="63" cy="54" r="22" fill="#FED7AA"/>
            <path d="M41 44C46 31 55 27 64 27C74 27 81 31 85 44C78 38 71 36 63 36C55 36 47 38 41 44Z" fill="#5C3A28"/>
            <circle cx="55" cy="54" r="2.3" fill="#1E293B"/>
            <circle cx="71" cy="54" r="2.3" fill="#1E293B"/>
            <path d="M57 64C60 67.5 66 67.5 69 64" stroke="#9A3412" stroke-width="2.1" stroke-linecap="round"/>
            <!-- Kaos Putih & Kardigan Kuning Emas -->
            <path d="M30 94C30 85 41 81 63 81C85 81 96 85 96 94V182H30V94Z" fill="#FFFFFF"/>
            <path d="M28 94C28 85 38 81 51 81V182H28V94Z" fill="#F59E0B"/>
            <path d="M75 81C88 81 98 85 98 94V182H75V81Z" fill="#F59E0B"/>
            <!-- Celana Jeans Biru -->
            <rect x="33" y="180" width="60" height="102" rx="6" fill="#3B6998"/>
            <line x1="63" y1="196" x2="63" y2="282" stroke="#2B4F75" stroke-width="2.2"/>
            <!-- Buku Biru "English" -->
            <rect x="64" y="114" width="36" height="48" rx="5" transform="rotate(6 64 114)" fill="#2563EB" stroke="#FFFFFF" stroke-width="1.8"/>
            <text x="83" y="140" text-anchor="middle" transform="rotate(6 83 140)" fill="#FFFFFF" font-size="8.5" font-weight="800" font-family="Plus Jakarta Sans, Arial, sans-serif">English</text>
            <!-- Laptop Perak Terbuka -->
            <path d="M4 118H50L58 158H12L4 118Z" fill="#CBD5E1" stroke="#94A3B8" stroke-width="1.6"/>
            <circle cx="31" cy="138" r="3.5" fill="#64748B"/>
            <rect x="12" y="158" width="58" height="5" rx="2.5" fill="#94A3B8"/>
            <circle cx="52" cy="160" r="6" fill="#FED7AA"/>
        </g>

        <!-- 2. Peserta Umum / Mahasiswa Membawa Buku Catatan & Pensil (Kanan) -->
        <g transform="translate(156, 36)">
            <circle cx="66" cy="52" r="23" fill="#FDBA74"/>
            <path d="M43 46C43 29 52 21 66 21C80 21 89 29 89 46C83 39 75 37 66 37C57 37 49 39 43 46Z" fill="#3F2A1D"/>
            <circle cx="58" cy="53" r="2.4" fill="#1E293B"/>
            <circle cx="74" cy="53" r="2.4" fill="#1E293B"/>
            <path d="M59 63.5C62.5 67.5 69.5 67.5 73 63.5" stroke="#9A3412" stroke-width="2.2" stroke-linecap="round"/>
            <!-- Kaos Hijau Tosca/Emerald -->
            <path d="M28 95C28 85 41 81 66 81C91 81 104 85 104 95V186H28V95Z" fill="#10B981"/>
            <path d="M53 81C57 88 75 88 79 81" stroke="#059669" stroke-width="3" stroke-linecap="round"/>
            <!-- Celana Kasual Gelap -->
            <rect x="34" y="184" width="64" height="92" rx="6" fill="#334155"/>
            <line x1="66" y1="198" x2="66" y2="276" stroke="#1E293B" stroke-width="2.2"/>
            <!-- Buku Catatan Kuning Terbuka -->
            <path d="M12 126L38 118V166L12 172V126Z" fill="#FBBF24" stroke="#D97706" stroke-width="1.6"/>
            <path d="M64 124L38 118V166L64 170V124Z" fill="#FEF3C7" stroke="#D97706" stroke-width="1.6"/>
            <!-- Tangan & Pensil -->
            <g transform="translate(76, 108) rotate(34)">
                <rect x="0" y="0" width="5" height="26" rx="2" fill="#F59E0B"/>
                <polygon points="0,26 5,26 2.5,32" fill="#1E293B"/>
            </g>
            <circle cx="76" cy="128" r="6.5" fill="#FDBA74"/>
            <circle cx="28" cy="158" r="6.5" fill="#FDBA74"/>
        </g>
    </svg>
</div>

<!-- Header Ringkas -->
<header class="reg-topbar">
    <div class="container d-flex align-items-center">
        <a href="{{ route('beranda') }}" class="reg-brand">
            <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC">
            <span>
                <span class="reg-brand-name">International English Course Parepare</span>
                <span class="reg-brand-sub">Parepare &middot; Kursus Bahasa Inggris</span>
            </span>
        </a>
    </div>
</header>

<main class="reg-page">
    <div class="container">
        <div class="reg-center-wrap">
            <div class="reg-page-head">
                <div class="reg-head-pill">
                    <span class="reg-head-dot" aria-hidden="true"></span>
                    <span>Pendaftaran Online IEC Parepare</span>
                </div>
                <h1 class="reg-page-title">Pendaftaran Calon Siswa Baru</h1>
                <p class="reg-page-sub">Lengkapi 3 langkah singkat untuk mulai belajar bahasa Inggris di IEC Parepare.</p>
            </div>

            <!-- KARTU FORMULIR 3 LANGKAH -->
            <section class="reg-form-card" aria-label="Formulir Pendaftaran Calon Siswa">
                <div class="reg-card-top-bar" aria-hidden="true"></div>
                <div class="reg-form-body">
                <!-- Progress 3 Langkah -->
                <div class="reg-progress" role="list" aria-label="Tahapan pendaftaran">
                    <div class="reg-prog-step is-active" data-step-indicator="1" role="listitem">
                        <span class="reg-prog-circle" data-step-circle="1">1</span>
                        <span>Data Diri</span>
                    </div>
                    <div class="reg-prog-line" data-step-line="1" aria-hidden="true"></div>
                    <div class="reg-prog-step" data-step-indicator="2" role="listitem">
                        <span class="reg-prog-circle" data-step-circle="2">2</span>
                        <span>Riwayat Kursus</span>
                    </div>
                    <div class="reg-prog-line" data-step-line="2" aria-hidden="true"></div>
                    <div class="reg-prog-step" data-step-indicator="3" role="listitem">
                        <span class="reg-prog-circle" data-step-circle="3">3</span>
                        <span>Jadwal</span>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success border-0 mb-3" style="border-radius: 12px; font-size: 0.88rem;">
                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>{{ session('success') }}
                    </div>
                @endif

                @if($errors->has('level_id'))
                    <div class="alert alert-danger border-0 mb-3" style="border-radius: 12px; font-size: 0.88rem;">
                        <i class="bi bi-exclamation-circle-fill me-1" aria-hidden="true"></i>{{ $errors->first('level_id') }}
                    </div>
                @endif

                <form id="iecRegistrationForm" action="{{ route('pendaftaran.submit') }}" method="POST" novalidate>
                    @csrf

                    <!-- TAHAP 1: DATA DIRI -->
                    <div class="reg-step-pane" data-step-pane="1">
                        <h2 class="reg-step-title">Data Calon Siswa</h2>
                        <p class="reg-step-sub">Gunakan data yang benar dan aktif.</p>

                        <div class="reg-field {{ $errors->has('nama_lengkap') ? 'is-error' : '' }}" data-field="nama_lengkap">
                            <label for="nama_lengkap" class="reg-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <div class="reg-input-wrap">
                                <i class="bi bi-person reg-input-icon" aria-hidden="true"></i>
                                <input
                                    type="text"
                                    id="nama_lengkap"
                                    name="nama_lengkap"
                                    class="reg-control"
                                    placeholder="Masukkan nama lengkap calon siswa"
                                    value="{{ old('nama_lengkap', isset($loggedInSiswa) && $loggedInSiswa ? $loggedInSiswa->nama : (Auth::check() ? Auth::user()->name : '')) }}"
                                    required
                                >
                            </div>
                            <div class="reg-helper">Sesuai nama resmi calon siswa.</div>
                            <div class="reg-error-msg {{ $errors->has('nama_lengkap') ? '' : 'd-none' }}" data-error-for="nama_lengkap">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>{{ $errors->first('nama_lengkap') }}</span>
                            </div>
                        </div>

                        <div class="reg-field {{ $errors->has('no_whatsapp') ? 'is-error' : '' }}" data-field="no_whatsapp">
                            <label for="no_whatsapp" class="reg-label">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <div class="reg-input-wrap">
                                <i class="bi bi-telephone reg-input-icon" aria-hidden="true"></i>
                                <input
                                    type="tel"
                                    id="no_whatsapp"
                                    name="no_whatsapp"
                                    class="reg-control"
                                    placeholder="Contoh: 081234567890"
                                    value="{{ old('no_whatsapp', isset($loggedInSiswa) && $loggedInSiswa ? $loggedInSiswa->no_whatsapp : (Auth::check() ? Auth::user()->no_whatsapp : '')) }}"
                                    inputmode="numeric"
                                    required
                                >
                            </div>
                            <div class="reg-helper">Nomor aktif diawali 08 (10–15 digit angka). Dapat diperbarui kapan saja di Pengaturan Akun.</div>
                            <div class="reg-error-msg {{ $errors->has('no_whatsapp') ? '' : 'd-none' }}" data-error-for="no_whatsapp">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>{{ $errors->first('no_whatsapp') }}</span>
                            </div>
                        </div>

                        <div class="reg-field {{ $errors->has('email') ? 'is-error' : '' }}" data-field="email">
                            <label for="email" class="reg-label">Alamat Email Aktif <span class="text-danger">*</span></label>
                            <div class="reg-input-wrap">
                                <i class="bi bi-envelope reg-input-icon" aria-hidden="true"></i>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="reg-control"
                                    placeholder="contoh@email.com"
                                    value="{{ old('email', Auth::check() ? Auth::user()->email : '') }}"
                                    autocomplete="email"
                                    required
                                >
                            </div>
                            <div class="reg-helper">Dipakai untuk akun siswa dan pemulihan kata sandi.</div>
                            <div class="reg-error-msg {{ $errors->has('email') ? '' : 'd-none' }}" data-error-for="email">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>{{ $errors->first('email') }}</span>
                            </div>
                        </div>

                        <div class="reg-field mb-4 {{ $errors->has('jenjang_pendidikan') ? 'is-error' : '' }}" data-field="jenjang_pendidikan">
                            <label for="jenjang_pendidikan" class="reg-label">Jenjang Pendidikan <span class="text-danger">*</span></label>
                            <div class="reg-input-wrap">
                                <i class="bi bi-mortarboard reg-input-icon" aria-hidden="true"></i>
                                <select id="jenjang_pendidikan" name="jenjang_pendidikan" class="form-select reg-select" required>
                                    <option value="" disabled {{ old('jenjang_pendidikan') ? '' : 'selected' }}>Pilih jenjang pendidikan</option>
                                    @foreach(['SD', 'SMP', 'SMA', 'SMK', 'Umum'] as $jenjang)
                                        <option value="{{ $jenjang }}" {{ old('jenjang_pendidikan') === $jenjang ? 'selected' : '' }}>{{ $jenjang }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="reg-helper">Membantu penentuan kategori kelas awal yang sesuai.</div>
                            <div class="reg-error-msg {{ $errors->has('jenjang_pendidikan') ? '' : 'd-none' }}" data-error-for="jenjang_pendidikan">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>{{ $errors->first('jenjang_pendidikan') }}</span>
                            </div>
                        </div>

                        <div class="reg-actions-row d-flex justify-content-between align-items-center gap-2 pt-2">
                            <a href="{{ route('beranda') }}" class="btn-reg-secondary">
                                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                                <span>Kembali ke Beranda</span>
                            </a>
                            <button type="button" class="btn-reg-primary js-next-step" data-next="2">
                                <span>Lanjut ke Riwayat Kursus</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- TAHAP 2: RIWAYAT KURSUS -->
                    <div class="reg-step-pane d-none" data-step-pane="2">
                        <h2 class="reg-step-title">Riwayat Kursus</h2>
                        <p class="reg-step-sub">Apakah Anda pernah mengikuti kursus bahasa Inggris sebelumnya?</p>

                        <div class="reg-field {{ $errors->has('riwayat_kursus') ? 'is-error' : '' }}" data-field="riwayat_kursus">
                            <div class="d-flex flex-column gap-3">
                                <label class="reg-radio-card" for="belum_pernah">
                                    <input
                                        type="radio"
                                        name="riwayat_kursus"
                                        id="belum_pernah"
                                        value="Belum pernah"
                                        {{ old('riwayat_kursus') === 'Belum pernah' ? 'checked' : '' }}
                                        required
                                    >
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.96rem; color: var(--reg-text);">Belum Pernah</div>
                                        <div style="font-size: 0.83rem; color: var(--reg-muted); line-height: 1.5;">
                                            Kelas awal ditentukan otomatis sesuai jenjang pendidikan (tanpa tes penempatan).
                                        </div>
                                    </div>
                                </label>

                                <label class="reg-radio-card" for="pernah">
                                    <input
                                        type="radio"
                                        name="riwayat_kursus"
                                        id="pernah"
                                        value="Pernah"
                                        {{ old('riwayat_kursus') === 'Pernah' ? 'checked' : '' }}
                                        required
                                    >
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.96rem; color: var(--reg-text);">Pernah</div>
                                        <div style="font-size: 0.83rem; color: var(--reg-muted); line-height: 1.5;">
                                            Wajib mengikuti tes penempatan offline; kategori kelas &amp; level ditetapkan oleh Owner IEC.
                                        </div>
                                    </div>
                                </label>
                            </div>

                            <div class="reg-error-msg {{ $errors->has('riwayat_kursus') ? '' : 'd-none' }}" data-error-for="riwayat_kursus">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>{{ $errors->first('riwayat_kursus') }}</span>
                            </div>
                        </div>

                        <div id="autoLevelPreviewStep2" class="reg-info-soft d-none mb-3">
                            <div class="fw-bold mb-1" style="color: var(--reg-green-dark);">
                                <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>
                                Kelas Awal Otomatis: <span id="autoLevelTextStep2">Elementary Level 1</span>
                            </div>
                            <div>Anda akan ditempatkan pada Level 1 sesuai jenjang pendidikan (tanpa tes penempatan).</div>
                        </div>

                        <div id="priorCoursePreviewStep2" class="reg-info-amber d-none mb-3">
                            <div class="fw-bold mb-1">
                                <i class="bi bi-clipboard2-check-fill me-1" aria-hidden="true"></i>
                                Wajib Tes Penempatan Offline
                            </div>
                            <div>Setelah mendaftar, Anda akan mengikuti tes penempatan offline dan Owner IEC menetapkan kategori kelas serta level sesuai hasil tes.</div>
                        </div>

                        <div id="tempatKursusWrapper" class="reg-field d-none {{ $errors->has('tempat_kursus_sebelumnya') ? 'is-error' : '' }}" data-field="tempat_kursus_sebelumnya">
                            <label for="tempat_kursus_sebelumnya" class="reg-label">Nama Tempat Kursus Sebelumnya <span class="text-danger">*</span></label>
                            <div class="reg-input-wrap">
                                <i class="bi bi-building reg-input-icon" aria-hidden="true"></i>
                                <input
                                    type="text"
                                    id="tempat_kursus_sebelumnya"
                                    name="tempat_kursus_sebelumnya"
                                    class="reg-control"
                                    placeholder="Tuliskan nama lembaga kursus sebelumnya"
                                    value="{{ old('tempat_kursus_sebelumnya') }}"
                                >
                            </div>
                            <div class="reg-error-msg {{ $errors->has('tempat_kursus_sebelumnya') ? '' : 'd-none' }}" data-error-for="tempat_kursus_sebelumnya">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>{{ $errors->first('tempat_kursus_sebelumnya') }}</span>
                            </div>
                        </div>

                        <div class="reg-actions-row d-flex justify-content-between align-items-center gap-2 pt-3">
                            <button type="button" class="btn-reg-secondary js-prev-step" data-prev="1">
                                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                                <span>Kembali</span>
                            </button>
                            <button type="button" class="btn-reg-primary js-next-step" data-next="3">
                                <span>Lanjut ke Jadwal</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- TAHAP 3: PEMILIHAN JADWAL -->
                    <div class="reg-step-pane d-none" data-step-pane="3">
                        <h2 class="reg-step-title">Pilih Jadwal Belajar</h2>
                        <p class="reg-step-sub">Pilih satu kelompok hari dan satu sesi waktu belajar (WITA).</p>

                        <div id="autoLevelPreviewStep3" class="reg-info-soft d-none mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="fw-bold" style="color: var(--reg-green-dark);">
                                    Kelas Awal: <span id="autoLevelTextStep3">Elementary Level 1</span>
                                </div>
                                <span class="badge bg-success-subtle text-success fw-semibold">Otomatis (Level 1)</span>
                            </div>
                            <div id="scheduleSlotStatusHint" class="mt-1">
                                Pilih hari dan jam belajar di bawah ini untuk melihat ketersediaan kelas (maks. 13 siswa).
                            </div>
                        </div>

                        <div id="noOpenedScheduleNotice" class="alert alert-warning border-0 d-none mb-3" style="border-radius: 12px; font-size: 0.86rem;">
                            <i class="bi bi-calendar-x me-1" aria-hidden="true"></i>
                            <strong>Belum ada jadwal kelompok kelas yang dibuka oleh Owner IEC</strong> untuk jenjang pendidikan dan jalur pendaftaran yang Anda pilih. Silakan hubungi Admin IEC atau coba kembali setelah Owner membuka kelompok kelas.
                        </div>

                        <div id="hariFieldWrap" class="reg-field {{ $errors->has('pilihan_hari') ? 'is-error' : '' }}" data-field="pilihan_hari">
                            <label class="reg-label">Kelompok Hari <span class="text-danger">*</span></label>
                            <div class="reg-choice-grid cols-2">
                                <label class="reg-choice-card js-hari-card" data-hari-key="senin/rabu/jumat" for="hari_sen_rab_jum">
                                    <input type="radio" name="pilihan_hari" id="hari_sen_rab_jum" value="Senin / Rabu / Jumat" {{ old('pilihan_hari') === 'Senin / Rabu / Jumat' ? 'checked' : '' }} required>
                                    <span>Senin, Rabu, Jumat</span>
                                </label>
                                <label class="reg-choice-card js-hari-card" data-hari-key="selasa/kamis/sabtu" for="hari_sel_kam_sab">
                                    <input type="radio" name="pilihan_hari" id="hari_sel_kam_sab" value="Selasa / Kamis / Sabtu" {{ old('pilihan_hari') === 'Selasa / Kamis / Sabtu' ? 'checked' : '' }} required>
                                    <span>Selasa, Kamis, Sabtu</span>
                                </label>
                            </div>
                            <div class="reg-error-msg {{ $errors->has('pilihan_hari') ? '' : 'd-none' }}" data-error-for="pilihan_hari">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>{{ $errors->first('pilihan_hari') }}</span>
                            </div>
                        </div>

                        <div id="waktuFieldWrap" class="reg-field {{ $errors->has('pilihan_waktu') ? 'is-error' : '' }}" data-field="pilihan_waktu">
                            <label class="reg-label">Pilihan Waktu (WITA) <span class="text-danger">*</span></label>
                            <div class="reg-choice-grid cols-3">
                                <label class="reg-choice-card js-waktu-card" data-waktu-key="15:00" for="waktu_1">
                                    <input type="radio" name="pilihan_waktu" id="waktu_1" value="15.00–16.30" {{ old('pilihan_waktu') === '15.00–16.30' ? 'checked' : '' }} required>
                                    <span>15.00 – 16.30</span>
                                </label>
                                <label class="reg-choice-card js-waktu-card" data-waktu-key="16:30" for="waktu_2">
                                    <input type="radio" name="pilihan_waktu" id="waktu_2" value="16.30–18.00" {{ old('pilihan_waktu') === '16.30–18.00' ? 'checked' : '' }} required>
                                    <span>16.30 – 18.00</span>
                                </label>
                                <label class="reg-choice-card js-waktu-card" data-waktu-key="19:00" for="waktu_3">
                                    <input type="radio" name="pilihan_waktu" id="waktu_3" value="19.00–20.30" {{ old('pilihan_waktu') === '19.00–20.30' ? 'checked' : '' }} required>
                                    <span>19.00 – 20.30</span>
                                </label>
                            </div>
                            <div class="reg-error-msg {{ $errors->has('pilihan_waktu') ? '' : 'd-none' }}" data-error-for="pilihan_waktu">
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>{{ $errors->first('pilihan_waktu') }}</span>
                            </div>
                        </div>

                        <input type="hidden" name="jadwal" id="jadwal_combined" value="{{ old('jadwal') }}">

                        <div class="reg-info-soft mb-3">
                            <i class="bi bi-info-circle-fill text-success me-1" aria-hidden="true"></i>
                            Pilihan jadwal ini merupakan preferensi awal Anda; penempatan kelas dan ketersediaan kuota (maks. 13 siswa) diproses sesuai aturan IEC.
                        </div>

                        <div class="mb-4">
                            <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-white" for="whatsapp_consent" style="cursor: pointer; border-color: var(--reg-border) !important;">
                                <input
                                    type="checkbox"
                                    name="whatsapp_consent"
                                    id="whatsapp_consent"
                                    value="1"
                                    {{ old('whatsapp_consent') ? 'checked' : '' }}
                                    style="width: 18px; height: 18px; accent-color: var(--reg-green); margin-top: 2px; flex-shrink: 0;"
                                >
                                <span style="font-size: 0.84rem; color: #2A3E33; line-height: 1.5;">
                                    Saya menyetujui menerima notifikasi WhatsApp resmi dari IEC terkait <strong>penempatan kelas</strong> dan <strong>konfirmasi keikutsertaan</strong>.
                                </span>
                            </label>
                        </div>

                        <div class="reg-actions-row d-flex justify-content-between align-items-center gap-2 pt-1">
                            <button type="button" class="btn-reg-secondary js-prev-step" data-prev="2">
                                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                                <span>Kembali</span>
                            </button>
                            <button type="submit" class="btn-reg-primary" id="btnSubmitRegistration">
                                <span>Daftar Sekarang</span>
                                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </form>
                </div>
            </section>

            <div class="reg-bottom-bar">
                @if($waUrl)
                    <span>
                        Butuh bantuan?
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">
                            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>+62 822-9325-9049
                        </a>
                    </span>
                @endif
                <span>
                    Sudah punya akun?
                    <a href="{{ route('iec.login') }}">Masuk di sini</a>
                </span>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function () {
        let currentStep = {{ $initialStep }};
        const panes = document.querySelectorAll('[data-step-pane]');
        const indicators = document.querySelectorAll('[data-step-indicator]');
        const lines = document.querySelectorAll('[data-step-line]');
        const radioPernah = document.getElementById('pernah');
        const radioBelum = document.getElementById('belum_pernah');
        const tempatWrapper = document.getElementById('tempatKursusWrapper');
        const tempatInput = document.getElementById('tempat_kursus_sebelumnya');
        const namaInput = document.getElementById('nama_lengkap');
        const waInput = document.getElementById('no_whatsapp');
        const emailInput = document.getElementById('email');
        const jenjangSelect = document.getElementById('jenjang_pendidikan');
        const jadwalCombined = document.getElementById('jadwal_combined');
        const form = document.getElementById('iecRegistrationForm');
        const submitBtn = document.getElementById('btnSubmitRegistration');
        const autoPreview2 = document.getElementById('autoLevelPreviewStep2');
        const autoPreview3 = document.getElementById('autoLevelPreviewStep3');
        const priorPreview2 = document.getElementById('priorCoursePreviewStep2');
        const autoText2 = document.getElementById('autoLevelTextStep2');
        const autoText3 = document.getElementById('autoLevelTextStep3');
        const slotHint = document.getElementById('scheduleSlotStatusHint');
        const scheduleAvailability = @json($scheduleAvailability ?? ['Children' => [], 'Elementary' => []]);
        const openedScheduleSlots = @json($openedScheduleSlots ?? []);
        const openedSlotOptions = @json($openedSlotOptions ?? ['belum_pernah' => [], 'pernah' => []]);
        const hariFieldWrap = document.getElementById('hariFieldWrap');
        const waktuFieldWrap = document.getElementById('waktuFieldWrap');
        const noOpenedNotice = document.getElementById('noOpenedScheduleNotice');
        const hariCards = document.querySelectorAll('.js-hari-card');
        const waktuCards = document.querySelectorAll('.js-waktu-card');

        function setFieldError(fieldName, message) {
            const wrap = document.querySelector('[data-field="' + fieldName + '"]');
            const errEl = document.querySelector('[data-error-for="' + fieldName + '"]');
            if (wrap) {
                wrap.classList.add('is-error');
                wrap.classList.remove('is-valid');
            }
            if (errEl) {
                const span = errEl.querySelector('span');
                if (span) span.textContent = message;
                errEl.classList.remove('d-none');
            }
        }

        function clearFieldError(fieldName, markValid) {
            const wrap = document.querySelector('[data-field="' + fieldName + '"]');
            const errEl = document.querySelector('[data-error-for="' + fieldName + '"]');
            if (wrap) {
                wrap.classList.remove('is-error');
                if (markValid) {
                    wrap.classList.add('is-valid');
                } else {
                    wrap.classList.remove('is-valid');
                }
            }
            if (errEl) {
                errEl.classList.add('d-none');
            }
        }

        function resolveAutoClassInfo() {
            const jenjang = jenjangSelect ? jenjangSelect.value : '';
            const jenis = jenjang === 'SD' ? 'Children' : 'Elementary';
            return { jenis: jenis, label: jenis + ' Level 1' };
        }

        function updateAutoClassPreview() {
            const info = resolveAutoClassInfo();
            if (autoText2) autoText2.textContent = info.label;
            if (autoText3) autoText3.textContent = info.label;

            const isBelum = radioBelum && radioBelum.checked;
            const isPernah = radioPernah && radioPernah.checked;

            if (autoPreview2) autoPreview2.classList.toggle('d-none', !isBelum);
            if (autoPreview3) autoPreview3.classList.toggle('d-none', !isBelum);
            if (priorPreview2) priorPreview2.classList.toggle('d-none', !isPernah);

            if (isBelum && slotHint) {
                const h = document.querySelector('input[name="pilihan_hari"]:checked');
                const w = document.querySelector('input[name="pilihan_waktu"]:checked');
                if (h && w) {
                    const key = h.value.replace(/\s+/g, '').toLowerCase() + '|' + w.value.replace('.', ':').slice(0, 5);
                    const rawJenjang = (jenjangSelect ? jenjangSelect.value : '').trim().toLowerCase();
                    const jenjangGroup = (rawJenjang === 'sma' || rawJenjang === 'smk' || rawJenjang === 'sma/smk')
                        ? 'SMA/SMK'
                        : (rawJenjang === 'sd' ? 'SD' : (rawJenjang === 'smp' ? 'SMP' : (rawJenjang === 'umum' ? 'Umum' : '')));
                    const slotMap = ((scheduleAvailability[info.jenis] || {})[jenjangGroup]) || {};
                    const slot = slotMap[key];
                    if (slot && slot.accepting) {
                        slotHint.innerHTML = 'Status jadwal untuk <strong>' + info.label + '</strong>: <span class="badge bg-success-subtle text-success">Tersedia</span> — memenuhi ketentuan untuk dilanjutkan ke konfirmasi Owner.';
                        clearFieldError('pilihan_waktu', false);
                    } else if (slot && slot.status && slot.status !== 'Belum Dibuka') {
                        slotHint.innerHTML = 'Status jadwal untuk <strong>' + info.label + '</strong>: <span class="badge bg-warning-subtle text-warning-emphasis">' + slot.status + '</span> — setelah mendaftar, Anda dapat memilih Opsi A, B, atau C di portal siswa.';
                        clearFieldError('pilihan_waktu', false);
                    } else {
                        slotHint.innerHTML = 'Status jadwal untuk <strong>' + info.label + '</strong>: <span class="badge bg-danger-subtle text-danger">Belum Dibuka</span> — jadwal ini belum dibuka dan tidak dapat dipilih pada formulir pendaftaran.';
                    }
                } else {
                    slotHint.textContent = 'Pilih hari dan jam belajar di bawah ini untuk melihat ketersediaan kelas (maks. 13 siswa).';
                }
            }
            syncOpenedSchedulesUI();
        }

        function resolveJenjangGroupKey() {
            const rawJenjang = (jenjangSelect ? jenjangSelect.value : '').trim().toLowerCase();
            if (rawJenjang === 'sma' || rawJenjang === 'smk' || rawJenjang === 'sma/smk') return 'SMA/SMK';
            if (rawJenjang === 'sd') return 'SD';
            if (rawJenjang === 'smp') return 'SMP';
            if (rawJenjang === 'umum') return 'Umum';
            return '';
        }

        function getActiveOpenedSlots() {
            const track = (radioPernah && radioPernah.checked) ? 'pernah' : 'belum_pernah';
            const grp = resolveJenjangGroupKey();
            if (!grp) return [];
            const trackMap = openedSlotOptions[track] || {};
            return Array.isArray(trackMap[grp]) ? trackMap[grp] : [];
        }

        function syncOpenedSchedulesUI() {
            const slots = getActiveOpenedSlots();
            const hasSlots = slots.length > 0;
            const allowedDays = new Set(slots.map(s => s.hari_key));

            if (noOpenedNotice) noOpenedNotice.classList.toggle('d-none', hasSlots);
            if (hariFieldWrap) hariFieldWrap.classList.toggle('d-none', !hasSlots);
            if (waktuFieldWrap) waktuFieldWrap.classList.toggle('d-none', !hasSlots);
            if (submitBtn) submitBtn.disabled = !hasSlots;

            hariCards.forEach(function (card) {
                const key = card.getAttribute('data-hari-key') || '';
                const input = card.querySelector('input[name="pilihan_hari"]');
                const visible = hasSlots && allowedDays.has(key);
                card.classList.toggle('d-none', !visible);
                if (input) {
                    input.disabled = !visible;
                    if (!visible && input.checked) {
                        input.checked = false;
                    }
                }
            });

            const selectedDayInput = document.querySelector('input[name="pilihan_hari"]:checked');
            const selectedDayKey = selectedDayInput
                ? selectedDayInput.value.replace(/\s+/g, '').toLowerCase()
                : '';
            const matchingTimes = new Set(
                slots
                    .filter(s => !selectedDayKey || s.hari_key === selectedDayKey)
                    .map(s => s.waktu_key)
            );

            waktuCards.forEach(function (card) {
                const key = card.getAttribute('data-waktu-key') || '';
                const input = card.querySelector('input[name="pilihan_waktu"]');
                const visible = hasSlots && matchingTimes.has(key);
                card.classList.toggle('d-none', !visible);
                if (input) {
                    input.disabled = !visible;
                    if (!visible && input.checked) {
                        input.checked = false;
                    }
                }
            });

            syncJadwal();
        }

        function goToStep(step) {
            currentStep = step;
            panes.forEach(function (pane) {
                const s = Number(pane.getAttribute('data-step-pane'));
                pane.classList.toggle('d-none', s !== step);
            });
            indicators.forEach(function (ind) {
                const s = Number(ind.getAttribute('data-step-indicator'));
                const circle = ind.querySelector('[data-step-circle]');
                ind.classList.toggle('is-active', s === step);
                ind.classList.toggle('is-done', s < step);
                if (circle) {
                    circle.innerHTML = s < step ? '<i class="bi bi-check-lg" aria-hidden="true"></i>' : String(s);
                }
            });
            lines.forEach(function (line) {
                const idx = Number(line.getAttribute('data-step-line'));
                line.classList.toggle('is-done', idx < step);
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function toggleTempatKursus() {
            if (radioPernah && radioPernah.checked) {
                tempatWrapper.classList.remove('d-none');
                tempatInput.setAttribute('required', 'required');
            } else {
                tempatWrapper.classList.add('d-none');
                tempatInput.removeAttribute('required');
                clearFieldError('tempat_kursus_sebelumnya', false);
            }
        }

        function syncJadwal() {
            const h = document.querySelector('input[name="pilihan_hari"]:checked');
            const w = document.querySelector('input[name="pilihan_waktu"]:checked');
            jadwalCombined.value = (h && w) ? (h.value + ' • ' + w.value) : '';
        }

        function validateStep(step) {
            let valid = true;

            if (step === 1) {
                const nama = namaInput.value.trim();
                const wa = waInput.value.trim();
                const email = emailInput.value.trim();
                const jenjang = jenjangSelect.value;

                if (!nama) {
                    setFieldError('nama_lengkap', 'Nama lengkap wajib diisi.');
                    valid = false;
                } else {
                    clearFieldError('nama_lengkap', true);
                }

                if (!/^08[0-9]{8,13}$/.test(wa)) {
                    setFieldError('no_whatsapp', 'Nomor WhatsApp harus diawali 08 dan berisi 10–15 digit angka.');
                    valid = false;
                } else {
                    clearFieldError('no_whatsapp', true);
                }

                if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    setFieldError('email', 'Alamat email aktif wajib diisi dengan format yang valid.');
                    valid = false;
                } else {
                    clearFieldError('email', true);
                }

                if (!jenjang) {
                    setFieldError('jenjang_pendidikan', 'Silakan pilih jenjang pendidikan Anda.');
                    valid = false;
                } else {
                    clearFieldError('jenjang_pendidikan', true);
                }

                return valid;
            }

            if (step === 2) {
                const riwayat = document.querySelector('input[name="riwayat_kursus"]:checked');
                if (!riwayat) {
                    setFieldError('riwayat_kursus', 'Silakan pilih riwayat kursus bahasa Inggris Anda.');
                    valid = false;
                } else {
                    clearFieldError('riwayat_kursus', false);
                }

                if (riwayat && riwayat.value === 'Pernah') {
                    if (!tempatInput.value.trim()) {
                        setFieldError('tempat_kursus_sebelumnya', 'Nama tempat kursus sebelumnya wajib diisi.');
                        valid = false;
                    } else {
                        clearFieldError('tempat_kursus_sebelumnya', true);
                    }
                }
                return valid;
            }

            if (step === 3) {
                const activeSlots = getActiveOpenedSlots();
                if (activeSlots.length === 0) {
                    return false;
                }
                const h = document.querySelector('input[name="pilihan_hari"]:checked');
                const w = document.querySelector('input[name="pilihan_waktu"]:checked');
                if (!h) {
                    setFieldError('pilihan_hari', 'Silakan pilih kelompok hari belajar.');
                    valid = false;
                } else {
                    clearFieldError('pilihan_hari', false);
                }

                if (!w) {
                    setFieldError('pilihan_waktu', 'Silakan pilih sesi waktu belajar.');
                    valid = false;
                } else {
                    clearFieldError('pilihan_waktu', false);
                }

                if (valid && h && w) {
                    const key = h.value.replace(/\s+/g, '').toLowerCase() + '|' + w.value.replace('.', ':').slice(0, 5);
                    const isBelum = radioBelum && radioBelum.checked;
                    if (isBelum) {
                        const info = resolveAutoClassInfo();
                        const slotMap = scheduleAvailability[info.jenis] || {};
                        const slot = slotMap[key];
                        if (!slot) {
                            setFieldError('pilihan_waktu', 'Jadwal ini belum dibuka untuk ' + info.label + '. Silakan pilih jadwal yang sudah dibuka.');
                            valid = false;
                        }
                    } else if (!openedScheduleSlots[key]) {
                        setFieldError('pilihan_waktu', 'Jadwal ini belum dibuka di IEC. Silakan pilih jadwal yang sudah dibuka.');
                        valid = false;
                    }
                }

                if (valid) syncJadwal();
                return valid;
            }

            return true;
        }

        document.querySelectorAll('.js-next-step').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const next = Number(btn.getAttribute('data-next'));
                if (validateStep(currentStep)) {
                    goToStep(next);
                }
            });
        });

        document.querySelectorAll('.js-prev-step').forEach(function (btn) {
            btn.addEventListener('click', function () {
                goToStep(Number(btn.getAttribute('data-prev')));
            });
        });

        // Clear inline errors immediately when user edits
        if (namaInput) namaInput.addEventListener('input', function () { if (this.value.trim()) clearFieldError('nama_lengkap', true); });
        if (waInput) {
            waInput.addEventListener('input', function () {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (/^08[0-9]{8,13}$/.test(this.value)) clearFieldError('no_whatsapp', true);
            });
        }
        if (emailInput) emailInput.addEventListener('input', function () { if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.value.trim())) clearFieldError('email', true); });
        if (jenjangSelect) jenjangSelect.addEventListener('change', function () { if (this.value) clearFieldError('jenjang_pendidikan', true); updateAutoClassPreview(); });
        if (tempatInput) tempatInput.addEventListener('input', function () { if (this.value.trim()) clearFieldError('tempat_kursus_sebelumnya', true); });

        if (radioPernah) radioPernah.addEventListener('change', function () { clearFieldError('riwayat_kursus', false); toggleTempatKursus(); updateAutoClassPreview(); });
        if (radioBelum) radioBelum.addEventListener('change', function () { clearFieldError('riwayat_kursus', false); toggleTempatKursus(); updateAutoClassPreview(); });

        document.querySelectorAll('input[name="pilihan_hari"]').forEach(function (el) {
            el.addEventListener('change', function () { clearFieldError('pilihan_hari', false); syncJadwal(); updateAutoClassPreview(); });
        });
        document.querySelectorAll('input[name="pilihan_waktu"]').forEach(function (el) {
            el.addEventListener('change', function () { clearFieldError('pilihan_waktu', false); syncJadwal(); updateAutoClassPreview(); });
        });

        if (form) {
            form.addEventListener('submit', function (e) {
                if (!validateStep(1)) { e.preventDefault(); goToStep(1); validateStep(1); return; }
                if (!validateStep(2)) { e.preventDefault(); goToStep(2); validateStep(2); return; }
                if (!validateStep(3)) { e.preventDefault(); return; }
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
                }
            });
        }

        toggleTempatKursus();
        syncJadwal();
        updateAutoClassPreview();
        goToStep(currentStep);
    })();
</script>
</body>
</html>
