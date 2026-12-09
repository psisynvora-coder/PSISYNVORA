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
            <p>Pantau seluruh penerimaan QRIS BSI dan Tunai yang telah diverifikasi Admin, rincian DP &amp; pelunasan, jalur siswa, serta riwayat pemeriksaan secara otomatis tanpa persetujuan ulang.</p>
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

    <!-- Filter & Pencarian Lengkap Laporan Keuangan Owner -->
    <form method="GET" action="{{ route('owner.laporan') }}" class="iec-card mb-4" id="ownerLaporanFilterForm">
        <div class="row g-2 align-items-end">
            <div class="col-md-4 col-lg-3">
                <label for="filter-q" class="form-label iec-label">Cari Siswa / ID Transaksi</label>
                <input type="text" id="filter-q" name="q" value="{{ $search ?? '' }}" class="form-control iec-input" placeholder="Nama siswa, TX-00001, KWT-...">
            </div>

            <div class="col-md-4 col-lg-2">
                <label for="filter-periode" class="form-label iec-label">Periode</label>
                <select id="filter-periode" name="periode" class="form-select iec-select">
                    <option value="" {{ ($selectedPeriode ?? '') === '' ? 'selected' : '' }}>Semua Periode</option>
                    <option value="harian" {{ ($selectedPeriode ?? '') === 'harian' ? 'selected' : '' }}>Harian</option>
                    <option value="bulanan" {{ ($selectedPeriode ?? '') === 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                    <option value="tahunan" {{ ($selectedPeriode ?? '') === 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                    <option value="rentang" {{ ($selectedPeriode ?? '') === 'rentang' ? 'selected' : '' }}>Rentang Tanggal</option>
                </select>
            </div>

            <div class="col-md-4 col-lg-2 js-period-field {{ ($selectedPeriode ?? '') === 'harian' ? '' : 'd-none' }}" data-period="harian">
                <label for="filter-tanggal" class="form-label iec-label">Tanggal</label>
                <input type="date" id="filter-tanggal" name="tanggal" value="{{ $filterTanggal ?? now()->toDateString() }}" class="form-control iec-input">
            </div>

            <div class="col-md-4 col-lg-2 js-period-field {{ ($selectedPeriode ?? '') === 'bulanan' ? '' : 'd-none' }}" data-period="bulanan">
                <label for="filter-bulan" class="form-label iec-label">Bulan</label>
                <input type="month" id="filter-bulan" name="bulan" value="{{ $filterBulan ?? now()->format('Y-m') }}" class="form-control iec-input">
            </div>

            <div class="col-md-4 col-lg-2 js-period-field {{ ($selectedPeriode ?? '') === 'tahunan' ? '' : 'd-none' }}" data-period="tahunan">
                <label for="filter-tahun" class="form-label iec-label">Tahun</label>
                <input type="number" id="filter-tahun" name="tahun" min="2020" max="2100" value="{{ $filterTahun ?? now()->format('Y') }}" class="form-control iec-input">
            </div>

            <div class="col-md-4 col-lg-2 js-period-field {{ ($selectedPeriode ?? '') === 'rentang' ? '' : 'd-none' }}" data-period="rentang">
                <label for="filter-mulai" class="form-label iec-label">Dari Tanggal</label>
                <input type="date" id="filter-mulai" name="tanggal_mulai" value="{{ $filterMulai ?? '' }}" class="form-control iec-input">
            </div>

            <div class="col-md-4 col-lg-2 js-period-field {{ ($selectedPeriode ?? '') === 'rentang' ? '' : 'd-none' }}" data-period="rentang">
                <label for="filter-selesai" class="form-label iec-label">Sampai Tanggal</label>
                <input type="date" id="filter-selesai" name="tanggal_selesai" value="{{ $filterSelesai ?? '' }}" class="form-control iec-input">
            </div>

            <div class="col-md-4 col-lg-2">
                <label for="filter-metode" class="form-label iec-label">Metode</label>
                <select id="filter-metode" name="metode" class="form-select iec-select">
                    <option value="">Semua Metode</option>
                    <option value="QRIS" {{ ($selectedMetode ?? '') === 'QRIS' ? 'selected' : '' }}>QRIS BSI</option>
                    <option value="Tunai" {{ ($selectedMetode ?? '') === 'Tunai' ? 'selected' : '' }}>Tunai (Cash)</option>
                </select>
            </div>

            <div class="col-md-4 col-lg-2">
                <label for="filter-jenis" class="form-label iec-label">Jenis Bayar</label>
                <select id="filter-jenis" name="jenis" class="form-select iec-select">
                    <option value="">Semua Jenis</option>
                    <option value="DP" {{ ($selectedJenis ?? '') === 'DP' ? 'selected' : '' }}>DP</option>
                    <option value="Pelunasan" {{ ($selectedJenis ?? '') === 'Pelunasan' ? 'selected' : '' }}>Pelunasan</option>
                    <option value="Lunas" {{ ($selectedJenis ?? '') === 'Lunas' ? 'selected' : '' }}>Lunas Langsung</option>
                </select>
            </div>

            <div class="col-md-4 col-lg-2">
                <label for="filter-jalur" class="form-label iec-label">Jalur Siswa</label>
                <select id="filter-jalur" name="jalur" class="form-select iec-select">
                    <option value="">Semua Jalur</option>
                    <option value="{{ \App\Services\WaitingListService::JALUR_SISWA_BARU }}" {{ ($selectedJalur ?? '') === \App\Services\WaitingListService::JALUR_SISWA_BARU ? 'selected' : '' }}>Siswa Baru</option>
                    <option value="{{ \App\Services\WaitingListService::JALUR_PERNAH_KURSUS }}" {{ ($selectedJalur ?? '') === \App\Services\WaitingListService::JALUR_PERNAH_KURSUS ? 'selected' : '' }}>Pernah Kursus</option>
                </select>
            </div>

            <div class="col-md-4 col-lg-2">
                <label for="filter-status" class="form-label iec-label">Status Transaksi</label>
                <select id="filter-status" name="status" class="form-select iec-select">
                    <option value="">Semua Status</option>
                    @foreach(['Terverifikasi', 'Menunggu Pemeriksaan Admin', 'Perlu Perbaikan', 'Menunggu Konfirmasi Owner'] as $stOpt)
                        <option value="{{ $stOpt }}" {{ ($selectedStatus ?? '') === $stOpt ? 'selected' : '' }}>{{ $stOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 col-lg-2">
                <label for="filter-level" class="form-label iec-label">Kelompok Kelas</label>
                <select id="filter-level" name="level_id" class="form-select iec-select">
                    <option value="">Semua Kelompok</option>
                    @foreach($levels as $lvl)
                        <option value="{{ $lvl->id }}" {{ (int) ($selectedLevelId ?? 0) === (int) $lvl->id ? 'selected' : '' }}>
                            {{ trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-iec flex-grow-1">Terapkan Filter</button>
                <a href="{{ route('owner.laporan') }}" class="btn btn-iec-outline">Reset</a>
            </div>
        </div>
    </form>

    <!-- Ringkasan Keuangan Owner (HANYA Transaksi Terverifikasi) -->
    <div class="iec-card mb-4" style="border-left: 4px solid #097A4A;">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <div class="iec-stat-label-normal mb-1">Total Penerimaan Pembayaran (Terverifikasi)</div>
                <div class="iec-stat-value text-iec" style="font-size: 1.75rem; line-height: 1.2;">
                    Rp {{ number_format($danaTerverifikasi ?? 0, 0, ',', '.') }}
                </div>
                <div class="text-iec-muted mt-1" style="font-size: 0.8rem;">
                    Dari <strong>{{ $txTerverifikasiCount ?? 0 }}</strong> transaksi terverifikasi &bull;
                    <strong>{{ $siswaLunasCount ?? 0 }}</strong> siswa Lunas &bull;
                    <strong>{{ $siswaDpCount ?? 0 }}</strong> siswa DP Terverifikasi
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge rounded-pill px-3 py-2" style="background-color: #FEF3C7; color: #92400E; font-weight: 600; font-size: 0.78rem;">
                    <i class="bi bi-hourglass-split me-1"></i>{{ $txMenungguCount ?? 0 }} menunggu pemeriksaan Admin (tidak dihitung)
                </span>
                @if(($txPerluPerbaikanCount ?? 0) > 0)
                    <span class="badge rounded-pill px-3 py-2" style="background-color: #FEE2E2; color: #B91C1C; font-weight: 600; font-size: 0.78rem;">
                        <i class="bi bi-exclamation-circle me-1"></i>{{ $txPerluPerbaikanCount }} perlu perbaikan (tidak dihitung)
                    </span>
                @endif
            </div>
        </div>

        <div class="row g-2">
            <div class="col-sm-6 col-xl-3">
                <div class="p-3 rounded-3 h-100" style="background: #F4FAF6; border: 1px solid #D7EAE0;">
                    <div class="small text-iec-muted fw-semibold"><i class="bi bi-qr-code me-1 text-iec"></i>Penerimaan QRIS BSI</div>
                    <div class="fw-bold text-dark fs-5 mt-1">Rp {{ number_format($totalQris ?? 0, 0, ',', '.') }}</div>
                    <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $txQrisCount ?? 0 }} transaksi terverifikasi</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="p-3 rounded-3 h-100" style="background: #FFFBF2; border: 1px solid #F3E2BA;">
                    <div class="small text-iec-muted fw-semibold"><i class="bi bi-cash-coin me-1" style="color: #B45309;"></i>Penerimaan Tunai (Cash)</div>
                    <div class="fw-bold text-dark fs-5 mt-1">Rp {{ number_format($totalTunai ?? 0, 0, ',', '.') }}</div>
                    <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $txTunaiCount ?? 0 }} transaksi terverifikasi</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="p-3 rounded-3 h-100" style="background: #F3F7FD; border: 1px solid #D3E1F5;">
                    <div class="small text-iec-muted fw-semibold"><i class="bi bi-wallet2 me-1 text-primary"></i>Total Pembayaran DP</div>
                    <div class="fw-bold text-dark fs-5 mt-1">Rp {{ number_format($totalDp ?? 0, 0, ',', '.') }}</div>
                    <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $txDpCount ?? 0 }} transaksi DP</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="p-3 rounded-3 h-100" style="background: #F4FAF6; border: 1px solid #D7EAE0;">
                    <div class="small text-iec-muted fw-semibold"><i class="bi bi-check2-all me-1 text-success"></i>Pelunasan &amp; Lunas</div>
                    <div class="fw-bold text-dark fs-5 mt-1">Rp {{ number_format(($totalPelunasan ?? 0) + ($totalLunasLangsung ?? 0), 0, ',', '.') }}</div>
                    <div class="text-iec-muted" style="font-size: 0.75rem;">
                        Pelunasan: Rp {{ number_format($totalPelunasan ?? 0, 0, ',', '.') }} ({{ $txPelunasanCount ?? 0 }}) &bull;
                        Lunas: Rp {{ number_format($totalLunasLangsung ?? 0, 0, ',', '.') }} ({{ $txLunasLangsungCount ?? 0 }})
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-3 mt-3 pt-2 border-top" style="font-size: 0.8rem; border-color: #E7F0EB !important;">
            <div>
                <span class="text-iec-muted">Jalur Siswa Baru:</span>
                <strong class="text-dark">Rp {{ number_format($totalJalurBaru ?? 0, 0, ',', '.') }}</strong>
                <span class="text-iec-muted">({{ $txJalurBaruCount ?? 0 }} transaksi)</span>
            </div>
            <div>
                <span class="text-iec-muted">Jalur Siswa Pernah Kursus:</span>
                <strong class="text-dark">Rp {{ number_format($totalJalurPernah ?? 0, 0, ',', '.') }}</strong>
                <span class="text-iec-muted">({{ $txJalurPernahCount ?? 0 }} transaksi)</span>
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

    <!-- Riwayat Transaksi Pembayaran (Audit Keuangan Owner) -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="iec-card-title mb-0">Riwayat Transaksi Pembayaran</div>
                <div class="text-iec-muted" style="font-size: 0.82rem;">
                    Klik tombol <strong>Detail</strong> pada setiap transaksi untuk melihat bukti QRIS / nomor kuitansi tunai, petugas penerima, serta riwayat pemeriksaan &amp; perbaikan.
                </div>
            </div>
        </div>

        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>Nama Siswa &amp; Jalur</th>
                        <th>Jenis &amp; Metode</th>
                        <th class="iec-num">Nominal</th>
                        <th>Tanggal &amp; Waktu Bayar</th>
                        <th>Status</th>
                        <th>Verifikator &amp; Waktu</th>
                        <th class="text-end">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksiTerbaru as $tx)
                        @php
                            $p = $tx->pendaftaran;
                            $namaSiswa = ($p && $p->siswa) ? $p->siswa->nama : '-';
                            $waSiswa = ($p && $p->siswa) ? $p->siswa->no_whatsapp : '-';
                            $lvl = ($p && $p->kelas && $p->kelas->level) ? $p->kelas->level : ($p ? $p->level : null);
                            $kelasLabel = $lvl ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) : 'Belum ditentukan';
                            $tone = $tx->status === 'Terverifikasi'
                                ? 'green'
                                : ($tx->status === 'Perlu Perbaikan' ? 'red' : 'yellow');
                            $payMoment = $tx->tanggal_bayar ?? $tx->created_at;
                            $actorName = $tx->verifier
                                ? $tx->verifier->name
                                : ($tx->adminReviewer ? $tx->adminReviewer->name : null);
                            $actorTime = $tx->verified_at
                                ? $tx->verified_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                                : ($tx->admin_reviewed_at ? $tx->admin_reviewed_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : null);
                        @endphp
                        <tr>
                            <td style="white-space: nowrap;">
                                <div class="fw-bold text-dark">{{ $tx->formattedCode() }}</div>
                                @if(!empty($tx->nomor_kuitansi))
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">{{ $tx->nomor_kuitansi }}</div>
                                @elseif(!empty($tx->referensi_transaksi))
                                    <div class="text-iec-muted" style="font-size: 0.72rem;">Ref: {{ $tx->referensi_transaksi }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $namaSiswa }}</div>
                                <div class="text-iec-muted" style="font-size: 0.75rem;">
                                    <span class="fw-semibold" style="color: {{ ($tx->jalur_key ?? '') === \App\Services\WaitingListService::JALUR_PERNAH_KURSUS ? '#1D4ED8' : '#085A34' }};">{{ $tx->jalur_label ?? 'Siswa Baru' }}</span>
                                    &bull; {{ $kelasLabel }}
                                </div>
                                <div class="text-iec-muted" style="font-size: 0.72rem;">{{ $waSiswa }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $tx->jenis_pembayaran ?: 'DP' }}</div>
                                <div class="text-iec-muted" style="font-size: 0.76rem;">
                                    @if($tx->metode_pembayaran === 'QRIS')
                                        <i class="bi bi-qr-code text-iec me-1"></i>QRIS BSI
                                    @else
                                        <i class="bi bi-cash-coin me-1" style="color: #B45309;"></i>Tunai
                                    @endif
                                </div>
                            </td>
                            <td class="iec-num fw-bold text-iec text-nowrap">
                                Rp {{ number_format((int) $tx->nominal, 0, ',', '.') }}
                            </td>
                            <td style="white-space: nowrap;">
                                <div class="fw-semibold">{{ $payMoment ? \Carbon\Carbon::parse($payMoment)->timezone('Asia/Makassar')->format('d M Y') : '-' }}</div>
                                <div class="text-iec-muted" style="font-size: 0.74rem;">{{ $payMoment ? \Carbon\Carbon::parse($payMoment)->timezone('Asia/Makassar')->format('H.i') . ' WITA' : '' }}</div>
                            </td>
                            <td>
                                @include('partials.status-badge', ['status' => $tx->status, 'tone' => $tone, 'size' => 'sm'])
                            </td>
                            <td style="max-width: 200px;">
                                @if($actorName)
                                    <div class="fw-semibold" style="font-size: 0.82rem;">{{ $actorName }}</div>
                                    @if($actorTime)
                                        <div class="text-iec-muted" style="font-size: 0.73rem;">{{ $actorTime }}</div>
                                    @endif
                                @else
                                    <span class="text-iec-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end" style="white-space: nowrap;">
                                @if(!empty($tx->bukti_pembayaran))
                                    <a href="{{ route('owner.verifikasi-pembayaran.transaksi.bukti', $tx->id) }}" target="_blank" class="btn btn-sm btn-light border me-1" title="Lihat Bukti Pembayaran">
                                        <i class="bi bi-image text-iec" aria-hidden="true"></i>
                                    </a>
                                @endif
                                <button
                                    type="button"
                                    class="btn btn-sm btn-iec-outline fw-semibold js-open-owner-tx-detail"
                                    data-detail='@json($tx->detail_payload)'
                                >
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-iec-muted py-4">
                                Belum ada transaksi pembayaran yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($transaksiTerbaru, 'total') && $transaksiTerbaru->total() > 0)
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top">
                <div class="small text-iec-muted">
                    Menampilkan {{ $transaksiTerbaru->firstItem() }} – {{ $transaksiTerbaru->lastItem() }} dari {{ $transaksiTerbaru->total() }} transaksi
                </div>
                @if($transaksiTerbaru->hasPages())
                    <div>{{ $transaksiTerbaru->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        @endif
    </div>

    <!-- Riwayat Perubahan Status Verifikasi (Audit Trail Pembayaran) -->
    @if(isset($riwayatStatusPembayaran) && $riwayatStatusPembayaran->isNotEmpty())
        <div class="iec-card mb-4">
            <div class="iec-card-title mb-1">Riwayat Perubahan Status Pembayaran</div>
            <div class="text-iec-muted mb-3" style="font-size: 0.82rem;">
                Jejak audit lengkap setiap pengunggahan bukti, permintaan perbaikan, unggah ulang siswa, pencatatan tunai, hingga verifikasi final oleh Admin IEC.
            </div>
            <div class="table-responsive iec-table-wrap">
                <table class="iec-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Siswa</th>
                            <th>Perubahan Status</th>
                            <th>Pelaku</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($riwayatStatusPembayaran as $hist)
                            <tr>
                                <td style="white-space: nowrap; font-size: 0.8rem;">
                                    {{ $hist->changed_at ? \Carbon\Carbon::parse($hist->changed_at)->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : '-' }}
                                </td>
                                <td class="fw-semibold" style="font-size: 0.84rem;">
                                    {{ $hist->pendaftaran && $hist->pendaftaran->siswa ? $hist->pendaftaran->siswa->nama : '-' }}
                                </td>
                                <td style="font-size: 0.8rem;">
                                    <span class="text-iec-muted">{{ $hist->status_sebelumnya ?: '-' }}</span>
                                    <span class="mx-1">&rarr;</span>
                                    <strong class="text-dark">{{ $hist->status_baru }}</strong>
                                </td>
                                <td style="font-size: 0.82rem;">
                                    {{ $hist->actor ? $hist->actor->name : 'Sistem' }}
                                </td>
                                <td class="text-iec-muted" style="font-size: 0.8rem;">
                                    {{ $hist->catatan ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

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
            <li>&bull; <strong>Pemisahan tugas keuangan:</strong> Pengelolaan QRIS statis BSI &amp; rekening resmi tetap menjadi hak eksklusif <strong>Owner</strong>, sementara <strong>Admin</strong> melakukan pencocokan manual riwayat transaksi BSI Merchant / pencatatan tunai dan verifikasi final tanpa memerlukan klik persetujuan tahap kedua dari Owner.</li>
            <li>&bull; <strong>Akurasi penerimaan:</strong> Total penerimaan hanya menghitung transaksi berstatus <strong>Terverifikasi</strong>; pembayaran menunggu pemeriksaan maupun perlu perbaikan tidak dimasukkan ke total kas resmi.</li>
            <li>&bull; Kapasitas maksimal 13 siswa gabungan pada setiap kelompok jadwal.</li>
        </ul>
    </div>

    <!-- MODAL DETAIL TRANSAKSI PEMBAYARAN OWNER (QRIS & TUNAI + RIWAYAT PERBAIKAN) -->
    <div class="modal fade" id="ownerDetailTransaksiModal" tabindex="-1" aria-labelledby="ownerDetailTxLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold text-iec mb-0" id="ownerDetailTxLabel">Detail Transaksi Pembayaran</h5>
                        <div class="small text-iec-muted" id="ownerDetailTxSub">-</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" style="font-size: 0.88rem;">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="text-iec-muted small fw-bold text-uppercase mb-2">Identitas Siswa &amp; Transaksi</div>
                                <div class="mb-1"><strong>ID Transaksi:</strong> <span id="detKode">-</span></div>
                                <div class="mb-1"><strong>Nama Siswa:</strong> <span id="detNama">-</span></div>
                                <div class="mb-1"><strong>WhatsApp:</strong> <span id="detWa">-</span></div>
                                <div class="mb-1"><strong>Jalur Siswa:</strong> <span id="detJalur">-</span></div>
                                <div class="mb-1"><strong>Kelas &amp; Jadwal:</strong> <span id="detKelas">-</span></div>
                                <div class="mb-1"><strong>Jenis &amp; Metode:</strong> <span id="detJenisMetode">-</span></div>
                                <div class="mb-1"><strong>Nominal:</strong> <span id="detNominal" class="fw-bold text-iec">-</span></div>
                                <div class="mb-1"><strong>Tanggal &amp; Waktu Bayar:</strong> <span id="detTglBayar">-</span></div>
                                <div class="mb-0"><strong>Status:</strong> <span id="detStatus" class="fw-bold">-</span></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border h-100" style="background: #FAFDFB;">
                                <div class="text-iec-muted small fw-bold text-uppercase mb-2" id="detMethodHeading">Detail Metode &amp; Verifikasi</div>
                                <div class="mb-1"><strong>Verifikator Admin:</strong> <span id="detVerifikator">-</span></div>
                                <div class="mb-1"><strong>Waktu Verifikasi:</strong> <span id="detWaktuVerif">-</span></div>

                                <div id="detQrisFields" class="mt-2 pt-2 border-top d-none">
                                    <div class="mb-1"><strong>Referensi BSI Merchant:</strong> <span id="detRefBsi">—</span></div>
                                    <div class="mb-2"><strong>Catatan Pencocokan:</strong> <span id="detCatatanQris">—</span></div>
                                    <div id="detProofWrap" class="text-center d-none">
                                        <img id="detProofImg" src="" alt="Bukti Pembayaran QRIS" style="max-width: 100%; max-height: 170px; border-radius: 8px; object-fit: contain; border: 1px solid #DCE8E1;">
                                        <div class="mt-2">
                                            <a id="detProofLink" href="#" target="_blank" class="btn btn-sm btn-iec-outline">
                                                <i class="bi bi-box-arrow-up-right me-1"></i>Buka Bukti Ukuran Penuh
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div id="detTunaiFields" class="mt-2 pt-2 border-top d-none">
                                    <div class="mb-1"><strong>Nomor Kuitansi:</strong> <span id="detKuitansi" class="fw-bold">—</span></div>
                                    <div class="mb-1"><strong>Petugas Penerima Uang:</strong> <span id="detPenerimaTunai">—</span></div>
                                    <div class="mb-0"><strong>Catatan Penerimaan:</strong> <span id="detCatatanTunai">—</span></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border mb-3">
                        <div class="text-iec-muted small fw-bold text-uppercase mb-2">Seluruh Riwayat Transaksi &amp; Bukti Siswa Ini</div>
                        <div id="detAllTxList" class="small"></div>
                    </div>

                    <div class="p-3 rounded-3 border">
                        <div class="text-iec-muted small fw-bold text-uppercase mb-2">Riwayat Pemeriksaan &amp; Perbaikan</div>
                        <div id="detHistoryList" class="small"></div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const periodeSel = document.getElementById('filter-periode');
        const periodFields = document.querySelectorAll('.js-period-field');
        function syncPeriodFields() {
            if (!periodeSel) return;
            const mode = periodeSel.value;
            periodFields.forEach(function (el) {
                el.classList.toggle('d-none', el.getAttribute('data-period') !== mode);
            });
        }
        if (periodeSel) {
            periodeSel.addEventListener('change', syncPeriodFields);
            syncPeriodFields();
        }

        const modalEl = document.getElementById('ownerDetailTransaksiModal');
        if (!modalEl) return;

        function esc(str) {
            return String(str || '').replace(/[&<>"']/g, function (c) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
            });
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-open-owner-tx-detail');
            if (!btn) return;

            let data = {};
            try {
                data = JSON.parse(btn.getAttribute('data-detail') || '{}');
            } catch (err) {
                return;
            }

            document.getElementById('ownerDetailTxLabel').textContent = 'Detail Transaksi ' + (data.kode || '');
            document.getElementById('ownerDetailTxSub').textContent = (data.nama_siswa || '-') + ' • ' + (data.jalur || '-');
            document.getElementById('detKode').textContent = data.kode || '-';
            document.getElementById('detNama').textContent = data.nama_siswa || '-';
            document.getElementById('detWa').textContent = data.wa_siswa || '-';
            document.getElementById('detJalur').textContent = data.jalur || '-';
            document.getElementById('detKelas').textContent = (data.kelas || '-') + ' • ' + (data.jadwal || '-');
            document.getElementById('detJenisMetode').textContent = (data.jenis || '-') + ' • ' + (data.metode || '-');
            document.getElementById('detNominal').textContent = data.nominal || '-';
            document.getElementById('detTglBayar').textContent = (data.tanggal_bayar || '-') + ' ' + (data.waktu_bayar || '');
            document.getElementById('detStatus').textContent = data.status || '-';
            document.getElementById('detVerifikator').textContent = data.verifikator || '—';
            document.getElementById('detWaktuVerif').textContent = data.waktu_verifikasi || '—';

            const isTunai = String(data.metode || '').toLowerCase() === 'tunai';
            const qrisBox = document.getElementById('detQrisFields');
            const tunaiBox = document.getElementById('detTunaiFields');
            document.getElementById('detMethodHeading').textContent = isTunai ? 'Detail Pembayaran Tunai (Cash)' : 'Detail Pembayaran QRIS BSI';

            if (isTunai) {
                qrisBox.classList.add('d-none');
                tunaiBox.classList.remove('d-none');
                document.getElementById('detKuitansi').textContent = data.nomor_kuitansi || '—';
                document.getElementById('detPenerimaTunai').textContent = data.penerima_tunai || data.verifikator || '—';
                document.getElementById('detCatatanTunai').textContent = data.catatan || '—';
            } else {
                tunaiBox.classList.add('d-none');
                qrisBox.classList.remove('d-none');
                document.getElementById('detRefBsi').textContent = data.referensi_transaksi || '—';
                document.getElementById('detCatatanQris').textContent = data.catatan || '—';
                const proofWrap = document.getElementById('detProofWrap');
                if (data.proof_url) {
                    document.getElementById('detProofImg').src = data.proof_url;
                    document.getElementById('detProofLink').href = data.proof_url;
                    proofWrap.classList.remove('d-none');
                } else {
                    proofWrap.classList.add('d-none');
                }
            }

            const txListEl = document.getElementById('detAllTxList');
            const allTx = Array.isArray(data.all_transactions) ? data.all_transactions : [];
            if (allTx.length === 0) {
                txListEl.innerHTML = '<div class="text-iec-muted">Belum ada riwayat transaksi lain.</div>';
            } else {
                txListEl.innerHTML = allTx.map(function (t) {
                    const proofBtn = t.proof_url
                        ? ' <a href="' + esc(t.proof_url) + '" target="_blank" class="ms-1 text-iec fw-semibold">[Lihat Bukti]</a>'
                        : (t.kuitansi ? ' <span class="text-iec-muted">(' + esc(t.kuitansi) + ')</span>' : '');
                    return '<div class="py-1 border-bottom"><strong>' + esc(t.kode) + '</strong> &bull; ' + esc(t.jenis) + ' (' + esc(t.metode) + ') &bull; ' + esc(t.nominal) + ' &bull; <span class="fw-semibold">' + esc(t.status) + '</span> <span class="text-iec-muted">(' + esc(t.waktu) + ')</span>' + proofBtn + '</div>';
                }).join('');
            }

            const histEl = document.getElementById('detHistoryList');
            const hists = Array.isArray(data.histories) ? data.histories : [];
            if (hists.length === 0) {
                histEl.innerHTML = '<div class="text-iec-muted">Belum ada catatan perubahan status.</div>';
            } else {
                histEl.innerHTML = hists.map(function (h) {
                    return '<div class="py-1 border-bottom"><span class="text-iec-muted">' + esc(h.waktu) + '</span> &bull; <strong>' + esc(h.dari) + ' &rarr; ' + esc(h.ke) + '</strong> oleh <strong>' + esc(h.pelaku) + '</strong><div class="text-iec-muted">' + esc(h.catatan) + '</div></div>';
                }).join('');
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    })();
</script>
@endpush
