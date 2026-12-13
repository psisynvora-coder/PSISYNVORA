@extends('layouts.dashboard')

@section('title', 'Informasi Kelas — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    /* Header Hijau IEC Ringkas & Elegan */
    .ik-hero {
        background: linear-gradient(135deg, #097A4A 0%, #07613B 100%);
        color: #FFFFFF;
        border-radius: 16px;
        padding: 20px 24px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        position: relative;
        overflow: hidden;
    }

    .ik-hero::after {
        content: "";
        position: absolute;
        right: -28px;
        top: -28px;
        width: 132px;
        height: 132px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.09);
        pointer-events: none;
    }

    .ik-hero h1 {
        font-size: 1.4rem;
        font-weight: 800;
        margin: 0 0 3px 0;
        letter-spacing: -0.02em;
    }

    .ik-hero p {
        margin: 0;
        font-size: 0.87rem;
        color: rgba(255, 255, 255, 0.9);
    }

    .ik-hero-stat {
        position: relative;
        z-index: 1;
        background: rgba(255, 255, 255, 0.16);
        border-radius: 12px;
        padding: 10px 16px;
        text-align: center;
        min-width: 108px;
    }

    .ik-hero-stat-num {
        font-size: 1.25rem;
        font-weight: 800;
        line-height: 1.1;
    }

    .ik-hero-stat-label {
        font-size: 0.74rem;
        color: rgba(255, 255, 255, 0.9);
        margin-top: 2px;
    }

    /* Kartu Kelas Kamu (Murni Informasi) */
    .ik-my-card {
        background-color: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-left: 4px solid #097A4A;
        border-radius: 14px;
        padding: 18px 22px;
        margin-bottom: 22px;
        box-shadow: 0 2px 8px rgba(19, 42, 31, 0.03);
    }

    .ik-my-card.tone-amber {
        border-left-color: #D97706;
        background-color: #FFFDF8;
    }

    .ik-my-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 6px;
    }

    .ik-my-kicker {
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #085A34;
    }

    .ik-my-card.tone-amber .ik-my-kicker {
        color: #92400E;
    }

    .ik-my-title {
        font-size: 1.12rem;
        font-weight: 800;
        color: #132A1F;
        letter-spacing: -0.015em;
        margin: 0 0 4px 0;
    }

    .ik-my-desc {
        font-size: 0.86rem;
        color: #4D5E55;
        line-height: 1.55;
        margin: 0;
    }

    .ik-my-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px 18px;
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px solid #E8F0EC;
    }

    .ik-my-label {
        font-size: 0.74rem;
        font-weight: 600;
        color: #667085;
        margin-bottom: 2px;
    }

    .ik-my-val {
        font-size: 0.9rem;
        font-weight: 700;
        color: #132A1F;
    }

    /* Section Header & Filter */
    .ik-section-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }

    .ik-section-title {
        font-size: 1.04rem;
        font-weight: 800;
        color: #132A1F;
        margin: 0;
    }

    .ik-section-sub {
        font-size: 0.81rem;
        color: #5C6B63;
        margin: 2px 0 0 0;
    }

    .ik-filter-bar {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .ik-filter-btn {
        border: 1px solid #D5E3DB;
        background-color: #FFFFFF;
        color: #365043;
        border-radius: 999px;
        padding: 5px 13px;
        font-size: 0.79rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .ik-filter-btn:hover {
        border-color: #097A4A;
        color: #097A4A;
    }

    .ik-filter-btn.is-active {
        background-color: #097A4A;
        border-color: #097A4A;
        color: #FFFFFF;
    }

    /* Kartu Kelas Sedang Berjalan */
    .ik-class-card {
        background-color: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-radius: 14px;
        padding: 18px 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
        box-shadow: 0 2px 8px rgba(19, 42, 31, 0.03);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ik-class-card:hover {
        border-color: #A7D7BE;
        box-shadow: 0 6px 16px rgba(9, 122, 74, 0.07);
    }

    .ik-class-card.is-highlight {
        border-color: #097A4A;
        background-color: #FAFFFC;
    }

    .ik-class-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }

    .ik-class-name {
        font-size: 1.02rem;
        font-weight: 800;
        color: #132A1F;
        margin: 0;
        line-height: 1.3;
    }

    .ik-tag-match {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 2px 9px;
        border-radius: 999px;
        background-color: #EBF6F0;
        color: #085A34;
        margin-top: 6px;
    }

    .ik-status-pill {
        display: inline-flex;
        align-items: center;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 4px 11px;
        border-radius: 999px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .ik-status-pill.is-open {
        background-color: #EBF6F0;
        color: #085A34;
    }

    .ik-status-pill.is-full {
        background-color: #FEF3C7;
        color: #92400E;
    }

    .ik-status-pill.is-closed {
        background-color: #F2F4F7;
        color: #475467;
    }

    .ik-class-meta {
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 0.84rem;
        color: #42544B;
    }

    .ik-class-meta-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .ik-class-meta-row i {
        color: #097A4A;
        font-size: 0.9rem;
        flex-shrink: 0;
    }

    .ik-class-foot {
        padding-top: 12px;
        border-top: 1px solid #EEF4F0;
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .ik-class-foot-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 0.79rem;
        color: #5C6B63;
    }

    .ik-bar-track {
        width: 100%;
        height: 6px;
        border-radius: 999px;
        background-color: #EDF3EF;
        overflow: hidden;
    }

    .ik-bar-fill {
        height: 100%;
        border-radius: 999px;
    }

    .ik-bar-fill.is-open {
        background-color: #097A4A;
    }

    .ik-bar-fill.is-full {
        background-color: #D97706;
    }

    .ik-bar-fill.is-closed {
        background-color: #94A3B8;
    }

    .ik-empty-box {
        background-color: #FFFFFF;
        border: 1px dashed #CBDAD1;
        border-radius: 14px;
        padding: 28px 20px;
        text-align: center;
        color: #5C6B63;
        font-size: 0.88rem;
        margin-bottom: 20px;
    }

    /* Catatan Ketentuan Ringkas */
    .ik-note-box {
        background-color: #FFFBEB;
        border: 1px solid #F3E0A3;
        border-radius: 12px;
        padding: 13px 16px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.83rem;
        line-height: 1.55;
        color: #4A3B14;
    }

    .ik-note-box i {
        color: #B45309;
        font-size: 1rem;
        margin-top: 1px;
        flex-shrink: 0;
    }

    @media (max-width: 767.98px) {
        .ik-my-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .ik-hero {
            padding: 18px;
        }
    }
</style>
@endpush

@section('content')
    @php
        $kelasBerjalanList = $kelasBerjalan ?? collect();
        $programFilters = $kelasBerjalanList
            ->pluck('jenis_kelas')
            ->filter()
            ->unique()
            ->values();
        $kelasCount = $kelasBerjalanList->count();
        $colClass = $kelasCount === 1
            ? 'col-12'
            : ($kelasCount === 2 ? 'col-md-6' : 'col-md-6 col-lg-4');
    @endphp

    <!-- 1. Header Hijau IEC Ringkas -->
    <div class="ik-hero">
        <div>
            <h1>Informasi Kelas</h1>
            <p>Status kelasmu dan daftar kelas IEC yang sedang berjalan saat ini.</p>
        </div>
        <div class="ik-hero-stat">
            <div class="ik-hero-stat-num">{{ $kelasCount }}</div>
            <div class="ik-hero-stat-label">Kelas Berjalan</div>
        </div>
    </div>

    <!-- 2. Kartu Kelas Kamu (Murni Informasi) -->
    <div class="ik-my-card {{ ($isPlaced && $penempatanDetail) ? '' : 'tone-amber' }}">
        <div class="ik-my-top">
            <span class="ik-my-kicker">Kelas Kamu</span>
            @if($isPlaced && $penempatanDetail)
                @include('partials.status-badge', ['status' => 'Sudah ditentukan', 'tone' => 'green', 'size' => 'sm'])
            @else
                @include('partials.status-badge', ['status' => 'Belum ditentukan', 'tone' => 'yellow', 'size' => 'sm'])
            @endif
        </div>

        @if($isPlaced && $penempatanDetail)
            <h2 class="ik-my-title">{{ $penempatanDetail['jenis_kelas'] }} {{ $penempatanDetail['level_kelas'] }}</h2>

            <div class="ik-my-grid">
                <div>
                    <div class="ik-my-label">Program</div>
                    <div class="ik-my-val">{{ $penempatanDetail['jenis_kelas'] }}</div>
                </div>
                <div>
                    <div class="ik-my-label">Level</div>
                    <div class="ik-my-val">{{ $penempatanDetail['level_kelas'] }}</div>
                </div>
                <div>
                    <div class="ik-my-label">Hari Belajar</div>
                    <div class="ik-my-val">{{ $penempatanDetail['hari'] }}</div>
                </div>
                <div>
                    <div class="ik-my-label">Jam Belajar</div>
                    <div class="ik-my-val">{{ $penempatanDetail['jam'] }}</div>
                </div>
            </div>
        @else
            <h2 class="ik-my-title">{{ $statusNotice['lead'] ?? 'Menunggu Penentuan Kelas' }}</h2>
            <p class="ik-my-desc">
                {{ $statusNotice['body'] ?? 'Program, level, dan jadwal belajarmu akan dikabarkan lewat WhatsApp dan Notifikasi.' }}
            </p>
        @endif
    </div>

    <!-- 3. Daftar Kelas yang Sedang Berjalan (Dinamis dari Database) -->
    <div class="ik-section-bar">
        <div>
            <h2 class="ik-section-title">Kelas yang Sedang Berjalan</h2>
            <p class="ik-section-sub">
                Menampilkan {{ $kelasCount }} kelas aktif saat ini di IEC.
            </p>
        </div>

        @if($programFilters->count() > 1)
            <div class="ik-filter-bar" role="group" aria-label="Filter program kelas">
                <button type="button" class="ik-filter-btn is-active" data-ik-filter="all">Semua</button>
                @foreach($programFilters as $prog)
                    <button type="button" class="ik-filter-btn" data-ik-filter="{{ mb_strtolower($prog) }}">{{ $prog }}</button>
                @endforeach
            </div>
        @endif
    </div>

    @if($kelasBerjalanList->isEmpty())
        <div class="ik-empty-box">
            <i class="bi bi-calendar-x d-block fs-4 mb-2 text-muted" aria-hidden="true"></i>
            Belum ada kelas yang sedang berjalan saat ini.
        </div>
    @else
        <div class="row g-3 mb-4" id="ikKelasGrid">
            @foreach($kelasBerjalanList as $kelas)
                @php
                    $isHistoris = (bool) ($kelas['is_kelas_historis'] ?? empty($kelas['jenjang_pendidikan']));
                    $jenjangKelas = $kelas['jenjang_pendidikan'] ?? null;
                    $isOpen = !$isHistoris && $kelas['status_penerimaan'] === 'Aktif';
                    $isFull = !$isHistoris && $kelas['status_penerimaan'] === 'Penuh';
                    $toneKey = $isOpen ? 'is-open' : ($isFull ? 'is-full' : 'is-closed');
                    $pillLabel = $isHistoris
                        ? 'Data Historis'
                        : ($isOpen
                            ? 'Tersedia'
                            : ($isFull ? 'Penuh' : 'Pendaftaran Ditutup'));
                    $fillPct = $kelas['kapasitas'] > 0
                        ? min(100, (int) round(($kelas['jumlah_siswa'] / $kelas['kapasitas']) * 100))
                        : 0;
                @endphp
                <div class="{{ $colClass }} ik-class-col" data-ik-program="{{ mb_strtolower($kelas['jenis_kelas']) }}">
                    <div class="ik-class-card {{ ($kelas['is_kelas_siswa'] || $kelas['is_sesuai_level']) ? 'is-highlight' : '' }}">
                        <div>
                            <div class="ik-class-head">
                                <div>
                                    <h3 class="ik-class-name">{{ $kelas['nama_kelompok_lengkap'] ?? $kelas['nama_kelas'] }}</h3>
                                    @if($jenjangKelas)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle me-1" style="font-size: 0.68rem;">{{ $jenjangKelas }}</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle me-1" style="font-size: 0.68rem;">Data Historis (Jenjang NULL)</span>
                                    @endif
                                    @if($kelas['is_kelas_siswa'])
                                        <span class="ik-tag-match">
                                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Kelasmu
                                        </span>
                                    @elseif($kelas['is_sesuai_level'])
                                        <span class="ik-tag-match">
                                            <i class="bi bi-star-fill" aria-hidden="true"></i> Sesuai levelmu
                                        </span>
                                    @endif
                                </div>

                                <span class="ik-status-pill {{ $toneKey }}">
                                    {{ $pillLabel }}
                                </span>
                            </div>

                            <div class="ik-class-meta mt-3">
                                <div class="ik-class-meta-row">
                                    <i class="bi bi-calendar-week" aria-hidden="true"></i>
                                    <span class="fw-semibold text-dark">{{ $kelas['jadwal'] }}</span>
                                </div>
                                @if(!empty($kelas['nama_guru']))
                                    <div class="ik-class-meta-row">
                                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                                        <span>Pengajar: <strong>{{ $kelas['nama_guru'] }}</strong></span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="ik-class-foot">
                            <div class="ik-class-foot-row">
                                <span>
                                    @if($isOpen)
                                        Sisa {{ $kelas['sisa_tempat'] }} kursi dari {{ $kelas['kapasitas'] }} siswa
                                    @elseif($isFull)
                                        Kapasitas penuh ({{ $kelas['jumlah_siswa'] }}/{{ $kelas['kapasitas'] }} siswa)
                                    @else
                                        Terisi {{ $kelas['jumlah_siswa'] }}/{{ $kelas['kapasitas'] }} siswa
                                    @endif
                                </span>
                                <span class="fw-semibold text-success">● Sedang Berjalan</span>
                            </div>
                            <div class="ik-bar-track" aria-hidden="true">
                                <div class="ik-bar-fill {{ $toneKey }}" style="width: {{ $fillPct }}%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- 4. Ketentuan Singkat -->
    <div class="ik-note-box">
        <i class="bi bi-mortarboard-fill" aria-hidden="true"></i>
        <div>
            <strong>Ketentuan Level:</strong> Kenaikan dari Level 1 ke Level 2 memerlukan kelulusan ujian Level 1. Jika belum lulus, siswa mengulang Level 1 terlebih dahulu.
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const buttons = document.querySelectorAll('[data-ik-filter]');
        const cards = document.querySelectorAll('.ik-class-col');
        if (!buttons.length || !cards.length) return;

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-ik-filter');
                buttons.forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');

                cards.forEach(function (col) {
                    const prog = col.getAttribute('data-ik-program');
                    col.style.display = (target === 'all' || prog === target) ? '' : 'none';
                });
            });
        });
    });
</script>
@endpush
