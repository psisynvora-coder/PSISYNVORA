@extends('layouts.dashboard')

@section('title', 'Informasi Kelas — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    /* Banner with subtle decorative open book */
    .ik-banner {
        background: linear-gradient(135deg, #097A4A 0%, #07613B 100%);
        color: #FFFFFF;
        border-radius: 14px;
        padding: 24px 28px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        position: relative;
        overflow: hidden;
    }

    .ik-banner h1 {
        font-size: 1.65rem;
        font-weight: 800;
        margin: 0 0 5px 0;
        letter-spacing: -0.02em;
    }

    .ik-banner p {
        margin: 0;
        font-size: 0.9rem;
        color: rgba(255, 255, 255, 0.9);
    }

    .ik-banner-art {
        width: 68px;
        height: 54px;
        opacity: 0.24;
        flex-shrink: 0;
    }

    /* Kelompok Tujuan Anda Card */
    .ik-target-card {
        background-color: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-radius: 14px;
        padding: 24px 28px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 28px;
    }

    .ik-target-visual {
        width: 112px;
        height: 112px;
        border-radius: 50%;
        background-color: #EDF7F1;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ik-target-divider {
        width: 1px;
        align-self: stretch;
        background-color: #E6EFEA;
        flex-shrink: 0;
    }

    .ik-target-kicker {
        font-size: 0.98rem;
        font-weight: 700;
        color: #085A34;
        margin-bottom: 8px;
    }

    .ik-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 4px 12px;
        border-radius: 999px;
        margin-bottom: 10px;
    }

    .ik-status-badge.waiting {
        background-color: #FEF3C7;
        color: #92400E;
    }

    .ik-status-badge.placed {
        background-color: #EBF6F0;
        color: #097A4A;
    }

    .ik-target-heading {
        font-size: 1.45rem;
        font-weight: 800;
        color: #132A1F;
        letter-spacing: -0.02em;
        margin-bottom: 6px;
    }

    .ik-target-desc {
        font-size: 0.89rem;
        color: #4D5E55;
        line-height: 1.6;
        margin: 0;
    }

    .ik-placement-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 24px;
        margin-top: 12px;
    }

    .ik-placement-item {
        font-size: 0.86rem;
    }

    .ik-placement-label {
        color: #667085;
        font-size: 0.78rem;
        font-weight: 600;
        margin-bottom: 2px;
    }

    .ik-placement-val {
        color: #132A1F;
        font-weight: 700;
    }

    /* Waiting List Info Strip */
    .ik-notice-box {
        border-radius: 12px;
        padding: 13px 18px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 0.87rem;
        line-height: 1.5;
    }

    .ik-notice-box.tone-green {
        background-color: #EBF6F0;
        border: 1px solid #D3EAE0;
        color: #163C29;
    }

    .ik-notice-box.tone-amber {
        background-color: #FFFBEB;
        border: 1px solid #F3E0A3;
        color: #5C4308;
    }

    .ik-notice-icon {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.95rem;
    }

    .ik-notice-box.tone-green .ik-notice-icon {
        background-color: #D5EFE2;
        color: #097A4A;
    }

    .ik-notice-box.tone-amber .ik-notice-icon {
        background-color: #FDE68A;
        color: #92400E;
    }

    /* Section Title */
    .ik-section-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: #085A34;
        margin-bottom: 14px;
    }

    /* Program Cards (2 Columns) */
    .ik-program-card {
        background-color: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-radius: 14px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        height: 100%;
    }

    .ik-program-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .ik-program-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background-color: #EDF7F1;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        flex-shrink: 0;
    }

    .ik-program-name {
        font-size: 1.05rem;
        font-weight: 800;
        color: #132A1F;
        margin-bottom: 2px;
    }

    .ik-program-levels {
        font-size: 0.83rem;
        color: #5C6B63;
    }

    .ik-quota-pill {
        background-color: #EDF7F1;
        color: #085A34;
        border-radius: 999px;
        padding: 6px 13px;
        font-size: 0.78rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* Bottom Catatan Box */
    .ik-note-box {
        background-color: #FFF8E1;
        border: 1px solid #F3DFA2;
        border-radius: 12px;
        padding: 15px 18px;
        display: flex;
        align-items: flex-start;
        gap: 13px;
        font-size: 0.85rem;
        line-height: 1.6;
        color: #463814;
    }

    .ik-note-icon {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background-color: #FDE68A;
        color: #7C5806;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
        margin-top: 1px;
    }

    @media (max-width: 767.98px) {
        .ik-target-card {
            flex-direction: column;
            align-items: flex-start;
            gap: 16px;
            padding: 20px;
        }

        .ik-target-visual {
            width: 82px;
            height: 82px;
        }

        .ik-target-divider {
            display: none;
        }

        .ik-placement-grid {
            grid-template-columns: 1fr;
        }

        .ik-program-card {
            flex-wrap: wrap;
        }
    }
</style>
@endpush

@section('content')
    <!-- 1. Banner Informasi Kelas -->
    <div class="ik-banner">
        <div>
            <h1>Informasi Kelas</h1>
            <p>Lihat program kelas, level, dan ketentuan pembelajaran di IEC.</p>
        </div>
        <svg class="ik-banner-art d-none d-sm-block" viewBox="0 0 72 56" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M6 12C15 10 26 12 36 18V50C26 44 15 42 6 44V12Z" stroke="#FFFFFF" stroke-width="3" stroke-linejoin="round"/>
            <path d="M66 12C57 10 46 12 36 18V50C46 44 57 42 66 44V12Z" stroke="#FFFFFF" stroke-width="3" stroke-linejoin="round"/>
            <path d="M14 22H28M14 30H28M44 22H58M44 30H58" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round"/>
        </svg>
    </div>

    <!-- 2. Kelompok Tujuan Anda -->
    <div class="ik-target-card">
        <div class="ik-target-visual" aria-hidden="true">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="10" y="14" width="38" height="36" rx="6" fill="#FFFFFF" stroke="#085A34" stroke-width="2.6"/>
                <path d="M10 24H48" stroke="#085A34" stroke-width="2.6"/>
                <path d="M10 20C10 16.6863 12.6863 14 16 14H42C45.3137 14 48 16.6863 48 20V24H10V20Z" fill="#097A4A"/>
                <path d="M20 10V17M29 10V17M38 10V17" stroke="#085A34" stroke-width="2.6" stroke-linecap="round"/>
                <rect x="17" y="30" width="5" height="5" rx="1" fill="#CBE7D8"/>
                <rect x="26" y="30" width="5" height="5" rx="1" fill="#CBE7D8"/>
                <rect x="35" y="30" width="5" height="5" rx="1" fill="#CBE7D8"/>
                <rect x="17" y="39" width="5" height="5" rx="1" fill="#CBE7D8"/>
                <rect x="26" y="39" width="5" height="5" rx="1" fill="#CBE7D8"/>
                <circle cx="44" cy="44" r="11" fill="#FFFFFF" stroke="#085A34" stroke-width="2.6"/>
                <path d="M44 39V44.5L47.5 46.5" stroke="#085A34" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>

        <div class="ik-target-divider" aria-hidden="true"></div>

        <div class="flex-grow-1">
            <div class="ik-target-kicker">Kelompok Tujuan Anda</div>

            @if($isPlaced && $penempatanDetail)
                <div class="ik-status-badge placed">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Sudah ditentukan</span>
                </div>
                <div class="ik-target-heading">{{ $penempatanDetail['jenis_kelas'] }} {{ $penempatanDetail['level_kelas'] }}</div>

                <div class="ik-placement-grid">
                    <div class="ik-placement-item">
                        <div class="ik-placement-label">Jenis Kelas</div>
                        <div class="ik-placement-val">{{ $penempatanDetail['jenis_kelas'] }}</div>
                    </div>
                    <div class="ik-placement-item">
                        <div class="ik-placement-label">Level Kelas</div>
                        <div class="ik-placement-val">{{ $penempatanDetail['level_kelas'] }}</div>
                    </div>
                    <div class="ik-placement-item">
                        <div class="ik-placement-label">Hari Pembelajaran</div>
                        <div class="ik-placement-val">{{ $penempatanDetail['hari'] }}</div>
                    </div>
                    <div class="ik-placement-item">
                        <div class="ik-placement-label">Jam Pembelajaran</div>
                        <div class="ik-placement-val">{{ $penempatanDetail['jam'] }}</div>
                    </div>
                </div>
            @else
                <div class="ik-status-badge waiting">
                    <i class="bi bi-clock"></i>
                    <span>Belum ditentukan</span>
                </div>
                <div class="ik-target-heading">Menunggu Penempatan</div>
                <p class="ik-target-desc">
                    Jenis kelas, level, dan jadwal pembelajaran Anda akan diinformasikan setelah ditentukan oleh Owner IEC.
                </p>
            @endif
        </div>
    </div>

    <!-- 3. Informasi Waiting List / Status -->
    <div class="ik-notice-box tone-{{ $statusNotice['tone'] }}">
        <span class="ik-notice-icon" aria-hidden="true">
            <i class="bi bi-info-circle"></i>
        </span>
        <div>
            <strong>{{ $statusNotice['lead'] }}</strong> {{ $statusNotice['body'] }}
        </div>
    </div>

    <!-- 4. Pilihan Program IEC (2 Kolom) -->
    @php
        $programs = [
            ['nama' => 'Children', 'icon' => 'bi-people-fill'],
            ['nama' => 'Elementary', 'icon' => 'bi-mortarboard-fill'],
            ['nama' => 'Intermediate', 'icon' => 'bi-bar-chart-line-fill'],
            ['nama' => 'Conversation', 'icon' => 'bi-chat-dots-fill'],
        ];
    @endphp

    <div class="ik-section-title">Pilihan Program IEC</div>
    <div class="row g-3 mb-4">
        @foreach($programs as $program)
            <div class="col-md-6">
                <div class="ik-program-card">
                    <div class="ik-program-left">
                        <div class="ik-program-icon" aria-hidden="true">
                            <i class="bi {{ $program['icon'] }}"></i>
                        </div>
                        <div>
                            <div class="ik-program-name">{{ $program['nama'] }}</div>
                            <div class="ik-program-levels">Level 1 &amp; Level 2</div>
                        </div>
                    </div>
                    <span class="ik-quota-pill">
                        <i class="bi bi-people-fill" aria-hidden="true"></i>
                        <span>Maks. 13 siswa</span>
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <!-- 5. Catatan Ketentuan Kenaikan Level -->
    <div class="ik-note-box">
        <span class="ik-note-icon" aria-hidden="true">
            <i class="bi bi-mortarboard-fill"></i>
        </span>
        <div>
            <strong>Catatan:</strong> Kenaikan dari Level 1 ke Level 2 mensyaratkan lulus ujian Level 1. Ketentuan ini berlaku untuk semua jenis kelas. Siswa yang tidak lulus ujian Level 1 harus mengulang Level 1 terlebih dahulu dan tidak dapat langsung melanjutkan ke Level 2.
        </div>
    </div>
@endsection
