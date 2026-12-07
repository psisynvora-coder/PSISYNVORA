@extends('layouts.dashboard')

@section('title', 'Pengaturan QRIS — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .qris-display-box {
        background-color: #FAFDFB;
        border: 1px solid #D7E7DE;
        border-radius: 14px;
        padding: 20px;
        text-align: center;
    }

    .qris-display-box img {
        width: 100%;
        max-width: 380px;
        max-height: 480px;
        height: auto;
        object-fit: contain;
        display: block;
        margin: 0 auto;
        border-radius: 8px;
    }
</style>
@endpush

@section('content')
    <div class="iec-banner d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1>Pengaturan QRIS Resmi IEC</h1>
            <p>Kelola foto QRIS resmi milik lembaga/Owner International English Course untuk pembayaran DP &amp; biaya kursus manual.</p>
        </div>
        @include('partials.status-badge', [
            'status' => 'Status: ' . ($qrisActive ? 'QRIS Aktif' : 'Belum Tersedia'),
            'tone' => $qrisActive ? 'green' : 'yellow',
        ])
    </div>

    @include('partials.flash-alerts')

    <div class="iec-info-box mb-4" style="font-size: 0.86rem;">
        <strong>Kendali Keuangan Owner:</strong>
        Hanya <strong>Owner IEC</strong> yang berwenang mengunggah, mengganti, atau menonaktifkan QRIS resmi tujuan transfer.
        Staf <strong>Admin</strong> hanya bertugas memeriksa bukti pembayaran dan melakukan konfirmasi verifikasi harian.
    </div>

    <div class="row g-4">
        <!-- Kiri: Gambar QRIS Aktif Saat Ini -->
        <div class="col-lg-6">
            <div class="iec-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="iec-card-title mb-0">Foto QRIS Tersimpan</div>
                    @include('partials.status-badge', [
                        'status' => $qrisActive ? 'Aktif di Portal Siswa' : ($qrisHasImage ? 'Dinonaktifkan' : 'Belum Diunggah'),
                        'tone' => $qrisActive ? 'green' : 'gray',
                        'size' => 'sm',
                    ])
                </div>

                @if($qrisHasImage)
                    <div class="qris-display-box mb-3">
                        <img src="{{ route('qris.gambar') }}?v={{ $qris->updated_at ? $qris->updated_at->timestamp : time() }}" alt="QRIS Resmi International English Course (IEC)">
                    </div>

                    <div class="text-iec-muted mb-3" style="font-size: 0.78rem; line-height: 1.55;">
                        <strong>Catatan kualitas:</strong> Pastikan seluruh pola titik QR code dan area sekitarnya terlihat jelas serta uji pemindaian menggunakan aplikasi pembayaran sebelum mengandalkan gambar ini.
                        @if($qris->updated_at)
                            <div class="mt-1">Terakhir diperbarui: {{ $qris->updated_at->format('d M Y, H:i') }} WITA @if($qris->updater) oleh {{ $qris->updater->name }} @endif</div>
                        @endif
                    </div>

                    <form action="{{ route('owner.pengaturan-qris.toggle') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn {{ $qrisActive ? 'btn-iec-outline text-danger' : 'btn-iec' }} w-100">
                            {{ $qrisActive ? 'Nonaktifkan QRIS' : 'Aktifkan QRIS' }}
                        </button>
                    </form>
                @else
                    <div class="qris-display-box py-5">
                        <i class="bi bi-qr-code text-iec-muted" style="font-size: 2.5rem;"></i>
                        <div class="fw-bold mt-2 mb-1">QRIS Belum Tersedia</div>
                        <div class="text-iec-muted small">Unggah foto papan QRIS resmi IEC pada formulir di samping.</div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Kanan: Unggah / Ganti Foto QRIS -->
        <div class="col-lg-6">
            <div class="iec-card h-100">
                <div class="iec-card-title mb-3">{{ $qrisHasImage ? 'Ganti Gambar QRIS Resmi' : 'Unggah Foto QRIS Resmi IEC' }}</div>

                <form action="{{ route('owner.pengaturan-qris.upload') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="qris_image" class="form-label iec-label">Pilih File Foto QRIS Resmi IEC <span class="text-danger">*</span></label>
                        <input
                            type="file"
                            id="qris_image"
                            name="qris_image"
                            class="form-control iec-input"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            required
                        >
                        <div class="text-iec-muted mt-1" style="font-size: 13px;">
                            Format yang diterima: <strong>JPG, JPEG, atau PNG</strong> (maksimal <strong>4 MB</strong>). Gunakan foto asli QRIS resmi IEC tanpa mengubah atau memotong pola QR code.
                        </div>
                        @error('qris_image')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Preview Sebelum Menyimpan -->
                    <div id="qrisPreviewWrap" class="qris-display-box mb-3 d-none">
                        <div class="small fw-semibold text-iec mb-1">Pratinjau Gambar QRIS Sebelum Disimpan</div>
                        <div id="qrisPreviewMeta" class="text-iec-muted mb-2" style="font-size: 13px;"></div>
                        <img id="qrisPreviewImg" src="" alt="Pratinjau gambar QRIS">
                    </div>

                    <div class="iec-info-box mb-3" style="font-size: 0.8rem;">
                        QRIS digunakan untuk pembayaran manual (tanpa Payment Gateway / verifikasi otomatis). Gambar lama akan dihapus secara aman setelah gambar baru berhasil disimpan.
                    </div>

                    <button type="submit" class="btn btn-iec w-100 py-2">
                        <i class="bi bi-upload me-1"></i>{{ $qrisHasImage ? 'Simpan & Ganti Gambar QRIS' : 'Simpan & Aktifkan QRIS' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('qris_image');
        const wrap = document.getElementById('qrisPreviewWrap');
        const img = document.getElementById('qrisPreviewImg');
        const meta = document.getElementById('qrisPreviewMeta');

        if (input && wrap && img) {
            input.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) {
                    wrap.classList.add('d-none');
                    img.src = '';
                    if (meta) meta.textContent = '';
                    return;
                }
                if (meta) {
                    const kb = file.size / 1024;
                    const sizeText = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.round(kb) + ' KB';
                    meta.textContent = 'File terpilih: ' + file.name + ' (' + sizeText + ')';
                }
                const reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target.result;
                    wrap.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            });
        }
    })();
</script>
@endpush
