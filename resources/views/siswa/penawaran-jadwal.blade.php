@extends('layouts.dashboard')

@section('title', 'Penawaran Jadwal — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Penawaran Jadwal</h1>
        <p>Tinjau penawaran kelas dan jadwal yang ditentukan oleh Owner IEC, lalu berikan respons Anda.</p>
    </div>

    @include('partials.flash-alerts')

    @if($latestOffer)
        @php
            $lvl = $latestOffer->kelas && $latestOffer->kelas->level ? $latestOffer->kelas->level : null;
            $jdw = $latestOffer->kelas && $latestOffer->kelas->jadwal ? $latestOffer->kelas->jadwal : null;
            $jadwalFull = $jdw
                ? $jdw->hari . ' (' . substr((string) $jdw->jam_mulai, 0, 5) . '–' . substr((string) $jdw->jam_selesai, 0, 5) . ' WITA)'
                : '-';
        @endphp

        <div class="iec-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="iec-card-title mb-0">Penawaran Jadwal #{{ $latestOffer->urutan_penawaran }} dari {{ \App\Models\PenawaranJadwal::MAX_OFFERS }}</div>
                @include('partials.status-badge', ['status' => $latestOffer->status_penawaran])
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <div class="text-iec-muted" style="font-size: 0.78rem;">Jenis Kelas</div>
                    <div class="fw-bold">{{ $lvl ? $lvl->jenis_kelas : '-' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-iec-muted" style="font-size: 0.78rem;">Level</div>
                    <div class="fw-bold">{{ $lvl ? $lvl->nama_level : '-' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-iec-muted" style="font-size: 0.78rem;">Jadwal yang Ditawarkan</div>
                    <div class="fw-bold text-iec">{{ $jadwalFull }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-iec-muted" style="font-size: 0.78rem;">Tanggal Penawaran</div>
                    <div class="fw-semibold">{{ $latestOffer->offered_at ? $latestOffer->offered_at->format('d M Y, H:i') . ' WITA' : '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-iec-muted" style="font-size: 0.78rem;">Keterangan</div>
                    <div class="fw-semibold">Penempatan dan jadwal ditentukan oleh Owner IEC berdasarkan ketersediaan kelas.</div>
                </div>
            </div>

            @if($latestOffer->status_penawaran === 'Menunggu Respons Siswa')
                <hr style="border-color: #E5EFEA;">
                <div class="fw-bold mb-3" style="font-size: 0.94rem;">Berikan Respons Anda:</div>

                <div class="d-flex flex-wrap gap-3 mb-3">
                    <!-- A. Saya Bisa Mengikuti Jadwal Ini -->
                    <form action="{{ route('siswa.penawaran-jadwal.terima', $latestOffer->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-iec px-4">
                            <i class="bi bi-check-circle me-1"></i>Saya Bisa Mengikuti Jadwal Ini
                        </button>
                    </form>

                    <!-- B. Saya Tidak Bisa Mengikuti Jadwal Ini -->
                    <button type="button" class="btn btn-iec-outline text-danger px-4" onclick="document.getElementById('formTolakJadwal').classList.toggle('d-none')">
                        <i class="bi bi-x-circle me-1"></i>Saya Tidak Bisa Mengikuti Jadwal Ini
                    </button>
                </div>

                <form id="formTolakJadwal" action="{{ route('siswa.penawaran-jadwal.tolak', $latestOffer->id) }}" method="POST" class="p-3 rounded-3 border d-none" style="background-color: #FFFBF2; border-color: #F3E0A3 !important;">
                    @csrf
                    <div class="fw-bold mb-2" style="font-size: 0.9rem; color: #7C5806;">Pengajuan Perubahan Jadwal</div>
                    <div class="mb-3">
                        <label for="alasan_penolakan" class="form-label iec-label">Alasan Ketidaksesuaian Jadwal <span class="text-danger">*</span></label>
                        <textarea id="alasan_penolakan" name="alasan_penolakan" rows="3" class="form-control iec-input" placeholder="Jelaskan alasan Anda tidak dapat mengikuti jadwal yang ditawarkan" required>{{ old('alasan_penolakan') }}</textarea>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="alternatif_hari" class="form-label iec-label">Alternatif Hari yang Bisa Diikuti</label>
                            <select id="alternatif_hari" name="alternatif_hari" class="form-select iec-select">
                                <option value="">Pilih alternatif hari (opsional)</option>
                                <option value="Senin / Rabu / Jumat">Senin / Rabu / Jumat</option>
                                <option value="Selasa / Kamis / Sabtu">Selasa / Kamis / Sabtu</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="alternatif_waktu" class="form-label iec-label">Alternatif Jam yang Bisa Diikuti</label>
                            <select id="alternatif_waktu" name="alternatif_waktu" class="form-select iec-select">
                                <option value="">Pilih alternatif jam (opsional)</option>
                                <option value="15.00–16.30">15.00–16.30</option>
                                <option value="16.30–18.00">16.30–18.00</option>
                                <option value="19.00–20.30">19.00–20.30</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-iec px-4">Kirim Pengajuan Perubahan Jadwal</button>
                </form>
            @elseif($latestOffer->status_penawaran === 'Diterima Siswa')
                <div class="iec-info-box d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <span>Anda telah menerima jadwal ini pada {{ $latestOffer->responded_at ? $latestOffer->responded_at->format('d M Y, H:i') : '-' }}. Silakan lanjutkan ke pembayaran DP.</span>
                    <a href="{{ route('siswa.pembayaran') }}" class="btn btn-sm btn-iec">Lanjut ke Pembayaran DP</a>
                </div>
            @elseif($latestOffer->status_penawaran === 'Tidak Sesuai Jadwal')
                <div class="alert alert-warning border-0 mb-0" style="border-radius: 10px; font-size: 0.86rem;">
                    <div class="fw-bold mb-1">Pengajuan Perubahan Jadwal Sedang Diproses ({{ $latestOffer->status_pengajuan }})</div>
                    <div>Alasan Anda: {{ $latestOffer->alasan_penolakan }}</div>
                    @if($latestOffer->alternatif_hari || $latestOffer->alternatif_waktu)
                        <div class="mt-1">Alternatif yang disampaikan: <strong>{{ trim(($latestOffer->alternatif_hari ?? '') . ' ' . ($latestOffer->alternatif_waktu ?? '')) }}</strong></div>
                    @endif
                </div>
            @elseif($latestOffer->status_penawaran === \App\Models\PenawaranJadwal::STATUS_DIBATALKAN)
                <div class="alert alert-warning border-0 mb-0" style="border-radius: 10px; font-size: 0.87rem;">
                    <div class="fw-bold mb-1">Penawaran Kelas Dibatalkan oleh Owner IEC</div>
                    <div>Penawaran ini sudah tidak berlaku dan tidak dapat digunakan untuk pembayaran DP. Silakan menunggu penawaran kelas terbaru dari Owner IEC.</div>
                </div>
            @elseif($latestOffer->status_penawaran === \App\Models\PenawaranJadwal::STATUS_DITUTUP)
                <div class="alert alert-danger border-0 mb-3" style="border-radius: 10px; font-size: 0.87rem;">
                    <div class="fw-bold mb-1">Proses Penawaran Ditutup (Batas Maksimal 3 Penawaran Tercapai)</div>
                    <div>
                        Anda telah menolak penawaran jadwal ke-3 pada proses pendaftaran ini. Proses penawaran telah ditutup pada
                        <strong>{{ $latestOffer->closed_at ? $latestOffer->closed_at->format('d M Y, H:i') . ' WITA' : ($latestOffer->responded_at ? $latestOffer->responded_at->format('d M Y, H:i') . ' WITA' : '-') }}</strong>.
                        Apabila Anda ingin melanjutkan, silakan lakukan pendaftaran kembali sebagai pendaftaran baru.
                    </div>
                </div>
                <form action="{{ route('siswa.daftar-ulang') }}" method="POST" class="p-3 rounded-3 border" style="background-color: #F7FAF8; border-color: #CBE7D8 !important;">
                    @csrf
                    <div class="fw-bold mb-2 text-iec" style="font-size: 0.94rem;">Formulir Daftar Ulang (Preferensi Jadwal Baru)</div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="daftar_ulang_hari" class="form-label iec-label">Preferensi Hari Baru</label>
                            <select id="daftar_ulang_hari" name="pilihan_hari" class="form-select iec-select">
                                <option value="">Gunakan preferensi hari sebelumnya</option>
                                <option value="Senin / Rabu / Jumat">Senin / Rabu / Jumat</option>
                                <option value="Selasa / Kamis / Sabtu">Selasa / Kamis / Sabtu</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="daftar_ulang_waktu" class="form-label iec-label">Preferensi Jam Baru</label>
                            <select id="daftar_ulang_waktu" name="pilihan_waktu" class="form-select iec-select">
                                <option value="">Gunakan preferensi jam sebelumnya</option>
                                <option value="15.00–16.30">15.00–16.30 WITA</option>
                                <option value="16.30–18.00">16.30–18.00 WITA</option>
                                <option value="19.00–20.30">19.00–20.30 WITA</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-iec px-4">
                        <i class="bi bi-arrow-repeat me-1"></i>Daftar Ulang
                    </button>
                </form>
            @endif
        </div>

        @if($offerHistory->isNotEmpty())
            <div class="iec-card mb-4">
                <div class="iec-card-title mb-3">Riwayat Penawaran Pendaftaran Saat Ini</div>
                <div class="iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal Penawaran</th>
                                <th>Kelompok &amp; Level</th>
                                <th>Jadwal</th>
                                <th>Status Respons</th>
                                <th>Alasan &amp; Alternatif</th>
                                <th>Waktu Respons</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($offerHistory as $h)
                                <tr>
                                    <td class="fw-bold">#{{ $h->urutan_penawaran }}</td>
                                    <td style="font-size: 0.8rem;">{{ $h->offered_at ? $h->offered_at->format('d M Y, H:i') : '-' }}</td>
                                    <td>{{ $h->kelas && $h->kelas->level ? $h->kelas->level->jenis_kelas . ' ' . $h->kelas->level->nama_level : '-' }}</td>
                                    <td>{{ $h->kelas && $h->kelas->jadwal ? $h->kelas->jadwal->deskripsi : '-' }}</td>
                                    <td>@include('partials.status-badge', ['status' => $h->status_penawaran, 'size' => 'sm'])</td>
                                    <td style="font-size: 0.8rem;">
                                        <div>{{ $h->alasan_penolakan ?: '—' }}</div>
                                        @if($h->alternatif_hari || $h->alternatif_waktu)
                                            <div class="text-iec">Alt: {{ trim(($h->alternatif_hari ?? '') . ' ' . ($h->alternatif_waktu ?? '')) }}</div>
                                        @endif
                                    </td>
                                    <td style="font-size: 0.8rem;">{{ $h->responded_at ? $h->responded_at->format('d M Y, H:i') : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @else
        <div class="iec-card mb-4">
            <h2 class="fw-bold mb-2" style="font-size: 1.2rem; color: #92400E;">Belum Ada Penawaran Jadwal</h2>
            <p class="text-iec-secondary mb-0" style="font-size: 0.9rem; line-height: 1.65;">
                Owner IEC sedang meninjau data pendaftaran dan ketersediaan kelompok kelas Anda. Penawaran jadwal akan tampil di halaman ini setelah dikirim oleh Owner.
            </p>
        </div>
    @endif

    @if(isset($previousRegistrationsOffers) && $previousRegistrationsOffers->isNotEmpty())
        <div class="iec-card">
            <div class="iec-card-title mb-3">Riwayat Penawaran Pendaftaran Sebelumnya (Arsip)</div>
            <div class="iec-table-wrap">
                <table class="iec-table">
                    <thead>
                        <tr>
                            <th>Pendaftaran</th>
                            <th>Penawaran</th>
                            <th>Kelas &amp; Jadwal</th>
                            <th>Status Akhir</th>
                            <th>Alasan Penolakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($previousRegistrationsOffers as $prev)
                            <tr>
                                <td class="fw-semibold">#{{ $prev->pendaftaran_id }}</td>
                                <td>Ke-{{ $prev->urutan_penawaran }}</td>
                                <td>
                                    {{ $prev->kelas && $prev->kelas->level ? $prev->kelas->level->jenis_kelas . ' ' . $prev->kelas->level->nama_level : '-' }}
                                    &mdash; {{ $prev->kelas && $prev->kelas->jadwal ? $prev->kelas->jadwal->deskripsi : '-' }}
                                </td>
                                <td>@include('partials.status-badge', ['status' => $prev->status_penawaran, 'size' => 'sm'])</td>
                                <td style="font-size: 0.8rem;">{{ $prev->alasan_penolakan ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
