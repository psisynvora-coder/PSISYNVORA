@extends('layouts.dashboard')

@section('title', 'Laporan & Keuangan IEC — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1>Laporan Operasional &amp; Keuangan IEC</h1>
            <p>Pantau ringkasan pemasukan pembayaran kursus (DP &amp; pelunasan), waiting list, serta aktivitas verifikasi Admin.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('owner.pengaturan-qris') }}" class="btn btn-light fw-semibold px-3 py-2" style="color: #085A34; border-radius: 10px; font-size: 0.85rem;">
                <i class="bi bi-qr-code me-1"></i>Pengaturan QRIS ({{ $qrisActive ? 'Aktif' : 'Nonaktif' }})
            </a>
            <button type="button" class="btn btn-iec-amber px-3 py-2" style="font-size: 0.85rem;" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Cetak / Unduh
            </button>
        </div>
    </div>

    <!-- Filter -->
    <form method="GET" action="{{ route('owner.laporan') }}" class="iec-card mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="filter-level" class="form-label iec-label">Filter Kelompok Kelas</label>
                <select id="filter-level" name="level_id" class="form-select iec-select">
                    <option value="">Semua kelompok kelas</option>
                    @foreach($levels as $lvl)
                        <option value="{{ $lvl->id }}" {{ (int) $selectedLevelId === (int) $lvl->id ? 'selected' : '' }}>
                            {{ trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="filter-metode" class="form-label iec-label">Filter Metode Pembayaran</label>
                <select id="filter-metode" name="metode" class="form-select iec-select">
                    <option value="">Semua metode pembayaran</option>
                    <option value="QRIS" {{ $selectedMetode === 'QRIS' ? 'selected' : '' }}>QRIS Resmi IEC</option>
                    <option value="Tunai" {{ $selectedMetode === 'Tunai' ? 'selected' : '' }}>Tunai di Kantor</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-iec flex-grow-1">Terapkan Filter</button>
                @if($selectedLevelId || $selectedMetode !== '')
                    <a href="{{ route('owner.laporan') }}" class="btn btn-iec-outline">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <!-- Ringkasan Keuangan Owner (1 Kartu Ringkas & Lengkap) -->
    @php
        $totalQris = (int) optional($danaPerMetode->firstWhere('metode_pembayaran', 'QRIS'))->total_nominal;
        $totalTunai = (int) optional($danaPerMetode->firstWhere('metode_pembayaran', 'Tunai'))->total_nominal;
    @endphp
    <div class="iec-card mb-4" style="border-left: 4px solid #097A4A;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="iec-stat-label-normal mb-1">Total Pemasukan Terverifikasi</div>
                <div class="iec-stat-value text-iec" style="font-size: 1.7rem; line-height: 1.2;">
                    Rp {{ number_format($danaTerverifikasi, 0, ',', '.') }}
                </div>
                <div class="text-iec-muted mt-1" style="font-size: 0.8rem;">
                    Dari <strong>{{ $txTerverifikasiCount }}</strong> transaksi &bull;
                    <strong>{{ $siswaLunasCount }}</strong> siswa Lunas &bull;
                    <strong>{{ $siswaDpCount }}</strong> siswa DP Terverifikasi
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge rounded-pill px-3 py-2" style="background-color: #F2F7F4; color: #163322; border: 1px solid #D9E6DF; font-weight: 600; font-size: 0.8rem;">
                    <i class="bi bi-qr-code me-1 text-iec"></i>QRIS: <strong>Rp {{ number_format($totalQris, 0, ',', '.') }}</strong>
                </span>
                <span class="badge rounded-pill px-3 py-2" style="background-color: #F2F7F4; color: #163322; border: 1px solid #D9E6DF; font-weight: 600; font-size: 0.8rem;">
                    <i class="bi bi-cash-coin me-1 text-iec"></i>Tunai: <strong>Rp {{ number_format($totalTunai, 0, ',', '.') }}</strong>
                </span>
                @if($txMenungguCount > 0)
                    <span class="badge rounded-pill px-3 py-2" style="background-color: #FEF3C7; color: #92400E; font-weight: 600; font-size: 0.8rem;">
                        <i class="bi bi-hourglass-split me-1"></i>{{ $txMenungguCount }} menunggu verifikasi Admin
                    </span>
                @else
                    <span class="badge rounded-pill px-3 py-2" style="background-color: #EBF6F0; color: #085A34; font-weight: 600; font-size: 0.8rem;">
                        <i class="bi bi-check-circle me-1"></i>0 menunggu verifikasi Admin
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- 4 Operational Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Total Calon Siswa</div>
                <div class="iec-stat-value">{{ $totalCalonSiswa }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Waiting List Aktif</div>
                <div class="iec-stat-value">{{ $totalWaitingList }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Kelompok Kelas</div>
                <div class="iec-stat-value">{{ $totalKelompokKelas }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Kapasitas per Kelompok</div>
                <div class="iec-stat-value">{{ $kapasitasMaksimal }}</div>
            </div>
        </div>
    </div>

    <!-- Riwayat Transaksi Pembayaran Terbaru (Audit Keuangan Owner) -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="iec-card-title mb-0">Riwayat Transaksi Pembayaran Terbaru</div>
                <div class="text-iec-muted" style="font-size: 0.82rem;">
                    Catatan dana masuk yang diverifikasi oleh Admin ke rekening/QRIS resmi IEC.
                </div>
            </div>
        </div>

        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama Siswa &amp; Kelas</th>
                        <th>Jenis &amp; Metode</th>
                        <th class="iec-num">Nominal</th>
                        <th>Status Transaksi</th>
                        <th>Status Tagihan Siswa</th>
                        <th>Diverifikasi Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksiTerbaru as $tx)
                        @php
                            $p = $tx->pendaftaran;
                            $namaSiswa = ($p && $p->siswa) ? $p->siswa->nama : '-';
                            $lvl = ($p && $p->kelas && $p->kelas->level) ? $p->kelas->level : ($p ? $p->level : null);
                            $kelasLabel = $lvl ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) : 'Belum ditentukan';
                            $tone = $tx->status === 'Terverifikasi'
                                ? 'green'
                                : ($tx->status === 'Perlu Perbaikan' ? 'red' : 'yellow');
                            $summary = $tx->tagihan_summary ?? null;
                            $statusTagihan = $summary['status_tagihan'] ?? $tx->status;
                            $isLunas = !empty($summary['is_lunas']);
                            $sisaTagihan = (int) ($summary['sisa_tagihan'] ?? 0);
                            $tagihanTone = $isLunas
                                ? 'green'
                                : ($statusTagihan === 'DP Terverifikasi'
                                    ? 'blue'
                                    : ($statusTagihan === 'Perlu Perbaikan' ? 'red' : 'yellow'));
                        @endphp
                        <tr>
                            <td style="white-space: nowrap;">
                                <div class="fw-semibold">{{ $tx->created_at ? $tx->created_at->format('d M Y') : '-' }}</div>
                                <div class="text-iec-muted" style="font-size: 0.76rem;">{{ $tx->created_at ? $tx->created_at->format('H:i') . ' WITA' : '' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $namaSiswa }}</div>
                                <div class="text-iec-muted" style="font-size: 0.78rem;">{{ $kelasLabel }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $tx->jenis_pembayaran ?: 'DP' }}</div>
                                <div class="text-iec-muted" style="font-size: 0.78rem;">{{ $tx->metode_pembayaran ?: '-' }}</div>
                            </td>
                            <td class="iec-num fw-bold text-iec">
                                Rp {{ number_format((int) $tx->nominal, 0, ',', '.') }}
                            </td>
                            <td>
                                @include('partials.status-badge', ['status' => $tx->status, 'tone' => $tone, 'size' => 'sm'])
                            </td>
                            <td>
                                @include('partials.status-badge', ['status' => $statusTagihan, 'tone' => $tagihanTone, 'size' => 'sm'])
                                @if($summary)
                                    <div class="text-iec-muted mt-1" style="font-size: 0.74rem;">
                                        @if($isLunas)
                                            Sisa: <strong>Rp 0</strong>
                                        @elseif($sisaTagihan > 0)
                                            Sisa: <strong>Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</strong>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($tx->verifier)
                                    <div class="fw-semibold" style="font-size: 0.84rem;">{{ $tx->verifier->name }}</div>
                                    @if($tx->verified_at)
                                        <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $tx->verified_at->format('d M Y, H:i') }}</div>
                                    @endif
                                @else
                                    <span class="text-iec-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-iec-muted py-4">
                                Belum ada transaksi pembayaran tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Waiting List Bars -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-3">Ringkasan Waiting List per Kelompok</div>
        @if($wlSummaryRows->isNotEmpty())
            <div class="d-flex flex-column gap-3">
                @foreach($wlSummaryRows as $row)
                    <div class="d-flex align-items-center gap-3">
                        <div class="fw-bold" style="width: 185px; font-size: 0.88rem;">{{ $row['nama'] }}</div>
                        <div class="iec-bar-track flex-grow-1">
                            <div class="iec-bar-fill" style="width: {{ $row['pct'] }}%;"></div>
                        </div>
                        <div class="text-iec fw-bold text-end" style="width: 32px;">{{ $row['count'] }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-iec-muted" style="font-size: 0.86rem;">Belum ada data kelompok kelas.</div>
        @endif
    </div>

    <!-- Catatan Laporan -->
    <div class="iec-card">
        <div class="iec-card-title mb-3">Catatan Tata Kelola Keuangan &amp; Operasional</div>
        <ul class="list-unstyled mb-0 text-iec-secondary" style="font-size: 0.88rem; line-height: 1.85;">
            <li>&bull; <strong>Pemisahan tugas keuangan:</strong> Pengaturan QRIS resmi &amp; rekapitulasi dana masuk berada di bawah kendali <strong>Owner</strong>, sementara <strong>Admin</strong> fokus melakukan verifikasi bukti bayar operasional.</li>
            <li>&bull; Kapasitas maksimal 13 siswa pada setiap kelompok jadwal.</li>
            <li>&bull; Kenaikan Level 1 ke Level 2 memerlukan kelulusan ujian.</li>
        </ul>
    </div>
@endsection
