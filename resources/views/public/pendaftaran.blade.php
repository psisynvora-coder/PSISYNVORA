@extends('layouts.public')

@section('title', 'Pendaftaran Calon Siswa Baru — International English Course')
@section('main_class', 'py-4 py-lg-5')

@push('styles')
<style>
    body {
        background-color: #F4F9F6;
    }

    /* Left Column: Info & Original Activity Photo */
    .reg-left-title {
        font-size: clamp(1.95rem, 3.2vw, 2.45rem);
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -0.025em;
        color: #132A1F;
        margin-bottom: 14px;
    }

    .reg-left-title span {
        color: #085A34;
    }

    .reg-left-desc {
        font-size: 0.94rem;
        line-height: 1.68;
        color: #3C4F46;
        margin-bottom: 24px;
        max-width: 440px;
    }

    .reg-photo-card {
        position: relative;
        padding-bottom: 12px;
    }

    .reg-photo-frame {
        border-radius: 18px;
        overflow: hidden;
        background-color: #E7F1EB;
        border: 1px solid #D9E7DF;
        box-shadow: 0 12px 28px rgba(10, 56, 33, 0.09);
    }

    .reg-photo-frame img {
        width: 100%;
        height: auto;
        object-fit: cover;
        display: block;
    }

    .reg-photo-accent {
        position: absolute;
        left: -10px;
        bottom: 0;
        width: 72px;
        height: 54px;
        pointer-events: none;
        z-index: 2;
    }

    /* Right Column: Single-Column Form Card */
    .wl-card {
        background-color: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(10, 56, 33, 0.06);
        padding: 30px 32px;
    }

    .wl-header {
        padding-bottom: 18px;
        margin-bottom: 22px;
        border-bottom: 1px solid #E7F0EB;
    }

    .wl-title {
        font-size: 1.45rem;
        font-weight: 800;
        color: #085A34;
        letter-spacing: -0.02em;
        margin-bottom: 4px;
    }

    .wl-subtitle {
        font-size: 0.89rem;
        color: #5C6B63;
        margin: 0;
    }

    .wl-field {
        margin-bottom: 18px;
    }

    .wl-label {
        display: block;
        font-size: 0.88rem;
        font-weight: 700;
        color: #162E24;
        margin-bottom: 7px;
    }

    .wl-sub-label {
        display: block;
        font-size: 0.82rem;
        font-weight: 600;
        color: #3D5247;
        margin-bottom: 7px;
    }

    .wl-helper {
        font-size: 0.78rem;
        color: #607067;
        margin-top: 6px;
        line-height: 1.45;
    }

    /* Input with leading icon */
    .wl-input-wrap {
        position: relative;
    }

    .wl-input-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #0A733E;
        font-size: 1rem;
        pointer-events: none;
        line-height: 1;
    }

    .wl-input,
    .wl-select {
        width: 100%;
        border: 1px solid #CBD9D1;
        border-radius: 10px;
        padding: 0.68rem 0.95rem 0.68rem 2.55rem;
        font-size: 0.91rem;
        color: #162E24;
        background-color: #FFFFFF;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .wl-input.no-icon {
        padding-left: 0.95rem;
    }

    .wl-input::placeholder {
        color: #8C9B93;
    }

    .wl-input:focus,
    .wl-select:focus {
        border-color: #097A4A;
        box-shadow: 0 0 0 3px rgba(9, 122, 74, 0.12);
        outline: none;
    }

    /* Strictly vertical radio option stack (no side-by-side form fields) */
    .wl-radio-stack {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .wl-radio-option {
        display: flex;
        align-items: center;
        gap: 11px;
        width: 100%;
        padding: 10px 14px;
        border: 1px solid #D5E2DA;
        border-radius: 10px;
        background-color: #FFFFFF;
        cursor: pointer;
        margin: 0;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .wl-radio-option:hover {
        border-color: #097A4A;
        background-color: #F7FBF8;
    }

    .wl-radio-option input[type="radio"] {
        width: 16px;
        height: 16px;
        accent-color: #085A34;
        flex-shrink: 0;
        margin: 0;
        cursor: pointer;
    }

    .wl-radio-option:has(input[type="radio"]:checked) {
        border-color: #085A34;
        background-color: #EDF7F1;
    }

    .wl-radio-text {
        font-size: 0.9rem;
        font-weight: 500;
        color: #162E24;
        line-height: 1.35;
    }

    /* Conditional field box */
    .wl-conditional {
        margin-top: 12px;
        padding: 14px 15px;
        background-color: #F7FBF8;
        border: 1px solid #D8E9DF;
        border-radius: 10px;
    }

    .wl-schedule-block {
        margin-top: 10px;
    }

    .wl-schedule-block + .wl-schedule-block {
        margin-top: 14px;
    }

    /* Catatan Box */
    .wl-note-box {
        background-color: #FFFBEB;
        border: 1px solid #F3E0A3;
        border-radius: 10px;
        padding: 15px 17px;
        margin-top: 20px;
        margin-bottom: 22px;
        display: flex;
        align-items: flex-start;
        gap: 11px;
    }

    .wl-note-icon {
        color: #B47B09;
        font-size: 1.15rem;
        line-height: 1.2;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .wl-note-title {
        font-size: 0.88rem;
        font-weight: 700;
        color: #6B4C07;
        margin-bottom: 6px;
    }

    .wl-note-list {
        margin: 0;
        padding-left: 17px;
        color: #463A1D;
        font-size: 0.83rem;
        line-height: 1.6;
    }

    .wl-note-list li + li {
        margin-top: 3px;
    }

    /* Submit Button */
    .wl-submit-btn {
        width: 100%;
        background-color: #085A34;
        color: #FFFFFF;
        border: 1px solid #085A34;
        border-radius: 10px;
        padding: 0.84rem 1.25rem;
        font-size: 0.95rem;
        font-weight: 700;
        letter-spacing: 0.01em;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        transition: background-color 0.18s ease, border-color 0.18s ease, transform 0.15s ease;
    }

    .wl-submit-btn:hover,
    .wl-submit-btn:focus {
        background-color: #064728;
        border-color: #064728;
        color: #FFFFFF;
        transform: translateY(-1px);
    }

    .wl-submit-btn:active {
        transform: translateY(0);
    }

    @media (max-width: 991.98px) {
        .reg-photo-accent {
            left: 6px;
        }
    }

    @media (max-width: 575.98px) {
        .wl-card {
            padding: 22px 18px;
        }

        .wl-title {
            font-size: 1.32rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container">
    <div class="row g-4 g-lg-5 align-items-start">
        <!-- BAGIAN KIRI: INFORMASI PENDAFTARAN & FOTO KEGIATAN IEC -->
        <div class="col-lg-5">
            <h1 class="reg-left-title">
                Pendaftaran<br>
                <span>Calon Siswa Baru</span>
            </h1>
            <p class="reg-left-desc">
                Lengkapi data diri sesuai dengan ketentuan. Penentuan kelas, level, dan jadwal dilakukan oleh Owner IEC.
            </p>

            <div class="reg-photo-card">
                <div class="reg-photo-frame">
                    <img
                        src="{{ asset('images/hero-1.jpg') }}"
                        alt="Kegiatan siswa International English Course (IEC) Parepare"
                    >
                </div>

                <!-- Subtle IEC book accent -->
                <svg class="reg-photo-accent" viewBox="0 0 84 62" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M8 38L44 26L76 35L40 48L8 38Z" fill="#D9A86C"/>
                    <path d="M8 38V46L40 57L76 43V35L40 48L8 38Z" fill="#B98345"/>
                    <path d="M40 48L74 36.5V42L40 54.5V48Z" fill="#FAF6EF"/>
                    <path d="M10 24L46 12L78 21L42 34L10 24Z" fill="#229954"/>
                    <path d="M10 24V32L42 43L78 29V21L42 34L10 24Z" fill="#0B6E3B"/>
                    <path d="M42 34L76 22.5V28L42 40.5V34Z" fill="#F2F8F4"/>
                </svg>
            </div>
        </div>

        <!-- BAGIAN KANAN: FORM PENDAFTARAN WAITING LIST -->
        <div class="col-lg-7">
            <div class="wl-card">
                <div class="wl-header">
                    <h2 class="wl-title">Form Pendaftaran Waiting List</h2>
                    <p class="wl-subtitle">Isi semua data yang diperlukan dengan benar.</p>
                </div>

                @include('partials.flash-alerts')

                <form action="{{ route('pendaftaran.submit') }}" method="POST" id="waitingListForm">
                    @csrf

                    <!-- BAGIAN 1: DATA DIRI CALON SISWA -->
                    <div class="iec-form-section">
                        <div class="iec-form-section-head">
                            <span class="iec-form-section-num">1</span>
                            <div>
                                <div class="fw-bold" style="font-size: 15px; color: #162E24;">Data Diri Calon Siswa</div>
                                <div class="text-iec-muted" style="font-size: 13px;">Lengkapi identitas dasar dan nomor WhatsApp aktif yang dapat dihubungi.</div>
                            </div>
                        </div>

                    <!-- A. Nama Lengkap -->
                    <div class="wl-field">
                        <label for="nama_lengkap" class="wl-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <div class="wl-input-wrap">
                            <i class="bi bi-person wl-input-icon" aria-hidden="true"></i>
                            <input
                                type="text"
                                id="nama_lengkap"
                                name="nama_lengkap"
                                class="form-control wl-input @error('nama_lengkap') is-invalid @enderror"
                                placeholder="Masukkan nama lengkap"
                                value="{{ old('nama_lengkap') }}"
                                required
                            >
                        </div>
                        <div class="wl-helper">Tuliskan nama lengkap sesuai identitas calon siswa.</div>
                        @error('nama_lengkap')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- B. Nomor WhatsApp -->
                    <div class="wl-field">
                        <label for="no_whatsapp" class="wl-label">Nomor WhatsApp <span class="text-danger">*</span></label>
                        <div class="wl-input-wrap">
                            <i class="bi bi-whatsapp wl-input-icon" aria-hidden="true"></i>
                            <input
                                type="tel"
                                id="no_whatsapp"
                                name="no_whatsapp"
                                class="form-control wl-input @error('no_whatsapp') is-invalid @enderror"
                                placeholder="08xxxxxxxxxx"
                                inputmode="numeric"
                                pattern="^08[0-9]{8,13}$"
                                title="Nomor WhatsApp harus diawali 08 dan berisi 10 sampai 15 digit angka"
                                value="{{ old('no_whatsapp') }}"
                                required
                            >
                        </div>
                        <div class="wl-helper">Gunakan format nomor Indonesia yang diawali angka 08 (contoh: 081234567890).</div>
                        @error('no_whatsapp')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- C. Jenjang Pendidikan -->
                    <div class="wl-field">
                        <label for="jenjang_pendidikan" class="wl-label">Jenjang Pendidikan <span class="text-danger">*</span></label>
                        <div class="wl-input-wrap">
                            <i class="bi bi-mortarboard wl-input-icon" aria-hidden="true"></i>
                            <select id="jenjang_pendidikan" name="jenjang_pendidikan" class="form-select wl-select @error('jenjang_pendidikan') is-invalid @enderror" required>
                                <option value="" disabled {{ old('jenjang_pendidikan') ? '' : 'selected' }}>Pilih jenjang pendidikan</option>
                                @foreach(['SD', 'SMP', 'SMA', 'SMK', 'Umum'] as $jenjang)
                                    <option value="{{ $jenjang }}" {{ old('jenjang_pendidikan') === $jenjang ? 'selected' : '' }}>{{ $jenjang }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="wl-helper">Pilih jenjang pendidikan calon siswa saat ini.</div>
                        @error('jenjang_pendidikan')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    </div>

                    <!-- BAGIAN 2: RIWAYAT KURSUS -->
                    <div class="iec-form-section">
                        <div class="iec-form-section-head">
                            <span class="iec-form-section-num">2</span>
                            <div>
                                <div class="fw-bold" style="font-size: 15px; color: #162E24;">Riwayat Kursus Bahasa Inggris</div>
                                <div class="text-iec-muted" style="font-size: 13px;">Informasi ini membantu Owner menentukan apakah perlu tes penempatan.</div>
                            </div>
                        </div>

                    <!-- D. Riwayat Kursus Bahasa Inggris -->
                    <div class="wl-field">
                        <label class="wl-label">Pernah mengikuti kursus bahasa Inggris sebelumnya? <span class="text-danger">*</span></label>
                        <div class="wl-radio-stack">
                            <label class="wl-radio-option" for="belum_pernah">
                                <input
                                    type="radio"
                                    name="riwayat_kursus"
                                    id="belum_pernah"
                                    value="Belum pernah"
                                    {{ old('riwayat_kursus') === 'Belum pernah' ? 'checked' : '' }}
                                    required
                                >
                                <span class="wl-radio-text">Belum pernah</span>
                            </label>

                            <label class="wl-radio-option" for="pernah">
                                <input
                                    type="radio"
                                    name="riwayat_kursus"
                                    id="pernah"
                                    value="Pernah"
                                    {{ old('riwayat_kursus') === 'Pernah' ? 'checked' : '' }}
                                    required
                                >
                                <span class="wl-radio-text">Pernah</span>
                            </label>
                        </div>

                        <div id="tempatKursusWrapper" class="wl-conditional d-none">
                            <label for="tempat_kursus_sebelumnya" class="wl-label mb-2">Nama tempat kursus sebelumnya <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="tempat_kursus_sebelumnya"
                                name="tempat_kursus_sebelumnya"
                                class="form-control wl-input no-icon @error('tempat_kursus_sebelumnya') is-invalid @enderror"
                                placeholder="Masukkan nama tempat kursus sebelumnya"
                                value="{{ old('tempat_kursus_sebelumnya') }}"
                            >
                            @error('tempat_kursus_sebelumnya')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        @error('riwayat_kursus')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    </div>

                    <!-- BAGIAN 3: PREFERENSI JADWAL -->
                    <div class="iec-form-section">
                        <div class="iec-form-section-head">
                            <span class="iec-form-section-num">3</span>
                            <div>
                                <div class="fw-bold" style="font-size: 15px; color: #162E24;">Preferensi Hari &amp; Waktu Belajar</div>
                                <div class="text-iec-muted" style="font-size: 13px;">Pilih hari dan jam yang biasanya bisa Anda ikuti sebagai bahan pertimbangan Owner.</div>
                            </div>
                        </div>

                    <!-- E. Pilihan Jadwal -->
                    <div class="wl-field">
                        <label class="wl-label mb-1">Hari dan waktu yang dapat diikuti <span class="text-danger">*</span></label>
                        <div class="wl-helper mt-0 mb-3">
                            Jadwal yang dipilih merupakan informasi ketersediaan atau preferensi Anda, bukan jadwal kelas final.
                        </div>

                        <div class="wl-schedule-block">
                            <span class="wl-sub-label">Pilihan hari</span>
                            <div class="wl-radio-stack">
                                <label class="wl-radio-option" for="hari_sen_rab_jum">
                                    <input
                                        type="radio"
                                        name="pilihan_hari"
                                        id="hari_sen_rab_jum"
                                        value="Senin / Rabu / Jumat"
                                        {{ old('pilihan_hari') === 'Senin / Rabu / Jumat' ? 'checked' : '' }}
                                        required
                                    >
                                    <span class="wl-radio-text">Senin / Rabu / Jumat</span>
                                </label>

                                <label class="wl-radio-option" for="hari_sel_kam_sab">
                                    <input
                                        type="radio"
                                        name="pilihan_hari"
                                        id="hari_sel_kam_sab"
                                        value="Selasa / Kamis / Sabtu"
                                        {{ old('pilihan_hari') === 'Selasa / Kamis / Sabtu' ? 'checked' : '' }}
                                        required
                                    >
                                    <span class="wl-radio-text">Selasa / Kamis / Sabtu</span>
                                </label>
                            </div>
                        </div>

                        <div class="wl-schedule-block">
                            <span class="wl-sub-label">Pilihan waktu</span>
                            <div class="wl-radio-stack">
                                <label class="wl-radio-option" for="waktu_1">
                                    <input
                                        type="radio"
                                        name="pilihan_waktu"
                                        id="waktu_1"
                                        value="15.00–16.30"
                                        {{ old('pilihan_waktu') === '15.00–16.30' ? 'checked' : '' }}
                                        required
                                    >
                                    <span class="wl-radio-text">15.00–16.30</span>
                                </label>

                                <label class="wl-radio-option" for="waktu_2">
                                    <input
                                        type="radio"
                                        name="pilihan_waktu"
                                        id="waktu_2"
                                        value="16.30–18.00"
                                        {{ old('pilihan_waktu') === '16.30–18.00' ? 'checked' : '' }}
                                        required
                                    >
                                    <span class="wl-radio-text">16.30–18.00</span>
                                </label>

                                <label class="wl-radio-option" for="waktu_3">
                                    <input
                                        type="radio"
                                        name="pilihan_waktu"
                                        id="waktu_3"
                                        value="19.00–20.30"
                                        {{ old('pilihan_waktu') === '19.00–20.30' ? 'checked' : '' }}
                                        required
                                    >
                                    <span class="wl-radio-text">19.00–20.30</span>
                                </label>
                            </div>
                        </div>

                        <input type="hidden" name="jadwal" id="jadwal_combined" value="{{ old('jadwal') }}">
                    </div>
                    </div>

                    <!-- Catatan -->
                    <div class="wl-note-box">
                        <i class="bi bi-info-circle wl-note-icon" aria-hidden="true"></i>
                        <div>
                            <div class="wl-note-title">Catatan:</div>
                            <ul class="wl-note-list">
                                <li>Pendaftaran ini merupakan waiting list (daftar antrean).</li>
                                <li>Jenis kelas dan level akan ditentukan oleh Owner IEC.</li>
                                <li>Siswa yang pernah mengikuti kursus bahasa Inggris sebelumnya wajib mengikuti tes penempatan langsung oleh Owner IEC.</li>
                                <li>Jadwal yang dipilih merupakan preferensi dan belum menjamin penempatan.</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Persetujuan Notifikasi WhatsApp (Opt-in aktif, tidak tercentang otomatis) -->
                    <div class="wl-field">
                        <label class="wl-radio-option" for="whatsapp_consent" style="align-items: flex-start;">
                            <input
                                type="checkbox"
                                name="whatsapp_consent"
                                id="whatsapp_consent"
                                value="1"
                                style="width: 17px; height: 17px; accent-color: #085A34; margin-top: 2px; flex-shrink: 0;"
                            >
                            <span class="wl-radio-text" style="font-size: 0.85rem; line-height: 1.5;">
                                Saya menyetujui menerima notifikasi WhatsApp resmi dari IEC terkait <strong>penempatan kelas</strong> dan <strong>konfirmasi keikutsertaan</strong>. Persetujuan ini dapat dicabut kapan saja melalui akun siswa.
                            </span>
                        </label>
                    </div>

                    <!-- Tombol Pendaftaran -->
                    <button type="submit" class="wl-submit-btn">
                        <i class="bi bi-send-fill" aria-hidden="true"></i>
                        <span>Daftar Sekarang</span>
                    </button>
                </form>

                <div class="mt-4">
                    @include('partials.whatsapp-help-button', [
                        'mode' => 'card',
                        'title' => 'Kesulitan Mengisi Formulir?',
                        'description' => 'Hubungi Admin IEC lewat WhatsApp, kami siap membantu proses pendaftaran Anda.',
                        'buttonLabel' => 'Bantuan via WhatsApp',
                        'message' => 'Halo Admin IEC, saya butuh bantuan untuk mengisi formulir pendaftaran kursus.',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const radioBelum = document.getElementById('belum_pernah');
        const radioPernah = document.getElementById('pernah');
        const tempatWrapper = document.getElementById('tempatKursusWrapper');
        const tempatInput = document.getElementById('tempat_kursus_sebelumnya');
        const waInput = document.getElementById('no_whatsapp');
        const hariInputs = document.querySelectorAll('input[name="pilihan_hari"]');
        const waktuInputs = document.querySelectorAll('input[name="pilihan_waktu"]');
        const jadwalCombined = document.getElementById('jadwal_combined');

        function toggleTempatKursus() {
            if (radioPernah.checked) {
                tempatWrapper.classList.remove('d-none');
                tempatInput.setAttribute('required', 'required');
            } else {
                tempatWrapper.classList.add('d-none');
                tempatInput.removeAttribute('required');
                tempatInput.value = '';
            }
        }

        function syncJadwal() {
            const selectedHari = document.querySelector('input[name="pilihan_hari"]:checked');
            const selectedWaktu = document.querySelector('input[name="pilihan_waktu"]:checked');
            if (selectedHari && selectedWaktu) {
                jadwalCombined.value = selectedHari.value + ' • ' + selectedWaktu.value;
            } else {
                jadwalCombined.value = '';
            }
        }

        waInput.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value && !this.value.startsWith('08')) {
                this.setCustomValidity('Nomor WhatsApp harus diawali dengan angka 08.');
            } else {
                this.setCustomValidity('');
            }
        });

        radioBelum.addEventListener('change', toggleTempatKursus);
        radioPernah.addEventListener('change', toggleTempatKursus);
        hariInputs.forEach(function (el) { el.addEventListener('change', syncJadwal); });
        waktuInputs.forEach(function (el) { el.addEventListener('change', syncJadwal); });

        toggleTempatKursus();
        syncJadwal();
    })();
</script>
@endpush
