@extends('layouts.dashboard')

@section('title', 'Verifikasi Pembayaran — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Verifikasi Pembayaran</h1>
        <p>Periksa metode pembayaran, nominal DP, dan bukti pembayaran yang dikirim oleh siswa sebelum siswa resmi masuk waiting list.</p>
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

    <div class="iec-info-box mb-3" style="font-size: 0.82rem;">
        <strong>Panduan Verifikasi Manual:</strong>
        Untuk metode <strong>QRIS</strong> dan <strong>Transfer</strong>, pastikan dana benar-benar telah masuk ke rekening/merchant resmi IEC.
        Untuk metode <strong>Tunai</strong>, pastikan uang sudah diterima langsung dan kuitansi resmi IEC benar-benar diterbitkan.
    </div>

    <div class="iec-card">
        <div class="iec-card-title">Daftar Pembayaran DP Calon Siswa</div>
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Calon Siswa</th>
                        <th>Penempatan Owner</th>
                        <th>Nominal DP</th>
                        <th>Metode Pembayaran</th>
                        <th>Bukti Pembayaran</th>
                        <th>Status Pembayaran</th>
                        <th>Aksi Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendaftarans as $p)
                        @php
                            $nama = $p->siswa ? $p->siswa->nama : '-';
                            $lvl = ($p->kelas && $p->kelas->level) ? $p->kelas->level : $p->level;
                            $jdw = ($p->kelas && $p->kelas->jadwal) ? $p->kelas->jadwal : null;
                            $hasOwnerPlace = $hasEligibilityCols
                                ? ((bool) $p->penempatan_oleh_owner && $p->kelas_id !== null)
                                : ($lvl !== null);
                            $kelompok = $hasOwnerPlace && $lvl
                                ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level)
                                : 'Belum ditentukan';
                            $jadwalText = $hasOwnerPlace && $jdw ? $jdw->deskripsi : null;
                            $nominalText = $p->resolved_nominal_dp
                                ? 'Rp ' . number_format($p->resolved_nominal_dp, 0, ',', '.')
                                : 'Belum ditentukan';
                            $metodeText = $p->resolved_metode;
                            $statusBayar = $p->resolved_status_pembayaran;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $nama }}</div>
                                <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $p->jenjang_pendidikan }} &bull; {{ $p->riwayat_kursus }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $kelompok }}</div>
                                @if($jadwalText)
                                    <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $jadwalText }}</div>
                                @endif
                            </td>
                            <td class="fw-bold text-iec">{{ $nominalText }}</td>
                            <td>
                                <span class="{{ $metodeText === 'Belum Dipilih' ? 'text-iec-muted' : 'fw-semibold' }}">
                                    {{ $metodeText }}
                                </span>
                            </td>
                            <td>
                                @if($p->has_proof_file)
                                    <a href="{{ route('admin.verifikasi-pembayaran.bukti', $p->id) }}" target="_blank" class="btn btn-sm btn-iec-outline" style="font-size: 0.76rem; padding: 0.28rem 0.65rem;">
                                        <i class="bi bi-image me-1"></i>Lihat Bukti
                                    </a>
                                @else
                                    <span class="text-iec-muted" style="font-size: 0.8rem;">Belum Diunggah</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold {{ $statusBayar === 'Terverifikasi' ? 'text-iec' : ($statusBayar === 'Perlu Perbaikan' ? 'text-iec-danger' : 'text-iec-amber') }}">
                                    {{ $statusBayar }}
                                </span>
                                @if($hasEligibilityCols && $p->catatan_pembayaran)
                                    <div class="text-iec-muted mt-1" style="font-size: 0.74rem; max-width: 190px;">
                                        Catatan: {{ $p->catatan_pembayaran }}
                                    </div>
                                @endif
                            </td>
                            <td style="min-width: 220px;">
                                @if($p->can_admin_verify)
                                    <form action="{{ route('admin.verifikasi-pembayaran.proses', $p->id) }}" method="POST" class="d-flex flex-column gap-2">
                                        @csrf
                                        <input
                                            type="text"
                                            name="catatan_pembayaran"
                                            class="form-control form-control-sm"
                                            placeholder="Keterangan verifikasi (opsional)"
                                            style="font-size: 0.78rem;"
                                        >
                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="submit" name="keputusan" value="valid" class="btn btn-sm btn-iec" style="font-size: 0.76rem; padding: 0.3rem 0.75rem;">
                                                Verifikasi
                                            </button>
                                            <button type="submit" name="keputusan" value="perbaikan" class="btn btn-sm btn-iec-outline text-danger" style="font-size: 0.76rem; padding: 0.3rem 0.75rem;">
                                                Perlu Perbaikan
                                            </button>
                                        </div>
                                    </form>
                                @elseif($statusBayar === 'Terverifikasi')
                                    <div class="text-iec fw-semibold" style="font-size: 0.8rem;">
                                        <i class="bi bi-check-circle-fill me-1"></i>Terverifikasi
                                    </div>
                                    @if($p->verified_at)
                                        <div class="text-iec-muted" style="font-size: 0.73rem;">
                                            {{ $p->verified_at->format('d M Y, H:i') }}
                                            @if($p->verifier)
                                                &bull; {{ $p->verifier->name }}
                                            @endif
                                        </div>
                                    @endif
                                @elseif($statusBayar === 'Perlu Perbaikan')
                                    <span class="text-iec-muted" style="font-size: 0.8rem;">Menunggu unggah ulang siswa</span>
                                @else
                                    <span class="text-iec-muted" style="font-size: 0.8rem;">Tidak tersedia</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-iec-muted py-4">Belum ada data pendaftaran calon siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
