@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa — International English Course')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .sd-greeting-wrap {
        margin-bottom: 1.25rem;
    }

    .sd-greeting {
        font-size: clamp(1.35rem, 2.4vw, 1.65rem);
        font-weight: 800;
        color: #132A1F;
        letter-spacing: -0.02em;
        margin: 0 0 0.2rem 0;
    }

    .sd-greeting-sub {
        font-size: 0.87rem;
        color: #5C6B63;
        margin: 0;
    }

    /* Kartu Status Pendaftaran */
    .sd-status-card {
        background: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-left: 4px solid #097A4A;
        border-radius: 14px;
        padding: 1.35rem 1.5rem;
        margin-bottom: 1.15rem;
    }

    .sd-status-card.tone-yellow {
        border-left-color: #D97706;
        background: #FFFDF8;
    }

    .sd-status-card.tone-red {
        border-left-color: #DC2626;
        background: #FFF9F9;
    }

    .sd-status-card.tone-green {
        border-left-color: #097A4A;
        background: #F6FBF8;
    }

    .sd-status-title {
        font-size: 1.1rem;
        font-weight: 800;
        color: #132A1F;
        margin: 0.45rem 0 0.35rem 0;
        letter-spacing: -0.01em;
    }

    .sd-status-desc {
        font-size: 0.89rem;
        color: #46584E;
        line-height: 1.55;
        margin: 0;
        max-width: 680px;
    }

    .sd-wl-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 0.75rem;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        background: #E8F5EE;
        color: #085A34;
        font-size: 0.8rem;
        font-weight: 700;
    }

    /* Kartu Kelas yang Dipilih */
    .sd-card {
        background: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-radius: 14px;
        padding: 1.25rem 1.5rem;
        margin-bottom: 1.15rem;
    }

    .sd-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 1rem;
    }

    .sd-card-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.95rem;
        font-weight: 800;
        color: #132A1F;
        margin: 0;
    }

    .sd-card-title i {
        color: #097A4A;
        font-size: 1rem;
    }

    .sd-class-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
    }

    .sd-class-field {
        background: #F8FBF9;
        border: 1px solid #E6F0EA;
        border-radius: 10px;
        padding: 0.8rem 1rem;
    }

    .sd-field-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748B;
        margin-bottom: 0.25rem;
    }

    .sd-field-val {
        font-size: 0.94rem;
        font-weight: 700;
        color: #132A1F;
        line-height: 1.35;
    }

    /* Progress Perjalanan Pendaftaran (6 Tahap) */
    .sd-stepper {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 0.5rem;
        position: relative;
        padding-top: 0.25rem;
    }

    .sd-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 0.5rem;
        position: relative;
    }

    .sd-step:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 18px;
        left: calc(50% + 20px);
        right: calc(-50% + 20px);
        height: 2px;
        background: #E2ECE6;
        z-index: 0;
    }

    .sd-step.is-done:not(:last-child)::after {
        background: #097A4A;
    }

    .sd-step-circle {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.85rem;
        border: 2px solid #D5E2DA;
        background: #F8FAF9;
        color: #64748B;
        position: relative;
        z-index: 1;
    }

    .sd-step.is-done .sd-step-circle {
        background: #097A4A;
        border-color: #097A4A;
        color: #FFFFFF;
    }

    .sd-step.is-current .sd-step-circle {
        background: #FEF3C7;
        border-color: #D97706;
        color: #B45309;
        box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.14);
    }

    .sd-step.is-error .sd-step-circle {
        background: #FEE2E2;
        border-color: #DC2626;
        color: #B91C1C;
    }

    .sd-step-label {
        font-size: 0.79rem;
        font-weight: 600;
        color: #64748B;
        line-height: 1.3;
    }

    .sd-step.is-done .sd-step-label {
        color: #085A34;
    }

    .sd-step.is-current .sd-step-label {
        color: #B45309;
        font-weight: 700;
    }

    .sd-step.is-error .sd-step-label {
        color: #B91C1C;
        font-weight: 700;
    }

    .sd-stepper-note {
        margin-top: 1rem;
        padding-top: 0.85rem;
        border-top: 1px solid #ECF3EE;
        font-size: 0.83rem;
        color: #4D5E55;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Informasi Singkat Relevan */
    .sd-info-strip {
        background: #F4FAF6;
        border: 1px solid #D6EADF;
        border-radius: 12px;
        padding: 0.95rem 1.2rem;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.85rem;
        color: #244032;
        line-height: 1.55;
    }

    .sd-info-strip i {
        color: #097A4A;
        font-size: 1rem;
        margin-top: 2px;
        flex-shrink: 0;
    }

    @media (max-width: 767.98px) {
        .sd-status-card,
        .sd-card {
            padding: 1.1rem 1.15rem;
        }

        .sd-class-grid {
            grid-template-columns: 1fr;
            gap: 0.65rem;
        }

        .sd-stepper {
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem 0.5rem;
        }

        .sd-step:not(:last-child)::after {
            display: none;
        }
    }
</style>
@endpush

@section('content')
    @php
        $hasPendingOffer = isset($latestOffer) && $latestOffer && $latestOffer->status_penawaran === 'Menunggu Respons Siswa';
        $isOfferClosed = !empty($offerIsClosed);
        $statusAlurAktif = ($pendaftaran && \Illuminate\Support\Facades\Schema::hasColumn('pendaftarans', 'status_alur'))
            ? $pendaftaran->status_alur
            : null;

        $isCancelled = $stateKey === 'dibatalkan_oleh_siswa'
            || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA;
        $isKedaluwarsa = $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_KEDALUWARSA;
        $isWaitingOpenStrict = $stateKey === 'menunggu_pembukaan_kelas'
            || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS;
        $isWaitingChoice = !$isWaitingOpenStrict && !$isCancelled && !$isKedaluwarsa && (
            $stateKey === 'menunggu_keputusan_siswa'
            || $hasPendingOffer
            || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM
        );

        $batasPilihanLabel = ($pendaftaran && $pendaftaran->batas_waktu_pilihan_at)
            ? ' Batas waktu memilih: ' . $pendaftaran->batas_waktu_pilihan_at->format('d M Y, H.i') . ' WITA.'
            : '';
        $batasDpLabel = ($pendaftaran && $pendaftaran->batas_waktu_dp_at)
            ? ' Batas waktu bayar DP: ' . $pendaftaran->batas_waktu_dp_at->format('d M Y, H.i') . ' WITA.'
            : '';

        // 1. Kartu Status Pendaftaran (100% dinamis, tombol perubahan jadwal hanya muncul jika berhak memilih ABC)
        if ($isCancelled) {
            $statusBox = [
                'tone' => 'red',
                'badge' => 'Dibatalkan oleh Siswa',
                'judul' => 'Pendaftaranmu telah dibatalkan',
                'pesan' => 'Data pendaftaran tetap tersimpan sebagai riwayat. Kamu dapat mendaftar kembali kapan saja jika ingin bergabung lagi.',
                'cta_label' => 'Daftar Baru',
                'cta_url' => route('pendaftaran'),
            ];
            $infoSingkat = 'Jika pembatalan terjadi secara tidak sengaja, silakan lakukan pendaftaran baru atau hubungi Admin IEC.';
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
            $infoSingkat = 'Status kedaluwarsa tidak menghapus riwayat pendaftaranmu. Hubungi Admin IEC bila memerlukan bantuan lebih lanjut.';
        } elseif ($isOfferClosed) {
            $statusBox = [
                'tone' => 'red',
                'badge' => 'Penawaran Ditutup',
                'judul' => 'Batas penawaran jadwal telah tercapai',
                'pesan' => 'Jika masih ingin bergabung, kamu dapat melakukan pendaftaran ulang melalui halaman Penawaran Jadwal.',
                'cta_label' => 'Buka Penawaran Jadwal',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
            $infoSingkat = 'Pendaftaran ulang memungkinkan kamu memilih jadwal baru yang tersedia di IEC.';
        } elseif ($stateKey === 'belum_mendaftar') {
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Belum Mendaftar',
                'judul' => 'Lengkapi formulir pendaftaran terlebih dahulu',
                'pesan' => 'Akunmu sudah aktif. Silakan isi formulir pendaftaran untuk memilih jadwal dan memulai proses di IEC.',
                'cta_label' => 'Isi Formulir Pendaftaran',
                'cta_url' => route('pendaftaran'),
            ];
            $infoSingkat = 'Pastikan nomor WhatsApp dan email yang kamu masukkan aktif agar kabar dari IEC selalu sampai tepat waktu.';
        } elseif ($isWaitingChoice) {
            $kelasAutoNote = (!empty($isAutoLevelBeginner) && $kelompokKelas !== 'Belum ditentukan')
                ? 'Sistem telah menempatkanmu di ' . $kelompokKelas . ', namun jadwal pilihan awalmu belum dapat dibuka. '
                : 'Jadwal awalmu belum dibuka. ';
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pilihan Jadwal',
                'judul' => 'Jadwal pilihanmu belum tersedia — pilih Opsi A, B, atau C',
                'pesan' => $kelasAutoNote . 'Silakan buka halaman Penawaran Jadwal untuk memilih jadwal aktif lain (Opsi A), menunggu kelas dibuka tanpa DP (Opsi B), atau membatalkan pendaftaran (Opsi C).' . $batasPilihanLabel,
                'cta_label' => 'Pilih Jadwal',
                'cta_url' => route('siswa.penawaran-jadwal'),
            ];
            $infoSingkat = 'Tentukan pilihanmu sebelum batas waktu berakhir agar pendaftaran tidak menjadi kedaluwarsa.';
        } elseif ($stateKey === 'menunggu_konfirmasi_owner' || (!empty($isAutoLevelBeginner) && !$hasOwnerPlacement && !$isWaitingOpenStrict && !$isWaitingChoice && !$isCancelled && !$isKedaluwarsa && !$isPlaced)) {
            // Siswa baru (Belum pernah kursus): JANGAN tampilkan "Menunggu Penentuan Kelas"
            $statusBox = [
                'tone' => 'green',
                'badge' => 'Menunggu Konfirmasi Owner',
                'judul' => 'Kelas & Level 1 sudah ditentukan sistem — menunggu konfirmasi Owner',
                'pesan' => 'Karena kamu belum pernah kursus sebelumnya, sistem otomatis menetapkan kelas ' . ($kelompokKelas !== 'Belum ditentukan' ? $kelompokKelas : 'Level 1') . ' sesuai jenjang pendidikanmu. Jadwal pilihanmu tersedia dan sedang menunggu konfirmasi Owner IEC sebelum pembayaran DP.',
                'cta_label' => null,
                'cta_url' => null,
            ];
            $infoSingkat = 'Level 1 sudah ditetapkan otomatis oleh sistem. Owner IEC hanya mengonfirmasi kelas & jadwalmu, lalu kamu akan mendapat kabar lewat WhatsApp dan Notifikasi untuk pembayaran DP.';
        } elseif ($isWaitingOpenStrict) {
            // Sudah memilih opsi B -> tampilkan info menunggu pembukaan kelas, JANGAN tampilkan tombol penawaran berulang
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pembukaan Kelas',
                'judul' => 'Kelas pilihanmu belum dibuka',
                'pesan' => 'Kelas pilihanmu belum dibuka. Kamu belum perlu bayar DP. Kami akan mengabari lewat WhatsApp dan Notifikasi.',
                'cta_label' => null,
                'cta_url' => null,
            ];
            $infoSingkat = 'Begitu kelas pilihanmu resmi dibuka oleh Owner IEC, kamu akan menerima notifikasi WhatsApp dan pemberitahuan di akun ini untuk melanjutkan pembayaran DP.';
        } elseif ($stateKey === 'perlu_perbaikan_pembayaran') {
            $statusBox = [
                'tone' => 'red',
                'badge' => 'Perlu Perbaikan Pembayaran',
                'judul' => 'Bukti pembayaranmu perlu diperbaiki',
                'pesan' => 'Periksa catatan dari Admin IEC dan unggah ulang bukti pembayaran yang jelas.',
                'cta_label' => 'Perbaiki Pembayaran',
                'cta_url' => route('siswa.pembayaran'),
            ];
            $infoSingkat = 'Pastikan nominal dan foto bukti transfer atau pembayaran tunai terlihat jelas agar verifikasi Admin berjalan cepat.';
        } elseif ($stateKey === 'menunggu_pembayaran' || $statusAlurAktif === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_DP) {
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pembayaran DP',
                'judul' => 'Selesaikan pembayaran biaya kursus',
                'pesan' => 'Jadwal kelasmu sudah siap. Kamu dapat memilih Bayar DP (' . $nominalDpFormatted . ') atau Bayar Lunas melalui QRIS atau Tunai.' . $batasDpLabel,
                'cta_label' => 'Lanjut Pembayaran',
                'cta_url' => route('siswa.pembayaran'),
            ];
            $infoSingkat = 'Setelah pembayaran diverifikasi oleh Admin IEC, kamu akan otomatis masuk ke daftar Waiting List resmi.';
        } elseif ($stateKey === 'menunggu_verifikasi_pembayaran') {
            $statusBox = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Verifikasi Pembayaran',
                'judul' => 'Bukti pembayaranmu sedang diperiksa Admin',
                'pesan' => 'Bukti pembayaran Anda sedang diperiksa oleh Admin IEC. Kabar akan datang lewat WhatsApp dan Notifikasi.',
                'cta_label' => null,
                'cta_url' => null,
            ];
            $infoSingkat = 'Kamu tidak perlu mengunggah ulang bukti pembayaran selama status masih dalam pemeriksaan Admin.';
        } elseif ($stateKey === 'menunggu_waiting_list') {
            $statusBox = [
                'tone' => 'green',
                'badge' => 'DP Terverifikasi',
                'judul' => 'Pembayaranmu sudah diverifikasi — kamu berada di Waiting List',
                'pesan' => 'Menunggu dalam Waiting List. Kabar penempatan kelas akan datang lewat WhatsApp dan Notifikasi.',
                'cta_label' => null,
                'cta_url' => null,
            ];
            $infoSingkat = 'Detail status antrean dapat dilihat kapan saja pada menu Status Waiting List atau Posisi Antrean di sidebar.';
        } elseif ($stateKey === 'menunggu_konfirmasi') {
            $statusBox = [
                'tone' => 'green',
                'badge' => 'Sudah Ditempatkan',
                'judul' => 'Kelasmu sudah siap — silakan konfirmasi keikutsertaan',
                'pesan' => 'Konfirmasikan kesediaanmu agar kamu resmi tercatat sebagai peserta kelas ini.',
                'cta_label' => 'Konfirmasi Keikutsertaan',
                'cta_url' => route('siswa.konfirmasi'),
            ];
            $infoSingkat = 'Periksa kembali jadwal belajarmu di atas sebelum menekan tombol konfirmasi keikutsertaan.';
        } elseif ($stateKey === 'sudah_dikonfirmasi') {
            $statusBox = [
                'tone' => 'green',
                'badge' => 'Sudah dikonfirmasi',
                'judul' => 'Selamat! Pendaftaran dan konfirmasimu sudah selesai',
                'pesan' => 'Kamu sudah resmi terdaftar di kelas. Periksa detail jadwal belajarmu kapan saja di menu Informasi Kelas.',
                'cta_label' => 'Lihat Informasi Kelas',
                'cta_url' => route('siswa.informasi-kelas'),
            ];
            $infoSingkat = 'Jika masih ada sisa pelunasan biaya kursus, kamu dapat mengeceknya sewaktu-waktu di menu Pembayaran DP.';
        } else {
            if (!empty($isPriorCourse)) {
                $statusBox = [
                    'tone' => 'yellow',
                    'badge' => 'Menunggu Tes Penempatan & Keputusan Owner',
                    'judul' => 'Proses tes penempatan offline & keputusan Owner',
                    'pesan' => 'Karena kamu pernah mengikuti kursus bahasa Inggris sebelumnya, ikuti tes penempatan secara offline. Owner IEC akan mengevaluasi hasil tesmu untuk menentukan kategori kelas dan level yang sesuai.',
                    'cta_label' => null,
                    'cta_url' => null,
                ];
                $infoSingkat = 'Siswa yang pernah kursus tidak otomatis ditempatkan di Level 1. Hasil penentuan kelas oleh Owner akan tampil di halaman ini dan dikirim melalui notifikasi.';
            } else {
                $statusBox = [
                    'tone' => 'yellow',
                    'badge' => 'Menunggu Konfirmasi Owner',
                    'judul' => 'Pendaftaranmu sedang diproses oleh Owner IEC',
                    'pesan' => 'Kabar akan datang lewat WhatsApp dan Notifikasi, jadi kamu tidak perlu melakukan apa-apa dulu.',
                    'cta_label' => null,
                    'cta_url' => null,
                ];
                $infoSingkat = 'Setelah Owner mengonfirmasi kelas dan jadwalmu, langkah berikutnya akan otomatis muncul pada dashboard ini.';
            }
        }

        // 2. Data Kartu Kelas yang Dipilih (Jenis Kelas, Level, Jadwal — 100% dinamis dari DB)
        $jenisTampil = ($jenisKelas && $jenisKelas !== 'Belum ditentukan') ? $jenisKelas : 'Belum ditentukan';
        $levelTampil = ($levelKelas && $levelKelas !== 'Belum ditentukan') ? $levelKelas : 'Belum ditentukan';
        $jadwalTampil = ($jadwalPembelajaran && $jadwalPembelajaran !== 'Belum ditentukan')
            ? $jadwalPembelajaran
            : ($preferensiJadwalAwal ?: 'Belum ditentukan');
        $isJadwalFinal = $isPlaced
            || (!$isWaitingOpenStrict && !$isWaitingChoice && !$isCancelled && !$isKedaluwarsa && $hasOwnerPlacement && $pendaftaran && $pendaftaran->kelas_id);

        // 3. Progress 6 Tahapan Pendaftaran (jangan tandai selesai bila proses belum selesai!)
        $step1 = $pendaftaran ? 'done' : 'current';

        if (!$pendaftaran) {
            $step2 = 'pending';
        } elseif ($isCancelled || ($isKedaluwarsa && !($pendaftaran->sumber_dp_pembukaan_kelas ?? false))) {
            $step2 = 'error';
        } elseif ($isWaitingChoice) {
            $step2 = 'current';
        } elseif ($hasOwnerPlacement || $isPlaced || $isWaitingOpenStrict) {
            $step2 = 'done';
        } else {
            $step2 = 'current';
        }

        $isPaymentDone = !empty($hasVerifiedDp)
            || in_array($stateKey, ['menunggu_waiting_list', 'menunggu_konfirmasi', 'sudah_dikonfirmasi'], true)
            || $isPlaced;

        if (!$pendaftaran || $isCancelled || $step2 !== 'done' || $isWaitingOpenStrict) {
            $step3 = 'pending';
        } elseif ($isPaymentDone) {
            $step3 = 'done';
        } elseif ($stateKey === 'perlu_perbaikan_pembayaran' || ($isKedaluwarsa && ($pendaftaran->sumber_dp_pembukaan_kelas ?? false))) {
            $step3 = 'error';
        } else {
            $step3 = 'current';
        }

        if ($isPlaced) {
            $step4 = 'done';
        } elseif ($isInWaitingList) {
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
            ['label' => 'Waiting List', 'state' => $step4],
            ['label' => 'Penempatan', 'state' => $step5],
            ['label' => 'Konfirmasi', 'state' => $step6],
        ];
    @endphp

    <!-- 1. Sapaan Siswa -->
    <div class="sd-greeting-wrap">
        <h1 class="sd-greeting">Halo, {{ $namaSiswa }}!</h1>
        <p class="sd-greeting-sub">Ringkasan status pendaftaran dan kelas belajarmu di International English Course.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- 2. Kartu Status Pendaftaran -->
    <div class="sd-status-card tone-{{ $statusBox['tone'] }}">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div class="flex-grow-1">
                <div>
                    @include('partials.status-badge', ['status' => $statusBox['badge'], 'tone' => $statusBox['tone'], 'size' => 'sm'])
                </div>
                <h2 class="sd-status-title">{{ $statusBox['judul'] }}</h2>
                <p class="sd-status-desc">{{ $statusBox['pesan'] }}</p>

                {{-- Tampilkan posisi waiting list HANYA jika resmi masuk waiting list dan data posisinya tersedia --}}
                @if($isInWaitingList && $queuePosition !== null && $queueTotal > 0)
                    <div class="sd-wl-pill">
                        <i class="bi bi-list-ol" aria-hidden="true"></i>
                        <span>Posisi Waiting List: {{ $queuePosition }} dari {{ $queueTotal }}</span>
                    </div>
                @endif
            </div>

            @if(!empty($statusBox['cta_label']) && !empty($statusBox['cta_url']))
                <a href="{{ $statusBox['cta_url'] }}" class="btn btn-iec px-4 py-2 fw-semibold align-self-center" style="border-radius: 10px; white-space: nowrap;">
                    {{ $statusBox['cta_label'] }}
                </a>
            @endif
        </div>
    </div>

    <!-- 3. Kartu Kelas yang Dipilih (Jenis Kelas, Level, Jadwal) -->
    <div class="sd-card">
        <div class="sd-card-head">
            <h3 class="sd-card-title">
                <i class="bi bi-book" aria-hidden="true"></i>
                <span>{{ $isJadwalFinal ? 'Kelas yang Ditetapkan' : 'Kelas yang Dipilih' }}</span>
            </h3>
            @if($isJadwalFinal)
                <span class="badge bg-success-subtle text-success fw-semibold" style="font-size: 0.75rem;">
                    Jadwal aktif
                </span>
            @elseif(!empty($isAutoLevelBeginner))
                <span class="badge bg-success-subtle text-success fw-semibold" style="font-size: 0.75rem;">
                    Level 1 otomatis sistem
                </span>
            @elseif($jadwalTampil !== 'Belum ditentukan')
                <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold" style="font-size: 0.75rem;">
                    Jadwal pilihan awal
                </span>
            @endif
        </div>

        <div class="sd-class-grid">
            <div class="sd-class-field">
                <div class="sd-field-label">Jenis Kelas</div>
                <div class="sd-field-val">{{ $jenisTampil }}</div>
            </div>
            <div class="sd-class-field">
                <div class="sd-field-label">Level</div>
                <div class="sd-field-val">{{ $levelTampil }}</div>
            </div>
            <div class="sd-class-field">
                <div class="sd-field-label">Jadwal</div>
                <div class="sd-field-val">{{ $jadwalTampil }}</div>
            </div>
        </div>
    </div>

    <!-- 4. Progress Perjalanan Pendaftaran (6 Tahap) -->
    <div class="sd-card">
        <div class="sd-card-head">
            <h3 class="sd-card-title">
                <i class="bi bi-signpost-split" aria-hidden="true"></i>
                <span>Progress Perjalanan Pendaftaran</span>
            </h3>
        </div>

        <div class="sd-stepper">
            @foreach($journeySteps as $idx => $step)
                <div class="sd-step is-{{ $step['state'] }}">
                    <div class="sd-step-circle">
                        @if($step['state'] === 'done')
                            <i class="bi bi-check-lg" aria-hidden="true"></i>
                        @elseif($step['state'] === 'error')
                            <i class="bi bi-exclamation-lg" aria-hidden="true"></i>
                        @else
                            {{ $idx + 1 }}
                        @endif
                    </div>
                    <div class="sd-step-label">{{ $step['label'] }}</div>
                </div>
            @endforeach
        </div>

        @if($isWaitingOpenStrict)
            <div class="sd-stepper-note">
                <i class="bi bi-hourglass-split text-warning" aria-hidden="true"></i>
                <span>Status saat ini: <strong>Menunggu pembukaan kelas</strong> (tahap pembayaran dan waiting list baru dimulai setelah kelas resmi dibuka).</span>
            </div>
        @endif
    </div>

    <!-- 5. Informasi Singkat Relevan -->
    <div class="sd-info-strip">
        <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
        <span>{{ $infoSingkat }}</span>
    </div>
@endsection
