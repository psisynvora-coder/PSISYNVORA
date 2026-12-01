@extends('layouts.dashboard')

@section('title', 'Aturan Pembukaan Kelas — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <!-- 1. Header -->
    <div class="iec-banner mb-4">
        <h1>Aturan Pembukaan Kelas</h1>
        <p>Pusat pengaturan persyaratan pembukaan kelompok kelas, prasyarat periode &amp; ujian, pengelolaan tes penempatan Owner, dan ketentuan kenaikan level IEC.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- Form Pengaturan Aturan Pembukaan Kelas -->
    <form action="{{ route('owner.aturan.save') }}" method="POST" class="mb-4">
        @csrf
        <div class="row g-4 mb-4">
            <!-- 2. Card: Jumlah Siswa untuk Pembukaan Kelompok -->
            <div class="col-lg-6">
                <div class="iec-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-people-fill text-iec fs-5" aria-hidden="true"></i>
                            <div class="iec-card-title mb-0">Jumlah Siswa untuk Pembukaan Kelompok</div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="min_siswa" class="form-label iec-label">Minimal siswa membuka kelompok</label>
                                <div class="input-group">
                                    <input type="number" id="min_siswa" name="min_siswa" class="form-control iec-input" value="{{ old('min_siswa', $rules['min_siswa']) }}" min="1" max="13" required>
                                    <span class="input-group-text bg-light text-iec-muted">siswa</span>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label for="max_siswa" class="form-label iec-label">Maksimal siswa per kelompok</label>
                                <div class="input-group">
                                    <input type="number" id="max_siswa" name="max_siswa" class="form-control iec-input" value="{{ old('max_siswa', $rules['max_siswa']) }}" min="1" max="13" required>
                                    <span class="input-group-text bg-light text-iec-muted">siswa (maks. 13)</span>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label for="batas_waktu_pilihan_jam" class="form-label iec-label">Batas waktu memilih opsi A/B/C</label>
                                <div class="input-group">
                                    <input type="number" id="batas_waktu_pilihan_jam" name="batas_waktu_pilihan_jam" class="form-control iec-input" value="{{ old('batas_waktu_pilihan_jam', $rules['batas_waktu_pilihan_jam'] ?? 48) }}" min="1" max="168" required>
                                    <span class="input-group-text bg-light text-iec-muted">jam</span>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label for="batas_waktu_dp_jam" class="form-label iec-label">Batas waktu bayar DP setelah kelas dibuka</label>
                                <div class="input-group">
                                    <input type="number" id="batas_waktu_dp_jam" name="batas_waktu_dp_jam" class="form-control iec-input" value="{{ old('batas_waktu_dp_jam', $rules['batas_waktu_dp_jam'] ?? 48) }}" min="1" max="168" required>
                                    <span class="input-group-text bg-light text-iec-muted">jam</span>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-3 mb-3" style="background: #f4faf6; border: 1px solid #d5eadc; font-size: 0.83rem; color: #2f4f3e; line-height: 1.55;">
                            Pembukaan kelompok dipertimbangkan ketika jumlah siswa dalam antrean mencapai batas minimal (<strong>{{ $rules['min_siswa'] }} siswa</strong>) dengan kapasitas maksimal <strong>{{ $rules['max_siswa'] }} siswa</strong> per kelompok. Jumlah siswa dihitung khusus pada kelompok yang sama (<strong>jenis kelas, level, dan jadwal</strong>) — tidak dicampur antar kelompok atau jadwal berbeda.
                        </div>
                    </div>

                    @if($statusInfo['queue_by_group']->isNotEmpty())
                        <div>
                            <div class="fw-semibold mb-2" style="font-size: 0.82rem; color: #15294b;">Ringkasan Antrean per Kelompok (Jenis, Level &amp; Jadwal)</div>
                            <div class="d-flex flex-column gap-2">
                                @foreach($statusInfo['queue_by_group'] as $grp)
                                    <div class="d-flex justify-content-between align-items-center px-3 py-2 rounded-3 border bg-white" style="font-size: 0.82rem;">
                                        <div>
                                            <span class="fw-semibold">{{ $grp['kelompok'] }}</span>
                                            <span class="text-iec-muted"> &bull; {{ $grp['jadwal'] }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold">{{ $grp['jumlah_antrean'] }} siswa</span>
                                            @include('partials.status-badge', [
                                                'status' => $grp['memenuhi_minimal'] ? 'Memenuhi Minimal' : 'Belum Minimal',
                                                'tone' => $grp['memenuhi_minimal'] ? 'green' : 'yellow',
                                                'size' => 'sm',
                                            ])
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 3. Card: Prasyarat Periode dan Ujian -->
            <div class="col-lg-6">
                <div class="iec-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-calendar2-check-fill text-iec fs-5" aria-hidden="true"></i>
                            <div class="iec-card-title mb-0">Prasyarat Periode dan Ujian</div>
                        </div>

                        <div class="d-flex flex-column gap-3 mb-3">
                            <div class="p-3 rounded-3 border bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="prasyarat_periode_selesai" name="prasyarat_periode_selesai" value="1" {{ old('prasyarat_periode_selesai', $rules['prasyarat_periode_selesai']) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="prasyarat_periode_selesai">
                                        Periode pembelajaran sebelumnya selesai
                                    </label>
                                    <div class="text-iec-muted" style="font-size: 0.78rem;">
                                        Tercatat {{ $statusInfo['periode_selesai_count'] }} dari {{ $statusInfo['total_kelas'] }} kelompok telah menyelesaikan periode.
                                    </div>
                                </div>
                                @include('partials.status-badge', [
                                    'status' => $statusInfo['periode_terpenuhi'] ? 'Tersedia Selesai' : 'Belum Terpenuhi',
                                    'tone' => $statusInfo['periode_terpenuhi'] ? 'green' : 'yellow',
                                    'size' => 'sm',
                                ])
                            </div>

                            <div class="p-3 rounded-3 border bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="prasyarat_ujian_terlaksana" name="prasyarat_ujian_terlaksana" value="1" {{ old('prasyarat_ujian_terlaksana', $rules['prasyarat_ujian_terlaksana']) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="prasyarat_ujian_terlaksana">
                                        Ujian periode sebelumnya terlaksana
                                    </label>
                                    <div class="text-iec-muted" style="font-size: 0.78rem;">
                                        Tercatat {{ $statusInfo['ujian_terlaksana_count'] }} dari {{ $statusInfo['total_kelas'] }} kelompok sudah melaksanakan ujian.
                                    </div>
                                </div>
                                @include('partials.status-badge', [
                                    'status' => $statusInfo['ujian_terpenuhi'] ? 'Tersedia Terlaksana' : 'Belum Terpenuhi',
                                    'tone' => $statusInfo['ujian_terpenuhi'] ? 'green' : 'yellow',
                                    'size' => 'sm',
                                ])
                            </div>
                        </div>
                    </div>

                    <div class="text-iec-muted mt-3" style="font-size: 0.82rem;">
                        Kedua prasyarat di atas wajib diperiksa sebelum evaluasi pembukaan kelompok kelas berikutnya.
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. Tombol Simpan Aturan dan Batal -->
        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-iec px-4">
                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan Aturan
            </button>
            <a href="{{ route('owner.aturan') }}" class="btn btn-iec-outline px-4">Batal</a>
        </div>
    </form>

    <!-- 4. Section: Pengaturan Tes dan Penilaian Penempatan Owner -->
    <div id="section-tes-penempatan" class="iec-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="iec-card-title mb-1">Pengaturan Tes dan Penilaian Penempatan Owner</div>
                <div class="text-iec-muted" style="font-size: 0.84rem;">
                    Ketentuan penempatan awal untuk dua kondisi siswa serta input nilai dan hasil tes penempatan oleh Owner IEC.
                </div>
            </div>
            <button type="button" class="btn btn-iec btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalInputTesLangsung">
                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Input Nilai &amp; Hasil Tes Siswa
            </button>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="p-3 rounded-3 h-100 border" style="background: #fafcfb;">
                    <div class="fw-bold text-iec mb-2" style="font-size: 0.92rem;">A. Siswa Belum Pernah Mengikuti Kursus</div>
                    <ul class="mb-0 ps-3 text-iec-secondary" style="font-size: 0.84rem; line-height: 1.65;">
                        <li>Penempatan awal ditentukan berdasarkan jenjang pendidikan.</li>
                        <li><strong>SD</strong> diarahkan ke <strong>Children Level 1</strong>.</li>
                        <li><strong>SMP, SMA, dan Umum</strong> diarahkan ke <strong>Elementary Level 1</strong>.</li>
                        <li>Siswa mengikuti ketentuan pendaftaran dan antrean yang berlaku.</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 h-100 border" style="background: #fafcfb;">
                    <div class="fw-bold text-iec mb-2" style="font-size: 0.92rem;">B. Siswa Pernah Mengikuti Kursus</div>
                    <ul class="mb-0 ps-3 text-iec-secondary" style="font-size: 0.84rem; line-height: 1.65;">
                        <li><strong>Wajib mengikuti tes penempatan</strong> terlebih dahulu.</li>
                        <li>Tes dan penilaian dilakukan langsung oleh <strong>Owner IEC</strong>.</li>
                        <li>Owner menentukan <strong>jenis kelas, level, dan jadwal</strong> berdasarkan hasil tes.</li>
                        <li>Admin tidak boleh menggantikan keputusan penempatan Owner.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Tabel & Form Penilaian Tes Penempatan Siswa -->
        <div class="fw-bold mb-2" style="font-size: 0.95rem; color: #15294b;">
            Daftar Siswa Peserta Tes Penempatan ({{ $placementCandidates->count() }})
        </div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Siswa &amp; Riwayat</th>
                        <th>Nilai Tes</th>
                        <th>Keputusan Penempatan Owner</th>
                        <th>Status Hasil Tes</th>
                        <th class="text-end">Aksi Owner</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($placementCandidates as $item)
                        @php
                            $p = $item['pendaftaran'];
                            $tes = $item['tes'];
                            $statusHasil = $item['status_hasil'];
                            $statusTone = match($statusHasil) {
                                'Selesai Penempatan' => 'green',
                                'Sudah Dinilai' => 'blue',
                                default => 'yellow',
                            };
                            $modalId = 'modalTesOwner' . $p->id;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $p->siswa ? $p->siswa->nama : '-' }}</div>
                                <div class="text-iec-muted" style="font-size: 0.76rem;">
                                    {{ $p->jenjang_pendidikan }} &bull; {{ $p->riwayat_kursus }}
                                </div>
                            </td>
                            <td>
                                @if($tes && $tes->total_nilai !== null)
                                    <div class="fw-bold text-iec">Total: {{ number_format((float) $tes->total_nilai, 2) }}</div>
                                    @if(!empty($tes->komponen_nilai))
                                        <div class="text-iec-muted" style="font-size: 0.75rem;">
                                            @foreach($tes->komponen_nilai as $kn)
                                                {{ $kn['nama'] }}: {{ $kn['nilai'] ?? '-' }}@if(!$loop->last), @endif
                                            @endforeach
                                        </div>
                                    @endif
                                @else
                                    <span class="text-iec-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($tes && $tes->level)
                                    <div class="fw-semibold">{{ $tes->level->jenis_kelas }} {{ $tes->level->nama_level }}</div>
                                    <div class="text-iec-muted" style="font-size: 0.76rem;">{{ $tes->jadwal ? $tes->jadwal->deskripsi : '-' }}</div>
                                    @if($tes->keputusan_penempatan)
                                        <div class="text-iec" style="font-size: 0.74rem;">{{ $tes->keputusan_penempatan }}</div>
                                    @endif
                                    @if($tes->catatan_owner)
                                        <div class="text-iec-muted mt-1" style="font-size: 0.74rem;">Catatan: {{ $tes->catatan_owner }}</div>
                                    @endif
                                @else
                                    <span class="text-iec-muted">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td>
                                @include('partials.status-badge', ['status' => $statusHasil, 'tone' => $statusTone, 'size' => 'sm'])
                            </td>
                            <td class="text-end" style="white-space: nowrap;">
                                <button type="button" class="btn btn-sm btn-iec" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}">
                                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>{{ $tes ? 'Perbarui Nilai' : 'Input Nilai & Penempatan' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="iec-empty-state">
                                    <i class="bi bi-clipboard2-pulse" aria-hidden="true"></i>
                                    <p class="mb-2">Belum ada siswa dengan riwayat pernah kursus yang tercatat untuk tes penempatan.</p>
                                    <button type="button" class="btn btn-sm btn-iec" data-bs-toggle="modal" data-bs-target="#modalInputTesLangsung">
                                        + Input Nilai &amp; Hasil Tes Siswa
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Input Nilai Tes & Keputusan Penempatan Owner (Per Siswa — di luar tabel agar layout modal rapi) -->
    @foreach($placementCandidates as $item)
        @php
            $p = $item['pendaftaran'];
            $tes = $item['tes'];
            $modalId = 'modalTesOwner' . $p->id;
        @endphp
        <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form action="{{ route('owner.aturan.tes.save', $p->id) }}" method="POST" class="modal-content" style="border-radius: 14px;">
                    @csrf
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold text-iec">Penilaian Tes &amp; Penempatan — {{ $p->siswa ? $p->siswa->nama : '-' }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label class="form-label iec-label">Nilai Hasil Tes (0–100) <span class="text-danger">*</span></label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    name="total_nilai"
                                    value="{{ $tes ? $tes->total_nilai : '' }}"
                                    class="form-control iec-input js-auto-placement-score"
                                    data-jenjang="{{ $p->jenjang_pendidikan }}"
                                    data-preview-target="#previewKelasRow{{ $p->id }}"
                                    placeholder="Contoh: 30, 65, 85"
                                    required
                                >
                                <div class="form-text">Jenjang pendidikan siswa: <strong>{{ $p->jenjang_pendidikan }}</strong></div>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label iec-label">Kelas &amp; Level (Otomatis oleh Sistem)</label>
                                <div id="previewKelasRow{{ $p->id }}" class="form-control bg-light fw-bold text-iec d-flex align-items-center" style="min-height: 42px;">
                                    {{ ($tes && $tes->level) ? ($tes->level->jenis_kelas . ' ' . $tes->level->nama_level) : 'Masukkan nilai untuk melihat kelas otomatis' }}
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label iec-label">Jadwal Pilihan Siswa (Dari Pendaftaran)</label>
                            <div class="form-control bg-light fw-semibold text-dark d-flex align-items-center" style="min-height: 42px;">
                                {{ $p->jadwal ? $p->jadwal->deskripsi : '-' }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label iec-label">Catatan / Keterangan Owner</label>
                            <textarea name="catatan_owner" rows="2" class="form-control iec-input" placeholder="Catatan hasil tes atau pertimbangan penempatan...">{{ $tes ? $tes->catatan_owner : '' }}</textarea>
                        </div>

                        <div class="iec-info-box mb-0" style="font-size: 0.8rem;">
                            Kelas &amp; level ditentukan otomatis berdasarkan jenjang pendidikan dan nilai tes. Jika kelompok tujuan belum dibuka atau kuota penuh (13 siswa), siswa otomatis masuk antrean <strong>Menunggu Pembukaan Kelas</strong>.
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-iec">Simpan Nilai &amp; Keputusan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    <!-- Modal Input Nilai & Hasil Tes Siswa (Langsung oleh Owner) -->
    <div class="modal fade" id="modalInputTesLangsung" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form action="{{ route('owner.aturan.tes.store') }}" method="POST" class="modal-content" style="border-radius: 14px;">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec">Input Nilai &amp; Hasil Tes Penempatan Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label iec-label">Pilih Siswa Peserta Tes (Khusus Riwayat Pernah Kursus) <span class="text-danger">*</span></label>
                        <select id="directSelectPendaftaran" name="pendaftaran_id" class="form-select iec-select" required>
                            <option value="" data-jenjang="" data-jadwal-id="" data-jadwal-desc="">-- Pilih Calon Siswa Peserta Tes --</option>
                            @foreach($allSelectablePendaftarans as $cand)
                                <option
                                    value="{{ $cand->id }}"
                                    data-jenjang="{{ $cand->jenjang_pendidikan }}"
                                    data-jadwal-id="{{ $cand->jadwal_id }}"
                                    data-jadwal-desc="{{ $cand->jadwal ? $cand->jadwal->deskripsi : '-' }}"
                                >
                                    {{ $cand->siswa ? $cand->siswa->nama : 'Siswa #' . $cand->siswa_id }} ({{ $cand->jenjang_pendidikan }} • {{ $cand->riwayat_kursus }})
                                </option>
                            @endforeach
                        </select>
                        <div id="directPreferredJadwalNote" class="form-text text-iec fw-semibold d-none">
                            <i class="bi bi-calendar-check me-1" aria-hidden="true"></i>Jadwal pilihan siswa saat mendaftar: <span id="directPreferredJadwalText">-</span>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label iec-label">Nilai Hasil Tes (0–100) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                id="directScoreInput"
                                name="total_nilai"
                                class="form-control iec-input"
                                placeholder="Contoh: 30, 65, 85"
                                required
                            >
                        </div>
                        <div class="col-md-7">
                            <label class="form-label iec-label">Kelas &amp; Level (Otomatis oleh Sistem)</label>
                            <div id="directPreviewKelas" class="form-control bg-light fw-bold text-iec d-flex align-items-center" style="min-height: 42px;">
                                Pilih siswa &amp; masukkan nilai tes
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label iec-label">Jadwal Pilihan Siswa (Dari Pendaftaran)</label>
                        <div id="directPreferredJadwalBox" class="form-control bg-light fw-semibold text-dark d-flex align-items-center" style="min-height: 42px;">
                            Pilih siswa terlebih dahulu
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label iec-label">Catatan / Keterangan Owner</label>
                        <textarea name="catatan_owner" rows="2" class="form-control iec-input" placeholder="Catatan hasil tes atau pertimbangan penempatan..."></textarea>
                    </div>

                    <div class="iec-info-box mb-0" style="font-size: 0.8rem;">
                        Sistem otomatis menentukan kelas &amp; level berdasarkan jenjang pendidikan dan nilai tes. Jika kelompok tujuan belum dibuka atau penuh (13 siswa), siswa otomatis masuk antrean <strong>Menunggu Pembukaan Kelas</strong>.
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-iec">Simpan Nilai &amp; Keputusan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 5. Section: Alur Penempatan dan Waiting List -->
    <div class="iec-card mb-4">
        <div class="iec-card-title mb-3">Alur Penempatan dan Waiting List</div>
        <div class="row g-3" style="font-size: 0.84rem;">
            <div class="col-md-3">
                <div class="p-3 rounded-3 border h-100 bg-white">
                    <div class="fw-bold text-iec mb-1">1. Keputusan Owner</div>
                    <div class="text-iec-muted">Owner menilai tes dan menetapkan jenis kelas, level, serta jadwal tujuan siswa.</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-3 border h-100 bg-white">
                    <div class="fw-bold text-iec mb-1">2. Cek Ketersediaan Kelompok</div>
                    <div class="text-iec-muted">Jika kelompok belum dibuka atau penuh (13 siswa), siswa masuk antrean <strong>Menunggu Pembukaan Kelas</strong> tanpa mengubah keputusan Owner.</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-3 border h-100 bg-white">
                    <div class="fw-bold text-iec mb-1">3. Evaluasi Pembukaan</div>
                    <div class="text-iec-muted">Saat antrean pada kelompok &amp; jadwal yang sama mencapai minimal <strong>{{ $rules['min_siswa'] }} siswa</strong> dan prasyarat terpenuhi, evaluasi pembukaan dilakukan.</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-3 border h-100 bg-white">
                    <div class="fw-bold text-iec mb-1">4. Penempatan Maks. 13 Siswa</div>
                    <div class="text-iec-muted">Setelah kelompok resmi dibuka Owner, siswa diproses untuk penempatan sesuai urutan antrean tanpa melebihi kapasitas 13 siswa.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 6. Section: Ketentuan Kenaikan Level -->
    <div class="iec-card">
        <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-award-fill text-iec fs-5" aria-hidden="true"></i>
            <div class="iec-card-title mb-0">Ketentuan Kenaikan Level</div>
        </div>
        <ul class="mb-0 ps-3 text-iec-secondary" style="font-size: 0.86rem; line-height: 1.7;">
            <li>Siswa <strong>Level 1</strong> wajib mengikuti ujian akhir periode.</li>
            <li>Siswa hanya dapat naik ke <strong>Level 2</strong> apabila dinyatakan <strong>Lulus</strong> ujian Level 1.</li>
            <li>Siswa yang dinyatakan <strong>Tidak Lulus</strong> wajib mengulang pada <strong>Level 1</strong>.</li>
            <li><strong>Level 1</strong> dan <strong>Level 2</strong> merupakan kelompok kelas yang berbeda dengan kapasitas maksimal masing-masing 13 siswa.</li>
        </ul>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        function resolveAutoClassLabel(jenjang, rawVal) {
            if (!jenjang || rawVal === '' || rawVal === null || isNaN(Number(rawVal))) {
                return 'Pilih siswa & masukkan nilai tes';
            }
            const score = Number(rawVal);
            const j = String(jenjang).trim().toUpperCase();
            if (j === 'SD') {
                return score >= 60 ? 'Children Level 2' : 'Children Level 1';
            }
            if (score >= 76) return 'Conversation Level 1';
            if (score >= 51) return 'Intermediate Level 1';
            return 'Elementary Level 1';
        }

        const directSelect = document.getElementById('directSelectPendaftaran');
        const directScore = document.getElementById('directScoreInput');
        const directPreview = document.getElementById('directPreviewKelas');
        const directPrefBox = document.getElementById('directPreferredJadwalBox');
        const directPrefNote = document.getElementById('directPreferredJadwalNote');
        const directPrefText = document.getElementById('directPreferredJadwalText');

        function updateDirectPreview() {
            if (!directSelect || !directScore || !directPreview) return;
            const opt = directSelect.options[directSelect.selectedIndex];
            const jenjang = opt ? opt.getAttribute('data-jenjang') : '';
            directPreview.textContent = resolveAutoClassLabel(jenjang, directScore.value);
        }

        if (directSelect) {
            directSelect.addEventListener('change', function () {
                const opt = directSelect.options[directSelect.selectedIndex];
                const prefDesc = opt ? opt.getAttribute('data-jadwal-desc') : '';
                if (directPrefBox) {
                    directPrefBox.textContent = (prefDesc && prefDesc !== '-') ? prefDesc : 'Pilih siswa terlebih dahulu';
                }
                if (directPrefNote && directPrefText) {
                    if (prefDesc && prefDesc !== '-') {
                        directPrefText.textContent = prefDesc;
                        directPrefNote.classList.remove('d-none');
                    } else {
                        directPrefNote.classList.add('d-none');
                    }
                }
                updateDirectPreview();
            });
        }
        if (directScore) directScore.addEventListener('input', updateDirectPreview);

        document.querySelectorAll('.js-auto-placement-score').forEach(function (input) {
            input.addEventListener('input', function () {
                const targetSel = input.getAttribute('data-preview-target');
                const target = targetSel ? document.querySelector(targetSel) : null;
                if (!target) return;
                target.textContent = resolveAutoClassLabel(input.getAttribute('data-jenjang'), input.value);
            });
        });
    })();
</script>
@endpush
