@extends('layouts.dashboard')

@section('title', 'Pengurutan Prioritas — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb mb-0" style="font-size: 0.86rem;">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-iec text-decoration-none fw-semibold">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Pengurutan Prioritas</li>
        </ol>
    </nav>

    <div class="iec-banner">
        <h1>Pengurutan Prioritas</h1>
        <p>Pilih kelompok kelas aktif untuk melihat kandidat resmi Waiting List dan menghitung urutan prioritas SAW.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- 1. Pilih Kelompok Kelas (otomatis memuat saat dipilih) -->
    <div class="iec-card mb-3">
        <div class="iec-card-title mb-2">1. Pilih Kelompok Kelas</div>
        <form method="GET" action="{{ route('admin.proses-saw') }}" class="mb-3">
            <select
                name="kelompok"
                id="selectKelompokSaw"
                class="form-select iec-select"
                onchange="this.form.submit()"
                aria-label="Pilih Kelompok Kelas"
            >
                @forelse($kelasOptions as $opt)
                    <option value="{{ $opt['option_key'] }}" {{ $selectedOption && $selectedOption['option_key'] === $opt['option_key'] ? 'selected' : '' }}>
                        {{ $opt['nama_kelompok'] ?? $opt['nama'] }}@if(!empty($opt['is_kelas_historis'])) [Data Historis] @endif &mdash; {{ $opt['jadwal'] }} &mdash; {{ $opt['status_kelompok'] }} ({{ $opt['wl_count'] ?? 0 }} kandidat)
                    </option>
                @empty
                    <option value="">Belum ada kelompok kelas</option>
                @endforelse
            </select>
        </form>

        @if($selectedOption)
            <div class="d-flex flex-wrap align-items-center gap-3" style="font-size: 0.86rem;">
                <span class="text-iec fw-bold">
                    {{ $selectedOption['nama_kelompok'] ?? $selectedOption['nama'] }} &bull; {{ $selectedOption['jadwal'] }}
                </span>
                @if(!empty($selectedOption['jenjang_pendidikan']))
                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $selectedOption['jenjang_pendidikan'] }}</span>
                @elseif(!empty($selectedOption['is_kelas_historis']))
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Data Historis (Jenjang NULL)</span>
                @endif
                <span class="text-iec-muted fw-semibold">
                    Kapasitas: {{ $selectedOption['kapasitas'] }} &bull; Terisi: {{ $selectedOption['jumlah_siswa'] }} &bull; Slot tersedia: {{ $slotTersedia }}
                </span>
                @include('partials.status-badge', [
                    'status' => !empty($selectedOption['is_kelas_historis']) ? 'Data Historis' : $selectedOption['status_penerimaan'],
                    'tone' => $kelasEligible ? 'green' : 'red',
                    'size' => 'sm',
                ])
            </div>

            @if(!$kelasEligible)
                <div class="alert alert-warning border-0 mt-3 mb-0" style="border-radius: 10px; font-size: 0.85rem;">
                    @if(!empty($selectedOption['is_kelas_historis']))
                        Kelompok ini merupakan <strong>Data Historis (jenjang NULL)</strong> sehingga tidak menerima siswa baru atau perhitungan SAW.
                    @elseif($selectedOption['status_kelompok'] === 'Belum memiliki jadwal')
                        Kelompok ini belum memiliki jadwal yang ditetapkan. Tambahkan jadwal pada menu <strong>Data Kelas</strong> sebelum menjalankan pengurutan prioritas.
                    @elseif($terkunciDuaBulan)
                        Kelompok kelas ini sudah berjalan minimal 2 bulan sehingga ditutup untuk penerimaan siswa baru. Pengurutan prioritas dinonaktifkan untuk kelompok ini.
                    @else
                        Kelompok kelas ini berstatus <strong>{{ $selectedOption['status_kelompok'] }}</strong> sehingga tidak menerima siswa baru.
                    @endif
                </div>
            @endif
        @endif
    </div>

    <!-- 2. Hasil Pengurutan SAW & Aksi -->
    <div class="iec-card mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="iec-card-title mb-0">2. Hasil Pengurutan SAW (Terpisah per Jalur, 1 Standar SAW)</div>
                <div class="text-iec-muted" style="font-size: 0.82rem;">
                    Siswa Baru: <strong>{{ $candidatesBaru->count() }} siswa</strong> &bull;
                    Siswa Pernah Kursus: <strong>{{ $candidatesPernah->count() }} siswa</strong> &bull;
                    Bobot: <strong>C1 40%</strong>, <strong>C2 35%</strong>, <strong>C3 25%</strong>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($selectedKelas && $canRunSaw)
                    <form action="{{ route('admin.proses-saw.hitung') }}" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                        <button
                            type="submit"
                            class="btn btn-iec px-4"
                            data-confirm-title="Konfirmasi Hitung Ranking SAW"
                            data-confirm="Sistem akan menghitung peringkat SAW untuk Jalur Siswa Baru dan Jalur Siswa Pernah Kursus secara terpisah menggunakan satu standar normalisasi SAW pada kelompok kelas ini. Lanjutkan?"
                        >
                            Hitung Ranking SAW
                        </button>
                    </form>
                @else
                    <button type="button" class="btn btn-iec px-4" disabled>Hitung Ranking SAW</button>
                @endif

                @if($selectedKelas && $canProceedPlacement)
                    <a href="{{ route('admin.penempatan-siswa', ['kelas_id' => $selectedKelas->id]) }}" class="btn btn-iec-outline px-4">
                        Lanjut Penempatan
                    </a>
                @endif
            </div>
        </div>

        @if($candidates->isEmpty())
            <div class="iec-empty-state">
                <i class="bi bi-bar-chart" aria-hidden="true"></i>
                <p class="mb-0">Belum ada siswa resmi dalam waiting list untuk kelompok ini.</p>
            </div>
        @else
            @php
                $ext = $sawComparison['extrema'] ?? null;
                $winner = $sawComparison['recommended_winner'] ?? null;
            @endphp
            @if($ext && ($ext['C1']['max'] ?? 0) > 0)
                <div class="p-3 rounded-3 mb-3" style="background: #F4FAF6; border: 1px solid #D5EAE0; font-size: 0.82rem; color: #1E3A2B;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <strong>Referensi Normalisasi Bersama Kelompok Kelas:</strong>
                            Max C1 = <strong>{{ number_format((float) $ext['C1']['max'], 2, ',', '.') }}</strong> &bull;
                            Max C2 = <strong>{{ number_format((float) $ext['C2']['max'], 2, ',', '.') }}</strong> &bull;
                            Max C3 = <strong>{{ number_format((float) $ext['C3']['max'], 2, ',', '.') }}</strong>
                            <span class="text-iec-muted">(digunakan sebagai dasar pembanding kedua jalur agar skor SAW adil tanpa menggabungkan daftar Waiting List).</span>
                        </div>
                        @if($winner && $candidatesBaru->isNotEmpty() && $candidatesPernah->isNotEmpty())
                            <span class="badge bg-success-subtle text-success fw-semibold px-2 py-1">
                                Prioritas Slot Berikutnya: {{ $winner['wl']->pendaftaran?->siswa?->nama ?? '-' }} ({{ $winner['jalur_label'] }} &bull; Vi {{ number_format((float) $winner['vi'], 4, ',', '.') }})
                            </span>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Jalur 1: Siswa Baru -->
            <div class="mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="h6 fw-bold mb-0 text-iec">
                        <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Jalur 1 — Waiting List Siswa Baru ({{ $candidatesBaru->count() }} siswa)
                    </h2>
                    <span class="badge bg-success-subtle text-success">Belum Pernah Kursus</span>
                </div>
                <div class="table-responsive iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th style="width: 120px;">Peringkat</th>
                                <th>Nama Siswa</th>
                                <th class="iec-num">Nilai C1</th>
                                <th class="iec-num">Nilai C2</th>
                                <th class="iec-num">Nilai C3</th>
                                <th class="iec-num">Nilai SAW</th>
                                <th style="width: 140px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($candidatesBaru as $c)
                                @php
                                    $cNama = $c->pendaftaran && $c->pendaftaran->siswa ? $c->pendaftaran->siswa->nama : '-';
                                    $cJenjang = $c->pendaftaran?->jenjang_pendidikan;
                                    $cJenjangNorm = \App\Models\Kelas::normalizeJenjangGroup($cJenjang);
                                    $viDisplay = $c->ranking !== null
                                        ? number_format((float) ($c->vi_precise ?? $c->skor_saw), 4, ',', '.')
                                        : 'Belum dihitung';
                                @endphp
                                <tr>
                                    <td class="fw-bold text-iec">{{ $c->ranking !== null ? '#' . $c->ranking : 'Belum dihitung' }}</td>
                                    <td class="fw-semibold">
                                        <div>{{ $cNama }}</div>
                                        @if($cJenjang)
                                            <div class="text-iec-muted" style="font-size: 0.72rem;">Jenjang: {{ $cJenjang }}@if($cJenjangNorm && $cJenjangNorm !== $cJenjang) ({{ $cJenjangNorm }})@endif</div>
                                        @endif
                                    </td>
                                    <td class="iec-num">{{ $c->nilai_c1 }}</td>
                                    <td class="iec-num">{{ $c->nilai_c2 }}</td>
                                    <td class="iec-num">{{ $c->nilai_c3 }}</td>
                                    <td class="iec-num fw-bold text-iec">{{ $viDisplay }}</td>
                                    <td>@include('partials.status-badge', ['status' => $c->status, 'size' => 'sm'])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-iec-muted py-3 small">
                                        Belum ada kandidat Jalur Siswa Baru pada kelompok kelas ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Jalur 2: Siswa Pernah Kursus -->
            <div>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="h6 fw-bold mb-0" style="color: #1E3A5F;">
                        <i class="bi bi-mortarboard me-1" aria-hidden="true"></i>Jalur 2 — Waiting List Siswa Pernah Kursus ({{ $candidatesPernah->count() }} siswa)
                    </h2>
                    <span class="badge bg-primary-subtle text-primary">Keputusan Kategori &amp; Level Owner</span>
                </div>
                <div class="table-responsive iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th style="width: 120px;">Peringkat</th>
                                <th>Nama Siswa</th>
                                <th class="iec-num">Nilai C1</th>
                                <th class="iec-num">Nilai C2</th>
                                <th class="iec-num">Nilai C3</th>
                                <th class="iec-num">Nilai SAW</th>
                                <th style="width: 140px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($candidatesPernah as $c)
                                @php
                                    $cNama = $c->pendaftaran && $c->pendaftaran->siswa ? $c->pendaftaran->siswa->nama : '-';
                                    $cJenjang = $c->pendaftaran?->jenjang_pendidikan;
                                    $cJenjangNorm = \App\Models\Kelas::normalizeJenjangGroup($cJenjang);
                                    $viDisplay = $c->ranking !== null
                                        ? number_format((float) ($c->vi_precise ?? $c->skor_saw), 4, ',', '.')
                                        : 'Belum dihitung';
                                @endphp
                                <tr>
                                    <td class="fw-bold" style="color: #1E3A5F;">{{ $c->ranking !== null ? '#' . $c->ranking : 'Belum dihitung' }}</td>
                                    <td class="fw-semibold">
                                        <div>{{ $cNama }}</div>
                                        @if($cJenjang)
                                            <div class="text-iec-muted" style="font-size: 0.72rem;">Jenjang: {{ $cJenjang }}@if($cJenjangNorm && $cJenjangNorm !== $cJenjang) ({{ $cJenjangNorm }})@endif</div>
                                        @endif
                                    </td>
                                    <td class="iec-num">{{ $c->nilai_c1 }}</td>
                                    <td class="iec-num">{{ $c->nilai_c2 }}</td>
                                    <td class="iec-num">{{ $c->nilai_c3 }}</td>
                                    <td class="iec-num fw-bold" style="color: #1E3A5F;">{{ $viDisplay }}</td>
                                    <td>@include('partials.status-badge', ['status' => $c->status, 'size' => 'sm'])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-iec-muted py-3 small">
                                        Belum ada kandidat Jalur Siswa Pernah Kursus pada kelompok kelas ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
