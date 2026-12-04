@extends('layouts.dashboard')

@section('title', 'Penawaran Jadwal — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@section('content')
    <div class="iec-banner mb-4">
        <h1>Penawaran Jadwal</h1>
        <p>Informasi penempatan kelas dan pemilihan jadwal belajar Anda.</p>
    </div>

    @include('partials.flash-alerts')

    @if($pendaftaran)
        @php
            $statusBadgeText = 'Menunggu Penilaian';
            $statusBadgeTone = 'yellow';

            if (!empty($keputusanLocked) && !empty($tesPenempatan)) {
                $statusBadgeText = $tesPenempatan->keputusan_siswa;
                $statusBadgeTone = $tesPenempatan->keputusan_siswa === \App\Models\TesPenempatan::KEPUTUSAN_DIBATALKAN ? 'red' : 'green';
            } elseif (in_array(mb_strtolower((string) $pendaftaran->status), ['dibatalkan', 'dibatalkan oleh siswa'], true)) {
                $statusBadgeText = 'Dibatalkan oleh Siswa';
                $statusBadgeTone = 'red';
            } elseif ($pendaftaran->status === 'Menunggu Pembukaan Kelas') {
                $statusBadgeText = 'Menunggu Pembukaan Kelas';
                $statusBadgeTone = 'yellow';
            } elseif ($pendaftaran->status === 'Menunggu Konfirmasi') {
                $statusBadgeText = 'Menunggu Konfirmasi';
                $statusBadgeTone = 'yellow';
            } elseif (!empty($canSelfSelectSchedule)) {
                $statusBadgeText = 'Menunggu Pilihan Jadwal';
                $statusBadgeTone = 'blue';
            } elseif ($latestOffer) {
                $statusBadgeText = $latestOffer->status_penawaran;
                $statusBadgeTone = $latestOffer->status_penawaran === 'Diterima Siswa' ? 'green' : 'yellow';
            }
        @endphp

        <!-- Ringkasan 4 Informasi Utama -->
        <div class="iec-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="iec-card-title mb-0">Informasi Siswa</div>
                @include('partials.status-badge', ['status' => $statusBadgeText, 'tone' => $statusBadgeTone, 'size' => 'sm'])
            </div>

            <div class="row g-3" style="font-size: 0.9rem;">
                <div class="col-6 col-md-3">
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Nama Siswa</div>
                    <div class="fw-semibold">{{ $pendaftaran->siswa ? $pendaftaran->siswa->nama : (Auth::user()->name ?? '-') }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Jenjang Pendidikan</div>
                    <div class="fw-semibold">{{ $pendaftaran->jenjang_pendidikan ?: '-' }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Riwayat Kursus</div>
                    <div class="fw-semibold">{{ $pendaftaran->riwayat_kursus ?: '-' }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Jadwal Pilihan Awal</div>
                    <div class="fw-semibold text-iec">{{ $jadwalAwal ? $jadwalAwal->deskripsi : '-' }}</div>
                </div>
            </div>

            @if(!empty($resolvedLevel))
                <hr class="my-3" style="border-color: #E5EFEA;">
                <div class="row g-3 align-items-center" style="font-size: 0.9rem;">
                    <div class="col-6 col-md-3">
                        <div class="text-iec-muted" style="font-size: 0.76rem;">Kategori Kelas</div>
                        <div class="fw-bold text-iec">{{ $resolvedLevel->jenis_kelas }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-iec-muted" style="font-size: 0.76rem;">Level</div>
                        <div class="fw-bold text-iec">{{ $resolvedLevel->nama_level }}</div>
                    </div>
                    @if(!empty($tesPenempatan) && $tesPenempatan->total_nilai !== null)
                        <div class="col-6 col-md-3">
                            <div class="text-iec-muted" style="font-size: 0.76rem;">Nilai Tes</div>
                            <div class="fw-bold">{{ number_format((float) $tesPenempatan->total_nilai, 0) }}</div>
                        </div>
                    @endif
                    <div class="col-6 col-md-3">
                        <div class="text-iec-muted" style="font-size: 0.76rem;">Status Jadwal Awal</div>
                        <div>
                            @include('partials.status-badge', [
                                'status' => $statusJadwalAwal,
                                'tone' => $statusJadwalAwal === 'Tersedia' ? 'green' : ($statusJadwalAwal === 'Penuh' ? 'yellow' : 'red'),
                                'size' => 'sm',
                            ])
                        </div>
                    </div>
                </div>
            @endif
        </div>

        @if(!empty($awaitingTrackOneConfirmation))
            <!-- Jalur 1: Kelas yang Ditunggu Resmi Dibuka — Konfirmasi Kesediaan sebelum Pembayaran -->
            <div class="iec-card mb-4" style="border-left: 4px solid #0f6b3a;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="iec-card-title mb-0">Kelompok Kelas Telah Dibuka — Konfirmasi Kesediaan</div>
                    @include('partials.status-badge', ['status' => 'Menunggu Konfirmasi Keikutsertaan', 'tone' => 'green', 'size' => 'sm'])
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form action="{{ route('siswa.penawaran-jadwal.konfirmasi-pembukaan') }}" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="konfirmasi" value="bersedia">
                        <button type="submit" class="btn btn-iec">
                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Bersedia &amp; Lanjut Pembayaran
                        </button>
                    </form>
                    <form action="{{ route('siswa.penawaran-jadwal.konfirmasi-pembukaan') }}" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="konfirmasi" value="tidak_bersedia">
                        <button type="submit" class="btn btn-outline-danger" data-confirm="Yakin tidak bersedia mengikuti kelas yang baru dibuka ini?">
                            <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Tidak Bersedia
                        </button>
                    </form>
                </div>
            </div>
        @elseif(!empty($isCancelledByStudent))
            <!-- Pendaftaran Dibatalkan oleh Siswa (Opsi C) -> Tampilkan Tombol Daftar Baru -->
            <div class="iec-card mb-4" style="border-left: 4px solid #DC2626; background: #FFF9F9;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div style="font-size: 0.88rem;">
                        <div class="fw-bold text-dark">Pendaftaran Dibatalkan oleh Siswa</div>
                        <div class="text-iec-muted mt-1" style="font-size: 0.82rem;">
                            @if(!empty($tesPenempatan) && $tesPenempatan->keputusan_siswa_at)
                                Dibatalkan pada {{ $tesPenempatan->keputusan_siswa_at->format('d M Y, H:i') }} WITA.
                            @endif
                            Data pendaftaran sebelumnya tetap tersimpan sebagai riwayat. Anda dapat memulai pendaftaran baru kapan saja.
                        </div>
                    </div>
                    <a href="{{ route('pendaftaran') }}" class="btn btn-iec fw-semibold px-4" style="border-radius: 10px; white-space: nowrap;">
                        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Daftar Baru
                    </a>
                </div>
            </div>
        @elseif(!empty($keputusanLocked) && !empty($tesPenempatan))
            <!-- Ringkasan Keputusan Tercatat -->
            <div class="iec-card mb-4" style="border-left: 4px solid #0f6b3a;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div style="font-size: 0.88rem;">
                        <div class="fw-bold text-dark">{{ $tesPenempatan->keputusan_siswa }}</div>
                        <div class="text-iec-muted" style="font-size: 0.8rem;">
                            {{ $tesPenempatan->keputusan_siswa_at ? $tesPenempatan->keputusan_siswa_at->format('d M Y, H:i') . ' WITA' : '-' }}
                            @if($tesPenempatan->jadwalAkhir)
                                &bull; {{ $tesPenempatan->jadwalAkhir->deskripsi }}
                            @endif
                        </div>
                    </div>
                    @if(in_array($tesPenempatan->keputusan_siswa, [\App\Models\TesPenempatan::KEPUTUSAN_PILIH_ALTERNATIF, \App\Models\TesPenempatan::KEPUTUSAN_OTOMATIS_TERSEDIA], true))
                        <a href="{{ route('siswa.pembayaran') }}" class="btn btn-sm btn-iec">Lanjut Pembayaran</a>
                    @elseif($tesPenempatan->keputusan_siswa === \App\Models\TesPenempatan::KEPUTUSAN_TUNGGU_AWAL)
                        <a href="{{ route('siswa.status-waiting-list') }}" class="btn btn-sm btn-iec-outline">Status Waiting List</a>
                    @endif
                </div>
            </div>
        @elseif(!empty($canSelfSelectSchedule) && !empty($resolvedLevel))
            <!-- Opsi A: Pilih Jadwal Alternatif -->
            <div class="iec-card mb-4" style="border-left: 4px solid #0f6b3a;">
                <div class="iec-card-title mb-3">Opsi A — Pilih Jadwal Alternatif ({{ $resolvedLevel->jenis_kelas }} {{ $resolvedLevel->nama_level }})</div>

                @if($availableClassesForLevel->isNotEmpty())
                    <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST">
                        @csrf
                        <input type="hidden" name="aksi_jadwal" value="pilih_kelas">
                        <div class="row g-3 mb-3">
                            @foreach($availableClassesForLevel as $avail)
                                @php
                                    $kap = min((int) ($avail->kuota ?? 13), 13);
                                    $sisa = max(0, $kap - (int) $avail->jumlah_siswa);
                                    $isPreferred = (int) $avail->jadwal_id === (int) $pendaftaran->jadwal_id;
                                @endphp
                                <div class="col-md-6">
                                    <label class="p-3 rounded-3 border w-100 h-100 d-flex align-items-start gap-2 {{ $isPreferred ? 'border-success' : '' }}" style="cursor: pointer; background: {{ $isPreferred ? '#f4faf6' : '#ffffff' }};">
                                        <input class="form-check-input mt-1" type="radio" name="kelas_id" value="{{ $avail->id }}" {{ $loop->first ? 'checked' : '' }} required>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <span class="fw-bold text-dark">{{ $avail->jadwal->deskripsi }}</span>
                                                @if($isPreferred)
                                                    <span class="badge bg-success-subtle text-success">Sesuai Pilihan Anda</span>
                                                @endif
                                            </div>
                                            <div class="text-iec-muted mt-1" style="font-size: 0.8rem;">
                                                Status: <strong>Tersedia</strong>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <button type="submit" class="btn btn-iec px-4">
                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Konfirmasi Pilihan Jadwal
                        </button>
                    </form>
                @endif
            </div>

            <!-- Opsi B & Opsi C -->
            <div class="iec-card mb-4">
                @if($pendaftaran && $pendaftaran->batas_waktu_pilihan_at)
                    <div class="alert alert-warning py-2 px-3 mb-3" style="font-size: 0.84rem;">
                        <i class="bi bi-clock me-1" aria-hidden="true"></i>
                        Batas waktu menentukan pilihan: <strong>{{ $pendaftaran->batas_waktu_pilihan_at->format('d M Y, H.i') }} WITA</strong>.
                    </div>
                @endif
                <div class="d-flex flex-wrap gap-2 align-items-start">
                    <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="aksi_jadwal" value="tunggu_kelas">
                        <button type="submit" class="btn btn-iec-outline">
                            <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Tunggu Kelas Pilihanku Dibuka
                        </button>
                    </form>

                    <button type="button" class="btn btn-outline-danger" onclick="document.getElementById('formBatalkanPendaftaran').classList.toggle('d-none')">
                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Batalkan Pendaftaran
                    </button>
                </div>

                <form id="formBatalkanPendaftaran" action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="mt-3 p-3 rounded-3 border bg-light d-none">
                    @csrf
                    <input type="hidden" name="aksi_jadwal" value="batalkan">
                    <div class="mb-2">
                        <label for="alasan_pembatalan" class="form-label iec-label mb-1">Alasan pembatalan (boleh kosong)</label>
                        <textarea id="alasan_pembatalan" name="alasan_pembatalan" rows="2" class="form-control iec-input" placeholder="Opsional — tulis alasan jika berkenan">{{ old('alasan_pembatalan') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="Yakin batalkan?">
                        Konfirmasi Batalkan Pendaftaran
                    </button>
                </form>
            </div>
        @elseif($pendaftaran && $pendaftaran->status_alur === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS && $availableClassesForLevel->isNotEmpty())
            <!-- Kasus tepi: Siswa boleh mengubah pilihan jadwal saat menunggu_pembukaan_kelas -->
            <div class="iec-card mb-4">
                <div class="iec-card-title mb-2">Ingin Pindah ke Jadwal Lain yang Sudah Aktif?</div>
                <p class="text-iec-muted mb-3" style="font-size: 0.86rem;">
                    Kelas pilihan awalmu belum dibuka. Jika ingin segera belajar, kamu dapat pindah ke salah satu jadwal aktif berikut:
                </p>
                <form action="{{ route('siswa.penawaran-jadwal.pilih') }}" method="POST" class="m-0">
                    @csrf
                    <input type="hidden" name="aksi_jadwal" value="pilih_kelas">
                    <div class="row g-2 mb-3">
                        @foreach($availableClassesForLevel as $avail)
                            <div class="col-md-6">
                                <label class="p-3 rounded-3 border w-100 h-100 d-flex align-items-start gap-2 bg-white" style="cursor: pointer;">
                                    <input class="form-check-input mt-1" type="radio" name="kelas_id" value="{{ $avail->id }}" {{ $loop->first ? 'checked' : '' }} required>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold text-dark">{{ $avail->jadwal->deskripsi }}</div>
                                        <div class="text-iec-muted mt-1" style="font-size: 0.8rem;">Status: <strong>Tersedia</strong></div>
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-iec px-4">
                        <i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i>Pindah ke Jadwal Ini
                    </button>
                </form>
            </div>
        @endif
    @else
        <div class="iec-card mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="fw-semibold">Belum ada data pendaftaran pada akun ini.</div>
            <a href="{{ route('pendaftaran') }}" class="btn btn-sm btn-iec">Isi Form Pendaftaran</a>
        </div>
    @endif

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
                <div class="iec-card-title mb-0">Penawaran Jadwal #{{ $latestOffer->urutan_penawaran }}</div>
                @include('partials.status-badge', ['status' => $latestOffer->status_penawaran, 'size' => 'sm'])
            </div>

            <div class="row g-3 mb-3" style="font-size: 0.88rem;">
                <div class="col-6 col-md-4">
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Jenis Kelas</div>
                    <div class="fw-bold">{{ $lvl ? $lvl->jenis_kelas : '-' }}</div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Level</div>
                    <div class="fw-bold">{{ $lvl ? $lvl->nama_level : '-' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-iec-muted" style="font-size: 0.76rem;">Jadwal</div>
                    <div class="fw-bold text-iec">{{ $jadwalFull }}</div>
                </div>
            </div>

            @if($latestOffer->status_penawaran === 'Menunggu Respons Siswa')
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <form action="{{ route('siswa.penawaran-jadwal.terima', $latestOffer->id) }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-iec">
                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Saya Bisa Mengikuti Jadwal Ini
                        </button>
                    </form>
                    <button type="button" class="btn btn-iec-outline text-danger" onclick="document.getElementById('formTolakJadwal').classList.toggle('d-none')">
                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Tidak Bisa Mengikuti
                    </button>
                </div>

                <form id="formTolakJadwal" action="{{ route('siswa.penawaran-jadwal.tolak', $latestOffer->id) }}" method="POST" class="p-3 mt-3 rounded-3 border d-none" style="background-color: #FFFBF2;">
                    @csrf
                    <div class="mb-3">
                        <label for="alasan_penolakan" class="form-label iec-label">Alasan <span class="text-danger">*</span></label>
                        <textarea id="alasan_penolakan" name="alasan_penolakan" rows="2" class="form-control iec-input" required>{{ old('alasan_penolakan') }}</textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <select name="alternatif_hari" class="form-select iec-select">
                                <option value="">Alternatif hari (opsional)</option>
                                <option value="Senin / Rabu / Jumat">Senin / Rabu / Jumat</option>
                                <option value="Selasa / Kamis / Sabtu">Selasa / Kamis / Sabtu</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <select name="alternatif_waktu" class="form-select iec-select">
                                <option value="">Alternatif jam (opsional)</option>
                                <option value="15.00–16.30">15.00–16.30</option>
                                <option value="16.30–18.00">16.30–18.00</option>
                                <option value="19.00–20.30">19.00–20.30</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-iec">Kirim</button>
                </form>
            @elseif($latestOffer->status_penawaran === 'Diterima Siswa')
                <a href="{{ route('siswa.pembayaran') }}" class="btn btn-sm btn-iec">Lanjut ke Pembayaran</a>
            @elseif($latestOffer->status_penawaran === \App\Models\PenawaranJadwal::STATUS_DITUTUP)
                <form action="{{ route('siswa.daftar-ulang') }}" method="POST" class="pt-2 border-top d-flex flex-wrap gap-2 align-items-center">
                    @csrf
                    <select name="pilihan_hari" class="form-select form-select-sm iec-select" style="width: auto;">
                        <option value="">Preferensi hari sebelumnya</option>
                        <option value="Senin / Rabu / Jumat">Senin / Rabu / Jumat</option>
                        <option value="Selasa / Kamis / Sabtu">Selasa / Kamis / Sabtu</option>
                    </select>
                    <select name="pilihan_waktu" class="form-select form-select-sm iec-select" style="width: auto;">
                        <option value="">Preferensi jam sebelumnya</option>
                        <option value="15.00–16.30">15.00–16.30 WITA</option>
                        <option value="16.30–18.00">16.30–18.00 WITA</option>
                        <option value="19.00–20.30">19.00–20.30 WITA</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-iec">Daftar Ulang</button>
                </form>
            @endif
        </div>
    @endif
@endsection
