@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa — International English Course')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .siswa-greeting {
        font-size: clamp(1.35rem, 2.5vw, 1.65rem);
        font-weight: 800;
        color: #15294b;
        letter-spacing: -0.02em;
        margin-bottom: 1.15rem;
    }

    .siswa-status-box {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #dce8e1;
        border-left: 5px solid #0f6b3a;
        padding: 1.35rem 1.5rem;
        box-shadow: 0 6px 20px rgba(10, 56, 33, 0.05);
    }

    .siswa-status-box.tone-yellow {
        border-left-color: #d97706;
        background: #fffdf7;
    }

    .siswa-status-box.tone-red {
        border-left-color: #dc2626;
        background: #fff9f9;
    }

    .siswa-status-box.tone-green {
        border-left-color: #0f6b3a;
        background: #f5fbf7;
    }

    .siswa-mini-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #dce8e1;
        padding: 1.25rem 1.4rem;
        height: 100%;
    }

    .siswa-mini-label {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 0.45rem;
    }

    .siswa-mini-val {
        font-size: 1.25rem;
        font-weight: 800;
        color: #15294b;
        line-height: 1.3;
    }

    /* 6-Step Horizontal Journey (Clean circles + short labels only) */
    .siswa-journey-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 0.5rem;
        position: relative;
    }

    .siswa-journey-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 0.5rem;
        position: relative;
    }

    .siswa-journey-circle {
        width: 38px;
        height: 38px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.9rem;
        border: 2px solid #d5e2da;
        background: #f8faf9;
        color: #64748b;
        z-index: 1;
    }

    .siswa-journey-step.is-done .siswa-journey-circle {
        background: #0f6b3a;
        border-color: #0f6b3a;
        color: #ffffff;
    }

    .siswa-journey-step.is-current .siswa-journey-circle {
        background: #fef3c7;
        border-color: #d97706;
        color: #b45309;
        box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.16);
    }

    .siswa-journey-step.is-error .siswa-journey-circle {
        background: #fee2e2;
        border-color: #dc2626;
        color: #b91c1c;
    }

    .siswa-journey-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: #64748b;
        line-height: 1.3;
    }

    .siswa-journey-step.is-done .siswa-journey-label {
        color: #0f6b3a;
    }

    .siswa-journey-step.is-current .siswa-journey-label {
        color: #b45309;
        font-weight: 700;
    }

    .siswa-journey-step.is-error .siswa-journey-label {
        color: #b91c1c;
        font-weight: 700;
    }

    @media (max-width: 767.98px) {
        .siswa-journey-grid {
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem 0.5rem;
        }
    }
</style>
@endpush

