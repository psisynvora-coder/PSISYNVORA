@php
    $labelText = trim((string) ($status ?? '-'));
    $lower = mb_strtolower($labelText);

    // Tentukan warna (tone) secara otomatis bila tidak diberikan secara eksplisit:
    // green  = selesai / terverifikasi / aktif / ditempatkan
    // yellow = menunggu / butuh tindakan
    // red    = perlu perbaikan / ditolak / penuh / ditutup / gagal
    // gray   = belum dimulai / nonaktif / tidak tersedia
    // blue   = informasi / waiting list / diproses
    $resolvedTone = $tone ?? null;
    $resolvedIcon = $icon ?? null;

    if (!$resolvedTone) {
        if (
            str_contains($lower, 'perlu perbaikan')
            || str_contains($lower, 'ditolak')
            || str_contains($lower, 'gagal')
            || str_contains($lower, 'tidak bersedia')
            || str_contains($lower, 'tidak sesuai')
            || str_contains($lower, 'ditutup')
            || str_contains($lower, 'penuh')
            || str_contains($lower, 'terkunci')
            || str_contains($lower, 'tidak menerima')
            || str_contains($lower, 'tidak lulus')
            || str_contains($lower, 'batal')
        ) {
            $resolvedTone = 'red';
        } elseif (
            str_contains($lower, 'waiting list')
            || str_contains($lower, 'diproses')
            || str_contains($lower, 'belum dibaca')
            || str_contains($lower, 'pendaftaran berhasil')
            || str_contains($lower, 'informasi')
            || $lower === 'info'
        ) {
            $resolvedTone = 'blue';
        } elseif (
            str_contains($lower, 'menunggu')
            || str_contains($lower, 'wajib tes')
            || str_contains($lower, 'antrean')
            || str_contains($lower, 'belum dikonfigurasi')
            || str_contains($lower, 'belum lengkap')
        ) {
            $resolvedTone = 'yellow';
        } elseif (
            str_contains($lower, 'dilewati')
            || str_contains($lower, 'belum')
            || str_contains($lower, 'nonaktif')
            || str_contains($lower, 'dinonaktifkan')
            || str_contains($lower, 'tidak aktif')
            || str_contains($lower, 'tidak tersedia')
            || str_contains($lower, 'tidak perlu')
            || str_contains($lower, 'sudah dibaca')
        ) {
            $resolvedTone = 'gray';
        } elseif (
            str_contains($lower, 'terverifikasi')
            || str_contains($lower, 'selesai')
            || str_contains($lower, 'ditempatkan')
            || str_contains($lower, 'sudah ditentukan')
            || str_contains($lower, 'sudah dikonfirmasi')
            || str_contains($lower, 'diterima')
            || str_contains($lower, 'bersedia')
            || str_contains($lower, 'aktif')
            || str_contains($lower, 'terlaksana')
            || str_contains($lower, 'layak')
            || str_contains($lower, 'lulus')
            || str_contains($lower, 'terkonfigurasi')
            || str_contains($lower, 'terkirim')
            || str_contains($lower, 'dibaca')
            || str_contains($lower, 'sudah ditetapkan')
        ) {
            $resolvedTone = 'green';
        } else {
            $resolvedTone = 'blue';
        }
    }

    if (!$resolvedIcon) {
        if ($resolvedTone === 'red') {
            $resolvedIcon = (str_contains($lower, 'ditutup') || str_contains($lower, 'terkunci') || str_contains($lower, 'penuh'))
                ? 'bi-lock-fill'
                : 'bi-exclamation-triangle-fill';
        } elseif ($resolvedTone === 'green') {
            $resolvedIcon = 'bi-check-circle-fill';
        } elseif ($resolvedTone === 'yellow') {
            $resolvedIcon = 'bi-clock-fill';
        } elseif ($resolvedTone === 'gray') {
            $resolvedIcon = 'bi-dash-circle';
        } else {
            $resolvedIcon = 'bi-info-circle-fill';
        }
    }

    $sizeClass = (isset($size) && $size === 'sm') ? 'iec-status-badge--sm' : '';
    $extraClass = $class ?? '';
@endphp

<span class="iec-status-badge iec-status-badge--{{ $resolvedTone }} {{ $sizeClass }} {{ $extraClass }}">
    <i class="bi {{ $resolvedIcon }}" aria-hidden="true"></i>
    <span>{{ $labelText }}</span>
</span>
