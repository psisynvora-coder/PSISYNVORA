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

    <!-- Filter Row -->
    <form method="GET" action="{{ route('admin.waiting-list') }}" class="row g-3 align-items-center mb-3">
        <div class="col-md-5">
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
        <div class="col-md-3">
            <button type="submit" class="btn btn-iec w-100">Terapkan Filter</button>
        </div>
    </form>

    <div class="iec-info-box mb-4">
        <strong>{{ $waitingLists->count() }}</strong> siswa resmi dalam waiting list &bull; Urutan prioritas mengikuti hasil perhitungan SAW pada masing-masing kelompok.
    </div>

    <div class="iec-card mb-4">
        <div class="iec-card-title">Antrean Resmi Waiting List</div>
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Peringkat SAW</th>
                        <th>Nama Calon Siswa</th>
                        <th>Kelompok Tujuan</th>
                        <th>Jadwal</th>
                        <th>Nilai SAW</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($waitingLists as $wl)
                        @php
                            $nama = $wl->pendaftaran && $wl->pendaftaran->siswa ? $wl->pendaftaran->siswa->nama : '-';
                            $lvl = $wl->kelas && $wl->kelas->level ? $wl->kelas->level : null;
                            $kelompok = $lvl ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) : '-';
                            $jadwal = $wl->kelas && $wl->kelas->jadwal ? $wl->kelas->jadwal->deskripsi : '-';
                        @endphp
                        <tr>
                            <td class="fw-bold text-iec">{{ $wl->ranking ?? 'Belum dihitung' }}</td>
                            <td class="fw-semibold">{{ $nama }}</td>
                            <td>{{ $kelompok }}</td>
                            <td>{{ $jadwal }}</td>
                            <td>{{ $wl->skor_saw !== null ? number_format((float) $wl->skor_saw, 2) : '—' }}</td>
                            <td class="text-iec fw-bold">{{ $wl->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-iec-muted py-4">Belum ada siswa resmi dalam waiting list pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-3">
        <a href="{{ route('admin.proses-saw') }}" class="btn btn-iec px-4">Buka Proses SAW</a>
        <a href="{{ route('admin.penempatan-siswa') }}" class="btn btn-iec-outline px-4">Penempatan Siswa</a>
    </div>
@endsection
