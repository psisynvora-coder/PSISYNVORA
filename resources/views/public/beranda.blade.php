<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Beranda — International English Course Parepare</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --iec-green-dark: #05472E;
            --iec-green: #097A4A;
            --iec-green-mid: #0E8F58;
            --iec-green-soft: #E9F4EC;
            --iec-bg-cream: #F6FBF8;
            --iec-footer-bg: #03261A;
            --iec-orange: #F09A0A;
            --iec-orange-hover: #D98600;
            --iec-wa: #22C55E;
            --iec-wa-hover: #16A34A;
            --iec-text: #0F231A;
            --iec-muted: #52675D;
            --iec-border: #DCEAE1;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: var(--iec-text);
            background-color: var(--iec-bg-cream);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* A. STICKY WHITE NAVBAR */
        .iec-nav {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #E6F0EA;
            padding: 0.78rem 0;
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .iec-nav-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none;
            color: var(--iec-text);
        }

        .iec-nav-brand img {
            width: 38px;
            height: 38px;
            object-fit: contain;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .iec-nav-brand-name {
            font-size: 1.02rem;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.015em;
            color: var(--iec-text);
        }

        .iec-nav-brand-sub {
            display: block;
            font-size: 0.72rem;
            font-weight: 500;
            color: var(--iec-muted);
            margin-top: 1px;
        }

        .iec-nav-link {
            font-size: 0.88rem;
            font-weight: 600;
            color: #274034 !important;
            padding: 0.45rem 0.85rem !important;
            border-radius: 8px;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .iec-nav-link:hover,
        .iec-nav-link:focus {
            color: var(--iec-green) !important;
            background-color: #F0F9F3;
        }

        .btn-iec-orange {
            background-color: var(--iec-orange);
            border: 1px solid var(--iec-orange);
            color: #1A1405;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 0.56rem 1.45rem;
            border-radius: 999px;
            transition: background-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
        }

        .btn-iec-orange:hover,
        .btn-iec-orange:focus {
            background-color: var(--iec-orange-hover);
            border-color: var(--iec-orange-hover);
            color: #1A1405;
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(240, 154, 10, 0.28);
        }

        .btn-iec-wa {
            background-color: var(--iec-wa);
            border: 1px solid var(--iec-wa);
            color: #052E16;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 0.56rem 1.35rem;
            border-radius: 999px;
            transition: background-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
        }

        .btn-iec-wa:hover,
        .btn-iec-wa:focus {
            background-color: var(--iec-wa-hover);
            border-color: var(--iec-wa-hover);
            color: #FFFFFF;
            transform: translateY(-1px);
        }

        .btn-iec-ghost-light {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.32);
            color: #FFFFFF;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 0.56rem 1.25rem;
            border-radius: 999px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            transition: background-color 0.15s ease;
        }

        .btn-iec-ghost-light:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #FFFFFF;
        }

        /* B. HERO SECTION */
        .iec-hero {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #043D27 0%, #07633E 52%, #0E8F58 100%);
            color: #FFFFFF;
            padding: 4.25rem 0 4.5rem;
        }

        .iec-hero::before {
            content: '';
            position: absolute;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(74, 222, 128, 0.16) 0%, rgba(74, 222, 128, 0) 70%);
            top: -110px;
            right: -90px;
            pointer-events: none;
        }

        .iec-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #DCFCE7;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.36rem 0.9rem;
            border-radius: 999px;
            margin-bottom: 1.25rem;
        }

        .iec-hero-title {
            font-size: clamp(2.1rem, 4.4vw, 3.35rem);
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.03em;
            color: #FFFFFF;
            margin-bottom: 1.1rem;
        }

        .iec-hero-desc {
            font-size: 1rem;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.88);
            max-width: 510px;
            margin-bottom: 1.7rem;
        }

        .iec-hero-checks {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem 1.35rem;
            margin-top: 1.35rem;
            font-size: 0.84rem;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.92);
        }

        .iec-hero-checks span {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .iec-hero-checks i {
            color: #4ADE80;
        }

        .iec-hero-photo-wrap {
            position: relative;
            max-width: 520px;
            margin-left: auto;
        }

        .iec-hero-photo-frame {
            border-radius: 22px;
            overflow: hidden;
            border: 3px solid rgba(255, 255, 255, 0.18);
            box-shadow: 0 24px 54px rgba(2, 32, 20, 0.35);
            background: rgba(255, 255, 255, 0.08);
            aspect-ratio: 16 / 11;
        }

        .iec-hero-photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* C. STATISTIK BAR */
        .iec-stats-band {
            background-color: #043824;
            color: #FFFFFF;
            padding: 2.25rem 0;
            border-top: 1px solid rgba(255, 255, 255, 0.07);
        }

        .iec-stat-num {
            font-size: clamp(1.7rem, 3vw, 2.25rem);
            font-weight: 800;
            color: #4ADE80;
            line-height: 1.15;
            margin-bottom: 0.2rem;
        }

        .iec-stat-label {
            font-size: 0.84rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.92);
        }

        .iec-stat-sub {
            font-size: 0.74rem;
            color: rgba(255, 255, 255, 0.65);
            margin-top: 2px;
        }

        /* SECTIONS SHARED */
        .iec-section {
            padding: 4.5rem 0;
        }

        .iec-section--cream {
            background-color: var(--iec-bg-cream);
        }

        .iec-section--mint {
            background-color: var(--iec-green-soft);
        }

        .iec-section-title {
            font-size: clamp(1.55rem, 2.8vw, 2.05rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--iec-text);
            margin-bottom: 0.5rem;
        }

        .iec-section-sub {
            font-size: 0.94rem;
            color: var(--iec-muted);
            line-height: 1.6;
            max-width: 560px;
        }

        /* D. KEUNGGULAN CARDS */
        .iec-feature-card {
            background: #FFFFFF;
            border: 1px solid var(--iec-border);
            border-radius: 16px;
            padding: 1.5rem;
            height: 100%;
            box-shadow: 0 4px 16px rgba(15, 35, 26, 0.03);
            transition: transform 0.16s ease, box-shadow 0.16s ease;
        }

        .iec-feature-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(15, 35, 26, 0.06);
        }

        .iec-feature-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 1rem;
        }

        .iec-feature-card h3 {
            font-size: 1rem;
            font-weight: 800;
            color: var(--iec-text);
            margin-bottom: 0.45rem;
        }

        .iec-feature-card p {
            font-size: 0.85rem;
            color: var(--iec-muted);
            line-height: 1.6;
            margin-bottom: 0;
        }

        /* E. PILIHAN KELAS & BIAYA */
        .iec-class-card {
            background: #FFFFFF;
            border: 1px solid var(--iec-border);
            border-top: 4px solid var(--card-accent, #097A4A);
            border-radius: 18px;
            padding: 1.45rem 1.35rem 1.35rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 6px 20px rgba(15, 35, 26, 0.04);
            transition: transform 0.16s ease, box-shadow 0.16s ease;
        }

        .iec-class-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px rgba(15, 35, 26, 0.08);
        }

        .iec-class-pill {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.24rem 0.68rem;
            border-radius: 999px;
            color: #FFFFFF;
            background-color: var(--card-accent, #097A4A);
        }

        .iec-class-name {
            font-size: 1.22rem;
            font-weight: 800;
            color: var(--iec-text);
            margin: 0.85rem 0 0.9rem;
        }

        .iec-price-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.86rem;
            padding: 0.45rem 0;
            border-bottom: 1px dashed #E5EFE9;
        }

        .iec-price-row:last-of-type {
            border-bottom: 0;
        }

        .iec-class-btn {
            margin-top: auto;
            padding-top: 1rem;
        }

        .iec-class-btn a {
            display: block;
            width: 100%;
            text-align: center;
            padding: 0.6rem 1rem;
            border-radius: 999px;
            font-size: 0.86rem;
            font-weight: 700;
            text-decoration: none;
            color: #FFFFFF;
            background-color: var(--card-accent, #097A4A);
            transition: opacity 0.15s ease, transform 0.15s ease;
        }

        .iec-class-btn a:hover {
            opacity: 0.92;
            transform: translateY(-1px);
            color: #FFFFFF;
        }

        /* F. JADWAL BELAJAR */
        .iec-schedule-card {
            background: #FFFFFF;
            border: 1px solid var(--iec-border);
            border-radius: 18px;
            padding: 1.5rem;
            height: 100%;
            box-shadow: 0 4px 16px rgba(15, 35, 26, 0.03);
        }

        .iec-schedule-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #EDF8F1;
            color: var(--iec-green);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        .iec-session-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            background: #F6FBF8;
            border: 1px solid #E2EEE7;
            border-radius: 12px;
            padding: 0.72rem 1rem;
            font-size: 0.88rem;
        }

        .iec-session-tag {
            font-size: 0.74rem;
            font-weight: 700;
            color: var(--iec-muted);
            margin-right: 0.4rem;
        }

        .iec-session-time {
            font-weight: 800;
            color: var(--iec-green);
            white-space: nowrap;
        }

        /* G. KETENTUAN PENDAFTARAN & BELAJAR */
        .iec-rule-card {
            background: #FFFFFF;
            border: 1px solid var(--iec-border);
            border-radius: 14px;
            padding: 1.15rem 1.3rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            box-shadow: 0 3px 12px rgba(15, 35, 26, 0.025);
        }

        .iec-rule-num {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: var(--iec-orange);
            color: #1A1405;
            font-weight: 800;
            font-size: 0.86rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .iec-rule-notice {
            background: #FFFDF7;
            border: 1.5px solid var(--iec-orange);
            border-radius: 14px;
            padding: 1rem 1.3rem;
            font-size: 0.88rem;
            color: var(--iec-text);
        }

        /* TENTANG KAMI */
        .iec-about-card {
            background: #FFFFFF;
            border: 1px solid var(--iec-border);
            border-radius: 18px;
            padding: 1.35rem 1.5rem;
            box-shadow: 0 4px 16px rgba(15, 35, 26, 0.03);
        }

        .iec-about-row {
            padding: 0.8rem 0;
            border-bottom: 1px solid #EDF4EF;
        }

        .iec-about-row:first-child {
            padding-top: 0.15rem;
        }

        .iec-about-row:last-child {
            padding-bottom: 0.15rem;
            border-bottom: 0;
        }

        .iec-about-label {
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--iec-muted);
            margin-bottom: 2px;
        }

        .iec-about-val {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--iec-text);
        }

        .btn-iec-green-pill {
            background-color: var(--iec-green);
            border: 1px solid var(--iec-green);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 0.62rem 1.5rem;
            border-radius: 999px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            transition: background-color 0.15s ease, transform 0.15s ease;
        }

        .btn-iec-green-pill:hover {
            background-color: var(--iec-green-dark);
            border-color: var(--iec-green-dark);
            color: #FFFFFF;
            transform: translateY(-1px);
        }

        /* H. CARA MENDAFTAR */
        .iec-step-card {
            background: #FFFFFF;
            border: 1px solid var(--iec-border);
            border-radius: 18px;
            padding: 1.85rem 1.5rem;
            text-align: center;
            height: 100%;
            box-shadow: 0 4px 16px rgba(15, 35, 26, 0.03);
        }

        .iec-step-num {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background-color: var(--iec-green);
            color: #FFFFFF;
            font-weight: 800;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        /* I. CTA BOX */
        .iec-cta-box {
            background: linear-gradient(135deg, #04462D 0%, #087246 100%);
            border-radius: 22px;
            padding: 3.1rem 1.75rem;
            text-align: center;
            color: #FFFFFF;
            box-shadow: 0 18px 40px rgba(4, 70, 45, 0.18);
        }

        .iec-cta-box h2 {
            font-size: clamp(1.5rem, 3vw, 2.05rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            margin-bottom: 0.55rem;
        }

        .iec-cta-box p {
            font-size: 0.94rem;
            color: rgba(255, 255, 255, 0.86);
            margin-bottom: 1.55rem;
        }

        /* J. FOOTER */
        .iec-footer-dark {
            background-color: var(--iec-footer-bg);
            color: rgba(255, 255, 255, 0.78);
            padding: 2rem 0;
            font-size: 0.82rem;
        }

        .iec-footer-dark a {
            color: rgba(255, 255, 255, 0.86);
            text-decoration: none;
        }

        .iec-footer-dark a:hover {
            color: #4ADE80;
        }

        /* FLOATING WHATSAPP PILL */
        .iec-wa-pill-float {
            position: fixed;
            right: 20px;
            bottom: 20px;
            z-index: 1040;
            background: var(--iec-wa);
            color: #052E16;
            font-weight: 700;
            font-size: 0.84rem;
            padding: 0.62rem 1.1rem;
            border-radius: 999px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            box-shadow: 0 10px 26px rgba(15, 35, 26, 0.22);
            transition: transform 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }

        .iec-wa-pill-float:hover {
            background: var(--iec-wa-hover);
            color: #FFFFFF;
            transform: translateY(-2px);
        }

        @media (max-width: 991.98px) {
            .iec-hero {
                padding: 3rem 0 3.25rem;
            }

            .iec-hero-photo-wrap {
                margin: 1.5rem auto 0;
            }
        }

        @media (max-width: 575.98px) {
            .iec-section {
                padding: 3.25rem 0;
            }

            .iec-hero-actions .btn-iec-orange,
            .iec-hero-actions .btn-iec-wa,
            .iec-hero-actions .btn-iec-ghost-light {
                width: 100%;
            }

            .iec-wa-pill-float span {
                display: none;
            }

            .iec-wa-pill-float {
                width: 48px;
                height: 48px;
                padding: 0;
                justify-content: center;
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
@php
    $waRaw = (string) config('iec_payment.office.whatsapp', '6282293259049');
    $waNumber = preg_replace('/[^0-9]/', '', $waRaw);
    $waText = rawurlencode('Halo IEC Parepare, saya ingin bertanya mengenai informasi kursus bahasa Inggris.');
    $waUrl = $waNumber !== '' ? "https://wa.me/{$waNumber}?text={$waText}" : null;

    $officeAddress = (string) config('iec_payment.office.address', 'Jln. H. Agussalim No. 150, Kota Parepare, Sulawesi Selatan');
    $officeHours = (string) config('iec_payment.office.hours', 'Senin – Sabtu, 14.30 – 20.30 WITA');

    $configPrograms = config('iec_payment.programs', []);
    $programCards = [
        [
            'key' => 'Children',
            'nama' => 'Children',
            'accent' => '#097A4A',
            'daftar' => (int) ($configPrograms['Children']['biaya_pendaftaran'] ?? 265000),
            'bulanan' => (int) ($configPrograms['Children']['biaya_kursus'] ?? 205000),
        ],
        [
            'key' => 'Elementary',
            'nama' => 'Elementary',
            'accent' => '#E58E09',
            'daftar' => (int) ($configPrograms['Elementary']['biaya_pendaftaran'] ?? 270000),
            'bulanan' => (int) ($configPrograms['Elementary']['biaya_kursus'] ?? 210000),
        ],
        [
            'key' => 'Intermediate',
            'nama' => 'Intermediate',
            'accent' => '#2563EB',
            'daftar' => (int) ($configPrograms['Intermediate']['biaya_pendaftaran'] ?? 275000),
            'bulanan' => (int) ($configPrograms['Intermediate']['biaya_kursus'] ?? 215000),
        ],
        [
            'key' => 'Conversation',
            'nama' => 'Conversation',
            'accent' => '#7C3AED',
            'daftar' => (int) ($configPrograms['Conversation']['biaya_pendaftaran'] ?? 295000),
            'bulanan' => (int) ($configPrograms['Conversation']['biaya_kursus'] ?? 220000),
        ],
    ];
@endphp

<!-- A. NAVBAR -->
<nav class="navbar navbar-expand-lg iec-nav" aria-label="Navigasi Utama">
    <div class="container">
        <a class="iec-nav-brand" href="{{ route('beranda') }}">
            <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC Parepare">
            <span>
                <span class="iec-nav-brand-name">International English Course</span>
                <span class="iec-nav-brand-sub">Parepare &middot; Kursus Bahasa Inggris</span>
            </span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#berandaNav" aria-controls="berandaNav" aria-expanded="false" aria-label="Buka menu navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="berandaNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1 mt-3 mt-lg-0">
                <li class="nav-item"><a class="nav-link iec-nav-link" href="#keunggulan">Keunggulan</a></li>
                <li class="nav-item"><a class="nav-link iec-nav-link" href="#kelas-biaya">Kelas &amp; Biaya</a></li>
                <li class="nav-item"><a class="nav-link iec-nav-link" href="#jadwal-belajar">Jadwal</a></li>
                <li class="nav-item"><a class="nav-link iec-nav-link" href="#aturan">Aturan</a></li>
                <li class="nav-item"><a class="nav-link iec-nav-link" href="#tentang-kami">Tentang Kami</a></li>
                <li class="nav-item"><a class="nav-link iec-nav-link" href="#cara-daftar">Cara Daftar</a></li>
                <li class="nav-item"><a class="nav-link iec-nav-link" href="{{ route('iec.login') }}">Masuk</a></li>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                    <a class="btn-iec-orange w-100" href="{{ route('pendaftaran') }}">Daftar</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main>
    <!-- B. HERO SECTION -->
    <section class="iec-hero">
        <div class="container position-relative" style="z-index: 2;">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <div class="iec-hero-badge">
                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
                        <span>Lembaga kursus bahasa Inggris di Kota Parepare</span>
                    </div>

                    <h1 class="iec-hero-title">
                        Berani bicara bahasa Inggris, mulai dari sini.
                    </h1>

                    <p class="iec-hero-desc">
                        Dari anak SD sampai profesional: belajar langsung berbicara bersama pengajar sarjana pendidikan bahasa Inggris di kelas kecil yang nyaman dan terarah.
                    </p>

                    <div class="iec-hero-actions d-flex flex-wrap align-items-center gap-2 gap-sm-3">
                        <a href="{{ route('pendaftaran') }}" class="btn-iec-orange">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                            <span>Daftar Sekarang</span>
                        </a>
                        <a href="{{ route('iec.login') }}" class="btn-iec-ghost-light">
                            <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                            <span>Masuk Akun</span>
                        </a>
                        @if($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn-iec-wa">
                                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                <span>Chat WhatsApp</span>
                            </a>
                        @endif
                    </div>

                    <div class="iec-hero-checks">
                        <span><i class="bi bi-check-lg" aria-hidden="true"></i>Pengajar sarjana</span>
                        <span><i class="bi bi-check-lg" aria-hidden="true"></i>Maks. 13 siswa per kelas</span>
                        <span><i class="bi bi-check-lg" aria-hidden="true"></i>Sertifikat resmi IEC</span>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="iec-hero-photo-wrap">
                        <div class="iec-hero-photo-frame">
                            <img src="{{ asset('images/hero-1.jpg') }}" alt="Kegiatan belajar bahasa Inggris siswa International English Course Parepare">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- C. STATISTIK IEC (DATA TERVERIFIKASI SISTEM) -->
    <section class="iec-stats-band" aria-label="Ringkasan Program IEC">
        <div class="container">
            <div class="row g-4 text-center">
                <div class="col-6 col-md-3">
                    <div class="iec-stat-num">4</div>
                    <div class="iec-stat-label">Program Kursus</div>
                    <div class="iec-stat-sub">Children hingga Conversation</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="iec-stat-num">8</div>
                    <div class="iec-stat-label">Jenjang Level</div>
                    <div class="iec-stat-sub">Level 1 &amp; Level 2 per kategori</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="iec-stat-num">Maks. 13</div>
                    <div class="iec-stat-label">Siswa per Kelas</div>
                    <div class="iec-stat-sub">Belajar lebih fokus &amp; kondusif</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="iec-stat-num">90 Menit</div>
                    <div class="iec-stat-label">Durasi Pertemuan</div>
                    <div class="iec-stat-sub">3&times; pertemuan per minggu</div>
                </div>
            </div>
        </div>
    </section>

    <!-- D. KEUNGGULAN IEC -->
    <section id="keunggulan" class="iec-section iec-section--cream">
        <div class="container">
            <div class="mb-4 mb-lg-5">
                <h2 class="iec-section-title">Kenapa Belajar di IEC?</h2>
                <p class="iec-section-sub mb-0">
                    Kami tidak hanya mengajarkan teori, tetapi membangun kepercayaan diri dan kelancaran berkomunikasi dalam bahasa Inggris.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="iec-feature-card">
                        <div class="iec-feature-icon" style="background: #ECFDF5; color: #047857;">
                            <i class="bi bi-mortarboard-fill" aria-hidden="true"></i>
                        </div>
                        <h3>Pengajar Sarjana yang Sabar</h3>
                        <p>Lulusan pendidikan bahasa Inggris yang membimbing secara bertahap dari dasar hingga siswa berani berbicara aktif.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="iec-feature-card">
                        <div class="iec-feature-icon" style="background: #EFF6FF; color: #1D4ED8;">
                            <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
                        </div>
                        <h3>Kurikulum Terstruktur</h3>
                        <p>Materi disesuaikan dengan jenjang usia dan kemampuan, dari kosakata dasar hingga percakapan aktif.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="iec-feature-card">
                        <div class="iec-feature-icon" style="background: #F5F3FF; color: #6D28D9;">
                            <i class="bi bi-people-fill" aria-hidden="true"></i>
                        </div>
                        <h3>Kelas Kecil (Maks. 13 Siswa)</h3>
                        <p>Jumlah peserta dibatasi maksimal 13 siswa per kelompok jadwal agar interaksi dan perhatian pengajar tetap optimal.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="iec-feature-card">
                        <div class="iec-feature-icon" style="background: #ECFEFF; color: #0E7490;">
                            <i class="bi bi-building-check" aria-hidden="true"></i>
                        </div>
                        <h3>Fasilitas Belajar Nyaman</h3>
                        <p>Ruang kelas ber-AC, modul panduan belajar, sarana audio-visual, dan suasana kelas yang interaktif.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="iec-feature-card">
                        <div class="iec-feature-icon" style="background: #F0FDF4; color: #15803D;">
                            <i class="bi bi-laptop" aria-hidden="true"></i>
                        </div>
                        <h3>Pantau Lewat Portal Siswa</h3>
                        <p>Calon siswa dapat memantau status pendaftaran, penawaran jadwal, pembayaran, dan posisi antrean secara transparan.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="iec-feature-card">
                        <div class="iec-feature-icon" style="background: #FFFBEB; color: #B45309;">
                            <i class="bi bi-award-fill" aria-hidden="true"></i>
                        </div>
                        <h3>Sertifikat Kelulusan</h3>
                        <p>Siswa yang menyelesaikan pembelajaran dan lulus ujian evaluasi level memperoleh sertifikat resmi IEC sesuai ketentuan.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- E. PILIHAN KELAS DAN BIAYA -->
    <section id="kelas-biaya" class="iec-section iec-section--mint">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 mb-lg-5">
                <div>
                    <h2 class="iec-section-title">Pilihan Kelas &amp; Biaya</h2>
                    <p class="iec-section-sub mb-0">
                        Biaya pendaftaran dibayar satu kali, dan biaya kursus dibayar setiap bulan. Setiap kategori terdiri dari Level 1 &amp; Level 2.
                    </p>
                </div>
                <a href="{{ route('informasi-kelas') }}" class="text-decoration-none fw-bold" style="color: var(--iec-green); font-size: 0.9rem;">
                    Lihat rincian lengkap <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>

            <div class="row g-4">
                @foreach($programCards as $prog)
                    <div class="col-sm-6 col-lg-3">
                        <div class="iec-class-card" style="--card-accent: {{ $prog['accent'] }};">
                            <div>
                                <span class="iec-class-pill">Level 1 &amp; 2</span>
                            </div>
                            <h3 class="iec-class-name">{{ $prog['nama'] }}</h3>

                            <div class="iec-price-row">
                                <span style="color: var(--iec-muted);">Pendaftaran</span>
                                <strong style="color: var(--iec-text);">Rp {{ number_format($prog['daftar'], 0, ',', '.') }}</strong>
                            </div>
                            <div class="iec-price-row">
                                <span style="color: var(--iec-muted);">Kursus / bulan</span>
                                <strong style="color: var(--iec-text);">Rp {{ number_format($prog['bulanan'], 0, ',', '.') }}</strong>
                            </div>

                            <div class="iec-class-btn">
                                <a href="{{ route('pendaftaran') }}">Daftar</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- F. JADWAL BELAJAR -->
    <section id="jadwal-belajar" class="iec-section iec-section--cream">
        <div class="container">
            <div class="mb-4 mb-lg-5">
                <h2 class="iec-section-title">Jadwal Belajar</h2>
                <p class="iec-section-sub mb-0">
                    Pilih satu kelompok hari dan satu sesi yang paling cocok dengan rutinitas Anda saat mendaftar.
                </p>
            </div>

            <div class="row g-4">
                @foreach([
                    ['hari' => 'Senin, Rabu & Jumat', 'sub' => 'Kelompok Hari A · 3× per minggu'],
                    ['hari' => 'Selasa, Kamis & Sabtu', 'sub' => 'Kelompok Hari B · 3× per minggu'],
                ] as $group)
                    <div class="col-lg-6">
                        <div class="iec-schedule-card">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="iec-schedule-icon"><i class="bi bi-calendar2-week-fill" aria-hidden="true"></i></div>
                                <div>
                                    <h3 class="fw-bold mb-0" style="font-size: 1.08rem;">{{ $group['hari'] }}</h3>
                                    <div style="font-size: 0.82rem; color: var(--iec-muted);">{{ $group['sub'] }}</div>
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-2">
                                <div class="iec-session-row">
                                    <div><span class="iec-session-tag">Sesi 1</span><strong>Sore A</strong></div>
                                    <span class="iec-session-time">15.00 – 16.30</span>
                                </div>
                                <div class="iec-session-row">
                                    <div><span class="iec-session-tag">Sesi 2</span><strong>Sore B</strong></div>
                                    <span class="iec-session-time">16.30 – 18.00</span>
                                </div>
                                <div class="iec-session-row">
                                    <div><span class="iec-session-tag">Sesi 3</span><strong>Malam</strong></div>
                                    <span class="iec-session-time">19.00 – 20.30</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="mt-3 mb-0" style="font-size: 0.82rem; color: var(--iec-muted);">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                Durasi pembelajaran 90 menit per pertemuan. Maksimal 13 siswa per kelompok jadwal.
            </p>
        </div>
    </section>

    <!-- G. KETENTUAN PENDAFTARAN & BELAJAR -->
    <section id="aturan" class="iec-section iec-section--mint">
        <div class="container">
            <div class="mb-4">
                <h2 class="iec-section-title">Ketentuan pendaftaran &amp; belajar</h2>
                <p class="iec-section-sub mb-0">
                    Mohon pahami ketentuan berikut sebelum mendaftar agar proses pembelajaran berjalan lancar.
                </p>
            </div>

            <div class="d-flex flex-column gap-3 mb-4">
                <div class="iec-rule-card">
                    <span class="iec-rule-num">1</span>
                    <div>
                        <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Mendaftar Saat Kelas Sudah Berjalan</h3>
                        <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                            Masuk ke kelas berjalan hanya dibuka selama kelas berjalan kurang dari 2 bulan (kelas berjalan &ge; 2 bulan otomatis ditutup). Materi yang sudah lewat tidak diulang, sehingga siswa harus siap mengikuti pembelajaran berjalan.
                        </p>
                    </div>
                </div>

                <div class="iec-rule-card">
                    <span class="iec-rule-num">2</span>
                    <div>
                        <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Tes Penempatan Wajib bagi yang Pernah Kursus</h3>
                        <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                            Calon siswa yang sudah pernah kursus bahasa Inggris sebelumnya wajib mengikuti tes penempatan offline. Penentuan level kelas mengikuti hasil tes dari Owner, bukan permintaan pribadi.
                        </p>
                    </div>
                </div>

                <div class="iec-rule-card">
                    <span class="iec-rule-num">3</span>
                    <div>
                        <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Pemula dan Siswa SD Tidak Perlu Tes</h3>
                        <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                            Pemula yang belum pernah kursus otomatis ditempatkan di Children Level 1 (untuk siswa SD) atau Elementary Level 1 (untuk SMP, SMA, mahasiswa, dan umum).
                        </p>
                    </div>
                </div>

                <div class="iec-rule-card">
                    <span class="iec-rule-num">4</span>
                    <div>
                        <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Satu Jadwal, Kuota 5&ndash;13 Siswa &amp; Antrean</h3>
                        <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                            Setiap siswa memilih satu kelompok hari dan satu sesi (maksimal 13 siswa per kelas). Jika jadwal belum tersedia, pendaftar masuk Daftar Minat hingga terkumpul minimal 5 siswa untuk pembukaan kelas baru. Urutan penempatan dari Waiting List Resmi ditentukan berdasarkan kriteria prioritas sistem dan dapat dipantau lewat portal siswa.
                        </p>
                    </div>
                </div>

                <div class="iec-rule-card">
                    <span class="iec-rule-num">5</span>
                    <div>
                        <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Biaya &amp; Pembayaran</h3>
                        <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                            Biaya pendaftaran dibayar sekali di awal, dan biaya kursus dibayar setiap bulan sesuai program. Pembayaran (DP atau Lunas) dilakukan setelah jadwal/kelas tersedia dan dikonfirmasi, lalu diverifikasi oleh Admin dan Owner.
                        </p>
                    </div>
                </div>
            </div>

            <div class="iec-rule-notice">
                <strong>Dengan mendaftar</strong>, Anda dianggap sudah membaca dan menyetujui seluruh aturan di atas.
            </div>
        </div>
    </section>

    <!-- TENTANG KAMI -->
    <section id="tentang-kami" class="iec-section iec-section--cream">
        <div class="container">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <h2 class="iec-section-title">Tentang kami</h2>
                    <p class="fw-semibold mb-3" style="font-size: 0.95rem; color: var(--iec-green);">
                        International English Course (IEC) Parepare
                    </p>
                    <p style="font-size: 0.92rem; color: var(--iec-muted); line-height: 1.7;">
                        IEC adalah lembaga kursus bahasa Inggris di Kota Parepare yang melayani peserta dari usia SD hingga mahasiswa dan masyarakat umum melalui 4 program kursus dan 8 jenjang level yang tersusun bertahap.
                    </p>
                    <p class="mb-4" style="font-size: 0.92rem; color: var(--iec-muted); line-height: 1.7;">
                        Fokus pembelajaran kami sederhana: membantu siswa berani dan lancar berkomunikasi dalam bahasa Inggris, dibimbing oleh pengajar lulusan sarjana pendidikan bahasa Inggris di dalam kelas kecil yang nyaman.
                    </p>
                    <a href="{{ route('pendaftaran') }}" class="btn-iec-green-pill">Mulai daftar</a>
                </div>

                <div class="col-lg-6">
                    <div class="iec-about-card">
                        <div class="iec-about-row">
                            <div class="iec-about-label">Alamat</div>
                            <div class="iec-about-val">{{ $officeAddress }}</div>
                        </div>
                        <div class="iec-about-row">
                            <div class="iec-about-label">Jam buka</div>
                            <div class="iec-about-val">{{ $officeHours }}</div>
                        </div>
                        <div class="iec-about-row">
                            <div class="iec-about-label">WhatsApp</div>
                            <div class="iec-about-val">
                                @if($waUrl)
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none" style="color: var(--iec-green);">+62 822-9325-9049</a>
                                @else
                                    +62 822-9325-9049
                                @endif
                            </div>
                        </div>
                        <div class="iec-about-row">
                            <div class="iec-about-label">Instagram</div>
                            <div class="iec-about-val">@iec.parepare</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- H. CARA MENDAFTAR -->
    <section id="cara-daftar" class="iec-section iec-section--mint">
        <div class="container">
            <div class="text-center mx-auto mb-4 mb-lg-5" style="max-width: 520px;">
                <h2 class="iec-section-title">Cara Mendaftar</h2>
                <p class="iec-section-sub mx-auto mb-0">
                    Hanya tiga langkah praktis untuk memulai belajar bahasa Inggris di IEC Parepare.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="iec-step-card">
                        <div class="iec-step-num">1</div>
                        <h3 class="fw-bold mb-2" style="font-size: 1.02rem;">Isi Data Diri</h3>
                        <p class="mb-0" style="font-size: 0.86rem; color: var(--iec-muted); line-height: 1.6;">
                            Calon siswa mengisi formulir pendaftaran online melalui sistem registrasi IEC.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="iec-step-card">
                        <div class="iec-step-num">2</div>
                        <h3 class="fw-bold mb-2" style="font-size: 1.02rem;">Pilih Jadwal</h3>
                        <p class="mb-0" style="font-size: 0.86rem; color: var(--iec-muted); line-height: 1.6;">
                            Calon siswa memilih satu jadwal belajar yang tersedia sesuai kebutuhan dan rutinitas.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="iec-step-card">
                        <div class="iec-step-num">3</div>
                        <h3 class="fw-bold mb-2" style="font-size: 1.02rem;">Pantau Status</h3>
                        <p class="mb-0" style="font-size: 0.86rem; color: var(--iec-muted); line-height: 1.6;">
                            Calon siswa memantau perkembangan pendaftaran, penawaran kelas, dan antrean melalui akun siswa.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- I. CALL TO ACTION -->
    <section class="iec-section iec-section--cream">
        <div class="container">
            <div class="iec-cta-box">
                <h2>Siap mulai belajar bulan ini?</h2>
                <p>Kelas dibatasi maksimal 13 siswa per kelompok. Daftarkan diri Anda sekarang melalui sistem IEC.</p>
                <div class="d-flex flex-wrap justify-content-center align-items-center gap-3">
                    <a href="{{ route('pendaftaran') }}" class="btn-iec-orange">Daftar Sekarang</a>
                    @if($waUrl)
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn-iec-wa">
                            <i class="bi bi-whatsapp" aria-hidden="true"></i>
                            <span>Tanya melalui WhatsApp</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</main>

<!-- J. FOOTER -->
<footer class="iec-footer-dark">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
            <div>
                <strong class="text-white">&copy; {{ date('Y') }} International English Course Parepare</strong>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
                <span><i class="bi bi-geo-alt-fill text-success me-1" aria-hidden="true"></i>{{ $officeAddress }}</span>
                <span class="d-none d-md-inline">&middot;</span>
                <span>{{ $officeHours }}</span>
                @if($waUrl)
                    <span class="d-none d-md-inline">&middot;</span>
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-whatsapp text-success me-1" aria-hidden="true"></i>+62 822-9325-9049
                    </a>
                @endif
                <span class="d-none d-md-inline">&middot;</span>
                <span>@iec.parepare</span>
            </div>
        </div>
    </div>
</footer>

@if($waUrl)
    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="iec-wa-pill-float" aria-label="Chat WhatsApp IEC">
        <i class="bi bi-whatsapp" aria-hidden="true"></i>
        <span>Chat WhatsApp</span>
    </a>
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function () {
        const navCollapse = document.getElementById('berandaNav');
        if (!navCollapse) return;
        navCollapse.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (navCollapse.classList.contains('show')) {
                    const instance = bootstrap.Collapse.getInstance(navCollapse);
                    if (instance) instance.hide();
                }
            });
        });
    })();
</script>
</body>
</html>
