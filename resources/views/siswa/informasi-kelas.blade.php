@extends('layouts.dashboard')

@section('title', 'Informasi Kelas — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    .ik-page-head {
        margin-bottom: 18px;
    }

    .ik-page-head h1 {
        font-size: 1.45rem;
        font-weight: 800;
        color: #132A1F;
        letter-spacing: -0.02em;
        margin: 0 0 4px 0;
    }

    .ik-page-head p {
        margin: 0;
        font-size: 0.88rem;
        color: #5C6B63;
    }

    /* Kartu Kelas Kamu */
    .ik-my-card {
        background-color: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-left: 4px solid #097A4A;
        border-radius: 14px;
        padding: 20px 24px;
        margin-bottom: 24px;
    }

    .ik-my-card.tone-amber {
        border-left-color: #D97706;
        background-color: #FFFDF7;
    }

    .ik-my-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }

    .ik-my-kicker {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #085A34;
    }

    .ik-my-card.tone-amber .ik-my-kicker {
        color: #92400E;
    }

    .ik-my-title {
        font-size: 1.2rem;
        font-weight: 800;
        color: #132A1F;
        letter-spacing: -0.015em;
        margin: 0 0 6px 0;
    }

    .ik-my-desc {
        font-size: 0.88rem;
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
        font-size: 0.75rem;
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
        font-size: 1.05rem;
        font-weight: 800;
        color: #132A1F;
        margin: 0;
    }

    .ik-section-sub {
        font-size: 0.82rem;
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
        font-size: 0.8rem;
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
        gap: 12px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ik-class-card.is-highlight {
        border-color: #86C9A8;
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

    .ik-class-tags {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        margin-top: 5px;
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
    }

    .ik-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.76rem;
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
        font-size: 0.85rem;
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
        padding-top: 10px;
        border-top: 1px solid #EEF4F0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 0.8rem;
        color: #5C6B63;
    }

    .ik-empty-box {
        background-color: #FFFFFF;
        border: 1px dashed #CBDAD1;
        border-radius: 14px;
        padding: 28px 20px;
        text-align: center;
        color: #5C6B63;
        font-size: 0.9rem;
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
        gap: 11px;
        font-size: 0.84rem;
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

        .ik-my-card {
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
    @endphp

    <!-- 1. Header Ringkas -->
    <div class="ik-page-head">
        <h1>Informasi Kelas</h1>
        <p>Status kelasmu dan daftar kelas IEC yang sedang berjalan saat ini.</p>
    </div>

    <!-- 2. Status Kelas Kamu -->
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
            <p class="ik-my-desc">Kamu sudah ditempatkan di kelas berikut. Periksa jadwal belajarmu di bawah ini.</p>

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
                {{ $statusNotice['body'] ?? 'Program, level, dan jadwal belajarmu akan dikabarkan melalui WhatsApp dan Notifikasi setelah ditentukan oleh Owner IEC.' }}
            </p>
        @endif
    </div>

    <!-- 3. Daftar Kelas yang Sedang Berjalan (Dinamis dari Database) -->
    <div class="ik-section-bar">
        <div>
            <h2 class="ik-section-title">Kelas yang Sedang Berjalan</h2>
            <p class="ik-section-sub">
                Menampilkan {{ $kelasBerjalanList->count() }} kelas aktif saat ini di IEC.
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
            Belum ada kelas yang sedang berjalan saat ini. Jadwal kelas baru akan muncul setelah dibuka oleh Owner IEC.
        </div>
    @else
        <div class="row g-3 mb-4" id="ikKelasGrid">
            @foreach($kelasBerjalanList as $kelas)
                @php
                    $isOpen = $kelas['status_penerimaan'] === 'Aktif';
                    $isFull = $kelas['status_penerimaan'] === 'Penuh';
                    $pillClass = $isOpen ? 'is-open' : ($isFull ? 'is-full' : 'is-closed');
                    $pillLabel = $isOpen
                        ? 'Tersedia'
                        : ($isFull ? 'Penuh' : 'Pendaftaran Ditutup');
                @endphp
                <div class="col-md-6 ik-class-col" data-ik-program="{{ mb_strtolower($kelas['jenis_kelas']) }}">
                    <div class="ik-class-card {{ ($kelas['is_kelas_siswa'] || $kelas['is_sesuai_level']) ? 'is-highlight' : '' }}">
                        <div>
                            <div class="ik-class-head">
                                <div>
                                    <h3 class="ik-class-name">{{ $kelas['nama_kelas'] }}</h3>
                                    @if($kelas['is_kelas_siswa'] || $kelas['is_sesuai_level'])
                                        <div class="ik-class-tags">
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
                                    @endif
                                </div>

                                <span class="ik-status-pill {{ $pillClass }}">
                                    {{ $pillLabel }}
                                </span>
                            </div>

                            <div class="ik-class-meta mt-3">
                                <div class="ik-class-meta-row">
                                    <i class="bi bi-calendar-week" aria-hidden="true"></i>
                                    <span>{{ $kelas['jadwal'] }}</span>
                                </div>
                                @if(!empty($kelas['nama_guru']))
                                    <div class="ik-class-meta-row">
                                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                                        <span>Pengajar: {{ $kelas['nama_guru'] }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="ik-class-foot">
                            <span>
                                @if($isOpen)
                                    Sisa {{ $kelas['sisa_tempat'] }} kursi dari {{ $kelas['kapasitas'] }} siswa
                                @elseif($isFull)
                                    Kapasitas penuh ({{ $kelas['jumlah_siswa'] }}/{{ $kelas['kapasitas'] }} siswa)
                                @else
                                    Kelas sudah berjalan ({{ $kelas['jumlah_siswa'] }}/{{ $kelas['kapasitas'] }} siswa)
                                @endif
                            </span>
                            <span class="fw-semibold text-success">Sedang Berjalan</span>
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
