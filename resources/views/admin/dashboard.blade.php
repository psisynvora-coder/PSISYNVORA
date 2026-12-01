@extends('layouts.dashboard')

@section('title', 'Dashboard Admin — International English Course')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@push('styles')
<style>
    .adm-banner {
        background: linear-gradient(135deg, #097A4A 0%, #07613B 100%);
        color: #FFFFFF;
        border-radius: 14px;
        padding: 24px 28px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .adm-banner h1 {
        font-size: 1.65rem;
        font-weight: 800;
        margin: 0 0 5px 0;
        letter-spacing: -0.02em;
    }

    .adm-banner p {
        margin: 0;
        font-size: 0.9rem;
        color: rgba(255, 255, 255, 0.9);
    }

    .adm-banner-art {
        width: 78px;
        height: 58px;
        flex-shrink: 0;
    }

    /* 4 Tinted Summary Cards */
    .adm-stat-card {
        border-radius: 14px;
        padding: 18px 20px;
        height: 100%;
        display: flex;
        align-items: flex-start;
        gap: 14px;
        border: 1px solid transparent;
    }

    .adm-stat-card.tone-green {
        background-color: #EDF7F1;
        border-color: #D7ECDF;
    }

    .adm-stat-card.tone-amber {
        background-color: #FEF7E6;
        border-color: #F6E2B3;
    }

    .adm-stat-card.tone-mint {
        background-color: #EAF6F0;
        border-color: #D2E9DC;
    }

    .adm-stat-card.tone-blue {
        background-color: #EDF4FB;
        border-color: #D4E4F5;
    }

    .adm-stat-icon {
        font-size: 1.55rem;
        line-height: 1;
        margin-top: 2px;
        flex-shrink: 0;
    }

    .adm-stat-card.tone-green .adm-stat-icon,
    .adm-stat-card.tone-mint .adm-stat-icon {
        color: #097A4A;
    }

    .adm-stat-card.tone-amber .adm-stat-icon {
        color: #B7791F;
    }

    .adm-stat-card.tone-blue .adm-stat-icon {
        color: #1D5FA7;
    }

    .adm-stat-title {
        font-size: 0.84rem;
        font-weight: 700;
        color: #162E24;
        margin-bottom: 4px;
    }

    .adm-stat-num {
        font-size: 1.8rem;
        font-weight: 800;
        line-height: 1.1;
        margin-bottom: 4px;
    }

    .adm-stat-card.tone-green .adm-stat-num,
    .adm-stat-card.tone-mint .adm-stat-num {
        color: #085A34;
    }

    .adm-stat-card.tone-amber .adm-stat-num {
        color: #B4690E;
    }

    .adm-stat-card.tone-blue .adm-stat-num {
        color: #184E8A;
    }

    .adm-stat-sub {
        font-size: 0.77rem;
        color: #5C6B63;
    }

    /* Card Section Header */
    .adm-card-head {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 1rem;
        font-weight: 800;
        color: #162E24;
        margin-bottom: 14px;
    }

    .adm-card-head i {
        color: #097A4A;
        font-size: 1.05rem;
    }

    /* Pending Work Rows */
    .adm-task-list {
        border: 1px solid #E4EDE8;
        border-radius: 12px;
        overflow: hidden;
    }

    .adm-task-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px 16px;
        background-color: #FFFFFF;
        text-decoration: none;
        color: #162E24;
        transition: background-color 0.15s ease;
    }

    .adm-task-row + .adm-task-row {
        border-top: 1px solid #E9F0EC;
    }

    .adm-task-row:hover {
        background-color: #F6FBF8;
        color: #085A34;
    }

    .adm-task-left {
        display: flex;
        align-items: center;
        gap: 11px;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .adm-task-left i {
        color: #097A4A;
        font-size: 1.05rem;
    }

    .adm-count-pill {
        min-width: 34px;
        height: 26px;
        padding: 0 10px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .adm-count-pill.amber {
        background-color: #FEF3C7;
        color: #92400E;
    }

    .adm-count-pill.blue {
        background-color: #DBEAFE;
        color: #1E40AF;
    }

    /* Quick Action Buttons */
    .adm-quick-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 16px;
        border-radius: 10px;
        background-color: #EBF6F0;
        color: #132A1F;
        font-size: 0.9rem;
        font-weight: 700;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }

    .adm-quick-link:hover {
        background-color: #DCF0E5;
        color: #085A34;
    }

    .adm-quick-link-left {
        display: flex;
        align-items: center;
        gap: 11px;
    }

    .adm-quick-link-left i {
        color: #097A4A;
        font-size: 1.05rem;
    }

    /* Rank & Status Pills */
    .adm-rank-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 24px;
        padding: 0 8px;
        border-radius: 999px;
        background-color: #FEF3C7;
        color: #92400E;
        font-size: 0.78rem;
        font-weight: 800;
    }

    .adm-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 11px;
        border-radius: 999px;
        background-color: #EBF6F0;
        color: #097A4A;
        font-size: 0.78rem;
        font-weight: 700;
    }

    .adm-lock-badge {
        display: inline-block;
        background-color: #FEE4E2;
        color: #B42318;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        margin-left: 4px;
    }