@section('content')
    @php
        $hasPendingOffer = isset($latestOffer) && $latestOffer && $latestOffer->status_penawaran === 'Menunggu Respons Siswa';
        $isOfferClosed = !empty($offerIsClosed);
        $isCancelled = $stateKey === 'dibatalkan_oleh_siswa';
        $isWaitingOpen = $stateKey === 'menunggu_pembukaan_kelas';
        $isWaitingChoice = $stateKey === 'menunggu_keputusan_siswa';

        // 6 Langkah Perjalanan Pendaftaran (sinkron 100% dengan $stateKey)
        $step1 = $pendaftaran ? 'done' : 'current';

        if (!$pendaftaran) {
            $step2 = 'pending';
        } elseif ($isCancelled) {
            $step2 = 'error';
        } elseif ($hasOwnerPlacement || $isPlaced || $isWaitingOpen) {
            $step2 = 'done';
        } else {
            $step2 = 'current';
        }

        if (!$pendaftaran || $isCancelled || $step2 !== 'done') {
            $step3 = 'pending';
        } elseif (!empty($hasVerifiedDp) || in_array($stateKey, ['menunggu_waiting_list', 'menunggu_konfirmasi', 'sudah_dikonfirmasi'], true) || $isPlaced) {
            $step3 = 'done';
        } elseif ($stateKey === 'perlu_perbaikan_pembayaran') {
            $step3 = 'error';
        } elseif ($isWaitingOpen) {
            $step3 = 'pending';
        } else {
            $step3 = 'current';
        }

        if ($isPlaced) {
            $step4 = 'done';
        } elseif ($isInWaitingList || $isWaitingOpen) {
            $step4 = 'current';
        } else {
            $step4 = 'pending';
        }

        $step5 = $isPlaced ? 'done' : 'pending';
        $step6 = ($isPlaced && $konfirmasi) ? 'done' : ($isPlaced ? 'current' : 'pending');

        $journeySteps = [
            ['label' => 'Daftar', 'state' => $step1],
            ['label' => 'Penentuan Kelas', 'state' => $step2],
            ['label' => 'Pembayaran', 'state' => $step3],
            ['label' => 'Antrean', 'state' => $step4],
            ['label' => 'Penempatan', 'state' => $step5],
            ['label' => 'Konfirmasi', 'state' => $step6],
        ];

        $statusAlurAktif = ($pendaftaran && \Illuminate\Support\Facades\Schema::hasColumn('pendaftarans', 'status_alur'))
            ? $pendaftaran->status_alur
            : null;
        $isKedaluwarsa = $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_KEDALUWARSA;
        $isWaitingOpenStrict = $isWaitingOpen || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS;
        $batasPilihanLabel = ($pendaftaran && $pendaftaran->batas_waktu_pilihan_at)
            ? ' Batas waktu memilih: ' . $pendaftaran->batas_waktu_pilihan_at->format('d M Y, H.i') . ' WITA.'
            : '';
        $batasDpLabel = ($pendaftaran && $pendaftaran->batas_waktu_dp_at)
            ? ' Batas waktu bayar DP: ' . $pendaftaran->batas_waktu_dp_at->format('d M Y, H.i') . ' WITA.'
            : '';

        // Satu Kotak Status Utama (tanpa fallback "selesai" yang salah!)
        if ($isCancelled) {
            $statusBox = [
                'tone' => 'red',
                'badge' => 'Dibatalkan oleh Siswa',
                'judul' => 'Pendaftaranmu telah dibatalkan',
                'pesan' => 'Data pendaftaran tetap tersimpan sebagai riwayat. Kamu bisa mendaftar kembali kapan saja jika ingin bergabung lagi.',
                'cta_label' => 'Daftar Baru',
                'cta_url' => route('pendaftaran'),
            ];
        } elseif ($isOfferClosed) {
            $statusBox = [
                'tone' => 'red',
                'badge' => 'Penawaran Ditutup',
                'judul' => 'Batas penawaran jadwal telah tercapai',
                'pesan' => 'Jika masih ingin bergabung, kamu dapat melakukan pendaftaran ulang melalui menu Penawaran Jadwal.',
                'cta_label' => 'Buka Penawaran Jadwal',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
        } elseif ($stateKey === 'belum_mendaftar') {
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Belum Mendaftar',
                'judul' => 'Lengkapi formulir pendaftaran terlebih dahulu',
                'pesan' => 'Akunmu sudah aktif, silakan isi formulir pendaftaran untuk memulai proses belajar di IEC.',
                'cta_label' => 'Isi Formulir Pendaftaran',
                'cta_url' => route('pendaftaran'),
            ];
        } elseif ($isKedaluwarsa) {
            $statusBox = [
                'tone' => 'red',
                'badge' => 'Kedaluwarsa',
                'judul' => 'Batas waktu telah habis',
                'pesan' => ($pendaftaran && $pendaftaran->sumber_dp_pembukaan_kelas)
                    ? 'Batas waktu pembayaran DP sudah lewat. Hubungi Admin IEC jika kamu masih ingin mengikuti kelas agar notifikasi dikirim ulang.'
                    : 'Batas waktu memilih jadwal telah lewat. Hubungi Admin IEC atau lakukan pendaftaran ulang jika masih ingin bergabung.',
                'cta_label' => null,
                'cta_url' => null,
            ];
        } elseif ($isWaitingChoice || $hasPendingOffer || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM) {
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pilihan Jadwal',
                'judul' => 'Pilihan jadwal belajarmu sudah tersedia',
                'pesan' => 'Buka halaman Penawaran Jadwal untuk memilih jadwal yang tersedia atau menunggu jadwal pilihanmu.' . $batasPilihanLabel,
                'cta_label' => 'Pilih Jadwal Sekarang',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
        } elseif ($isWaitingOpenStrict) {
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pembukaan Kelas',
                'judul' => 'Kelas pilihanmu belum dibuka',
                'pesan' => 'Kelas pilihanmu belum dibuka. Kamu belum perlu bayar DP. Kami akan mengabari lewat WhatsApp dan Notifikasi.',
                'cta_label' => 'Ubah Pilihan Jadwal',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
        } elseif ($stateKey === 'menunggu_pembayaran' || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_DP) {
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pembayaran DP',
                'judul' => 'Selesaikan pembayaran biaya kursus',
                'pesan' => 'Jadwalmu sudah siap. Kamu bisa memilih Bayar DP (' . $nominalDpFormatted . ') atau Bayar Lunas.' . $batasDpLabel,
                'cta_label' => 'Lanjut Pembayaran',
                'cta_url' => route('siswa.pembayaran'),
            ];
        } elseif ($stateKey === 'perlu_perbaikan_pembayaran') {
            $statusBox = [
                'tone' => 'red',
                'badge' => 'Perlu Perbaikan Pembayaran',
                'judul' => 'Bukti pembayaranmu perlu diperbaiki',
                'pesan' => 'Periksa catatan dari Admin dan unggah ulang bukti pembayaran yang jelas.',
                'cta_label' => 'Perbaiki Pembayaran',
                'cta_url' => route('siswa.pembayaran'),
            ];
        } elseif ($stateKey === 'menunggu_verifikasi_pembayaran') {
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Verifikasi Pembayaran',
                'judul' => 'Bukti pembayaranmu sedang diperiksa Admin',
                'pesan' => 'Bukti pembayaran Anda sedang diperiksa oleh Admin IEC. Kabar akan datang lewat WhatsApp dan Notifikasi.',
                'cta_label' => null,
                'cta_url' => null,
            ];
        } elseif ($stateKey === 'menunggu_waiting_list') {
            $statusBox = [
                'tone' => 'green',
                'badge' => 'DP Terverifikasi',
                'judul' => 'Pembayaranmu sudah diverifikasi — kamu ada di antrean',
                'pesan' => 'Menunggu dalam Waiting List. Kabar penempatan kelas akan datang lewat WhatsApp dan Notifikasi.',
                'cta_label' => null,
                'cta_url' => null,
            ];
        } elseif ($stateKey === 'menunggu_konfirmasi') {
            $statusBox = [
                'tone' => 'green',
                'badge' => 'Sudah Ditempatkan',
                'judul' => 'Kelasmu sudah siap — silakan konfirmasi keikutsertaan',
                'pesan' => 'Konfirmasikan kesediaanmu agar kamu resmi tercatat sebagai peserta kelas ini.',
                'cta_label' => 'Konfirmasi Keikutsertaan',
                'cta_url' => route('siswa.konfirmasi'),
            ];
        } elseif ($stateKey === 'sudah_dikonfirmasi') {
            $statusBox = [
                'tone' => 'green',
                'badge' => 'Sudah dikonfirmasi',
                'judul' => 'Selamat! Pendaftaran dan konfirmasimu sudah selesai',
                'pesan' => 'Kamu sudah resmi terdaftar di kelas. Periksa detail jadwal belajarmu kapan saja di Informasi Kelas.',
                'cta_label' => 'Lihat Informasi Kelas',
                'cta_url' => route('siswa.informasi-kelas'),
            ];
        } else {
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Penempatan Owner',
                'judul' => 'Owner sedang menentukan kelas dan jadwalmu',
                'pesan' => 'Kabar akan datang lewat WhatsApp dan Notifikasi, jadi kamu tidak perlu melakukan apa-apa dulu.',
                'cta_label' => null,
                'cta_url' => null,
            ];
        }

        // Jadwal pilihan / jadwal final siswa
        $jadwalTampil = $jadwalPembelajaran !== 'Belum ditentukan'
            ? $jadwalPembelajaran
            : ($preferensiJadwalAwal ?: 'Belum ditentukan');
        $isJadwalFinal = $isPlaced || ($hasOwnerPlacement && $stateKey !== 'menunggu_keputusan_siswa');
    @endphp

    <!-- Sapaan 1 Baris -->
    <h1 class="siswa-greeting">Halo, {{ $namaSiswa }}!</h1>

    @include('partials.flash-alerts')

    <!-- 1. Satu Kotak Status Utama -->
    <div class="siswa-status-box tone-{{ $statusBox['tone'] }} mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="mb-2">
                    @include('partials.status-badge', ['status' => $statusBox['badge'], 'tone' => $statusBox['tone'], 'size' => 'sm'])
                </div>
                <div class="fw-bold mb-1" style="font-size: 1.12rem; color: #15294b;">
                    {{ $statusBox['judul'] }}
                </div>
                <p class="text-iec-secondary mb-0" style="font-size: 0.9rem; line-height: 1.55; max-width: 680px;">
                    {{ $statusBox['pesan'] }}
                </p>
            </div>
            @if(!empty($statusBox['cta_label']) && !empty($statusBox['cta_url']))
                <a href="{{ $statusBox['cta_url'] }}" class="btn btn-iec px-4 py-2 fw-semibold align-self-center" style="border-radius: 10px; white-space: nowrap;">
                    {{ $statusBox['cta_label'] }}
                </a>
            @endif
        </div>
    </div>

    <!-- 2. Kartu Inti: Posisi Antrean (disembunyikan saat menunggu_pembukaan_kelas) & Jadwal Pilihanmu -->
    <div class="row g-3 mb-4">
        @if(!$isWaitingOpenStrict)
            <div class="col-md-5">
                <div class="siswa-mini-card">
                    <div class="siswa-mini-label">Posisi Antrean</div>
                    <div class="siswa-mini-val {{ $posisiAntreanTone === 'green' ? 'text-iec' : '' }}">
                        {{ $posisiAntrean }}
                    </div>
                    @if($isInWaitingList)
                        <a href="{{ route('siswa.posisi-antrean') }}" class="d-inline-block mt-2 text-iec fw-semibold text-decoration-none" style="font-size: 0.84rem;">
                            Lihat rincian antrean &rarr;
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <div class="{{ $isWaitingOpenStrict ? 'col-12' : 'col-md-7' }}">
            <div class="siswa-mini-card">
                <div class="siswa-mini-label">{{ $isJadwalFinal ? 'Kelas & Jadwalmu' : 'Jadwal Pilihanmu' }}</div>
                @if($kelompokKelas !== 'Belum ditentukan')
                    <div class="fw-bold text-iec mb-1" style="font-size: 1rem;">{{ $kelompokKelas }}</div>
                @endif
                <div class="siswa-mini-val" style="font-size: 1.05rem;">
                    {{ $jadwalTampil }}
                    @if(!$isJadwalFinal && $jadwalTampil !== 'Belum ditentukan')
                        <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold ms-1" style="font-size: 0.72rem; vertical-align: middle;">belum pasti</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Perjalanan Pendaftaran (6 Lingkaran Ringkas) -->
    <div class="iec-card">
        <div class="iec-card-title mb-3">Perjalanan Pendaftaran</div>
        <div class="siswa-journey-grid">
            @foreach($journeySteps as $idx => $step)
                <div class="siswa-journey-step is-{{ $step['state'] }}">
                    <div class="siswa-journey-circle">
                        @if($step['state'] === 'done')
                            <i class="bi bi-check-lg" aria-hidden="true"></i>
                        @elseif($step['state'] === 'error')
                            <i class="bi bi-exclamation-lg" aria-hidden="true"></i>
                        @else
                            {{ $idx + 1 }}
                        @endif
                    </div>
                    <div class="siswa-journey-label">{{ $step['label'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
