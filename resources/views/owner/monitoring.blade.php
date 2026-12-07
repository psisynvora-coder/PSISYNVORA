@extends('layouts.dashboard')

@section('title', 'Monitoring Periode & Ujian — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <!-- Header Halaman -->
    <div class="iec-banner mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="mb-1">Monitoring Periode &amp; Ujian</h1>
                <p class="mb-0">Pantau perkembangan pembelajaran, penyelesaian periode, dan pelaksanaan ujian setiap kelompok kelas.</p>
            </div>
            <a href="{{ route('owner.laporan') }}" class="btn btn-light fw-semibold px-3 py-2" style="color: #0f6b3a; border-radius: 10px; font-size: 0.86rem;">
                <i class="bi bi-file-earmark-bar-graph me-1" aria-hidden="true"></i>Lihat Laporan
            </a>
        </div>
    </div>

    @include('partials.flash-alerts')

    <!-- Filter Periode (berdasarkan data aktual database) -->
    <div class="iec-card mb-4" style="padding: 16px 20px;">
        <form method="GET" action="{{ route('owner.monitoring') }}" class="row g-3 align-items-end">
            <div class="col-md-6 col-lg-5">
                <label for="filter-periode" class="form-label iec-label mb-1">Filter Periode Mulai Kelas</label>
                <select id="filter-periode" name="periode" class="form-select iec-select" onchange="this.form.submit()">
                    <option value="">Semua Periode Tersedia ({{ $monitoringRows->count() }} kelompok)</option>
                    @foreach($periodeOptions as $opt)
                        <option value="{{ $opt['value'] }}" {{ $selectedPeriode === $opt['value'] ? 'selected' : '' }}>
                            Periode {{ $opt['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-lg-7 d-flex flex-wrap align-items-center justify-content-md-end gap-2">
                @if($selectedPeriode !== '')
                    <a href="{{ route('owner.monitoring') }}" class="btn btn-iec-outline">
                        <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset Filter
                    </a>
                @endif
                <span class="text-iec-muted" style="font-size: 0.82rem;">
                    Menampilkan <strong>{{ $monitoringRows->count() }}</strong> kelompok kelas dari database IEC.
                </span>
            </div>
        </form>
    </div>

    <!-- Ringkasan Monitoring (3 Kartu Konsisten) -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="iec-stat-card h-100 d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px; background: #e8f5ee; color: #0f6b3a;">
                    <i class="bi bi-calendar-check-fill fs-5" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="iec-stat-label">PERIODE BELAJAR SELESAI</div>
                    <div class="iec-stat-value">{{ $periodeSelesaiCount }}</div>
                    <div class="iec-stat-sub">Kelompok yang telah menuntaskan periode</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card h-100 d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px; background: #e8f5ee; color: #0f6b3a;">
                    <i class="bi bi-patch-check-fill fs-5" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="iec-stat-label">UJIAN TERLAKSANA</div>
                    <div class="iec-stat-value">{{ $ujianTerlaksanaCount }}</div>
                    <div class="iec-stat-sub">Kelompok dengan pelaksanaan ujian tercatat</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card h-100 d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px; background: #fef3c7; color: #b45309;">
                    <i class="bi bi-clipboard-check fs-5" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="iec-stat-label">PERLU TINDAK LANJUT</div>
                    <div class="iec-stat-value amber">{{ $perluTindakLanjutCount }}</div>
                    <div class="iec-stat-sub">Periode atau ujian belum selesai sepenuhnya</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Pemantauan Kelompok Kelas -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="iec-card-title mb-1">Pemantauan Kelompok Kelas</div>
                <div class="text-iec-muted" style="font-size: 0.82rem;">
                    Data periode pembelajaran dan pelaksanaan ujian diambil langsung dari catatan aktual sistem IEC.
                </div>
            </div>
        </div>

        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Kelompok Kelas</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Selesai Periode</th>
                        <th>Status Periode</th>
                        <th>Tanggal Ujian</th>
                        <th>Status Ujian</th>
                        <th class="text-end">Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($monitoringRows as $row)
                        @php
                            $detailRows = [
                                ['label' => 'Kelompok Kelas', 'value' => $row['nama_kelompok']],
                                ['label' => 'Jadwal', 'value' => $row['jadwal']],
                                ['label' => 'Guru Pengajar', 'value' => $row['nama_guru']],
                                ['label' => 'Siswa Aktif / Kapasitas', 'value' => $row['jumlah_siswa'] . ' / ' . $row['kapasitas'] . ' siswa (Penerimaan: ' . $row['status_penerimaan'] . ')'],
                                ['label' => 'Tanggal Mulai', 'value' => $row['tgl_mulai']],
                                ['label' => 'Tanggal Selesai Periode', 'value' => $row['tgl_selesai']],
                                ['label' => 'Status Periode', 'value' => $row['status_periode']],
                                ['label' => 'Tanggal Ujian', 'value' => $row['tgl_ujian']],
                                ['label' => 'Status Ujian', 'value' => $row['status_ujian']],
                                ['label' => 'Ringkasan Ujian', 'value' => $row['ringkasan_ujian']],
                                ['label' => 'Catatan Evaluasi', 'value' => $row['catatan_evaluasi']],
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $row['nama_kelompok'] }}</div>
                                <div class="text-iec-muted" style="font-size: 0.76rem;">
                                    {{ $row['jadwal'] }}
                                    @if($row['nama_guru'] !== '—')
                                        &bull; {{ $row['nama_guru'] }}
                                    @endif
                                </div>
                            </td>
                            <td style="white-space: nowrap;">{{ $row['tgl_mulai'] }}</td>
                            <td style="white-space: nowrap;">{{ $row['tgl_selesai'] }}</td>
                            <td>
                                @include('partials.status-badge', [
                                    'status' => $row['status_periode'],
                                    'tone' => $row['status_periode_tone'],
                                    'size' => 'sm',
                                ])
                            </td>
                            <td style="white-space: nowrap;">{{ $row['tgl_ujian'] }}</td>
                            <td>
                                @include('partials.status-badge', [
                                    'status' => $row['status_ujian'],
                                    'tone' => $row['status_ujian_tone'],
                                    'size' => 'sm',
                                ])
                            </td>
                            <td class="text-end" style="white-space: nowrap;">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-iec-outline js-iec-detail"
                                    data-detail-title="Detail Pemantauan — {{ $row['nama_kelompok'] }}"
                                    data-detail-rows='@json($detailRows)'
                                >
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="iec-empty-state">
                                    <i class="bi bi-journal-text" aria-hidden="true"></i>
                                    <p class="mb-0">Belum ada data kelompok kelas pada periode yang dipilih.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bagian Terpisah: Evaluasi Pembukaan Kelas -->
    <div class="iec-card" style="border-left: 4px solid #0f6b3a;">
        <div class="row g-3 align-items-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-mortarboard-fill text-iec" aria-hidden="true"></i>
                    <div class="iec-card-title mb-0">Evaluasi Pembukaan Kelas</div>
                </div>
                <p class="text-iec-muted mb-0" style="font-size: 0.86rem; line-height: 1.55;">
                    Owner menggunakan informasi penyelesaian periode pembelajaran dan pelaksanaan ujian di atas sebagai bahan pertimbangan sebelum membuka kelompok kelas berikutnya. Sistem tidak membuka kelas secara otomatis; setiap keputusan pembukaan kelompok kelas baru tetap dilakukan langsung oleh Owner.
                </p>
            </div>
            <div class="col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
                <a href="{{ route('owner.evaluasi') }}" class="btn btn-iec px-3">
                    Evaluasi Pembukaan Kelas
                </a>
                <a href="{{ route('owner.dashboard') }}" class="btn btn-iec-outline px-3">
                    Dashboard Owner
                </a>
            </div>
        </div>
    </div>
@endsection
