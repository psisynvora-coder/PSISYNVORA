@extends('layouts.dashboard')

@section('title', 'Detail Pengajuan Perubahan Jadwal — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Detail Pengajuan Perubahan Jadwal</h1>
        <p>Tinjau alasan penolakan siswa dan kirim penawaran jadwal alternatif sesuai jenis kelas dan level yang ditetapkan.</p>
    </div>

    @include('partials.flash-alerts')

    @if($errors->has('whatsapp'))
        <div class="alert alert-warning rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-whatsapp me-2" aria-hidden="true"></i>{{ $errors->first('whatsapp') }}
        </div>
    @endif

    <!-- Status Pemberitahuan WhatsApp & Penawaran -->
    <div class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="iec-card-title mb-1">Status Pemberitahuan WhatsApp (Fonnte)</div>
                <div class="small text-iec-muted">
                    Status Penawaran: <strong>{{ $offer->status_penawaran }}</strong> &bull;
                    Status Siswa: <strong>{{ $pendaftaran->status }}</strong>
                </div>
                @if(!empty($latestWa))
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                        @php
                            $waToneDetail = match($latestWa->status_pengiriman) {
                                \App\Models\WhatsappNotification::STATUS_TERKIRIM,
                                \App\Models\WhatsappNotification::STATUS_DITERIMA,
                                \App\Models\WhatsappNotification::STATUS_DIBACA => 'green',
                                \App\Models\WhatsappNotification::STATUS_GAGAL => 'red',
                                \App\Models\WhatsappNotification::STATUS_DILEWATI => 'gray',
                                default => 'yellow',
                            };
                        @endphp
                        @include('partials.status-badge', ['status' => $latestWa->status_pengiriman, 'tone' => $waToneDetail, 'size' => 'sm'])
                        <span class="small text-iec-muted">
                            Waktu kirim terakhir: {{ ($latestWa->sent_at ?? $latestWa->created_at)?->timezone('Asia/Makassar')->format('d M Y, H.i') ?? '-' }} WITA
                        </span>
                    </div>
                    @if($latestWa->status_pengiriman === \App\Models\WhatsappNotification::STATUS_GAGAL && $latestWa->keterangan_kesalahan)
                        <div class="small text-danger mt-1">
                            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $latestWa->keterangan_kesalahan }}
                        </div>
                    @endif
                @else
                    <div class="small text-iec-muted mt-1">Pemberitahuan WhatsApp belum pernah dikirim untuk pendaftaran ini.</div>
                @endif
            </div>

            @if(!empty($latestWa) && $latestWa->status_pengiriman === \App\Models\WhatsappNotification::STATUS_GAGAL)
                <form action="{{ route('owner.whatsapp.retry', $latestWa->id) }}" method="POST" class="m-0">
                    @csrf
                    <input type="hidden" name="redirect_to" value="penawaran_detail">
                    <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                        <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Coba Kirim Ulang WhatsApp
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="iec-card h-100">
                <div class="iec-card-title mb-3">Informasi Pengajuan Siswa</div>
                <div class="d-flex flex-column gap-2" style="font-size: 0.88rem;">
                    <div><span class="text-iec-muted">Nama Siswa:</span> <strong>{{ $pendaftaran->siswa ? $pendaftaran->siswa->nama : '-' }}</strong></div>
                    <div><span class="text-iec-muted">Jenis Kelas &amp; Level:</span> <strong>{{ $offer->kelas && $offer->kelas->level ? $offer->kelas->level->jenis_kelas . ' ' . $offer->kelas->level->nama_level : '-' }}</strong></div>
                    <div><span class="text-iec-muted">Jadwal Sebelumnya:</span> <strong>{{ $offer->kelas && $offer->kelas->jadwal ? $offer->kelas->jadwal->deskripsi : '-' }}</strong></div>
                    <div><span class="text-iec-muted">Alasan Penolakan:</span> <strong>{{ $offer->alasan_penolakan }}</strong></div>
                    <div>
                        <span class="text-iec-muted">Preferensi Alternatif Siswa:</span>
                        <strong>{{ trim(($offer->alternatif_hari ?? '') . ' ' . ($offer->alternatif_waktu ?? '')) ?: 'Tidak disebutkan' }}</strong>
                    </div>
                    <div><span class="text-iec-muted">Tanggal Pengajuan:</span> {{ $offer->responded_at ? $offer->responded_at->format('d M Y, H.i') . ' WITA' : '-' }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="iec-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="iec-card-title mb-0">Kirim Penawaran Jadwal Baru</div>
                    <span class="badge bg-light text-dark border">Penawaran ke-{{ $history->count() }} dari {{ \App\Models\PenawaranJadwal::MAX_OFFERS }}</span>
                </div>
                @if($history->count() >= \App\Models\PenawaranJadwal::MAX_OFFERS || $pendaftaran->status === \App\Models\PenawaranJadwal::STATUS_DITUTUP)
                    <div class="alert alert-danger border-0 mb-0" style="border-radius: 10px; font-size: 0.86rem;">
                        Batas maksimal 3 kali penawaran untuk pendaftaran ini telah tercapai. Owner tidak dapat mengirim penawaran ke-4; siswa harus melakukan pendaftaran baru apabila ingin melanjutkan.
                    </div>
                @elseif($alternativeClasses->isNotEmpty())
                    <form action="{{ route('owner.pengajuan-jadwal.kirim-baru', $offer->id) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="kelas_id" class="form-label iec-label">Pilih Kelompok Kelas Alternatif (Jenis &amp; Level Sama) <span class="text-danger">*</span></label>
                            <select id="kelas_id" name="kelas_id" class="form-select iec-select" required>
                                <option value="" disabled selected>Pilih kelompok jadwal alternatif yang tersedia</option>
                                @foreach($alternativeClasses as $alt)
                                    @php
                                        $kap = min((int) ($alt->kuota ?? 13), 13);
                                        $sisa = max(0, $kap - (int) $alt->jumlah_siswa);
                                    @endphp
                                    <option value="{{ $alt->id }}">
                                        {{ $alt->level ? $alt->level->jenis_kelas . ' ' . $alt->level->nama_level : '-' }}
                                        &mdash; {{ $alt->jadwal ? $alt->jadwal->deskripsi : '-' }}
                                        (Terisi {{ (int) $alt->jumlah_siswa }}/{{ $kap }}, Sisa {{ $sisa }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-iec w-100 py-2">Kirim Penawaran Jadwal Baru (Ke-{{ $history->count() + 1 }})</button>
                    </form>
                @else
                    <div class="alert alert-warning border-0 mb-0" style="border-radius: 10px; font-size: 0.86rem;">
                        Belum ada kelompok kelas alternatif yang tersedia untuk jenis kelas dan level ini.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Riwayat Penawaran Sebelumnya -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-3">Riwayat Penawaran Jadwal Siswa</div>
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Urutan</th>
                        <th>Jadwal Ditawarkan</th>
                        <th>Tanggal Penawaran</th>
                        <th>Status Penawaran</th>
                        <th>Alasan / Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($history as $h)
                        <tr>
                            <td class="fw-bold">#{{ $h->urutan_penawaran }}</td>
                            <td>{{ $h->kelas && $h->kelas->jadwal ? $h->kelas->jadwal->deskripsi : '-' }}</td>
                            <td>{{ $h->offered_at ? $h->offered_at->format('d M Y, H.i') . ' WITA' : '-' }}</td>
                            <td>@include('partials.status-badge', ['status' => $h->status_penawaran, 'size' => 'sm'])</td>
                            <td>{{ $h->alasan_penolakan ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <a href="{{ route('owner.dashboard') }}" class="btn btn-iec-outline">Kembali ke Dashboard Owner</a>
@endsection
