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

    <!-- Search & Filter Bar -->
    <form method="GET" action="{{ route('admin.calon-siswa') }}" class="row g-3 align-items-center mb-3">
        @if($onlyPendingOwner)
            <input type="hidden" name="filter" value="menunggu_owner">
        @endif
        <div class="{{ $onlyPendingOwner ? 'col-md-9' : 'col-md-5' }}">
            <input type="text" name="q" value="{{ $search }}" class="form-control iec-input" placeholder="Cari nama atau nomor WhatsApp">
        </div>
        @if(!$onlyPendingOwner)
            <div class="col-md-4">
                <select name="status" class="form-select iec-select" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach([
                        'Pendaftaran Berhasil',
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
        <div class="col-md-3">
            <button type="submit" class="btn btn-iec w-100">Cari / Filter</button>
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
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Calon Siswa</th>
                        <th>Nomor WhatsApp</th>
                        <th>Jenjang Pendidikan</th>
                        <th>Riwayat Kursus</th>
                        <th>Preferensi Hari &amp; Waktu</th>
                        <th>Status Tes Penempatan</th>
                        <th>Status Penempatan</th>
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
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $nama }}</td>
                            <td>{{ $wa }}</td>
                            <td>{{ $p->jenjang_pendidikan }}</td>
                            <td>{{ $p->riwayat_kursus }}</td>
                            <td>
                                <div>{{ $p->preferensi_jadwal }}</div>
                                <div class="text-iec-muted" style="font-size: 0.72rem;">Preferensi siswa</div>
                            </td>
                            <td>
                                <span class="fw-semibold {{ $p->status_tes_penempatan === 'Wajib tes penempatan (Owner)' ? 'text-iec-amber' : 'text-iec-secondary' }}" style="font-size: 0.84rem;">
                                    {{ $p->status_tes_penempatan }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold {{ $p->has_owner_complete ? 'text-iec' : 'text-iec-amber' }}" style="font-size: 0.84rem;">
                                    {{ $p->status_penempatan_owner }}
                                </div>
                                @if($kelompokInfo)
                                    <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $kelompokInfo }}</div>
                                @endif
                                @if(!$onlyPendingOwner)
                                    <div class="text-iec-muted mt-1" style="font-size: 0.72rem;">
                                        Pembayaran: <strong>{{ $p->status_pembayaran_label }}</strong>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-iec-muted py-4">
                                @if($onlyPendingOwner)
                                    Tidak ada calon siswa yang menunggu keputusan penempatan Owner.
                                @elseif($statusFilter !== '' || $search !== '')
                                    Tidak ada data calon siswa yang sesuai dengan filter
                                    @if($statusFilter !== '') status <strong>{{ $statusFilter }}</strong>@endif
                                    @if($search !== '') pencarian <strong>"{{ $search }}"</strong>@endif.
                                @else
                                    Belum ada data calon siswa.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
