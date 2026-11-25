@extends('layouts.dashboard')

@section('title', $onlyPendingOwner ? 'Calon Siswa Menunggu Keputusan Owner — Admin IEC' : 'Data Calon Siswa — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>{{ $onlyPendingOwner ? 'Calon Siswa Menunggu Keputusan Owner' : 'Data Calon Siswa' }}</h1>
        <p>
            @if($onlyPendingOwner)
                Daftar calon siswa yang belum mendapatkan keputusan penempatan kelas, level, dan kelompok jadwal dari Owner IEC.
            @else
                Pantau seluruh data pendaftaran calon siswa baru dan status penempatan oleh Owner IEC.
            @endif
        </p>
    </div>

    <!-- Mode Tabs: Semua Calon Siswa vs Menunggu Keputusan Owner -->
    <div class="iec-card p-2 mb-3 d-flex flex-wrap gap-2">
        <a href="{{ route('admin.calon-siswa') }}" class="iec-filter-tab text-decoration-none {{ !$onlyPendingOwner ? 'active' : '' }}">
            Semua Calon Siswa ({{ $totalPendaftar }})
        </a>
        <a href="{{ route('admin.calon-siswa', ['filter' => 'menunggu_owner']) }}" class="iec-filter-tab text-decoration-none {{ $onlyPendingOwner ? 'active' : '' }}">
            Menunggu Keputusan Owner ({{ $menungguOwnerCount }})
        </a>
    </div>

    <!-- Search & Filter Bar (Satu Baris Rapi: Terapkan & Reset) -->
    <form method="GET" action="{{ route('admin.calon-siswa') }}" class="iec-filter-bar mb-3">
        @if($onlyPendingOwner)
            <input type="hidden" name="filter" value="menunggu_owner">
        @endif
        <div class="row g-2 align-items-center">
            <div class="{{ $onlyPendingOwner ? 'col-md-8' : 'col-md-4' }}">
                <input type="text" name="q" value="{{ $search }}" class="form-control iec-input" placeholder="Cari nama atau nomor WhatsApp">
            </div>
            @if(!$onlyPendingOwner)
                <div class="col-md-4">
                    <select name="status" class="form-select iec-select">
                        <option value="">Semua Status</option>
                        @foreach([
                            'Menunggu Penempatan Owner',
                            'Menunggu Penempatan',
                            'Menunggu Pembayaran',
                            'Menunggu Verifikasi Pembayaran',
                            'Perlu Perbaikan Pembayaran',
                            'Menunggu dalam Waiting List',
                            'Ditempatkan',
                        ] as $st)
                            <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-iec flex-grow-1">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i>Terapkan
                </button>
                <a href="{{ route('admin.calon-siswa', $onlyPendingOwner ? ['filter' => 'menunggu_owner'] : []) }}" class="btn btn-iec-outline">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <!-- 6 Consistent Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Total Pendaftar</div>
                <div class="iec-stat-value">{{ $totalPendaftar }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Menunggu Owner</div>
                <div class="iec-stat-value amber">{{ $menungguOwnerCount }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Menunggu Bayar</div>
                <div class="iec-stat-value amber">{{ $menungguPembayaranCount }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Menunggu Verif</div>
                <div class="iec-stat-value amber">{{ $menungguVerifikasiCount }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Perlu Perbaikan</div>
                <div class="iec-stat-value text-iec-danger">{{ $perluPerbaikanCount }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Resmi Waiting List</div>
                <div class="iec-stat-value">{{ $waitingListCount }}</div>
            </div>
        </div>
    </div>

    <div class="iec-info-box mb-3" style="font-size: 0.82rem;">
        <strong>Kewenangan Penempatan:</strong> Penetapan jenis kelas, level, dan kelompok jadwal hanya dapat dilakukan oleh <strong>Owner IEC</strong> (termasuk tes penempatan langsung bagi siswa yang pernah kursus). Admin hanya memantau data dan status calon siswa.
    </div>

    <!-- Table Card (7 Required Columns, Read-Only for Admin) -->
    <div class="iec-card">
        <div class="iec-card-title">
            {{ $onlyPendingOwner ? 'Daftar Calon Siswa Menunggu Keputusan Owner' : 'Daftar Seluruh Calon Siswa' }} ({{ $pendaftarans->count() }})
        </div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Calon Siswa</th>
                        <th class="d-none d-md-table-cell">Nomor WhatsApp</th>
                        <th class="d-none d-md-table-cell">Jenjang Pendidikan</th>
                        <th class="d-none d-md-table-cell">Riwayat Kursus</th>
                        <th class="d-none d-md-table-cell">Preferensi Hari &amp; Waktu</th>
                        <th class="d-none d-md-table-cell">Status Tes Penempatan</th>
                        <th>Status Penempatan</th>
                        <th class="d-md-none text-end">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendaftarans as $p)
                        @php
                            $nama = $p->siswa ? $p->siswa->nama : '-';
                            $wa = $p->siswa ? $p->siswa->no_whatsapp : '-';
                            $lvl = ($p->kelas && $p->kelas->level) ? $p->kelas->level : $p->level;
                            $kelompokInfo = ($p->has_owner_complete && $lvl)
                                ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level)
                                : null;
                            $detailRows = [
                                ['label' => 'Nama Calon Siswa', 'value' => $nama],
                                ['label' => 'Nomor WhatsApp', 'value' => $wa],
                                ['label' => 'Jenjang Pendidikan', 'value' => $p->jenjang_pendidikan],
                                ['label' => 'Riwayat Kursus', 'value' => $p->riwayat_kursus],
                                ['label' => 'Preferensi Hari & Waktu', 'value' => $p->preferensi_jadwal],
                                ['label' => 'Status Tes Penempatan', 'value' => $p->status_tes_penempatan],
                                ['label' => 'Status Penempatan', 'value' => $p->status_penempatan_owner . ($kelompokInfo ? ' (' . $kelompokInfo . ')' : '')],
                                ['label' => 'Status Pembayaran', 'value' => $p->status_pembayaran_label],
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $nama }}</div>
                                <div class="text-iec-muted d-md-none" style="font-size: 0.74rem;">{{ $wa }}</div>
                            </td>
                            <td class="d-none d-md-table-cell">{{ $wa }}</td>
                            <td class="d-none d-md-table-cell">{{ $p->jenjang_pendidikan }}</td>
                            <td class="d-none d-md-table-cell">{{ $p->riwayat_kursus }}</td>
                            <td class="d-none d-md-table-cell">
                                <div>{{ $p->preferensi_jadwal }}</div>
                                <div class="text-iec-muted" style="font-size: 0.72rem;">Preferensi siswa</div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                @include('partials.status-badge', ['status' => $p->status_tes_penempatan, 'size' => 'sm'])
                            </td>
                            <td>
                                <div class="mb-1">
                                    @include('partials.status-badge', [
                                        'status' => $p->status_penempatan_owner,
                                        'tone' => $p->has_owner_complete ? 'green' : 'yellow',
                                        'size' => 'sm',
                                    ])
                                </div>
                                @if($kelompokInfo)
                                    <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $kelompokInfo }}</div>
                                @endif
                                @if(!$onlyPendingOwner)
                                    <div class="mt-1 d-flex align-items-center flex-wrap gap-1" style="font-size: 0.72rem;">
                                        <span class="text-iec-muted">Pembayaran:</span>
                                        @include('partials.status-badge', ['status' => $p->status_pembayaran_label, 'size' => 'sm'])
                                    </div>
                                @endif
                            </td>
                            <td class="d-md-none text-end">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-iec-outline iec-mobile-detail-btn js-iec-detail"
                                    data-detail-title="Detail Calon Siswa"
                                    data-detail-rows='@json($detailRows)'
                                >
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="iec-empty-state">
                                    <i class="bi bi-people" aria-hidden="true"></i>
                                    <p>
                                        @if($onlyPendingOwner)
                                            Tidak ada calon siswa yang menunggu keputusan penempatan Owner.
                                        @elseif($statusFilter !== '' || $search !== '')
                                            Tidak ada data calon siswa yang sesuai dengan filter
                                            @if($statusFilter !== '') status <strong>{{ $statusFilter }}</strong>@endif
                                            @if($search !== '') pencarian <strong>"{{ $search }}"</strong>@endif.
                                        @else
                                            Belum ada data calon siswa yang terdaftar.
                                        @endif
                                    </p>
                                    @if($statusFilter !== '' || $search !== '')
                                        <a href="{{ route('admin.calon-siswa', $onlyPendingOwner ? ['filter' => 'menunggu_owner'] : []) }}" class="btn btn-sm btn-iec-outline">Reset Filter</a>
                                    @else
                                        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-iec-outline">Kembali ke Dashboard</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
