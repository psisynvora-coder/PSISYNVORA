@extends('layouts.dashboard')

@section('title', 'Pembayaran DP — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .pay-summary-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 20px;
    }

    .pay-field-label {
        font-size: 0.77rem;
        color: #667085;
        font-weight: 600;
        margin-bottom: 3px;
    }

    .pay-field-val {
        font-size: 0.95rem;
        font-weight: 700;
        color: #162E24;
    }

    .pay-method-option {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        border: 1.5px solid #D5E2DA;
        border-radius: 12px;
        padding: 14px 16px;
        cursor: pointer;
        background-color: #FFFFFF;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .pay-method-option:hover {
        border-color: #097A4A;
        background-color: #F7FBF8;
    }

    .pay-method-option:has(input[type="radio"]:checked) {
        border-color: #085A34;
        background-color: #EDF7F1;
    }

    .pay-method-option input[type="radio"] {
        width: 18px;
        height: 18px;
        accent-color: #085A34;
        margin-top: 2px;
        flex-shrink: 0;
    }

    .pay-info-panel {
        background-color: #F7FBF8;
        border: 1px solid #D7E8DF;
        border-radius: 12px;
        padding: 18px 20px;
        margin-bottom: 18px;
    }

    .pay-preview-box {
        border: 1.5px dashed #A7CEB8;
        border-radius: 12px;
        padding: 16px;
        background-color: #FAFDFB;
        text-align: center;
    }

    .pay-preview-box img {
        max-width: 100%;
        max-height: 300px;
        border-radius: 8px;
        object-fit: contain;
        border: 1px solid #E2ECE6;
        background-color: #FFFFFF;
    }

    .pay-copy-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.84rem;
        font-weight: 700;
        padding: 0.5rem 1rem;
        border-radius: 10px;
    }

    @media (max-width: 767.98px) {
        .pay-summary-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    <div class="iec-banner">
        <h1>Pembayaran DP</h1>
        <p>Ikuti panduan pembayaran DP di bawah ini, lalu unggah foto bukti pembayaran Anda agar diverifikasi Admin IEC.</p>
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

    <!-- Ringkasan & Highlight Nominal DP Besar + Tombol Salin -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="iec-card-title mb-0">Informasi Pembayaran DP</div>
            @include('partials.status-badge', ['status' => $statusPembayaran])
        </div>

        <div class="iec-pay-hero mb-4">
            <div>
                <div class="pay-field-label text-uppercase" style="letter-spacing: 0.04em;">Total Nominal DP (Tarif Resmi IEC)</div>
                <div class="iec-pay-hero-amount">{{ $nominalDpFormatted }}</div>
                <div class="text-iec-muted mt-1" style="font-size: 0.8rem;">
                    Pastikan nominal yang dibayarkan sama persis dengan angka di atas.
                </div>
            </div>
            @if(!empty($nominalDp))
                <button
                    type="button"
                    id="btnCopyNominal"
                    class="btn btn-iec-outline pay-copy-btn"
                    data-copy-value="{{ $nominalDp }}"
                    data-default-label="Salin Nominal"
                >
                    <i class="bi bi-clipboard" aria-hidden="true"></i>
                    <span>Salin Nominal</span>
                </button>
            @endif
        </div>

        <div class="pay-summary-grid">
            <div>
                <div class="pay-field-label">Nama Siswa</div>
                <div class="pay-field-val">{{ $namaSiswa }}</div>
            </div>
            <div>
                <div class="pay-field-label">Jenis &amp; Level Kelas</div>
                <div class="pay-field-val">{{ $jenisKelas }} {{ $levelKelas !== 'Belum ditentukan' ? '— ' . $levelKelas : '' }}</div>
            </div>
            <div>
                <div class="pay-field-label">Kelompok Jadwal</div>
                <div class="pay-field-val">{{ $jadwalPembelajaran }}</div>
            </div>
            <div>
                <div class="pay-field-label">Metode Dipilih</div>
                <div class="pay-field-val">{{ $metodePembayaran ?: 'Belum dipilih' }}</div>
            </div>
        </div>
    </div>

    @if(!$pendaftaran || !$hasOwnerPlacement)
        <!-- Owner belum menentukan penempatan -->
        <div class="iec-card mb-4">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h2 class="fw-bold mb-0" style="font-size: 1.15rem; color: #8A5300;">Pembayaran DP Belum Tersedia</h2>
                @include('partials.status-badge', ['status' => 'Menunggu Penempatan', 'tone' => 'yellow', 'size' => 'sm'])
            </div>
            <p class="text-iec-secondary mb-0" style="font-size: 0.9rem; line-height: 1.65;">
                Halaman pembayaran DP akan aktif setelah Owner IEC menentukan jenis kelas, level, dan kelompok jadwal Anda. Nominal DP akan muncul otomatis sesuai tarif resmi IEC.
            </p>
        </div>
    @else
        @if($canUploadPayment)
            <!-- Form Unggah Bukti Pembayaran -->
            <div class="iec-card mb-4">
                <div class="iec-card-title mb-3">
                    {{ $statusPembayaran === 'Perlu Perbaikan' ? 'Unggah Ulang Bukti Pembayaran' : 'Pilih Metode & Unggah Bukti Pembayaran' }}
                </div>

                <form action="{{ route('siswa.pembayaran.submit') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- Pilihan Metode Pembayaran (Hanya QRIS dan Tunai) -->
                    @php
                        $selectedMethod = old('metode_pembayaran', in_array($metodePembayaran, ['QRIS', 'Tunai'], true) ? $metodePembayaran : ($qrisAvailable ? 'QRIS' : 'Tunai'));
                    @endphp
                    <div class="mb-3">
                        <label class="iec-label d-block mb-2">1. Pilih Metode Pembayaran <span class="text-danger">*</span></label>
                        <div class="d-flex flex-column gap-2">
                            <label class="pay-method-option" for="metode_qris">
                                <input type="radio" name="metode_pembayaran" id="metode_qris" value="QRIS"
                                    {{ $selectedMethod === 'QRIS' ? 'checked' : '' }} required>
                                <div>
                                    <div class="fw-bold" style="font-size: 0.94rem;">QRIS Resmi IEC</div>
                                    <div class="text-iec-muted" style="font-size: 0.82rem;">Pindai QRIS dari e-wallet atau mobile banking, lalu unggah tangkapan layar bukti bayar.</div>
                                </div>
                            </label>

                            <label class="pay-method-option" for="metode_tunai">
                                <input type="radio" name="metode_pembayaran" id="metode_tunai" value="Tunai"
                                    {{ $selectedMethod === 'Tunai' ? 'checked' : '' }} required>
                                <div>
                                    <div class="fw-bold" style="font-size: 0.94rem;">Tunai (Kantor IEC)</div>
                                    <div class="text-iec-muted" style="font-size: 0.82rem;">Bayar langsung kepada Admin di kantor IEC, terima kuitansi, lalu unggah foto kuitansi.</div>
                                </div>
                            </label>
                        </div>
                        @error('metode_pembayaran')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Panel Informasi QRIS Resmi IEC (Langkah Bernomor) -->
                    <div id="panelQris" class="pay-info-panel">
                        <div class="fw-bold text-iec mb-3" style="font-size: 0.96rem;">
                            <i class="bi bi-qr-code-scan me-1" aria-hidden="true"></i>
                            Langkah Pembayaran via QRIS Resmi IEC
                        </div>
                        @if($qrisAvailable)
                            <ol class="iec-numbered-steps mb-3">
                                <li>
                                    <span class="iec-step-circle">1</span>
                                    <div>Buka aplikasi <strong>mobile banking</strong> atau <strong>e-wallet</strong> Anda (BCA, BRI, BSI, Mandiri, Dana, OVO, GoPay, ShopeePay, dll.) lalu pilih menu <strong>Scan QRIS</strong>.</div>
                                </li>
                                <li>
                                    <span class="iec-step-circle">2</span>
                                    <div>Silakan pindai QRIS resmi International English Course di bawah ini dan pastikan nama merchant yang muncul adalah <strong>IEC</strong>.</div>
                                </li>
                                <li>
                                    <span class="iec-step-circle">3</span>
                                    <div>Masukkan nominal DP tepat sebesar <strong class="text-iec">{{ $nominalDpFormatted }}</strong> (gunakan tombol <strong>Salin Nominal</strong> di atas agar tidak salah ketik), lalu selesaikan pembayaran.</div>
                                </li>
                                <li>
                                    <span class="iec-step-circle">4</span>
                                    <div>Simpan <strong>tangkapan layar (screenshot)</strong> bukti pembayaran berhasil, lalu unggah pada kolom <strong>Unggah Bukti Pembayaran</strong> di bawah.</div>
                                </li>
                            </ol>

                            <div class="text-center p-3 bg-white rounded-3 border" style="border-color: #DCE8E1 !important;">
                                <img
                                    src="{{ route('qris.gambar') }}?v={{ time() }}"
                                    alt="QRIS Resmi International English Course (IEC)"
                                    style="width: 100%; max-width: 260px; max-height: 280px; height: auto; object-fit: contain; display: block; margin: 0 auto;"
                                >
                                <div class="text-iec-muted mt-2" style="font-size: 0.78rem;">
                                    QRIS Resmi International English Course (IEC) — Verifikasi dilakukan manual oleh Admin.
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning border-0 mb-0" style="border-radius: 10px; font-size: 0.86rem;">
                                QRIS belum tersedia. Silakan hubungi Admin untuk informasi pembayaran.
                            </div>
                        @endif
                    </div>

                    <!-- Panel Informasi Tunai (Langkah Bernomor) -->
                    <div id="panelTunai" class="pay-info-panel d-none">
                        <div class="fw-bold text-iec mb-3" style="font-size: 0.96rem;">
                            <i class="bi bi-cash-coin me-1" aria-hidden="true"></i>
                            Langkah Pembayaran Tunai di Kantor IEC
                        </div>
                        <ol class="iec-numbered-steps">
                            <li>
                                <span class="iec-step-circle">1</span>
                                <div>Datang ke kantor IEC di <strong>{{ $officeSettings['address'] ?? 'Jln. H. Agussalim No. 150, Kota Parepare' }}</strong> pada jam layanan <strong>{{ $officeSettings['hours'] ?? 'Senin – Sabtu, 14.30 – 20.30 WITA' }}</strong>.</div>
                            </li>
                            <li>
                                <span class="iec-step-circle">2</span>
                                <div>Sebutkan nama siswa (<strong>{{ $namaSiswa }}</strong>) dan serahkan uang pembayaran DP sebesar <strong class="text-iec">{{ $nominalDpFormatted }}</strong> langsung kepada Admin IEC.</div>
                            </li>
                            <li>
                                <span class="iec-step-circle">3</span>
                                <div>Pastikan Anda menerima <strong>kuitansi pembayaran resmi</strong> dari Admin IEC sebagai bukti pembayaran.</div>
                            </li>
                            <li>
                                <span class="iec-step-circle">4</span>
                                <div>Foto kuitansi tersebut dengan jelas (tidak buram/terpotong), lalu unggah pada kolom <strong>Unggah Bukti Pembayaran</strong> di bawah ini.</div>
                            </li>
                        </ol>
                    </div>

                    <!-- Kolom Unggah Bukti Pembayaran -->
                    <div class="mb-3">
                        <label for="bukti_pembayaran" class="iec-label">2. Unggah Foto Bukti Pembayaran <span class="text-danger">*</span></label>
                        <input
                            type="file"
                            id="bukti_pembayaran"
                            name="bukti_pembayaran"
                            class="form-control iec-input"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            required
                        >
                        <div class="text-iec-muted mt-1" style="font-size: 13px;">
                            Format yang diterima: <strong>JPG, JPEG, atau PNG</strong> (maksimal <strong>2 MB</strong>). Pastikan tulisan nominal dan tanggal terlihat jelas.
                        </div>
                        @error('bukti_pembayaran')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <div id="previewFileWarning" class="alert alert-danger border-0 mt-2 mb-0 py-2 px-3 d-none" style="border-radius: 8px; font-size: 0.82rem;"></div>
                    </div>

                    <!-- Pratinjau Gambar Bukti Sebelum Dikirim (via JavaScript) -->
                    <div id="previewContainer" class="pay-preview-box mb-4 d-none">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 text-start">
                            <div>
                                <div class="small fw-bold text-iec">
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Pratinjau Bukti Pembayaran Sebelum Dikirim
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
                        <button type="submit" class="btn btn-iec flex-grow-1 py-2">
                            <i class="bi bi-upload me-1" aria-hidden="true"></i>Kirim Bukti Pembayaran
                        </button>
                        <button type="submit" formaction="{{ route('siswa.pembayaran.metode') }}" formnovalidate class="btn btn-iec-outline py-2">
                            Simpan Metode Saja
                        </button>
                    </div>
                </form>
            </div>
        @else
            <!-- Sudah Mengirim Bukti (Menunggu Verifikasi / Terverifikasi) -->
            <div class="iec-card mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="iec-card-title mb-0">
                        {{ $statusPembayaran === 'Terverifikasi' ? 'Pembayaran DP Terverifikasi' : 'Bukti Pembayaran Sedang Diverifikasi' }}
                    </div>
                    @include('partials.status-badge', ['status' => $statusPembayaran, 'size' => 'sm'])
                </div>
                <p class="text-iec-secondary mb-3" style="font-size: 0.9rem; line-height: 1.65;">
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
    @endif

    <!-- Tombol WhatsApp Bantuan Pembayaran -->
    <div class="mt-2">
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

            if (qrisRadio.checked && panelQris) {
                panelQris.classList.remove('d-none');
            } else if (tunaiRadio.checked && panelTunai) {
                panelTunai.classList.remove('d-none');
            }
        }

        if (qrisRadio && tunaiRadio) {
            qrisRadio.addEventListener('change', toggleMethodPanels);
            tunaiRadio.addEventListener('change', toggleMethodPanels);
            toggleMethodPanels();
        }

        // Salin Nominal & Salin Rekening ke Clipboard
        function bindCopyButton(btn) {
            if (!btn) return;
            btn.addEventListener('click', function () {
                const value = btn.getAttribute('data-copy-value') || '';
                const defaultLabel = btn.getAttribute('data-default-label') || 'Salin';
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
        document.querySelectorAll('.js-copy-btn').forEach(bindCopyButton);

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
