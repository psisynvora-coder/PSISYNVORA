@extends('layouts.dashboard')

@section('title', 'Pembayaran Biaya Kursus — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .pay-page-head {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 22px;
    }

    .pay-page-title {
        font-size: 1.55rem;
        font-weight: 800;
        color: #132A1F;
        letter-spacing: -0.02em;
        margin: 0 0 4px 0;
    }

    .pay-page-sub {
        font-size: 0.9rem;
        color: #5C6B63;
        margin: 0;
    }

    .pay-card {
        background: #FFFFFF;
        border: 1px solid #E5ECE8;
        border-radius: 16px;
        padding: 22px 24px;
        box-shadow: 0 4px 16px rgba(16, 42, 30, 0.04);
    }

    .pay-step-kicker {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #087F50;
        margin-bottom: 10px;
    }

    .pay-nominal-row {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
    }

    .pay-nominal-amount {
        font-size: clamp(1.75rem, 3vw, 2.15rem);
        font-weight: 800;
        color: #132A1F;
        letter-spacing: -0.025em;
        line-height: 1.15;
    }

    .pay-nominal-meta {
        font-size: 0.85rem;
        color: #5C6B63;
        margin-top: 6px;
    }

    .pay-copy-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.84rem;
        font-weight: 700;
        padding: 0.52rem 1rem;
        border-radius: 10px;
        white-space: nowrap;
    }

    .pay-method-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .pay-method-card {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        border: 1.5px solid #D9E5DF;
        border-radius: 12px;
        padding: 14px 16px;
        cursor: pointer;
        background-color: #FFFFFF;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        margin: 0;
    }

    .pay-method-card:hover {
        border-color: #087F50;
        background-color: #F7FBF9;
    }

    .pay-method-card:has(input[type="radio"]:checked),
    .pay-method-card.is-selected {
        border-color: #087F50;
        background-color: #EDF8F2;
        box-shadow: 0 0 0 3px rgba(8, 127, 80, 0.1);
    }

    .pay-method-card input[type="radio"] {
        width: 17px;
        height: 17px;
        accent-color: #087F50;
        margin-top: 3px;
        flex-shrink: 0;
    }

    .pay-method-title {
        font-size: 0.94rem;
        font-weight: 700;
        color: #132A1F;
        line-height: 1.25;
    }

    .pay-method-sub {
        font-size: 0.8rem;
        color: #5C6B63;
        margin-top: 2px;
    }

    .pay-upload-zone {
        border: 1.5px dashed #BDD3C7;
        border-radius: 12px;
        background: #FAFDFB;
        padding: 18px 16px;
        text-align: center;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .pay-upload-zone:hover {
        border-color: #087F50;
        background: #F2FAF6;
    }

    .pay-upload-label {
        display: block;
        cursor: pointer;
        margin-bottom: 10px;
    }

    .pay-upload-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #E6F4EC;
        color: #087F50;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        margin-bottom: 8px;
    }

    .pay-preview-box {
        border: 1.5px dashed #A7CEB8;
        border-radius: 12px;
        padding: 14px;
        background-color: #FAFDFB;
        text-align: center;
    }

    .pay-preview-box img {
        max-width: 100%;
        max-height: 260px;
        border-radius: 8px;
        object-fit: contain;
        border: 1px solid #E2ECE6;
        background-color: #FFFFFF;
    }

    .pay-qris-frame {
        background: #FAFDFB;
        border: 1px solid #DCE8E1;
        border-radius: 14px;
        padding: 20px 16px;
        text-align: center;
        margin-bottom: 18px;
    }

    .pay-qris-frame img {
        width: 100%;
        max-width: 260px;
        max-height: 280px;
        height: auto;
        object-fit: contain;
        display: block;
        margin: 0 auto;
        border-radius: 8px;
        background: #FFFFFF;
    }

    .pay-guide-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 11px;
    }

    .pay-guide-list li {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.86rem;
        line-height: 1.55;
        color: #2D3E35;
    }

    .pay-guide-num {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #E6F4EC;
        color: #087F50;
        font-size: 0.76rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }

    @media (max-width: 575.98px) {
        .pay-method-grid {
            grid-template-columns: 1fr;
        }
        .pay-card {
            padding: 18px 16px;
        }
    }
