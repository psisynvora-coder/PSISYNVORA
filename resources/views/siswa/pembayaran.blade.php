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
        grid-template-columns: repeat(3, minmax(0, 1fr));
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

    .pay-nominal {
        font-size: 1.35rem;
        font-weight: 800;
        color: #097A4A;
    }

    .pay-method-option {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        border: 1px solid #D5E2DA;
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
        width: 17px;
        height: 17px;
        accent-color: #085A34;
        margin-top: 2px;
        flex-shrink: 0;
    }

    .pay-info-panel {
        background-color: #F7FBF8;
        border: 1px solid #D7E8DF;
        border-radius: 12px;
        padding: 16px 18px;
        margin-bottom: 18px;
    }

    .pay-preview-box {
        border: 1px dashed #B9D4C5;
        border-radius: 12px;
        padding: 14px;
        background-color: #FAFDFB;
        text-align: center;
    }

    .pay-preview-box img {
        max-width: 100%;
        max-height: 280px;
        border-radius: 8px;
        object-fit: contain;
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
        <p>Lakukan pembayaran DP manual melalui Transfer Bank atau Tunai di kantor IEC, lalu unggah bukti pembayaran Anda.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 mb-4" style="border-radius: 10px; font-size: 0.88rem;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 mb-4" style="border-radius: 10px; font-size: 0.86rem;">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Ringkasan Pembayaran DP Siswa -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-3">Informasi Pembayaran DP</div>
        <div class="pay-summary-grid">
            <div>
                <div class="pay-field-label">Nama Siswa</div>
                <div class="pay-field-val">{{ $namaSiswa }}</div>
            </div>
            <div>
                <div class="pay-field-label">Jenis Kelas</div>
                <div class="pay-field-val">{{ $jenisKelas }}</div>
            </div>
            <div>
                <div class="pay-field-label">Level Kelas</div>
                <div class="pay-field-val">{{ $levelKelas }}</div>
            </div>
            <div>
                <div class="pay-field-label">Kelompok Jadwal</div>
                <div class="pay-field-val">{{ $jadwalPembelajaran }}</div>
            </div>
            <div>
                <div class="pay-field-label">Nominal DP (Tarif Resmi IEC)</div>
                <div class="pay-nominal">{{ $nominalDpFormatted }}</div>
            </div>
            <div>
                <div class="pay-field-label">Status Pembayaran</div>
                <div class="pay-field-val {{ $statusPembayaran === 'Terverifikasi' ? 'text-iec' : ($statusPembayaran === 'Perlu Perbaikan' ? 'text-iec-danger' : 'text-iec-amber') }}">
                    {{ $statusPembayaran }}
                </div>
            </div>
        </div>
    </div>

    @if(!$pendaftaran || !$hasOwnerPlacement)
        <!-- Owner belum menentukan penempatan -->
        <div class="iec-card mb-4">
            <h2 class="fw-bold mb-2" style="font-size: 1.2rem; color: #92400E;">Pembayaran DP Belum Tersedia</h2>
            <p class="text-iec-secondary mb-0" style="font-size: 0.9rem; line-height: 1.65;">
                Halaman pembayaran DP akan aktif setelah Owner IEC menentukan jenis kelas, level, dan kelompok jadwal Anda. Nominal DP akan muncul otomatis sesuai tarif resmi IEC.
            </p>
        </div>
    @else
        <!-- Keterangan perbaikan dari Admin jika Perlu Perbaikan -->
        @if($statusPembayaran === 'Perlu Perbaikan')
            <div class="alert alert-warning border-0 mb-4" style="border-radius: 12px; font-size: 0.88rem;">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Bukti Pembayaran Perlu Diperbaiki</div>
                <div>{{ $catatanPembayaran ?: 'Silakan unggah ulang bukti pembayaran yang jelas dan sesuai nominal DP.' }}</div>
            </div>
        @endif

        @if($canUploadPayment)
            <!-- Form Unggah Bukti Pembayaran -->
            <div class="iec-card mb-4">
                <div class="iec-card-title mb-3">
                    {{ $statusPembayaran === 'Perlu Perbaikan' ? 'Unggah Ulang Bukti Pembayaran' : 'Pilih Metode & Unggah Bukti Pembayaran' }}
                </div>

                <form action="{{ route('siswa.pembayaran.submit') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- Pilihan Metode Pembayaran -->
                    @php
                        $selectedMethod = old('metode_pembayaran', $metodePembayaran ?: ($qrisAvailable ? 'QRIS' : 'Transfer'));
                    @endphp
                    <div class="mb-3">
                        <label class="iec-label d-block mb-2">Metode Pembayaran <span class="text-danger">*</span></label>
                        <div class="d-flex flex-column gap-2">
                            <label class="pay-method-option" for="metode_qris">
                                <input type="radio" name="metode_pembayaran" id="metode_qris" value="QRIS"
                                    {{ $selectedMethod === 'QRIS' ? 'checked' : '' }} required>
                                <div>
                                    <div class="fw-bold" style="font-size: 0.92rem;">QRIS Resmi IEC</div>
                                    <div class="text-iec-muted" style="font-size: 0.82rem;">Pindai QRIS resmi International English Course, lalu unggah bukti transaksi.</div>
                                </div>
                            </label>

                            <label class="pay-method-option" for="metode_transfer">
                                <input type="radio" name="metode_pembayaran" id="metode_transfer" value="Transfer"
                                    {{ $selectedMethod === 'Transfer' ? 'checked' : '' }} required>
                                <div>
                                    <div class="fw-bold" style="font-size: 0.92rem;">Transfer Bank</div>
                                    <div class="text-iec-muted" style="font-size: 0.82rem;">Transfer ke rekening resmi IEC lalu unggah bukti transfer.</div>
                                </div>
                            </label>

                            <label class="pay-method-option" for="metode_tunai">
                                <input type="radio" name="metode_pembayaran" id="metode_tunai" value="Tunai"
                                    {{ $selectedMethod === 'Tunai' ? 'checked' : '' }} required>
                                <div>
                                    <div class="fw-bold" style="font-size: 0.92rem;">Tunai (Kantor IEC)</div>
                                    <div class="text-iec-muted" style="font-size: 0.82rem;">Bayar langsung kepada Admin di kantor IEC, terima kuitansi, lalu unggah foto kuitansi.</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Panel Informasi QRIS Resmi IEC -->
                    <div id="panelQris" class="pay-info-panel">
                        <div class="fw-bold text-iec mb-2" style="font-size: 0.94rem;">QRIS Resmi International English Course (IEC)</div>
                        @if($qrisAvailable)
                            <div class="small text-iec-secondary mb-3" style="line-height: 1.65;">
                                Silakan pindai QRIS resmi International English Course menggunakan aplikasi pembayaran yang mendukung QRIS. Pastikan nominal pembayaran sesuai tagihan DP yang tertera (<strong>{{ $nominalDpFormatted }}</strong>). Setelah pembayaran berhasil, unggah bukti transaksi untuk diperiksa oleh Admin.
                            </div>
                            <div class="text-center p-3 bg-white rounded-3 border" style="border-color: #DCE8E1 !important;">
                                <img
                                    src="{{ route('qris.gambar') }}"
                                    alt="QRIS Resmi International English Course (IEC)"
                                    style="width: 100%; max-width: 340px; max-height: 440px; height: auto; object-fit: contain; display: block; margin: 0 auto;"
                                >
                            </div>
                        @else
                            <div class="alert alert-warning border-0 mb-0" style="border-radius: 10px; font-size: 0.86rem;">
                                QRIS belum tersedia. Silakan hubungi Admin untuk informasi pembayaran.
                            </div>
                        @endif
                    </div>

                    <!-- Panel Informasi Transfer Bank -->
                    <div id="panelTransfer" class="pay-info-panel d-none">
                        <div class="fw-bold text-iec mb-2" style="font-size: 0.92rem;">Informasi Transfer Bank Resmi IEC</div>
                        @if($bankConfigured)
                            <div class="small text-iec-secondary" style="line-height: 1.75;">
                                <div>Nama Bank: <strong class="text-dark">{{ $bankSettings['name'] }}</strong></div>
                                <div>Nama Pemilik Rekening: <strong class="text-dark">{{ $bankSettings['account_holder'] }}</strong></div>
                                <div>Nomor Rekening Resmi IEC: <strong class="text-dark">{{ $bankSettings['account_number'] }}</strong></div>
                                <div>Nominal DP yang Harus Ditransfer: <strong class="text-iec">{{ $nominalDpFormatted }}</strong></div>
                            </div>
                        @else
                            <div class="small text-iec-amber" style="line-height: 1.65;">
                                Informasi rekening resmi IEC belum diatur oleh pengelola sistem. Silakan hubungi kantor IEC untuk konfirmasi rekening atau gunakan metode pembayaran <strong>Tunai</strong>.
                            </div>
                            <div class="small mt-2">
                                Nominal DP yang Harus Dibayar: <strong class="text-iec">{{ $nominalDpFormatted }}</strong>
                            </div>
                        @endif
                    </div>

                    <!-- Panel Informasi Tunai -->
                    <div id="panelTunai" class="pay-info-panel d-none">
                        <div class="fw-bold text-iec mb-2" style="font-size: 0.92rem;">Panduan Pembayaran Tunai di Kantor IEC</div>
                        <ul class="small text-iec-secondary mb-0 ps-3" style="line-height: 1.75;">
                            <li>Lakukan pembayaran langsung di kantor IEC: <strong>{{ $officeSettings['address'] ?? 'Jln. H. Agussalim No. 150, Kota Parepare' }}</strong> ({{ $officeSettings['hours'] ?? 'Senin – Sabtu, 14.30 – 20.30 WITA' }}).</li>
                            <li>Serahkan pembayaran DP sebesar <strong class="text-iec">{{ $nominalDpFormatted }}</strong> langsung kepada Admin IEC.</li>
                            <li>Pastikan Anda menerima <strong>kuitansi pembayaran resmi</strong> dari Admin.</li>
                            <li>Unggah foto kuitansi pembayaran tersebut pada kolom di bawah ini.</li>
                        </ul>
                    </div>

                    <!-- Kolom Unggah Bukti Pembayaran -->
                    <div class="mb-3">
                        <label for="bukti_pembayaran" class="iec-label">Unggah Bukti Pembayaran <span class="text-danger">*</span></label>
                        <input
                            type="file"
                            id="bukti_pembayaran"
                            name="bukti_pembayaran"
                            class="form-control iec-input"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            required
                        >
                        <div class="text-iec-muted mt-1" style="font-size: 0.78rem;">
                            Format yang diterima: JPG, JPEG, atau PNG (maksimal 2 MB). Nominal DP bersifat tetap sesuai tarif resmi IEC.
                        </div>
                    </div>

                    <!-- Pratinjau Gambar Bukti -->
                    <div id="previewContainer" class="pay-preview-box mb-4 d-none">
                        <div class="small fw-semibold text-iec-muted mb-2">Pratinjau Bukti Pembayaran</div>
                        <img id="previewImage" src="" alt="Pratinjau bukti pembayaran">
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-iec flex-grow-1 py-2">
                            <i class="bi bi-upload me-1"></i>Kirim Bukti Pembayaran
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
                <div class="iec-card-title mb-2">
                    {{ $statusPembayaran === 'Terverifikasi' ? 'Pembayaran DP Terverifikasi' : 'Bukti Pembayaran Sedang Diverifikasi' }}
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
                        <div class="small fw-semibold text-iec-muted mb-2">Bukti Pembayaran Anda</div>
                        <img src="{{ route('siswa.pembayaran.bukti') }}" alt="Bukti pembayaran {{ $namaSiswa }}">
                    </div>
                @endif
            </div>
        @endif
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        const qrisRadio = document.getElementById('metode_qris');
        const transferRadio = document.getElementById('metode_transfer');
        const tunaiRadio = document.getElementById('metode_tunai');
        const panelQris = document.getElementById('panelQris');
        const panelTransfer = document.getElementById('panelTransfer');
        const panelTunai = document.getElementById('panelTunai');
        const fileInput = document.getElementById('bukti_pembayaran');
        const previewContainer = document.getElementById('previewContainer');
        const previewImage = document.getElementById('previewImage');

        function toggleMethodPanels() {
            if (!transferRadio || !tunaiRadio) return;
            if (panelQris) panelQris.classList.add('d-none');
            panelTransfer.classList.add('d-none');
            panelTunai.classList.add('d-none');

            if (qrisRadio && qrisRadio.checked && panelQris) {
                panelQris.classList.remove('d-none');
            } else if (tunaiRadio.checked) {
                panelTunai.classList.remove('d-none');
            } else {
                panelTransfer.classList.remove('d-none');
            }
        }

        if (transferRadio && tunaiRadio) {
            if (qrisRadio) qrisRadio.addEventListener('change', toggleMethodPanels);
            transferRadio.addEventListener('change', toggleMethodPanels);
            tunaiRadio.addEventListener('change', toggleMethodPanels);
            toggleMethodPanels();
        }

        if (fileInput && previewContainer && previewImage) {
            fileInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) {
                    previewContainer.classList.add('d-none');
                    previewImage.src = '';
                    return;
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
