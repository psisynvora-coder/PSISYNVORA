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

        /* B. HERO SECTION & GLASSMORPHIC PHOTO COLLAGE */
        .iec-hero {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 76% 36%, rgba(16, 185, 129, 0.34) 0%, rgba(7, 99, 62, 0) 52%),
                radial-gradient(circle at 14% 20%, rgba(52, 211, 153, 0.18) 0%, rgba(4, 61, 39, 0) 44%),
                linear-gradient(135deg, #033522 0%, #065B3A 48%, #0C7E4F 100%);
            color: #FFFFFF;
            padding: 4.4rem 0 6.4rem;
        }

        .iec-hero::before,
        .iec-hero::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .iec-hero::before {
            width: 480px;
            height: 480px;
            border: 1.5px solid rgba(255, 255, 255, 0.08);
            background: radial-gradient(circle, rgba(74, 222, 128, 0.14) 0%, rgba(74, 222, 128, 0) 70%);
            top: -150px;
            right: -110px;
        }

        .iec-hero::after {
            width: 340px;
            height: 340px;
            border: 1.5px solid rgba(255, 255, 255, 0.06);
            background: radial-gradient(circle, rgba(16, 185, 129, 0.12) 0%, transparent 70%);
            bottom: -140px;
            left: -100px;
        }

        .iec-hero-deco {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 1;
        }

        .iec-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.13);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ECFDF5;
            font-size: 0.79rem;
            font-weight: 600;
            padding: 0.4rem 0.98rem;
            border-radius: 999px;
            margin-bottom: 1.3rem;
        }

        .iec-hero-badge-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #4ADE80;
            box-shadow: 0 0 0 3px rgba(74, 222, 128, 0.25);
            flex-shrink: 0;
        }

        .iec-hero-title {
            font-size: clamp(2.15rem, 4.4vw, 3.38rem);
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.03em;
            color: #FFFFFF;
            margin-bottom: 1.15rem;
        }

        .iec-hero-desc {
            font-size: 1rem;
            line-height: 1.68;
            color: rgba(255, 255, 255, 0.88);
            max-width: 515px;
            margin-bottom: 1.75rem;
        }

        .iec-hero-checks {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem 1.4rem;
            margin-top: 1.4rem;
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

        /* Glassmorphic Collage Stage */
        .iec-hero-collage {
            position: relative;
            max-width: 535px;
            margin: 0.5rem auto 0.5rem auto;
            padding: 22px 18px 24px 36px;
        }

        .iec-hero-glass-shell {
            position: relative;
            padding: 11px;
            border-radius: 22px;
            background: rgba(255, 255, 255, 0.13);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1.5px solid rgba(255, 255, 255, 0.28);
            box-shadow: 0 26px 56px rgba(2, 28, 17, 0.38);
        }

        .iec-hero-photo-frame {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            background: rgba(4, 48, 30, 0.5);
            aspect-ratio: 16 / 11.4;
        }

        .iec-hero-photo-frame .carousel,
        .iec-hero-photo-frame .carousel-inner,
        .iec-hero-photo-frame .carousel-item {
            width: 100%;
            height: 100%;
        }

        .iec-hero-photo-frame .carousel-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            cursor: zoom-in;
            transition: transform 0.6s ease;
        }

        .iec-hero-photo-frame:hover .carousel-item.active img {
            transform: scale(1.04);
        }

        /* Floating Mini Collage Cards */
        .iec-collage-mini {
            position: absolute;
            z-index: 5;
            padding: 5px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1.5px solid rgba(255, 255, 255, 0.48);
            box-shadow: 0 16px 34px rgba(2, 28, 17, 0.32);
            transition: transform 0.25s ease;
        }

        .iec-collage-mini:hover {
            transform: translateY(-4px) scale(1.03);
        }

        .iec-collage-mini img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 11px;
            display: block;
            cursor: zoom-in;
        }

        .iec-collage-mini--top {
            width: 124px;
            height: 112px;
            top: -12px;
            left: 16%;
        }

        .iec-collage-mini--left {
            width: 126px;
            height: 112px;
            bottom: 42px;
            left: -4px;
        }

        /* 3 Floating Glassmorphic Badges */
        .iec-float-chip {
            position: absolute;
            z-index: 6;
            display: inline-flex;
            align-items: center;
            gap: 0.42rem;
            padding: 0.42rem 0.88rem;
            border-radius: 999px;
            background: rgba(10, 56, 37, 0.62);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.34);
            color: #FFFFFF;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            white-space: nowrap;
            box-shadow: 0 10px 24px rgba(2, 26, 16, 0.28);
        }

        .iec-float-chip .chip-star {
            color: #FACC15;
            font-size: 0.82rem;
            line-height: 1;
        }

        .iec-float-chip .chip-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #FACC15;
            box-shadow: 0 0 0 3px rgba(250, 204, 21, 0.25);
            flex-shrink: 0;
        }

        .iec-float-chip--alumni {
            top: 22%;
            left: -6px;
        }

        .iec-float-chip--speaking {
            top: 14px;
            right: 26px;
        }

        .iec-float-chip--interactive {
            bottom: 56px;
            right: -6px;
        }

        .iec-hero-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 4;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.35);
            background: rgba(4, 55, 35, 0.55);
            backdrop-filter: blur(6px);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            cursor: pointer;
            opacity: 0.88;
            transition: background-color 0.18s ease, transform 0.18s ease, opacity 0.18s ease;
        }

        .iec-hero-nav-btn:hover {
            background: rgba(9, 122, 74, 0.92);
            opacity: 1;
            transform: translateY(-50%) scale(1.06);
        }

        .iec-hero-nav-btn--prev { left: 10px; }
        .iec-hero-nav-btn--next { right: 10px; }

        .iec-hero-dots {
            position: absolute;
            left: 50%;
            bottom: 10px;
            transform: translateX(-50%);
            z-index: 4;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 999px;
            background: rgba(4, 55, 35, 0.48);
            backdrop-filter: blur(6px);
        }

        .iec-hero-dots button {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            border: 0;
            padding: 0;
            background: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: width 0.22s ease, background-color 0.22s ease;
        }

        .iec-hero-dots button.active {
            width: 20px;
            background: #4ADE80;
        }

        .iec-lightbox-img {
            width: 100%;
            max-height: 78vh;
            object-fit: contain;
            border-radius: 14px;
            display: block;
        }

        /* C. FLOATING GLASSMORPHIC STATS BAR */
        .iec-stats-float-section {
            position: relative;
            z-index: 10;
            margin-top: -52px;
            padding-bottom: 1rem;
        }

        .iec-stats-glass {
            max-width: 1040px;
            margin: 0 auto;
            padding: 1.55rem 1.5rem;
            border-radius: 20px;
            background: linear-gradient(180deg, rgba(236, 250, 243, 0.82) 0%, rgba(255, 255, 255, 0.95) 62%);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(255, 255, 255, 0.82);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08), 0 4px 14px rgba(9, 122, 74, 0.05);
        }

        .iec-stat-col {
            position: relative;
            padding: 0.25rem 0.75rem;
        }

        @media (min-width: 768px) {
            .iec-stat-col:not(:last-child)::after {
                content: '';
                position: absolute;
                right: 0;
                top: 14%;
                height: 72%;
                width: 1px;
                background: linear-gradient(180deg, transparent, rgba(15, 35, 26, 0.12), transparent);
            }
        }

        .iec-stat-num {
            font-size: clamp(1.6rem, 2.7vw, 2.1rem);
            font-weight: 800;
            color: #0D9468;
            line-height: 1.15;
            letter-spacing: -0.02em;
            margin-bottom: 0.22rem;
        }

        .iec-stat-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: #0F231A;
        }

        .iec-stat-sub {
            font-size: 0.74rem;
            color: #64748B;
            margin-top: 2px;
        }

        /* SECTIONS SHARED */
        .iec-section {
            padding: 4.5rem 0;
        }

        .iec-section--cream {
            background-color: var(--iec-bg-cream);
        }

        .iec-section--white {
            background-color: #FFFFFF;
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

        /* D. KEUNGGULAN CARDS ("KENAPA BELAJAR DI IEC?") */
        .iec-keunggulan-section {
            background: linear-gradient(180deg, #F9FCFA 0%, #FFFFFF 100%);
            padding-top: 3.4rem;
            padding-bottom: 4.75rem;
        }

        .iec-feature-card {
            background: #FFFFFF;
            border: 1px solid #E6F0EA;
            border-top: 4px solid var(--feat-accent, #0D9468);
            border-radius: 16px;
            padding: 1.55rem 1.5rem;
            height: 100%;
            box-shadow: 0 8px 24px rgba(15, 35, 26, 0.045);
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease;
        }

        .iec-feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 34px rgba(15, 35, 26, 0.09);
        }

        .iec-feature-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.22rem;
            margin-bottom: 1.05rem;
            background: var(--feat-icon-bg, #ECFDF5);
            color: var(--feat-icon-color, #0D9468);
        }

        .iec-feature-card h3 {
            font-size: 1.02rem;
            font-weight: 800;
            color: #0F231A;
            margin-bottom: 0.48rem;
            letter-spacing: -0.01em;
        }

        .iec-feature-card p {
            font-size: 0.85rem;
            color: #5C6F65;
            line-height: 1.64;
            margin-bottom: 0;
        }

        @media (max-width: 767.98px) {
            .iec-hero {
                padding: 3.2rem 0 5.4rem;
            }
            .iec-hero-collage {
                padding: 14px 8px 18px 8px;
            }
            .iec-collage-mini--top,
            .iec-collage-mini--left {
                display: none;
            }
            .iec-float-chip--alumni {
                top: -10px;
                left: 10px;
            }
            .iec-float-chip--speaking {
                top: -10px;
                right: 10px;
            }
            .iec-float-chip--interactive {
                bottom: -10px;
                right: 14px;
            }
            .iec-stats-float-section {
                margin-top: -38px;
            }
        }

        /* E. PILIHAN KELAS & BIAYA */
        .iec-pricing-section {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #EFFAF3 0%, #F8FCF9 48%, #F3F9F5 100%);
        }

        .iec-pricing-section::before,
        .iec-pricing-section::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .iec-pricing-section::before {
            width: 340px;
            height: 340px;
            left: -120px;
            bottom: -120px;
            background: radial-gradient(circle, rgba(13, 148, 104, 0.08) 0%, rgba(13, 148, 104, 0.02) 65%, transparent 72%);
            border: 1.5px solid rgba(13, 148, 104, 0.11);
        }

        .iec-pricing-section::after {
            width: 380px;
            height: 380px;
            right: -130px;
            top: -130px;
            background: radial-gradient(circle, rgba(13, 148, 104, 0.07) 0%, rgba(37, 99, 235, 0.02) 65%, transparent 72%);
            border: 1.5px solid rgba(13, 148, 104, 0.1);
        }

        .iec-pricing-deco {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }

        .iec-pricing-container {
            position: relative;
            z-index: 1;
        }

        .iec-pricing-more-link {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.92rem;
            color: var(--iec-green);
            transition: color 0.18s ease, transform 0.18s ease;
        }

        .iec-pricing-more-link:hover {
            color: var(--iec-green-dark);
            transform: translateX(3px);
        }

        .iec-class-card {
            position: relative;
            background: linear-gradient(180deg, var(--card-top-tint, rgba(13, 148, 104, 0.06)) 0%, #FFFFFF 34%);
            border: 1px solid #E4EFE9;
            border-top: 5px solid var(--card-accent, #0D9468);
            border-radius: 20px;
            padding: 1.55rem 1.4rem 1.45rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 28px rgba(15, 35, 26, 0.055);
            transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.24s ease, border-color 0.24s ease;
        }

        .iec-class-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 18px 38px rgba(15, 35, 26, 0.1);
        }

        .iec-class-card--featured {
            border: 2px solid #2563EB;
            border-top: 2px solid #2563EB;
            background: linear-gradient(180deg, #EAF2FF 0%, #F6F9FF 24%, #FFFFFF 46%);
            box-shadow: 0 14px 36px rgba(37, 99, 235, 0.15);
        }

        .iec-class-card--featured:hover {
            transform: translateY(-6px);
            box-shadow: 0 22px 44px rgba(37, 99, 235, 0.22);
        }

        .iec-featured-badge {
            position: absolute;
            top: -14px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
            color: #FFFFFF;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 0.3rem 0.95rem;
            border-radius: 999px;
            white-space: nowrap;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.32);
            display: inline-flex;
            align-items: center;
            gap: 0.32rem;
            z-index: 2;
        }

        .iec-class-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.65rem;
            margin-bottom: 0.55rem;
        }

        .iec-class-pill {
            display: inline-block;
            font-size: 0.71rem;
            font-weight: 700;
            padding: 0.26rem 0.72rem;
            border-radius: 999px;
            color: #FFFFFF;
            background-color: var(--card-accent, #0D9468);
            letter-spacing: 0.01em;
        }

        .iec-class-name {
            font-size: 1.32rem;
            font-weight: 800;
            color: #10231B;
            margin: 0.72rem 0 0;
            letter-spacing: -0.015em;
            line-height: 1.2;
        }

        .iec-class-illus {
            width: 74px;
            height: 74px;
            flex-shrink: 0;
            margin-top: -0.2rem;
            margin-right: -0.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            filter: drop-shadow(0 6px 10px rgba(15, 35, 26, 0.08));
        }

        .iec-class-illus svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .iec-monthly-price {
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 0.3rem;
            margin: 0.35rem 0 0.85rem;
        }

        .iec-monthly-amount {
            font-size: 1.65rem;
            font-weight: 800;
            color: var(--card-accent, #0D9468);
            letter-spacing: -0.025em;
            line-height: 1.15;
        }

        .iec-monthly-unit {
            font-size: 0.82rem;
            font-weight: 600;
            color: #64748B;
        }

        .iec-reg-pill {
            background-color: var(--card-pill-bg, #EAF7F1);
            border: 1px solid var(--card-pill-border, rgba(13, 148, 104, 0.14));
            border-radius: 10px;
            padding: 0.48rem 0.75rem;
            font-size: 0.78rem;
            color: #334155;
            margin-bottom: 1.05rem;
            line-height: 1.4;
        }

        .iec-reg-pill strong {
            color: #0F172A;
            font-weight: 800;
        }

        .iec-benefit-list {
            list-style: none;
            padding: 0;
            margin: 0 0 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.52rem;
        }

        .iec-benefit-list li {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            font-size: 0.84rem;
            font-weight: 500;
            color: #334155;
        }

        .iec-benefit-check {
            color: var(--card-accent, #0D9468);
            font-size: 0.95rem;
            font-weight: 800;
            line-height: 1;
            flex-shrink: 0;
        }

        .iec-class-btn {
            margin-top: auto;
        }

        .iec-class-btn a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            width: 100%;
            text-align: center;
            padding: 0.72rem 1rem;
            border-radius: 12px;
            font-size: 0.88rem;
            font-weight: 700;
            text-decoration: none;
            color: #FFFFFF;
            background: var(--card-btn-grad, linear-gradient(135deg, #10B981 0%, #0D9468 100%));
            box-shadow: 0 6px 16px var(--card-btn-shadow, rgba(13, 148, 104, 0.24));
            transition: filter 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
        }

        .iec-class-btn a:hover,
        .iec-class-btn a:focus {
            filter: brightness(1.05);
            transform: translateY(-1px);
            box-shadow: 0 10px 22px var(--card-btn-shadow, rgba(13, 148, 104, 0.32));
            color: #FFFFFF;
        }

        @media (max-width: 991.98px) {
            .iec-pricing-cards-row {
                row-gap: 1.75rem !important;
            }
        }

        /* F. JADWAL BELAJAR */
        .iec-jadwal-section {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #EDF8F2 0%, #F5FBF7 52%, #E9F6EE 100%);
        }

        .iec-jadwal-section::after {
            content: '';
            position: absolute;
            width: 420px;
            height: 420px;
            right: -140px;
            top: -80px;
            border-radius: 50%;
            border: 1.5px solid rgba(13, 148, 104, 0.1);
            background: radial-gradient(circle, rgba(13, 148, 104, 0.06) 0%, transparent 70%);
            pointer-events: none;
            z-index: 0;
        }

        .iec-section-head-with-art {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1.25rem;
        }

        .iec-header-art {
            flex-shrink: 0;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            filter: drop-shadow(0 8px 16px rgba(15, 35, 26, 0.08));
        }

        .iec-header-art--jadwal {
            width: 196px;
            height: 112px;
            margin-bottom: -14px;
        }

        .iec-header-art--aturan {
            width: 248px;
            height: 116px;
            margin-bottom: -10px;
        }

        .iec-header-art svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .iec-schedule-card {
            background: #FFFFFF;
            border: 1px solid #E1EEE6;
            border-top: 5px solid var(--sched-accent, #0D9468);
            border-radius: 18px;
            padding: 1.5rem;
            height: 100%;
            box-shadow: 0 10px 26px rgba(15, 35, 26, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .iec-schedule-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 34px rgba(15, 35, 26, 0.085);
        }

        .iec-schedule-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--sched-accent, #0D9468);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
            box-shadow: 0 6px 14px var(--sched-shadow, rgba(13, 148, 104, 0.24));
        }

        .iec-session-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            background: var(--sched-row-bg, #F4FBF7);
            border: 1px solid var(--sched-row-border, #DFEFE6);
            border-radius: 12px;
            padding: 0.72rem 1rem;
            font-size: 0.88rem;
        }

        .iec-session-tag {
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--iec-muted);
            margin-right: 0.4rem;
        }

        .iec-session-time {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-weight: 800;
            color: var(--sched-accent, #0D9468);
            white-space: nowrap;
            font-size: 0.85rem;
        }

        .iec-duration-strip {
            position: relative;
            margin-top: 1.25rem;
            background: #FFFFFF;
            border: 1px solid #DCEBE2;
            border-radius: 14px;
            padding: 0.78rem 1.15rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            box-shadow: 0 4px 14px rgba(15, 35, 26, 0.035);
        }

        .iec-duration-clock-art {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            margin: -8px 0 -8px auto;
            filter: drop-shadow(0 4px 8px rgba(37, 99, 235, 0.15));
        }

        .iec-duration-clock-art svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        /* G. KETENTUAN PENDAFTARAN & BELAJAR */
        .iec-aturan-section {
            background: linear-gradient(180deg, #FFFFFF 0%, #F9FCFA 100%);
        }

        .iec-rule-card {
            background: #FFFFFF;
            border: 1px solid #E5EFE9;
            border-radius: 16px;
            padding: 1.25rem 1.35rem;
            height: 100%;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            box-shadow: 0 6px 20px rgba(15, 35, 26, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .iec-rule-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(15, 35, 26, 0.075);
        }

        .iec-rule-visual {
            position: relative;
            width: 60px;
            height: 60px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .iec-rule-visual svg {
            width: 56px;
            height: 56px;
            display: block;
        }

        .iec-rule-num {
            position: absolute;
            top: -4px;
            right: -4px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FB923C 0%, #EA580C 100%);
            color: #FFFFFF;
            font-weight: 800;
            font-size: 0.76rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 8px rgba(234, 88, 12, 0.32);
            border: 2px solid #FFFFFF;
            z-index: 2;
        }

        .iec-rule-notice {
            background: linear-gradient(90deg, #FFFBF0 0%, #FFF6DF 100%);
            border: 1.5px solid #F4CF7B;
            border-radius: 14px;
            padding: 0.85rem 1.3rem;
            font-size: 0.88rem;
            color: #422B06;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            box-shadow: 0 4px 14px rgba(240, 154, 10, 0.08);
        }

        .iec-rule-notice-text {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .iec-rule-notice-check {
            color: #D97706;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .iec-rule-notice-badges {
            width: 76px;
            height: 46px;
            flex-shrink: 0;
            margin: -6px 0;
            filter: drop-shadow(0 4px 8px rgba(13, 148, 104, 0.16));
        }

        .iec-rule-notice-badges svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        @media (max-width: 767.98px) {
            .iec-header-art--jadwal,
            .iec-header-art--aturan {
                margin-bottom: 0;
            }
        }

        /* TENTANG KAMI */
        .iec-tentang-section {
            background-color: #FFFFFF;
        }

        .iec-about-card {
            background: #FFFFFF;
            border: 1px solid #E3EFE8;
            border-top: 5px solid #0D9468;
            border-radius: 18px;
            padding: 1.45rem 1.6rem;
            box-shadow: 0 12px 32px rgba(15, 35, 26, 0.06);
        }

        .iec-about-card-head {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding-bottom: 0.9rem;
            margin-bottom: 0.35rem;
            border-bottom: 1px solid #EDF4EF;
        }

        .iec-about-head-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #E6F7EF;
            color: #0D9468;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.88rem;
            flex-shrink: 0;
        }

        .iec-about-head-title {
            font-size: 0.98rem;
            font-weight: 800;
            color: #10231B;
            margin: 0;
        }

        .iec-about-row {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            padding: 0.72rem 0;
            border-bottom: 1px solid #F0F6F2;
        }

        .iec-about-row:last-child {
            padding-bottom: 0.15rem;
            border-bottom: 0;
        }

        .iec-about-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .iec-about-icon--loc {
            background: #FFF2E2;
            color: #EA580C;
        }

        .iec-about-icon--clock {
            background: #E8F2FF;
            color: #2563EB;
        }

        .iec-about-icon--wa {
            background: #22C55E;
            color: #FFFFFF;
            box-shadow: 0 4px 10px rgba(34, 197, 94, 0.25);
        }

        .iec-about-icon--ig {
            background: linear-gradient(135deg, #F58529 0%, #DD2A7B 52%, #8134AF 100%);
            color: #FFFFFF;
            box-shadow: 0 4px 10px rgba(221, 42, 123, 0.22);
        }

        .iec-about-label {
            font-size: 0.73rem;
            font-weight: 600;
            color: #64748B;
            margin-bottom: 1px;
        }

        .iec-about-val {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--iec-text);
            line-height: 1.35;
        }

        .btn-iec-green-pill {
            background: linear-gradient(135deg, #12A876 0%, #0D9468 100%);
            border: 1px solid #0D9468;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 0.65rem 1.45rem;
            border-radius: 11px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            box-shadow: 0 6px 16px rgba(13, 148, 104, 0.22);
            transition: filter 0.16s ease, transform 0.16s ease, box-shadow 0.16s ease;
        }

        .btn-iec-green-pill:hover {
            filter: brightness(1.04);
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(13, 148, 104, 0.28);
        }

        /* H. CARA MENDAFTAR */
        .iec-cara-daftar-section {
            background: linear-gradient(180deg, #E7F7EE 0%, #F2FBF5 54%, #EAF8F0 100%);
            position: relative;
            overflow: hidden;
        }

        .iec-steps-row {
            position: relative;
        }

        .iec-step-col {
            position: relative;
        }

        .iec-step-card {
            position: relative;
            background: #FFFFFF;
            border: 1px solid #E1EFE7;
            border-radius: 18px;
            padding: 1.85rem 1.45rem 1.7rem;
            text-align: center;
            height: 100%;
            box-shadow: 0 10px 26px rgba(15, 35, 26, 0.045);
            transition: transform 0.22s ease, box-shadow 0.22s ease;
            z-index: 1;
        }

        .iec-step-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 34px rgba(15, 35, 26, 0.085);
        }

        .iec-step-num {
            position: absolute;
            top: 15px;
            left: 15px;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: linear-gradient(135deg, #10B981 0%, #0D9468 100%);
            color: #FFFFFF;
            font-weight: 800;
            font-size: 0.84rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(13, 148, 104, 0.26);
        }

        .iec-step-illus {
            width: 84px;
            height: 84px;
            margin: 0.25rem auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            filter: drop-shadow(0 6px 12px rgba(15, 35, 26, 0.08));
        }

        .iec-step-illus svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .iec-step-arrow {
            display: none;
        }

        @media (min-width: 768px) {
            .iec-step-arrow {
                display: block;
                position: absolute;
                top: 46%;
                right: -27px;
                width: 54px;
                height: 26px;
                z-index: 3;
                pointer-events: none;
            }
        }

        /* I. CTA BOX ("SIAP MULAI BELAJAR BULAN INI?") */
        .iec-cta-section {
            background-color: #FFFFFF;
            padding: 4rem 0 4.5rem;
        }

        .iec-cta-box {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 82% 50%, rgba(52, 211, 153, 0.24) 0%, rgba(8, 114, 70, 0) 55%),
                linear-gradient(125deg, #04432B 0%, #086F47 52%, #0F925F 100%);
            border-radius: 22px;
            padding: 2.65rem 2.5rem;
            color: #FFFFFF;
            box-shadow: 0 20px 44px rgba(4, 67, 43, 0.2);
        }

        .iec-cta-box::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            right: 12%;
            bottom: -140px;
            pointer-events: none;
        }

        .iec-cta-box h2 {
            font-size: clamp(1.55rem, 2.8vw, 2.1rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            margin-bottom: 0.6rem;
            color: #FFFFFF;
        }

        .iec-cta-box p {
            font-size: 0.94rem;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.88);
            max-width: 470px;
            margin-bottom: 1.55rem;
        }

        .btn-iec-cta-orange {
            background: linear-gradient(135deg, #FBBF24 0%, #F09A0A 100%);
            border: 1px solid #F09A0A;
            color: #1A1405;
            font-weight: 800;
            font-size: 0.88rem;
            padding: 0.68rem 1.45rem;
            border-radius: 11px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            box-shadow: 0 8px 20px rgba(240, 154, 10, 0.28);
            transition: transform 0.16s ease, filter 0.16s ease;
        }

        .btn-iec-cta-orange:hover {
            filter: brightness(1.04);
            color: #1A1405;
            transform: translateY(-1px);
        }

        .btn-iec-cta-wa-outline {
            background: rgba(255, 255, 255, 0.11);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            border: 1.5px solid rgba(255, 255, 255, 0.42);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 0.66rem 1.35rem;
            border-radius: 11px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            transition: background-color 0.16s ease, border-color 0.16s ease, transform 0.16s ease;
        }

        .btn-iec-cta-wa-outline:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.72);
            color: #FFFFFF;
            transform: translateY(-1px);
        }

        .iec-cta-illus {
            max-width: 340px;
            margin: -0.5rem auto -1rem;
            filter: drop-shadow(0 12px 22px rgba(2, 34, 21, 0.26));
        }

        .iec-cta-illus svg {
            width: 100%;
            height: auto;
            display: block;
        }

        @media (max-width: 991.98px) {
            .iec-cta-box {
                padding: 2.2rem 1.5rem;
            }
            .iec-cta-illus {
                margin: 0.75rem auto -0.5rem;
                max-width: 290px;
            }
        }

        /* J. FOOTER */
        .iec-footer-dark {
            background-color: var(--iec-footer-bg);
            color: rgba(255, 255, 255, 0.78);
            padding: 1.45rem 0;
            font-size: 0.8rem;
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
            'accent' => '#0D9468',
            'top_tint' => 'rgba(13, 148, 104, 0.08)',
            'pill_bg' => '#EAF7F1',
            'pill_border' => 'rgba(13, 148, 104, 0.15)',
            'btn_grad' => 'linear-gradient(135deg, #16B37E 0%, #0D9468 100%)',
            'btn_shadow' => 'rgba(13, 148, 104, 0.26)',
            'featured' => false,
            'daftar' => (int) ($configPrograms['Children']['biaya_pendaftaran'] ?? 265000),
            'bulanan' => (int) ($configPrograms['Children']['biaya_kursus'] ?? 205000),
        ],
        [
            'key' => 'Elementary',
            'nama' => 'Elementary',
            'accent' => '#E68A00',
            'top_tint' => 'rgba(230, 138, 0, 0.08)',
            'pill_bg' => '#FEF4E4',
            'pill_border' => 'rgba(230, 138, 0, 0.16)',
            'btn_grad' => 'linear-gradient(135deg, #F5A524 0%, #E68A00 100%)',
            'btn_shadow' => 'rgba(230, 138, 0, 0.26)',
            'featured' => false,
            'daftar' => (int) ($configPrograms['Elementary']['biaya_pendaftaran'] ?? 270000),
            'bulanan' => (int) ($configPrograms['Elementary']['biaya_kursus'] ?? 210000),
        ],
        [
            'key' => 'Intermediate',
            'nama' => 'Intermediate',
            'accent' => '#2563EB',
            'top_tint' => 'rgba(37, 99, 235, 0.10)',
            'pill_bg' => '#EBF2FF',
            'pill_border' => 'rgba(37, 99, 235, 0.18)',
            'btn_grad' => 'linear-gradient(135deg, #3B82F6 0%, #2563EB 100%)',
            'btn_shadow' => 'rgba(37, 99, 235, 0.28)',
            'featured' => true,
            'daftar' => (int) ($configPrograms['Intermediate']['biaya_pendaftaran'] ?? 275000),
            'bulanan' => (int) ($configPrograms['Intermediate']['biaya_kursus'] ?? 215000),
        ],
        [
            'key' => 'Conversation',
            'nama' => 'Conversation',
            'accent' => '#7C3AED',
            'top_tint' => 'rgba(124, 58, 237, 0.08)',
            'pill_bg' => '#F3EEFF',
            'pill_border' => 'rgba(124, 58, 237, 0.16)',
            'btn_grad' => 'linear-gradient(135deg, #8B5CF6 0%, #7C3AED 100%)',
            'btn_shadow' => 'rgba(124, 58, 237, 0.26)',
            'featured' => false,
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
        <div class="iec-hero-deco" aria-hidden="true">
            <svg width="100%" height="100%" viewBox="0 0 1440 580" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <circle cx="1180" cy="185" r="14" fill="#FFFFFF" fill-opacity="0.06" />
                <circle cx="1225" cy="230" r="6" fill="#4ADE80" fill-opacity="0.18" />
                <circle cx="650" cy="95" r="8" fill="#FFFFFF" fill-opacity="0.06" />
                <circle cx="110" cy="470" r="95" stroke="#FFFFFF" stroke-opacity="0.06" stroke-width="1.5" />
            </svg>
        </div>

        <div class="container position-relative" style="z-index: 2;">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <div class="iec-hero-badge">
                        <span class="iec-hero-badge-dot" aria-hidden="true"></span>
                        <span>Lembaga Kursus Bahasa Inggris di Kota Parepare</span>
                    </div>

                    <h1 class="iec-hero-title">
                        Berani bicara bahasa Inggris, mulai dari sini.
                    </h1>

                    <p class="iec-hero-desc">
                        Dari anak SD sampai profesional: belajar langsung berbicara bersama pengajar sarjana pendidikan bahasa Inggris di kelas kecil yang nyaman dan terarah.
                    </p>

                    <div class="iec-hero-actions d-flex flex-wrap align-items-center gap-2 gap-sm-3">
                        <a href="{{ route('pendaftaran') }}" class="btn-iec-orange">
                            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            <span>Daftar Sekarang</span>
                        </a>
                        <a href="{{ route('iec.login') }}" class="btn-iec-ghost-light">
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
                        <span><i class="bi bi-check-lg" aria-hidden="true"></i>Pengajar Sarjana</span>
                        <span><i class="bi bi-check-lg" aria-hidden="true"></i>Maks. 13 Siswa per Kelas</span>
                        <span><i class="bi bi-check-lg" aria-hidden="true"></i>Sertifikat Resmi IEC</span>
                    </div>
                </div>

                <div class="col-lg-6">
                    @php
                        $heroPhotos = [
                            ['src' => asset('images/hero-2.jpg'), 'alt' => 'Suasana kelas aktif & Fun English Activity International English Course Parepare'],
                            ['src' => asset('images/hero-1.jpg'), 'alt' => 'Kegiatan belajar bahasa Inggris siswa International English Course Parepare'],
                            ['src' => asset('images/hero-3.jpg'), 'alt' => 'Pembelajaran kelompok kecil International English Course Parepare'],
                        ];
                    @endphp
                    <div class="iec-hero-collage">
                        <!-- 3 Floating Glassmorphic Badges -->
                        <div class="iec-float-chip iec-float-chip--alumni">
                            <span class="chip-star" aria-hidden="true">&#9733;</span>
                            <span>500+ Alumni Aktif</span>
                        </div>
                        <div class="iec-float-chip iec-float-chip--speaking">
                            <span class="chip-star" aria-hidden="true">&#9733;</span>
                            <span>Speaking-Focused</span>
                        </div>
                        <div class="iec-float-chip iec-float-chip--interactive">
                            <span class="chip-dot" aria-hidden="true"></span>
                            <span>Interaktif &amp; Seru</span>
                        </div>

                        <!-- Overlapping Mini Collage Photo Cards -->
                        <div class="iec-collage-mini iec-collage-mini--top">
                            <img
                                src="{{ asset('images/hero-1.jpg') }}"
                                alt="Kebersamaan siswa IEC Parepare"
                                class="js-open-hero-lightbox"
                                data-photo-index="1"
                                title="Klik untuk memperbesar foto"
                            >
                        </div>
                        <div class="iec-collage-mini iec-collage-mini--left">
                            <img
                                src="{{ asset('images/hero-3.jpg') }}"
                                alt="Kegiatan edukatif siswa IEC Parepare"
                                class="js-open-hero-lightbox"
                                data-photo-index="2"
                                title="Klik untuk memperbesar foto"
                            >
                        </div>

                        <!-- Main Glassmorphic Frame & Carousel -->
                        <div class="iec-hero-glass-shell">
                            <div class="iec-hero-photo-frame">
                                <div id="iecHeroPhotoSlider" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="4000">
                                    <div class="carousel-inner">
                                        @foreach($heroPhotos as $idx => $photo)
                                            <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}">
                                                <img
                                                    src="{{ $photo['src'] }}"
                                                    alt="{{ $photo['alt'] }}"
                                                    class="js-open-hero-lightbox"
                                                    data-photo-index="{{ $idx }}"
                                                    title="Klik untuk memperbesar foto"
                                                >
                                            </div>
                                        @endforeach
                                    </div>

                                    <button class="iec-hero-nav-btn iec-hero-nav-btn--prev" type="button" data-bs-target="#iecHeroPhotoSlider" data-bs-slide="prev" aria-label="Foto sebelumnya">
                                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                                    </button>
                                    <button class="iec-hero-nav-btn iec-hero-nav-btn--next" type="button" data-bs-target="#iecHeroPhotoSlider" data-bs-slide="next" aria-label="Foto berikutnya">
                                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                    </button>

                                    <div class="iec-hero-dots" aria-label="Pilih foto kegiatan IEC">
                                        @foreach($heroPhotos as $idx => $photo)
                                            <button
                                                type="button"
                                                data-bs-target="#iecHeroPhotoSlider"
                                                data-bs-slide-to="{{ $idx }}"
                                                class="{{ $idx === 0 ? 'active' : '' }}"
                                                aria-label="Foto {{ $idx + 1 }}"
                                            ></button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- C. FLOATING GLASSMORPHIC STATS BAR -->
    <section class="iec-stats-float-section" aria-label="Ringkasan Program IEC">
        <div class="container">
            <div class="iec-stats-glass">
                <div class="row g-3 g-md-0 text-center align-items-center">
                    <div class="col-6 col-md-3 iec-stat-col">
                        <div class="iec-stat-num">4</div>
                        <div class="iec-stat-label">Program Kursus</div>
                        <div class="iec-stat-sub">Children hingga Conversation</div>
                    </div>
                    <div class="col-6 col-md-3 iec-stat-col">
                        <div class="iec-stat-num">8</div>
                        <div class="iec-stat-label">Jenjang Level</div>
                        <div class="iec-stat-sub">Level 1 &amp; Level 2 per kategori</div>
                    </div>
                    <div class="col-6 col-md-3 iec-stat-col">
                        <div class="iec-stat-num">Maks. 13</div>
                        <div class="iec-stat-label">Siswa per Kelas</div>
                        <div class="iec-stat-sub">Belajar lebih fokus &amp; kondusif</div>
                    </div>
                    <div class="col-6 col-md-3 iec-stat-col">
                        <div class="iec-stat-num">90 Menit</div>
                        <div class="iec-stat-label">Durasi Pertemuan</div>
                        <div class="iec-stat-sub">3&times; pertemuan per minggu</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- D. KEUNGGULAN IEC ("KENAPA BELAJAR DI IEC?") -->
    <section id="keunggulan" class="iec-section iec-keunggulan-section">
        <div class="container">
            <div class="mb-4 mb-lg-5">
                <h2 class="iec-section-title">Kenapa Belajar di IEC?</h2>
                <p class="iec-section-sub mb-0">
                    Kami tidak hanya mengajarkan teori, tetapi membangun kepercayaan diri dan kelancaran berkomunikasi dalam bahasa Inggris.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="iec-feature-card" style="--feat-accent: #0D9468; --feat-icon-bg: #E8FAF2; --feat-icon-color: #0D9468;">
                        <div class="iec-feature-icon">
                            <i class="bi bi-mortarboard-fill" aria-hidden="true"></i>
                        </div>
                        <h3>Pengajar Sarjana yang Sabar</h3>
                        <p>Lulusan pendidikan bahasa Inggris yang membimbing secara bertahap dari dasar hingga siswa berani berbicara aktif.</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="iec-feature-card" style="--feat-accent: #E68A00; --feat-icon-bg: #FEF4E4; --feat-icon-color: #D97706;">
                        <div class="iec-feature-icon">
                            <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
                        </div>
                        <h3>Kurikulum Terstruktur</h3>
                        <p>Materi disesuaikan dengan jenjang usia dan kemampuan, dari kosakata dasar hingga percakapan aktif.</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="iec-feature-card" style="--feat-accent: #7C3AED; --feat-icon-bg: #F3EEFF; --feat-icon-color: #7C3AED;">
                        <div class="iec-feature-icon">
                            <i class="bi bi-people-fill" aria-hidden="true"></i>
                        </div>
                        <h3>Kelas Kecil (Maks. 13 Siswa)</h3>
                        <p>Jumlah peserta dibatasi maksimal 13 siswa per kelompok jadwal agar interaksi dan perhatian pengajar tetap optimal.</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="iec-feature-card" style="--feat-accent: #2563EB; --feat-icon-bg: #EBF2FF; --feat-icon-color: #2563EB;">
                        <div class="iec-feature-icon">
                            <i class="bi bi-building-check" aria-hidden="true"></i>
                        </div>
                        <h3>Fasilitas Belajar Nyaman</h3>
                        <p>Ruang kelas ber-AC, modul panduan belajar, sarana audio-visual, dan suasana kelas yang interaktif.</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="iec-feature-card" style="--feat-accent: #0D9488; --feat-icon-bg: #E6FAF8; --feat-icon-color: #0D9488;">
                        <div class="iec-feature-icon">
                            <i class="bi bi-laptop" aria-hidden="true"></i>
                        </div>
                        <h3>Pantau Lewat Portal Siswa</h3>
                        <p>Calon siswa dapat memantau status pendaftaran, penawaran jadwal, pembayaran, dan posisi antrean secara transparan.</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="iec-feature-card" style="--feat-accent: #F59E0B; --feat-icon-bg: #FEF7E0; --feat-icon-color: #D97706;">
                        <div class="iec-feature-icon">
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
    <section id="kelas-biaya" class="iec-section iec-pricing-section">
        <div class="iec-pricing-deco" aria-hidden="true">
            <svg width="100%" height="100%" viewBox="0 0 1440 620" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <circle cx="118" cy="395" r="7" fill="#0D9468" fill-opacity="0.16" />
                <circle cx="72" cy="325" r="4.5" fill="#0D9468" fill-opacity="0.11" />
                <polygon points="1338,290 1358,302 1343,318" fill="#0D9468" fill-opacity="0.15" />
                <circle cx="1376" cy="240" r="5" fill="#2563EB" fill-opacity="0.12" />
            </svg>
        </div>

        <div class="container iec-pricing-container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 mb-lg-5">
                <div>
                    <h2 class="iec-section-title">Pilihan Kelas &amp; Biaya</h2>
                    <p class="iec-section-sub mb-0">
                        Biaya pendaftaran dibayar satu kali, dan biaya kursus dibayar setiap bulan. Setiap kategori terdiri dari Level 1 &amp; Level 2.
                    </p>
                </div>
                <a href="{{ route('informasi-kelas') }}" class="iec-pricing-more-link">
                    <span>Lihat rincian lengkap</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="row g-4 align-items-stretch iec-pricing-cards-row">
                @foreach($programCards as $prog)
                    <div class="col-12 col-md-6 col-lg-3">
                        <div class="iec-class-card {{ !empty($prog['featured']) ? 'iec-class-card--featured' : '' }}"
                             style="--card-accent: {{ $prog['accent'] }}; --card-top-tint: {{ $prog['top_tint'] }}; --card-pill-bg: {{ $prog['pill_bg'] }}; --card-pill-border: {{ $prog['pill_border'] }}; --card-btn-grad: {{ $prog['btn_grad'] }}; --card-btn-shadow: {{ $prog['btn_shadow'] }};">
                            @if(!empty($prog['featured']))
                                <span class="iec-featured-badge">
                                    <span>&#9733;</span>
                                    <span>PALING DIMINATI</span>
                                </span>
                            @endif

                            <div class="iec-class-card-head">
                                <div>
                                    <span class="iec-class-pill">Level 1 &amp; Level 2</span>
                                    <h3 class="iec-class-name">{{ $prog['nama'] }}</h3>
                                </div>

                                <div class="iec-class-illus" aria-hidden="true">
                                    @if($prog['key'] === 'Children')
                                        <svg viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <circle cx="44" cy="40" r="28" fill="#D1FAE5"/>
                                            <rect x="12" y="34" width="22" height="22" rx="5" transform="rotate(-10 12 34)" fill="#3B82F6"/>
                                            <text x="19" y="49" fill="#FFFFFF" font-size="12" font-weight="800" font-family="Arial, sans-serif">A</text>
                                            <rect x="28" y="46" width="22" height="22" rx="5" transform="rotate(6 28 46)" fill="#10B981"/>
                                            <text x="35" y="62" fill="#FFFFFF" font-size="12" font-weight="800" font-family="Arial, sans-serif">B</text>
                                            <circle cx="48" cy="26" r="11" fill="#FDBA74"/>
                                            <path d="M37 25C37 18.5 42 14 48.5 14C55 14 59.5 18.5 59.5 25C56 22.5 52.5 21.5 48 21.5C43.5 21.5 40 22.8 37 25Z" fill="#7C2D12"/>
                                            <circle cx="44.5" cy="26.5" r="1.4" fill="#1E293B"/>
                                            <circle cx="51.5" cy="26.5" r="1.4" fill="#1E293B"/>
                                            <path d="M45.5 30.5C47 32 49.5 32 51 30.5" stroke="#9A3412" stroke-width="1.6" stroke-linecap="round"/>
                                            <rect x="40" y="37" width="16" height="17" rx="5" fill="#FACC15"/>
                                            <g transform="translate(57, 25) rotate(22)">
                                                <rect x="0" y="6" width="7" height="26" rx="2" fill="#F59E0B"/>
                                                <rect x="0" y="3" width="7" height="5" rx="1.5" fill="#F472B6"/>
                                                <polygon points="0,32 7,32 3.5,39" fill="#FDE68A"/>
                                                <polygon points="2.2,36 4.8,36 3.5,39" fill="#1E293B"/>
                                            </g>
                                            <circle cx="21" cy="21" r="2.5" fill="#F59E0B"/>
                                            <circle cx="67" cy="18" r="2" fill="#10B981"/>
                                        </svg>
                                    @elseif($prog['key'] === 'Elementary')
                                        <svg viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <circle cx="42" cy="42" r="27" fill="#FEF3C7"/>
                                            <rect x="18" y="16" width="24" height="32" rx="4" transform="rotate(-8 18 16)" fill="#F59E0B"/>
                                            <rect x="21" y="19" width="18" height="5" rx="1.5" transform="rotate(-8 21 19)" fill="#FEF3C7"/>
                                            <path d="M32 38C38 35.5 44 36.5 48 39V63C44 60.5 38 59.5 32 62V38Z" fill="#FFFBEB" stroke="#D97706" stroke-width="1.6"/>
                                            <path d="M64 38C58 35.5 52 36.5 48 39V63C52 60.5 58 59.5 64 62V38Z" fill="#FFFFFF" stroke="#D97706" stroke-width="1.6"/>
                                            <line x1="36" y1="44" x2="44" y2="44" stroke="#F59E0B" stroke-width="1.6" stroke-linecap="round"/>
                                            <line x1="36" y1="49" x2="44" y2="49" stroke="#F59E0B" stroke-width="1.6" stroke-linecap="round"/>
                                            <line x1="52" y1="44" x2="60" y2="44" stroke="#F59E0B" stroke-width="1.6" stroke-linecap="round"/>
                                            <line x1="52" y1="49" x2="60" y2="49" stroke="#F59E0B" stroke-width="1.6" stroke-linecap="round"/>
                                            <circle cx="58" cy="56" r="7.5" fill="#E0F2FE" stroke="#0284C7" stroke-width="2.4"/>
                                            <line x1="63.5" y1="61.5" x2="69" y2="67" stroke="#92400E" stroke-width="3" stroke-linecap="round"/>
                                            <g transform="translate(15, 44) rotate(-28)">
                                                <rect x="0" y="0" width="4.5" height="22" rx="2" fill="#2563EB"/>
                                                <polygon points="0,22 4.5,22 2.25,27" fill="#93C5FD"/>
                                            </g>
                                        </svg>
                                    @elseif($prog['key'] === 'Intermediate')
                                        <svg viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <circle cx="42" cy="42" r="28" fill="#DBEAFE"/>
                                            <circle cx="24" cy="32" r="13" fill="#38BDF8"/>
                                            <path d="M17 26C20 25 23 27 25 30C27 33 24 37 20 38C17 36 15 31 17 26Z" fill="#22C55E"/>
                                            <path d="M29 22C32 24 34 28 33 33C31 34 29 31 28 28C27 25 28 23 29 22Z" fill="#22C55E"/>
                                            <path d="M16 42C20 46 28 46 32 42" stroke="#94A3B8" stroke-width="2" stroke-linecap="round"/>
                                            <line x1="24" y1="45" x2="24" y2="50" stroke="#64748B" stroke-width="2.2"/>
                                            <line x1="19" y1="50" x2="29" y2="50" stroke="#64748B" stroke-width="2.2" stroke-linecap="round"/>
                                            <rect x="31" y="34" width="33" height="22" rx="3.5" fill="#1E3A8A"/>
                                            <rect x="33.5" y="36.5" width="28" height="17" rx="2" fill="#EFF6FF"/>
                                            <polygon points="45,41.5 45,48.5 51.5,45" fill="#2563EB"/>
                                            <path d="M26 56H68L64 61H30L26 56Z" fill="#94A3B8"/>
                                            <polygon points="53,16 69,22 53,28 37,22" fill="#1E293B"/>
                                            <path d="M44 25V30C44 31.8 48 33.5 53 33.5C58 33.5 62 31.8 62 30V25" fill="#334155"/>
                                            <line x1="66" y1="23" x2="66" y2="31" stroke="#FACC15" stroke-width="1.8" stroke-linecap="round"/>
                                            <circle cx="66" cy="31.5" r="1.6" fill="#FACC15"/>
                                        </svg>
                                    @else
                                        <svg viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <circle cx="43" cy="42" r="27" fill="#EDE9FE"/>
                                            <rect x="13" y="19" width="30" height="20" rx="6" fill="#8B5CF6"/>
                                            <polygon points="21,39 27,39 19,45" fill="#8B5CF6"/>
                                            <circle cx="22" cy="29" r="2" fill="#FFFFFF"/>
                                            <circle cx="28" cy="29" r="2" fill="#FFFFFF"/>
                                            <circle cx="34" cy="29" r="2" fill="#FFFFFF"/>
                                            <rect x="17" y="46" width="20" height="14" rx="5" fill="#C4B5FD"/>
                                            <path d="M23 53H25L28 50V56L25 53H23V53Z" fill="#5B21B6"/>
                                            <path d="M31 51C32.2 52 32.2 54 31 55" stroke="#5B21B6" stroke-width="1.6" stroke-linecap="round"/>
                                            <path d="M44 48C44 39.2 50.3 33 58 33C65.7 33 72 39.2 72 48" stroke="#6D28D9" stroke-width="4" stroke-linecap="round"/>
                                            <rect x="41" y="45" width="7.5" height="14" rx="3.75" fill="#4C1D95"/>
                                            <rect x="67.5" y="45" width="7.5" height="14" rx="3.75" fill="#4C1D95"/>
                                            <path d="M48 58C48 61.5 52 63.5 57 63.5" stroke="#6D28D9" stroke-width="2" stroke-linecap="round"/>
                                            <circle cx="58" cy="63.5" r="2.2" fill="#4C1D95"/>
                                        </svg>
                                    @endif
                                </div>
                            </div>

                            <div class="iec-monthly-price">
                                <span class="iec-monthly-amount">Rp {{ number_format($prog['bulanan'], 0, ',', '.') }}</span>
                                <span class="iec-monthly-unit">/ bulan</span>
                            </div>

                            <div class="iec-reg-pill">
                                Pendaftaran: <strong>Rp {{ number_format($prog['daftar'], 0, ',', '.') }}</strong> (Satu kali)
                            </div>

                            <ul class="iec-benefit-list">
                                <li>
                                    <i class="bi bi-check2 iec-benefit-check" aria-hidden="true"></i>
                                    <span>Modul &amp; Sertifikat</span>
                                </li>
                                <li>
                                    <i class="bi bi-check2 iec-benefit-check" aria-hidden="true"></i>
                                    <span>Jadwal Fleksibel</span>
                                </li>
                                <li>
                                    <i class="bi bi-check2 iec-benefit-check" aria-hidden="true"></i>
                                    <span>Kuota Maks. 13 Siswa</span>
                                </li>
                            </ul>

                            <div class="iec-class-btn">
                                <a href="{{ route('pendaftaran') }}">
                                    <span>Daftar Sekarang</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- F. JADWAL BELAJAR -->
    <section id="jadwal-belajar" class="iec-section iec-jadwal-section">
        <div class="container position-relative" style="z-index: 1;">
            <div class="iec-section-head-with-art mb-4">
                <div>
                    <h2 class="iec-section-title">Jadwal Belajar</h2>
                    <p class="iec-section-sub mb-0">
                        Pilih satu kelompok hari dan satu sesi yang paling cocok dengan rutinitas Anda saat mendaftar.
                    </p>
                </div>

                <!-- Ilustrasi Siswa SD Merah-Putih & Pelajar SMP/SMA dengan Buku, Tas & Jam -->
                <div class="iec-header-art iec-header-art--jadwal" aria-hidden="true">
                    <svg viewBox="0 0 210 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <!-- Jam dinding kecil melayang -->
                        <circle cx="98" cy="22" r="13" fill="#FFFFFF" stroke="#60A5FA" stroke-width="2.5"/>
                        <line x1="98" y1="22" x2="98" y2="15" stroke="#1E3A8A" stroke-width="2" stroke-linecap="round"/>
                        <line x1="98" y1="22" x2="104" y2="24" stroke="#2563EB" stroke-width="2" stroke-linecap="round"/>
                        <!-- Bintang & aksen edukasi -->
                        <circle cx="52" cy="30" r="3" fill="#FBBF24"/>
                        <circle cx="168" cy="24" r="3.5" fill="#34D399"/>
                        <!-- Pensil melayang kanan -->
                        <g transform="translate(168, 42) rotate(32)">
                            <rect x="0" y="4" width="6.5" height="22" rx="1.8" fill="#F59E0B"/>
                            <rect x="0" y="0" width="6.5" height="5" rx="1.5" fill="#F472B6"/>
                            <polygon points="0,26 6.5,26 3.25,33" fill="#FDE68A"/>
                            <polygon points="2,30 4.5,30 3.25,33" fill="#1E293B"/>
                        </g>
                        <!-- Buku catatan kecil kanan bawah -->
                        <rect x="172" y="80" width="24" height="30" rx="4" transform="rotate(10 172 80)" fill="#FBBF24"/>
                        <rect x="176" y="85" width="15" height="4" rx="1.5" transform="rotate(10 176 85)" fill="#FEF3C7"/>
                        <!-- Daun hias kiri bawah -->
                        <path d="M36 112C30 98 36 86 44 88C46 98 42 106 36 112Z" fill="#34D399"/>
                        <path d="M28 112C20 103 22 93 29 94C33 100 32 107 28 112Z" fill="#10B981"/>

                        <!-- Karakter 1: Anak SD Seragam Merah-Putih -->
                        <g transform="translate(46, 36)">
                            <!-- Tas merah -->
                            <rect x="10" y="40" width="30" height="28" rx="7" fill="#DC2626"/>
                            <!-- Kepala & Topi SD Merah Putih -->
                            <circle cx="25" cy="22" r="12" fill="#FDBA74"/>
                            <path d="M13 18C13 10.5 18.5 6 25 6C31.5 6 37 10.5 37 18H13Z" fill="#DC2626"/>
                            <path d="M13 16H37V19.5H13V16Z" fill="#FFFFFF"/>
                            <path d="M33 18.5H42C42 20.5 39 21.5 33 20.5V18.5Z" fill="#B91C1C"/>
                            <!-- Wajah ramah -->
                            <circle cx="21" cy="23" r="1.5" fill="#1E293B"/>
                            <circle cx="29" cy="23" r="1.5" fill="#1E293B"/>
                            <path d="M22 27.5C23.8 29.2 26.5 29.2 28.2 27.5" stroke="#9A3412" stroke-width="1.6" stroke-linecap="round"/>
                            <!-- Tangan melambai -->
                            <path d="M40 46L48 34" stroke="#FDBA74" stroke-width="5.5" stroke-linecap="round"/>
                            <!-- Kemeja Putih & Dasi Merah SD -->
                            <path d="M13 38C13 35 17 34 25 34C33 34 37 35 37 38V64H13V38Z" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.2"/>
                            <polygon points="25,35 22,42 25,54 28,42" fill="#DC2626"/>
                            <!-- Rok/Celana Merah SD -->
                            <rect x="14" y="63" width="22" height="16" rx="3" fill="#DC2626"/>
                        </g>

                        <!-- Karakter 2: Pelajar SMP/SMA dengan Tas & Buku -->
                        <g transform="translate(108, 22)">
                            <!-- Tas Ransel Biru -->
                            <rect x="8" y="44" width="38" height="36" rx="9" fill="#1D4ED8"/>
                            <!-- Kepala & Rambut -->
                            <circle cx="27" cy="23" r="13" fill="#FDBA74"/>
                            <path d="M14 21C14 12.5 19.8 8 27.5 8C35 8 40 12.8 40 21C36.5 17.5 32 16.2 27 16.2C21.5 16.2 17.2 18 14 21Z" fill="#1E293B"/>
                            <!-- Wajah ceria -->
                            <circle cx="22.5" cy="23.5" r="1.6" fill="#1E293B"/>
                            <circle cx="31.5" cy="23.5" r="1.6" fill="#1E293B"/>
                            <path d="M23.5 28.5C25.5 30.4 28.8 30.4 30.8 28.5" stroke="#9A3412" stroke-width="1.7" stroke-linecap="round"/>
                            <!-- Kemeja Putih & Dasi Biru SMP/SMA -->
                            <path d="M12 42C12 38 17 36 27 36C37 36 42 38 42 42V84H12V42Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.2"/>
                            <polygon points="27,37 24,45 27,60 30,45" fill="#2563EB"/>
                            <!-- Buku Pelajaran yang dipeluk -->
                            <rect x="24" y="54" width="18" height="23" rx="3" fill="#F97316" stroke="#FFFFFF" stroke-width="1.5"/>
                            <line x1="28" y1="60" x2="38" y2="60" stroke="#FFEDD5" stroke-width="1.6" stroke-linecap="round"/>
                            <circle cx="24" cy="66" r="4" fill="#FDBA74"/>
                            <!-- Celana Biru/Abu Pelajar -->
                            <rect x="14" y="82" width="26" height="16" rx="3" fill="#334155"/>
                        </g>
                    </svg>
                </div>
            </div>

            <div class="row g-4">
                @foreach([
                    [
                        'hari' => 'Senin, Rabu & Jumat',
                        'sub' => 'Kelompok Hari A · 3× per minggu',
                        'accent' => '#0D9468',
                        'shadow' => 'rgba(13, 148, 104, 0.24)',
                        'row_bg' => '#F3FBF7',
                        'row_border' => '#DCEFE4',
                    ],
                    [
                        'hari' => 'Selasa, Kamis & Sabtu',
                        'sub' => 'Kelompok Hari B · 3× per minggu',
                        'accent' => '#2563EB',
                        'shadow' => 'rgba(37, 99, 235, 0.24)',
                        'row_bg' => '#F4F7FE',
                        'row_border' => '#DCE6FB',
                    ],
                ] as $group)
                    <div class="col-lg-6">
                        <div class="iec-schedule-card" style="--sched-accent: {{ $group['accent'] }}; --sched-shadow: {{ $group['shadow'] }}; --sched-row-bg: {{ $group['row_bg'] }}; --sched-row-border: {{ $group['row_border'] }};">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="iec-schedule-icon"><i class="bi bi-calendar2-week-fill" aria-hidden="true"></i></div>
                                <div>
                                    <h3 class="fw-bold mb-0" style="font-size: 1.08rem;">{{ $group['hari'] }}</h3>
                                    <div style="font-size: 0.82rem; color: var(--iec-muted);">{{ $group['sub'] }}</div>
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-2">
                                <div class="iec-session-row">
                                    <div><span class="iec-session-tag">Sesi 1 &middot;</span><strong>Sore A</strong></div>
                                    <span class="iec-session-time"><i class="bi bi-clock" aria-hidden="true"></i>15.00 – 16.30</span>
                                </div>
                                <div class="iec-session-row">
                                    <div><span class="iec-session-tag">Sesi 2 &middot;</span><strong>Sore B</strong></div>
                                    <span class="iec-session-time"><i class="bi bi-clock" aria-hidden="true"></i>16.30 – 18.00</span>
                                </div>
                                <div class="iec-session-row">
                                    <div><span class="iec-session-tag">Sesi 3 &middot;</span><strong>Malam</strong></div>
                                    <span class="iec-session-time"><i class="bi bi-clock" aria-hidden="true"></i>19.00 – 20.30</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="iec-duration-strip">
                <p class="mb-0" style="font-size: 0.83rem; color: var(--iec-muted);">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Durasi pembelajaran 90 menit per pertemuan. Maksimal 13 siswa per kelompok jadwal.
                </p>
                <!-- Ikon Jam Pengingat Kecil di Ujung Kanan -->
                <div class="iec-duration-clock-art" aria-hidden="true">
                    <svg viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="23" cy="26" r="18" fill="#EFF6FF" stroke="#60A5FA" stroke-width="3"/>
                        <circle cx="23" cy="26" r="13.5" fill="#FFFFFF"/>
                        <line x1="23" y1="26" x2="23" y2="17" stroke="#1E3A8A" stroke-width="2.4" stroke-linecap="round"/>
                        <line x1="23" y1="26" x2="30" y2="29" stroke="#2563EB" stroke-width="2.4" stroke-linecap="round"/>
                        <circle cx="23" cy="26" r="2" fill="#1D4ED8"/>
                        <!-- Lonceng pengingat emas di kanan bawah -->
                        <path d="M39 29C35.8 29 33.5 31.5 33.5 34.8V38.5L31.5 40.5H46.5L44.5 38.5V34.8C44.5 31.5 42.2 29 39 29Z" fill="#F59E0B"/>
                        <circle cx="39" cy="42.2" r="2.2" fill="#D97706"/>
                        <circle cx="39" cy="28" r="1.5" fill="#FBBF24"/>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <!-- G. KETENTUAN PENDAFTARAN & BELAJAR -->
    <section id="aturan" class="iec-section iec-aturan-section">
        <div class="container">
            <div class="iec-section-head-with-art mb-4">
                <div>
                    <h2 class="iec-section-title">Ketentuan pendaftaran &amp; belajar</h2>
                    <p class="iec-section-sub mb-0">
                        Mohon pahami ketentuan berikut sebelum mendaftar agar proses pembelajaran berjalan lancar.
                    </p>
                </div>

                <!-- Ilustrasi Lintas Jenjang: Anak SD Merah-Putih, Pelajar SMP/SMA/SMK, & Peserta Umum Berkacamata -->
                <div class="iec-header-art iec-header-art--aturan" aria-hidden="true">
                    <svg viewBox="0 0 265 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <!-- Balon percakapan ramah -->
                        <rect x="70" y="14" width="28" height="17" rx="6" fill="#DBEAFE"/>
                        <polygon points="82,31 87,31 80,36" fill="#DBEAFE"/>
                        <circle cx="78" cy="22.5" r="1.6" fill="#2563EB"/>
                        <circle cx="84" cy="22.5" r="1.6" fill="#2563EB"/>
                        <circle cx="90" cy="22.5" r="1.6" fill="#2563EB"/>

                        <rect x="150" y="8" width="32" height="18" rx="6" fill="#FEF3C7"/>
                        <polygon points="160,26 166,26 158,31" fill="#FEF3C7"/>
                        <line x1="157" y1="15" x2="175" y2="15" stroke="#D97706" stroke-width="2" stroke-linecap="round"/>
                        <line x1="157" y1="20" x2="170" y2="20" stroke="#F59E0B" stroke-width="2" stroke-linecap="round"/>

                        <!-- 1. Anak SD Seragam Merah-Putih (Kiri) -->
                        <g transform="translate(26, 40)">
                            <rect x="9" y="38" width="28" height="24" rx="6" fill="#DC2626"/>
                            <circle cx="23" cy="21" r="11" fill="#FDBA74"/>
                            <path d="M12 17C12 10 17 6 23 6C29 6 34 10 34 17H12Z" fill="#DC2626"/>
                            <rect x="12" y="15.2" width="22" height="3" fill="#FFFFFF"/>
                            <path d="M31 17.5H39C39 19.3 36.5 20.2 31 19.5V17.5Z" fill="#B91C1C"/>
                            <circle cx="19.5" cy="22" r="1.4" fill="#1E293B"/>
                            <circle cx="26.5" cy="22" r="1.4" fill="#1E293B"/>
                            <path d="M20.2 26.2C21.8 27.8 24.4 27.8 26 26.2" stroke="#9A3412" stroke-width="1.5" stroke-linecap="round"/>
                            <path d="M12 36C12 33 16 32 23 32C30 32 34 33 34 36V62H12V36Z" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.2"/>
                            <polygon points="23,33 20.2,40 23,51 25.8,40" fill="#DC2626"/>
                            <rect x="13" y="61" width="20" height="14" rx="2.5" fill="#DC2626"/>
                        </g>

                        <!-- 2. Pelajar SMP/SMA/SMK dengan Buku & Tas (Tengah) -->
                        <g transform="translate(96, 24)">
                            <path d="M11 26C11 13.5 18.5 7 29 7C39.5 7 47 13.5 47 26V44H11V26Z" fill="#334155"/>
                            <circle cx="29" cy="25" r="12" fill="#FDBA74"/>
                            <path d="M17 22C19 15 24 12 29 12C34 12 39 15 41 22C37 19.5 33 18.5 29 18.5C25 18.5 21 19.5 17 22Z" fill="#1E293B"/>
                            <circle cx="25" cy="25.5" r="1.5" fill="#1E293B"/>
                            <circle cx="33" cy="25.5" r="1.5" fill="#1E293B"/>
                            <path d="M25.8 30C27.6 31.7 30.4 31.7 32.2 30" stroke="#9A3412" stroke-width="1.6" stroke-linecap="round"/>
                            <!-- Seragam Putih & Rompi/Kerah Biru -->
                            <path d="M13 43C13 39 19 37 29 37C39 37 45 39 45 43V86H13V43Z" fill="#EFF6FF" stroke="#BFDBFE" stroke-width="1.2"/>
                            <polygon points="29,38 25,46 29,60 33,46" fill="#64748B"/>
                            <!-- Buku merah muda/oranye yang dibawa -->
                            <rect x="26" y="53" width="18" height="23" rx="3" fill="#EF4444" stroke="#FFFFFF" stroke-width="1.4"/>
                            <circle cx="25" cy="64" r="3.8" fill="#FDBA74"/>
                        </g>

                        <!-- 3. Peserta Umum / Mahasiswa Berkacamata + Laptop (Kanan) -->
                        <g transform="translate(172, 28)">
                            <circle cx="32" cy="23" r="12.5" fill="#FDBA74"/>
                            <path d="M19.5 21C19.5 12.5 25 8 32 8C39 8 44.5 12.5 44.5 21C41 17.5 36.5 16.5 32 16.5C27.5 16.5 23 17.5 19.5 21Z" fill="#1E293B"/>
                            <!-- Kacamata peserta umum/profesional -->
                            <rect x="23" y="20.5" width="7.5" height="5.5" rx="2" stroke="#1E293B" stroke-width="1.6" fill="#FFFFFF" fill-opacity="0.35"/>
                            <rect x="33.5" y="20.5" width="7.5" height="5.5" rx="2" stroke="#1E293B" stroke-width="1.6" fill="#FFFFFF" fill-opacity="0.35"/>
                            <line x1="30.5" y1="23" x2="33.5" y2="23" stroke="#1E293B" stroke-width="1.6"/>
                            <path d="M28.5 29.5C30.3 31 33.5 31 35.2 29.5" stroke="#9A3412" stroke-width="1.6" stroke-linecap="round"/>
                            <!-- Sweater Kuning Emas Peserta Umum -->
                            <path d="M15 43C15 38.5 21 36.5 32 36.5C43 36.5 49 38.5 49 43V84H15V43Z" fill="#FBBF24"/>
                            <!-- Laptop di depan -->
                            <rect x="2" y="58" width="32" height="21" rx="3" fill="#CBD5E1" stroke="#94A3B8" stroke-width="1.2"/>
                            <circle cx="18" cy="68.5" r="2.3" fill="#64748B"/>
                            <rect x="0" y="79" width="38" height="3.5" rx="1.75" fill="#94A3B8"/>
                        </g>
                    </svg>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <!-- Poin 1 -->
                <div class="col-12 col-lg-4">
                    <div class="iec-rule-card">
                        <div class="iec-rule-visual" aria-hidden="true">
                            <span class="iec-rule-num">1</span>
                            <!-- Ikon Pintu Kelas & Kalender -->
                            <svg viewBox="0 0 60 60" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="6" y="10" width="25" height="42" rx="4" fill="#FDE68A" stroke="#D97706" stroke-width="1.6"/>
                                <path d="M9 12L25 8V48L9 51V12Z" fill="#F59E0B"/>
                                <circle cx="22" cy="30" r="1.8" fill="#FEF3C7"/>
                                <rect x="28" y="22" width="25" height="26" rx="4" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.6"/>
                                <path d="M28 26C28 23.8 29.8 22 32 22H49C51.2 22 53 23.8 53 26V30H28V26Z" fill="#EF4444"/>
                                <rect x="33" y="34" width="4" height="4" rx="1" fill="#94A3B8"/>
                                <rect x="39" y="34" width="4" height="4" rx="1" fill="#2563EB"/>
                                <rect x="45" y="34" width="4" height="4" rx="1" fill="#94A3B8"/>
                                <rect x="33" y="40" width="4" height="4" rx="1" fill="#94A3B8"/>
                                <rect x="39" y="40" width="4" height="4" rx="1" fill="#10B981"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Mendaftar Saat Kelas Sudah Berjalan</h3>
                            <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                                Masuk ke kelas berjalan hanya dibuka selama kelas berjalan kurang dari 2 bulan (kelas berjalan &ge; 2 bulan otomatis ditutup). Materi yang sudah lewat tidak diulang, sehingga siswa harus siap mengikuti pembelajaran berjalan.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Poin 2 -->
                <div class="col-12 col-lg-4">
                    <div class="iec-rule-card">
                        <div class="iec-rule-visual" aria-hidden="true">
                            <span class="iec-rule-num">2</span>
                            <!-- Ikon Lembar Tes Penempatan & Kaca Pembesar -->
                            <svg viewBox="0 0 60 60" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="9" y="11" width="32" height="41" rx="4.5" fill="#FDE68A" stroke="#D97706" stroke-width="1.5"/>
                                <rect x="13" y="16" width="24" height="32" rx="2.5" fill="#FFFFFF"/>
                                <rect x="19" y="8" width="12" height="5" rx="2" fill="#64748B"/>
                                <path d="M16 24L18.5 26.5L22.5 22" stroke="#10B981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <line x1="25" y1="24.5" x2="33" y2="24.5" stroke="#94A3B8" stroke-width="2" stroke-linecap="round"/>
                                <path d="M16 33L18.5 35.5L22.5 31" stroke="#10B981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <line x1="25" y1="33.5" x2="32" y2="33.5" stroke="#94A3B8" stroke-width="2" stroke-linecap="round"/>
                                <circle cx="40" cy="39" r="9" fill="#E0F2FE" stroke="#2563EB" stroke-width="2.6"/>
                                <line x1="46.5" y1="45.5" x2="53" y2="52" stroke="#1E3A8A" stroke-width="3.2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Tes Penempatan Wajib bagi yang Pernah Kursus</h3>
                            <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                                Calon siswa yang sudah pernah kursus bahasa Inggris sebelumnya wajib mengikuti tes penempatan offline. Penentuan level kelas mengikuti hasil tes dari Owner, bukan permintaan pribadi.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Poin 3 -->
                <div class="col-12 col-lg-4">
                    <div class="iec-rule-card">
                        <div class="iec-rule-visual" aria-hidden="true">
                            <span class="iec-rule-num">3</span>
                            <!-- Ikon Siswa SD & Huruf ABC -->
                            <svg viewBox="0 0 60 60" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="21" cy="21" r="9.5" fill="#FDBA74"/>
                                <path d="M11.5 19C11.5 13 15.8 9.5 21 9.5C26.2 9.5 30.5 13 30.5 19C27.5 16.8 24.5 16 21 16C17.5 16 14.5 16.8 11.5 19Z" fill="#7C2D12"/>
                                <circle cx="18" cy="21.5" r="1.3" fill="#1E293B"/>
                                <circle cx="24" cy="21.5" r="1.3" fill="#1E293B"/>
                                <path d="M18.8 25C20.2 26.3 22 26.3 23.3 25" stroke="#9A3412" stroke-width="1.4" stroke-linecap="round"/>
                                <path d="M11 35C11 31.8 15 30.5 21 30.5C27 30.5 31 31.8 31 35V49H11V35Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.3"/>
                                <polygon points="21,31.5 18.8,37 21,45 23.2,37" fill="#DC2626"/>
                                <!-- Balok ABC -->
                                <rect x="33" y="25" width="13" height="13" rx="3" fill="#EF4444"/>
                                <text x="36.5" y="34.8" fill="#FFFFFF" font-size="8.5" font-weight="800" font-family="Arial, sans-serif">A</text>
                                <rect x="27" y="38" width="13" height="13" rx="3" fill="#3B82F6"/>
                                <text x="30.5" y="47.8" fill="#FFFFFF" font-size="8.5" font-weight="800" font-family="Arial, sans-serif">B</text>
                                <rect x="41" y="38" width="13" height="13" rx="3" fill="#10B981"/>
                                <text x="44.2" y="47.8" fill="#FFFFFF" font-size="8.5" font-weight="800" font-family="Arial, sans-serif">C</text>
                            </svg>
                        </div>
                        <div>
                            <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Pemula dan Siswa SD Tidak Perlu Tes</h3>
                            <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                                Pemula yang belum pernah kursus otomatis ditempatkan di Children Level 1 (untuk siswa SD) atau Elementary Level 1 (untuk SMP, SMA, mahasiswa, dan umum).
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Poin 4 -->
                <div class="col-12">
                    <div class="iec-rule-card">
                        <div class="iec-rule-visual" aria-hidden="true">
                            <span class="iec-rule-num">4</span>
                            <!-- Ikon Kelompok Siswa Beragam Jenjang -->
                            <svg viewBox="0 0 60 60" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <!-- Siswa Kiri -->
                                <circle cx="15" cy="26" r="7" fill="#FDBA74"/>
                                <path d="M8 24C8 19.5 11 17 15 17C19 17 22 19.5 22 24H8Z" fill="#DC2626"/>
                                <path d="M6 40C6 36 9.5 34 15 34C20.5 34 24 36 24 40V49H6V40Z" fill="#60A5FA"/>
                                <!-- Siswa Kanan -->
                                <circle cx="45" cy="26" r="7" fill="#FDBA74"/>
                                <path d="M38 24C38 19.5 41 17 45 17C49 17 52 19.5 52 24H38Z" fill="#334155"/>
                                <path d="M36 40C36 36 39.5 34 45 34C50.5 34 54 36 54 40V49H36V40Z" fill="#34D399"/>
                                <!-- Siswa Tengah -->
                                <circle cx="30" cy="23" r="8.5" fill="#FED7AA"/>
                                <path d="M21.5 21C21.5 15.5 25.2 12.5 30 12.5C34.8 12.5 38.5 15.5 38.5 21C35.5 18.8 32.8 18 30 18C27.2 18 24.5 18.8 21.5 21Z" fill="#1E293B"/>
                                <path d="M19 39C19 34.5 23.5 32.5 30 32.5C36.5 32.5 41 34.5 41 39V51H19V39Z" fill="#EF4444"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Satu Jadwal, Kuota 5&ndash;13 Siswa &amp; Antrean</h3>
                            <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                                Setiap siswa memilih satu kelompok hari dan satu sesi (maksimal 13 siswa per kelas). Jika jadwal belum tersedia, pendaftar masuk Daftar Minat hingga terkumpul minimal 5 siswa untuk pembukaan kelas baru. Urutan penempatan dari Waiting List Resmi ditentukan berdasarkan kriteria prioritas sistem dan dapat dipantau lewat portal siswa.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Poin 5 -->
                <div class="col-12">
                    <div class="iec-rule-card">
                        <div class="iec-rule-visual" aria-hidden="true">
                            <span class="iec-rule-num">5</span>
                            <!-- Ikon Dompet & Kode QRIS Pembayaran -->
                            <svg viewBox="0 0 60 60" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <!-- Uang Kertas Hijau -->
                                <rect x="9" y="15" width="26" height="14" rx="3" transform="rotate(-10 9 15)" fill="#22C55E"/>
                                <circle cx="22" cy="20" r="3" fill="#DCFCE7"/>
                                <!-- Dompet Cokelat -->
                                <rect x="6" y="23" width="30" height="23" rx="5" fill="#92400E"/>
                                <path d="M26 31H37V38H26C24.1 38 22.5 36.4 22.5 34.5C22.5 32.6 24.1 31 26 31Z" fill="#B45309"/>
                                <circle cx="26.5" cy="34.5" r="1.6" fill="#FDE68A"/>
                                <!-- Layar HP Kode QRIS -->
                                <rect x="31" y="19" width="22" height="33" rx="4" fill="#1E293B"/>
                                <rect x="33.5" y="22.5" width="17" height="25" rx="2" fill="#FFFFFF"/>
                                <rect x="35.5" y="25" width="5" height="5" fill="#0F172A"/>
                                <rect x="43.5" y="25" width="5" height="5" fill="#0F172A"/>
                                <rect x="35.5" y="33" width="5" height="5" fill="#0F172A"/>
                                <rect x="42.5" y="33" width="2.5" height="2.5" fill="#2563EB"/>
                                <rect x="46" y="35.5" width="2.5" height="2.5" fill="#0F172A"/>
                                <rect x="42.5" y="38" width="6" height="2" rx="1" fill="#10B981"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="fw-bold mb-1" style="font-size: 0.96rem;">Biaya &amp; Pembayaran</h3>
                            <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.6;">
                                Biaya pendaftaran dibayar sekali di awal, dan biaya kursus dibayar setiap bulan sesuai program. Pembayaran (DP atau Lunas) dilakukan setelah jadwal/kelas tersedia dan dikonfirmasi, lalu diverifikasi oleh Admin dan Owner.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="iec-rule-notice">
                <div class="iec-rule-notice-text">
                    <i class="bi bi-check-circle iec-rule-notice-check" aria-hidden="true"></i>
                    <span><strong>Dengan mendaftar</strong>, Anda dianggap sudah membaca dan menyetujui seluruh aturan di atas.</span>
                </div>

                <!-- Lencana Centang Hijau Berpita & Ikon Jempol di Kanan Kotak -->
                <div class="iec-rule-notice-badges" aria-hidden="true">
                    <svg viewBox="0 0 88 52" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <!-- Pita Bawah Lencana -->
                        <polygon points="18,32 13,49 21,45 25,50 27,34" fill="#2563EB"/>
                        <polygon points="32,32 37,49 29,45 25,50 23,34" fill="#3B82F6"/>
                        <!-- Lencana Rosette Centang Hijau -->
                        <circle cx="25" cy="21" r="15" fill="#10B981"/>
                        <circle cx="25" cy="21" r="11.5" fill="#34D399" stroke="#ECFDF5" stroke-width="1.4"/>
                        <path d="M19.5 21.2L23.2 25L30.8 17.2" stroke="#FFFFFF" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <!-- Bintang Kilau Kecil -->
                        <circle cx="46" cy="11" r="2.2" fill="#F59E0B"/>
                        <!-- Ikon Jempol Ramah -->
                        <rect x="49" y="25" width="8" height="16" rx="2.5" fill="#2563EB"/>
                        <path d="M57 26.5L62.2 15.5C63.1 13.8 65.6 14.2 65.8 16.2L65.2 23.5H74.2C76.5 23.5 78 25.5 77.4 27.8L75.2 37.5C74.7 39.6 72.9 41 70.7 41H57V26.5Z" fill="#FDBA74" stroke="#EA580C" stroke-width="1.1"/>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <!-- TENTANG KAMI -->
    <section id="tentang-kami" class="iec-section iec-tentang-section">
        <div class="container">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <h2 class="iec-section-title">Tentang kami</h2>
                    <p class="fw-semibold mb-3" style="font-size: 0.95rem; color: #0D9468;">
                        International English Course (IEC) Parepare
                    </p>
                    <p style="font-size: 0.92rem; color: var(--iec-muted); line-height: 1.7;">
                        IEC adalah lembaga kursus bahasa Inggris di Kota Parepare yang melayani peserta dari usia SD hingga mahasiswa dan masyarakat umum melalui 4 program kursus dan 8 jenjang level yang tersusun bertahap.
                    </p>
                    <p class="mb-4" style="font-size: 0.92rem; color: var(--iec-muted); line-height: 1.7;">
                        Fokus pembelajaran kami sederhana: membantu siswa berani dan lancar berkomunikasi dalam bahasa Inggris, dibimbing oleh pengajar lulusan sarjana pendidikan bahasa Inggris di dalam kelas kecil yang nyaman.
                    </p>
                    <a href="{{ route('pendaftaran') }}" class="btn-iec-green-pill">
                        <span>Mulai daftar</span>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="col-lg-6">
                    <div class="iec-about-card">
                        <div class="iec-about-card-head">
                            <span class="iec-about-head-icon" aria-hidden="true">
                                <i class="bi bi-telephone-fill"></i>
                            </span>
                            <h3 class="iec-about-head-title">Hubungi &amp; Kunjungi Kami</h3>
                        </div>

                        <div class="iec-about-row">
                            <span class="iec-about-icon iec-about-icon--loc" aria-hidden="true">
                                <i class="bi bi-geo-alt-fill"></i>
                            </span>
                            <div>
                                <div class="iec-about-label">Alamat</div>
                                <div class="iec-about-val">{{ $officeAddress }}</div>
                            </div>
                        </div>

                        <div class="iec-about-row">
                            <span class="iec-about-icon iec-about-icon--clock" aria-hidden="true">
                                <i class="bi bi-clock"></i>
                            </span>
                            <div>
                                <div class="iec-about-label">Jam buka</div>
                                <div class="iec-about-val">{{ $officeHours }}</div>
                            </div>
                        </div>

                        <div class="iec-about-row">
                            <span class="iec-about-icon iec-about-icon--wa" aria-hidden="true">
                                <i class="bi bi-whatsapp"></i>
                            </span>
                            <div>
                                <div class="iec-about-label">WhatsApp</div>
                                <div class="iec-about-val">
                                    @if($waUrl)
                                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none" style="color: #0D9468;">+62 822-9325-9049</a>
                                    @else
                                        +62 822-9325-9049
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="iec-about-row">
                            <span class="iec-about-icon iec-about-icon--ig" aria-hidden="true">
                                <i class="bi bi-instagram"></i>
                            </span>
                            <div>
                                <div class="iec-about-label">Instagram</div>
                                <div class="iec-about-val">@iec.parepare</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- H. CARA MENDAFTAR -->
    <section id="cara-daftar" class="iec-section iec-cara-daftar-section">
        <div class="container">
            <div class="text-center mx-auto mb-4 mb-lg-5" style="max-width: 540px;">
                <h2 class="iec-section-title">Cara Mendaftar</h2>
                <p class="iec-section-sub mx-auto mb-0">
                    Hanya tiga langkah praktis untuk memulai belajar bahasa Inggris di IEC Parepare.
                </p>
            </div>

            <div class="row g-4 iec-steps-row">
                <!-- Langkah 1 -->
                <div class="col-md-4 iec-step-col">
                    <div class="iec-step-card">
                        <span class="iec-step-num">1</span>
                        <div class="iec-step-illus" aria-hidden="true">
                            <!-- Ilustrasi Formulir & Pensil -->
                            <svg viewBox="0 0 88 88" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="43" cy="46" r="32" fill="#E0F2FE"/>
                                <rect x="20" y="16" width="42" height="54" rx="6" fill="#FFFFFF" stroke="#2563EB" stroke-width="2.2"/>
                                <rect x="32" y="12" width="18" height="8" rx="3" fill="#0D9468"/>
                                <circle cx="41" cy="31" r="6" fill="#FDE68A" stroke="#D97706" stroke-width="1.6"/>
                                <path d="M33 43C33 39.5 36.5 38 41 38C45.5 38 49 39.5 49 43" stroke="#D97706" stroke-width="1.8" stroke-linecap="round"/>
                                <rect x="27" y="48" width="28" height="3.5" rx="1.75" fill="#BFDBFE"/>
                                <rect x="27" y="55" width="22" height="3.5" rx="1.75" fill="#93C5FD"/>
                                <rect x="27" y="61.5" width="16" height="3.5" rx="1.75" fill="#A7F3D0"/>
                                <g transform="translate(62, 26) rotate(32)">
                                    <rect x="0" y="5" width="9" height="30" rx="2" fill="#F59E0B" stroke="#B45309" stroke-width="1.3"/>
                                    <rect x="0" y="0" width="9" height="6" rx="1.8" fill="#F472B6"/>
                                    <polygon points="0,35 9,35 4.5,44" fill="#FDE68A"/>
                                    <polygon points="2.8,40 6.2,40 4.5,44" fill="#1E293B"/>
                                </g>
                            </svg>
                        </div>
                        <h3 class="fw-bold mb-2" style="font-size: 1.04rem;">Isi Data Diri</h3>
                        <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.62;">
                            Calon siswa mengisi formulir pendaftaran online melalui sistem registrasi IEC.
                        </p>
                    </div>
                    <!-- Panah Putus-Putus Melengkung 1 -> 2 -->
                    <svg class="iec-step-arrow" viewBox="0 0 60 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M3 18C18 5 40 5 54 16" stroke="#86C5A6" stroke-width="2" stroke-dasharray="4 4" stroke-linecap="round"/>
                        <path d="M49 10L56 17L47 19" stroke="#0D9468" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>

                <!-- Langkah 2 -->
                <div class="col-md-4 iec-step-col">
                    <div class="iec-step-card">
                        <span class="iec-step-num">2</span>
                        <div class="iec-step-illus" aria-hidden="true">
                            <!-- Ilustrasi Kalender & Jam -->
                            <svg viewBox="0 0 88 88" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="43" cy="46" r="32" fill="#ECFDF5"/>
                                <rect x="17" y="20" width="46" height="44" rx="7" fill="#FFFFFF" stroke="#94A3B8" stroke-width="2"/>
                                <path d="M17 27C17 23.1 20.1 20 24 20H56C59.9 20 63 23.1 63 27V33H17V27Z" fill="#EF4444"/>
                                <rect x="27" y="15" width="4.5" height="9" rx="2.2" fill="#475569"/>
                                <rect x="48.5" y="15" width="4.5" height="9" rx="2.2" fill="#475569"/>
                                <rect x="24" y="39" width="7" height="6" rx="1.5" fill="#E2E8F0"/>
                                <rect x="35" y="39" width="7" height="6" rx="1.5" fill="#10B981"/>
                                <rect x="46" y="39" width="7" height="6" rx="1.5" fill="#E2E8F0"/>
                                <rect x="24" y="49" width="7" height="6" rx="1.5" fill="#10B981"/>
                                <rect x="35" y="49" width="7" height="6" rx="1.5" fill="#E2E8F0"/>
                                <!-- Jam di Kanan Bawah Kalender -->
                                <circle cx="58" cy="56" r="14" fill="#FFFFFF" stroke="#0D9468" stroke-width="3"/>
                                <line x1="58" y1="56" x2="58" y2="48.5" stroke="#064E3B" stroke-width="2.2" stroke-linecap="round"/>
                                <line x1="58" y1="56" x2="64" y2="59" stroke="#0D9468" stroke-width="2.2" stroke-linecap="round"/>
                                <circle cx="58" cy="56" r="1.8" fill="#0D9468"/>
                            </svg>
                        </div>
                        <h3 class="fw-bold mb-2" style="font-size: 1.04rem;">Pilih Jadwal</h3>
                        <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.62;">
                            Calon siswa memilih satu jadwal belajar yang tersedia sesuai kebutuhan dan rutinitas.
                        </p>
                    </div>
                    <!-- Panah Putus-Putus Melengkung 2 -> 3 -->
                    <svg class="iec-step-arrow" viewBox="0 0 60 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M3 18C18 5 40 5 54 16" stroke="#86C5A6" stroke-width="2" stroke-dasharray="4 4" stroke-linecap="round"/>
                        <path d="M49 10L56 17L47 19" stroke="#0D9468" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>

                <!-- Langkah 3 -->
                <div class="col-md-4 iec-step-col">
                    <div class="iec-step-card">
                        <span class="iec-step-num">3</span>
                        <div class="iec-step-illus" aria-hidden="true">
                            <!-- Ilustrasi Dashboard Status Bercentang -->
                            <svg viewBox="0 0 88 88" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="43" cy="46" r="32" fill="#EFF6FF"/>
                                <rect x="15" y="22" width="52" height="42" rx="6" fill="#FFFFFF" stroke="#3B82F6" stroke-width="2"/>
                                <path d="M15 28C15 24.7 17.7 22 21 22H61C64.3 22 67 24.7 67 28V32H15V28Z" fill="#1E3A8A"/>
                                <circle cx="21" cy="27" r="1.7" fill="#F87171"/>
                                <circle cx="26" cy="27" r="1.7" fill="#FBBF24"/>
                                <circle cx="31" cy="27" r="1.7" fill="#4ADE80"/>
                                <rect x="15" y="32" width="14" height="32" fill="#DBEAFE"/>
                                <circle cx="36" cy="40" r="3" fill="#10B981"/>
                                <rect x="42" y="38.2" width="18" height="3.5" rx="1.75" fill="#93C5FD"/>
                                <circle cx="36" cy="49" r="3" fill="#F59E0B"/>
                                <rect x="42" y="47.2" width="15" height="3.5" rx="1.75" fill="#CBD5E1"/>
                                <circle cx="36" cy="57" r="3" fill="#3B82F6"/>
                                <rect x="42" y="55.2" width="17" height="3.5" rx="1.75" fill="#CBD5E1"/>
                                <!-- Lencana Centang Hijau di Pojok Kanan Atas Dashboard -->
                                <circle cx="64" cy="27" r="11" fill="#10B981" stroke="#FFFFFF" stroke-width="2.4"/>
                                <path d="M59.2 27.2L62.5 30.5L69.2 23.8" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <h3 class="fw-bold mb-2" style="font-size: 1.04rem;">Pantau Status</h3>
                        <p class="mb-0" style="font-size: 0.85rem; color: var(--iec-muted); line-height: 1.62;">
                            Calon siswa memantau perkembangan pendaftaran, penawaran kelas, dan antrean melalui akun siswa.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- I. CALL TO ACTION -->
    <section class="iec-cta-section">
        <div class="container">
            <div class="iec-cta-box">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7 text-center text-lg-start">
                        <h2>Siap mulai belajar bulan ini?</h2>
                        <p class="mx-auto mx-lg-0">Kelas dibatasi maksimal 13 siswa per kelompok. Daftarkan diri Anda sekarang melalui sistem IEC.</p>
                        <div class="d-flex flex-wrap justify-content-center justify-content-lg-start align-items-center gap-3">
                            <a href="{{ route('pendaftaran') }}" class="btn-iec-cta-orange">Daftar Sekarang</a>
                            @if($waUrl)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn-iec-cta-wa-outline">
                                    <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                    <span>Tanya melalui WhatsApp</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <!-- Ilustrasi Ceria Siswa Lintas Jenjang (Anak SD, Pelajar SMA/SMK Bertoga & Sertifikat, Peserta Umum) -->
                        <div class="iec-cta-illus" aria-hidden="true">
                            <svg viewBox="0 0 340 210" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <!-- Latar lingkaran cahaya lembut -->
                                <circle cx="182" cy="116" r="84" fill="#FFFFFF" fill-opacity="0.08"/>
                                <!-- Topi Toga Melayang & Konfeti -->
                                <g transform="translate(178, 12) rotate(-10)">
                                    <polygon points="22,4 44,12 22,20 0,12" fill="#1E293B"/>
                                    <path d="M10 15V22C10 24.5 15.5 26.5 22 26.5C28.5 26.5 34 24.5 34 22V15" fill="#334155"/>
                                    <line x1="39" y1="14" x2="39" y2="24" stroke="#FACC15" stroke-width="2" stroke-linecap="round"/>
                                </g>
                                <!-- Balok Huruf A B C Melayang -->
                                <rect x="252" y="26" width="18" height="18" rx="4" transform="rotate(-12 252 26)" fill="#EF4444"/>
                                <text x="257" y="38.5" fill="#FFFFFF" font-size="10" font-weight="800" font-family="Arial, sans-serif">A</text>
                                <rect x="275" y="20" width="18" height="18" rx="4" transform="rotate(10 275 20)" fill="#3B82F6"/>
                                <text x="280" y="33" fill="#FFFFFF" font-size="10" font-weight="800" font-family="Arial, sans-serif">B</text>
                                <rect x="272" y="43" width="18" height="18" rx="4" transform="rotate(6 272 43)" fill="#F59E0B"/>
                                <text x="277" y="56" fill="#FFFFFF" font-size="10" font-weight="800" font-family="Arial, sans-serif">C</text>

                                <!-- Balon Chat Inggris Kiri Atas -->
                                <rect x="44" y="48" width="36" height="22" rx="7" fill="#FFFFFF"/>
                                <polygon points="64,70 72,70 68,77" fill="#FFFFFF"/>
                                <circle cx="55" cy="59" r="2" fill="#0D9468"/>
                                <circle cx="62" cy="59" r="2" fill="#0D9468"/>
                                <circle cx="69" cy="59" r="2" fill="#0D9468"/>

                                <!-- Bintang & Kilau -->
                                <circle cx="110" cy="30" r="3" fill="#FDE047"/>
                                <circle cx="38" cy="118" r="2.8" fill="#FDE047"/>
                                <circle cx="308" cy="96" r="3.2" fill="#FDE047"/>

                                <!-- 1. Anak SD Berseragam Merah-Putih (Kiri) -->
                                <g transform="translate(52, 90)">
                                    <path d="M12 52L2 34" stroke="#FDBA74" stroke-width="6.5" stroke-linecap="round"/>
                                    <rect x="16" y="46" width="34" height="32" rx="8" fill="#F59E0B"/>
                                    <circle cx="33" cy="26" r="14" fill="#FDBA74"/>
                                    <path d="M19 21C19 12.5 25.2 7.5 33 7.5C40.8 7.5 47 12.5 47 21H19Z" fill="#DC2626"/>
                                    <rect x="19" y="19" width="28" height="3.5" fill="#FFFFFF"/>
                                    <circle cx="28.5" cy="27" r="1.7" fill="#1E293B"/>
                                    <circle cx="37.5" cy="27" r="1.7" fill="#1E293B"/>
                                    <path d="M29 32C31 34 35 34 37 32" stroke="#9A3412" stroke-width="1.8" stroke-linecap="round"/>
                                    <path d="M18 44C18 40.5 23 39 33 39C43 39 48 40.5 48 44V84H18V44Z" fill="#FFFFFF"/>
                                    <polygon points="33,40 29.5,49 33,64 36.5,49" fill="#DC2626"/>
                                    <rect x="19" y="82" width="28" height="24" rx="3" fill="#DC2626"/>
                                </g>

                                <!-- 3. Peserta Umum / Mahasiswa Ceria (Kanan) -->
                                <g transform="translate(204, 60)">
                                    <!-- Tangan kanan melambai -->
                                    <path d="M62 66L78 44" stroke="#FDBA74" stroke-width="7" stroke-linecap="round"/>
                                    <circle cx="38" cy="30" r="15" fill="#FDBA74"/>
                                    <path d="M23 27C23 16.5 29.5 11 38 11C46.5 11 53 16.5 53 27C48.5 22.8 43.5 21.5 38 21.5C32.5 21.5 27.5 22.8 23 27Z" fill="#1E293B"/>
                                    <circle cx="33" cy="30.5" r="1.7" fill="#1E293B"/>
                                    <circle cx="43" cy="30.5" r="1.7" fill="#1E293B"/>
                                    <path d="M34 36.2C36.2 38.2 40 38.2 42.2 36.2" stroke="#9A3412" stroke-width="1.8" stroke-linecap="round"/>
                                    <!-- Sweater Kuning Hangat -->
                                    <path d="M16 54C16 48.5 24 46 38 46C52 46 60 48.5 60 54V112H16V54Z" fill="#FBBF24"/>
                                    <!-- Buku Modul Hijau -->
                                    <rect x="22" y="72" width="22" height="28" rx="3.5" fill="#10B981" stroke="#FFFFFF" stroke-width="1.5"/>
                                    <circle cx="44" cy="86" r="4.5" fill="#FDBA74"/>
                                    <rect x="19" y="110" width="38" height="32" rx="4" fill="#1E3A8A"/>
                                </g>

                                <!-- 2. Pelajar SMA/SMK Bertoga & Memegang Gulungan Sertifikat (Tengah Depan) -->
                                <g transform="translate(124, 62)">
                                    <!-- Tangan mengangkat gulungan sertifikat -->
                                    <path d="M14 58L2 24" stroke="#FDBA74" stroke-width="7" stroke-linecap="round"/>
                                    <!-- Gulungan Sertifikat Resmi IEC -->
                                    <g transform="translate(-14, 14) rotate(-24)">
                                        <rect x="0" y="0" width="30" height="9" rx="4.5" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.2"/>
                                        <rect x="12" y="-0.5" width="5" height="10" rx="1" fill="#EF4444"/>
                                    </g>
                                    <!-- Rambut & Wajah -->
                                    <path d="M22 36C22 21 31 14 43 14C55 14 64 21 64 36V56H22V36Z" fill="#1E293B"/>
                                    <circle cx="43" cy="35" r="14.5" fill="#FED7AA"/>
                                    <!-- Toga di Kepala -->
                                    <polygon points="43,10 66,18 43,26 20,18" fill="#1E293B"/>
                                    <line x1="60" y1="20" x2="60" y2="30" stroke="#FACC15" stroke-width="2" stroke-linecap="round"/>
                                    <circle cx="38" cy="35.5" r="1.7" fill="#1E293B"/>
                                    <circle cx="48" cy="35.5" r="1.7" fill="#1E293B"/>
                                    <path d="M38.8 41C41.2 43.4 45 43.4 47.4 41" stroke="#9A3412" stroke-width="1.8" stroke-linecap="round"/>
                                    <!-- Kemeja Putih & Dasi Abu/Biru SMA -->
                                    <path d="M23 56C23 51 30 49 43 49C56 49 63 51 63 56V112H23V56Z" fill="#EFF6FF"/>
                                    <polygon points="43,50 39.2,60 43,76 46.8,60" fill="#3B82F6"/>
                                    <!-- Buku Merah yang dipeluk -->
                                    <rect x="37" y="75" width="21" height="27" rx="3.5" fill="#EF4444" stroke="#FFFFFF" stroke-width="1.5"/>
                                    <circle cx="36" cy="89" r="4.5" fill="#FED7AA"/>
                                    <rect x="25" y="110" width="36" height="30" rx="4" fill="#475569"/>
                                </g>
                            </svg>
                        </div>
                    </div>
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

<!-- Modal Lightbox Perbesar Foto Kegiatan IEC -->
<div class="modal fade" id="iecHeroLightbox" tabindex="-1" aria-label="Pratinjau Foto Kegiatan IEC" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 bg-transparent shadow-none">
            <div class="position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-2 p-2 rounded-circle" data-bs-dismiss="modal" aria-label="Tutup" style="z-index: 5; background-color: rgba(4, 55, 35, 0.72); opacity: 1;"></button>
                <img id="iecLightboxImg" src="" alt="Foto Kegiatan IEC Parepare" class="iec-lightbox-img shadow-lg">
                <button type="button" id="iecLightboxPrev" class="iec-hero-nav-btn iec-hero-nav-btn--prev" aria-label="Foto sebelumnya">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" id="iecLightboxNext" class="iec-hero-nav-btn iec-hero-nav-btn--next" aria-label="Foto berikutnya">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function () {
        const navCollapse = document.getElementById('berandaNav');
        if (navCollapse) {
            navCollapse.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (navCollapse.classList.contains('show')) {
                        const instance = bootstrap.Collapse.getInstance(navCollapse);
                        if (instance) instance.hide();
                    }
                });
            });
        }

        const sliderEl = document.getElementById('iecHeroPhotoSlider');
        const dotBtns = sliderEl ? sliderEl.querySelectorAll('.iec-hero-dots button') : [];
        const photos = Array.from(document.querySelectorAll('#iecHeroPhotoSlider .js-open-hero-lightbox')).map(function (img) {
            return { src: img.getAttribute('src'), alt: img.getAttribute('alt') };
        });

        if (sliderEl && dotBtns.length) {
            sliderEl.addEventListener('slide.bs.carousel', function (e) {
                dotBtns.forEach(function (btn, i) {
                    btn.classList.toggle('active', i === e.to);
                });
            });
        }

        const lightboxEl = document.getElementById('iecHeroLightbox');
        const lightboxImg = document.getElementById('iecLightboxImg');
        const prevBtn = document.getElementById('iecLightboxPrev');
        const nextBtn = document.getElementById('iecLightboxNext');
        let activePhotoIdx = 0;

        function showLightboxPhoto(idx) {
            if (!photos.length || !lightboxImg) return;
            activePhotoIdx = (idx + photos.length) % photos.length;
            lightboxImg.src = photos[activePhotoIdx].src;
            lightboxImg.alt = photos[activePhotoIdx].alt;
        }

        document.addEventListener('click', function (e) {
            const img = e.target.closest('.js-open-hero-lightbox');
            if (!img || !lightboxEl) return;
            showLightboxPhoto(Number(img.getAttribute('data-photo-index')) || 0);
            bootstrap.Modal.getOrCreateInstance(lightboxEl).show();
        });

        if (prevBtn) prevBtn.addEventListener('click', function () { showLightboxPhoto(activePhotoIdx - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function () { showLightboxPhoto(activePhotoIdx + 1); });

        if (lightboxEl) {
            document.addEventListener('keydown', function (e) {
                if (!lightboxEl.classList.contains('show')) return;
                if (e.key === 'ArrowLeft') showLightboxPhoto(activePhotoIdx - 1);
                if (e.key === 'ArrowRight') showLightboxPhoto(activePhotoIdx + 1);
            });
        }
    })();
</script>
</body>
</html>
