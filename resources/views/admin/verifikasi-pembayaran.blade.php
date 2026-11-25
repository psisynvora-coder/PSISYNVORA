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

    @include('partials.flash-alerts')

    <div class="iec-info-box mb-3" style="font-size: 0.88rem;">
        <strong>Panduan Verifikasi Manual:</strong>
        Untuk metode <strong>QRIS</strong>, pastikan dana benar-benar telah masuk ke merchant resmi IEC.
        Untuk metode <strong>Tunai</strong>, pastikan uang sudah diterima langsung dan kuitansi resmi IEC benar-benar diterbitkan.
    </div>

    <div class="iec-card">
        <div class="iec-card-title">Daftar Pembayaran DP Calon Siswa</div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Calon Siswa</th>
                        <th class="d-none d-md-table-cell">Penempatan Owner</th>
                        <th class="d-none d-md-table-cell iec-num">Nominal DP</th>
                        <th class="d-none d-md-table-cell">Metode Pembayaran</th>
                        <th class="d-none d-md-table-cell">Bukti Pembayaran</th>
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
                            $payDetailRows = [
                                ['label' => 'Nama Calon Siswa', 'value' => $nama],
                                ['label' => 'Pendidikan & Riwayat', 'value' => $p->jenjang_pendidikan . ' • ' . $p->riwayat_kursus],
                                ['label' => 'Penempatan Owner', 'value' => $kelompok . ($jadwalText ? ' (' . $jadwalText . ')' : '')],
                                ['label' => 'Nominal DP', 'value' => $nominalText],
                                ['label' => 'Metode Pembayaran', 'value' => $metodeText],
                                ['label' => 'Status Pembayaran', 'value' => $statusBayar],
                                ['label' => 'Catatan Admin', 'value' => ($hasEligibilityCols && $p->catatan_pembayaran) ? $p->catatan_pembayaran : '—'],
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $nama }}</div>
                                <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $p->jenjang_pendidikan }} &bull; {{ $p->riwayat_kursus }}</div>
                                <div class="d-md-none mt-1 fw-bold text-iec" style="font-size: 0.78rem;">{{ $nominalText }} &bull; {{ $metodeText }}</div>
                                <div class="d-md-none mt-2 d-flex flex-wrap gap-1">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-iec-outline iec-mobile-detail-btn js-iec-detail"
                                        data-detail-title="Detail Pembayaran DP"
                                        data-detail-rows='@json($payDetailRows)'
                                    >
                                        <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat
                                    </button>
                                    @if($p->has_proof_file)
                                        <a href="{{ route('admin.verifikasi-pembayaran.bukti', $p->id) }}" target="_blank" class="btn btn-sm btn-iec-outline iec-mobile-detail-btn">
                                            <i class="bi bi-image me-1" aria-hidden="true"></i>Bukti
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                <div class="fw-semibold">{{ $kelompok }}</div>
                                @if($jadwalText)
                                    <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $jadwalText }}</div>
                                @endif
                            </td>
                            <td class="d-none d-md-table-cell fw-bold text-iec iec-num">{{ $nominalText }}</td>
                            <td class="d-none d-md-table-cell">
                                <span class="{{ $metodeText === 'Belum Dipilih' ? 'text-iec-muted' : 'fw-semibold' }}">
                                    {{ $metodeText }}
                                </span>
                            </td>
                            <td class="d-none d-md-table-cell">
                                @if($p->has_proof_file)
                                    <a href="{{ route('admin.verifikasi-pembayaran.bukti', $p->id) }}" target="_blank" class="btn btn-sm btn-iec-outline" style="font-size: 0.76rem; padding: 0.28rem 0.65rem;">
                                        <i class="bi bi-image me-1"></i>Lihat Bukti
                                    </a>
                                @else
                                    <span class="text-iec-muted" style="font-size: 0.8rem;">Belum Diunggah</span>
                                @endif
                            </td>
                            <td>
                                @include('partials.status-badge', ['status' => $statusBayar, 'size' => 'sm'])
                                @if($hasEligibilityCols && $p->catatan_pembayaran)
                                    <div class="text-iec-muted mt-1" style="font-size: 0.74rem; max-width: 190px;">
                                        Catatan: {{ $p->catatan_pembayaran }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($p->can_admin_verify)
                                    <form action="{{ route('admin.verifikasi-pembayaran.proses', $p->id) }}" method="POST" class="d-flex flex-column gap-2">
                                        @csrf
                                        <input
                                            type="text"
                                            name="catatan_pembayaran"
                                            value="{{ old('catatan_pembayaran') }}"
                                            class="form-control form-control-sm @error('catatan_pembayaran') is-invalid @enderror"
                                            placeholder="Catatan verifikasi (wajib min. 5 karakter jika Perlu Perbaikan)"
                                            style="font-size: 0.82rem;"
                                        >
                                        @error('catatan_pembayaran')
                                            <div class="invalid-feedback d-block" style="font-size: 0.8rem;">{{ $message }}</div>
                                        @enderror
                                        <div class="d-flex flex-wrap gap-2">
                                            <button
                                                type="submit"
                                                name="keputusan"
                                                value="valid"
                                                class="btn btn-sm btn-iec"
                                                style="font-size: 0.82rem; padding: 0.35rem 0.8rem;"
                                                data-confirm-title="Konfirmasi Verifikasi Pembayaran"
                                                data-confirm="Pembayaran DP {{ $nama }} akan ditandai Terverifikasi dan siswa otomatis masuk Waiting List resmi jika Penempatan Owner sudah ditetapkan. Lanjutkan?"
                                            >
                                                Verifikasi Pembayaran
                                            </button>
                                            <button
                                                type="submit"
                                                name="keputusan"
                                                value="perbaikan"
                                                class="btn btn-sm btn-iec-outline text-danger"
                                                style="font-size: 0.82rem; padding: 0.35rem 0.8rem;"
                                                data-confirm-title="Konfirmasi Permintaan Perbaikan"
                                                data-confirm="Status pembayaran {{ $nama }} akan diubah menjadi Perlu Perbaikan dan siswa diminta mengunggah ulang bukti pembayaran sesuai catatan Anda. Lanjutkan?"
                                            >
                                                Minta Perbaikan
                                            </button>
                                        </div>
                                    </form>
                                @elseif($statusBayar === 'Terverifikasi')
                                    @include('partials.status-badge', ['status' => 'Terverifikasi', 'tone' => 'green', 'size' => 'sm'])
                                    @if($p->verified_at)
                                        <div class="text-iec-muted mt-1" style="font-size: 13px;">
                                            {{ $p->verified_at->format('d M Y, H.i') }} WITA
                                            @if($p->verifier)
                                                &bull; {{ $p->verifier->name }}
                                            @endif
                                        </div>
                                    @endif
                                @elseif($statusBayar === 'Perlu Perbaikan')
                                    @include('partials.status-badge', ['status' => 'Menunggu unggah ulang siswa', 'tone' => 'yellow', 'size' => 'sm'])
                                @else
                                    @include('partials.status-badge', ['status' => 'Tidak tersedia', 'tone' => 'gray', 'size' => 'sm'])
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="iec-empty-state">
                                    <i class="bi bi-credit-card" aria-hidden="true"></i>
                                    <p>Belum ada pembayaran yang menunggu verifikasi.</p>
                                    <a href="{{ route('admin.calon-siswa') }}" class="btn btn-sm btn-iec-outline">Lihat Data Calon Siswa</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
