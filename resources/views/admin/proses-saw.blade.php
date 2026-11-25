@extends('layouts.dashboard')

@section('title', 'Proses SAW — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Proses SAW</h1>
        <p>Tentukan peringkat prioritas siswa yang sudah resmi masuk waiting list pada kelompok kelas yang aktif menerima siswa baru.</p>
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

    <!-- 1. Pilih Kelompok Kelas -->
    <div class="iec-card mb-3">
        <div class="iec-card-title">1. Pilih Kelompok Kelas</div>
        <form method="GET" action="{{ route('admin.proses-saw') }}" class="row g-3 align-items-center mb-3">
            <div class="col-md-9">
                <select name="kelompok" class="form-select iec-select">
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
                <button type="submit" class="btn btn-iec w-100">Muat Kelompok</button>
            </div>
        </form>

        @if($selectedOption)
            <div class="d-flex flex-wrap align-items-center gap-3" style="font-size: 0.86rem;">
                <span class="text-iec fw-bold">
                    Kapasitas: {{ $selectedOption['kapasitas'] }} siswa &bull;
                    Terisi: {{ $selectedOption['jumlah_siswa'] }} &bull;
                    Slot tersedia: {{ $slotTersedia }}
                </span>
                <span class="badge {{ $kelasEligible ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                    Status: {{ $selectedOption['status_penerimaan'] }}
                </span>
            </div>

            @if(!$kelasEligible)
                <div class="alert alert-warning border-0 mt-3 mb-0" style="border-radius: 10px; font-size: 0.85rem;">
                    @if($selectedOption['status_kelompok'] === 'Belum memiliki jadwal')
                        Kelompok ini belum memiliki jadwal yang ditetapkan. Tambahkan kelompok jadwal terlebih dahulu di menu <strong>Data Kelas</strong> sebelum menjalankan proses SAW.
                    @elseif($terkunciDuaBulan)
                        Kelompok kelas ini sudah berjalan minimal 2 bulan sehingga ditutup untuk penerimaan siswa baru meskipun kapasitas belum penuh. Proses SAW dinonaktifkan untuk kelompok ini.
                    @else
                        Kelompok kelas ini berstatus <strong>{{ $selectedOption['status_kelompok'] }}</strong> sehingga tidak menerima siswa baru. Proses SAW dinonaktifkan untuk kelompok ini.
                    @endif
                </div>
            @endif
        @endif
    </div>

    <!-- 2. Kriteria dan Bobot SAW -->
    <div class="iec-card mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="iec-card-title mb-0">2. Kriteria dan Bobot SAW</div>
            <span class="badge {{ $kriteriaValid ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                Total Bobot: {{ number_format($totalBobot, 2, ',', '.') }}
            </span>
        </div>

        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Kriteria</th>
                        <th>Atribut</th>
                        <th>Bobot</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kriteria as $kr)
                        <tr>
                            <td class="fw-bold text-iec">{{ $kr->kode }}</td>
                            <td class="fw-semibold">{{ $kr->nama_kriteria }}</td>
                            <td>{{ $kr->jenis }}</td>
                            <td class="fw-bold">{{ number_format((float) $kr->bobot, 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-danger py-3">Konfigurasi kriteria SAW belum tersedia di database.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Hasil Perankingan SAW -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="iec-card-title mb-0">3. Hasil Perankingan SAW</div>
            <span class="text-iec-muted fw-semibold" style="font-size: 0.82rem;">
                Kandidat resmi waiting list: <strong>{{ $candidates->count() }} siswa</strong>
            </span>
        </div>

        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Peringkat</th>
                        <th>Nama Siswa</th>
                        <th>Nilai C1</th>
                        <th>Nilai C2</th>
                        <th>Nilai C3</th>
                        <th>Nilai Preferensi Akhir (Vi)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($candidates as $c)
                        <tr>
                            <td class="fw-bold text-iec">{{ $c->ranking ?? 'Belum dihitung' }}</td>
                            <td class="fw-semibold">{{ $c->pendaftaran && $c->pendaftaran->siswa ? $c->pendaftaran->siswa->nama : '-' }}</td>
                            <td>{{ $c->nilai_c1 }}</td>
                            <td>{{ $c->nilai_c2 }}</td>
                            <td>{{ $c->nilai_c3 }}</td>
                            <td class="fw-bold text-iec">{{ $c->skor_saw !== null ? number_format((float) $c->skor_saw, 2, ',', '.') : '—' }}</td>
                            <td>{{ $c->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-iec-muted py-4">
                                Belum ada siswa resmi dalam waiting list untuk kelompok ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. Aksi Hitung dan Lanjut Penempatan -->
    <div class="iec-card">
        <div class="iec-card-title mb-3">4. Aksi Hitung dan Lanjut Penempatan</div>
        <div class="d-flex flex-wrap align-items-center gap-3">
            @if($selectedKelas && $canRunSaw)
                <form action="{{ route('admin.proses-saw.hitung') }}" method="POST">
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                    <button type="submit" class="btn btn-iec px-4">Hitung dan Perbarui Ranking SAW</button>
                </form>
            @else
                <button type="button" class="btn btn-iec px-4" disabled>Hitung dan Perbarui Ranking SAW</button>
            @endif

            @if($selectedKelas && $canProceedPlacement)
                <a href="{{ route('admin.penempatan-siswa', ['kelas_id' => $selectedKelas->id]) }}" class="btn btn-iec-outline px-4">
                    Lanjut Penempatan
                </a>
            @else
                <button type="button" class="btn btn-iec-outline px-4" disabled>Lanjut Penempatan</button>
            @endif
        </div>
    </div>
@endsection
