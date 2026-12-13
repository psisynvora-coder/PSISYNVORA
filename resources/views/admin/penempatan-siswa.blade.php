@extends('layouts.dashboard')

@section('title', 'Penempatan Siswa — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Penempatan Siswa</h1>
        <p>Tinjau kapasitas kelompok dan tempatkan siswa resmi waiting list sesuai urutan peringkat SAW.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- Filter Kelompok (Seluruh 8 Kategori) -->
    <form method="GET" action="{{ route('admin.penempatan-siswa') }}" class="row g-3 mb-3">
        <div class="col-md-9">
            <select name="kelompok" class="form-select iec-select" onchange="this.form.submit()">
                @forelse($kelasOptions as $opt)
                    <option value="{{ $opt['option_key'] }}" {{ $selectedOption && $selectedOption['option_key'] === $opt['option_key'] ? 'selected' : '' }}>
                        {{ $opt['nama_kelompok'] ?? $opt['nama'] }}@if(!empty($opt['is_kelas_historis'])) [Data Historis] @endif &mdash; {{ $opt['jadwal'] }} &mdash; {{ $opt['status_kelompok'] }}
                    </option>
                @empty
                    <option value="">Belum ada kelompok kelas</option>
                @endforelse
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-iec-outline w-100">Tampilkan</button>
        </div>
    </form>

    <!-- 3 Capacity Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Kapasitas Maksimal (Gabungan)</div>
                <div class="iec-stat-value">{{ $kapasitas }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Sudah Terisi</div>
                <div class="iec-stat-value">{{ $terisi }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="iec-stat-card">
                <div class="iec-stat-label-normal">Slot Tersedia</div>
                <div class="iec-stat-value {{ $slotTersedia > 0 ? '' : 'text-iec-danger' }}">{{ $slotTersedia }}</div>
            </div>
        </div>
    </div>

    @if(!empty($selectedOption['is_kelas_historis']))
        <div class="alert alert-secondary border-0 mb-3" style="border-radius: 10px; font-size: 0.86rem;">
            Kelompok kelas ini merupakan <strong>Data Historis (jenjang NULL)</strong> sehingga tidak menerima penempatan siswa baru.
        </div>
    @endif

    @if($terkunciDuaBulan)
        <div class="alert alert-warning border-0 mb-3" style="border-radius: 10px; font-size: 0.86rem;">
            Kelompok kelas ini sudah berjalan minimal 2 bulan sehingga tidak dapat menerima siswa baru meskipun kuota belum penuh.
        </div>
    @endif

    @if(!empty($fairPriority) && $slotTersedia > 0)
        @php
            $topBaru = $sawComparison['top_siswa_baru'] ?? null;
            $topPernah = $sawComparison['top_pernah_kursus'] ?? null;
        @endphp
        <div class="p-3 rounded-3 mb-3" style="background: #F4FAF6; border: 1px solid #C8E6D5; font-size: 0.84rem; color: #163A28;">
            <div class="fw-bold mb-1">
                <i class="bi bi-award me-1 text-iec" aria-hidden="true"></i>Prioritas Alokasi Slot Berikutnya (Standar SAW Bersama)
            </div>
            <div class="d-flex flex-wrap gap-3 align-items-center">
                @if($topBaru)
                    <span>#1 Siswa Baru: <strong>{{ $topBaru['wl']->pendaftaran?->siswa?->nama ?? '-' }}</strong> (Vi {{ number_format((float) $topBaru['vi'], 4, ',', '.') }})</span>
                @endif
                @if($topPernah)
                    <span>#1 Pernah Kursus: <strong>{{ $topPernah['wl']->pendaftaran?->siswa?->nama ?? '-' }}</strong> (Vi {{ number_format((float) $topPernah['vi'], 4, ',', '.') }})</span>
                @endif
                <span class="badge bg-success-subtle text-success fw-semibold px-2 py-1">
                    Prioritas Tertinggi: {{ $fairPriority['wl']->pendaftaran?->siswa?->nama ?? '-' }} ({{ $fairPriority['jalur_label'] }})
                </span>
            </div>
        </div>
    @endif

    @if($candidates->isEmpty())
        <div class="iec-card mb-4">
            <div class="iec-card-title">Kandidat Resmi Waiting List (Urutan Peringkat SAW)</div>
            <div class="iec-empty-state">
                <i class="bi bi-mortarboard" aria-hidden="true"></i>
                <p>Belum ada kandidat resmi waiting list pada kelompok ini.</p>
                <a href="{{ route('admin.proses-saw') }}" class="btn btn-sm btn-iec-outline">Buka Pengurutan Prioritas</a>
            </div>
        </div>
    @else
        <!-- Jalur 1: Siswa Baru -->
        <div class="iec-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="iec-card-title mb-0">Jalur 1 — Waiting List Siswa Baru ({{ $candidatesBaru->count() }} siswa)</div>
                <span class="badge bg-success-subtle text-success">Belum Pernah Kursus</span>
            </div>
            <div class="table-responsive iec-table-wrap">
                <table class="iec-table">
                    <thead>
                        <tr>
                            <th>Peringkat Jalur</th>
                            <th>Nama Calon Siswa</th>
                            <th>Nilai SAW</th>
                            <th>Status</th>
                            <th>Aksi Penempatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($candidatesBaru as $c)
                            @php
                                $cJenjang = $c->pendaftaran?->jenjang_pendidikan;
                                $cJenjangNorm = \App\Models\Kelas::normalizeJenjangGroup($cJenjang);
                            @endphp
                            <tr>
                                <td class="fw-bold text-iec">{{ $c->ranking !== null ? '#' . $c->ranking : 'Belum dihitung' }}</td>
                                <td class="fw-semibold">
                                    <div>{{ $c->pendaftaran && $c->pendaftaran->siswa ? $c->pendaftaran->siswa->nama : '-' }}</div>
                                    @if($cJenjang)
                                        <div class="text-iec-muted" style="font-size: 0.72rem;">Jenjang: {{ $cJenjang }}@if($cJenjangNorm && $cJenjangNorm !== $cJenjang) ({{ $cJenjangNorm }})@endif</div>
                                    @endif
                                </td>
                                <td>{{ $c->ranking !== null ? number_format((float) ($c->vi_precise ?? $c->skor_saw), 4, ',', '.') : '—' }}</td>
                                <td>@include('partials.status-badge', ['status' => $c->status, 'size' => 'sm'])</td>
                                <td>
                                    @if($slotTersedia > 0 && $c->ranking !== null && (int) $c->id === (int) $topCandidateId)
                                        <form action="{{ route('admin.penempatan-siswa.proses', $c->id) }}" method="POST">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-iec"
                                                style="font-size: 0.78rem; padding: 0.32rem 0.8rem;"
                                                data-confirm-title="Konfirmasi Penempatan Siswa"
                                                data-confirm="Siswa ini akan ditempatkan ke Kelompok Kelas terpilih, mengurangi 1 slot kuota gabungan kelas (maks. 13), dan diminta melakukan konfirmasi keikutsertaan. Lanjutkan?"
                                            >
                                                Tempatkan Siswa
                                            </button>
                                        </form>
                                    @elseif($c->ranking === null)
                                        <span class="text-iec-muted" style="font-size: 0.78rem;">Hitung SAW dahulu</span>
                                    @elseif($slotTersedia === 0)
                                        <span class="text-iec-danger" style="font-size: 0.78rem;">Slot tidak tersedia</span>
                                    @else
                                        <span class="text-iec-muted" style="font-size: 0.78rem;">Menunggu urutan SAW</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-iec-muted py-3 small">
                                    Belum ada kandidat Jalur Siswa Baru pada kelompok ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Jalur 2: Siswa Pernah Kursus -->
        <div class="iec-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="iec-card-title mb-0">Jalur 2 — Waiting List Siswa Pernah Kursus ({{ $candidatesPernah->count() }} siswa)</div>
                <span class="badge bg-primary-subtle text-primary">Keputusan Kategori &amp; Level Owner</span>
            </div>
            <div class="table-responsive iec-table-wrap">
                <table class="iec-table">
                    <thead>
                        <tr>
                            <th>Peringkat Jalur</th>
                            <th>Nama Calon Siswa</th>
                            <th>Nilai SAW</th>
                            <th>Status</th>
                            <th>Aksi Penempatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($candidatesPernah as $c)
                            @php
                                $cJenjang = $c->pendaftaran?->jenjang_pendidikan;
                                $cJenjangNorm = \App\Models\Kelas::normalizeJenjangGroup($cJenjang);
                            @endphp
                            <tr>
                                <td class="fw-bold" style="color: #1E3A5F;">{{ $c->ranking !== null ? '#' . $c->ranking : 'Belum dihitung' }}</td>
                                <td class="fw-semibold">
                                    <div>{{ $c->pendaftaran && $c->pendaftaran->siswa ? $c->pendaftaran->siswa->nama : '-' }}</div>
                                    @if($cJenjang)
                                        <div class="text-iec-muted" style="font-size: 0.72rem;">Jenjang: {{ $cJenjang }}@if($cJenjangNorm && $cJenjangNorm !== $cJenjang) ({{ $cJenjangNorm }})@endif</div>
                                    @endif
                                </td>
                                <td>{{ $c->ranking !== null ? number_format((float) ($c->vi_precise ?? $c->skor_saw), 4, ',', '.') : '—' }}</td>
                                <td>@include('partials.status-badge', ['status' => $c->status, 'size' => 'sm'])</td>
                                <td>
                                    @if($slotTersedia > 0 && $c->ranking !== null && (int) $c->id === (int) $topCandidateId)
                                        <form action="{{ route('admin.penempatan-siswa.proses', $c->id) }}" method="POST">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-iec"
                                                style="font-size: 0.78rem; padding: 0.32rem 0.8rem;"
                                                data-confirm-title="Konfirmasi Penempatan Siswa"
                                                data-confirm="Siswa ini akan ditempatkan ke Kelompok Kelas terpilih, mengurangi 1 slot kuota gabungan kelas (maks. 13), dan diminta melakukan konfirmasi keikutsertaan. Lanjutkan?"
                                            >
                                                Tempatkan Siswa
                                            </button>
                                        </form>
                                    @elseif($c->ranking === null)
                                        <span class="text-iec-muted" style="font-size: 0.78rem;">Hitung SAW dahulu</span>
                                    @elseif($slotTersedia === 0)
                                        <span class="text-iec-danger" style="font-size: 0.78rem;">Slot tidak tersedia</span>
                                    @else
                                        <span class="text-iec-muted" style="font-size: 0.78rem;">Menunggu urutan SAW</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-iec-muted py-3 small">
                                    Belum ada kandidat Jalur Siswa Pernah Kursus pada kelompok ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="d-flex flex-wrap gap-3">
        <a href="{{ route('admin.proses-saw', $selectedKelas ? ['kelas_id' => $selectedKelas->id] : []) }}" class="btn btn-iec px-4">Buka Pengurutan Prioritas</a>
        <a href="{{ route('admin.data-kelas') }}" class="btn btn-iec-outline px-4">Lihat Data Kelas</a>
    </div>
@endsection
