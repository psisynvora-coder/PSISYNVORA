@extends('layouts.dashboard')

@section('title', 'Pengurutan Prioritas — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@push('styles')
<style>
    .saw-page {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .saw-title {
        font-size: 1.32rem;
        font-weight: 800;
        color: #102A1E;
        margin: 0;
        line-height: 1.25;
    }

    .saw-section-head {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }

    .saw-meta-strip {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem 1.1rem;
        margin-top: 0.75rem;
        font-size: 0.82rem;
        color: #466053;
    }

    .saw-track-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.55rem;
    }

    .saw-track-title {
        font-size: 0.88rem;
        font-weight: 700;
        margin: 0;
    }

    .saw-detail-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 32px;
        padding: 0 11px;
        border-radius: 8px;
        border: 1px solid #CBDAD2;
        background: #FFFFFF;
        color: #0F4B2F;
        font-size: 0.79rem;
        font-weight: 600;
        white-space: nowrap;
        cursor: pointer;
    }

    .saw-detail-btn:hover {
        background: #F1F9F4;
        border-color: #0A683B;
        color: #084E2C;
    }

    .saw-hitung-row-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.3rem;
        height: 32px;
        padding: 0 0.7rem;
        border-radius: 8px;
        border: 1px solid #097A4A;
        background: #097A4A;
        color: #FFFFFF;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .saw-hitung-row-btn:hover {
        background: #07633C;
        border-color: #07633C;
        color: #FFFFFF;
    }

    .saw-row-actions {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.4rem;
    }

    @media (max-width: 575.98px) {
        .saw-action-wrap {
            width: 100%;
        }

        .saw-action-wrap > form,
        .saw-action-wrap > form > button,
        .saw-action-wrap > button,
        .saw-action-wrap > a {
            width: 100%;
            text-align: center;
        }
    }
</style>
@endpush