</style>
@endpush

@section('content')
    <!-- Judul Halaman -->
    <div class="pay-page-head">
        <div>
            <h1 class="pay-page-title">Pembayaran Biaya Kursus</h1>
            <p class="pay-page-sub">Ikuti 3 langkah berikut agar pembayaran Anda dapat diperiksa.</p>
        </div>
        @include('partials.status-badge', ['status' => $statusTagihan ?? $statusPembayaran])
    </div>

    @include('partials.flash-alerts')

    <!-- Kotak Peringatan Catatan Admin jika Status Perlu Perbaikan -->
    @if($statusPembayaran === 'Perlu Perbaikan')
        <div class="iec-revision-alert mb-4" role="alert">
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-exclamation-octagon-fill fs-4 flex-shrink-0" style="color: #B42318;" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="fw-bold" style="font-size: 0.98rem;">Bukti Pembayaran Perlu Diperbaiki</span>
                        @include('partials.status-badge', ['status' => 'Perlu Perbaikan', 'tone' => 'red', 'size' => 'sm'])
                    </div>
                    <div class="small mb-2" style="color: #7A271A;">
                        Admin IEC memberikan catatan berikut untuk bukti pembayaran Anda:
                    </div>
                    <div class="p-3 rounded-3 bg-white border" style="border-color: #F6C0BA !important; color: #162E24; font-size: 0.9rem; font-weight: 600;">
                        {{ $catatanPembayaran ?: 'Silakan unggah ulang foto bukti pembayaran yang jelas, tidak terpotong, dan sesuai nominal DP.' }}
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if(!$pendaftaran || !$hasOwnerPlacement)
        <!-- Owner belum menentukan penempatan -->
        <div class="pay-card mb-4">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h2 class="fw-bold mb-0" style="font-size: 1.12rem; color: #8A5300;">Pembayaran DP Belum Tersedia</h2>
                @include('partials.status-badge', ['status' => 'Menunggu Keputusan Owner', 'tone' => 'yellow', 'size' => 'sm'])
            </div>
            <p class="text-iec-secondary mb-0" style="font-size: 0.9rem; line-height: 1.65;">
                Pilihan kelas dan jadwal saat pendaftaran hanya merupakan preferensi awal (belum pasti). Pembayaran DP akan aktif setelah Owner IEC mengirimkan penawaran kelas dan Anda menyetujuinya.
            </p>
        </div>
    @elseif(!empty($offerBlocksPayment))
        <!-- Penawaran belum disetujui / ditolak / dibatalkan / ditutup -->
        <div class="pay-card mb-4">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h2 class="fw-bold mb-0" style="font-size: 1.12rem; color: #8A5300;">Pembayaran DP Belum Dapat Dilakukan</h2>
                @include('partials.status-badge', ['status' => $latestOffer ? $latestOffer->status_penawaran : 'Menunggu Persetujuan Siswa', 'tone' => 'yellow', 'size' => 'sm'])
            </div>
            <p class="text-iec-secondary mb-3" style="font-size: 0.9rem; line-height: 1.65;">
                Anda wajib menyetujui penawaran kelas dan jadwal yang masih berlaku dari Owner IEC terlebih dahulu sebelum dapat memilih metode pembayaran maupun mengunggah bukti DP.
            </p>
            <a href="{{ route('siswa.penawaran-jadwal') }}" class="btn btn-iec px-4">
                <i class="bi bi-calendar2-check me-1" aria-hidden="true"></i>Tinjau &amp; Setujui Penawaran Jadwal
            </a>
        </div>
    @else
        @php
            $selectedMethod = old('metode_pembayaran', in_array($metodePembayaran, ['QRIS', 'Tunai'], true) ? $metodePembayaran : ($qrisAvailable ? 'QRIS' : 'Tunai'));
            $selectedJenis = old('jenis_pembayaran', !empty($canUploadPelunasan) ? 'Pelunasan' : 'DP');
            $activeNominal = $selectedJenis === 'Lunas'
                ? ($totalBiaya ?? $nominalDp ?? 0)
                : ($selectedJenis === 'Pelunasan' ? ($sisaTagihan ?? 0) : ($nominalDp ?? 0));
            $activeNominalFormatted = $activeNominal > 0 ? 'Rp ' . number_format($activeNominal, 0, ',', '.') : $nominalDpFormatted;
            $kelasInfoLine = trim($jenisKelas . ($levelKelas !== 'Belum ditentukan' ? ' ' . $levelKelas : ''))
                . ($jadwalPembelajaran !== 'Belum ditentukan' ? ' • ' . $jadwalPembelajaran : '');
            $showUploadForm = !empty($canUploadPayment) || !empty($canUploadPelunasan);
        @endphp

        <!-- Layout Konten Dua Kolom -->
        <div class="row g-4 align-items-start">
            <!-- KOLOM KIRI: Langkah 1, 2, 3 (atau Status Bukti Terkirim) -->
            <div class="col-lg-7">
                @if($showUploadForm)
                    <form action="{{ route('siswa.pembayaran.submit') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                        @csrf

                        <!-- LANGKAH 1 – JENIS & NOMINAL PEMBAYARAN -->
                        <div class="pay-card">
                            <div class="pay-step-kicker">
                                {{ !empty($canUploadPelunasan) ? 'Langkah 1 – Pelunasan Sisa Tagihan' : 'Langkah 1 – Pilih Jenis & Nominal Pembayaran' }}
                            </div>

                            @if(!empty($canUploadPelunasan))
                                <input type="hidden" name="jenis_pembayaran" value="Pelunasan">
                                <div class="d-flex flex-wrap gap-3 mb-3 p-2 rounded-3" style="background: #F4FAF6; font-size: 0.82rem;">
                                    <span>Total Biaya: <strong>{{ $totalBiayaFormatted }}</strong></span>
                                    <span>DP Terverifikasi: <strong class="text-iec">{{ $totalTerverifikasiFormatted }}</strong></span>
                                    <span>Sisa Tagihan: <strong class="text-danger">{{ $sisaTagihanFormatted }}</strong></span>
                                </div>
                            @else
                                <div class="pay-method-grid mb-3">
                                    <label class="pay-method-card {{ $selectedJenis === 'DP' ? 'is-selected' : '' }}" for="jenis_dp" id="cardJenisDp">
                                        <input type="radio" name="jenis_pembayaran" id="jenis_dp" value="DP"
                                            data-nominal="{{ $nominalDp ?? 0 }}"
                                            data-formatted="{{ $nominalDpFormatted }}"
                                            {{ $selectedJenis === 'DP' ? 'checked' : '' }} required>
                                        <div>
                                            <div class="pay-method-title">Bayar DP</div>
                                            <div class="pay-method-sub">{{ $nominalDpFormatted }} • Sisanya dilunasi kemudian</div>
                                        </div>
                                    </label>

                                    <label class="pay-method-card {{ $selectedJenis === 'Lunas' ? 'is-selected' : '' }}" for="jenis_lunas" id="cardJenisLunas">
                                        <input type="radio" name="jenis_pembayaran" id="jenis_lunas" value="Lunas"
                                            data-nominal="{{ $totalBiaya ?? 0 }}"
                                            data-formatted="{{ $totalBiayaFormatted }}"
                                            {{ $selectedJenis === 'Lunas' ? 'checked' : '' }} required>
                                        <div>
                                            <div class="pay-method-title">Bayar Lunas</div>
                                            <div class="pay-method-sub">{{ $totalBiayaFormatted }} • Seluruh biaya sekaligus</div>
                                        </div>
                                    </label>
                                </div>
                            @endif

                            <div class="pay-nominal-row">
                                <div>
                                    <div class="pay-nominal-amount" id="displayNominalAmount">{{ $activeNominalFormatted }}</div>
                                    <div class="pay-nominal-meta">
                                        <i class="bi bi-mortarboard me-1 text-iec" aria-hidden="true"></i>{{ $kelasInfoLine }}
                                    </div>
                                </div>
                                @if($activeNominal > 0)
                                    <button
                                        type="button"
                                        id="btnCopyNominal"
                                        class="btn btn-iec-outline pay-copy-btn"
                                        data-copy-value="{{ $activeNominal }}"
                                        data-default-label="Salin Nominal"
                                    >
                                        <i class="bi bi-clipboard" aria-hidden="true"></i>
                                        <span>Salin Nominal</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- LANGKAH 2 – PILIH CARA BAYAR -->
                        <div class="pay-card">
                            <div class="pay-step-kicker">Langkah 2 – Pilih Cara Bayar</div>
                            <div class="pay-method-grid">
                                <label class="pay-method-card {{ $selectedMethod === 'QRIS' ? 'is-selected' : '' }}" for="metode_qris" id="cardMetodeQris">
                                    <input type="radio" name="metode_pembayaran" id="metode_qris" value="QRIS"
                                        {{ $selectedMethod === 'QRIS' ? 'checked' : '' }} required>
                                    <div>
                                        <div class="pay-method-title">QRIS</div>
                                        <div class="pay-method-sub">Scan dari HP</div>
                                    </div>
                                </label>

                                <label class="pay-method-card {{ $selectedMethod === 'Tunai' ? 'is-selected' : '' }}" for="metode_tunai" id="cardMetodeTunai">
                                    <input type="radio" name="metode_pembayaran" id="metode_tunai" value="Tunai"
                                        {{ $selectedMethod === 'Tunai' ? 'checked' : '' }} required>
                                    <div>
                                        <div class="pay-method-title">Tunai</div>
                                        <div class="pay-method-sub">Bayar di kantor IEC</div>
                                    </div>
                                </label>
                            </div>
                            @error('metode_pembayaran')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- LANGKAH 3 – UNGGAH BUKTI -->
                        <div class="pay-card">
                            <div class="pay-step-kicker">Langkah 3 – Unggah Bukti</div>
                            <div class="pay-upload-zone mb-3">
                                <label for="bukti_pembayaran" class="pay-upload-label">
                                    <div class="pay-upload-icon">
                                        <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                                    </div>
                                    <div class="fw-bold" style="font-size: 0.92rem; color: #132A1F;">Pilih foto bukti bayar</div>
                                    <div class="text-iec-muted mt-1" style="font-size: 0.78rem;">
                                        Format <strong>JPG, JPEG, atau PNG</strong> • Maksimal <strong>2 MB</strong>
                                    </div>
                                </label>
                                <input
                                    type="file"
                                    id="bukti_pembayaran"
                                    name="bukti_pembayaran"
                                    class="form-control form-control-sm iec-input"
                                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                    required
                                >
                            </div>

                            @error('bukti_pembayaran')
                                <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                            @enderror
                            <div id="previewFileWarning" class="alert alert-danger border-0 mb-3 py-2 px-3 d-none" style="border-radius: 8px; font-size: 0.82rem;"></div>

                            <!-- Pratinjau Gambar Bukti Sebelum Dikirim -->
                            <div id="previewContainer" class="pay-preview-box mb-3 d-none">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 text-start">
                                    <div>
                                        <div class="small fw-bold text-iec">
                                            <i class="bi bi-eye me-1" aria-hidden="true"></i>Pratinjau Bukti Pembayaran
                                        </div>
                                        <div id="previewFileMeta" class="text-iec-muted" style="font-size: 0.76rem;"></div>
                                    </div>
                                    <button type="button" id="btnClearPreview" class="btn btn-sm btn-iec-outline text-danger py-1 px-2" style="font-size: 0.76rem;">
                                        <i class="bi bi-x-lg me-1" aria-hidden="true"></i>Ganti Foto
                                    </button>
                                </div>
                                <img id="previewImage" src="" alt="Pratinjau bukti pembayaran">
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-iec flex-grow-1 py-2 fw-bold">
                                    <i class="bi bi-upload me-1" aria-hidden="true"></i>Kirim Bukti Pembayaran
                                </button>
                                <button type="submit" formaction="{{ route('siswa.pembayaran.metode') }}" formnovalidate class="btn btn-iec-outline py-2">
                                    Simpan Metode Saja
                                </button>
                            </div>
                        </div>
                    </form>
                @else
                    <!-- Ringkasan Nominal & Status Bukti Sudah Dikirim / Terverifikasi -->
                    <div class="pay-card mb-3">
                        <div class="pay-step-kicker">Nominal DP &amp; Kelas</div>
                        <div class="pay-nominal-amount">{{ $nominalDpFormatted }}</div>
                        <div class="pay-nominal-meta">{{ $kelasInfoLine }}</div>
                    </div>

                    <div class="pay-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="fw-bold" style="font-size: 1rem; color: #132A1F;">
                                {{ $statusPembayaran === 'Terverifikasi' ? 'Pembayaran DP Terverifikasi' : 'Bukti Pembayaran Sedang Diverifikasi' }}
                            </div>
                            @include('partials.status-badge', ['status' => $statusPembayaran, 'size' => 'sm'])
                        </div>
                        <p class="text-iec-secondary mb-3" style="font-size: 0.88rem; line-height: 1.65;">
                            @if($statusPembayaran === 'Terverifikasi')
                                Pembayaran DP Anda melalui metode <strong>{{ $metodePembayaran ?: '-' }}</strong> telah diverifikasi valid oleh Admin IEC.
                            @else
                                Bukti pembayaran Anda melalui metode <strong>{{ $metodePembayaran ?: '-' }}</strong> telah dikirim dan sedang diperiksa oleh Admin IEC. Anda tidak perlu mengirim bukti yang sama berulang kali.
                            @endif
                        </p>

                        @if($hasUploadedProof)
                            <div class="pay-preview-box">
                                <div class="small fw-semibold text-iec-muted mb-2">Bukti Pembayaran yang Anda Kirim</div>
                                <img src="{{ route('siswa.pembayaran.bukti') }}" alt="Bukti pembayaran {{ $namaSiswa }}">
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- KOLOM KANAN: Kartu Panduan QRIS / Tunai -->
            <div class="col-lg-5">
                <!-- Panel QRIS (Default) -->
                <div id="panelQris" class="pay-card">
                    <h2 class="fw-bold mb-3" style="font-size: 1.05rem; color: #132A1F;">
                        Cara bayar dengan QRIS
                    </h2>

                    @if($qrisAvailable)
                        <div class="pay-qris-frame">
                            <img
                                src="{{ route('qris.gambar') }}?v={{ time() }}"
                                alt="QRIS Resmi International English Course (IEC)"
                            >
                            <div class="text-iec-muted mt-2" style="font-size: 0.76rem;">
                                QRIS Resmi International English Course (IEC)
                            </div>
                        </div>

                        <ol class="pay-guide-list">
                            <li>
                                <span class="pay-guide-num">1</span>
                                <div>Buka aplikasi bank atau e-wallet Anda.</div>
                            </li>
                            <li>
                                <span class="pay-guide-num">2</span>
                                <div>Pilih menu <strong>Scan QRIS</strong>, lalu pindai gambar di atas.</div>
                            </li>
                            <li>
                                <span class="pay-guide-num">3</span>
                                <div>Pastikan nama merchant <strong>IEC</strong>, masukkan nominal <strong class="text-iec js-guide-nominal">{{ $activeNominalFormatted }}</strong>, lalu bayar.</div>
                            </li>
                            <li>
                                <span class="pay-guide-num">4</span>
                                <div>Simpan tangkapan layar bukti bayar dan unggah di <strong>Langkah 3</strong>.</div>
                            </li>
                        </ol>
                    @else
                        <div class="alert alert-warning border-0 mb-0" style="border-radius: 10px; font-size: 0.86rem;">
                            QRIS belum tersedia. Silakan pilih metode <strong>Tunai</strong> atau hubungi Admin IEC untuk informasi pembayaran.
                        </div>
                    @endif
                </div>

                <!-- Panel Tunai (Muncul saat memilih Tunai) -->
                <div id="panelTunai" class="pay-card d-none">
                    <h2 class="fw-bold mb-3" style="font-size: 1.05rem; color: #132A1F;">
                        Cara bayar Tunai di kantor IEC
                    </h2>
                    <ol class="pay-guide-list">
                        <li>
                            <span class="pay-guide-num">1</span>
                            <div>Datang ke kantor IEC di <strong>{{ $officeSettings['address'] ?? 'Jln. H. Agussalim No. 150, Kota Parepare' }}</strong> pada jam layanan <strong>{{ $officeSettings['hours'] ?? 'Senin – Sabtu, 14.30 – 20.30 WITA' }}</strong>.</div>
                        </li>
                        <li>
                            <span class="pay-guide-num">2</span>
                            <div>Sebutkan nama siswa (<strong>{{ $namaSiswa }}</strong>) dan bayar nominal sebesar <strong class="text-iec js-guide-nominal">{{ $activeNominalFormatted }}</strong> kepada Admin IEC.</div>
                        </li>
                        <li>
                            <span class="pay-guide-num">3</span>
                            <div>Terima <strong>kuitansi pembayaran resmi</strong> dari Admin IEC.</div>
                        </li>
                        <li>
                            <span class="pay-guide-num">4</span>
                            <div>Foto kuitansi dengan jelas dan unggah di <strong>Langkah 3</strong>.</div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    @endif

    <!-- Tombol WhatsApp Bantuan Pembayaran -->
    <div class="mt-4">
        @include('partials.whatsapp-help-button', [
            'mode' => 'card',
            'title' => 'Butuh Bantuan Pembayaran DP?',
            'description' => 'Jika mengalami kendala saat memindai QRIS, membayar tunai di kantor, atau mengunggah bukti pembayaran, hubungi Admin IEC.',
            'buttonLabel' => 'Chat Admin via WhatsApp',
            'message' => 'Halo Admin IEC, saya ' . $namaSiswa . ' ingin bertanya mengenai pembayaran DP kursus.',
        ])
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const qrisRadio = document.getElementById('metode_qris');
        const tunaiRadio = document.getElementById('metode_tunai');
        const cardQris = document.getElementById('cardMetodeQris');
        const cardTunai = document.getElementById('cardMetodeTunai');
        const panelQris = document.getElementById('panelQris');
        const panelTunai = document.getElementById('panelTunai');
        const fileInput = document.getElementById('bukti_pembayaran');
        const previewContainer = document.getElementById('previewContainer');
        const previewImage = document.getElementById('previewImage');
        const previewFileMeta = document.getElementById('previewFileMeta');
        const previewFileWarning = document.getElementById('previewFileWarning');
        const btnClearPreview = document.getElementById('btnClearPreview');

        function toggleMethodPanels() {
            if (!qrisRadio || !tunaiRadio) return;
            if (panelQris) panelQris.classList.add('d-none');
            if (panelTunai) panelTunai.classList.add('d-none');
            if (cardQris) cardQris.classList.remove('is-selected');
            if (cardTunai) cardTunai.classList.remove('is-selected');

            if (qrisRadio.checked) {
                if (panelQris) panelQris.classList.remove('d-none');
                if (cardQris) cardQris.classList.add('is-selected');
            } else if (tunaiRadio.checked) {
                if (panelTunai) panelTunai.classList.remove('d-none');
                if (cardTunai) cardTunai.classList.add('is-selected');
            }
        }

        if (qrisRadio && tunaiRadio) {
            qrisRadio.addEventListener('change', toggleMethodPanels);
            tunaiRadio.addEventListener('change', toggleMethodPanels);
            toggleMethodPanels();
        }

        // Toggle Bayar DP vs Bayar Lunas (update nominal & tombol salin dinamis)
        const jenisDp = document.getElementById('jenis_dp');
        const jenisLunas = document.getElementById('jenis_lunas');
        const cardJenisDp = document.getElementById('cardJenisDp');
        const cardJenisLunas = document.getElementById('cardJenisLunas');
        const displayNominal = document.getElementById('displayNominalAmount');
        const btnCopy = document.getElementById('btnCopyNominal');
        const guideNominals = document.querySelectorAll('.js-guide-nominal');

        function syncJenisPembayaran() {
            if (!jenisDp || !jenisLunas) return;
            const active = jenisLunas.checked ? jenisLunas : jenisDp;
            if (cardJenisDp) cardJenisDp.classList.toggle('is-selected', jenisDp.checked);
            if (cardJenisLunas) cardJenisLunas.classList.toggle('is-selected', jenisLunas.checked);

            const nom = active.getAttribute('data-nominal') || '';
            const fmt = active.getAttribute('data-formatted') || '';
            if (displayNominal && fmt) displayNominal.textContent = fmt;
            if (btnCopy && nom) btnCopy.setAttribute('data-copy-value', nom);
            guideNominals.forEach(function (el) {
                if (fmt) el.textContent = fmt;
            });
        }

        if (jenisDp && jenisLunas) {
            jenisDp.addEventListener('change', syncJenisPembayaran);
            jenisLunas.addEventListener('change', syncJenisPembayaran);
            syncJenisPembayaran();
        }

        // Salin Nominal ke Clipboard
        function bindCopyButton(btn) {
            if (!btn) return;
            btn.addEventListener('click', function () {
                const value = btn.getAttribute('data-copy-value') || '';
                const defaultLabel = btn.getAttribute('data-default-label') || 'Salin Nominal';
                if (!value) return;

                function showCopied() {
                    btn.innerHTML = '<i class="bi bi-check-lg" aria-hidden="true"></i><span>Tersalin!</span>';
                    btn.classList.remove('btn-iec-outline');
                    btn.classList.add('btn-iec');
                    setTimeout(function () {
                        btn.innerHTML = '<i class="bi bi-clipboard" aria-hidden="true"></i><span>' + defaultLabel + '</span>';
                        btn.classList.remove('btn-iec');
                        btn.classList.add('btn-iec-outline');
                    }, 2000);
                }

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(value).then(showCopied).catch(function () {
                        fallbackCopy(value);
                        showCopied();
                    });
                } else {
                    fallbackCopy(value);
                    showCopied();
                }
            });
        }

        function fallbackCopy(text) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta);
        }

        bindCopyButton(document.getElementById('btnCopyNominal'));

        // Pratinjau Gambar Bukti Pembayaran Sebelum Dikirim
        function resetPreview() {
            if (previewContainer) previewContainer.classList.add('d-none');
            if (previewImage) previewImage.src = '';
            if (previewFileMeta) previewFileMeta.textContent = '';
            if (previewFileWarning) {
                previewFileWarning.classList.add('d-none');
                previewFileWarning.textContent = '';
            }
        }

        if (btnClearPreview && fileInput) {
            btnClearPreview.addEventListener('click', function () {
                fileInput.value = '';
                resetPreview();
                fileInput.focus();
            });
        }

        if (fileInput && previewContainer && previewImage) {
            fileInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                resetPreview();
                if (!file) return;

                const validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                const maxBytes = 2 * 1024 * 1024;
                const sizeKb = file.size / 1024;
                const sizeLabel = sizeKb >= 1024
                    ? (sizeKb / 1024).toFixed(2) + ' MB'
                    : Math.round(sizeKb) + ' KB';

                if (previewFileWarning) {
                    if (validTypes.indexOf(file.type) === -1) {
                        previewFileWarning.textContent = 'Format file harus JPG, JPEG, atau PNG. Silakan pilih file foto lain.';
                        previewFileWarning.classList.remove('d-none');
                        return;
                    }
                    if (file.size > maxBytes) {
                        previewFileWarning.textContent = 'Ukuran file (' + sizeLabel + ') melebihi batas maksimal 2 MB. Silakan perkecil atau pilih foto lain.';
                        previewFileWarning.classList.remove('d-none');
                        return;
                    }
                }

                if (previewFileMeta) {
                    previewFileMeta.textContent = file.name + ' (' + sizeLabel + ')';
                }

                const reader = new FileReader();
                reader.onload = function (e) {
                    previewImage.src = e.target.result;
                    previewContainer.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            });
        }
    })();
</script>
@endpush
