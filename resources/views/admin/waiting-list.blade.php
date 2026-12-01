@extends('layouts.dashboard')

@section('title', 'Waiting List — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Waiting List</h1>
        <p>Daftar siswa yang telah resmi masuk waiting list (penempatan Owner ditetapkan dan pembayaran DP terverifikasi Admin).</p>
    </div>

    <!-- Filter Row (Satu Baris Rapi: Terapkan & Reset) -->
    <form method="GET" action="{{ route('admin.waiting-list') }}" class="iec-filter-bar mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-4">
                <select name="level_id" class="form-select iec-select">
                    <option value="">Semua kategori kelas (8 kategori)</option>
                    @foreach($levels as $lvl)
                        <option value="{{ $lvl->id }}" {{ (string) $levelFilter === (string) $lvl->id ? 'selected' : '' }}>
                            {{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <select name="jadwal_id" class="form-select iec-select">
                    <option value="">Semua jadwal</option>
                    @foreach($jadwals as $jdw)
                        <option value="{{ $jdw->id }}" {{ (string) $jadwalFilter === (string) $jdw->id ? 'selected' : '' }}>
                            {{ $jdw->deskripsi }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-iec flex-grow-1">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i>Terapkan
                </button>
                <a href="{{ route('admin.waiting-list') }}" class="btn btn-iec-outline">Reset</a>
            </div>
        </div>
    </form>

    <div class="iec-info-box mb-4">
        @if($waitingLists->isEmpty())
            Belum ada siswa yang memenuhi syarat untuk masuk Waiting List pada kelompok ini.
        @else
            <strong>{{ $waitingLists->count() }}</strong> siswa resmi dalam waiting list &bull; Urutan prioritas mengikuti hasil perhitungan SAW pada masing-masing kelompok.
        @endif
    </div>

    <div class="iec-card mb-4">
        <div class="iec-card-title">Antrean Resmi Waiting List</div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th class="iec-num">Peringkat SAW</th>
                        <th>Nama Calon Siswa</th>
                        <th class="d-none d-md-table-cell">Kelompok Tujuan</th>
                        <th class="d-none d-md-table-cell">Jadwal</th>
                        <th class="d-none d-md-table-cell iec-num">Nilai SAW</th>
                        <th>Status</th>
                        <th class="d-md-none text-end">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($waitingLists as $wl)
                        @php
                            $nama = $wl->pendaftaran && $wl->pendaftaran->siswa ? $wl->pendaftaran->siswa->nama : '-';
                            $lvl = $wl->kelas && $wl->kelas->level ? $wl->kelas->level : null;
                            $kelompok = $lvl ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) : '-';
                            $jadwal = $wl->kelas && $wl->kelas->jadwal ? $wl->kelas->jadwal->deskripsi : '-';
                            $wlDetailRows = [
                                ['label' => 'Peringkat SAW', 'value' => $wl->ranking ?? 'Belum dihitung'],
                                ['label' => 'Nama Calon Siswa', 'value' => $nama],
                                ['label' => 'Kelompok Tujuan', 'value' => $kelompok],
                                ['label' => 'Jadwal', 'value' => $jadwal],
                                ['label' => 'Nilai SAW', 'value' => $wl->skor_saw !== null ? number_format((float) $wl->skor_saw, 2) : '—'],
                                ['label' => 'Status', 'value' => $wl->status],
                            ];
                        @endphp
                        <tr>
                            <td class="fw-bold text-iec iec-num">{{ $wl->ranking !== null ? '#' . $wl->ranking : 'Belum dihitung' }}</td>
                            <td>
                                <div class="fw-semibold">{{ $nama }}</div>
                                <div class="text-iec-muted d-md-none" style="font-size: 0.74rem;">{{ $kelompok }}</div>
                            </td>
                            <td class="d-none d-md-table-cell">{{ $kelompok }}</td>
                            <td class="d-none d-md-table-cell">{{ $jadwal }}</td>
                            <td class="d-none d-md-table-cell iec-num">{{ $wl->skor_saw !== null ? number_format((float) $wl->skor_saw, 4, ',', '.') : 'Belum dihitung' }}</td>
                            <td>@include('partials.status-badge', ['status' => $wl->status, 'size' => 'sm'])</td>
                            <td class="d-md-none text-end">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-iec-outline iec-mobile-detail-btn js-iec-detail"
                                    data-detail-title="Detail Waiting List"
                                    data-detail-rows='@json($wlDetailRows)'
                                >
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="iec-empty-state">
                                    <i class="bi bi-list-ul" aria-hidden="true"></i>
                                    <p class="mb-2">Belum ada siswa yang memenuhi syarat untuk masuk Waiting List pada kelompok ini.</p>
                                    @if($levelFilter || $jadwalFilter)
                                        <a href="{{ route('admin.waiting-list') }}" class="btn btn-sm btn-iec-outline">Reset Filter</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Jalur 1: Waiting List Pembukaan Kelas (Tanpa DP — Terpisah dari SAW) -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="iec-card-title mb-0">Waiting List Pembukaan Kelas — Tanpa DP ({{ ($openingWaitingLists ?? collect())->count() }} siswa)</div>
            <span class="badge bg-warning-subtle text-warning-emphasis border">Jalur 1 &bull; Non-SAW</span>
        </div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Calon Siswa</th>
                        <th>Kategori &amp; Level</th>
                        <th>Jadwal Pilihan Awal</th>
                        <th>Tanggal Masuk</th>
                        <th>Status Jalur 1</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($openingWaitingLists ?? collect() as $owl)
                        <tr>
                            <td class="fw-semibold">{{ $owl->pendaftaran && $owl->pendaftaran->siswa ? $owl->pendaftaran->siswa->nama : '-' }}</td>
                            <td>{{ $owl->level ? trim($owl->level->jenis_kelas . ' ' . $owl->level->nama_level) : '-' }}</td>
                            <td>{{ $owl->jadwal ? $owl->jadwal->deskripsi : '-' }}</td>
                            <td style="white-space: nowrap;">{{ $owl->tgl_masuk ? \Carbon\Carbon::parse($owl->tgl_masuk)->format('d M Y') : '-' }}</td>
                            <td>@include('partials.status-badge', ['status' => $owl->status, 'tone' => 'yellow', 'size' => 'sm'])</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-iec-muted py-3">Belum ada siswa pada Waiting List Pembukaan Kelas untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Daftar Peminat Pembukaan Kelas yang Kedaluwarsa Bayar DP (Admin dapat Kirim Ulang Notifikasi) -->
    @if(isset($peminatKedaluwarsa) && $peminatKedaluwarsa->isNotEmpty())
        <div class="iec-card mb-4" style="border-left: 4px solid #D97706;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="iec-card-title mb-0">Peminat Kedaluwarsa Bayar DP ({{ $peminatKedaluwarsa->count() }})</div>
                <span class="text-iec-muted" style="font-size: 0.8rem;">Tidak dihitung ke syarat minimal 5 sampai Admin mengirim ulang notifikasi.</span>
            </div>
            <div class="table-responsive iec-table-wrap">
                <table class="iec-table">
                    <thead>
                        <tr>
                            <th>Nama Siswa</th>
                            <th>Kelompok Kelas</th>
                            <th>Jadwal</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($peminatKedaluwarsa as $pk)
                            @php
                                $pkLvl = ($pk->kelas && $pk->kelas->level) ? $pk->kelas->level : $pk->level;
                                $pkJdw = ($pk->kelas && $pk->kelas->jadwal) ? $pk->kelas->jadwal : $pk->jadwal;
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $pk->siswa ? $pk->siswa->nama : '-' }}</td>
                                <td>{{ $pkLvl ? trim($pkLvl->jenis_kelas . ' ' . $pkLvl->nama_level) : '-' }}</td>
                                <td>{{ $pkJdw ? $pkJdw->deskripsi : '-' }}</td>
                                <td>@include('partials.status-badge', ['status' => 'Kedaluwarsa', 'tone' => 'red', 'size' => 'sm'])</td>
                                <td class="text-end">
                                    <form action="{{ route('admin.waiting-list.kirim-ulang-dp', $pk->id) }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-iec">
                                            <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Ulang Notifikasi
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="d-flex flex-wrap gap-3">
        <a href="{{ route('admin.proses-saw') }}" class="btn btn-iec px-4">Buka Pengurutan Prioritas</a>
        <a href="{{ route('admin.penempatan-siswa') }}" class="btn btn-iec-outline px-4">Buka Penempatan Siswa</a>
    </div>
@endsection