@section('content')
    <div class="saw-page">
        <header>
            <h1 class="saw-title">Pengurutan Prioritas</h1>
        </header>

        @include('partials.flash-alerts')

        <!-- 1. Pilih Kelompok Kelas -->
        <section class="iec-card" aria-label="Pilih Kelompok Kelas">
            <h2 class="iec-card-title mb-2">Pilih Kelompok Kelas</h2>
            <form method="GET" action="{{ route('admin.proses-saw') }}">
                <select
                    name="kelompok"
                    id="selectKelompokSaw"
                    class="form-select iec-select"
                    onchange="this.form.submit()"
                    aria-label="Pilih Kelompok Kelas"
                >
                    @forelse($kelasOptions as $opt)
                        <option value="{{ $opt['option_key'] }}" {{ $selectedOption && $selectedOption['option_key'] === $opt['option_key'] ? 'selected' : '' }}>
                            {{ $opt['nama_kelompok'] ?? $opt['nama'] }} &mdash; {{ $opt['jadwal'] }} ({{ $opt['wl_count'] ?? 0 }} siswa)
                        </option>
                    @empty
                        <option value="">Belum ada kelompok kelas aktif yang memenuhi syarat</option>
                    @endforelse
                </select>
            </form>

            @if($selectedOption)
                <div class="saw-meta-strip">
                    <span class="fw-bold text-iec">{{ $selectedOption['nama_kelompok'] ?? $selectedOption['nama'] }}</span>
                    <span>{{ $selectedOption['jadwal'] }}</span>
                    <span>Kapasitas: <strong>{{ $selectedOption['jumlah_siswa'] }}/{{ $selectedOption['kapasitas'] }}</strong> (Sisa {{ $slotTersedia }})</span>
                    <span>Waiting List Resmi: <strong>{{ $candidates->count() }} siswa</strong></span>
                </div>
            @elseif($kelasOptions->isEmpty())
                <div class="text-iec-muted mt-2" style="font-size: 0.81rem;">
                    Saat ini belum ada kelompok kelas aktif yang dibuka oleh Owner dan siap diproses SAW.
                </div>
            @endif
        </section>

        <!-- 2. Hasil Ranking SAW -->
        <section class="iec-card" aria-label="Hasil Ranking SAW">
            <div class="saw-section-head">
                <h2 class="iec-card-title mb-0">Hasil Ranking SAW</h2>

                <div class="d-flex flex-wrap align-items-center gap-2 saw-action-wrap">
                    @if($selectedKelas && $canRunSaw)
                        <form action="{{ route('admin.proses-saw.hitung') }}" method="POST" class="m-0">
                            @csrf
                            <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                            <button
                                type="submit"
                                class="btn btn-sm btn-iec px-3"
                                data-confirm-title="Konfirmasi Hitung Ranking SAW"
                                data-confirm="Hitung peringkat SAW untuk seluruh siswa Waiting List pada kelompok kelas ini?"
                            >
                                Hitung Ranking SAW
                            </button>
                        </form>
                    @else
                        <button type="button" class="btn btn-sm btn-iec px-3" disabled>Hitung Ranking SAW</button>
                    @endif

                    @if($selectedKelas && $canProceedPlacement)
                        <a href="{{ route('admin.penempatan-siswa', ['kelas_id' => $selectedKelas->id]) }}" class="btn btn-sm btn-iec-outline px-3">
                            Lanjut Penempatan
                        </a>
                    @endif
                </div>
            </div>

            @if($candidates->isEmpty())
                <div class="iec-empty-state py-4">
                    <i class="bi bi-bar-chart" aria-hidden="true"></i>
                    <p class="mb-0">Belum ada siswa dalam Waiting List untuk kelompok ini.</p>
                </div>
            @else
                @php
                    $kelompokJadwalLabel = $selectedOption
                        ? (($selectedOption['nama_kelompok'] ?? $selectedOption['nama']) . ' · ' . $selectedOption['jadwal'])
                        : '-';
                @endphp

                <!-- Jalur 1: Waiting List Siswa Baru -->
                <div class="mb-4">
                    <div class="saw-track-head">
                        <h3 class="saw-track-title text-iec">
                            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Jalur 1 — Waiting List Siswa Baru ({{ $candidatesBaru->count() }} siswa)
                        </h3>
                    </div>
                    <div class="table-responsive iec-table-wrap">
                        <table class="iec-table">
                            <thead>
                                <tr>
                                    <th style="width: 95px;">Peringkat</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelompok dan Jadwal</th>
                                    <th class="iec-num">Nilai SAW</th>
                                    <th style="width: 120px;">Status</th>
                                    <th class="text-end" style="width: 185px;">Aksi</th>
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
                                        $detailRows = [
                                            ['label' => 'Nama Siswa', 'value' => $cNama],
                                            ['label' => 'Jalur', 'value' => 'Siswa Baru'],
                                            ['label' => 'Jenjang Pendidikan', 'value' => $cJenjang ? ($cJenjangNorm && $cJenjangNorm !== $cJenjang ? "{$cJenjang} ({$cJenjangNorm})" : $cJenjang) : '-'],
                                            ['label' => 'Kelompok dan Jadwal', 'value' => $kelompokJadwalLabel],
                                            ['label' => 'Peringkat SAW', 'value' => $c->ranking !== null ? '#' . $c->ranking : 'Belum dihitung'],
                                            ['label' => 'Nilai SAW', 'value' => $viDisplay],
                                            ['label' => 'Nilai C1', 'value' => $c->nilai_c1],
                                            ['label' => 'Nilai C2', 'value' => $c->nilai_c2],
                                            ['label' => 'Nilai C3', 'value' => $c->nilai_c3],
                                            ['label' => 'Status', 'value' => $c->status],
                                        ];
                                    @endphp
                                    <tr>
                                        <td class="fw-bold text-iec text-nowrap">{{ $c->ranking !== null ? '#' . $c->ranking : 'Belum dihitung' }}</td>
                                        <td class="fw-semibold">
                                            <div>{{ $cNama }}</div>
                                            @if($cJenjang)
                                                <div class="text-iec-muted" style="font-size: 0.72rem;">{{ $cJenjang }}@if($cJenjangNorm && $cJenjangNorm !== $cJenjang) ({{ $cJenjangNorm }})@endif</div>
                                            @endif
                                        </td>
                                        <td>{{ $kelompokJadwalLabel }}</td>
                                        <td class="iec-num fw-bold text-iec text-nowrap">{{ $viDisplay }}</td>
                                        <td>@include('partials.status-badge', ['status' => $c->status, 'size' => 'sm'])</td>
                                        <td class="text-end text-nowrap">
                                            <div class="saw-row-actions">
                                                @if($selectedKelas && $canRunSaw)
                                                    <form method="POST" action="{{ route('admin.proses-saw.hitung') }}" class="m-0">
                                                        @csrf
                                                        <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                                                        <button type="submit" class="saw-hitung-row-btn" title="Hitung ulang ranking SAW untuk kelompok ini">
                                                            <i class="bi bi-calculator" aria-hidden="true"></i>
                                                            <span>Hitung</span>
                                                        </button>
                                                    </form>
                                                @endif
                                                <button
                                                    type="button"
                                                    class="saw-detail-btn js-iec-detail"
                                                    data-detail-title="Detail Ranking SAW — {{ $cNama }}"
                                                    data-detail-rows='@json($detailRows)'
                                                >
                                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                                    <span>Detail</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-iec-muted py-3 small">
                                            Belum ada siswa dalam Waiting List untuk jalur ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Jalur 2: Waiting List Siswa Pernah Kursus -->
                <div>
                    <div class="saw-track-head">
                        <h3 class="saw-track-title" style="color: #1E3A5F;">
                            <i class="bi bi-mortarboard me-1" aria-hidden="true"></i>Jalur 2 — Waiting List Siswa Pernah Kursus ({{ $candidatesPernah->count() }} siswa)
                        </h3>
                    </div>
                    <div class="table-responsive iec-table-wrap">
                        <table class="iec-table">
                            <thead>
                                <tr>
                                    <th style="width: 95px;">Peringkat</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelompok dan Jadwal</th>
                                    <th class="iec-num">Nilai SAW</th>
                                    <th style="width: 120px;">Status</th>
                                    <th class="text-end" style="width: 185px;">Aksi</th>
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
                                        $detailRows = [
                                            ['label' => 'Nama Siswa', 'value' => $cNama],
                                            ['label' => 'Jalur', 'value' => 'Pernah Kursus'],
                                            ['label' => 'Jenjang Pendidikan', 'value' => $cJenjang ? ($cJenjangNorm && $cJenjangNorm !== $cJenjang ? "{$cJenjang} ({$cJenjangNorm})" : $cJenjang) : '-'],
                                            ['label' => 'Kelompok dan Jadwal', 'value' => $kelompokJadwalLabel],
                                            ['label' => 'Peringkat SAW', 'value' => $c->ranking !== null ? '#' . $c->ranking : 'Belum dihitung'],
                                            ['label' => 'Nilai SAW', 'value' => $viDisplay],
                                            ['label' => 'Nilai C1', 'value' => $c->nilai_c1],
                                            ['label' => 'Nilai C2', 'value' => $c->nilai_c2],
                                            ['label' => 'Nilai C3', 'value' => $c->nilai_c3],
                                            ['label' => 'Status', 'value' => $c->status],
                                        ];
                                    @endphp
                                    <tr>
                                        <td class="fw-bold text-nowrap" style="color: #1E3A5F;">{{ $c->ranking !== null ? '#' . $c->ranking : 'Belum dihitung' }}</td>
                                        <td class="fw-semibold">
                                            <div>{{ $cNama }}</div>
                                            @if($cJenjang)
                                                <div class="text-iec-muted" style="font-size: 0.72rem;">{{ $cJenjang }}@if($cJenjangNorm && $cJenjangNorm !== $cJenjang) ({{ $cJenjangNorm }})@endif</div>
                                            @endif
                                        </td>
                                        <td>{{ $kelompokJadwalLabel }}</td>
                                        <td class="iec-num fw-bold text-nowrap" style="color: #1E3A5F;">{{ $viDisplay }}</td>
                                        <td>@include('partials.status-badge', ['status' => $c->status, 'size' => 'sm'])</td>
                                        <td class="text-end text-nowrap">
                                            <div class="saw-row-actions">
                                                @if($selectedKelas && $canRunSaw)
                                                    <form method="POST" action="{{ route('admin.proses-saw.hitung') }}" class="m-0">
                                                        @csrf
                                                        <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                                                        <button type="submit" class="saw-hitung-row-btn" title="Hitung ulang ranking SAW untuk kelompok ini">
                                                            <i class="bi bi-calculator" aria-hidden="true"></i>
                                                            <span>Hitung</span>
                                                        </button>
                                                    </form>
                                                @endif
                                                <button
                                                    type="button"
                                                    class="saw-detail-btn js-iec-detail"
                                                    data-detail-title="Detail Ranking SAW — {{ $cNama }}"
                                                    data-detail-rows='@json($detailRows)'
                                                >
                                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                                    <span>Detail</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-iec-muted py-3 small">
                                            Belum ada siswa dalam Waiting List untuk jalur ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection
