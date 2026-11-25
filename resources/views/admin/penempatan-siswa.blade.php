@extends('layouts.dashboard')

@section('title', 'Penempatan Siswa — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Penempatan Siswa</h1>
        <p>Tinjau kapasitas kelompok dan tempatkan siswa resmi waiting list sesuai urutan peringkat SAW.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 mb-3" style="border-radius: 10px; font-size: 0.88rem;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 mb-3" style="border-radius: 10px; font-size: 0.86rem;">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Filter Kelompok (Seluruh 8 Kategori) -->
    <form method="GET" action="{{ route('admin.penempatan-siswa') }}" class="row g-3 mb-3">
        <div class="col-md-9">
            <select name="kelompok" class="form-select iec-select" onchange="this.form.submit()">
                @forelse($kelasOptions as $opt)
                    <option value="{{ $opt['option_key'] }}" {{ $selectedOption && $selectedOption['option_key'] === $opt['option_key'] ? 'selected' : '' }}>
                        {{ $opt['nama'] }} &mdash; {{ $opt['jadwal'] }} &mdash; {{ $opt['status_kelompok'] }}
                    </option>
                @empty
                    <option value="">Belum ada kelompok kelas</option>
                @endforelse
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-iec-outline w-100">Tampilkan</button>
        </div>
    </form>

    <!-- 3 Capacity Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Kapasitas Maksimal</div>
                <div class="iec-stat-value">{{ $kapasitas }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Sudah Terisi</div>
                <div class="iec-stat-value">{{ $terisi }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Slot Tersedia</div>
                <div class="iec-stat-value {{ $slotTersedia > 0 ? '' : 'text-iec-danger' }}">{{ $slotTersedia }}</div>
            </div>
        </div>
    </div>

    @if($terkunciDuaBulan)
        <div class="alert alert-warning border-0 mb-3" style="border-radius: 10px; font-size: 0.86rem;">
            Kelompok kelas ini sudah berjalan minimal 2 bulan sehingga tidak dapat menerima siswa baru meskipun kuota belum penuh.
        </div>
    @endif

    <!-- Candidates Table -->
    <div class="iec-card mb-4">
        <div class="iec-card-title">Kandidat Resmi Waiting List (Urutan Peringkat SAW)</div>
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Peringkat SAW</th>
                        <th>Nama Calon Siswa</th>
                        <th>Nilai SAW</th>
                        <th>Status</th>
                        <th>Aksi Penempatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($candidates as $c)
                        <tr>
                            <td class="fw-bold text-iec">{{ $c->ranking ?? 'Belum dihitung' }}</td>
                            <td class="fw-semibold">{{ $c->pendaftaran && $c->pendaftaran->siswa ? $c->pendaftaran->siswa->nama : '-' }}</td>
                            <td>{{ $c->skor_saw !== null ? number_format((float) $c->skor_saw, 2) : '—' }}</td>
                            <td class="text-iec fw-semibold">{{ $c->status }}</td>
                            <td>
                                @if($slotTersedia > 0 && $c->ranking !== null && $c->id === $topCandidateId)
                                    <form action="{{ route('admin.penempatan-siswa.proses', $c->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-iec" style="font-size: 0.78rem; padding: 0.32rem 0.8rem;">
                                            Tempatkan Siswa
                                        </button>
                                    </form>
                                @elseif($c->ranking === null)
                                    <span class="text-iec-muted" style="font-size: 0.78rem;">Hitung SAW dahulu</span>
                                @elseif($slotTersedia === 0)
                                    <span class="text-iec-danger" style="font-size: 0.78rem;">Slot tidak tersedia</span>
                                @else
                                    <span class="text-iec-muted" style="font-size: 0.78rem;">Menunggu urutan SAW</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-iec-muted py-4">Belum ada kandidat resmi waiting list pada kelompok ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-3">
        <a href="{{ route('admin.proses-saw', $selectedKelas ? ['kelas_id' => $selectedKelas->id] : []) }}" class="btn btn-iec px-4">Buka Proses SAW</a>
        <a href="{{ route('admin.data-kelas') }}" class="btn btn-iec-outline px-4">Lihat Data Kelas</a>
    </div>
@endsection
