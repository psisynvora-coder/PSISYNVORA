@extends('layouts.dashboard')

@section('title', 'Data Kelas — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Data Kelas</h1>
        <p>Pantau seluruh 8 kategori kelas (4 jenis kelas &times; 2 level), jadwal, jumlah siswa, sisa slot (maks. 13 siswa), dan status penerimaan sebagai acuan penempatan siswa.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- Filter Bar (Monitoring Data Kelas) -->
    <form method="GET" action="{{ route('admin.data-kelas') }}" class="row g-3 align-items-center mb-3">
        <div class="col-md-4">
            <select name="jenis" class="form-select iec-select" onchange="this.form.submit()">
                <option value="">Semua jenis kelas (4 jenis)</option>
                @foreach(['Children', 'Elementary', 'Intermediate', 'Conversation'] as $j)
                    <option value="{{ $j }}" {{ $jenisFilter === $j ? 'selected' : '' }}>{{ $j }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <select name="level" class="form-select iec-select" onchange="this.form.submit()">
                <option value="">Semua level (Level 1 &amp; 2)</option>
                @foreach(['Level 1', 'Level 2'] as $l)
                    <option value="{{ $l }}" {{ $levelFilter === $l ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <a href="{{ route('admin.data-kelas') }}" class="btn btn-iec-outline flex-grow-1">Reset Filter</a>
            <a href="{{ route('admin.penempatan-siswa') }}" class="btn btn-iec flex-grow-1">Penempatan Siswa</a>
        </div>
    </form>

    <div class="iec-info-box mb-4">
        8 kategori kelas IEC (Children, Elementary, Intermediate, Conversation &times; Level 1 &amp; 2) &bull; Kapasitas maksimal 13 siswa per kelompok &bull; Kelas berjalan &ge; 2 bulan otomatis berstatus penerimaan <strong>Ditutup</strong> (pembukaan kelompok baru merupakan wewenang Owner).
    </div>

    <div class="iec-card">
        <div class="iec-card-title">Daftar Kelompok Kelas IEC</div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Kategori Kelas</th>
                        <th class="d-none d-md-table-cell">Jadwal</th>
                        <th class="d-none d-md-table-cell">Tgl Mulai</th>
                        <th>Siswa</th>
                        <th class="d-none d-md-table-cell">Sisa Slot</th>
                        <th class="d-none d-md-table-cell">Kapasitas</th>
                        <th class="d-none d-md-table-cell">Status Kelas</th>
                        <th>Penerimaan</th>
                        <th class="d-md-none text-end">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($filteredRows as $row)
                        @php
                            $statusKelasTone = match($row['status_kelas']) {
                                'Berjalan' => 'green',
                                'Belum Dimulai' => 'yellow',
                                'Selesai' => 'gray',
                                default => 'gray',
                            };
                            $penerimaanTone = match($row['status_penerimaan']) {
                                'Aktif' => 'green',
                                'Penuh' => 'yellow',
                                'Ditutup' => 'red',
                                default => 'gray',
                            };
                            $kelasDetailRows = [
                                ['label' => 'Kategori Kelas', 'value' => $row['nama']],
                                ['label' => 'Jadwal', 'value' => $row['jadwal']],
                                ['label' => 'Guru', 'value' => $row['nama_guru'] ?: '—'],
                                ['label' => 'Tanggal Mulai', 'value' => $row['periode_mulai'] ?: '—'],
                                ['label' => 'Siswa / Kapasitas', 'value' => $row['jumlah_siswa'] . ' / ' . $row['kapasitas'] . ' (Sisa slot: ' . $row['sisa_slot'] . ')'],
                                ['label' => 'Status Kelas', 'value' => $row['status_kelas']],
                                ['label' => 'Penerimaan Siswa Baru', 'value' => $row['status_penerimaan']],
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $row['nama'] }}</div>
                                @if(!empty($row['nama_guru']))
                                    <div class="text-iec-muted" style="font-size: 0.74rem;">Guru: {{ $row['nama_guru'] }}</div>
                                @endif
                                <div class="text-iec-muted d-md-none" style="font-size: 0.74rem;">{{ $row['jadwal'] }}</div>
                            </td>
                            <td class="d-none d-md-table-cell">{{ $row['jadwal'] }}</td>
                            <td class="d-none d-md-table-cell">{{ $row['periode_mulai'] ?: '—' }}</td>
                            <td>
                                <div>{{ $row['jumlah_siswa'] }}<span class="d-md-none text-iec-muted">/{{ $row['kapasitas'] }}</span></div>
                            </td>
                            <td class="d-none d-md-table-cell fw-bold {{ $row['sisa_slot'] > 0 ? 'text-iec' : 'text-iec-danger' }}">{{ $row['sisa_slot'] }}</td>
                            <td class="d-none d-md-table-cell">{{ $row['kapasitas'] }}</td>
                            <td class="d-none d-md-table-cell">
                                @include('partials.status-badge', ['status' => $row['status_kelas'], 'tone' => $statusKelasTone, 'size' => 'sm'])
                            </td>
                            <td>
                                @include('partials.status-badge', [
                                    'status' => $row['status_penerimaan'],
                                    'tone' => $penerimaanTone,
                                    'size' => 'sm',
                                ])
                                @if($row['terkunci_dua_bulan'])
                                    <div class="text-iec-muted mt-1" style="font-size: 0.7rem;">Berjalan &ge; 2 bulan</div>
                                @endif
                            </td>
                            <td class="d-md-none text-end">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-iec-outline iec-mobile-detail-btn js-iec-detail"
                                    data-detail-title="Detail Kelompok Kelas"
                                    data-detail-rows='@json($kelasDetailRows)'
                                >
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="iec-empty-state">
                                    <i class="bi bi-book" aria-hidden="true"></i>
                                    <p class="mb-2">Belum ada data Kelompok Kelas pada filter ini.</p>
                                    <a href="{{ route('admin.data-kelas') }}" class="btn btn-sm btn-iec-outline">Reset Filter</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
