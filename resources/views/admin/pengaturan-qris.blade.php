@extends('layouts.dashboard')

@section('title', 'Pengaturan QRIS — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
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
            <p>Unggah, perbarui, dan atur status aktif foto QRIS resmi International English Course untuk pembayaran DP manual.</p>
        </div>
        <span class="badge {{ $qrisActive ? 'bg-light text-success' : 'bg-warning text-dark' }} px-3 py-2" style="font-size: 0.82rem;">
            Status: {{ $qrisActive ? 'QRIS Aktif' : 'Belum Tersedia' }}
        </span>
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

    <div class="row g-4">
        <!-- Kiri: Gambar QRIS Aktif Saat Ini -->
        <div class="col-lg-6">
            <div class="iec-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="iec-card-title mb-0">Foto QRIS Tersimpan</div>
                    <span class="fw-bold {{ $qrisActive ? 'text-iec' : 'text-iec-amber' }}" style="font-size: 0.82rem;">
                        {{ $qrisActive ? 'Aktif di Portal Siswa' : ($qrisHasImage ? 'Dinonaktifkan' : 'Belum Diunggah') }}
                    </span>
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

                    <form action="{{ route('admin.pengaturan-qris.toggle') }}" method="POST">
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

                <form action="{{ route('admin.pengaturan-qris.upload') }}" method="POST" enctype="multipart/form-data">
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
                        <div class="text-iec-muted mt-1" style="font-size: 0.78rem;">
                            Format yang diterima: JPG, JPEG, atau PNG (maksimal 4 MB). Gunakan foto asli QRIS resmi IEC tanpa mengubah atau memotong pola QR code.
                        </div>
                    </div>

                    <!-- Preview Sebelum Menyimpan -->
                    <div id="qrisPreviewWrap" class="qris-display-box mb-3 d-none">
                        <div class="small fw-semibold text-iec-muted mb-2">Pratinjau Gambar QRIS Sebelum Disimpan</div>
                        <img id="qrisPreviewImg" src="" alt="Pratinjau gambar QRIS">
                    </div>

                    <div class="iec-info-box mb-3" style="font-size: 0.8rem;">
                        QRIS hanya digunakan untuk pembayaran DP manual (tanpa Payment Gateway / verifikasi otomatis). Gambar lama akan dihapus secara aman setelah gambar baru berhasil disimpan.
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

        if (input && wrap && img) {
            input.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) {
                    wrap.classList.add('d-none');
                    img.src = '';
                    return;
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