</style>
@endpush

@section('content')
    <!-- 1. Banner Dashboard Admin -->
    <div class="adm-banner">
        <div>
            <h1>Dashboard Admin</h1>
            <p>Kelola pendaftaran, verifikasi pembayaran, waiting list, dan penempatan siswa IEC.</p>
        </div>
        <svg class="adm-banner-art d-none d-sm-block" viewBox="0 0 96 72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M16 46L48 35L82 44L50 57L16 46Z" fill="#34D399"/>
            <path d="M16 46V54L50 66L82 52V44L50 57L16 46Z" fill="#047857"/>
            <path d="M50 57L80 45.5V51.5L50 63.5V57Z" fill="#ECFDF5"/>
            <path d="M30 26V36C30 40 38 44 49 44C60 44 68 40 68 36V26L49 33L30 26Z" fill="#1E293B"/>
            <path d="M18 22L49 11L80 22L49 33L18 22Z" fill="#334155"/>
            <path d="M49 22L65 27V39" stroke="#FBBF24" stroke-width="2.4" stroke-linecap="round"/>
            <circle cx="65" cy="40" r="2.8" fill="#FBBF24"/>
        </svg>
    </div>

    <!-- 2. Empat Kartu Ringkasan (Klik langsung ke halaman terkait) -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.calon-siswa') }}" class="iec-stat-link">
                <div class="adm-stat-card tone-green">
                    <i class="bi bi-people-fill adm-stat-icon" aria-hidden="true"></i>
                    <div>
                        <div class="adm-stat-title">Calon Siswa Baru</div>
                        <div class="adm-stat-num">{{ $calonSiswaCount }}</div>
                        <div class="adm-stat-sub">Data pendaftaran masuk</div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.verifikasi-pembayaran') }}" class="iec-stat-link">
                <div class="adm-stat-card tone-amber">
                    <i class="bi bi-credit-card-2-front-fill adm-stat-icon" aria-hidden="true"></i>
                    <div>
                        <div class="adm-stat-title">Menunggu Verifikasi</div>
                        <div class="adm-stat-num">{{ $menungguVerifikasiCount }}</div>
                        <div class="adm-stat-sub">Pembayaran belum diperiksa</div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.waiting-list') }}" class="iec-stat-link">
                <div class="adm-stat-card tone-mint">
                    <i class="bi bi-list-ul adm-stat-icon" aria-hidden="true"></i>
                    <div>
                        <div class="adm-stat-title">Waiting List</div>
                        <div class="adm-stat-num">{{ $waitingListCount }}</div>
                        <div class="adm-stat-sub">Siswa resmi dalam Waiting List</div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.data-kelas') }}" class="iec-stat-link">
                <div class="adm-stat-card tone-blue">
                    <i class="bi bi-collection adm-stat-icon" aria-hidden="true"></i>
                    <div>
                        <div class="adm-stat-title">Kelompok Kelas Aktif</div>
                        <div class="adm-stat-num">{{ $kelompokKelasAktifCount }}</div>
                        <div class="adm-stat-sub">Maks. 13 siswa per kelompok</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- 3. Kartu Gabungan "Perlu Dikerjakan" (hanya tampilkan tugas dengan jumlah > 0) -->
    @php
        $tugasAdmin = array_values(array_filter([
            $menungguVerifikasiCount > 0 ? [
                'icon' => 'bi-credit-card',
                'label' => 'Pembayaran menunggu verifikasi',
                'count' => $menungguVerifikasiCount,
                'tone' => 'amber',
                'btn_label' => 'Verifikasi Pembayaran',
                'btn_class' => 'btn-iec',
                'url' => route('admin.verifikasi-pembayaran'),
            ] : null,
            $menungguProsesPenempatanCount > 0 ? [
                'icon' => 'bi-people',
                'label' => 'Calon siswa menunggu keputusan Penempatan Owner',
                'count' => $menungguProsesPenempatanCount,
                'tone' => 'blue',
                'btn_label' => 'Lihat Daftar',
                'btn_class' => 'btn-iec-outline',
                'url' => route('admin.calon-siswa', ['filter' => 'menunggu_owner']),
            ] : null,
            ($siapSawCount ?? 0) > 0 ? [
                'icon' => 'bi-bar-chart',
                'label' => 'Perbarui peringkat prioritas Waiting List',
                'count' => $siapSawCount,
                'tone' => 'blue',
                'btn_label' => 'Buka Pengurutan Prioritas',
                'btn_class' => 'btn-iec-outline',
                'url' => route('admin.proses-saw'),
            ] : null,
            ($siapPenempatanCount ?? 0) > 0 ? [
                'icon' => 'bi-mortarboard',
                'label' => 'Tempatkan siswa sesuai urutan prioritas',
                'count' => $siapPenempatanCount,
                'tone' => 'blue',
                'btn_label' => 'Buka Penempatan Siswa',
                'btn_class' => 'btn-iec-outline',
                'url' => route('admin.penempatan-siswa'),
            ] : null,
            ($dpKedaluwarsaCount ?? 0) > 0 ? [
                'icon' => 'bi-clock-history',
                'label' => 'Peminat pembukaan kelas kedaluwarsa bayar DP (dapat dikirim ulang)',
                'count' => $dpKedaluwarsaCount,
                'tone' => 'amber',
                'btn_label' => 'Buka Waiting List',
                'btn_class' => 'btn-iec-outline',
                'url' => route('admin.waiting-list'),
            ] : null,
        ]));
    @endphp
    <div class="iec-card mb-4">
        <div class="adm-card-head">
            <i class="bi bi-clipboard-check" aria-hidden="true"></i>
            <span>Perlu Dikerjakan</span>
        </div>
        @if(empty($tugasAdmin))
            <div class="text-iec-muted py-3 text-center" style="font-size: 0.9rem;">
                Tidak ada tugas saat ini
            </div>
        @else
            <div class="adm-task-list">
                @foreach($tugasAdmin as $t)
                    <div class="adm-task-row flex-wrap">
                        <span class="adm-task-left">
                            <i class="bi {{ $t['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $t['label'] }}</span>
                            <span class="adm-count-pill {{ $t['tone'] }}">{{ $t['count'] }}</span>
                        </span>
                        <a href="{{ $t['url'] }}" class="btn btn-sm {{ $t['btn_class'] }}">{{ $t['btn_label'] }}</a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- 3b. Notifikasi Kelas Baru Dibuka oleh Owner -->
    @if(isset($notifikasiKelasDibuka) && $notifikasiKelasDibuka->isNotEmpty())
        <div class="iec-card mb-4" style="border-left: 4px solid #097A4A;">
            <div class="adm-card-head">
                <i class="bi bi-bell-fill" aria-hidden="true"></i>
                <span>Kelas Baru Dibuka oleh Owner</span>
            </div>
            <div class="d-flex flex-column gap-2">
                @foreach($notifikasiKelasDibuka as $nAdm)
                    <div class="p-3 rounded-3 border bg-white d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $nAdm->judul }}</div>
                            <div class="text-iec-muted mt-1" style="font-size: 0.84rem;">{{ $nAdm->pesan }}</div>
                        </div>
                        <span class="text-iec-muted" style="font-size: 0.76rem; white-space: nowrap;">
                            {{ $nAdm->tanggal_kirim ? $nAdm->tanggal_kirim->format('d M Y, H.i') . ' WITA' : '' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 4. Waiting List Terbaru & Data Kelompok Kelas -->
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="iec-card h-100">
                <div class="adm-card-head">
                    <i class="bi bi-list-ul" aria-hidden="true"></i>
                    <span>Waiting List Terbaru</span>
                </div>
                <div class="table-responsive iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th>Nama Calon Siswa</th>
                                <th>Kelompok Tujuan</th>
                                <th>Jadwal</th>
                                <th>Peringkat SAW</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($waitingListTerbaru as $wl)
                                @php
                                    $nama = $wl->pendaftaran && $wl->pendaftaran->siswa
                                        ? $wl->pendaftaran->siswa->nama
                                        : '-';
                                    $lvl = $wl->kelas && $wl->kelas->level
                                        ? $wl->kelas->level
                                        : ($wl->pendaftaran ? $wl->pendaftaran->level : null);
                                    $kelompok = $lvl ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) : '-';
                                    $jdw = $wl->kelas && $wl->kelas->jadwal
                                        ? $wl->kelas->jadwal->deskripsi
                                        : ($wl->pendaftaran && $wl->pendaftaran->jadwal ? $wl->pendaftaran->jadwal->deskripsi : '-');
                                @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $nama }}</td>
                                    <td>{{ $kelompok }}</td>
                                    <td>{{ $jdw }}</td>
                                    <td>
                                        @if($wl->ranking !== null)
                                            <span class="adm-rank-pill">{{ $wl->ranking }}</span>
                                        @else
                                            <span class="text-iec-muted" style="font-size: 0.78rem;">Belum dihitung</span>
                                        @endif
                                    </td>
                                    <td>@include('partials.status-badge', ['status' => $wl->status, 'size' => 'sm'])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="iec-empty-state">
                                            <i class="bi bi-people" aria-hidden="true"></i>
                                            <p>Belum ada siswa yang resmi masuk Waiting List (memerlukan Penempatan Owner &amp; verifikasi pembayaran Admin).</p>
                                            <a href="{{ route('admin.verifikasi-pembayaran') }}" class="btn btn-sm btn-iec-outline">Periksa Verifikasi Pembayaran</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="iec-card h-100">
                <div class="adm-card-head">
                    <i class="bi bi-layers" aria-hidden="true"></i>
                    <span>Data Kelompok Kelas</span>
                </div>
                <div class="table-responsive iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th>Kelompok (8 Kategori)</th>
                                <th>Siswa</th>
                                <th>Sisa Slot</th>
                                <th>Penerimaan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($kelasAktifList as $k)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $k['nama'] }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">
                                            {{ $k['jadwal'] }} &bull; Maks. {{ $k['kapasitas'] }}
                                        </div>
                                    </td>
                                    <td>{{ $k['jumlah_siswa'] }}</td>
                                    <td class="fw-bold {{ $k['sisa_slot'] > 0 ? 'text-iec' : 'text-iec-danger' }}">{{ $k['sisa_slot'] }}</td>
                                    <td>
                                        @if($k['status_kelompok'] === 'Aktif')
                                            @include('partials.status-badge', ['status' => 'Aktif', 'tone' => 'green', 'size' => 'sm'])
                                        @elseif($k['status_kelompok'] === 'Belum memiliki jadwal')
                                            @include('partials.status-badge', ['status' => 'Belum memiliki jadwal', 'tone' => 'gray', 'size' => 'sm'])
                                        @else
                                            @include('partials.status-badge', ['status' => $k['status_penerimaan'], 'tone' => 'red', 'size' => 'sm'])
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-iec-muted py-4">
                                        Belum ada kategori kelas terdaftar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
