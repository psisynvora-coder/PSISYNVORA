@extends('layouts.dashboard')

@section('title', 'Tes & Penempatan Siswa — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .tp-wrap {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    /* Header Halaman */
    .tp-header {
        background: linear-gradient(120deg, #054430 0%, #076342 58%, #0C8456 100%);
        border-radius: 14px;
        padding: 1.15rem 1.45rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem 1rem;
        box-shadow: 0 6px 18px rgba(5, 68, 48, 0.14);
    }

    .tp-header-main {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        min-width: 0;
    }

    .tp-header-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.24);
        color: #FFFFFF;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .tp-title {
        font-size: 1.28rem;
        font-weight: 800;
        color: #FFFFFF;
        letter-spacing: -0.02em;
        margin: 0;
    }

    .tp-subtitle {
        font-size: 0.83rem;
        color: rgba(236, 253, 245, 0.88);
        margin: 0.15rem 0 0;
    }

    .tp-guide-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.42rem 0.9rem;
        border-radius: 9px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.26);
        color: #FFFFFF;
        font-size: 0.79rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .tp-guide-toggle-btn:hover {
        background: rgba(255, 255, 255, 0.24);
        color: #FFFFFF;
    }

    /* 4 Kartu Ringkasan (Satu Palet Merek IEC) */
    .tp-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.9rem;
    }

    .tp-kpi-card {
        background: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-radius: 12px;
        padding: 0.95rem 1.1rem;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        box-shadow: 0 2px 10px rgba(6, 82, 58, 0.04);
    }

    .tp-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
        background: #ECF7F1;
        color: #097A4A;
    }

    .tp-kpi-card--blue .tp-kpi-icon { background: #F1F5F9; color: #334155; }
    .tp-kpi-card--green .tp-kpi-icon { background: #ECF7F1; color: #097A4A; }
    .tp-kpi-card--amber .tp-kpi-icon { background: #FEF3C7; color: #B45309; }
    .tp-kpi-card--purple .tp-kpi-icon { background: #ECF7F1; color: #065F46; }

    .tp-kpi-label {
        font-size: 0.78rem;
        font-weight: 700;
        color: #4A5F54;
        margin-bottom: 0.12rem;
    }

    .tp-kpi-val {
        font-size: 1.42rem;
        font-weight: 800;
        color: #132A1F;
        line-height: 1.1;
        font-variant-numeric: tabular-nums;
    }

    .tp-kpi-val small {
        font-size: 0.8rem;
        font-weight: 600;
        color: #5C7066;
        margin-left: 2px;
    }

    /* Tab Navigasi */
    .tp-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
        align-items: center;
    }

    .tp-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.58rem 1.15rem;
        border-radius: 10px;
        font-size: 0.88rem;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid #D5E2DA;
        background: #FFFFFF;
        color: #243B30;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .tp-tab-btn:hover {
        border-color: #0B6E4F;
        color: #0B6E4F;
    }

    .tp-tab-btn.active {
        background: #0B6E4F;
        border-color: #0B6E4F;
        color: #FFFFFF;
        box-shadow: 0 3px 10px rgba(11, 110, 79, 0.22);
    }

    /* Card Konten */
    .tp-card {
        background: #FFFFFF;
        border: 1px solid #DFEBE4;
        border-radius: 16px;
        padding: 1.25rem 1.35rem;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
    }

    .tp-card-head {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.85rem;
        margin-bottom: 1rem;
    }

    .tp-card-title {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        font-size: 1.05rem;
        font-weight: 800;
        color: #102A1E;
        margin: 0;
    }

    .tp-card-title i {
        color: #0B6E4F;
    }

    /* Empty State Ringkas */
    .tp-empty-state {
        text-align: center;
        padding: 1.25rem 1rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.25rem;
    }

    .tp-empty-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #ECF7F1;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        margin-bottom: 0.25rem;
    }

    .tp-empty-title {
        font-size: 0.94rem;
        font-weight: 700;
        color: #132A1F;
        margin: 0;
    }

    .tp-empty-sub {
        font-size: 0.82rem;
        color: #64748B;
        margin: 0;
    }

    /* Filter Bar Riwayat */
    .tp-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .tp-search-box {
        position: relative;
        min-width: 220px;
    }

    .tp-search-box i {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748B;
        font-size: 0.86rem;
    }

    .tp-search-box input {
        padding-left: 32px;
        border-radius: 10px;
        border: 1px solid #D5E2DA;
        font-size: 0.84rem;
        height: 36px;
    }

    .tp-filter-select {
        border-radius: 10px;
        border: 1px solid #D5E2DA;
        font-size: 0.84rem;
        height: 36px;
        min-width: 155px;
    }

    /* Tabel Bersih & Nyaman Dibaca */
    .tp-table-wrap {
        width: 100%;
        overflow-x: auto;
        border-radius: 12px;
        border: 1px solid #E5EFE9;
    }

    .tp-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 0.86rem;
    }

    .tp-table thead th {
        background: #EEF8F2;
        color: #0B5D3F;
        font-weight: 700;
        font-size: 0.8rem;
        padding: 0.78rem 0.9rem;
        border-bottom: 1px solid #D7EAE0;
        white-space: nowrap;
        text-align: left;
    }

    .tp-table tbody td {
        padding: 0.82rem 0.9rem;
        border-bottom: 1px solid #EEF4F0;
        color: #1E293B;
        vertical-align: middle;
    }

    .tp-table tbody tr:last-child td {
        border-bottom: none;
    }

    .tp-table tbody tr:hover td {
        background: #F9FCFA;
    }

    .tp-level-pill {
        display: inline-block;
        padding: 0.28rem 0.65rem;
        border-radius: 8px;
        background: #ECFDF5;
        border: 1px solid #B7EAD2;
        color: #065F46;
        font-size: 0.78rem;
        font-weight: 700;
        line-height: 1.25;
    }

    .tp-btn-detail {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.36rem 0.78rem;
        border-radius: 8px;
        border: 1px solid #CBD8D1;
        background: #FFFFFF;
        color: #102A1E;
        font-size: 0.79rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.14s ease;
    }

    .tp-btn-detail:hover {
        border-color: #0B6E4F;
        color: #0B6E4F;
        background: #F4FBF7;
    }

    /* Blok Detail di Modal */
    .tp-detail-section {
        border: 1px solid #E2ECE6;
        border-radius: 12px;
        padding: 1rem 1.1rem;
        background: #FFFFFF;
        margin-bottom: 0.95rem;
    }

    .tp-detail-section:last-child {
        margin-bottom: 0;
    }

    .tp-detail-sec-title {
        font-size: 0.84rem;
        font-weight: 800;
        color: #0B5D3F;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin-bottom: 0.75rem;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .tp-info-kv {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.65rem 1rem;
    }

    .tp-kv-label {
        font-size: 0.74rem;
        color: #64748B;
        font-weight: 600;
    }

    .tp-kv-val {
        font-size: 0.88rem;
        color: #0F172A;
        font-weight: 700;
    }

    .tp-kpi-desc {
        font-size: 0.72rem;
        color: #64748B;
        margin-top: 2px;
        line-height: 1.3;
    }

    .tp-guide-card {
        background: #FFFFFF;
        border: 1px solid #E2ECE7;
        border-radius: 16px;
        padding: 1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .tp-guide-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .tp-guide-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
        gap: 1rem;
        margin-top: 0.9rem;
    }

    .tp-flow-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.55rem 0.85rem;
    }

    .tp-flow-item {
        display: flex;
        align-items: flex-start;
        gap: 0.55rem;
        background: #F8FCFA;
        border: 1px solid #E5EFEA;
        border-radius: 11px;
        padding: 0.55rem 0.7rem;
    }

    .tp-flow-num {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #0B6E4F;
        color: #FFFFFF;
        font-size: 0.72rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .tp-flow-title {
        font-size: 0.79rem;
        font-weight: 700;
        color: #162E24;
        line-height: 1.25;
    }

    .tp-flow-desc {
        font-size: 0.73rem;
        color: #52675E;
        line-height: 1.35;
        margin-top: 2px;
    }

    .tp-offline-box {
        background: #F2FAF6;
        border: 1px solid #CBE7D8;
        border-radius: 12px;
        padding: 0.85rem 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }

    .tp-offline-row {
        display: flex;
        gap: 0.4rem;
        font-size: 0.78rem;
        color: #1F3B2E;
        line-height: 1.35;
    }

    .tp-offline-row strong {
        color: #0B5C41;
        white-space: nowrap;
    }

    @media (max-width: 1199.98px) {
        .tp-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .tp-guide-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767.98px) {
        .tp-flow-list {
            grid-template-columns: 1fr;
        }
        .tp-card {
            padding: 1rem;
        }

        .tp-filter-form {
            width: 100%;
        }

        .tp-search-box,
        .tp-filter-select {
            flex: 1 1 100%;
            min-width: 0;
        }
    }

    @media (max-width: 575.98px) {
        .tp-kpi-grid {
            grid-template-columns: 1fr;
        }
        .tp-info-kv {
            grid-template-columns: 1fr;
        }
        .tp-filter-form .btn {
            flex: 1 1 auto;
        }
    }
</style>
@endpush

@section('content')
    @php
        $kategoriOptions = $levels->pluck('jenis_kelas')->unique()->values();
        $levelNameOptions = $levels->pluck('nama_level')->unique()->values();
        $selectedId = $selectedItem ? (int) $selectedItem['pendaftaran']->id : null;
        $statusFilterOptions = [
            'Menunggu Penawaran Jadwal',
            'Menunggu Konfirmasi Siswa',
            'Konfirmasi 48 Jam Dibuka',
            'Menunggu Pembayaran DP',
            'Menunggu Verifikasi DP',
            'Masuk Waiting List',
            'Sudah Ditempatkan',
            'Menunggu Pembukaan Kelas',
            'Dibatalkan Siswa',
            'Kedaluwarsa',
        ];
    @endphp

    <div class="tp-wrap">
        <!-- 1. HEADER HALAMAN -->
        <section class="tp-header" aria-label="Header Tes dan Penempatan Siswa">
            <div class="tp-header-main">
                <div class="tp-header-icon" aria-hidden="true">
                    <i class="bi bi-clipboard2-check"></i>
                </div>
                <div>
                    <h1 class="tp-title">Tes &amp; Penempatan Siswa</h1>
                    <p class="tp-subtitle">Evaluasi hasil tes offline dan penentuan kategori kelas serta level bagi calon siswa pernah kursus.</p>
                </div>
            </div>
            <button type="button"
                    class="tp-guide-toggle-btn"
                    data-bs-toggle="collapse"
                    data-bs-target="#tpGuideCollapse"
                    aria-expanded="false"
                    aria-controls="tpGuideCollapse">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Alur &amp; Info Tes Offline</span>
            </button>
        </section>

        <!-- PANDUAN ALUR TES (TERLIPAT DEFAULT AGAR TIDAK PADAT) -->
        <div class="collapse" id="tpGuideCollapse">
            <section class="tp-guide-card" aria-label="Alur Tes dan Informasi Pelaksanaan Tes Offline">
                <div class="tp-guide-head">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-signpost-split text-success" aria-hidden="true"></i>
                        <h2 class="tp-card-title mb-0" style="font-size: 0.94rem;">Alur Tes dan Penempatan Siswa &amp; Info Tes Offline</h2>
                    </div>
                </div>
                <div class="tp-guide-grid">
                    <div>
                        <ol class="tp-flow-list">
                            <li class="tp-flow-item">
                                <span class="tp-flow-num">1</span>
                                <div>
                                    <div class="tp-flow-title">Pendaftaran Calon Siswa</div>
                                    <div class="tp-flow-desc">Calon siswa mendaftar di website dan mengisi riwayat kursus sebelumnya.</div>
                                </div>
                            </li>
                            <li class="tp-flow-item">
                                <span class="tp-flow-num">2</span>
                                <div>
                                    <div class="tp-flow-title">Pelaksanaan Tes Penempatan</div>
                                    <div class="tp-flow-desc">Calon siswa pernah kursus wajib mengikuti tes offline (tatap muka) di bimbel IEC.</div>
                                </div>
                            </li>
                            <li class="tp-flow-item">
                                <span class="tp-flow-num">3</span>
                                <div>
                                    <div class="tp-flow-title">Evaluasi Hasil Tes</div>
                                    <div class="tp-flow-desc">Owner memeriksa nilai serta hasil tes calon siswa.</div>
                                </div>
                            </li>
                            <li class="tp-flow-item">
                                <span class="tp-flow-num">4</span>
                                <div>
                                    <div class="tp-flow-title">Penentuan Penempatan</div>
                                    <div class="tp-flow-desc">Owner menentukan kategori kelas dan level yang sesuai hasil evaluasi.</div>
                                </div>
                            </li>
                            <li class="tp-flow-item" style="grid-column: 1 / -1;">
                                <span class="tp-flow-num">5</span>
                                <div>
                                    <div class="tp-flow-title">Konfirmasi Penempatan</div>
                                    <div class="tp-flow-desc">Sistem menampilkan hasil penempatan dan status penawaran kepada calon siswa untuk proses selanjutnya.</div>
                                </div>
                            </li>
                        </ol>
                    </div>

                    <div class="tp-offline-box">
                        <div class="d-flex align-items-center gap-2 fw-bold text-success" style="font-size: 0.84rem;">
                            <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                            <span>Informasi Pelaksanaan Tes Offline</span>
                        </div>
                        <div class="tp-offline-row">
                            <strong>Metode Tes:</strong>
                            <span>Offline (tatap muka), bukan tes online di website.</span>
                        </div>
                        <div class="tp-offline-row">
                            <strong>Tempat:</strong>
                            <span>Bimbingan Belajar International English Course (IEC).</span>
                        </div>
                        <div class="tp-offline-row">
                            <strong>Tanggal Tes:</strong>
                            <span>Sesuai jadwal yang ditentukan pihak IEC.</span>
                        </div>
                        <div class="tp-offline-row">
                            <strong>Waktu Tes:</strong>
                            <span>Sesuai jam yang telah dikonfirmasi.</span>
                        </div>
                        <div class="tp-offline-row">
                            <strong>Petunjuk:</strong>
                            <span>Calon siswa wajib datang langsung ke tempat bimbel IEC sesuai jadwal tes yang telah ditentukan.</span>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        @include('partials.flash-alerts')

        @if(session('wa_schedule_url'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 mb-0 d-flex flex-wrap align-items-center justify-content-between gap-2" role="region" aria-label="Kirim Jadwal Tes ke WhatsApp">
                <div class="small">
                    <i class="bi bi-whatsapp me-1 text-success" aria-hidden="true"></i>
                    <strong>Siap dikirim ke WhatsApp {{ session('wa_schedule_student', 'Siswa') }}</strong>
                    @if(session('wa_schedule_text'))
                        <span class="text-muted ms-1">({{ session('wa_schedule_text') }})</span>
                    @endif
                </div>
                <a href="{{ session('wa_schedule_url') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Kirim via WhatsApp
                </a>
            </div>
        @endif

        @if($errors->has('tes'))
            <div class="alert alert-danger rounded-3 border-0 shadow-sm mb-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>{{ $errors->first('tes') }}
            </div>
        @endif
        @if($errors->has('whatsapp'))
            <div class="alert alert-warning rounded-3 border-0 shadow-sm mb-0" role="alert">
                <i class="bi bi-whatsapp me-2" aria-hidden="true"></i>{{ $errors->first('whatsapp') }}
            </div>
        @endif

        <!-- 2. RINGKASAN EVALUASI (4 KARTU REAL DATABASE) -->
        <section class="tp-kpi-grid" aria-label="Ringkasan Evaluasi Tes Penempatan">
            <div class="tp-kpi-card tp-kpi-card--blue">
                <div class="tp-kpi-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                <div>
                    <div class="tp-kpi-label">Belum Dievaluasi</div>
                    <div class="tp-kpi-val">{{ $belumDievaluasiCount }} <small>siswa</small></div>
                    <div class="tp-kpi-desc">Menunggu evaluasi Owner</div>
                </div>
            </div>

            <div class="tp-kpi-card tp-kpi-card--green">
                <div class="tp-kpi-icon" aria-hidden="true"><i class="bi bi-check-circle"></i></div>
                <div>
                    <div class="tp-kpi-label">Sudah Dievaluasi</div>
                    <div class="tp-kpi-val">{{ $sudahDievaluasiCount }} <small>siswa</small></div>
                    <div class="tp-kpi-desc">Kategori &amp; level ditetapkan</div>
                </div>
            </div>

            <div class="tp-kpi-card tp-kpi-card--amber">
                <div class="tp-kpi-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></div>
                <div>
                    <div class="tp-kpi-label">Menunggu Konfirmasi</div>
                    <div class="tp-kpi-val">{{ $menungguKonfirmasiCount }} <small>siswa</small></div>
                    <div class="tp-kpi-desc">Menunggu respons penawaran</div>
                </div>
            </div>

            <div class="tp-kpi-card tp-kpi-card--purple">
                <div class="tp-kpi-icon" aria-hidden="true"><i class="bi bi-check2-circle"></i></div>
                <div>
                    <div class="tp-kpi-label">Selesai Penawaran</div>
                    <div class="tp-kpi-val">{{ $selesaiPenawaranCount }} <small>siswa</small></div>
                    <div class="tp-kpi-desc">Proses penawaran selesai</div>
                </div>
            </div>
        </section>

        <!-- 3. NAVIGASI TAB -->
        <nav class="tp-tabs" aria-label="Tab Tes Penempatan">
            <a href="#section-menunggu-evaluasi"
               class="tp-tab-btn {{ $activeTab === 'menunggu' ? 'active' : '' }}"
               data-tp-tab="menunggu">
                <i class="bi bi-clipboard-check" aria-hidden="true"></i>
                <span>Menunggu Evaluasi ({{ $belumDievaluasiCount }})</span>
            </a>
            <a href="#section-riwayat-evaluasi"
               class="tp-tab-btn {{ $activeTab === 'riwayat' ? 'active' : '' }}"
               data-tp-tab="riwayat">
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <span>Riwayat Evaluasi ({{ $sudahDievaluasiCount }})</span>
            </a>
        </nav>

        <!-- 4. DAFTAR SISWA YANG MENUNGGU EVALUASI (RINGKAS & BERSIH) -->
        <section id="section-menunggu-evaluasi" class="tp-card" aria-label="Daftar Siswa Menunggu Evaluasi">
            @if($pendingCandidates->isEmpty())
                <div class="tp-empty-state">
                    <div class="tp-empty-icon" aria-hidden="true"><i class="bi bi-check2-square"></i></div>
                    <h2 class="tp-empty-title">Belum ada calon siswa yang menunggu evaluasi tes penempatan.</h2>
                    <p class="tp-empty-sub">Semua calon siswa yang pernah kursus sudah selesai dievaluasi.</p>
                </div>
            @else
                <div class="tp-card-head">
                    <h2 class="tp-card-title">
                        <i class="bi bi-list-check" aria-hidden="true"></i>
                        <span>Daftar Siswa Menunggu Evaluasi ({{ $belumDievaluasiCount }})</span>
                    </h2>
                </div>
                <div class="tp-table-wrap">
                    <table class="tp-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Siswa</th>
                                <th>Jenjang Pendidikan</th>
                                <th>Nilai Tes</th>
                                <th>Jadwal Pilihan Awal</th>
                                <th>Status Evaluasi</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendingCandidates as $idx => $item)
                                @php
                                    $p = $item['pendaftaran'];
                                    $tes = $item['tes'];
                                    $jdwAwalPending = $item['jadwal_awal'] ?? $p->jadwal;
                                @endphp
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td class="fw-bold text-dark">{{ $p->siswa ? $p->siswa->nama : '-' }}</td>
                                    <td>{{ $p->jenjang_pendidikan ?: '-' }}</td>
                                    <td>
                                        @if($tes && $tes->total_nilai !== null)
                                            <span class="fw-bold">{{ number_format((float) $tes->total_nilai, 2) }}</span>
                                        @else
                                            <span class="text-muted">Belum diinput</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-start gap-1">
                                            <i class="bi bi-calendar3 text-muted mt-1" style="font-size: 0.78rem;" aria-hidden="true"></i>
                                            <span>{{ $jdwAwalPending ? $jdwAwalPending->deskripsi : '-' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @include('partials.status-badge', ['status' => 'Belum Dievaluasi', 'tone' => 'yellow', 'size' => 'sm'])
                                        @if($tes && $tes->jadwal_tes_at)
                                            <div class="text-success fw-semibold mt-1" style="font-size: 0.74rem;">
                                                <i class="bi bi-clock me-1" aria-hidden="true"></i>Tes: {{ $tes->shortJadwalTes() }}
                                            </div>
                                        @else
                                            <div class="text-muted mt-1" style="font-size: 0.73rem;">Jadwal tes belum diatur</div>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @php
                                            $hasTestScheduleRow = $tes && $tes->jadwal_tes_at !== null;
                                        @endphp
                                        <button type="button"
                                                class="btn btn-sm {{ $hasTestScheduleRow ? 'btn-iec' : 'btn-iec-outline' }} rounded-pill px-3 fw-semibold"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalDetailTes{{ $p->id }}">
                                            <i class="bi {{ $hasTestScheduleRow ? 'bi-pencil-square' : 'bi-calendar-plus' }} me-1" aria-hidden="true"></i>{{ $hasTestScheduleRow ? 'Evaluasi Tes' : 'Atur Jadwal Tes' }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <!-- 5. RIWAYAT EVALUASI SISWA PERNAH KURSUS -->
        <section id="section-riwayat-evaluasi" class="tp-card" aria-label="Riwayat Evaluasi Siswa Pernah Kursus">
            <div class="tp-card-head">
                <h2 class="tp-card-title">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <span>Riwayat Evaluasi Siswa Pernah Kursus</span>
                </h2>

                <form action="{{ route('owner.tes-penempatan') }}" method="GET" class="tp-filter-form">
                    <input type="hidden" name="tab" value="riwayat">
                    <div class="tp-search-box">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="text"
                               name="q"
                               value="{{ $search }}"
                               class="form-control"
                               placeholder="Cari nama siswa...">
                    </div>
                    <select name="status" class="form-select tp-filter-select" aria-label="Filter Status Penawaran">
                        <option value="">Semua Status</option>
                        @foreach($statusFilterOptions as $optStatus)
                            <option value="{{ $optStatus }}" {{ $statusFilter === $optStatus ? 'selected' : '' }}>
                                {{ $optStatus }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-iec rounded-3 px-3" style="height: 36px;">Terapkan</button>
                    @if($search !== '' || $statusFilter !== '')
                        <a href="{{ route('owner.tes-penempatan') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-2" style="height: 36px; line-height: 24px;">Reset</a>
                    @endif
                </form>
            </div>

            <div class="tp-table-wrap">
                <table class="tp-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Jenjang</th>
                            <th>Nilai Tes</th>
                            <th>Jadwal Pilihan Awal</th>
                            <th>Hasil Penempatan</th>
                            <th>Status Penawaran</th>
                            <th>Tgl Evaluasi</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($filteredEvaluatedCandidates as $idx => $item)
                            @php
                                $p = $item['pendaftaran'];
                                $tes = $item['tes'];
                                $lvl = $item['target_level'];
                                $jdwAwal = $item['jadwal_awal'];
                            @endphp
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $p->siswa ? $p->siswa->nama : '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $p->riwayat_kursus }}</div>
                                </td>
                                <td>{{ $p->jenjang_pendidikan ?: '-' }}</td>
                                <td class="fw-semibold">
                                    {{ ($tes && $tes->total_nilai !== null) ? number_format((float) $tes->total_nilai, 2) : '-' }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-start gap-1">
                                        <i class="bi bi-calendar3 text-muted mt-1" style="font-size: 0.78rem;" aria-hidden="true"></i>
                                        <span>{{ $jdwAwal ? $jdwAwal->deskripsi : '-' }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if($lvl)
                                        <span class="tp-level-pill">{{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @include('partials.status-badge', [
                                        'status' => $item['offer_status_label'],
                                        'tone' => $item['offer_status_tone'],
                                        'size' => 'sm',
                                    ])
                                </td>
                                <td class="text-nowrap">
                                    {{ ($tes && $tes->dinilai_at) ? $tes->dinilai_at->timezone('Asia/Makassar')->format('d M Y') : '-' }}
                                </td>
                                <td class="text-end">
                                    @php
                                        $riwayatBtnLabel = ($item['stage_bucket'] === 'selesai_penawaran')
                                            ? 'Lihat Detail Penempatan'
                                            : 'Lihat Hasil Evaluasi';
                                    @endphp
                                    <button type="button"
                                            class="tp-btn-detail"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDetailTes{{ $p->id }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        <span>{{ $riwayatBtnLabel }}</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    Belum ada riwayat evaluasi siswa yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- 6. MODAL DETAIL & KEPUTUSAN PENEMPATAN (TERSTRUKTUR PER SISWA) -->
    @foreach($allPriorStudents as $item)
        @php
            $p = $item['pendaftaran'];
            $tes = $item['tes'];
            $lvl = $item['target_level'];
            $jdwAwal = $item['jadwal_awal'];
            $isEval = $item['is_evaluated'];
            $acceptingClass = $item['accepting_initial_class'];
            $altClasses = $item['alternative_classes'];
            $paySummary = $item['payment_summary'];
            $offersHistory = $item['offers_history'];
            $selectedJenis = old('jenis_kelas', $lvl?->jenis_kelas ?? '');
            $selectedNamaLevel = old('nama_level', $lvl?->nama_level ?? '');
            $hasAcceptedOrLater = in_array($item['stage_bucket'], ['selesai_penawaran'], true)
                && !in_array($item['offer_status_label'], ['Dibatalkan Siswa', 'Kedaluwarsa', 'Tidak Berminat'], true);
            $hasTestSchedule = $tes && $tes->jadwal_tes_at !== null;
            $isScheduleOnlyStage = !$isEval && !$hasTestSchedule;
        @endphp
        <div class="modal fade" id="modalDetailTes{{ $p->id }}" tabindex="-1" aria-labelledby="modalLabelTes{{ $p->id }}" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header bg-light border-bottom px-4 py-3">
                        <div>
                            <h2 class="modal-title fs-5 fw-bold text-dark mb-0" id="modalLabelTes{{ $p->id }}">
                                {{ $isScheduleOnlyStage ? 'Jadwalkan Tes Penempatan' : 'Detail Evaluasi & Penempatan' }} — {{ $p->siswa ? $p->siswa->nama : '-' }}
                            </h2>
                            @php
                                $jenjangNorm = \App\Models\Kelas::normalizeJenjangGroup($p->jenjang_pendidikan);
                            @endphp
                            <div class="text-muted small">
                                {{ $p->jenjang_pendidikan ?: '-' }}@if($jenjangNorm && $jenjangNorm !== $p->jenjang_pendidikan) (Kelompok {{ $jenjangNorm }})@endif &bull; {{ $p->riwayat_kursus }}
                                &bull; @include('partials.status-badge', ['status' => $item['offer_status_label'], 'tone' => $item['offer_status_tone'], 'size' => 'sm'])
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4" style="background: #F8FBFA;">
                        <!-- Bagian A: Identitas & Hasil Tes -->
                        <div class="tp-detail-section">
                            <div class="tp-detail-sec-title">
                                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                                <span>1. Identitas Siswa &amp; Preferensi Awal</span>
                            </div>
                            <div class="tp-info-kv">
                                <div>
                                    <div class="tp-kv-label">Nama Lengkap &amp; WhatsApp</div>
                                    <div class="tp-kv-val">{{ $p->siswa?->nama ?? '-' }} ({{ $p->siswa?->no_whatsapp ?? '-' }})</div>
                                </div>
                                <div>
                                    <div class="tp-kv-label">Jenjang &amp; Riwayat Kursus</div>
                                    <div class="tp-kv-val">{{ $p->jenjang_pendidikan ?: '-' }}@if($jenjangNorm && $jenjangNorm !== $p->jenjang_pendidikan) <span class="text-muted fw-normal small">(Kelompok {{ $jenjangNorm }})</span>@endif &bull; {{ $p->riwayat_kursus }}</div>
                                </div>
                                <div>
                                    <div class="tp-kv-label">Jadwal Pilihan Awal Siswa</div>
                                    <div class="tp-kv-val text-success">{{ $jdwAwal ? $jdwAwal->deskripsi : '-' }}</div>
                                </div>
                                <div>
                                    <div class="tp-kv-label">Tanggal &amp; Nilai Tes</div>
                                    <div class="tp-kv-val">
                                        {{ ($tes && $tes->total_nilai !== null) ? number_format((float) $tes->total_nilai, 2) : 'Belum diinput' }}
                                        @if($tes && $tes->dinilai_at)
                                            <span class="text-muted fw-normal small">({{ $tes->dinilai_at->timezone('Asia/Makassar')->format('d M Y H.i') }})</span>
                                        @endif
                                    </div>
                                </div>
                                <div style="grid-column: 1 / -1;">
                                    <div class="tp-kv-label">Pelaksanaan &amp; Status Jadwal Tes Offline</div>
                                    <div class="tp-kv-val">
                                        @if($tes && $tes->jadwal_tes_at)
                                            <span class="text-success">{{ $tes->formattedJadwalTes() }}</span>
                                            &bull; IEC Parepare
                                        @else
                                            Offline (tatap muka) &bull; Bimbingan Belajar International English Course (IEC)
                                        @endif
                                        <span class="ms-1">
                                            @if($tes && $tes->dinilai_at)
                                                @include('partials.status-badge', ['status' => 'Tes Sudah Dievaluasi', 'tone' => 'green', 'size' => 'sm'])
                                            @elseif($tes && $tes->jadwal_tes_at)
                                                @include('partials.status-badge', ['status' => 'Jadwal Tes Ditetapkan', 'tone' => 'green', 'size' => 'sm'])
                                            @else
                                                @include('partials.status-badge', ['status' => 'Menunggu Penjadwalan Tes', 'tone' => 'yellow', 'size' => 'sm'])
                                            @endif
                                        </span>
                                    </div>
                                    @if($tes && !empty($tes->catatan_jadwal_tes))
                                        <div class="small text-muted mt-1">Catatan jadwal: {{ $tes->catatan_jadwal_tes }}</div>
                                    @endif
                                    @if($tes && $tes->jadwal_tes_at && !empty($item['jadwal_tes_wa_url']))
                                        <div class="mt-2">
                                            <a href="{{ $item['jadwal_tes_wa_url'] }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                                                <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Kirim via WhatsApp
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if(!$isEval)
                            @php
                                $defaultTesWita = $tes && $tes->jadwal_tes_at
                                    ? $tes->jadwal_tes_at->copy()->timezone('Asia/Makassar')
                                    : now('Asia/Makassar')->addDay()->setTime(16, 0);
                            @endphp
                            @if($isScheduleOnlyStage)
                                <!-- Tahap 1: Fokus Kirim Jadwal Tes Offline (Form Nilai Disembunyikan) -->
                                <div class="tp-detail-section">
                                    <div class="tp-detail-sec-title">
                                        <i class="bi bi-calendar-event" aria-hidden="true"></i>
                                        <span>2. Kirim Jadwal Tes Offline (Hari &amp; Jam)</span>
                                    </div>
                                    <form action="{{ route('owner.tes-penempatan.jadwal-tes', $p->id) }}" method="POST">
                                        @csrf
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-4">
                                                <label for="tanggal_tes_{{ $p->id }}" class="form-label iec-label">Tanggal Tes <span class="text-danger">*</span></label>
                                                <input type="date" id="tanggal_tes_{{ $p->id }}" name="tanggal_tes"
                                                       value="{{ old('tanggal_tes', $defaultTesWita->format('Y-m-d')) }}"
                                                       class="form-control iec-input" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label for="jam_tes_{{ $p->id }}" class="form-label iec-label">Jam (WITA) <span class="text-danger">*</span></label>
                                                <input type="time" id="jam_tes_{{ $p->id }}" name="jam_tes"
                                                       value="{{ old('jam_tes', $defaultTesWita->format('H:i')) }}"
                                                       class="form-control iec-input" required>
                                            </div>
                                            <div class="col-md-5">
                                                <label for="catatan_jadwal_tes_{{ $p->id }}" class="form-label iec-label">Catatan (Opsional)</label>
                                                <input type="text" id="catatan_jadwal_tes_{{ $p->id }}" name="catatan_jadwal_tes"
                                                       value="{{ old('catatan_jadwal_tes', $tes?->catatan_jadwal_tes) }}"
                                                       class="form-control iec-input" placeholder="Mis: Ruang 1 / bawa alat tulis">
                                            </div>
                                        </div>
                                        <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            <span class="small text-muted">Tersimpan di portal siswa; setelah simpan muncul tombol kirim ke WhatsApp siswa.</span>
                                            <button type="submit" class="btn btn-iec rounded-pill px-4 fw-semibold">
                                                <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Jadwal Tes
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                <div class="text-end mb-2">
                                    <button type="button"
                                            class="btn btn-link btn-sm text-decoration-none text-muted p-0"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#collapseEvalDirect{{ $p->id }}"
                                            aria-expanded="false"
                                            aria-controls="collapseEvalDirect{{ $p->id }}">
                                        Siswa sudah tes langsung? Input nilai &amp; penempatan <i class="bi bi-chevron-down ms-1" aria-hidden="true"></i>
                                    </button>
                                </div>
                            @else
                                <!-- Tahap 2: Jadwal sudah ada, form ubah jadwal dilipat agar fokus ke input nilai -->
                                <div class="d-flex justify-content-end mb-2">
                                    <button type="button"
                                            class="btn btn-link btn-sm text-decoration-none text-success fw-semibold p-0"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#collapseScheduleEdit{{ $p->id }}"
                                            aria-expanded="false"
                                            aria-controls="collapseScheduleEdit{{ $p->id }}">
                                        <i class="bi bi-calendar2-week me-1" aria-hidden="true"></i>Ubah / Kirim Ulang Jadwal Tes
                                    </button>
                                </div>
                                <div class="collapse mb-3" id="collapseScheduleEdit{{ $p->id }}">
                                    <div class="tp-detail-section mb-0">
                                        <div class="tp-detail-sec-title">
                                            <i class="bi bi-calendar-event" aria-hidden="true"></i>
                                            <span>Perbarui Jadwal Tes Offline (Hari &amp; Jam)</span>
                                        </div>
                                        <form action="{{ route('owner.tes-penempatan.jadwal-tes', $p->id) }}" method="POST">
                                            @csrf
                                            <div class="row g-2 align-items-end">
                                                <div class="col-md-4">
                                                    <label for="tanggal_tes_{{ $p->id }}" class="form-label iec-label">Tanggal Tes <span class="text-danger">*</span></label>
                                                    <input type="date" id="tanggal_tes_{{ $p->id }}" name="tanggal_tes"
                                                           value="{{ old('tanggal_tes', $defaultTesWita->format('Y-m-d')) }}"
                                                           class="form-control iec-input" required>
                                                </div>
                                                <div class="col-md-3">
                                                    <label for="jam_tes_{{ $p->id }}" class="form-label iec-label">Jam (WITA) <span class="text-danger">*</span></label>
                                                    <input type="time" id="jam_tes_{{ $p->id }}" name="jam_tes"
                                                           value="{{ old('jam_tes', $defaultTesWita->format('H:i')) }}"
                                                           class="form-control iec-input" required>
                                                </div>
                                                <div class="col-md-5">
                                                    <label for="catatan_jadwal_tes_{{ $p->id }}" class="form-label iec-label">Catatan (Opsional)</label>
                                                    <input type="text" id="catatan_jadwal_tes_{{ $p->id }}" name="catatan_jadwal_tes"
                                                           value="{{ old('catatan_jadwal_tes', $tes?->catatan_jadwal_tes) }}"
                                                           class="form-control iec-input" placeholder="Mis: Ruang 1 / bawa alat tulis">
                                                </div>
                                            </div>
                                            <div class="mt-2 d-flex justify-content-end">
                                                <button type="submit" class="btn btn-sm btn-iec-outline rounded-pill px-3 fw-semibold">
                                                    <i class="bi bi-send me-1" aria-hidden="true"></i>Perbarui Jadwal Tes
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        @endif

                        <!-- Bagian B: Keputusan Penempatan Owner -->
                        <div class="{{ $isScheduleOnlyStage ? 'collapse' : '' }}" id="collapseEvalDirect{{ $p->id }}">
                        <div class="tp-detail-section">
                            <div class="tp-detail-sec-title">
                                <i class="bi bi-award" aria-hidden="true"></i>
                                <span>2. Keputusan Penempatan Owner (Kategori &amp; Level)</span>
                            </div>
                            <form action="{{ route('owner.tes-penempatan.simpan', $p->id) }}" method="POST">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="jenis_kelas_{{ $p->id }}" class="form-label iec-label">Kategori Kelas <span class="text-danger">*</span></label>
                                        <select id="jenis_kelas_{{ $p->id }}" name="jenis_kelas" class="form-select iec-select" required {{ $hasAcceptedOrLater ? 'disabled' : '' }}>
                                            <option value="" disabled {{ $selectedJenis === '' ? 'selected' : '' }}>Pilih kategori</option>
                                            @foreach($kategoriOptions as $kat)
                                                <option value="{{ $kat }}" {{ $selectedJenis === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="nama_level_{{ $p->id }}" class="form-label iec-label">Level <span class="text-danger">*</span></label>
                                        <select id="nama_level_{{ $p->id }}" name="nama_level" class="form-select iec-select" required {{ $hasAcceptedOrLater ? 'disabled' : '' }}>
                                            <option value="" disabled {{ $selectedNamaLevel === '' ? 'selected' : '' }}>Pilih level</option>
                                            @foreach($levelNameOptions as $nl)
                                                <option value="{{ $nl }}" {{ $selectedNamaLevel === $nl ? 'selected' : '' }}>{{ $nl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="total_nilai_{{ $p->id }}" class="form-label iec-label">Nilai Tes (0–100)</label>
                                        <input type="number" step="0.01" min="0" max="100" id="total_nilai_{{ $p->id }}" name="total_nilai"
                                               value="{{ old('total_nilai', $tes && $tes->total_nilai !== null ? (float) $tes->total_nilai : '') }}"
                                               class="form-control iec-input" placeholder="Opsional" {{ $hasAcceptedOrLater ? 'disabled' : '' }}>
                                    </div>
                                    <div class="col-12">
                                        <label for="catatan_owner_{{ $p->id }}" class="form-label iec-label">Catatan Evaluasi Owner</label>
                                        <textarea id="catatan_owner_{{ $p->id }}" name="catatan_owner" rows="2" class="form-control iec-input"
                                                  placeholder="Catatan kemampuan peserta..." {{ $hasAcceptedOrLater ? 'disabled' : '' }}>{{ old('catatan_owner', $tes?->catatan_owner) }}</textarea>
                                    </div>
                                </div>

                                @if(!$hasAcceptedOrLater)
                                    <div class="mt-3 d-flex justify-content-end">
                                        <button type="submit" class="btn btn-iec rounded-pill px-4 fw-semibold">
                                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan Keputusan Penempatan
                                        </button>
                                    </div>
                                @else
                                    <div class="small text-muted mt-2">
                                        <i class="bi bi-lock me-1" aria-hidden="true"></i>Keputusan kategori &amp; level Owner terkunci setelah siswa masuk tahap pembayaran / Waiting List.
                                    </div>
                                @endif
                            </form>
                        </div>
                        </div>
                        @if($isEval && $lvl)
                            <div class="tp-detail-section">
                                <div class="tp-detail-sec-title">
                                    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                                    <span>3. Ketersediaan Jadwal &amp; Pengiriman Penawaran</span>
                                </div>

                                <div class="p-3 rounded-3 mb-3" style="background: #F4FAF6; border: 1px solid #D5ECE0;">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <div class="tp-kv-label">Status Jadwal Pilihan Awal ({{ $lvl->jenis_kelas }} {{ $lvl->nama_level }})</div>
                                            <div class="tp-kv-val">{{ $jdwAwal ? $jdwAwal->deskripsi : '-' }}</div>
                                        </div>
                                        @include('partials.status-badge', [
                                            'status' => $item['status_jadwal_awal'],
                                            'tone' => $acceptingClass ? 'green' : 'yellow',
                                            'size' => 'sm',
                                        ])
                                    </div>
                                </div>

                                @if(in_array($item['stage_bucket'], ['menunggu_penawaran', 'menunggu_konfirmasi'], true))
                                    @if($acceptingClass)
                                        <form action="{{ route('owner.tes-penempatan.kirim-penawaran', $p->id) }}" method="POST" class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3 border bg-white">
                                            @csrf
                                            <input type="hidden" name="mode" value="kirim_kelas">
                                            <input type="hidden" name="kelas_id" value="{{ $acceptingClass->id }}">
                                            <div class="small">
                                                <div class="fw-bold text-success">Kelompok Jadwal Awal Tersedia ({{ $acceptingClass->displayGroupName() }})</div>
                                                <div class="text-muted">
                                                    {{ $acceptingClass->nama_guru ? 'Guru: ' . $acceptingClass->nama_guru . ' • ' : '' }}
                                                    Terisi {{ (int) $acceptingClass->jumlah_siswa }}/{{ min((int) ($acceptingClass->kuota ?? 13), 13) }} siswa
                                                </div>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-iec rounded-pill px-3 fw-semibold">
                                                <i class="bi bi-send-check me-1" aria-hidden="true"></i>{{ $item['has_pending_offer'] ? 'Kirim Ulang Penawaran Konfirmasi' : 'Kirim Penawaran ke Dashboard Siswa' }}
                                            </button>
                                        </form>
                                    @else
                                        @if($altClasses->isNotEmpty())
                                            <form action="{{ route('owner.tes-penempatan.kirim-penawaran', $p->id) }}" method="POST" class="p-3 rounded-3 border bg-white mb-2">
                                                @csrf
                                                <input type="hidden" name="mode" value="kirim_kelas">
                                                <label class="form-label iec-label">Kirim Jadwal Alternatif ({{ $lvl->jenis_kelas }} {{ $lvl->nama_level }})</label>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <select name="kelas_id" class="form-select form-select-sm flex-grow-1" required>
                                                        <option value="" disabled selected>Pilih kelompok jadwal alternatif aktif...</option>
                                                        @foreach($altClasses as $alt)
                                                            <option value="{{ $alt->id }}">
                                                                {{ $alt->displayGroupName() }} &mdash; {{ $alt->jadwal ? $alt->jadwal->deskripsi : '-' }}
                                                                ({{ $alt->nama_guru ?: 'Guru IEC' }} &bull; Sisa {{ max(0, min((int) ($alt->kuota ?? 13), 13) - (int) $alt->jumlah_siswa) }} slot)
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-iec rounded-pill px-3 fw-semibold">
                                                        <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Penawaran ke Dashboard Siswa
                                                    </button>
                                                </div>
                                            </form>
                                        @endif

                                        <form action="{{ route('owner.tes-penempatan.kirim-penawaran', $p->id) }}" method="POST" class="p-3 rounded-3 border bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            @csrf
                                            <input type="hidden" name="mode" value="kirim_tidak_tersedia">
                                            <div class="small text-muted">
                                                @if($altClasses->isEmpty())
                                                    Belum ada jadwal alternatif aktif pada level ini. Kirim pemberitahuan agar siswa memilih <strong>Opsi B (Tunggu Kelas Dibuka)</strong> atau <strong>Opsi C (Batalkan)</strong>.
                                                @else
                                                    Atau buka langsung pilihan <strong>Opsi B / Opsi C</strong> jika siswa tetap ingin menunggu jadwal pilihan awal.
                                                @endif
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                                <i class="bi bi-bell me-1" aria-hidden="true"></i>Kirim Pemberitahuan ke Dashboard Siswa (Opsi B / C)
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <div class="small text-muted">
                                        Status penawaran saat ini: <strong>{{ $item['offer_status_label'] }}</strong>.
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection

@push('scripts')
<script>
    (function () {
        @if($selectedId)
            const modalEl = document.getElementById('modalDetailTes{{ $selectedId }}');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        @endif

        const tabBtns = document.querySelectorAll('[data-tp-tab]');
        tabBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                tabBtns.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
            });
        });
    })();
</script>
@endpush
