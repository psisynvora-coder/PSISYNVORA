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
        <strong>Panduan Verifikasi Manual (Peran Admin):</strong>
        Admin bertugas memeriksa bukti bayar dan mengonfirmasi status pembayaran siswa; seluruh dana masuk langsung ke rekening/QRIS resmi IEC yang dikelola oleh <strong>Owner</strong>.
        Untuk metode <strong>QRIS</strong>, pastikan dana benar-benar telah masuk ke merchant resmi IEC.
        Untuk metode <strong>Tunai</strong>, pastikan uang sudah diterima langsung dan kuitansi resmi IEC benar-benar diterbitkan.
    </div>

    <div class="iec-card">
        <div class="iec-card-title">Daftar Pembayaran Biaya Kursus Siswa</div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Siswa &amp; Kelas</th>
                        <th class="d-none d-md-table-cell iec-num">Total Biaya</th>
                        <th class="d-none d-md-table-cell">Jenis Pembayaran</th>
                        <th class="d-none d-md-table-cell">Metode Pembayaran</th>
                        <th class="d-none d-md-table-cell iec-num">Nominal Transaksi</th>
                        <th class="d-none d-lg-table-cell iec-num">Terverifikasi / Sisa</th>
                        <th class="d-none d-md-table-cell">Bukti Pembayaran</th>
                        <th>Status Transaksi</th>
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
                            $totalBiayaText = !empty($p->resolved_total_biaya)
                                ? 'Rp ' . number_format($p->resolved_total_biaya, 0, ',', '.')
                                : 'Belum ditentukan';
                            $hasAnyTxOrProof = $p->pending_tx !== null || $p->latest_tx !== null || $p->has_proof_file;
                            $jenisBayarText = $hasAnyTxOrProof ? ($p->resolved_jenis_pembayaran ?? 'DP') : 'Belum Dipilih';
                            $nominalTxText = !empty($p->resolved_nominal_transaksi)
                                ? 'Rp ' . number_format($p->resolved_nominal_transaksi, 0, ',', '.')
                                : ($p->resolved_nominal_dp ? 'Rp ' . number_format($p->resolved_nominal_dp, 0, ',', '.') : 'Belum ditentukan');
                            $terverifText = 'Rp ' . number_format((int) ($p->resolved_total_terverifikasi ?? 0), 0, ',', '.');
                            $sisaText = 'Rp ' . number_format((int) ($p->resolved_sisa_tagihan ?? 0), 0, ',', '.');
                            $metodeText = $p->pending_tx
                                ? $p->pending_tx->metode_pembayaran
                                : ($p->latest_tx ? $p->latest_tx->metode_pembayaran : $p->resolved_metode);
                            $statusBayar = $p->resolved_status_tagihan ?? $p->resolved_status_pembayaran;
                            $proofUrl = $p->pending_tx
                                ? route('admin.verifikasi-pembayaran.transaksi.bukti', $p->pending_tx->id)
                                : route('admin.verifikasi-pembayaran.bukti', $p->id);
                            $txList = isset($p->payment_summary['transactions']) ? $p->payment_summary['transactions'] : collect();
                            $verifiedDpTx = $txList->first(fn ($tx) => $tx->jenis_pembayaran === 'DP' && $tx->status === 'Terverifikasi');
                            $payDetailRows = [
                                ['label' => 'Nama Siswa', 'value' => $nama . ' (Pendaftaran #' . $p->id . ')'],
                                ['label' => 'Kelompok Kelas & Jadwal', 'value' => $kelompok . ($jadwalText ? ' (' . $jadwalText . ')' : '')],
                                ['label' => 'Total Biaya Kursus', 'value' => $totalBiayaText],
                                ['label' => 'Jenis Pembayaran', 'value' => $jenisBayarText],
                                ['label' => 'Metode Pembayaran', 'value' => $metodeText],
                                ['label' => 'Nominal Transaksi', 'value' => $nominalTxText],
                                ['label' => 'Total Terverifikasi', 'value' => $terverifText],
                                ['label' => 'Sisa Tagihan', 'value' => $sisaText],
                                ['label' => 'Status Transaksi', 'value' => $statusBayar],
                                ['label' => 'Catatan Admin', 'value' => ($hasEligibilityCols && $p->catatan_pembayaran) ? $p->catatan_pembayaran : '—'],
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $nama }} <span class="text-iec-muted fw-normal" style="font-size: 0.72rem;">#{{ $p->id }}</span></div>
                                <div class="text-iec-muted" style="font-size: 0.75rem;">{{ $kelompok }}@if($jadwalText) &bull; {{ $jadwalText }}@endif</div>
                                @if($verifiedDpTx && $p->pending_tx && $p->pending_tx->jenis_pembayaran === 'Pelunasan')
                                    <div class="mt-1 badge bg-success-subtle text-success" style="font-size: 0.7rem;">
                                        Riwayat DP: Rp {{ number_format($verifiedDpTx->nominal, 0, ',', '.') }} (Terverifikasi)
                                    </div>
                                @endif
                                <div class="d-md-none mt-1 fw-bold text-iec" style="font-size: 0.78rem;">{{ $jenisBayarText }} ({{ $metodeText }}): {{ $nominalTxText }} &bull; Sisa {{ $sisaText }}</div>
                                <div class="d-md-none mt-2 d-flex flex-wrap gap-1">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-iec-outline iec-mobile-detail-btn js-iec-detail"
                                        data-detail-title="Detail Pembayaran Siswa"
                                        data-detail-rows='@json($payDetailRows)'
                                    >
                                        <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat
                                    </button>
                                    @if($p->has_proof_file || $p->pending_tx)
                                        <a href="{{ $proofUrl }}" target="_blank" class="btn btn-sm btn-iec-outline iec-mobile-detail-btn">
                                            <i class="bi bi-image me-1" aria-hidden="true"></i>Bukti
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell fw-semibold iec-num">{{ $totalBiayaText }}</td>
                            <td class="d-none d-md-table-cell">
                                @if($jenisBayarText === 'Belum Dipilih')
                                    <span class="text-iec-muted small">Belum Dipilih</span>
                                @else
                                    <span class="badge {{ $jenisBayarText === 'Lunas' || $jenisBayarText === 'Pelunasan' ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }}">
                                        {{ $jenisBayarText }}
                                    </span>
                                @endif
                            </td>
                            <td class="d-none d-md-table-cell">
                                <span class="{{ $metodeText === 'Belum Dipilih' ? 'text-iec-muted small' : 'fw-semibold' }}">
                                    {{ $metodeText }}
                                </span>
                            </td>
                            <td class="d-none d-md-table-cell fw-bold text-iec iec-num">{{ $nominalTxText }}</td>
                            <td class="d-none d-lg-table-cell iec-num">
                                <div class="small text-success fw-semibold">Terverif: {{ $terverifText }}</div>
                                <div class="small {{ ((int) ($p->resolved_sisa_tagihan ?? 0)) > 0 ? 'text-danger fw-semibold' : 'text-iec-muted' }}">Sisa: {{ $sisaText }}</div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                @if($p->has_proof_file || $p->pending_tx)
                                    <a href="{{ $proofUrl }}" target="_blank" class="btn btn-sm btn-iec-outline" style="font-size: 0.76rem; padding: 0.28rem 0.65rem;">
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
                                        Alasan/Catatan: {{ $p->catatan_pembayaran }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($p->can_admin_verify)
                                    <form action="{{ route('admin.verifikasi-pembayaran.proses', $p->id) }}" method="POST" class="d-flex flex-column gap-2">
                                        @csrf
                                        @if($p->pending_tx)
                                            <input type="hidden" name="transaksi_id" value="{{ $p->pending_tx->id }}">
                                        @endif
                                        <input
                                            type="text"
                                            name="catatan_pembayaran"
                                            value="{{ old('catatan_pembayaran') }}"
                                            class="form-control form-control-sm @error('catatan_pembayaran') is-invalid @enderror"
                                            placeholder="Alasan penolakan (wajib min. 5 karakter jika Tolak)"
                                            style="font-size: 0.8rem;"
                                        >
                                        @error('catatan_pembayaran')
                                            <div class="invalid-feedback d-block" style="font-size: 0.78rem;">{{ $message }}</div>
                                        @enderror
                                        <div class="d-flex flex-wrap gap-2">
                                            <button
                                                type="submit"
                                                name="keputusan"
                                                value="valid"
                                                class="btn btn-sm btn-iec"
                                                style="font-size: 0.8rem; padding: 0.34rem 0.75rem;"
                                                data-confirm-title="Konfirmasi Verifikasi Pembayaran"
                                                data-confirm="Pastikan bukti pembayaran telah diperiksa. Verifikasi transaksi {{ $jenisBayarText }} sebesar {{ $nominalTxText }} milik {{ $nama }}?"
                                            >
                                                Verifikasi Pembayaran
                                            </button>
                                            <button
                                                type="submit"
                                                name="keputusan"
                                                value="perbaikan"
                                                class="btn btn-sm btn-iec-outline text-danger"
                                                style="font-size: 0.8rem; padding: 0.34rem 0.75rem;"
                                                data-confirm-title="Konfirmasi Penolakan Pembayaran"
                                                data-confirm="Transaksi {{ $jenisBayarText }} milik {{ $nama }} akan ditolak dan siswa diminta mengunggah ulang bukti sesuai alasan Anda. Lanjutkan?"
                                            >
                                                Tolak Pembayaran
                                            </button>
                                        </div>
                                    </form>
                                @elseif(in_array($statusBayar, ['Lunas', 'DP Terverifikasi', 'Terverifikasi'], true))
                                    @include('partials.status-badge', ['status' => $statusBayar, 'tone' => 'green', 'size' => 'sm'])
                                    @if($p->verified_at)
                                        <div class="text-iec-muted mt-1" style="font-size: 12px;">
                                            {{ $p->verified_at->format('d M Y, H:i') }} WITA
                                            @if($p->verifier)
                                                &bull; {{ $p->verifier->name }}
                                            @endif
                                        </div>
                                    @endif
                                    @if(!empty($p->can_record_direct_cash))
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-iec-outline mt-2 js-open-direct-cash"
                                            style="font-size: 0.76rem; padding: 0.28rem 0.65rem;"
                                            data-action="{{ route('admin.verifikasi-pembayaran.tunai', $p->id) }}"
                                            data-nama="{{ $nama }}"
                                            data-kelas="{{ $kelompok }}"
                                            data-has-dp="1"
                                            data-nominal-dp="{{ (int) ($p->resolved_nominal_dp ?? 0) }}"
                                            data-total-biaya="{{ (int) ($p->resolved_total_biaya ?? 0) }}"
                                            data-sisa-tagihan="{{ (int) ($p->resolved_sisa_tagihan ?? 0) }}"
                                        >
                                            <i class="bi bi-cash-coin me-1"></i>Terima Pelunasan Tunai
                                        </button>
                                    @endif
                                @else
                                    <div class="text-iec-muted" style="font-size: 0.78rem; line-height: 1.4; max-width: 210px;">
                                        <span class="fw-semibold text-dark d-block">Menunggu Pembayaran</span>
                                        Verifikasi QRIS belum tersedia karena bukti belum dikirim.
                                    </div>
                                    @if(!empty($p->can_record_direct_cash))
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-iec mt-2 js-open-direct-cash"
                                            style="font-size: 0.76rem; padding: 0.32rem 0.72rem;"
                                            data-action="{{ route('admin.verifikasi-pembayaran.tunai', $p->id) }}"
                                            data-nama="{{ $nama }}"
                                            data-kelas="{{ $kelompok }}"
                                            data-has-dp="0"
                                            data-nominal-dp="{{ (int) ($p->resolved_nominal_dp ?? 0) }}"
                                            data-total-biaya="{{ (int) ($p->resolved_total_biaya ?? 0) }}"
                                            data-sisa-tagihan="{{ (int) ($p->resolved_sisa_tagihan ?? 0) }}"
                                        >
                                            <i class="bi bi-cash-coin me-1"></i>Terima &amp; Verifikasi Tunai
                                        </button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-iec-muted">Belum ada data pembayaran calon siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Terima & Verifikasi Tunai Langsung di Kantor -->
    <div class="modal fade" id="directCashModal" tabindex="-1" aria-labelledby="directCashModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 16px; border: 1px solid #D9E4DD;">
                <form id="directCashForm" method="POST" action="" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header border-bottom" style="border-color: #E7EFEA !important;">
                        <h5 class="modal-title fw-bold text-iec" id="directCashModalLabel">
                            <i class="bi bi-cash-coin me-1"></i>Terima &amp; Verifikasi Pembayaran Tunai
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="p-3 rounded-3 mb-3" style="background: #F4FAF6; border: 1px solid #D6E9DD; font-size: 0.86rem;">
                            <div class="fw-bold text-dark" id="dcStudentName">-</div>
                            <div class="text-iec-muted" id="dcStudentClass">-</div>
                        </div>

                        <div class="mb-3">
                            <label for="dcJenis" class="form-label iec-label">Jenis Pembayaran Tunai <span class="text-danger">*</span></label>
                            <select id="dcJenis" name="jenis_pembayaran" class="form-select iec-select" required></select>
                        </div>

                        <div class="mb-3">
                            <label for="dcKuitansi" class="form-label iec-label">Nomor / Catatan Kuitansi (Opsional)</label>
                            <input type="text" id="dcKuitansi" name="nomor_kuitansi" class="form-control iec-input" placeholder="Contoh: KWT-2026-001 (diterima tunai di kantor)">
                        </div>

                        <div class="mb-2">
                            <label for="dcBukti" class="form-label iec-label">Foto Kuitansi Resmi (Opsional)</label>
                            <input type="file" id="dcBukti" name="bukti_kuitansi" class="form-control iec-input" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                            <div class="text-iec-muted mt-1" style="font-size: 0.78rem;">
                                Opsional (JPG/PNG maks. 2 MB) untuk arsip audit Owner. Status siswa tetap langsung terverifikasi.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top" style="border-color: #E7EFEA !important;">
                        <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-iec">
                            <i class="bi bi-check-circle me-1"></i>Simpan &amp; Verifikasi Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const modalEl = document.getElementById('directCashModal');
        const formEl = document.getElementById('directCashForm');
        const nameEl = document.getElementById('dcStudentName');
        const classEl = document.getElementById('dcStudentClass');
        const jenisEl = document.getElementById('dcJenis');
        const kuitansiEl = document.getElementById('dcKuitansi');
        const buktiEl = document.getElementById('dcBukti');

        function formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-open-direct-cash');
            if (!btn || !modalEl || !formEl || !jenisEl) return;

            formEl.action = btn.getAttribute('data-action') || '';
            if (nameEl) nameEl.textContent = btn.getAttribute('data-nama') || '-';
            if (classEl) classEl.textContent = 'Kelas: ' + (btn.getAttribute('data-kelas') || '-');
            if (kuitansiEl) kuitansiEl.value = '';
            if (buktiEl) buktiEl.value = '';

            const hasDp = btn.getAttribute('data-has-dp') === '1';
            const nominalDp = Number(btn.getAttribute('data-nominal-dp') || 0);
            const totalBiaya = Number(btn.getAttribute('data-total-biaya') || 0);
            const sisa = Number(btn.getAttribute('data-sisa-tagihan') || 0);

            jenisEl.innerHTML = '';
            if (hasDp) {
                const opt = document.createElement('option');
                opt.value = 'Pelunasan';
                opt.textContent = 'Pelunasan Sisa Tagihan — ' + formatRp(sisa);
                jenisEl.appendChild(opt);
            } else {
                const optDp = document.createElement('option');
                optDp.value = 'DP';
                optDp.textContent = 'Bayar DP Pendaftaran — ' + formatRp(nominalDp);
                jenisEl.appendChild(optDp);

                const optLunas = document.createElement('option');
                optLunas.value = 'Lunas';
                optLunas.textContent = 'Bayar Lunas Langsung — ' + formatRp(totalBiaya);
                jenisEl.appendChild(optLunas);
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    })();
</script>
@endpush
