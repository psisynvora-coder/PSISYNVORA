@extends('layouts.dashboard')

@section('title', 'Data Kelas — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Data Kelas</h1>
        <p>Kelola seluruh 8 kategori kelas (4 jenis kelas &times; 2 level), jadwal, kuota maksimal 13 siswa, dan status penerimaan siswa baru.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 mb-3" style="border-radius: 10px; font-size: 0.88rem;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Filter & Add Bar -->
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
        <div class="col-md-4">
            <button type="button" class="btn btn-iec w-100" data-bs-toggle="modal" data-bs-target="#modalTambahKelas">
                + Tambah Kelompok Jadwal
            </button>
        </div>
    </form>

    <div class="iec-info-box mb-4">
        8 kategori kelas IEC (Children, Elementary, Intermediate, Conversation &times; Level 1 &amp; 2) &bull; Kapasitas maksimal 13 siswa per kelompok &bull; Kelas berjalan &ge; 2 bulan tidak menerima siswa baru.
    </div>

    <div class="iec-card">
        <div class="iec-card-title">Daftar Kelompok Kelas IEC</div>
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Kategori Kelas</th>
                        <th>Jadwal</th>
                        <th>Tgl Mulai</th>
                        <th>Siswa</th>
                        <th>Sisa Slot</th>
                        <th>Kapasitas</th>
                        <th>Status Kelas</th>
                        <th>Penerimaan Siswa Baru</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($filteredRows as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['nama'] }}</td>
                            <td>{{ $row['jadwal'] }}</td>
                            <td>{{ $row['periode_mulai'] ?: '—' }}</td>
                            <td>{{ $row['jumlah_siswa'] }}</td>
                            <td class="fw-bold {{ $row['sisa_slot'] > 0 ? 'text-iec' : 'text-iec-danger' }}">{{ $row['sisa_slot'] }}</td>
                            <td>{{ $row['kapasitas'] }}</td>
                            <td>{{ $row['status_kelas'] }}</td>
                            <td>
                                <span class="fw-semibold {{ $row['status_kelompok'] === 'Aktif' ? 'text-iec' : ($row['status_kelompok'] === 'Belum memiliki jadwal' ? 'text-iec-muted' : 'text-iec-danger') }}">
                                    {{ $row['status_penerimaan'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-iec-muted py-4">Belum ada data kategori kelas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Kelompok -->
    <div class="modal fade" id="modalTambahKelas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.data-kelas.store') }}" method="POST" class="modal-content" style="border-radius: 14px;">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec">Tambah Kelompok Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label iec-label">Kategori Kelas (Jenis &amp; Level)</label>
                        <select name="level_id" class="form-select iec-select" required>
                            @foreach($levels as $lvl)
                                <option value="{{ $lvl->id }}">{{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label iec-label">Jadwal</label>
                        <select name="jadwal_id" class="form-select iec-select" required>
                            @foreach($jadwals as $jdw)
                                <option value="{{ $jdw->id }}">{{ $jdw->deskripsi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label iec-label">Tanggal Mulai Kelas</label>
                        <input type="date" name="periode_mulai" class="form-control iec-input" value="{{ now()->toDateString() }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label iec-label">Kuota Maksimal (maks. 13)</label>
                        <input type="number" name="kuota" class="form-control iec-input" value="13" min="1" max="13" required>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-iec">Simpan Kelompok</button>
                </div>
            </form>
        </div>
    </div>
@endsection
