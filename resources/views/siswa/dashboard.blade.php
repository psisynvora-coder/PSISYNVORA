@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa — International English Course')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .siswa-stat-value {
        font-size: 1.2rem;
        font-weight: 800;
        line-height: 1.25;
        margin-bottom: 6px;
    }

    .siswa-stat-value.tone-green { color: #097A4A; }
    .siswa-stat-value.tone-amber { color: #B45309; }
    .siswa-stat-value.tone-danger { color: #B42318; }
    .siswa-stat-value.tone-muted { color: #475467; }

    .siswa-placement-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .siswa-placement-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 9px 0;
        border-bottom: 1px solid #EAEFED;
        font-size: 0.88rem;
    }

    .siswa-placement-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .siswa-placement-label {
        color: #667085;
        font-weight: 500;
    }

    .siswa-placement-val {
        color: #162E24;
        font-weight: 700;
        text-align: right;
    }

    .siswa-msg-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 10px;
        background-color: #F8FAF9;
        border: 1px solid #E6EFEA;
    }

    .siswa-msg-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        flex-shrink: 0;
        margin-top: 6px;
    }

    .siswa-msg-dot.tone-green { background-color: #097A4A; }
    .siswa-msg-dot.tone-amber { background-color: #D97706; }
    .siswa-msg-dot.tone-danger { background-color: #B42318; }

    .siswa-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        padding-top: 14px;
        margin-top: 16px;
        border-top: 1px solid #EAEFED;
        font-size: 0.78rem;
        color: #667085;
    }

    .siswa-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .siswa-legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
    }
</style>
@endpush

@section('content')
    @php
        $hasPendingOffer = isset($latestOffer) && $latestOffer && $latestOffer->status_penawaran === 'Menunggu Respons Siswa';
        $isOfferClosed = !empty($offerIsClosed);

        // 6 Langkah Alur Pendaftaran:
        // 1. Daftar -> 2. Penempatan Owner -> 3. Pembayaran DP -> 4. Waiting List -> 5. Ditempatkan -> 6. Konfirmasi
        $flowSteps = [
            [
                'judul' => 'Daftar',
                'deskripsi' => 'Isi formulir & buat akun siswa.',
                'state' => $pendaftaran ? 'done' : 'current',
            ],
            [
                'judul' => 'Penempatan Owner',
                'deskripsi' => 'Owner menentukan kelas, level & jadwal.',
                'state' => ($hasOwnerPlacement || $isPlaced)
                    ? 'done'
                    : ($pendaftaran ? ($isOfferClosed ? 'error' : 'current') : 'pending'),
            ],
            [
                'judul' => 'Pembayaran DP',
                'deskripsi' => 'Bayar DP & tunggu verifikasi Admin.',
                'state' => ($isPaymentVerified || $isPlaced)
                    ? 'done'
                    : (($hasOwnerPlacement && !$isPlaced)
                        ? ($stateKey === 'perlu_perbaikan_pembayaran' ? 'error' : 'current')
                        : 'pending'),
            ],
            [
                'judul' => 'Waiting List',
                'deskripsi' => 'Resmi masuk antrean prioritas SAW.',
                'state' => $isPlaced
                    ? 'done'
                    : ($isInWaitingList ? 'current' : 'pending'),
            ],
            [
                'judul' => 'Ditempatkan',
                'deskripsi' => 'Admin menempatkan Anda ke kelas aktif.',
                'state' => $isPlaced ? 'done' : 'pending',
            ],
            [
                'judul' => 'Konfirmasi',
                'deskripsi' => 'Konfirmasi kesediaan mengikuti kelas.',
                'state' => ($isPlaced && $konfirmasi)
                    ? 'done'
                    : ($isPlaced ? 'current' : 'pending'),
            ],
        ];

        $doneCount = collect($flowSteps)->where('state', 'done')->count();
        $activeStepIndex = collect($flowSteps)->search(fn ($s) => in_array($s['state'], ['current', 'error'], true));
        $currentStepNumber = $activeStepIndex !== false ? ($activeStepIndex + 1) : 6;
        $progressPct = (int) round(($doneCount / count($flowSteps)) * 100);

        // Kartu "Langkah berikutnya untuk Anda" (1 tombol aksi utama sesuai status)
        $offeredSummary = ($hasPendingOffer && $latestOffer && $latestOffer->kelas)
            ? trim(($latestOffer->kelas->level ? $latestOffer->kelas->level->jenis_kelas . ' ' . $latestOffer->kelas->level->nama_level : 'Kelas')
                . ($latestOffer->kelas->jadwal ? ' • ' . $latestOffer->kelas->jadwal->deskripsi : ''))
            : null;

        if ($isOfferClosed) {
            $nextStep = [
                'tone' => 'red',
                'badge' => 'Ditutup - Batas Penawaran Tercapai',
                'judul' => 'Batas penawaran jadwal telah tercapai',
                'deskripsi' => 'Anda telah menolak 3 penawaran jadwal pada pendaftaran ini. Jika masih ingin bergabung, Anda dapat melakukan pendaftaran ulang.',
                'cta_label' => 'Lihat Penawaran & Daftar Ulang',
                'cta_url' => route('siswa.penawaran-jadwal'),
                'cta_icon' => 'bi-arrow-repeat',
            ];
        } elseif ($hasPendingOffer) {
            $nextStep = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Persetujuan Siswa',
                'judul' => 'Owner menawarkan kelas: ' . ($offeredSummary ?: 'Penawaran Jadwal Baru'),
                'deskripsi' => 'Periksa detail kelas dan jadwal yang ditawarkan Owner. Anda wajib menyetujui penawaran ini terlebih dahulu sebelum dapat melakukan pembayaran DP.',
                'cta_label' => 'Tinjau & Setujui Penawaran',
                'cta_url' => route('siswa.penawaran-jadwal'),
                'cta_icon' => 'bi-calendar2-check',
            ];
        } elseif ($stateKey === 'belum_mendaftar') {
            $nextStep = [
                'tone' => 'yellow',
                'badge' => 'Belum Mendaftar',
                'judul' => 'Lengkapi formulir pendaftaran terlebih dahulu',
                'deskripsi' => 'Akun Anda sudah aktif, namun data pendaftaran kursus belum tercatat. Silakan isi formulir pendaftaran.',
                'cta_label' => 'Isi Formulir Pendaftaran',
                'cta_url' => route('pendaftaran'),
                'cta_icon' => 'bi-pencil-square',
            ];
        } elseif (!empty($offerIsCancelled) || in_array($stateKey, ['menunggu_penempatan_owner', 'pendaftaran_berhasil', 'menunggu_penempatan'], true)) {
            $nextStep = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Keputusan Owner',
                'judul' => 'Menunggu penawaran kelas dan jadwal dari Owner IEC',
                'deskripsi' => 'Pilihan kelas dan jadwal saat pendaftaran hanya merupakan preferensi awal (belum pasti). Owner IEC akan menentukan penawaran kelas berdasarkan ketersediaan kuota dan aturan IEC.',
                'cta_label' => 'Lihat Status Penawaran',
                'cta_url' => route('siswa.penawaran-jadwal'),
                'cta_icon' => 'bi-calendar-event',
            ];
        } elseif ($stateKey === 'menunggu_pembayaran') {
            $nextStep = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Pembayaran DP',
                'judul' => 'Penawaran Disetujui — Selesaikan pembayaran DP sebesar ' . $nominalDpFormatted,
                'deskripsi' => 'Anda telah menyetujui penawaran kelas dari Owner. Silakan selesaikan pembayaran DP via QRIS atau Tunai lalu unggah bukti pembayaran agar diverifikasi Admin IEC.',
                'cta_label' => 'Bayar DP Sekarang',
                'cta_url' => route('siswa.pembayaran'),
                'cta_icon' => 'bi-wallet2',
            ];
        } elseif ($stateKey === 'perlu_perbaikan_pembayaran') {
            $nextStep = [
                'tone' => 'red',
                'badge' => 'Perlu Perbaikan',
                'judul' => 'Unggah ulang bukti pembayaran DP Anda',
                'deskripsi' => 'Admin meminta perbaikan pada bukti pembayaran sebelumnya. Periksa catatan Admin dan kirim ulang foto bukti yang jelas.',
                'cta_label' => 'Perbaiki Bukti Pembayaran',
                'cta_url' => route('siswa.pembayaran'),
                'cta_icon' => 'bi-exclamation-triangle',
            ];
        } elseif ($stateKey === 'menunggu_verifikasi_pembayaran') {
            $nextStep = [
                'tone' => 'yellow',
                'badge' => 'Menunggu Verifikasi DP',
                'judul' => 'Bukti pembayaran DP sedang diperiksa Admin IEC',
                'deskripsi' => 'Anda tidak perlu mengirim ulang bukti. Setelah diverifikasi valid oleh Admin, Anda akan otomatis masuk waiting list resmi.',
                'cta_label' => 'Lihat Status Pembayaran',
                'cta_url' => route('siswa.pembayaran'),
                'cta_icon' => 'bi-receipt',
            ];
        } elseif ($stateKey === 'menunggu_waiting_list') {
            $nextStep = [
                'tone' => 'blue',
                'badge' => 'DP Terverifikasi',
                'judul' => 'DP Terverifikasi — Anda resmi terdaftar di Waiting List IEC',
                'deskripsi' => 'Pembayaran DP sudah terverifikasi. Pantau posisi antrean pribadi Anda secara berkala sampai jadwal penempatan kelas dibuka.',
                'cta_label' => 'Lihat Posisi Antrean',
                'cta_url' => route('siswa.posisi-antrean'),
                'cta_icon' => 'bi-list-ol',
            ];
        } elseif ($stateKey === 'menunggu_konfirmasi') {
            $nextStep = [
                'tone' => 'green',
                'badge' => 'Ditempatkan',
                'judul' => 'Anda sudah ditempatkan di kelas! Segera konfirmasi',
                'deskripsi' => 'Silakan periksa jadwal kelompok kelas Anda dan pilih "Bersedia" atau "Tidak Bersedia" agar kursi Anda segera dipastikan.',
                'cta_label' => 'Konfirmasi Keikutsertaan',
                'cta_url' => route('siswa.konfirmasi'),
                'cta_icon' => 'bi-check2-circle',
            ];
        } else {
            $nextStep = [
                'tone' => 'green',
                'badge' => 'Dikonfirmasi',
                'judul' => 'Seluruh tahapan pendaftaran Anda telah selesai',
                'deskripsi' => 'Konfirmasi keikutsertaan Anda sudah tercatat. Anda dapat melihat detail jadwal dan informasi kelas kapan saja.',
                'cta_label' => 'Lihat Informasi Kelas',
                'cta_url' => route('siswa.informasi-kelas'),
                'cta_icon' => 'bi-book',
            ];
        }
    @endphp

    <!-- 1. Banner Selamat Datang -->
    <div class="iec-banner">
        <h1>Selamat datang, {{ $namaSiswa }}!</h1>
        <p>Pantau status pendaftaran, pembayaran DP, dan informasi kelas IEC dengan mudah.</p>
    </div>

    <!-- 2. Kartu Langkah Berikutnya untuk Anda (1 Tombol Aksi Utama) -->
    <div class="iec-next-step-card tone-{{ $nextStep['tone'] }} mb-4">
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <span class="iec-next-step-kicker mb-0">Langkah berikutnya untuk Anda</span>
                @include('partials.status-badge', ['status' => $nextStep['badge'], 'size' => 'sm'])
            </div>
            <div class="iec-next-step-title">{{ $nextStep['judul'] }}</div>
            <p class="iec-next-step-desc">{{ $nextStep['deskripsi'] }}</p>
        </div>
        <div class="flex-shrink-0">
            <a href="{{ $nextStep['cta_url'] }}" class="btn btn-iec px-4 py-2 d-inline-flex align-items-center justify-content-center gap-2">
                <i class="bi {{ $nextStep['cta_icon'] }}" aria-hidden="true"></i>
                <span>{{ $nextStep['cta_label'] }}</span>
            </a>
        </div>
    </div>

    <!-- 3. Stepper / Progress Bar Alur Pendaftaran (6 Langkah) -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="iec-card-title mb-0">Alur Pendaftaran Anda</div>
            <span class="text-iec-muted fw-semibold" style="font-size: 0.82rem;">
                @if($doneCount === count($flowSteps))
                    Selesai (6 dari 6 tahap)
                @else
                    Tahap {{ $currentStepNumber }} dari {{ count($flowSteps) }}
                @endif
            </span>
        </div>

        <div class="iec-bar-track-sm mb-3" role="progressbar" aria-valuenow="{{ $progressPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres pendaftaran">
            <div class="iec-bar-fill" style="width: {{ max(8, $progressPct) }}%;"></div>
        </div>

        <div class="iec-flow-grid">
            @foreach($flowSteps as $idx => $step)
                <div class="iec-flow-item is-{{ $step['state'] }}">
                    <div class="iec-flow-top">
                        <span class="iec-flow-num">
                            @if($step['state'] === 'done')
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                            @elseif($step['state'] === 'error')
                                <i class="bi bi-exclamation-lg" aria-hidden="true"></i>
                            @else
                                {{ $idx + 1 }}
                            @endif
                        </span>
                        @if($step['state'] === 'current')
                            <span class="iec-flow-now-tag">Saat ini</span>
                        @elseif($step['state'] === 'error')
                            <span class="iec-flow-now-tag">Perlu aksi</span>
                        @endif
                    </div>
                    <div>
                        <div class="iec-flow-title">{{ $step['judul'] }}</div>
                        <p class="iec-flow-desc">{{ $step['deskripsi'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="siswa-legend">
            <span class="siswa-legend-item">
                <span class="siswa-legend-dot" style="background-color: #097A4A;"></span>
                Selesai
            </span>
            <span class="siswa-legend-item">
                <span class="siswa-legend-dot" style="background-color: #F59E0B;"></span>
                Sedang berlangsung
            </span>
            <span class="siswa-legend-item">
                <span class="siswa-legend-dot" style="background-color: #B42318;"></span>
                Perlu perbaikan / tindakan
            </span>
            <span class="siswa-legend-item">
                <span class="siswa-legend-dot" style="background-color: #CBD5E1;"></span>
                Belum dimulai
            </span>
        </div>
    </div>

    <!-- 4. Empat Kartu Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">STATUS PENDAFTARAN</div>
                <div class="mb-2">
                    @include('partials.status-badge', ['status' => $statusPendaftaran])
                </div>
                <div class="iec-stat-sub">{{ $statusPendaftaranSub }}</div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">POSISI ANTREAN</div>
                <div class="siswa-stat-value tone-{{ $posisiAntreanTone }}">{{ $posisiAntrean }}</div>
                <div class="iec-stat-sub">{{ $posisiAntreanSub }}</div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                @if(!$hasOwnerPlacement && !$isPlaced)
                    <div class="iec-stat-label">PILIHAN KELAS DAN JADWAL ANDA</div>
                    <div class="siswa-stat-value tone-muted">{{ !empty($preferensiJadwalAwal) ? $preferensiJadwalAwal : 'Belum ditentukan' }}</div>
                    <div class="iec-stat-sub">Preferensi awal (belum pasti) — menunggu keputusan Owner IEC</div>
                @else
                    <div class="iec-stat-label">KELOMPOK KELAS</div>
                    <div class="siswa-stat-value tone-{{ $kelompokKelasTone }}">{{ $kelompokKelas }}</div>
                    <div class="iec-stat-sub">{{ $kelompokKelasSub }}</div>
                @endif
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">KONFIRMASI KEIKUTSERTAAN</div>
                <div class="mb-2">
                    @include('partials.status-badge', ['status' => $statusKonfirmasi])
                </div>
                <div class="iec-stat-sub">{{ $statusKonfirmasiSub }}</div>
            </div>
        </div>
    </div>

    <!-- 5. Informasi Penempatan & Informasi untuk Anda -->
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="iec-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="iec-card-title mb-0">Informasi Penempatan</div>
                        @if($isPlaced && $penempatanDetail)
                            @include('partials.status-badge', ['status' => 'Sudah Ditempatkan', 'tone' => 'green', 'size' => 'sm'])
                        @elseif($stateKey === 'belum_mendaftar')
                            @include('partials.status-badge', ['status' => 'Belum Mendaftar', 'tone' => 'gray', 'size' => 'sm'])
                        @elseif($hasPendingOffer)
                            @include('partials.status-badge', ['status' => 'Menunggu Persetujuan Siswa', 'tone' => 'yellow', 'size' => 'sm'])
                        @elseif(!$hasOwnerPlacement)
                            @include('partials.status-badge', ['status' => 'Menunggu Keputusan Owner', 'tone' => 'yellow', 'size' => 'sm'])
                        @else
                            @include('partials.status-badge', ['status' => 'Penawaran Disetujui', 'tone' => 'green', 'size' => 'sm'])
                        @endif
                    </div>

                    @if($isPlaced && $penempatanDetail)
                        <div class="siswa-placement-list">
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Jenis Kelas</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['jenis_kelas'] }}</span>
                            </div>
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Level Kelas</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['level_kelas'] }}</span>
                            </div>
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Hari Pembelajaran</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['hari'] }}</span>
                            </div>
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Jam Pembelajaran</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['jam'] }}</span>
                            </div>
                            <div class="siswa-placement-row">
                                <span class="siswa-placement-label">Kelompok Kelas</span>
                                <span class="siswa-placement-val">{{ $penempatanDetail['kelompok'] }} (Maks. {{ $penempatanDetail['kuota'] }} siswa)</span>
                            </div>
                        </div>
                    @elseif($stateKey === 'belum_mendaftar')
                        <p class="mb-0" style="font-size: 0.9rem; line-height: 1.7; color: #344054;">
                            Data pendaftaran kursus Anda belum tercatat. Silakan klik tombol <strong>Isi Formulir Pendaftaran</strong> di atas agar Owner IEC dapat mengevaluasi penempatan kelas Anda.
                        </p>
                    @elseif($hasPendingOffer && $offeredSummary)
                        <p class="mb-2" style="font-size: 0.9rem; line-height: 1.7; color: #344054;">
                            Owner IEC telah mengirimkan penawaran kelas: <strong>{{ $offeredSummary }}</strong>.
                        </p>
                        <p class="mb-0 text-iec-muted" style="font-size: 0.85rem; line-height: 1.6;">
                            Silakan buka halaman <strong>Penawaran Jadwal</strong> untuk menyetujui penawaran terlebih dahulu sebelum melakukan pembayaran DP.
                        </p>
                    @elseif(!$hasOwnerPlacement)
                        <p class="mb-0" style="font-size: 0.9rem; line-height: 1.7; color: #344054;">
                            Pilihan kelas dan jadwal saat pendaftaran hanya merupakan preferensi awal (belum pasti). Owner IEC akan menentukan penawaran kelas berdasarkan ketersediaan kuota dan aturan IEC.
                        </p>
                    @else
                        <p class="mb-0" style="font-size: 0.9rem; line-height: 1.7; color: #344054;">
                            Penawaran kelas dan jadwal dari Owner IEC telah Anda setujui ({{ $kelompokKelas }} • {{ $jadwalPembelajaran }}).
                        </p>
                    @endif
                </div>

                @if($isPlaced && !$konfirmasi)
                    <div class="mt-3 pt-3 border-top" style="border-color: #EAEFED !important;">
                        <a href="{{ route('siswa.konfirmasi') }}" class="btn btn-iec btn-sm px-3">
                            Lakukan Konfirmasi Keikutsertaan
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="iec-card h-100">
                <div class="iec-card-title">Informasi untuk Anda</div>
                <div class="d-flex flex-column gap-2">
                    @foreach($informasiSiswa as $info)
                        @php
                            $msgIcon = $info['tone'] === 'green'
                                ? 'bi-check-circle-fill text-iec'
                                : ($info['tone'] === 'danger' ? 'bi-exclamation-triangle-fill text-iec-danger' : 'bi-clock-fill text-iec-amber');
                        @endphp
                        <div class="siswa-msg-item">
                            <i class="bi {{ $msgIcon }} mt-1 flex-shrink-0" aria-hidden="true"></i>
                            <div>
                                <div class="fw-bold mb-1" style="font-size: 0.92rem; color: #162E24;">{{ $info['judul'] }}</div>
                                <div class="text-iec-muted" style="font-size: 0.88rem; line-height: 1.55;">{{ $info['pesan'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
