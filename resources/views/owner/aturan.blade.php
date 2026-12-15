@extends('layouts.dashboard')

@section('title', 'Aturan Pembukaan Kelas — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .atr-page {
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
    }

    /* Header bersih tanpa tombol navigasi atas */
    .atr-header {
        display: flex;
        align-items: center;
        gap: 0.9rem;
        padding: 0.15rem 0.1rem;
    }

    .atr-header-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #E9F6EE;
        color: #0A683B;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .atr-title {
        font-size: 1.4rem;
        font-weight: 800;
        color: #102A1E;
        letter-spacing: -0.02em;
        margin: 0 0 0.15rem 0;
        line-height: 1.25;
    }

    .atr-subtitle {
        font-size: 0.86rem;
        color: #556B60;
        margin: 0;
    }

    /* Grid 2 kolom atas: Pengaturan + Persyaratan Pembukaan */
    .atr-top-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.1rem;
    }

    .atr-card {
        background: #FFFFFF;
        border: 1px solid #E2ECE6;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(16, 42, 30, 0.03);
    }

    .atr-card-head {
        background: #F1F8F4;
        border-bottom: 1px solid #E3EEE7;
        padding: 0.82rem 1.2rem;
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }

    .atr-card-head i {
        color: #0A683B;
        font-size: 1.02rem;
    }

    .atr-card-head-title {
        font-size: 0.96rem;
        font-weight: 800;
        color: #102A1E;
        margin: 0;
    }

    .atr-card-body {
        padding: 1.15rem 1.2rem;
    }

    /* 2x2 kotak input pengaturan */
    .atr-setting-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .atr-setting-box {
        background: #FFFFFF;
        border: 1px solid #DCE7E0;
        border-radius: 12px;
        padding: 0.85rem 1rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .atr-setting-box:focus-within {
        border-color: #0A683B;
        box-shadow: 0 0 0 0.16rem rgba(10, 104, 59, 0.12);
    }

    .atr-setting-label {
        display: block;
        font-size: 0.78rem;
        font-weight: 600;
        color: #4E655A;
        margin-bottom: 0.35rem;
    }

    .atr-setting-input-row {
        display: flex;
        align-items: baseline;
        gap: 0.35rem;
    }

    .atr-setting-input {
        width: 100%;
        border: none;
        outline: none;
        background: transparent;
        padding: 0;
        font-size: 1.38rem;
        font-weight: 800;
        color: #0A683B;
        line-height: 1.2;
    }

    .atr-setting-input.is-dark {
        color: #102A1E;
    }

    .atr-setting-unit {
        font-size: 0.95rem;
        font-weight: 700;
        color: #263E32;
        white-space: nowrap;
    }

    .atr-field-error {
        font-size: 0.74rem;
        font-weight: 600;
        color: #B91C1C;
        margin-top: 0.3rem;
        line-height: 1.35;
    }

    /* Persyaratan Pembukaan (otomatis, tanpa checkbox) */
    .atr-req-list {
        display: flex;
        flex-direction: column;
        gap: 0.8rem;
    }

    .atr-req-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.95rem 1.05rem;
        border: 1px solid #E4EEE8;
        border-radius: 12px;
        background: #FCFDFC;
    }

    .atr-req-left {
        display: flex;
        align-items: center;
        gap: 0.65rem;
    }

    .atr-req-left i {
        color: #0A683B;
        font-size: 1.05rem;
    }

    .atr-req-label {
        font-size: 0.88rem;
        font-weight: 600;
        color: #163024;
    }

    .atr-req-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.32rem 0.78rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .atr-req-pill--ok {
        background: #E8F6EE;
        color: #086538;
    }

    .atr-req-pill--wait {
        background: #FEF3D6;
        color: #8A5306;
    }

    /* Daftar Kelompok Kelas */
    .atr-table-head-bar {
        padding: 1rem 1.25rem 0.85rem;
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }

    .atr-table-head-bar i {
        color: #0A683B;
        font-size: 1.1rem;
    }

    .atr-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .atr-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 0.86rem;
        min-width: 740px;
    }

    .atr-table thead th {
        background: #EFF7F2;
        color: #1A3A2B;
        font-weight: 700;
        font-size: 0.81rem;
        padding: 0.82rem 1.15rem;
        border-top: 1px solid #E2ECE6;
        border-bottom: 1px solid #DCEAE1;
        white-space: nowrap;
        text-align: left;
    }

    .atr-table thead th.atr-th-aksi {
        width: 268px;
        min-width: 268px;
        text-align: right;
        padding-right: 1.25rem;
    }

    .atr-table tbody td {
        padding: 0.9rem 1.15rem;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #193125;
        background: #FFFFFF;
    }

    .atr-table tbody tr:last-child td {
        border-bottom: none;
    }

    .atr-table tbody tr:hover td {
        background: #FAFCFB;
    }

    .atr-group-name {
        font-weight: 700;
        color: #102A1E;
        font-size: 0.89rem;
    }

    .atr-schedule-text {
        color: #364F42;
        font-weight: 500;
        white-space: nowrap;
    }

    .atr-dp-count {
        font-weight: 700;
        color: #102A1E;
        white-space: nowrap;
    }

    .atr-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.28rem 0.74rem;
        border-radius: 8px;
        font-size: 0.79rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .atr-status-pill--ready {
        background: #E8F6EE;
        color: #086538;
    }

    .atr-status-pill--wait {
        background: #FEF3D6;
        color: #8A5306;
    }

    .atr-status-pill--full {
        background: #FEE2E2;
        color: #B91C1C;
    }

    /* Kolom Aksi sejajar horizontal & konsisten */
    .atr-td-aksi {
        width: 268px;
        min-width: 268px;
        text-align: right;
        white-space: nowrap;
        padding-right: 1.15rem !important;
    }

    .atr-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        width: 248px;
    }

    .atr-action-group form {
        margin: 0;
        display: inline-flex;
    }

    .atr-btn-open {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 144px;
        height: 36px;
        padding: 0 12px;
        border-radius: 8px;
        border: 1px solid #0A683B;
        background: #0A683B;
        color: #FFFFFF;
        font-size: 0.8rem;
        font-weight: 700;
        line-height: 1;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .atr-btn-open:hover {
        background: #085430;
        border-color: #085430;
        color: #FFFFFF;
    }

    .atr-btn-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 96px;
        height: 36px;
        padding: 0 12px;
        border-radius: 8px;
        border: 1px solid #CBDAD2;
        background: #FFFFFF;
        color: #0F4B2F;
        font-size: 0.8rem;
        font-weight: 600;
        line-height: 1;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .atr-btn-detail:hover {
        background: #F2F9F5;
        border-color: #0A683B;
        color: #085430;
    }

    /* Baris tombol Batal & Simpan Aturan */
    .atr-save-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: center;
        gap: 0.65rem;
    }

    .atr-btn-cancel {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 96px;
        height: 40px;
        padding: 0 18px;
        border-radius: 10px;
        border: 1px solid #CBDAD2;
        background: #FFFFFF;
        color: #244033;
        font-size: 0.86rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .atr-btn-cancel:hover {
        background: #F3F8F5;
        border-color: #0A683B;
        color: #085430;
    }

    .atr-btn-save {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-width: 158px;
        height: 40px;
        padding: 0 20px;
        border-radius: 10px;
        border: 1px solid #0A683B;
        background: #0A683B;
        color: #FFFFFF;
        font-size: 0.86rem;
        font-weight: 700;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .atr-btn-save:hover {
        background: #085430;
        border-color: #085430;
        color: #FFFFFF;
    }

    /* Navigasi Bawah Halaman (sejajar & konsisten) */
    .atr-bottom-nav {
        background: #FFFFFF;
        border: 1px solid #E2ECE6;
        border-radius: 14px;
        padding: 0.9rem 1.15rem;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.7rem;
    }

    .atr-bottom-nav-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.6rem;
    }

    .atr-nav-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        height: 38px;
        padding: 0 15px;
        border-radius: 9px;
        border: 1px solid #CFE0D6;
        background: #F8FBF9;
        color: #164430;
        font-size: 0.83rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .atr-nav-btn:hover {
        background: #EAF6EF;
        border-color: #0A683B;
        color: #085430;
    }

    /* Badge status DP pada modal Detail */
    .atr-dp-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .atr-dp-badge--green { background: #E8F6EE; color: #086538; }
    .atr-dp-badge--amber { background: #FEF3D6; color: #8A5306; }
    .atr-dp-badge--red { background: #FEE2E2; color: #B91C1C; }
    .atr-dp-badge--gray { background: #F1F5F3; color: #4B6056; }

    @media (max-width: 991.98px) {
        .atr-top-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 575.98px) {
        .atr-setting-grid {
            grid-template-columns: 1fr;
        }

        .atr-bottom-nav,
        .atr-bottom-nav-group {
            flex-direction: column;
            align-items: stretch;
        }

        .atr-nav-btn {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
    @php
        $minRule = (int) ($rules['min_siswa'] ?? 5);
        $maxRule = (int) ($rules['max_siswa'] ?? 13);
        $groups = $groupEvaluations ?? collect();
    @endphp

    <div class="atr-page">
        <!-- 1. Judul Halaman (Tanpa Tombol Navigasi Atas) -->
        <header class="atr-header">
            <div class="atr-header-icon" aria-hidden="true">
                <i class="bi bi-gear"></i>
            </div>
            <div>
                <h1 class="atr-title">Aturan Pembukaan Kelas</h1>
                <p class="atr-subtitle">Atur batas siswa dan waktu pembayaran.</p>
            </div>
        </header>

        @include('partials.flash-alerts')

        <!-- 2 & 3. Pengaturan + Persyaratan Pembukaan -->
        <div class="atr-top-grid">
            <!-- Bagian Pengaturan (Form Terhubung ke route('owner.aturan.save')) -->
            <section class="atr-card" aria-label="Pengaturan Aturan Pembukaan Kelas">
                <div class="atr-card-head">
                    <i class="bi bi-sliders" aria-hidden="true"></i>
                    <h2 class="atr-card-head-title">Pengaturan</h2>
                </div>
                <div class="atr-card-body">
                    <form id="formAturanPembukaan" action="{{ route('owner.aturan.save') }}" method="POST" novalidate>
                        @csrf
                        <div class="atr-setting-grid">
                            <div class="atr-setting-box">
                                <label for="min_siswa" class="atr-setting-label">Minimal siswa</label>
                                <div class="atr-setting-input-row">
                                    <input
                                        type="number"
                                        id="min_siswa"
                                        name="min_siswa"
                                        class="atr-setting-input @error('min_siswa') is-invalid @enderror"
                                        value="{{ old('min_siswa', $minRule) }}"
                                        min="5"
                                        max="13"
                                        required
                                    >
                                </div>
                                @error('min_siswa')
                                    <div class="atr-field-error" role="alert">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="atr-setting-box">
                                <label for="max_siswa" class="atr-setting-label">Maksimal siswa</label>
                                <div class="atr-setting-input-row">
                                    <input
                                        type="number"
                                        id="max_siswa"
                                        name="max_siswa"
                                        class="atr-setting-input @error('max_siswa') is-invalid @enderror"
                                        value="{{ old('max_siswa', $maxRule) }}"
                                        min="5"
                                        max="13"
                                        required
                                    >
                                </div>
                                @error('max_siswa')
                                    <div class="atr-field-error" role="alert">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="atr-setting-box">
                                <label for="batas_waktu_pilihan_jam" class="atr-setting-label">Batas konfirmasi jadwal</label>
                                <div class="atr-setting-input-row">
                                    <input
                                        type="number"
                                        id="batas_waktu_pilihan_jam"
                                        name="batas_waktu_pilihan_jam"
                                        class="atr-setting-input is-dark @error('batas_waktu_pilihan_jam') is-invalid @enderror"
                                        value="{{ old('batas_waktu_pilihan_jam', $rules['batas_waktu_pilihan_jam'] ?? 48) }}"
                                        min="1"
                                        max="168"
                                        required
                                    >
                                    <span class="atr-setting-unit">jam</span>
                                </div>
                                @error('batas_waktu_pilihan_jam')
                                    <div class="atr-field-error" role="alert">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="atr-setting-box">
                                <label for="batas_waktu_dp_jam" class="atr-setting-label">Batas pembayaran DP</label>
                                <div class="atr-setting-input-row">
                                    <input
                                        type="number"
                                        id="batas_waktu_dp_jam"
                                        name="batas_waktu_dp_jam"
                                        class="atr-setting-input is-dark @error('batas_waktu_dp_jam') is-invalid @enderror"
                                        value="{{ old('batas_waktu_dp_jam', $rules['batas_waktu_dp_jam'] ?? 48) }}"
                                        min="1"
                                        max="168"
                                        required
                                    >
                                    <span class="atr-setting-unit">jam</span>
                                </div>
                                @error('batas_waktu_dp_jam')
                                    <div class="atr-field-error" role="alert">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Bagian Persyaratan Pembukaan (Otomatis dari Monitoring Periode & Ujian) -->
            <section class="atr-card" aria-label="Persyaratan Pembukaan">
                <div class="atr-card-head">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <h2 class="atr-card-head-title">Persyaratan Pembukaan</h2>
                </div>
                <div class="atr-card-body">
                    <div class="atr-req-list">
                        <div class="atr-req-item">
                            <div class="atr-req-left">
                                <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                                <span class="atr-req-label">Periode kelas sebelumnya</span>
                            </div>
                            @if(!empty($statusInfo['periode_terpenuhi']))
                                <span class="atr-req-pill atr-req-pill--ok">
                                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                    <span>Selesai</span>
                                </span>
                            @else
                                <span class="atr-req-pill atr-req-pill--wait">
                                    <i class="bi bi-clock" aria-hidden="true"></i>
                                    <span>Belum selesai</span>
                                </span>
                            @endif
                        </div>

                        <div class="atr-req-item">
                            <div class="atr-req-left">
                                <i class="bi bi-clipboard-check" aria-hidden="true"></i>
                                <span class="atr-req-label">Ujian kelas sebelumnya</span>
                            </div>
                            @if(!empty($statusInfo['ujian_terpenuhi']))
                                <span class="atr-req-pill atr-req-pill--ok">
                                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                    <span>Terlaksana</span>
                                </span>
                            @else
                                <span class="atr-req-pill atr-req-pill--wait">
                                    <i class="bi bi-clock" aria-hidden="true"></i>
                                    <span>Belum terlaksana</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- 4. Daftar Kelompok Kelas -->
        <section class="atr-card" aria-label="Daftar Kelompok Kelas">
            <div class="atr-table-head-bar">
                <i class="bi bi-people" aria-hidden="true"></i>
                <h2 class="atr-card-head-title">Daftar Kelompok</h2>
            </div>

            <div class="atr-table-wrap">
                <table class="atr-table">
                    <thead>
                        <tr>
                            <th>Kelompok (Jenjang)</th>
                            <th>Jadwal</th>
                            <th>Pendaftaran Terverifikasi</th>
                            <th>Status</th>
                            <th class="atr-th-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($groups as $grp)
                            @php
                                $minReq = (int) ($grp['min_siswa'] ?? $minRule);
                                $maxReq = (int) ($grp['max_siswa'] ?? $maxRule);
                                $dpVerifiedCount = (int) ($grp['jumlah_dp_terverifikasi'] ?? $grp['jumlah_calon_siswa'] ?? 0);
                                $peminatCount = (int) ($grp['jumlah_peminat'] ?? 0);
                                $menungguVerifDp = (int) ($grp['jumlah_menunggu_verifikasi'] ?? 0);
                                $isReady = (bool) ($grp['is_layak'] ?? false);
                                $isFull = ($grp['status_kelompok_kelas'] ?? '') === 'Penuh';

                                $groupDisplayTitle = $grp['nama_kelompok_tabel']
                                    ?? (($grp['level_nama'] ?? $grp['nama_kelompok']) . (!empty($grp['jenjang_pendidikan']) ? ' (' . $grp['jenjang_pendidikan'] . ')' : ''));
                                $jadwalDisplay = $grp['jadwal_ringkas'] ?? $grp['jadwal_deskripsi'];

                                $detailPayload = [
                                    'title' => $groupDisplayTitle,
                                    'kategori_level' => $grp['level_nama'] ?? $grp['nama_kelompok'],
                                    'jenjang' => $grp['jenjang_pendidikan'] ?? '-',
                                    'jadwal' => $jadwalDisplay,
                                    'dp_terverifikasi' => $dpVerifiedCount,
                                    'min_siswa' => $minReq,
                                    'max_siswa' => $maxReq,
                                    'peminat_opsi_b' => $peminatCount,
                                    'menunggu_verif_dp' => $menungguVerifDp,
                                    'status_label' => $isReady ? 'Dapat Dibuka' : ($isFull ? 'Penuh' : 'Menunggu'),
                                    'alasan' => (string) ($grp['alasan'] ?? ''),
                                    'calon_siswas' => $grp['calon_siswas'] ?? [],
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <span class="atr-group-name">{{ $groupDisplayTitle }}</span>
                                </td>
                                <td>
                                    <span class="atr-schedule-text">{{ $jadwalDisplay }}</span>
                                </td>
                                <td>
                                    <span class="atr-dp-count">{{ $dpVerifiedCount }} / {{ $maxReq }} siswa</span>
                                </td>
                                <td>
                                    @if($isReady)
                                        <span class="atr-status-pill atr-status-pill--ready">
                                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                            <span>Dapat Dibuka</span>
                                        </span>
                                    @elseif($isFull)
                                        <span class="atr-status-pill atr-status-pill--full">
                                            <i class="bi bi-lock-fill" aria-hidden="true"></i>
                                            <span>Penuh</span>
                                        </span>
                                    @else
                                        <span class="atr-status-pill atr-status-pill--wait">
                                            <i class="bi bi-clock" aria-hidden="true"></i>
                                            <span>Menunggu</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="atr-td-aksi">
                                    <div class="atr-action-group">
                                        @if($isReady)
                                            <form method="POST" action="{{ route('owner.kelas.buka-kelompok') }}">
                                                @csrf
                                                <input type="hidden" name="level_id" value="{{ $grp['level_id'] }}">
                                                <input type="hidden" name="jadwal_id" value="{{ $grp['jadwal_id'] }}">
                                                <input type="hidden" name="jenjang_pendidikan" value="{{ $grp['jenjang_pendidikan'] ?? '' }}">
                                                <button
                                                    type="submit"
                                                    class="atr-btn-open"
                                                    data-confirm="Buka kelompok {{ $groupDisplayTitle }} ({{ $jadwalDisplay }}) dengan {{ $dpVerifiedCount }} siswa DP terverifikasi?"
                                                >
                                                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                                    <span>Buka Kelompok</span>
                                                </button>
                                            </form>
                                        @endif

                                        <button
                                            type="button"
                                            class="atr-btn-detail js-open-atr-detail"
                                            data-group='@json($detailPayload)'
                                        >
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                            <span>Detail</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="iec-empty-state py-4">
                                        <i class="bi bi-people" aria-hidden="true"></i>
                                        <p class="fw-semibold text-dark mb-1">Belum ada kelompok yang menunggu pembukaan.</p>
                                        <p class="text-iec-muted mb-0" style="font-size: 0.82rem;">
                                            Kelompok akan tampil otomatis ketika calon siswa mendaftar dan memilih jadwal belajar.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 5. Tombol Batal & Simpan Aturan -->
        <div class="atr-save-bar">
            <button type="reset" form="formAturanPembukaan" class="atr-btn-cancel" id="btnBatalAturan">Batal</button>
            <button type="submit" form="formAturanPembukaan" class="atr-btn-save" id="btnSimpanAturan">
                <i class="bi bi-floppy" aria-hidden="true"></i>
                <span>Simpan Aturan</span>
            </button>
        </div>

        <!-- 6. Navigasi Bawah Halaman -->
        <nav class="atr-bottom-nav" aria-label="Navigasi Lanjutan Owner">
            <a href="{{ route('owner.dashboard') }}" class="atr-nav-btn">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Dashboard</span>
            </a>
            <div class="atr-bottom-nav-group">
                <a href="{{ route('owner.monitoring') }}" class="atr-nav-btn">
                    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                    <span>Monitoring &amp; Ujian</span>
                </a>
                <a href="{{ route('owner.evaluasi') }}" class="atr-nav-btn">
                    <i class="bi bi-clipboard2-check" aria-hidden="true"></i>
                    <span>Evaluasi Pembukaan Kelas</span>
                </a>
            </div>
        </nav>
    </div>

    <!-- Modal Detail Kelompok -->
    <div class="modal fade" id="modalDetailAturanKelompok" tabindex="-1" aria-labelledby="modalDetailAturanKelompokLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold text-iec mb-0" id="modalDetailAturanKelompokLabel">Detail Kelompok</h5>
                        <div id="atrDetailSub" class="text-iec-muted small"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="atrDetailGrid" class="row g-2 mb-3" style="font-size: 0.84rem;"></div>
                    <div id="atrDetailReason" class="p-3 rounded-3 border bg-light mb-3" style="font-size: 0.83rem;"></div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.88rem;">Daftar Calon Siswa &amp; Status DP</h6>
                        <span id="atrDetailCount" class="text-iec-muted" style="font-size: 0.78rem;"></span>
                    </div>
                    <div class="table-responsive border rounded-3">
                        <table class="table table-sm align-middle mb-0" style="font-size: 0.82rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Nama Siswa</th>
                                    <th>Jenjang</th>
                                    <th>Jalur</th>
                                    <th class="pe-3 text-end">Status DP</th>
                                </tr>
                            </thead>
                            <tbody id="atrDetailBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const modalEl = document.getElementById('modalDetailAturanKelompok');
        if (!modalEl) return;

        const titleEl = document.getElementById('modalDetailAturanKelompokLabel');
        const subEl = document.getElementById('atrDetailSub');
        const gridEl = document.getElementById('atrDetailGrid');
        const reasonEl = document.getElementById('atrDetailReason');
        const countEl = document.getElementById('atrDetailCount');
        const bodyEl = document.getElementById('atrDetailBody');

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-open-atr-detail');
            if (!btn) return;

            let data = null;
            try { data = JSON.parse(btn.getAttribute('data-group') || 'null'); } catch (err) { data = null; }
            if (!data) return;

            if (titleEl) titleEl.textContent = 'Detail Kelompok — ' + (data.title || '');
            if (subEl) subEl.textContent = data.jadwal || '';

            const items = [
                { label: 'Kategori & Level', value: data.kategori_level || '-' },
                { label: 'Kelompok Jenjang', value: data.jenjang || '-' },
                { label: 'Jadwal Belajar', value: data.jadwal || '-' },
                { label: 'DP Terverifikasi Admin', value: (data.dp_terverifikasi ?? 0) + ' / ' + (data.max_siswa ?? 13) + ' siswa (Min. ' + (data.min_siswa ?? 5) + ')' },
                { label: 'Menunggu Verifikasi DP', value: (data.menunggu_verif_dp ?? 0) + ' siswa' },
                { label: 'Daftar Minat Opsi B (Belum DP)', value: (data.peminat_opsi_b ?? 0) + ' siswa' },
            ];

            if (gridEl) {
                gridEl.innerHTML = items.map(function (it) {
                    return '<div class="col-md-6">' +
                        '<div class="p-2 px-3 rounded-3 border bg-light h-100">' +
                            '<div class="text-iec-muted" style="font-size: 0.72rem;">' + escapeHtml(it.label) + '</div>' +
                            '<div class="fw-semibold text-dark mt-1">' + escapeHtml(it.value) + '</div>' +
                        '</div>' +
                    '</div>';
                }).join('');
            }

            if (reasonEl) {
                reasonEl.innerHTML = '<div class="text-iec-muted mb-1" style="font-size: 0.74rem; font-weight: 700;">Status &amp; Keterangan</div>' +
                    '<div class="text-dark">' + escapeHtml(data.alasan || '-') + '</div>';
            }

            const students = Array.isArray(data.calon_siswas) ? data.calon_siswas : [];
            if (countEl) countEl.textContent = students.length + ' calon siswa';
            if (bodyEl) {
                if (students.length === 0) {
                    bodyEl.innerHTML = '<tr><td colspan="4" class="text-center text-iec-muted py-3">Belum ada calon siswa pada kelompok ini.</td></tr>';
                } else {
                    bodyEl.innerHTML = students.map(function (st) {
                        const tone = ['green', 'amber', 'red', 'gray'].includes(st.dp_tone) ? st.dp_tone : 'gray';
                        return '<tr>' +
                            '<td class="ps-3 fw-semibold text-dark">' + escapeHtml(st.nama) + '</td>' +
                            '<td>' + escapeHtml(st.jenjang) + '</td>' +
                            '<td>' + escapeHtml(st.jalur) + '</td>' +
                            '<td class="pe-3 text-end"><span class="atr-dp-badge atr-dp-badge--' + tone + '">' + escapeHtml(st.dp_label) + '</span></td>' +
                        '</tr>';
                    }).join('');
                }
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    })();
</script>
@endpush
