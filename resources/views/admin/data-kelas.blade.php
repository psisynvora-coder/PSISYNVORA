@extends('layouts.dashboard')

@section('title', 'Data Kelas — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@push('styles')
<style>
    .dk-page {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .dk-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
    }

    .dk-title {
        font-size: 1.32rem;
        font-weight: 800;
        color: #102A1E;
        margin: 0;
        line-height: 1.25;
    }

    .dk-filter-bar {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr)) auto;
        gap: 0.65rem;
        align-items: center;
    }

    .dk-filter-actions {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .dk-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #E4EEE8;
        border-radius: 12px;
    }

    .dk-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 0.8125rem;
        min-width: 780px;
    }

    .dk-table thead th {
        background: #EFF7F2;
        color: #1A3A2B;
        font-weight: 700;
        font-size: 0.75rem;
        padding: 0.75rem 0.9rem;
        border-bottom: 1px solid #DCEAE1;
        white-space: nowrap;
        text-align: left;
    }

    .dk-table tbody td {
        padding: 0.78rem 0.9rem;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #1A3025;
        background: #FFFFFF;
    }

    .dk-table tbody tr:last-child td {
        border-bottom: none;
    }

    .dk-table tbody tr:hover td {
        background: #FAFCFB;
    }

    .dk-class-name {
        font-weight: 700;
        color: #102A1E;
        white-space: nowrap;
    }

    .dk-guru-sub {
        font-size: 0.73rem;
        color: #5D7267;
        margin-top: 2px;
    }

    .dk-jenjang-tag {
        display: inline-flex;
        align-items: center;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        background: #E8F6EE;
        color: #086538;
        white-space: nowrap;
    }

    .dk-jenjang-tag--legacy {
        background: #F1F5F3;
        color: #52675D;
        font-weight: 600;
    }

    @media (max-width: 991.98px) {
        .dk-filter-bar {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .dk-filter-bar {
            grid-template-columns: 1fr;
        }

        .dk-filter-actions {
            width: 100%;
        }

        .dk-filter-actions > a {
            flex: 1 1 0;
            text-align: center;
        }
    }
</style>
@endpush

@section('content')
    <div class="dk-page">
        <header class="dk-header">
            <h1 class="dk-title">Daftar Kelompok Kelas IEC</h1>
            <a href="{{ route('admin.penempatan-siswa') }}" class="btn btn-sm btn-iec px-3">
                <i class="bi bi-mortarboard me-1" aria-hidden="true"></i>Penempatan Siswa
            </a>
        </header>

        @include('partials.flash-alerts')

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('admin.data-kelas') }}" class="dk-filter-bar">
            <select name="jenjang" class="form-select iec-select" onchange="this.form.submit()" aria-label="Filter Jenjang">
                <option value="">Semua Jenjang</option>
                @foreach(\App\Models\Kelas::KELOMPOK_JENJANG as $jOpt)
                    <option value="{{ $jOpt }}" {{ ($jenjangFilter ?? '') === $jOpt ? 'selected' : '' }}>{{ $jOpt }}</option>
                @endforeach
            </select>

            <select name="jenis" class="form-select iec-select" onchange="this.form.submit()" aria-label="Filter Jenis Kelas">
                <option value="">Semua Jenis Kelas</option>
                @foreach(['Children', 'Elementary', 'Intermediate', 'Conversation'] as $j)
                    <option value="{{ $j }}" {{ $jenisFilter === $j ? 'selected' : '' }}>{{ $j }}</option>
                @endforeach
            </select>

            <select name="level" class="form-select iec-select" onchange="this.form.submit()" aria-label="Filter Level">
                <option value="">Semua Level</option>
                @foreach(['Level 1', 'Level 2'] as $l)
                    <option value="{{ $l }}" {{ $levelFilter === $l ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>

            <div class="dk-filter-actions">
                <a href="{{ route('admin.data-kelas') }}" class="btn btn-sm btn-iec-outline px-3">Reset</a>
            </div>
        </form>

        <!-- Tabel Daftar Kelompok Kelas IEC -->
        <section class="iec-card p-3">
            <div class="dk-table-wrap">
                <table class="dk-table">
                    <thead>
                        <tr>
                            <th>Kategori / Kelas</th>
                            <th>Jenjang</th>
                            <th>Jadwal</th>
                            <th>Jumlah Siswa</th>
                            <th>Kapasitas</th>
                            <th>Status Kelas</th>
                            <th>Penerimaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($filteredRows as $row)
                            @php
                                $hasKelasRow = !empty($row['id']);
                                $isHistoris = array_key_exists('is_kelas_historis', $row)
                                    ? (bool) $row['is_kelas_historis']
                                    : ($hasKelasRow && empty($row['jenjang_pendidikan']));
                                $jenjangRow = $row['jenjang_pendidikan'] ?? null;
                                $displayNama = $row['nama_kelompok'] ?? $row['nama'];

                                $statusKelasTone = match($row['status_kelas']) {
                                    'Berjalan' => 'green',
                                    'Belum Dimulai' => 'yellow',
                                    'Selesai' => 'gray',
                                    default => 'gray',
                                };

                                $penerimaanLabel = $row['status_penerimaan'];
                                $penerimaanTone = match($row['status_penerimaan']) {
                                    'Aktif' => 'green',
                                    'Penuh' => 'yellow',
                                    'Ditutup' => 'red',
                                    default => 'gray',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="dk-class-name">{{ $displayNama }}</div>
                                    @if(!empty($row['nama_guru']))
                                        <div class="dk-guru-sub">Guru: {{ $row['nama_guru'] }}</div>
                                    @endif
                                    @if(!empty($row['material_summary']['has_material_data']))
                                        <div class="dk-guru-sub">Materi: {{ $row['material_summary']['label'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($jenjangRow)
                                        <span class="dk-jenjang-tag">{{ $jenjangRow }}</span>
                                    @else
                                        <span class="text-iec-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $row['jadwal'] }}</td>
                                <td class="fw-semibold text-nowrap">{{ $row['jumlah_siswa'] }} siswa</td>
                                <td class="text-nowrap">{{ $row['kapasitas'] }} siswa</td>
                                <td>
                                    @include('partials.status-badge', ['status' => $row['status_kelas'], 'tone' => $statusKelasTone, 'size' => 'sm'])
                                </td>
                                <td>
                                    @include('partials.status-badge', ['status' => $penerimaanLabel, 'tone' => $penerimaanTone, 'size' => 'sm'])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="iec-empty-state py-4">
                                        <i class="bi bi-book" aria-hidden="true"></i>
                                        <p class="mb-2">Belum ada data kelompok kelas pada filter ini.</p>
                                        <a href="{{ route('admin.data-kelas') }}" class="btn btn-sm btn-iec-outline">Reset Filter</a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
