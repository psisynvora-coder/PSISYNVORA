@extends('layouts.dashboard')

@section('title', 'Evaluasi Pembukaan Kelas — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner mb-4">
        <h1>Evaluasi Pembukaan Kelas</h1>
        <p>Tinjau antrean resmi, kesiapan periode, dan hasil evaluasi seluruh 8 kategori kelas IEC (4 jenis kelas &times; 2 level).</p>
    </div>

    @include('partials.flash-alerts')

    <!-- Filter & Action Bar -->
    <div class="iec-card mb-4" style="padding: 16px 20px;">
        <div class="row g-3 align-items-end">
            <div class="col-md-8">
                <form method="GET" action="{{ route('owner.evaluasi') }}" class="row g-3">
                    <div class="col-md-7">
                        <label for="filter-level" class="form-label iec-label mb-1">Kategori Kelompok Kelas (8 Kategori)</label>
                        <select id="filter-level" name="level_id" class="form-select iec-select" onchange="this.form.submit()">
                            <option value="">Semua kelompok (8 kategori)</option>
                            @foreach($levels as $lvl)
                                <option value="{{ $lvl->id }}" {{ $selectedLevelId === (int) $lvl->id ? 'selected' : '' }}>
                                    {{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="filter-hasil" class="form-label iec-label mb-1">Hasil Evaluasi</label>
                        <select id="filter-hasil" name="hasil" class="form-select iec-select" onchange="this.form.submit()">
                            <option value="">Semua hasil</option>
                            <option value="Layak" {{ $selectedHasil === 'Layak' ? 'selected' : '' }}>Layak</option>
                            <option value="Belum" {{ $selectedHasil === 'Belum' ? 'selected' : '' }}>Belum</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="col-md-4 d-flex gap-2">
                @if($selectedLevelId || $selectedHasil !== '')
                    <a href="{{ route('owner.evaluasi') }}" class="btn btn-iec-outline">Reset</a>
                @endif
                <form method="POST" action="{{ route('owner.evaluasi.run') }}" class="flex-grow-1 m-0">
                    @csrf
                    <button type="submit" class="btn btn-iec w-100">
                        <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Evaluasi ulang
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Kelompok Peminat & Pembukaan Kelas (Rule-Based per Level + Jadwal) -->
    @if(isset($groupEvaluations) && $groupEvaluations->isNotEmpty())
        <div class="iec-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="iec-card-title mb-0">Kelompok Peminat &amp; Pembukaan Kelas ({{ $groupEvaluations->count() }})</div>
                <span class="text-iec-muted" style="font-size: 0.82rem;">Total calon siswa = peminat (menunggu pembukaan) + waiting list kelompok tersebut.</span>
            </div>
            <div class="table-responsive iec-table-wrap">
                <table class="iec-table">
                    <thead>
                        <tr>
                            <th>Kelompok &amp; Jadwal</th>
                            <th>Peminat</th>
                            <th>Waiting List</th>
                            <th>Total Calon</th>
                            <th>Status Rule-Based</th>
                            <th class="text-end">Aksi Owner</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($groupEvaluations as $grp)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $grp['nama_kelompok'] }}</div>
                                    <div class="text-iec-muted" style="font-size: 0.78rem;">{{ $grp['jadwal_deskripsi'] }}</div>
                                    <div class="text-iec-muted mt-1" style="font-size: 0.75rem;">{{ $grp['alasan'] }}</div>
                                </td>
                                <td class="fw-semibold">{{ $grp['jumlah_peminat'] }}</td>
                                <td>{{ $grp['jumlah_waiting_list'] }}</td>
                                <td class="fw-bold">{{ $grp['jumlah_calon_siswa'] }}</td>
                                <td>
                                    @if($grp['is_layak'])
                                        @include('partials.status-badge', ['status' => 'Layak dibuka', 'tone' => 'green', 'size' => 'sm'])
                                    @elseif($grp['pendaftaran_ditutup'])
                                        @include('partials.status-badge', ['status' => 'Pendaftaran ditutup', 'tone' => 'red', 'size' => 'sm'])
                                    @else
                                        @include('partials.status-badge', ['status' => 'Belum layak', 'tone' => 'yellow', 'size' => 'sm'])
                                    @endif
                                </td>
                                <td class="text-end" style="white-space: nowrap;">
                                    @if($grp['is_layak'])
                                        <form method="POST" action="{{ route('owner.kelas.buka-kelompok') }}" class="m-0 d-inline">
                                            @csrf
                                            <input type="hidden" name="level_id" value="{{ $grp['level_id'] }}">
                                            <input type="hidden" name="jadwal_id" value="{{ $grp['jadwal_id'] }}">
                                            <button type="submit" class="btn btn-sm btn-iec" data-confirm="Buka kelompok kelas {{ $grp['nama_kelompok'] }} ({{ $grp['jadwal_deskripsi'] }}) sekarang? Semua peminat akan menerima notifikasi bayar DP.">
                                                <i class="bi bi-door-open me-1" aria-hidden="true"></i>Buka kelas
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn-sm btn-iec-outline" disabled title="{{ $grp['alasan'] }}">
                                            Belum layak
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Evaluation Table -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="iec-card-title mb-0">Hasil Evaluasi per Kategori Kelas ({{ $filteredRows->count() }})</div>
            <span class="text-iec-muted" style="font-size: 0.82rem;">Syarat minimal pembukaan kelompok baru: 5–13 calon siswa &amp; kesiapan periode/ujian.</span>
        </div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Kelompok Kelas</th>
                        <th>Antrean Resmi</th>
                        <th>Periode / Ujian</th>
                        <th>Hasil</th>
                        <th>Status</th>
                        <th class="text-end">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($filteredRows as $row)
                        @php
                            $detailRows = [
                                ['label' => 'Kategori Kelas', 'value' => $row['nama']],
                                ['label' => 'Jumlah Kelompok Terdaftar', 'value' => $row['jumlah_kelompok'] . ' kelompok'],
                                ['label' => 'Antrean Resmi Waiting List', 'value' => $row['antrean'] . ' calon siswa (batas minimal 5, maks. 13)'],
                                ['label' => 'Kondisi Periode / Ujian', 'value' => $row['periode_ujian']],
                                ['label' => 'Hasil Evaluasi', 'value' => $row['hasil']],
                                ['label' => 'Status', 'value' => $row['status']],
                                ['label' => 'Catatan Evaluasi', 'value' => $row['ringkasan_catatan']],
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $row['nama'] }}</div>
                                <div class="text-iec-muted" style="font-size: 0.76rem;">{{ $row['jumlah_kelompok'] }} kelompok terdaftar</div>
                            </td>
                            <td class="fw-semibold">{{ $row['antrean'] }}</td>
                            <td>{{ $row['periode_ujian'] }}</td>
                            <td>
                                @include('partials.status-badge', [
                                    'status' => $row['hasil'],
                                    'tone' => $row['hasil'] === 'Layak' ? 'green' : 'gray',
                                    'size' => 'sm',
                                ])
                            </td>
                            <td>
                                @include('partials.status-badge', [
                                    'status' => $row['status'],
                                    'tone' => $row['hasil'] === 'Layak' ? 'green' : 'yellow',
                                    'size' => 'sm',
                                ])
                            </td>
                            <td class="text-end" style="white-space: nowrap;">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-iec-outline js-iec-detail"
                                    data-detail-title="Rincian Evaluasi — {{ $row['nama'] }}"
                                    data-detail-rows='@json($detailRows)'
                                >
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="iec-empty-state">
                                    <i class="bi bi-clipboard2-check" aria-hidden="true"></i>
                                    <p class="mb-0">Tidak ada kategori kelas yang cocok dengan filter ini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="iec-info-box d-flex flex-wrap justify-content-between align-items-center gap-3">
        <span>Pembukaan kelompok kelas baru tetap menjadi keputusan langsung Owner IEC berdasarkan hasil evaluasi di atas.</span>
        <a href="{{ route('owner.dashboard') }}" class="btn btn-sm btn-iec">Buka Dashboard Owner</a>
    </div>
@endsection
