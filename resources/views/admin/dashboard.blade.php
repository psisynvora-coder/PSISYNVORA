@extends('layouts.dashboard')

@section('title', 'Dashboard Admin — International English Course')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@push('styles')
<style>
    /* Header Judul Minimalis dengan Aksen Vertikal Hijau IEC */
    .adm-page-head {
        border-left: 4px solid #097A4A;
        padding-left: 14px;
        margin-bottom: 20px;
    }

    .adm-page-head h1 {
        font-size: clamp(1.35rem, 2.2vw, 1.6rem);
        font-weight: 800;
        color: #132A1F;
        margin: 0 0 3px 0;
        letter-spacing: -0.02em;
    }

    .adm-page-head p {
        margin: 0;
        font-size: 0.87rem;
        color: #5C6B63;
    }

    /* 4 Kartu Statistik Pastel Bersih */
    .adm-stat-card {
        border-radius: 14px;
        padding: 18px 20px;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 14px;
        border: 1px solid transparent;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .adm-stat-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(10, 56, 33, 0.06);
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

    .adm-stat-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }

    .adm-stat-card.tone-green .adm-stat-icon-box,
    .adm-stat-card.tone-mint .adm-stat-icon-box {
        background-color: rgba(9, 122, 74, 0.12);
        color: #097A4A;
    }

    .adm-stat-card.tone-amber .adm-stat-icon-box {
        background-color: rgba(183, 121, 31, 0.13);
        color: #B4690E;
    }

    .adm-stat-card.tone-blue .adm-stat-icon-box {
        background-color: rgba(29, 95, 167, 0.12);
        color: #1D5FA7;
    }

    .adm-stat-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: #365043;
        margin-bottom: 2px;
    }

    .adm-stat-num {
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.1;
        color: #132A1F;
    }

    /* Section Card Header */
    .adm-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
    }

    .adm-card-head-title {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-size: 0.98rem;
        font-weight: 800;
        color: #132A1F;
    }

    .adm-card-head-title i {
        color: #097A4A;
        font-size: 1.05rem;
    }

    .adm-card-link {
        font-size: 0.81rem;
        font-weight: 700;
        color: #097A4A;
        text-decoration: none;
    }

    .adm-card-link:hover {
        color: #064E3B;
        text-decoration: underline;
    }

    /* Perlu Dikerjakan */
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
        padding: 12px 16px;
        background-color: #FFFFFF;
        border-bottom: 1px solid #EDF3EF;
    }

    .adm-task-row:last-child {
        border-bottom: none;
    }

    .adm-task-left {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 0.88rem;
        font-weight: 600;
        color: #162E24;
    }

    .adm-task-left i {
        color: #097A4A;
        font-size: 1rem;
    }

    .adm-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        height: 22px;
        padding: 0 8px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 800;
    }

    .adm-count-pill.amber {
        background-color: #FEF3C7;
        color: #92400E;
    }

    .adm-count-pill.blue {
        background-color: #E0EEFC;
        color: #184E8A;
    }

    /* Avatar Ringkas Pendaftaran Terbaru */
    .adm-avatar {
        width: 30px;
        height: 30px;
        border-radius: 999px;
        background-color: #EDF7F1;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
    }

    /* Daftar Kelompok Kelas Aktif (Kanan) */
    .adm-kelas-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .adm-kelas-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1px solid #EAF1ED;
        background-color: #FAFDFB;
    }

    .adm-kelas-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .adm-kelas-name {
        font-size: 0.87rem;
        font-weight: 700;
        color: #132A1F;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .adm-kelas-sub {
        font-size: 0.75rem;
        color: #5C6B63;
    }

    .adm-kelas-right {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    .adm-kelas-cap {
        font-size: 0.8rem;
        font-weight: 700;
        color: #365043;
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
    <!-- 1. Header Judul Bersih (Tanpa Banner Foto Besar) -->
    <div class="adm-page-head">
        <h1>Dashboard Admin</h1>
        <p>Kelola pendaftaran, verifikasi pembayaran, waiting list, dan penempatan siswa IEC.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- 2. Empat Kartu Statistik Pastel -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.calon-siswa') }}" class="iec-stat-link">
                <div class="adm-stat-card tone-green">
                    <span class="adm-stat-icon-box" aria-hidden="true">
                        <i class="bi bi-people"></i>
                    </span>
                    <div>
                        <div class="adm-stat-title">Calon Siswa Baru</div>
                        <div class="adm-stat-num">{{ $calonSiswaCount }}</div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.verifikasi-pembayaran') }}" class="iec-stat-link">
                <div class="adm-stat-card tone-amber">
                    <span class="adm-stat-icon-box" aria-hidden="true">
                        <i class="bi bi-credit-card-2-front"></i>
                    </span>
                    <div>
                        <div class="adm-stat-title">Menunggu Verifikasi</div>
                        <div class="adm-stat-num">{{ $menungguVerifikasiCount }}</div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.waiting-list') }}" class="iec-stat-link">
                <div class="adm-stat-card tone-mint">
                    <span class="adm-stat-icon-box" aria-hidden="true">
                        <i class="bi bi-hourglass-split"></i>
                    </span>
                    <div>
                        <div class="adm-stat-title">Waiting List</div>
                        <div class="adm-stat-num">{{ $waitingListCount }}</div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('admin.data-kelas') }}" class="iec-stat-link">
                <div class="adm-stat-card tone-blue">
                    <span class="adm-stat-icon-box" aria-hidden="true">
                        <i class="bi bi-layers"></i>
                    </span>
                    <div>
                        <div class="adm-stat-title">Kelompok Kelas Aktif</div>
                        <div class="adm-stat-num">{{ $kelompokKelasAktifCount }}</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- 3. Kartu "Perlu Dikerjakan" (hanya tampilkan tugas > 0; jika 0 tampilkan "Tidak ada tugas saat ini") -->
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
            <span class="adm-card-head-title">
                <i class="bi bi-clipboard-check" aria-hidden="true"></i>
                <span>Perlu Dikerjakan</span>
            </span>
        </div>
        @if(empty($tugasAdmin))
            <div class="text-iec-muted py-2 text-center" style="font-size: 0.88rem;">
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
                <span class="adm-card-head-title">
                    <i class="bi bi-bell-fill" aria-hidden="true"></i>
                    <span>Kelas Baru Dibuka oleh Owner</span>
                </span>
            </div>
            <div class="d-flex flex-column gap-2">
                @foreach($notifikasiKelasDibuka as $nAdm)
                    <div class="p-3 rounded-3 border bg-white d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 0.89rem;">{{ $nAdm->judul }}</div>
                            <div class="text-iec-muted mt-1" style="font-size: 0.83rem;">{{ $nAdm->pesan }}</div>
                        </div>
                        <span class="text-iec-muted" style="font-size: 0.75rem; white-space: nowrap;">
                            {{ $nAdm->tanggal_kirim ? $nAdm->tanggal_kirim->format('d M Y, H.i') . ' WITA' : '' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 4. Dua Panel Bawah: Pendaftaran Terbaru & Kelompok Kelas Aktif -->
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="iec-card h-100">
                <div class="adm-card-head">
                    <span class="adm-card-head-title">
                        <i class="bi bi-list-ul" aria-hidden="true"></i>
                        <span>Pendaftaran Terbaru</span>
                    </span>
                    <a href="{{ route('admin.calon-siswa') }}" class="adm-card-link">Lihat Semua &rarr;</a>
                </div>
                <div class="table-responsive iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th>Nama Calon Siswa</th>
                                <th>Kelas &amp; Level</th>
                                <th>Jadwal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pendaftaranTerbaru ?? collect() as $p)
                                @php
                                    $namaSiswa = $p->siswa ? $p->siswa->nama : '-';
                                    $lvl = ($p->kelas && $p->kelas->level) ? $p->kelas->level : $p->level;
                                    $kelasLabel = $lvl ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) : 'Belum ditentukan';
                                    $jdw = ($p->kelas && $p->kelas->jadwal) ? $p->kelas->jadwal : $p->jadwal;
                                    $jadwalLabel = $jdw ? $jdw->deskripsi : '-';
                                    $statusLabel = \App\Models\Pendaftaran::legacyStatusForAlur((string) ($p->status_alur ?? '')) ?: ($p->status ?? 'Menunggu');
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="adm-avatar" aria-hidden="true"><i class="bi bi-person"></i></span>
                                            <span class="fw-semibold text-dark">{{ $namaSiswa }}</span>
                                        </div>
                                    </td>
                                    <td>{{ $kelasLabel }}</td>
                                    <td style="font-size: 0.82rem;">{{ $jadwalLabel }}</td>
                                    <td>@include('partials.status-badge', ['status' => $statusLabel, 'size' => 'sm'])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-iec-muted py-4">
                                        Belum ada data pendaftaran siswa.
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
                    <span class="adm-card-head-title">
                        <i class="bi bi-layers" aria-hidden="true"></i>
                        <span>Kelompok Kelas Aktif</span>
                    </span>
                    <a href="{{ route('admin.data-kelas') }}" class="adm-card-link">Lihat Semua &rarr;</a>
                </div>
                <div class="adm-kelas-list">
                    @forelse($kelasAktifList->take(6) as $k)
                        @php
                            $st = $k['status_kelompok'] ?? 'Belum dibuka';
                            $tone = $st === 'Aktif' ? 'green' : ($st === 'Penuh' ? 'yellow' : 'gray');
                        @endphp
                        <div class="adm-kelas-item">
                            <div class="adm-kelas-left">
                                <span class="adm-avatar" aria-hidden="true"><i class="bi bi-book"></i></span>
                                <div class="min-w-0">
                                    <div class="adm-kelas-name">{{ $k['nama'] }}</div>
                                    <div class="adm-kelas-sub text-truncate">{{ $k['jadwal'] }}</div>
                                </div>
                            </div>
                            <div class="adm-kelas-right">
                                <span class="adm-kelas-cap">{{ $k['jumlah_siswa'] }} / {{ $k['kapasitas'] }} siswa</span>
                                @include('partials.status-badge', ['status' => $st, 'tone' => $tone, 'size' => 'sm'])
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-iec-muted py-4" style="font-size: 0.86rem;">
                            Belum ada data kelompok kelas.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
