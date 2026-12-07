@extends('layouts.dashboard')

@section('title', 'Dashboard Owner — International English Course')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Dashboard Owner</h1>
        <p>Monitoring operasional IEC, pemeriksaan ketersediaan kelas, penawaran penempatan, dan tindak lanjut perubahan jadwal siswa.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- 4 Dynamic Stat Cards (Bisa diklik dengan ikon & label singkat) -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <a href="#section-penawaran-pertama" class="iec-stat-link">
                <div class="iec-stat-card d-flex align-items-start gap-3">
                    <i class="bi bi-people-fill text-iec fs-4 mt-1" aria-hidden="true"></i>
                    <div>
                        <div class="iec-stat-label">CALON SISWA</div>
                        <div class="iec-stat-value">{{ $totalPendaftar }}</div>
                        <div class="iec-stat-sub">Total pendaftaran masuk</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="#section-penawaran-pertama" class="iec-stat-link">
                <div class="iec-stat-card d-flex align-items-start gap-3">
                    <i class="bi bi-hourglass-split text-iec-amber fs-4 mt-1" aria-hidden="true"></i>
                    <div>
                        <div class="iec-stat-label">MENUNGGU PENAWARAN</div>
                        <div class="iec-stat-value amber">{{ $menungguOwnerCount }}</div>
                        <div class="iec-stat-sub">Belum diberi penawaran</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="#section-ubah-jadwal" class="iec-stat-link">
                <div class="iec-stat-card d-flex align-items-start gap-3">
                    <i class="bi bi-calendar2-event text-iec-amber fs-4 mt-1" aria-hidden="true"></i>
                    <div>
                        <div class="iec-stat-label">UBAH JADWAL</div>
                        <div class="iec-stat-value amber">{{ $scheduleChangeRequests->count() }}</div>
                        <div class="iec-stat-sub">Menunggu tindak lanjut</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('owner.monitoring') }}" class="iec-stat-link">
                <div class="iec-stat-card d-flex align-items-start gap-3">
                    <i class="bi bi-collection text-iec fs-4 mt-1" aria-hidden="true"></i>
                    <div>
                        <div class="iec-stat-label">KELOMPOK AKTIF</div>
                        <div class="iec-stat-value">{{ $kelompokAktifCount }}</div>
                        <div class="iec-stat-sub">Menerima siswa (maks. 13)</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Pengajuan Perubahan Jadwal dari Siswa -->
    <div id="section-ubah-jadwal" class="iec-card mb-4">
        <div class="iec-card-title mb-2">Pengajuan Perubahan Jadwal dari Siswa ({{ $scheduleChangeRequests->count() }})</div>
        <p class="text-iec-muted mb-3" style="font-size: 0.84rem;">
            Siswa yang menolak penawaran jadwal sebelumnya dan menunggu penawaran jadwal alternatif dari Owner IEC.
        </p>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Siswa</th>
                        <th>Kelas &amp; Level</th>
                        <th>Jadwal Sebelumnya</th>
                        <th>Alasan &amp; Alternatif Siswa</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($scheduleChangeRequests as $req)
                        @php
                            $sNama = $req->pendaftaran && $req->pendaftaran->siswa ? $req->pendaftaran->siswa->nama : '-';
                            $lvlText = $req->kelas && $req->kelas->level ? $req->kelas->level->jenis_kelas . ' ' . $req->kelas->level->nama_level : '-';
                            $jdwPrev = $req->kelas && $req->kelas->jadwal ? $req->kelas->jadwal->deskripsi : '-';
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $sNama }}</td>
                            <td>{{ $lvlText }}</td>
                            <td>{{ $jdwPrev }}</td>
                            <td style="max-width: 240px; font-size: 0.82rem;">
                                <div>{{ $req->alasan_penolakan }}</div>
                                @if($req->alternatif_hari || $req->alternatif_waktu)
                                    <div class="text-iec mt-1">
                                        Alternatif: <strong>{{ trim(($req->alternatif_hari ?? '') . ' ' . ($req->alternatif_waktu ?? '')) }}</strong>
                                    </div>
                                @endif
                            </td>
                            <td style="font-size: 13px; white-space: nowrap;">
                                {{ $req->responded_at ? $req->responded_at->format('d M Y, H.i') . ' WITA' : '-' }}
                            </td>
                            <td>@include('partials.status-badge', ['status' => $req->status_pengajuan, 'size' => 'sm'])</td>
                            <td>
                                <a href="{{ route('owner.pengajuan-jadwal.detail', $req->id) }}" class="btn btn-sm btn-iec">
                                    Tawarkan Jadwal Baru
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="iec-empty-state">
                                    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                                    <p>Tidak ada pengajuan perubahan jadwal yang menunggu tindak lanjut.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Penawaran Penempatan Pertama oleh Owner -->
    <div id="section-penawaran-pertama" class="iec-card mb-4">
        <div class="iec-card-title mb-2">Evaluasi &amp; Penawaran Penempatan Pertama ({{ $menungguOwnerCount }})</div>
        <p class="text-iec-muted mb-3" style="font-size: 0.84rem;">
            Bandingkan preferensi jadwal siswa dengan kelompok kelas aktif yang tersedia. Hanya kelompok aktif (&lt; 13 siswa, belum berjalan 2 bulan) yang dapat ditawarkan.
        </p>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Calon Siswa</th>
                        <th>Pendidikan &amp; Riwayat</th>
                        <th>Preferensi Jadwal Siswa</th>
                        <th>Kirim Penawaran Kelompok Kelas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingOwnerCandidates as $p)
                        @php
                            $isPriorCandidate = str_contains(mb_strtolower((string) $p->riwayat_kursus), 'pernah')
                                && !str_contains(mb_strtolower((string) $p->riwayat_kursus), 'belum');
                            $isAutoBeginnerWithClass = !$isPriorCandidate && $p->level_id !== null && $p->kelas_id !== null && $p->kelas !== null;
                            $candidateEligibleKelas = (!$isPriorCandidate && $p->level_id !== null)
                                ? $eligibleKelasList->where('level_id', (int) $p->level_id)->values()
                                : $eligibleKelasList;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $p->siswa ? $p->siswa->nama : '-' }}</div>
                                <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $p->siswa ? $p->siswa->no_whatsapp : '-' }}</div>
                            </td>
                            <td>
                                <div>{{ $p->jenjang_pendidikan }}</div>
                                <div class="text-iec-muted" style="font-size: 0.75rem;">
                                    {{ $p->riwayat_kursus }}
                                    @if($isPriorCandidate)
                                        <span class="text-iec-amber fw-semibold">(Wajib Tes Penempatan Offline)</span>
                                    @elseif($p->level)
                                        <span class="badge bg-success-subtle text-success fw-semibold ms-1">
                                            Otomatis: {{ $p->level->jenis_kelas }} {{ $p->level->nama_level }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div>{{ $p->jadwal ? $p->jadwal->deskripsi : '-' }}</div>
                                <div class="text-iec-muted" style="font-size: 0.72rem;">
                                    {{ $isAutoBeginnerWithClass ? 'Jadwal tersedia — siap dikonfirmasi' : 'Preferensi ketersediaan' }}
                                </div>
                            </td>
                            <td>
                                @if($isPriorCandidate && !$p->level_id)
                                    <a href="{{ route('owner.tes-penempatan') }}" class="btn btn-sm btn-iec-outline">
                                        <i class="bi bi-clipboard2-check me-1" aria-hidden="true"></i>Evaluasi Tes &amp; Tentukan Level
                                    </a>
                                @elseif($isAutoBeginnerWithClass)
                                    <form action="{{ route('owner.penempatan.tetapkan', $p->id) }}" method="POST" class="d-flex flex-wrap align-items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="kelas_id" value="{{ $p->kelas_id }}">
                                        <span class="small fw-semibold text-iec">
                                            {{ $p->level ? $p->level->jenis_kelas . ' ' . $p->level->nama_level : 'Level 1' }}
                                        </span>
                                        <button type="submit" class="btn btn-sm btn-iec">
                                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Konfirmasi Kelas
                                        </button>
                                    </form>
                                @elseif($candidateEligibleKelas->isNotEmpty())
                                    <form action="{{ route('owner.penawaran.kirim', $p->id) }}" method="POST" class="d-flex flex-wrap gap-2">
                                        @csrf
                                        <select name="kelas_id" class="form-select form-select-sm flex-grow-1" style="min-width: 150px;" required>
                                            <option value="" disabled selected>Pilih kelompok kelas aktif</option>
                                            @foreach($candidateEligibleKelas as $k)
                                                <option value="{{ $k->id }}">
                                                    {{ $k->level ? $k->level->jenis_kelas . ' ' . $k->level->nama_level : 'Kelas #' . $k->id }}
                                                    &mdash; {{ $k->jadwal ? $k->jadwal->deskripsi : '-' }}
                                                    (Sisa {{ max(0, min((int) ($k->kuota ?? 13), 13) - (int) $k->jumlah_siswa) }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-iec">Kirim Penawaran</button>
                                    </form>
                                @else
                                    <span class="text-iec-muted small">Belum ada kelompok kelas aktif untuk level ini.</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="iec-empty-state">
                                    <i class="bi bi-check-circle" aria-hidden="true"></i>
                                    <p>Seluruh calon siswa yang terdaftar sudah mendapatkan penawaran penempatan Owner.</p>
                                    <a href="{{ route('owner.laporan') }}" class="btn btn-sm btn-iec-outline">Lihat Laporan Operasional</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Penawaran Kelas Aktif (Menunggu Persetujuan Siswa / Belum Bayar DP) -->
    @if(isset($activeOffers) && $activeOffers->isNotEmpty())
        <div id="section-penawaran-aktif" class="iec-card mb-4">
            <div class="iec-card-title mb-2">Penawaran Kelas Aktif ({{ $activeOffers->count() }})</div>
            <p class="text-iec-muted mb-3" style="font-size: 0.84rem;">
                Daftar penawaran kelas yang sedang menunggu persetujuan siswa atau menunggu pembayaran DP. Owner dapat membatalkan penawaran apabila jadwal kelas berubah.
            </p>
            <div class="table-responsive iec-table-wrap">
                <table class="iec-table">
                    <thead>
                        <tr>
                            <th>Nama Siswa</th>
                            <th>Kelas &amp; Jadwal Ditawarkan</th>
                            <th>Status Penawaran</th>
                            <th>Aksi Owner</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeOffers as $ao)
                            <tr>
                                <td class="fw-bold">{{ $ao->pendaftaran && $ao->pendaftaran->siswa ? $ao->pendaftaran->siswa->nama : '-' }}</td>
                                <td>
                                    @if($ao->kelas && $ao->kelas->level)
                                        <span class="fw-semibold">{{ $ao->kelas->level->jenis_kelas }} {{ $ao->kelas->level->nama_level }}</span>
                                        <div class="text-iec-muted small">{{ $ao->kelas->jadwal ? $ao->kelas->jadwal->deskripsi : '-' }}</div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>@include('partials.status-badge', ['status' => $ao->status_penawaran, 'size' => 'sm'])</td>
                                <td>
                                    <form action="{{ route('owner.penawaran.batalkan', $ao->id) }}" method="POST" onsubmit="return confirm('Batalkan penawaran kelas ini? Siswa tidak akan dapat membayar DP sebelum menerima penawaran baru.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-iec-outline text-danger">Batalkan Penawaran</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if(isset($reopenableKelas) && $reopenableKelas->isNotEmpty())
        <!-- Persetujuan Buka Kembali Penerimaan (< 13 siswa & < 2 bulan) -->
        <div class="iec-card mb-4">
            <div class="iec-card-title mb-2">Persetujuan Buka Kembali Penerimaan Kelas ({{ $reopenableKelas->count() }})</div>
            <p class="text-iec-muted mb-3" style="font-size: 0.84rem;">
                Kelompok kelas berikut sebelumnya penuh dan kini memiliki siswa kurang dari 13 (belum mencapai 2 bulan). Penerimaan hanya dibuka kembali setelah disetujui Owner.
            </p>
            <div class="table-responsive iec-table-wrap">
                <table class="iec-table">
                    <thead>
                        <tr>
                            <th>Kelompok Kelas</th>
                            <th>Jadwal</th>
                            <th>Tgl Mulai</th>
                            <th>Siswa Aktif</th>
                            <th>Aksi Owner</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reopenableKelas as $rk)
                            <tr>
                                <td class="fw-semibold">{{ $rk->level ? $rk->level->jenis_kelas . ' ' . $rk->level->nama_level : '-' }}</td>
                                <td>{{ $rk->jadwal ? $rk->jadwal->deskripsi : '-' }}</td>
                                <td>{{ $rk->periode_mulai ?: '-' }}</td>
                                <td>{{ (int) $rk->jumlah_siswa }} / {{ min((int) ($rk->kuota ?? 13), 13) }}</td>
                                <td>
                                    <form method="POST" action="{{ route('owner.kelas.reopen', $rk->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-iec">Setujui Buka Penerimaan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Ketersediaan Kelompok Kelas Aktif -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="iec-card-title mb-0">Ketersediaan Kelompok Kelas yang Dapat Ditawarkan ({{ $eligibleKelasList->count() }})</div>
            <button type="button" class="btn btn-sm btn-iec" data-bs-toggle="modal" data-bs-target="#modalBukaKelasBaru">
                + Buka Kelompok Kelas Baru
            </button>
        </div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Jenis Kelas</th>
                        <th>Level</th>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Guru</th>
                        <th>Terisi / Kapasitas</th>
                        <th>Sisa Slot</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($eligibleKelasList as $k)
                        @php
                            $kap = min((int) ($k->kuota ?? 13), 13);
                            $sisa = max(0, $kap - (int) $k->jumlah_siswa);
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $k->level ? $k->level->jenis_kelas : '-' }}</td>
                            <td>{{ $k->level ? $k->level->nama_level : '-' }}</td>
                            <td>{{ $k->jadwal ? $k->jadwal->hari : '-' }}</td>
                            <td>{{ $k->jadwal ? substr((string) $k->jadwal->jam_mulai, 0, 5) . '–' . substr((string) $k->jadwal->jam_selesai, 0, 5) : '-' }}</td>
                            <td>{{ $k->nama_guru ?: '—' }}</td>
                            <td>{{ (int) $k->jumlah_siswa }} / {{ $kap }}</td>
                            <td class="fw-bold text-iec">{{ $sisa }}</td>
                            <td>@include('partials.status-badge', ['status' => 'Aktif', 'tone' => 'green', 'size' => 'sm'])</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-iec-muted py-3">Belum ada kelompok kelas aktif yang menerima siswa baru.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Buka Kelompok Kelas Baru (Wewenang Owner) -->
    <div class="modal fade" id="modalBukaKelasBaru" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('owner.kelas.store') }}" method="POST" class="modal-content" style="border-radius: 14px;">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec">Buka Kelompok Kelas Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-iec-muted mb-3" style="font-size: 0.82rem;">
                        Gunakan formulir ini untuk membuka kelompok kelas baru tanpa mengubah riwayat kelas lama yang sudah ditutup (&ge; 2 bulan).
                    </p>
                    <div class="mb-3">
                        <label class="form-label iec-label">Jenis Kelas &amp; Level</label>
                        <select name="level_id" class="form-select iec-select" required>
                            @foreach($levels as $lvl)
                                <option value="{{ $lvl->id }}">{{ $lvl->jenis_kelas }} {{ $lvl->nama_level }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label iec-label">Jadwal</label>
                        <select name="jadwal_id" class="form-select iec-select" required>
                            @foreach($jadwals as $jdw)
                                <option value="{{ $jdw->id }}">{{ $jdw->deskripsi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label iec-label">Nama Guru</label>
                        <input type="text" name="nama_guru" class="form-control iec-input" placeholder="Contoh: Miss Sarah" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label iec-label">Tanggal Mulai Kelas Baru</label>
                        <input type="date" name="periode_mulai" class="form-control iec-input" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label iec-label">Kapasitas Maksimal (maks. 13 siswa)</label>
                        <input type="number" name="kuota" class="form-control iec-input" value="13" min="1" max="13" required>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-iec">Buka Kelompok Baru</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ringkasan Waiting List per 8 Kategori Kelas -->
    <div class="iec-card">
        <div class="iec-card-title mb-3">Ringkasan Waiting List Resmi per 8 Kategori Kelas ({{ $waitingListCount }} siswa)</div>
        <div class="d-flex flex-column gap-3">
            @foreach($waitingListPerKategori as $row)
                <div class="d-flex align-items-center gap-3">
                    <div class="fw-semibold" style="width: 165px; font-size: 0.86rem;">{{ $row['nama'] }}</div>
                    <div class="iec-bar-track flex-grow-1">
                        <div class="iec-bar-fill" style="width: {{ $row['pct'] }}%;"></div>
                    </div>
                    <div class="fw-bold text-end" style="width: 32px; font-size: 0.86rem;">{{ $row['count'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
