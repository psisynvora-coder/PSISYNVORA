@extends('layouts.dashboard')

@section('title', 'Pengurutan Prioritas — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb mb-0" style="font-size: 0.86rem;">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-iec text-decoration-none fw-semibold">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Pengurutan Prioritas</li>
        </ol>
    </nav>

    <div class="iec-banner">
        <h1>Pengurutan Prioritas</h1>
        <p>Tentukan peringkat prioritas siswa yang sudah resmi masuk Waiting List pada Kelompok Kelas aktif.</p>
    </div>

    @include('partials.flash-alerts')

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
                @include('partials.status-badge', [
                    'status' => 'Status: ' . $selectedOption['status_penerimaan'],
                    'tone' => $kelasEligible ? 'green' : 'red',
                    'size' => 'sm',
                ])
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

        <div class="table-responsive iec-table-wrap">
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

        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Peringkat</th>
                        <th>Nama Siswa</th>
                        <th class="d-none d-md-table-cell">Nilai C1</th>
                        <th class="d-none d-md-table-cell">Nilai C2</th>
                        <th class="d-none d-md-table-cell">Nilai C3</th>
                        <th>Nilai Preferensi Akhir (Vi)</th>
                        <th>Status</th>
                        <th class="d-md-none text-end">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($candidates as $c)
                        @php
                            $cNama = $c->pendaftaran && $c->pendaftaran->siswa ? $c->pendaftaran->siswa->nama : '-';
                            $sawDetailRows = [
                                ['label' => 'Peringkat SAW', 'value' => $c->ranking ?? 'Belum dihitung'],
                                ['label' => 'Nama Siswa', 'value' => $cNama],
                                ['label' => 'Nilai C1 (Lama Menunggu)', 'value' => $c->nilai_c1],
                                ['label' => 'Nilai C2 (Kecocokan Jadwal)', 'value' => $c->nilai_c2],
                                ['label' => 'Nilai C3 (Kesediaan Kelas Berjalan)', 'value' => $c->nilai_c3],
                                ['label' => 'Nilai Preferensi Akhir (Vi)', 'value' => $c->skor_saw !== null ? number_format((float) $c->skor_saw, 2, ',', '.') : '—'],
                                ['label' => 'Status', 'value' => $c->status],
                            ];
                        @endphp
                        <tr>
                            <td class="fw-bold text-iec">{{ $c->ranking ?? 'Belum dihitung' }}</td>
                            <td class="fw-semibold">{{ $cNama }}</td>
                            <td class="d-none d-md-table-cell">{{ $c->nilai_c1 }}</td>
                            <td class="d-none d-md-table-cell">{{ $c->nilai_c2 }}</td>
                            <td class="d-none d-md-table-cell">{{ $c->nilai_c3 }}</td>
                            <td class="fw-bold text-iec">{{ $c->skor_saw !== null ? number_format((float) $c->skor_saw, 2, ',', '.') : '—' }}</td>
                            <td>@include('partials.status-badge', ['status' => $c->status, 'size' => 'sm'])</td>
                            <td class="d-md-none text-end">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-iec-outline iec-mobile-detail-btn js-iec-detail"
                                    data-detail-title="Detail Perhitungan SAW"
                                    data-detail-rows='@json($sawDetailRows)'
                                >
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="iec-empty-state">
                                    <i class="bi bi-bar-chart" aria-hidden="true"></i>
                                    <p>Belum ada siswa resmi dalam waiting list untuk kelompok ini.</p>
                                    <a href="{{ route('admin.waiting-list') }}" class="btn btn-sm btn-iec-outline">Lihat Daftar Waiting List</a>
                                </div>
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
                    <button
                        type="submit"
                        class="btn btn-iec px-4"
                        data-confirm-title="Konfirmasi Pengurutan Prioritas"
                        data-confirm="Sistem akan menghitung ulang skor dan peringkat prioritas untuk seluruh siswa resmi Waiting List pada kelompok kelas ini. Lanjutkan?"
                    >
                        Hitung dan Perbarui Ranking SAW
                    </button>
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
