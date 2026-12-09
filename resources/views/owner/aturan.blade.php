@extends('layouts.dashboard')

@section('title', 'Aturan Pembukaan Kelas — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .own-page-wrap {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    /* Header operasional bersih (selaras Monitoring & Evaluasi IEC) */
    .own-page-head {
        background: #FFFFFF;
        border: 1px solid #DFECE4;
        border-radius: 16px;
        padding: 1.2rem 1.4rem;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
    }

    .own-page-title {
        font-size: 1.38rem;
        font-weight: 800;
        color: #102A1E;
        letter-spacing: -0.02em;
        margin: 0 0 0.25rem 0;
        line-height: 1.25;
    }

    .own-page-sub {
        font-size: 0.86rem;
        color: #566B60;
        margin: 0;
        max-width: 650px;
    }

    .own-head-links {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .own-head-link {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        padding: 0.42rem 0.85rem;
        border-radius: 999px;
        border: 1px solid #D5E4DC;
        background: #F8FBF9;
        color: #284A38;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .own-head-link:hover {
        border-color: #097A4A;
        background: #EDF7F1;
        color: #06523A;
    }

    /* Panel utama & Tab navigasi fungsional */
    .own-panel {
        background: #FFFFFF;
        border: 1px solid #DFECE4;
        border-radius: 16px;
        overflow: hidden;
    }

    .atr-tab-bar {
        padding: 0.85rem 1.35rem;
        border-bottom: 1px solid #E8F0EB;
        background: #FAFDFB;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
    }

    .atr-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        border: none;
        margin: 0;
    }

    .atr-tabs .nav-link {
        border: 1px solid #D5E4DC;
        background: #FFFFFF;
        color: #385245;
        font-size: 0.81rem;
        font-weight: 700;
        padding: 0.44rem 0.95rem;
        border-radius: 999px;
        transition: all 0.15s ease;
    }

    .atr-tabs .nav-link:hover {
        border-color: #097A4A;
        color: #06523A;
        background: #F3FAF6;
    }

    .atr-tabs .nav-link.active {
        background: #06523A;
        border-color: #06523A;
        color: #FFFFFF;
    }

    /* Split 2 kolom datar (tanpa nested card bertumpuk) */
    .atr-two-col {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .atr-col-section {
        padding: 1.4rem 1.5rem;
    }

    .atr-col-section + .atr-col-section {
        border-left: 1px solid #E8F0EB;
    }

    .atr-sec-heading {
        font-size: 0.96rem;
        font-weight: 800;
        color: #102A1E;
        margin: 0 0 0.25rem 0;
    }

    .atr-sec-desc {
        font-size: 0.81rem;
        color: #5E7368;
        margin: 0 0 1.15rem 0;
        line-height: 1.5;
    }

    /* Daftar baris datar untuk prasyarat & antrean (tanpa kotak berulang) */
    .atr-flat-list {
        display: flex;
        flex-direction: column;
    }

    .atr-flat-row {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.65rem;
        padding: 0.85rem 0;
        border-bottom: 1px solid #EEF4F0;
    }

    .atr-flat-row:first-child {
        padding-top: 0;
    }

    .atr-flat-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .atr-queue-block {
        margin-top: 1.25rem;
        padding-top: 1rem;
        border-top: 1px solid #E8F0EB;
    }

    .atr-queue-title {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #4A6356;
        margin-bottom: 0.55rem;
    }

    .atr-form-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid #E8F0EB;
        background: #FAFDFB;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .atr-field-error {
        font-size: 0.77rem;
        font-weight: 600;
        color: #B91C1C;
        margin-top: 0.35rem;
        line-height: 1.4;
    }

    /* Tab 2: Header tabel peserta tes & tabel bersih */
    .atr-section-head {
        padding: 1.25rem 1.5rem 1rem;
        border-bottom: 1px solid #E8F0EB;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.85rem;
    }

    .atr-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .atr-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.84rem;
        margin: 0;
    }

    .atr-table thead th {
        background: #F4F9F6;
        color: #264837;
        font-weight: 700;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 0.78rem 1.25rem;
        border-bottom: 1px solid #DFECE4;
        white-space: nowrap;
    }

    .atr-table tbody td {
        padding: 0.95rem 1.25rem;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #1A2F24;
    }

    .atr-table tbody tr:last-child td {
        border-bottom: none;
    }

    .atr-table tbody tr:hover td {
        background: #FAFCFB;
    }

    /* Alur 4 langkah datar bersekat garis tipis (tanpa 4 card kotak) */
    .atr-flow-block {
        padding: 1.35rem 1.5rem;
        border-top: 1px solid #E8F0EB;
        background: #FAFDFB;
    }

    .atr-flow-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1.25rem;
        margin-top: 0.85rem;
    }

    .atr-flow-item {
        padding-left: 0.9rem;
        border-left: 2px solid #C8E2D4;
    }

    .atr-flow-step-title {
        font-size: 0.84rem;
        font-weight: 800;
        color: #06523A;
        margin-bottom: 0.3rem;
    }

    .atr-flow-step-text {
        font-size: 0.8rem;
        color: #546A5E;
        line-height: 1.55;
        margin: 0;
    }

    @media (max-width: 991.98px) {
        .atr-two-col {
            grid-template-columns: 1fr;
        }

        .atr-col-section + .atr-col-section {
            border-left: none;
            border-top: 1px solid #E8F0EB;
        }

        .atr-flow-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .own-page-head,
        .atr-tab-bar,
        .atr-col-section,
        .atr-form-footer,
        .atr-section-head,
        .atr-flow-block {
            padding-left: 1.05rem;
            padding-right: 1.05rem;
        }

        .atr-flow-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    <div class="own-page-wrap">
        <!-- 1. Header Bersih -->
        <header class="own-page-head">
            <div>
                <h1 class="own-page-title">Aturan Pembukaan Kelas</h1>
                <p class="own-page-sub">
                    Pengaturan persyaratan pembukaan kelompok kelas serta prasyarat periode dan ujian IEC.
                </p>
            </div>
            <div class="own-head-links">
                <a href="{{ route('owner.monitoring') }}" class="own-head-link">
                    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                    <span>Monitoring &amp; Ujian</span>
                </a>
                <a href="{{ route('owner.evaluasi') }}" class="own-head-link">
                    <i class="bi bi-clipboard2-check" aria-hidden="true"></i>
                    <span>Evaluasi Kelas</span>
                </a>
            </div>
        </header>

        @include('partials.flash-alerts')

        <!-- 2. Panel Tab Fungsional -->
        <section class="own-panel" aria-label="Pengaturan Aturan dan Tes Penempatan">
            <div class="atr-tab-bar">
                <ul class="nav atr-tabs" id="aturanTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link active"
                            id="tab-pengaturan-btn"
                            data-bs-toggle="tab"
                            data-bs-target="#pane-pengaturan"
                            type="button"
                            role="tab"
                            aria-controls="pane-pengaturan"
                            aria-selected="true"
                        >
                            Pengaturan Aturan Pembukaan Kelas
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link"
                            id="tab-peserta-tes-btn"
                            data-bs-toggle="tab"
                            data-bs-target="#pane-peserta-tes"
                            type="button"
                            role="tab"
                            aria-controls="pane-peserta-tes"
                            aria-selected="false"
                        >
                            Daftar Peserta Tes &amp; Alur Penempatan ({{ $placementCandidates->count() }})
                        </button>
                    </li>
                </ul>

                <a href="{{ route('owner.tes-penempatan') }}" class="own-head-link">
                    <span>Buka Menu Tes &amp; Penempatan Siswa</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="tab-content" id="aturanTabsContent">
                <!-- TAB 1: PENGATURAN ATURAN & KETENTUAN IEC -->
                <div class="tab-pane fade show active" id="pane-pengaturan" role="tabpanel" aria-labelledby="tab-pengaturan-btn" tabindex="0">
                    <!-- Form Pengaturan Aturan Pembukaan Kelas (Backend Eksisting) -->
                    <form id="formAturanPembukaan" action="{{ route('owner.aturan.save') }}" method="POST" novalidate>
                        @csrf
                        <div class="atr-two-col">
                            <!-- Kiri: Jumlah Siswa & Batas Waktu -->
                            <div class="atr-col-section">
                                <h2 class="atr-sec-heading">Jumlah Siswa untuk Pembukaan Kelompok</h2>
                                <p class="atr-sec-desc">
                                    Dihitung per kelompok yang sama (jenis kelas, level, dan jadwal) dengan batas resmi {{ $rules['min_siswa'] }}&ndash;{{ $rules['max_siswa'] }} siswa.
                                </p>

                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label for="min_siswa" class="form-label iec-label">Minimal siswa membuka kelompok</label>
                                        <div class="input-group">
                                            <input type="number" id="min_siswa" name="min_siswa" class="form-control iec-input @error('min_siswa') is-invalid @enderror" value="{{ old('min_siswa', $rules['min_siswa']) }}" min="5" max="13" required>
                                            <span class="input-group-text bg-light text-iec-muted">siswa (min. 5)</span>
                                        </div>
                                        <div id="minSiswaError" class="atr-field-error {{ $errors->has('min_siswa') ? '' : 'd-none' }}" role="alert">
                                            @error('min_siswa'){{ $message }}@enderror
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label for="max_siswa" class="form-label iec-label">Maksimal siswa per kelompok</label>
                                        <div class="input-group">
                                            <input type="number" id="max_siswa" name="max_siswa" class="form-control iec-input @error('max_siswa') is-invalid @enderror" value="{{ old('max_siswa', $rules['max_siswa']) }}" min="5" max="13" required>
                                            <span class="input-group-text bg-light text-iec-muted">siswa (maks. 13)</span>
                                        </div>
                                        <div id="maxSiswaError" class="atr-field-error {{ $errors->has('max_siswa') ? '' : 'd-none' }}" role="alert">
                                            @error('max_siswa'){{ $message }}@enderror
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label for="batas_waktu_pilihan_jam" class="form-label iec-label">Batas waktu memilih opsi A/B/C</label>
                                        <div class="input-group">
                                            <input type="number" id="batas_waktu_pilihan_jam" name="batas_waktu_pilihan_jam" class="form-control iec-input @error('batas_waktu_pilihan_jam') is-invalid @enderror" value="{{ old('batas_waktu_pilihan_jam', $rules['batas_waktu_pilihan_jam'] ?? 48) }}" min="1" max="168" required>
                                            <span class="input-group-text bg-light text-iec-muted">jam</span>
                                        </div>
                                        <div id="batasPilihanError" class="atr-field-error {{ $errors->has('batas_waktu_pilihan_jam') ? '' : 'd-none' }}" role="alert">
                                            @error('batas_waktu_pilihan_jam'){{ $message }}@enderror
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label for="batas_waktu_dp_jam" class="form-label iec-label">Batas waktu bayar DP setelah kelas dibuka</label>
                                        <div class="input-group">
                                            <input type="number" id="batas_waktu_dp_jam" name="batas_waktu_dp_jam" class="form-control iec-input @error('batas_waktu_dp_jam') is-invalid @enderror" value="{{ old('batas_waktu_dp_jam', $rules['batas_waktu_dp_jam'] ?? 48) }}" min="1" max="168" required>
                                            <span class="input-group-text bg-light text-iec-muted">jam</span>
                                        </div>
                                        <div id="batasDpError" class="atr-field-error {{ $errors->has('batas_waktu_dp_jam') ? '' : 'd-none' }}" role="alert">
                                            @error('batas_waktu_dp_jam'){{ $message }}@enderror
                                        </div>
                                    </div>
                                </div>

                                @if($statusInfo['queue_by_group']->isNotEmpty())
                                    <div class="atr-queue-block">
                                        <div class="atr-queue-title">Ringkasan Antrean per Kelompok (Jenis, Level &amp; Jadwal)</div>
                                        <div class="atr-flat-list">
                                            @foreach($statusInfo['queue_by_group'] as $grp)
                                                @php
                                                    $grpMin = (int) ($grp['min_siswa'] ?? 5);
                                                    $grpKurang = (int) ($grp['kekurangan_siswa'] ?? max(0, $grpMin - (int) $grp['jumlah_antrean']));
                                                    $grpStatus = $grp['status_pembukaan'] ?? ($grp['memenuhi_minimal'] ? 'Memenuhi Batas Minimum' : 'Tidak Dapat Dibuka');
                                                    $grpTone = $grp['memenuhi_minimal'] ? 'green' : 'red';
                                                @endphp
                                                <div class="atr-flat-row" style="font-size: 0.82rem;">
                                                    <div>
                                                        <span class="fw-semibold text-dark">{{ $grp['kelompok'] }}</span>
                                                        <span class="text-iec-muted"> &bull; {{ $grp['jadwal'] }}</span>
                                                        @if($grpKurang > 0)
                                                            <div class="text-danger" style="font-size: 0.74rem;">
                                                                Saat ini {{ $grp['jumlah_antrean'] }} siswa (min. {{ $grpMin }} siswa, kekurangan {{ $grpKurang }} siswa) &mdash; Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum {{ $grpMin }} orang.
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="fw-bold">{{ $grp['jumlah_antrean'] }} / min. {{ $grpMin }}</span>
                                                        @include('partials.status-badge', [
                                                            'status' => $grpStatus,
                                                            'tone' => $grpTone,
                                                            'size' => 'sm',
                                                        ])
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Kanan: Prasyarat Periode dan Ujian -->
                            <div class="atr-col-section">
                                <h2 class="atr-sec-heading">Prasyarat Periode dan Ujian</h2>
                                <p class="atr-sec-desc">
                                    Kedua prasyarat di bawah wajib diperiksa sebelum evaluasi pembukaan kelompok kelas berikutnya.
                                </p>

                                <div class="atr-flat-list">
                                    <div class="atr-flat-row">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" id="prasyarat_periode_selesai" name="prasyarat_periode_selesai" value="1" {{ old('prasyarat_periode_selesai', $rules['prasyarat_periode_selesai']) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold" for="prasyarat_periode_selesai">
                                                Periode pembelajaran sebelumnya selesai
                                            </label>
                                            <div class="text-iec-muted" style="font-size: 0.78rem;">
                                                Tercatat {{ $statusInfo['periode_selesai_count'] }} dari {{ $statusInfo['total_kelas'] }} kelompok telah menyelesaikan periode.
                                            </div>
                                        </div>
                                        @include('partials.status-badge', [
                                            'status' => $statusInfo['periode_terpenuhi'] ? 'Tersedia Selesai' : 'Belum Terpenuhi',
                                            'tone' => $statusInfo['periode_terpenuhi'] ? 'green' : 'yellow',
                                            'size' => 'sm',
                                        ])
                                    </div>

                                    <div class="atr-flat-row">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" id="prasyarat_ujian_terlaksana" name="prasyarat_ujian_terlaksana" value="1" {{ old('prasyarat_ujian_terlaksana', $rules['prasyarat_ujian_terlaksana']) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold" for="prasyarat_ujian_terlaksana">
                                                Ujian periode sebelumnya terlaksana
                                            </label>
                                            <div class="text-iec-muted" style="font-size: 0.78rem;">
                                                Tercatat {{ $statusInfo['ujian_terlaksana_count'] }} dari {{ $statusInfo['total_kelas'] }} kelompok sudah melaksanakan ujian.
                                            </div>
                                        </div>
                                        @include('partials.status-badge', [
                                            'status' => $statusInfo['ujian_terpenuhi'] ? 'Tersedia Terlaksana' : 'Belum Terpenuhi',
                                            'tone' => $statusInfo['ujian_terpenuhi'] ? 'green' : 'yellow',
                                            'size' => 'sm',
                                        ])
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="atr-form-footer">
                            <span class="text-iec-muted" style="font-size: 0.8rem;">
                                Perubahan batas waktu dan prasyarat langsung berlaku pada evaluasi pembukaan kelas.
                            </span>
                            <div class="d-flex align-items-center gap-2">
                                <a href="{{ route('owner.aturan') }}" class="btn btn-sm btn-iec-outline px-3">Batal</a>
                                <button type="submit" id="btnSimpanAturan" class="btn btn-sm btn-iec px-4">
                                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan Aturan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- TAB 2: DAFTAR PESERTA TES PENEMPATAN & ALUR PENEMPATAN -->
                <div class="tab-pane fade" id="pane-peserta-tes" role="tabpanel" aria-labelledby="tab-peserta-tes-btn" tabindex="0">
                    <div id="section-tes-penempatan">
                        <div class="atr-section-head">
                            <div>
                                <h2 class="atr-sec-heading mb-1">Pengaturan Tes dan Penilaian Penempatan Owner</h2>
                                <p class="atr-sec-desc mb-0">
                                    Daftar calon siswa dengan riwayat pernah kursus untuk pencatatan nilai dan keputusan penempatan Owner IEC.
                                </p>
                            </div>
                            <button type="button" class="btn btn-sm btn-iec px-3" data-bs-toggle="modal" data-bs-target="#modalInputTesLangsung">
                                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Input Nilai &amp; Hasil Tes Siswa
                            </button>
                        </div>

                        <div class="atr-table-wrap">
                            <table class="atr-table">
                                <thead>
                                    <tr>
                                        <th>Siswa &amp; Riwayat</th>
                                        <th>Nilai Tes</th>
                                        <th>Keputusan Penempatan Owner</th>
                                        <th>Status Hasil Tes</th>
                                        <th class="text-end">Aksi Owner</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($placementCandidates as $item)
                                        @php
                                            $p = $item['pendaftaran'];
                                            $tes = $item['tes'];
                                            $statusHasil = $item['status_hasil'];
                                            $statusTone = match($statusHasil) {
                                                'Selesai Penempatan' => 'green',
                                                'Sudah Dinilai' => 'blue',
                                                default => 'yellow',
                                            };
                                            $modalId = 'modalTesOwner' . $p->id;
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $p->siswa ? $p->siswa->nama : '-' }}</div>
                                                <div class="text-iec-muted" style="font-size: 0.77rem;">
                                                    {{ $p->jenjang_pendidikan }} &bull; {{ $p->riwayat_kursus }}
                                                </div>
                                            </td>
                                            <td>
                                                @if($tes && $tes->total_nilai !== null)
                                                    <div class="fw-bold text-iec">{{ number_format((float) $tes->total_nilai, 2) }}</div>
                                                    @if(!empty($tes->komponen_nilai))
                                                        <div class="text-iec-muted" style="font-size: 0.75rem;">
                                                            @foreach($tes->komponen_nilai as $kn)
                                                                {{ $kn['nama'] }}: {{ $kn['nilai'] ?? '-' }}@if(!$loop->last), @endif
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                @else
                                                    <span class="text-iec-muted">&mdash;</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($tes && $tes->level)
                                                    <div class="fw-semibold">{{ $tes->level->jenis_kelas }} {{ $tes->level->nama_level }}</div>
                                                    <div class="text-iec-muted" style="font-size: 0.76rem;">{{ $tes->jadwal ? $tes->jadwal->deskripsi : '-' }}</div>
                                                    @if($tes->keputusan_penempatan)
                                                        <div class="text-iec" style="font-size: 0.74rem;">{{ $tes->keputusan_penempatan }}</div>
                                                    @endif
                                                    @if($tes->catatan_owner)
                                                        <div class="text-iec-muted mt-1" style="font-size: 0.74rem;">Catatan: {{ $tes->catatan_owner }}</div>
                                                    @endif
                                                @else
                                                    <span class="text-iec-muted">Belum ditetapkan</span>
                                                @endif
                                            </td>
                                            <td>
                                                @include('partials.status-badge', ['status' => $statusHasil, 'tone' => $statusTone, 'size' => 'sm'])
                                            </td>
                                            <td class="text-end" style="white-space: nowrap;">
                                                <button type="button" class="btn btn-sm btn-iec" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}">
                                                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>{{ $tes ? 'Perbarui Nilai' : 'Input Nilai & Penempatan' }}
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5">
                                                <div class="iec-empty-state py-4">
                                                    <i class="bi bi-clipboard2-pulse" aria-hidden="true"></i>
                                                    <p class="mb-0">Belum ada siswa dengan riwayat pernah kursus yang tercatat untuk tes penempatan.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Alur Penempatan dan Waiting List (4 Langkah Datar Tanpa Kotak Card) -->
                    <div class="atr-flow-block">
                        <h3 class="atr-sec-heading mb-1">Alur Penempatan dan Waiting List</h3>
                        <div class="atr-flow-grid">
                            <div class="atr-flow-item">
                                <div class="atr-flow-step-title">1. Keputusan Owner</div>
                                <p class="atr-flow-step-text">Owner menilai tes dan menetapkan jenis kelas, level, serta jadwal tujuan siswa.</p>
                            </div>
                            <div class="atr-flow-item">
                                <div class="atr-flow-step-title">2. Cek Ketersediaan Kelompok</div>
                                <p class="atr-flow-step-text">Jika kelompok belum dibuka atau penuh (13 siswa), siswa masuk antrean <strong>Menunggu Pembukaan Kelas</strong> tanpa mengubah keputusan Owner.</p>
                            </div>
                            <div class="atr-flow-item">
                                <div class="atr-flow-step-title">3. Evaluasi Pembukaan</div>
                                <p class="atr-flow-step-text">Saat antrean pada kelompok &amp; jadwal yang sama mencapai minimal <strong>{{ $rules['min_siswa'] }} siswa</strong> dan prasyarat terpenuhi, evaluasi pembukaan dilakukan.</p>
                            </div>
                            <div class="atr-flow-item">
                                <div class="atr-flow-step-title">4. Penempatan Maks. 13 Siswa</div>
                                <p class="atr-flow-step-text">Setelah kelompok resmi dibuka Owner, siswa diproses untuk penempatan sesuai urutan antrean tanpa melebihi kapasitas 13 siswa.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- Modal Input Nilai Tes & Keputusan Penempatan Owner (Per Siswa — di luar tab agar backdrop stabil) -->
    @foreach($placementCandidates as $item)
        @php
            $p = $item['pendaftaran'];
            $tes = $item['tes'];
            $modalId = 'modalTesOwner' . $p->id;
        @endphp
        <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form action="{{ route('owner.aturan.tes.save', $p->id) }}" method="POST" class="modal-content" style="border-radius: 14px;">
                    @csrf
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold text-iec">Penilaian Tes &amp; Penempatan &mdash; {{ $p->siswa ? $p->siswa->nama : '-' }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label class="form-label iec-label">Nilai Hasil Tes (0&ndash;100) <span class="text-danger">*</span></label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    name="total_nilai"
                                    value="{{ $tes ? $tes->total_nilai : '' }}"
                                    class="form-control iec-input js-auto-placement-score"
                                    data-jenjang="{{ $p->jenjang_pendidikan }}"
                                    data-preview-target="#previewKelasRow{{ $p->id }}"
                                    placeholder="Contoh: 30, 65, 85"
                                    required
                                >
                                <div class="form-text">Jenjang pendidikan siswa: <strong>{{ $p->jenjang_pendidikan }}</strong></div>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label iec-label">Kelas &amp; Level (Otomatis oleh Sistem)</label>
                                <div id="previewKelasRow{{ $p->id }}" class="form-control bg-light fw-bold text-iec d-flex align-items-center" style="min-height: 42px;">
                                    {{ ($tes && $tes->level) ? ($tes->level->jenis_kelas . ' ' . $tes->level->nama_level) : 'Masukkan nilai untuk melihat kelas otomatis' }}
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label iec-label">Jadwal Pilihan Siswa (Dari Pendaftaran)</label>
                            <div class="form-control bg-light fw-semibold text-dark d-flex align-items-center" style="min-height: 42px;">
                                {{ $p->jadwal ? $p->jadwal->deskripsi : '-' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label iec-label">Catatan / Keterangan Owner</label>
                            <textarea name="catatan_owner" rows="2" class="form-control iec-input" placeholder="Catatan hasil tes atau pertimbangan penempatan...">{{ $tes ? $tes->catatan_owner : '' }}</textarea>
                        </div>

                        <div class="iec-info-box mb-0" style="font-size: 0.8rem;">
                            Kelas &amp; level ditentukan otomatis berdasarkan jenjang pendidikan dan nilai tes. Jika kelompok tujuan belum dibuka atau kuota penuh (13 siswa), siswa otomatis masuk antrean <strong>Menunggu Pembukaan Kelas</strong>.
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-iec">Simpan Nilai &amp; Keputusan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    <!-- Modal Input Nilai & Hasil Tes Siswa (Langsung oleh Owner) -->
    <div class="modal fade" id="modalInputTesLangsung" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form action="{{ route('owner.aturan.tes.store') }}" method="POST" class="modal-content" style="border-radius: 14px;">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec">Input Nilai &amp; Hasil Tes Penempatan Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label iec-label">Pilih Siswa Peserta Tes (Khusus Riwayat Pernah Kursus) <span class="text-danger">*</span></label>
                        <select id="directSelectPendaftaran" name="pendaftaran_id" class="form-select iec-select" required>
                            <option value="" data-jenjang="" data-jadwal-id="" data-jadwal-desc="">-- Pilih Calon Siswa Peserta Tes --</option>
                            @foreach($allSelectablePendaftarans as $cand)
                                <option
                                    value="{{ $cand->id }}"
                                    data-jenjang="{{ $cand->jenjang_pendidikan }}"
                                    data-jadwal-id="{{ $cand->jadwal_id }}"
                                    data-jadwal-desc="{{ $cand->jadwal ? $cand->jadwal->deskripsi : '-' }}"
                                >
                                    {{ $cand->siswa ? $cand->siswa->nama : 'Siswa #' . $cand->siswa_id }} ({{ $cand->jenjang_pendidikan }} &bull; {{ $cand->riwayat_kursus }})
                                </option>
                            @endforeach
                        </select>
                        <div id="directPreferredJadwalNote" class="form-text text-iec fw-semibold d-none">
                            <i class="bi bi-calendar-check me-1" aria-hidden="true"></i>Jadwal pilihan siswa saat mendaftar: <span id="directPreferredJadwalText">-</span>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label iec-label">Nilai Hasil Tes (0&ndash;100) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                id="directScoreInput"
                                name="total_nilai"
                                class="form-control iec-input"
                                placeholder="Contoh: 30, 65, 85"
                                required
                            >
                        </div>
                        <div class="col-md-7">
                            <label class="form-label iec-label">Kelas &amp; Level (Otomatis oleh Sistem)</label>
                            <div id="directPreviewKelas" class="form-control bg-light fw-bold text-iec d-flex align-items-center" style="min-height: 42px;">
                                Pilih siswa &amp; masukkan nilai tes
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label iec-label">Jadwal Pilihan Siswa (Dari Pendaftaran)</label>
                        <div id="directPreferredJadwalBox" class="form-control bg-light fw-semibold text-dark d-flex align-items-center" style="min-height: 42px;">
                            Pilih siswa terlebih dahulu
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label iec-label">Catatan / Keterangan Owner</label>
                        <textarea name="catatan_owner" rows="2" class="form-control iec-input" placeholder="Catatan hasil tes atau pertimbangan penempatan..."></textarea>
                    </div>

                    <div class="iec-info-box mb-0" style="font-size: 0.8rem;">
                        Sistem otomatis menentukan kelas &amp; level berdasarkan jenjang pendidikan dan nilai tes. Jika kelompok tujuan belum dibuka atau penuh (13 siswa), siswa otomatis masuk antrean <strong>Menunggu Pembukaan Kelas</strong>.
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-iec">Simpan Nilai &amp; Keputusan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        // 1. Validasi real-time input aturan pembukaan kelas (min 5, maks 13, min <= maks, batas jam 1-168)
        const aturanForm = document.getElementById('formAturanPembukaan');
        const minInput = document.getElementById('min_siswa');
        const maxInput = document.getElementById('max_siswa');
        const pilihanInput = document.getElementById('batas_waktu_pilihan_jam');
        const dpInput = document.getElementById('batas_waktu_dp_jam');
        const minErr = document.getElementById('minSiswaError');
        const maxErr = document.getElementById('maxSiswaError');
        const pilihanErr = document.getElementById('batasPilihanError');
        const dpErr = document.getElementById('batasDpError');
        const saveBtn = document.getElementById('btnSimpanAturan');

        const MSG_MIN_BELOW_5 = 'Minimal siswa untuk pembukaan kelompok adalah 5 orang yang sudah membayar DP dan diverifikasi Admin.';
        const MSG_MAX_ABOVE_13 = 'Maksimal kapasitas satu kelompok adalah 13 siswa.';
        const MSG_MIN_GT_MAX = 'Minimal siswa tidak boleh lebih besar daripada maksimal siswa.';
        const MSG_HOURS_RANGE = 'Batas waktu harus diisi antara 1 hingga 168 jam.';

        function setFieldError(inputEl, errEl, message) {
            if (!inputEl || !errEl) return;
            if (message) {
                inputEl.classList.add('is-invalid');
                errEl.textContent = message;
                errEl.classList.remove('d-none');
            } else {
                inputEl.classList.remove('is-invalid');
                errEl.textContent = '';
                errEl.classList.add('d-none');
            }
        }

        function validateAturanInputs() {
            if (!minInput || !maxInput) return true;

            const minRaw = String(minInput.value ?? '').trim();
            const maxRaw = String(maxInput.value ?? '').trim();
            const minVal = minRaw === '' ? NaN : Number(minRaw);
            const maxVal = maxRaw === '' ? NaN : Number(maxRaw);

            let minMsg = '';
            let maxMsg = '';
            let pilihanMsg = '';
            let dpMsg = '';

            if (isNaN(minVal) || !Number.isInteger(minVal) || minVal < 5) {
                minMsg = MSG_MIN_BELOW_5;
            } else if (minVal > 13) {
                minMsg = MSG_MAX_ABOVE_13;
            }

            if (isNaN(maxVal) || !Number.isInteger(maxVal) || maxVal > 13) {
                maxMsg = MSG_MAX_ABOVE_13;
            } else if (maxVal < 5) {
                maxMsg = MSG_MIN_BELOW_5;
            }

            if (!minMsg && !maxMsg && minVal > maxVal) {
                minMsg = MSG_MIN_GT_MAX;
                maxMsg = MSG_MIN_GT_MAX;
            }

            if (pilihanInput) {
                const pVal = String(pilihanInput.value ?? '').trim() === '' ? NaN : Number(pilihanInput.value);
                if (isNaN(pVal) || !Number.isInteger(pVal) || pVal < 1 || pVal > 168) {
                    pilihanMsg = MSG_HOURS_RANGE;
                }
            }

            if (dpInput) {
                const dVal = String(dpInput.value ?? '').trim() === '' ? NaN : Number(dpInput.value);
                if (isNaN(dVal) || !Number.isInteger(dVal) || dVal < 1 || dVal > 168) {
                    dpMsg = MSG_HOURS_RANGE;
                }
            }

            setFieldError(minInput, minErr, minMsg);
            setFieldError(maxInput, maxErr, maxMsg);
            setFieldError(pilihanInput, pilihanErr, pilihanMsg);
            setFieldError(dpInput, dpErr, dpMsg);

            const isValid = !minMsg && !maxMsg && !pilihanMsg && !dpMsg;
            if (saveBtn) {
                saveBtn.disabled = !isValid;
            }
            return isValid;
        }

        [minInput, maxInput, pilihanInput, dpInput].forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', validateAturanInputs);
            el.addEventListener('change', validateAturanInputs);
        });

        if (aturanForm) {
            aturanForm.addEventListener('submit', function (e) {
                if (!validateAturanInputs()) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                }
            });
            validateAturanInputs();
        }

        // 2. Preview kelas & level otomatis pada modal input nilai tes (eksisting)
        function resolveAutoClassLabel(jenjang, rawVal) {
            if (!jenjang || rawVal === '' || rawVal === null || isNaN(Number(rawVal))) {
                return 'Pilih siswa & masukkan nilai tes';
            }
            const score = Number(rawVal);
            const j = String(jenjang).trim().toUpperCase();
            if (j === 'SD') {
                return score >= 60 ? 'Children Level 2' : 'Children Level 1';
            }
            if (score >= 76) return 'Conversation Level 1';
            if (score >= 51) return 'Intermediate Level 1';
            return 'Elementary Level 1';
        }

        const directSelect = document.getElementById('directSelectPendaftaran');
        const directScore = document.getElementById('directScoreInput');
        const directPreview = document.getElementById('directPreviewKelas');
        const directPrefBox = document.getElementById('directPreferredJadwalBox');
        const directPrefNote = document.getElementById('directPreferredJadwalNote');
        const directPrefText = document.getElementById('directPreferredJadwalText');

        function updateDirectPreview() {
            if (!directSelect || !directScore || !directPreview) return;
            const opt = directSelect.options[directSelect.selectedIndex];
            const jenjang = opt ? opt.getAttribute('data-jenjang') : '';
            directPreview.textContent = resolveAutoClassLabel(jenjang, directScore.value);
        }

        if (directSelect) {
            directSelect.addEventListener('change', function () {
                const opt = directSelect.options[directSelect.selectedIndex];
                const prefDesc = opt ? opt.getAttribute('data-jadwal-desc') : '';
                if (directPrefBox) {
                    directPrefBox.textContent = (prefDesc && prefDesc !== '-') ? prefDesc : 'Pilih siswa terlebih dahulu';
                }
                if (directPrefNote && directPrefText) {
                    if (prefDesc && prefDesc !== '-') {
                        directPrefText.textContent = prefDesc;
                        directPrefNote.classList.remove('d-none');
                    } else {
                        directPrefNote.classList.add('d-none');
                    }
                }
                updateDirectPreview();
            });
        }
        if (directScore) directScore.addEventListener('input', updateDirectPreview);

        document.querySelectorAll('.js-auto-placement-score').forEach(function (input) {
            input.addEventListener('input', function () {
                const targetSel = input.getAttribute('data-preview-target');
                const target = targetSel ? document.querySelector(targetSel) : null;
                if (!target) return;
                target.textContent = resolveAutoClassLabel(input.getAttribute('data-jenjang'), input.value);
            });
        });
    })();
</script>
@endpush
