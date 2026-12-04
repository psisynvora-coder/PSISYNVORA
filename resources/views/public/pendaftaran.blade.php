@extends('layouts.public')

@section('title', 'Pendaftaran Calon Siswa Baru — International English Course')
@section('main_class', 'py-3 py-lg-4')

@push('styles')
<style>
    .iec-topbar {
        display: none !important;
    }

    body {
        background: linear-gradient(180deg, #f5f9f6 0%, #eef5f0 100%);
    }

    .reg-shell {
        max-width: 680px;
        margin: 0 auto;
    }

    .reg-card {
        background: #ffffff;
        border: 1px solid #dce8e1;
        border-radius: 20px;
        box-shadow: 0 14px 36px rgba(10, 56, 33, 0.08);
        overflow: hidden;
    }

    .reg-card-accent {
        height: 5px;
        background: linear-gradient(90deg, #0f6b3a 0%, #198754 60%, #15294b 100%);
    }

    .reg-card-body {
        padding: clamp(1.35rem, 3.8vw, 2.25rem);
    }

    /* Stepper 1-2-3 */
    .reg-stepper {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.6rem;
        margin-bottom: 1.75rem;
    }

    .reg-step-pill {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.65rem 0.75rem;
        border-radius: 12px;
        border: 1px solid #e1ece5;
        background: #f8fbf9;
        color: #607067;
        font-size: 0.86rem;
        font-weight: 600;
        transition: all 0.15s ease;
    }

    .reg-step-num {
        width: 26px;
        height: 26px;
        border-radius: 999px;
        background: #e1ece5;
        color: #3f5549;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    .reg-step-pill.is-active {
        background: #edf8f1;
        border-color: #0f6b3a;
        color: #085a34;
    }

    .reg-step-pill.is-active .reg-step-num {
        background: #0f6b3a;
        color: #ffffff;
    }

    .reg-step-pill.is-done {
        background: #f3faf5;
        border-color: #b7dfc8;
        color: #0f6b3a;
    }

    .reg-step-pill.is-done .reg-step-num {
        background: #198754;
        color: #ffffff;
    }

    .reg-label {
        display: block;
        font-size: 0.94rem;
        font-weight: 700;
        color: #162e24;
        margin-bottom: 0.4rem;
    }

    .reg-input,
    .reg-select {
        min-height: 48px;
        font-size: 0.97rem;
        border-radius: 11px;
        border: 1px solid #cedbd3;
        padding: 0.6rem 0.9rem;
    }

    .reg-input:focus,
    .reg-select:focus {
        border-color: #0f6b3a;
        box-shadow: 0 0 0 3px rgba(15, 107, 58, 0.14);
    }

    .reg-helper {
        font-size: 0.84rem;
        color: #5c6e64;
        margin-top: 0.35rem;
    }

    /* Large Radio Cards (Step 2) */
    .reg-radio-card {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        padding: 1rem 1.1rem;
        border-radius: 14px;
        border: 2px solid #dce8e1;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .reg-radio-card:hover {
        border-color: #7cc49b;
        background: #fafdfb;
    }

    .reg-radio-card input[type="radio"] {
        width: 22px;
        height: 22px;
        accent-color: #0f6b3a;
        margin-top: 2px;
        flex-shrink: 0;
        cursor: pointer;
    }

    .reg-radio-card:has(input:checked) {
        border-color: #0f6b3a;
        background: #f1faf4;
        box-shadow: 0 4px 14px rgba(15, 107, 58, 0.10);
    }

    /* Clickable Schedule Cards (Step 3) */
    .reg-choice-grid {
        display: grid;
        gap: 0.75rem;
    }

    .reg-choice-grid.cols-2 {
        grid-template-columns: repeat(2, 1fr);
    }

    .reg-choice-grid.cols-3 {
        grid-template-columns: repeat(3, 1fr);
    }

    .reg-choice-card {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 0.95rem 0.75rem;
        border-radius: 13px;
        border: 2px solid #dce8e1;
        background: #ffffff;
        cursor: pointer;
        font-weight: 700;
        font-size: 0.93rem;
        color: #162e24;
        transition: all 0.15s ease;
        min-height: 62px;
    }

    .reg-choice-card input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .reg-choice-card:hover {
        border-color: #7cc49b;
        background: #fafdfb;
    }

    .reg-choice-card:has(input:checked) {
        border-color: #0f6b3a;
        background: #edf8f1;
        color: #085a34;
        box-shadow: 0 4px 12px rgba(15, 107, 58, 0.12);
    }

    .reg-note-compact {
        background: #fffbeb;
        border: 1px solid #f3dfa2;
        border-radius: 12px;
        padding: 0.85rem 1rem;
        font-size: 0.88rem;
        color: #6b4e09;
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        line-height: 1.5;
    }

    .reg-bottom-info-bar {
        margin-top: 1.25rem;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.8);
        border: 1px solid #e1ece5;
        font-size: 0.82rem;
        color: #4b5d53;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.45rem 1.1rem;
        text-align: center;
    }

    .reg-bottom-info-bar a {
        color: #0f6b3a;
        font-weight: 600;
        text-decoration: none;
    }

    @media (max-width: 575.98px) {
        .reg-step-pill {
            flex-direction: column;
            text-align: center;
            gap: 0.3rem;
            padding: 0.55rem 0.4rem;
            font-size: 0.78rem;
        }

        .reg-choice-grid.cols-2,
        .reg-choice-grid.cols-3 {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@php
    $initialStep = 1;
    if ($errors->hasAny(['riwayat_kursus', 'tempat_kursus_sebelumnya'])) {
        $initialStep = 2;
    } elseif ($errors->hasAny(['pilihan_hari', 'pilihan_waktu'])) {
        $initialStep = 3;
    }
@endphp

@section('content')
<div class="container">
    <div class="reg-shell">
        <div class="reg-card">
            <div class="reg-card-accent" aria-hidden="true"></div>
            <div class="reg-card-body">
                <div class="text-center mb-4">
                    <h1 class="fw-bold mb-1" style="font-size: clamp(1.35rem, 3vw, 1.65rem); color: #085a34;">
                        Pendaftaran Calon Siswa Baru
                    </h1>
                    <p class="text-iec-muted mb-0" style="font-size: 0.92rem;">
                        Lengkapi 3 langkah singkat di bawah ini untuk mendaftar di IEC.
                    </p>
                </div>

                <!-- Stepper 1 - 2 - 3 -->
                <div class="reg-stepper" role="list" aria-label="Tahapan pendaftaran">
                    <div class="reg-step-pill is-active" data-step-indicator="1" role="listitem">
                        <span class="reg-step-num">1</span>
                        <span>Data Diri</span>
                    </div>
                    <div class="reg-step-pill" data-step-indicator="2" role="listitem">
                        <span class="reg-step-num">2</span>
                        <span>Riwayat Kursus</span>
                    </div>
                    <div class="reg-step-pill" data-step-indicator="3" role="listitem">
                        <span class="reg-step-num">3</span>
                        <span>Jadwal</span>
                    </div>
                </div>

                @include('partials.flash-alerts')

                <div id="stepValidationAlert" class="alert alert-danger d-none mb-3" style="border-radius: 12px; font-size: 0.9rem;"></div>

                <form id="iecRegistrationForm" action="{{ route('pendaftaran.submit') }}" method="POST" novalidate>
                    @csrf

                    <!-- LANGKAH 1: DATA DIRI -->
                    <div class="reg-step-pane" data-step-pane="1">
                        <div class="mb-3">
                            <label for="nama_lengkap" class="reg-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="nama_lengkap"
                                name="nama_lengkap"
                                class="form-control reg-input @error('nama_lengkap') is-invalid @enderror"
                                placeholder="Masukkan nama lengkap calon siswa"
                                value="{{ old('nama_lengkap', isset($loggedInSiswa) && $loggedInSiswa ? $loggedInSiswa->nama : (Auth::check() ? Auth::user()->name : '')) }}"
                                required
                            >
                            <div class="reg-helper">Sesuai nama resmi calon siswa.</div>
                            @error('nama_lengkap')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="no_whatsapp" class="reg-label">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input
                                type="tel"
                                id="no_whatsapp"
                                name="no_whatsapp"
                                class="form-control reg-input @error('no_whatsapp') is-invalid @enderror"
                                placeholder="Contoh: 081234567890"
                                value="{{ old('no_whatsapp', isset($loggedInSiswa) && $loggedInSiswa ? $loggedInSiswa->no_whatsapp : (Auth::check() ? Auth::user()->no_whatsapp : '')) }}"
                                inputmode="numeric"
                                required
                            >
                            <div class="reg-helper">Nomor aktif diawali 08 (10–15 digit angka).</div>
                            @error('no_whatsapp')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="reg-label">Alamat Email Aktif <span class="text-danger">*</span></label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control reg-input @error('email') is-invalid @enderror"
                                placeholder="contoh@email.com"
                                value="{{ old('email', Auth::check() ? Auth::user()->email : '') }}"
                                required
                                autocomplete="email"
                            >
                            <div class="reg-helper">Dipakai untuk akun siswa dan pemulihan kata sandi jika lupa.</div>
                            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="jenjang_pendidikan" class="reg-label">Jenjang Pendidikan <span class="text-danger">*</span></label>
                            <select id="jenjang_pendidikan" name="jenjang_pendidikan" class="form-select reg-select @error('jenjang_pendidikan') is-invalid @enderror" required>
                                <option value="" disabled {{ old('jenjang_pendidikan') ? '' : 'selected' }}>Pilih jenjang pendidikan</option>
                                @foreach(['SD', 'SMP', 'SMA', 'SMK', 'Umum'] as $jenjang)
                                    <option value="{{ $jenjang }}" {{ old('jenjang_pendidikan') === $jenjang ? 'selected' : '' }}>{{ $jenjang }}</option>
                                @endforeach
                            </select>
                            <div class="reg-helper">Membantu penentuan kategori kelas awal yang sesuai.</div>
                            @error('jenjang_pendidikan')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="button" class="btn btn-iec px-4 py-2 fw-bold js-next-step" data-next="2" style="min-height: 46px; border-radius: 10px;">
                                Lanjut ke Riwayat Kursus <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- LANGKAH 2: RIWAYAT KURSUS -->
                    <div class="reg-step-pane d-none" data-step-pane="2">
                        <div class="mb-3">
                            <label class="reg-label mb-2">Pernah mengikuti kursus bahasa Inggris sebelumnya? <span class="text-danger">*</span></label>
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
                                        <div class="fw-bold" style="font-size: 1rem; color: #162e24;">Belum pernah</div>
                                        <div class="text-iec-muted" style="font-size: 0.86rem;">
                                            Kelas awal langsung ditentukan otomatis sesuai jenjang pendidikan (tanpa tes penempatan).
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
                                        <div class="fw-bold" style="font-size: 1rem; color: #162e24;">Pernah mengikuti kursus</div>
                                        <div class="text-iec-muted" style="font-size: 0.86rem;">
                                            Akan mengikuti tes penempatan oleh Owner IEC agar kelas &amp; level sesuai kemampuan.
                                        </div>
                                    </div>
                                </label>
                            </div>
                            @error('riwayat_kursus')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
                        </div>

                        <div id="autoLevelPreviewStep2" class="d-none mb-3 p-3 rounded-3 border" style="background: #edf8f1; border-color: #b7dfc8 !important;">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-mortarboard-fill text-iec fs-5 mt-1" aria-hidden="true"></i>
                                <div>
                                    <div class="fw-bold" style="color: #085a34; font-size: 0.92rem;">
                                        Kelas &amp; Level Ditentukan Otomatis: <span id="autoLevelTextStep2">Elementary Level 1</span>
                                    </div>
                                    <div style="font-size: 0.83rem; color: #2f4d3d;">
                                        Karena Anda belum pernah mengikuti kursus bahasa Inggris, sistem otomatis menempatkan Anda pada Level 1 sesuai jenjang pendidikan (tanpa tes penempatan). Anda cukup memilih jadwal pada langkah berikutnya.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="priorCoursePreviewStep2" class="d-none mb-3 p-3 rounded-3 border" style="background: #fffbeb; border-color: #f3dfa2 !important;">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-clipboard2-check-fill text-warning fs-5 mt-1" aria-hidden="true"></i>
                                <div>
                                    <div class="fw-bold" style="color: #6b4e09; font-size: 0.92rem;">
                                        Alur Siswa Pernah Kursus — Tes Penempatan Offline
                                    </div>
                                    <div style="font-size: 0.83rem; color: #6b4e09;">
                                        Anda tidak otomatis ditempatkan di Level 1. Setelah mendaftar, Anda akan mengikuti tes penempatan secara offline dan Owner IEC akan menentukan kategori kelas serta level yang paling sesuai.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="tempatKursusWrapper" class="mb-4 d-none">
                            <label for="tempat_kursus_sebelumnya" class="reg-label">Nama Tempat Kursus Sebelumnya <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="tempat_kursus_sebelumnya"
                                name="tempat_kursus_sebelumnya"
                                class="form-control reg-input @error('tempat_kursus_sebelumnya') is-invalid @enderror"
                                placeholder="Tuliskan nama lembaga kursus sebelumnya"
                                value="{{ old('tempat_kursus_sebelumnya') }}"
                            >
                            @error('tempat_kursus_sebelumnya')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex justify-content-between gap-2 pt-2">
                            <button type="button" class="btn btn-iec-outline px-4 py-2 fw-semibold js-prev-step" data-prev="1" style="min-height: 46px; border-radius: 10px;">
                                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali
                            </button>
                            <button type="button" class="btn btn-iec px-4 py-2 fw-bold js-next-step" data-next="3" style="min-height: 46px; border-radius: 10px;">
                                Lanjut ke Jadwal <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- LANGKAH 3: JADWAL & KONFIRMASI -->
                    <div class="reg-step-pane d-none" data-step-pane="3">
                        <div id="autoLevelPreviewStep3" class="d-none mb-3 p-3 rounded-3 border" style="background: #edf8f1; border-color: #b7dfc8 !important;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <div style="font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #0f6b3a;">Kelas yang Ditentukan Otomatis</div>
                                    <div class="fw-bold" style="color: #085a34; font-size: 1rem;" id="autoLevelTextStep3">Elementary Level 1</div>
                                </div>
                                <span class="badge bg-success-subtle text-success fw-semibold">Otomatis Sistem (Level 1)</span>
                            </div>
                            <div id="scheduleSlotStatusHint" class="mt-2" style="font-size: 0.82rem; color: #2f4d3d;">
                                Pilih hari dan jam belajar di bawah ini. Sistem akan langsung memeriksa ketersediaan kuota (maks. 13 siswa) dan status kelas.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="reg-label mb-2">Pilih Hari Belajar <span class="text-danger">*</span></label>
                            <div class="reg-choice-grid cols-2">
                                <label class="reg-choice-card" for="hari_sen_rab_jum">
                                    <input type="radio" name="pilihan_hari" id="hari_sen_rab_jum" value="Senin / Rabu / Jumat" {{ old('pilihan_hari') === 'Senin / Rabu / Jumat' ? 'checked' : '' }} required>
                                    <span>Senin / Rabu / Jumat</span>
                                </label>
                                <label class="reg-choice-card" for="hari_sel_kam_sab">
                                    <input type="radio" name="pilihan_hari" id="hari_sel_kam_sab" value="Selasa / Kamis / Sabtu" {{ old('pilihan_hari') === 'Selasa / Kamis / Sabtu' ? 'checked' : '' }} required>
                                    <span>Selasa / Kamis / Sabtu</span>
                                </label>
                            </div>
                            @error('pilihan_hari')<div class="invalid-feedback d-block mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="reg-label mb-2">Pilih Jam Belajar (WITA) <span class="text-danger">*</span></label>
                            <div class="reg-choice-grid cols-3">
                                <label class="reg-choice-card" for="waktu_1">
                                    <input type="radio" name="pilihan_waktu" id="waktu_1" value="15.00–16.30" {{ old('pilihan_waktu') === '15.00–16.30' ? 'checked' : '' }} required>
                                    <span>15.00 – 16.30</span>
                                </label>
                                <label class="reg-choice-card" for="waktu_2">
                                    <input type="radio" name="pilihan_waktu" id="waktu_2" value="16.30–18.00" {{ old('pilihan_waktu') === '16.30–18.00' ? 'checked' : '' }} required>
                                    <span>16.30 – 18.00</span>
                                </label>
                                <label class="reg-choice-card" for="waktu_3">
                                    <input type="radio" name="pilihan_waktu" id="waktu_3" value="19.00–20.30" {{ old('pilihan_waktu') === '19.00–20.30' ? 'checked' : '' }} required>
                                    <span>19.00 – 20.30</span>
                                </label>
                            </div>
                            @error('pilihan_waktu')<div class="invalid-feedback d-block mt-1">{{ $message }}</div>@enderror
                        </div>

                        <input type="hidden" name="jadwal" id="jadwal_combined" value="{{ old('jadwal') }}">

                        <!-- Catatan Padat 1 Kalimat -->
                        <div class="reg-note-compact mb-3">
                            <i class="bi bi-info-circle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                            <span>Jadwal di atas merupakan preferensi awal Anda; penempatan kelas dan ketersediaan kuota (maks. 13 siswa) diproses sesuai aturan IEC.</span>
                        </div>

                        <!-- Persetujuan WhatsApp -->
                        <div class="mb-4">
                            <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-white" for="whatsapp_consent" style="cursor: pointer;">
                                <input
                                    type="checkbox"
                                    name="whatsapp_consent"
                                    id="whatsapp_consent"
                                    value="1"
                                    {{ old('whatsapp_consent') ? 'checked' : '' }}
                                    style="width: 19px; height: 19px; accent-color: #0f6b3a; margin-top: 2px; flex-shrink: 0;"
                                >
                                <span style="font-size: 0.88rem; color: #2a3e33; line-height: 1.5;">
                                    Saya menyetujui menerima notifikasi WhatsApp resmi dari IEC terkait <strong>penempatan kelas</strong> dan <strong>konfirmasi keikutsertaan</strong>.
                                </span>
                            </label>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                            <button type="button" class="btn btn-iec-outline px-4 py-2 fw-semibold js-prev-step" data-prev="2" style="min-height: 46px; border-radius: 10px;">
                                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali
                            </button>
                            <button type="submit" class="btn btn-iec px-4 py-2 fw-bold flex-grow-1 flex-sm-grow-0" style="min-height: 46px; border-radius: 10px; font-size: 0.98rem;">
                                <i class="bi bi-send-fill me-1" aria-hidden="true"></i>Daftar Sekarang
                            </button>
                        </div>

                        <div class="pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="text-iec-muted" style="font-size: 0.85rem;">Butuh bantuan mengisi formulir?</span>
                            <a
                                href="https://wa.me/6282293259049?text={{ urlencode('Halo Admin IEC, saya butuh bantuan untuk mengisi formulir pendaftaran kursus.') }}"
                                target="_blank"
                                rel="noopener"
                                class="btn btn-sm btn-iec-outline d-inline-flex align-items-center gap-1"
                                style="border-radius: 9px;"
                            >
                                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                <span>Bantuan Admin (WhatsApp)</span>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="reg-bottom-info-bar">
            <span><i class="bi bi-geo-alt-fill text-iec me-1" aria-hidden="true"></i>Jln. H. Agussalim No. 150, Parepare</span>
            <span><i class="bi bi-clock text-iec me-1" aria-hidden="true"></i>14.30–20.30 WITA</span>
            <a href="https://wa.me/6282293259049" target="_blank" rel="noopener">
                <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>+62 822-9325-9049
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        let currentStep = {{ $initialStep }};
        const panes = document.querySelectorAll('[data-step-pane]');
        const indicators = document.querySelectorAll('[data-step-indicator]');
        const alertBox = document.getElementById('stepValidationAlert');
        const radioPernah = document.getElementById('pernah');
        const radioBelum = document.getElementById('belum_pernah');
        const tempatWrapper = document.getElementById('tempatKursusWrapper');
        const tempatInput = document.getElementById('tempat_kursus_sebelumnya');
        const waInput = document.getElementById('no_whatsapp');
        const jadwalCombined = document.getElementById('jadwal_combined');
        const form = document.getElementById('iecRegistrationForm');
        const jenjangSelect = document.getElementById('jenjang_pendidikan');
        const autoPreview2 = document.getElementById('autoLevelPreviewStep2');
        const autoPreview3 = document.getElementById('autoLevelPreviewStep3');
        const priorPreview2 = document.getElementById('priorCoursePreviewStep2');
        const autoText2 = document.getElementById('autoLevelTextStep2');
        const autoText3 = document.getElementById('autoLevelTextStep3');
        const slotHint = document.getElementById('scheduleSlotStatusHint');
        const scheduleAvailability = @json($scheduleAvailability ?? ['Children' => [], 'Elementary' => []]);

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
                    const slotMap = scheduleAvailability[info.jenis] || {};
                    const slot = slotMap[key];
                    if (slot && slot.accepting) {
                        slotHint.innerHTML = 'Status jadwal pilihan untuk <strong>' + info.label + '</strong>: <span class="badge bg-success-subtle text-success">Tersedia</span> — memenuhi ketentuan untuk dilanjutkan ke konfirmasi Owner.';
                    } else {
                        const statusText = slot && slot.status ? slot.status : 'Belum Dibuka';
                        slotHint.innerHTML = 'Status jadwal pilihan untuk <strong>' + info.label + '</strong>: <span class="badge bg-warning-subtle text-warning-emphasis">' + statusText + '</span> — setelah mendaftar, Anda dapat memilih Opsi A (jadwal lain), Opsi B (tunggu kelas dibuka tanpa DP), atau Opsi C (batalkan).';
                    }
                } else {
                    slotHint.textContent = 'Pilih hari dan jam belajar di bawah ini. Sistem akan langsung memeriksa ketersediaan kuota (maks. 13 siswa) dan status kelas.';
                }
            }
        }

        function showAlert(msg) {
            if (!alertBox) return;
            alertBox.textContent = msg;
            alertBox.classList.remove('d-none');
        }

        function hideAlert() {
            if (!alertBox) return;
            alertBox.classList.add('d-none');
        }

        function goToStep(step) {
            currentStep = step;
            hideAlert();
            panes.forEach(function (pane) {
                const s = Number(pane.getAttribute('data-step-pane'));
                pane.classList.toggle('d-none', s !== step);
            });
            indicators.forEach(function (ind) {
                const s = Number(ind.getAttribute('data-step-indicator'));
                ind.classList.toggle('is-active', s === step);
                ind.classList.toggle('is-done', s < step);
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
            }
        }

        function syncJadwal() {
            const h = document.querySelector('input[name="pilihan_hari"]:checked');
            const w = document.querySelector('input[name="pilihan_waktu"]:checked');
            jadwalCombined.value = (h && w) ? (h.value + ' • ' + w.value) : '';
        }

        function validateStep(step) {
            if (step === 1) {
                const nama = document.getElementById('nama_lengkap').value.trim();
                const wa = waInput.value.trim();
                const email = document.getElementById('email').value.trim();
                const jenjang = document.getElementById('jenjang_pendidikan').value;

                if (!nama) { showAlert('Nama lengkap wajib diisi.'); return false; }
                if (!/^08[0-9]{8,13}$/.test(wa)) { showAlert('Nomor WhatsApp harus diawali 08 dan berisi 10–15 digit angka.'); return false; }
                if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showAlert('Alamat email aktif wajib diisi dengan format yang valid.'); return false; }
                if (!jenjang) { showAlert('Silakan pilih jenjang pendidikan Anda.'); return false; }
                return true;
            }
            if (step === 2) {
                const riwayat = document.querySelector('input[name="riwayat_kursus"]:checked');
                if (!riwayat) { showAlert('Silakan pilih riwayat kursus bahasa Inggris Anda.'); return false; }
                if (riwayat.value === 'Pernah' && !tempatInput.value.trim()) {
                    showAlert('Nama tempat kursus sebelumnya wajib diisi.');
                    return false;
                }
                return true;
            }
            if (step === 3) {
                const h = document.querySelector('input[name="pilihan_hari"]:checked');
                const w = document.querySelector('input[name="pilihan_waktu"]:checked');
                if (!h) { showAlert('Silakan pilih hari belajar terlebih dahulu.'); return false; }
                if (!w) { showAlert('Silakan pilih jam belajar terlebih dahulu.'); return false; }
                syncJadwal();
                return true;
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

        if (radioPernah) radioPernah.addEventListener('change', function () { toggleTempatKursus(); updateAutoClassPreview(); });
        if (radioBelum) radioBelum.addEventListener('change', function () { toggleTempatKursus(); updateAutoClassPreview(); });
        if (jenjangSelect) jenjangSelect.addEventListener('change', updateAutoClassPreview);
        document.querySelectorAll('input[name="pilihan_hari"], input[name="pilihan_waktu"]').forEach(function (el) {
            el.addEventListener('change', function () { syncJadwal(); updateAutoClassPreview(); });
        });

        if (waInput) {
            waInput.addEventListener('input', function () {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                if (!validateStep(1)) { e.preventDefault(); goToStep(1); validateStep(1); return; }
                if (!validateStep(2)) { e.preventDefault(); goToStep(2); validateStep(2); return; }
                if (!validateStep(3)) { e.preventDefault(); return; }
            });
        }

        toggleTempatKursus();
        syncJadwal();
        updateAutoClassPreview();
        goToStep(currentStep);
    })();
</script>
@endpush
