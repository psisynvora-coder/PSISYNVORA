@extends('layouts.public')

@section('title', 'Informasi Kelas & Biaya — International English Course')

@push('styles')
<style>
    .kelas-page-kicker {
        font-size: 0.75rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #0A733E;
        margin-bottom: 6px;
    }

    .kelas-page-title {
        font-size: clamp(1.65rem, 2.8vw, 2.05rem);
        font-weight: 800;
        color: #132A1F;
        letter-spacing: -0.02em;
        margin-bottom: 6px;
    }

    .kelas-page-sub {
        font-size: 0.93rem;
        color: #52635A;
        margin-bottom: 0;
    }

    /* Program Card */
    .kelas-card {
        background-color: #FFFFFF;
        border: 1px solid #DFEAE4;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 6px 20px rgba(13, 46, 30, 0.05);
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .kelas-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 26px rgba(13, 46, 30, 0.08);
    }

    /* Green Header */
    .kelas-card-header {
        background: linear-gradient(135deg, #0D7A43 0%, #096637 100%);
        color: #FFFFFF;
        padding: 18px 20px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
    }

    .kelas-header-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .kelas-header-icon {
        width: 44px;
        height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.95rem;
        color: #FFFFFF;
        flex-shrink: 0;
        line-height: 1;
    }

    .kelas-header-name {
        font-size: 1.38rem;
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -0.015em;
        margin-bottom: 6px;
    }

    .kelas-level-pill {
        display: inline-block;
        background-color: #F4CE45;
        color: #163322;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 12px;
        border-radius: 999px;
        line-height: 1.25;
    }

    .kelas-fee-stack {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 7px;
    }

    .kelas-fee-badge {
        background-color: #FFFFFF;
        color: #1D3127;
        border-radius: 999px;
        padding: 5px 13px;
        font-size: 0.76rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    }

    .kelas-fee-badge strong {
        font-weight: 800;
        color: #12261C;
    }

    .kelas-fee-icon-dp {
        color: #C93B3B;
        font-size: 0.86rem;
    }

    .kelas-fee-icon-kursus {
        color: #0A733E;
        font-size: 0.86rem;
    }

    /* Card Body */
    .kelas-card-body {
        padding: 20px 20px 18px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .kelas-desc {
        font-size: 0.89rem;
        line-height: 1.55;
        color: #2A3B32;
        margin-bottom: 16px;
    }

    .kelas-levels-wrap {
        display: flex;
        flex-direction: column;
        gap: 11px;
        margin-bottom: 16px;
    }

    .kelas-level-item {
        background-color: #F2F7F4;
        border: 1px solid #E4EFE9;
        border-radius: 12px;
        padding: 13px 15px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }

    .kelas-level-main {
        display: flex;
        align-items: flex-start;
        gap: 11px;
    }

    .kelas-level-book {
        color: #0A733E;
        font-size: 1.15rem;
        line-height: 1;
        margin-top: 2px;
        flex-shrink: 0;
    }

    .kelas-level-title {
        font-size: 0.93rem;
        font-weight: 700;
        color: #132A1F;
        margin-bottom: 3px;
    }

    .kelas-level-desc {
        font-size: 0.81rem;
        line-height: 1.48;
        color: #4D5E55;
        margin: 0;
    }

    .kelas-level-tag {
        background-color: #FFFFFF;
        color: #0A733E;
        border: 1px solid #C8E0D2;
        border-radius: 8px;
        padding: 4px 11px;
        font-size: 0.74rem;
        font-weight: 600;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* Card Bottom Meta (Kuota & Syarat) */
    .kelas-card-meta {
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid #E6EFEA;
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        gap: 12px;
        font-size: 0.79rem;
        color: #2A3B32;
        line-height: 1.4;
    }

    .kelas-meta-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .kelas-meta-item i {
        color: #0A733E;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .kelas-meta-divider {
        width: 1px;
        height: 26px;
        background-color: #D7E4DD;
    }

    /* CTA Banner */
    .kelas-cta {
        background-color: #EBF5EF;
        border: 1px solid #D3E7DB;
        border-radius: 16px;
        padding: 22px 28px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
    }

    .kelas-cta-left {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .kelas-cta-art {
        width: 78px;
        height: 62px;
        flex-shrink: 0;
    }

    .kelas-cta-sep {
        width: 1px;
        height: 46px;
        background-color: #C7DED0;
        flex-shrink: 0;
    }

    .kelas-cta-title {
        font-size: 1.12rem;
        font-weight: 800;
        color: #103A24;
        margin-bottom: 4px;
    }

    .kelas-cta-sub {
        font-size: 0.89rem;
        color: #3E5649;
        margin: 0;
    }

    .kelas-cta-btn {
        background-color: #0A733E;
        color: #FFFFFF;
        border: 1px solid #0A733E;
        border-radius: 10px;
        padding: 12px 22px;
        font-size: 0.92rem;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 9px;
        transition: background-color 0.16s ease, transform 0.16s ease;
        white-space: nowrap;
    }

    .kelas-cta-btn:hover {
        background-color: #075B30;
        border-color: #075B30;
        color: #FFFFFF;
        transform: translateY(-1px);
    }

    /* Mobile Adjustments */
    @media (max-width: 575.98px) {
        .kelas-card-header {
            padding: 16px;
        }

        .kelas-fee-stack {
            align-items: flex-start;
            width: 100%;
        }

        .kelas-fee-badge {
            width: 100%;
            justify-content: flex-start;
        }

        .kelas-card-body {
            padding: 16px;
        }

        .kelas-level-item {
            flex-direction: column;
            gap: 10px;
        }

        .kelas-card-meta {
            grid-template-columns: 1fr;
            gap: 8px;
        }

        .kelas-meta-divider {
            display: none;
        }

        .kelas-cta {
            padding: 20px 18px;
        }

        .kelas-cta-left {
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }

        .kelas-cta-sep {
            display: none;
        }

        .kelas-cta-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')
<div class="container">
    <!-- Header -->
    <div class="mb-4">
        <div class="kelas-page-kicker">PROGRAM &amp; TARIF KURSUS</div>
        <h1 class="kelas-page-title">Informasi Kelas &amp; Biaya IEC</h1>
        <p class="kelas-page-sub">
            Setiap program terdiri dari Level 1 dan Level 2 dengan kelompok jadwal dan kuota masing-masing (maksimal 13 siswa per kelompok).
        </p>
    </div>

    @php
        $kelasList = collect(config('iec_payment.programs', []))->map(function ($p) {
            return [
                'nama' => $p['nama'],
                'icon' => $p['icon'],
                'daftar' => 'Rp' . number_format($p['biaya_pendaftaran'], 0, ',', '.'),
                'kursus' => 'Rp' . number_format($p['biaya_kursus'], 0, ',', '.') . ' / Bulan',
                'desc' => $p['desc'],
            ];
        })->values()->all();
    @endphp

    <!-- Ringkasan Tabel Biaya (Mudah Dibandingkan di HP & Desktop) -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="iec-card-title mb-0">Ringkasan Biaya Program IEC</div>
                <div class="text-iec-muted" style="font-size: 13.5px;">Tarif resmi biaya pendaftaran (DP) dan biaya kursus bulanan.</div>
            </div>
            <a href="{{ route('pendaftaran') }}" class="btn btn-iec-amber">
                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Daftar Sekarang
            </a>
        </div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Program</th>
                        <th>Level</th>
                        <th class="iec-num">Biaya Pendaftaran (DP)</th>
                        <th class="iec-num">Biaya Kursus / Bulan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($kelasList as $k)
                        <tr>
                            <td class="fw-bold">{{ $k['nama'] }}</td>
                            <td>Level 1 &amp; 2</td>
                            <td class="iec-num fw-bold text-iec">{{ $k['daftar'] }}</td>
                            <td class="iec-num fw-semibold">{{ $k['kursus'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2-Column Program Grid -->
    <div class="row g-4 mb-4">
        @foreach($kelasList as $k)
            <div class="col-lg-6">
                <div class="kelas-card">
                    <!-- Green Header -->
                    <div class="kelas-card-header">
                        <div class="kelas-header-left">
                            <div class="kelas-header-icon" aria-hidden="true">
                                <i class="bi {{ $k['icon'] }}"></i>
                            </div>
                            <div>
                                <div class="kelas-header-name">{{ $k['nama'] }}</div>
                                <span class="kelas-level-pill">Level 1 &amp; 2</span>
                            </div>
                        </div>

                        <div class="kelas-fee-stack">
                            <span class="kelas-fee-badge">
                                <i class="bi bi-calendar-check-fill kelas-fee-icon-dp"></i>
                                <span>Pendaftaran (DP): <strong>{{ $k['daftar'] }}</strong></span>
                            </span>
                            <span class="kelas-fee-badge">
                                <i class="bi bi-calendar2-week kelas-fee-icon-kursus"></i>
                                <span>Kursus: <strong>{{ $k['kursus'] }}</strong></span>
                            </span>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="kelas-card-body">
                        <p class="kelas-desc">{{ $k['desc'] }}</p>

                        <div class="kelas-levels-wrap">
                            <!-- Level 1 -->
                            <div class="kelas-level-item">
                                <div class="kelas-level-main">
                                    <i class="bi bi-book kelas-level-book" aria-hidden="true"></i>
                                    <div>
                                        <div class="kelas-level-title">Level 1</div>
                                        <p class="kelas-level-desc">
                                            Pembelajaran materi dasar terstruktur untuk membangun pondasi kemahiran bahasa Inggris.
                                        </p>
                                    </div>
                                </div>
                                <span class="kelas-level-tag">Tingkat Dasar</span>
                            </div>

                            <!-- Level 2 -->
                            <div class="kelas-level-item">
                                <div class="kelas-level-main">
                                    <i class="bi bi-book kelas-level-book" aria-hidden="true"></i>
                                    <div>
                                        <div class="kelas-level-title">Level 2</div>
                                        <p class="kelas-level-desc">
                                            Pendalaman materi dan percakapan aktif untuk penguasaan bahasa Inggris tingkat lanjut.
                                        </p>
                                    </div>
                                </div>
                                <span class="kelas-level-tag">Tingkat Lanjutan</span>
                            </div>
                        </div>

                        <!-- Quota & Requirement Row -->
                        <div class="kelas-card-meta">
                            <div class="kelas-meta-item">
                                <i class="bi bi-people-fill" aria-hidden="true"></i>
                                <span><strong>Kuota:</strong> Maksimal 13 siswa per kelompok</span>
                            </div>
                            <div class="kelas-meta-divider" aria-hidden="true"></div>
                            <div class="kelas-meta-item">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span><strong>Syarat:</strong> Lulus ujian Level 1 sebelum ke Level 2</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- CTA Section -->
    <div class="kelas-cta">
        <div class="kelas-cta-left">
            <svg class="kelas-cta-art" viewBox="0 0 96 76" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <!-- Green Book -->
                <path d="M12 49L46 37L82 47L48 61L12 49Z" fill="#22A861"/>
                <path d="M12 49V57L48 70L82 55V47L48 61L12 49Z" fill="#0F7A43"/>
                <path d="M48 61L80 48.5V54.5L48 67.5V61Z" fill="#F4F8F5"/>
                <!-- Graduation Cap -->
                <path d="M27 29V40C27 44 36 48 48 48C60 48 69 44 69 40V29L48 36L27 29Z" fill="#334155"/>
                <path d="M14 24L48 12L82 24L48 36L14 24Z" fill="#475569"/>
                <circle cx="48" cy="24" r="2.5" fill="#F59E0B"/>
                <path d="M48 24L65 30V44" stroke="#F59E0B" stroke-width="2.5" stroke-linecap="round"/>
                <circle cx="65" cy="45" r="3" fill="#F59E0B"/>
                <!-- Sparkle lines -->
                <path d="M77 15L82 11M81 21L87 20" stroke="#F59E0B" stroke-width="2.2" stroke-linecap="round"/>
            </svg>
            <div class="kelas-cta-sep" aria-hidden="true"></div>
            <div>
                <div class="kelas-cta-title">Tertarik bergabung dengan salah satu program IEC?</div>
                <p class="kelas-cta-sub">Daftarkan diri Anda sekarang dan pilih jadwal belajar yang paling sesuai.</p>
            </div>
        </div>

        <a href="{{ route('pendaftaran') }}" class="kelas-cta-btn">
            <i class="bi bi-person-plus" aria-hidden="true"></i>
            <span>Daftar Sekarang</span>
            <i class="bi bi-chevron-right" style="font-size: 0.8rem;" aria-hidden="true"></i>
        </a>
    </div>

    <div class="mt-4">
        @include('partials.whatsapp-help-button', [
            'mode' => 'card',
            'title' => 'Masih Bingung Memilih Program atau Jadwal?',
            'description' => 'Tanyakan langsung ke Admin IEC melalui WhatsApp sebelum mendaftar.',
            'buttonLabel' => 'Konsultasi via WhatsApp',
            'message' => 'Halo Admin IEC, saya ingin berkonsultasi mengenai pilihan kelas dan biaya kursus.',
        ])
    </div>
</div>
@endsection
