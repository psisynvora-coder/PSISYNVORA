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

    @if(session('success'))
        <div class="alert alert-success border-0 mb-4" style="border-radius: 10px; font-size: 0.88rem;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 mb-4" style="border-radius: 10px; font-size: 0.86rem;">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 4 Dynamic Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">CALON SISWA BARU</div>
                <div class="iec-stat-value">{{ $totalPendaftar }}</div>
                <div class="iec-stat-sub">Total pendaftaran masuk</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">MENUNGGU PENAWARAN</div>
                <div class="iec-stat-value amber">{{ $menungguOwnerCount }}</div>
                <div class="iec-stat-sub">Belum diberi penawaran Owner</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">PENGAJUAN UBAH JADWAL</div>
                <div class="iec-stat-value amber">{{ $scheduleChangeRequests->count() }}</div>
                <div class="iec-stat-sub">Menunggu tindak lanjut Owner</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="iec-stat-card">
                <div class="iec-stat-label">KELOMPOK AKTIF</div>
                <div class="iec-stat-value">{{ $kelompokAktifCount }}</div>
                <div class="iec-stat-sub">Menerima siswa (maks. 13)</div>
            </div>
        </div>
    </div>

    <!-- Pengajuan Perubahan Jadwal dari Siswa -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-2">Pengajuan Perubahan Jadwal dari Siswa ({{ $scheduleChangeRequests->count() }})</div>
        <p class="text-iec-muted mb-3" style="font-size: 0.84rem;">
            Siswa yang menolak penawaran jadwal sebelumnya dan menunggu penawaran jadwal alternatif dari Owner IEC.
        </p>
        <div class="iec-table-wrap">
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
                            <td style="font-size: 0.8rem; white-space: nowrap;">
                                {{ $req->responded_at ? $req->responded_at->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="text-iec-amber fw-semibold" style="font-size: 0.82rem;">{{ $req->status_pengajuan }}</td>
                            <td>
                                <a href="{{ route('owner.pengajuan-jadwal.detail', $req->id) }}" class="btn btn-sm btn-iec">
                                    Tawarkan Jadwal Baru
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-iec-muted py-3">
                                Tidak ada pengajuan perubahan jadwal yang menunggu tindak lanjut.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Penawaran Penempatan Pertama oleh Owner -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-2">Evaluasi &amp; Penawaran Penempatan Pertama ({{ $menungguOwnerCount }})</div>
        <p class="text-iec-muted mb-3" style="font-size: 0.84rem;">
            Bandingkan preferensi jadwal siswa dengan kelompok kelas aktif yang tersedia. Hanya kelompok aktif (&lt; 13 siswa, belum berjalan 2 bulan) yang dapat ditawarkan.
        </p>
        <div class="iec-table-wrap">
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
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $p->siswa ? $p->siswa->nama : '-' }}</div>
                                <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $p->siswa ? $p->siswa->no_whatsapp : '-' }}</div>
                            </td>
                            <td>
                                <div>{{ $p->jenjang_pendidikan }}</div>
                                <div class="text-iec-muted" style="font-size: 0.75rem;">
                                    {{ $p->riwayat_kursus }}
                                    @if(str_contains(mb_strtolower((string) $p->riwayat_kursus), 'pernah') && !str_contains(mb_strtolower((string) $p->riwayat_kursus), 'belum'))
                                        <span class="text-iec-amber fw-semibold">(Wajib Tes Owner)</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div>{{ $p->jadwal ? $p->jadwal->deskripsi : '-' }}</div>
                                <div class="text-iec-muted" style="font-size: 0.72rem;">Preferensi ketersediaan</div>
                            </td>
                            <td style="min-width: 290px;">
                                @if($eligibleKelasList->isNotEmpty())
                                    <form action="{{ route('owner.penawaran.kirim', $p->id) }}" method="POST" class="d-flex flex-wrap gap-2">
                                        @csrf
                                        <select name="kelas_id" class="form-select form-select-sm flex-grow-1" style="min-width: 190px;" required>
                                            <option value="" disabled selected>Pilih kelompok kelas aktif</option>
                                            @foreach($eligibleKelasList as $k)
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
                                    <span class="text-iec-muted small">Belum ada kelompok kelas aktif.</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-iec-muted py-4">
                                Seluruh calon siswa yang terdaftar sudah mendapatkan penawaran penempatan Owner.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Ketersediaan Kelompok Kelas Aktif -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-3">Ketersediaan Kelompok Kelas yang Dapat Ditawarkan ({{ $eligibleKelasList->count() }})</div>
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Jenis Kelas</th>
                        <th>Level</th>
                        <th>Hari</th>
                        <th>Jam</th>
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
                            <td>{{ (int) $k->jumlah_siswa }} / {{ $kap }}</td>
                            <td class="fw-bold text-iec">{{ $sisa }}</td>
                            <td class="text-iec fw-semibold">Aktif</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-iec-muted py-3">Belum ada kelompok kelas aktif yang menerima siswa baru.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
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
