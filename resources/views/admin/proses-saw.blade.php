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
        <p>Pilih kelompok kelas aktif untuk melihat kandidat resmi Waiting List dan menghitung urutan prioritas SAW.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- 1. Pilih Kelompok Kelas (otomatis memuat saat dipilih) -->
    <div class="iec-card mb-3">
        <div class="iec-card-title mb-2">1. Pilih Kelompok Kelas</div>
        <form method="GET" action="{{ route('admin.proses-saw') }}" class="mb-3">
            <select
                name="kelompok"
                id="selectKelompokSaw"
                class="form-select iec-select"
                onchange="this.form.submit()"
                aria-label="Pilih Kelompok Kelas"
            >
                @forelse($kelasOptions as $opt)
                    <option value="{{ $opt['option_key'] }}" {{ $selectedOption && $selectedOption['option_key'] === $opt['option_key'] ? 'selected' : '' }}>
                        {{ $opt['nama'] }} &mdash; {{ $opt['jadwal'] }} &mdash; {{ $opt['status_kelompok'] }} ({{ $opt['wl_count'] ?? 0 }} kandidat)
                    </option>
                @empty
                    <option value="">Belum ada kelompok kelas</option>
                @endforelse
            </select>
        </form>

        @if($selectedOption)
            <div class="d-flex flex-wrap align-items-center gap-3" style="font-size: 0.86rem;">
                <span class="text-iec fw-bold">
                    {{ $selectedOption['nama'] }} &bull; {{ $selectedOption['jadwal'] }}
                </span>
                <span class="text-iec-muted fw-semibold">
                    Kapasitas: {{ $selectedOption['kapasitas'] }} &bull; Terisi: {{ $selectedOption['jumlah_siswa'] }} &bull; Slot tersedia: {{ $slotTersedia }}
                </span>
                @include('partials.status-badge', [
                    'status' => $selectedOption['status_penerimaan'],
                    'tone' => $kelasEligible ? 'green' : 'red',
                    'size' => 'sm',
                ])
            </div>

            @if(!$kelasEligible)
                <div class="alert alert-warning border-0 mt-3 mb-0" style="border-radius: 10px; font-size: 0.85rem;">
                    @if($selectedOption['status_kelompok'] === 'Belum memiliki jadwal')
                        Kelompok ini belum memiliki jadwal yang ditetapkan. Tambahkan jadwal pada menu <strong>Data Kelas</strong> sebelum menjalankan pengurutan prioritas.
                    @elseif($terkunciDuaBulan)
                        Kelompok kelas ini sudah berjalan minimal 2 bulan sehingga ditutup untuk penerimaan siswa baru. Pengurutan prioritas dinonaktifkan untuk kelompok ini.
                    @else
                        Kelompok kelas ini berstatus <strong>{{ $selectedOption['status_kelompok'] }}</strong> sehingga tidak menerima siswa baru.
                    @endif
                </div>
            @endif
        @endif
    </div>

    <!-- 2. Hasil Pengurutan SAW & Aksi -->
    <div class="iec-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="iec-card-title mb-0">2. Hasil Pengurutan SAW</div>
                <div class="text-iec-muted" style="font-size: 0.82rem;">
                    Jumlah kandidat resmi Waiting List: <strong>{{ $candidates->count() }} siswa</strong>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($selectedKelas && $canRunSaw)
                    <form action="{{ route('admin.proses-saw.hitung') }}" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                        <button
                            type="submit"
                            class="btn btn-iec px-4"
                            data-confirm-title="Konfirmasi Hitung Ranking SAW"
                            data-confirm="Sistem akan menghitung dan memperbarui peringkat prioritas SAW untuk seluruh kandidat resmi Waiting List pada kelompok kelas ini. Lanjutkan?"
                        >
                            Hitung Ranking SAW
                        </button>
                    </form>
                @else
                    <button type="button" class="btn btn-iec px-4" disabled>Hitung Ranking SAW</button>
                @endif

                @if($selectedKelas && $canProceedPlacement)
                    <a href="{{ route('admin.penempatan-siswa', ['kelas_id' => $selectedKelas->id]) }}" class="btn btn-iec-outline px-4">
                        Lanjut Penempatan
                    </a>
                @endif
            </div>
        </div>

        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th style="width: 150px;">Peringkat</th>
                        <th>Nama Siswa</th>
                        <th style="width: 180px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($candidates as $c)
                        @php
                            $cNama = $c->pendaftaran && $c->pendaftaran->siswa ? $c->pendaftaran->siswa->nama : '-';
                        @endphp
                        <tr>
                            <td class="fw-bold text-iec">
                                {{ $c->ranking !== null ? '#' . $c->ranking : 'Belum dihitung' }}
                            </td>
                            <td class="fw-semibold">{{ $cNama }}</td>
                            <td>@include('partials.status-badge', ['status' => $c->status, 'size' => 'sm'])</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                <div class="iec-empty-state">
                                    <i class="bi bi-bar-chart" aria-hidden="true"></i>
                                    <p class="mb-0">Belum ada kandidat Waiting List untuk kelompok ini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
