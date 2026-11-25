@extends('layouts.dashboard')

@section('title', 'Status Waiting List — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@push('styles')
<style>
    /* Banner */
    .swl-banner {
        background: linear-gradient(135deg, #097A4A 0%, #07613B 100%);
        color: #FFFFFF;
        border-radius: 14px;
        padding: 24px 28px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .swl-banner h1 {
        font-size: 1.65rem;
        font-weight: 800;
        margin: 0 0 5px 0;
        letter-spacing: -0.02em;
    }

    .swl-banner p {
        margin: 0;
        font-size: 0.9rem;
        color: rgba(255, 255, 255, 0.9);
    }

    .swl-banner-icon {
        font-size: 2.75rem;
        color: rgba(255, 255, 255, 0.24);
        line-height: 1;
        flex-shrink: 0;
    }

    /* Status Summary Card (2 columns with vertical divider) */
    .swl-summary-card {
        background-color: #EBF6F0;
        border: 1px solid #D5EAE0;
        border-radius: 14px;
        padding: 22px 26px;
        margin-bottom: 18px;
        display: grid;
        grid-template-columns: 1.25fr auto 1fr;
        align-items: center;
        gap: 24px;
    }

    .swl-summary-divider {
        width: 1px;
        height: 76px;
        background-color: #CBE3D5;
    }

    .swl-summary-label {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #085A34;
        margin-bottom: 5px;
    }

    .swl-summary-status {
        font-size: 1.6rem;
        font-weight: 800;
        color: #085A34;
        line-height: 1.18;
        margin-bottom: 6px;
        letter-spacing: -0.02em;
    }

    .swl-summary-desc {
        font-size: 0.87rem;
        color: #395044;
        line-height: 1.5;
        margin: 0;
    }

    .swl-queue-wrap {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .swl-queue-icon {
        font-size: 2.15rem;
        color: #097A4A;
        line-height: 1;
        flex-shrink: 0;
    }

    .swl-queue-value {
        font-size: 1.55rem;
        font-weight: 800;
        color: #132A1F;
        line-height: 1.2;
        margin-bottom: 3px;
    }

    .swl-queue-sub {
        font-size: 0.82rem;
        color: #4D6257;
        margin: 0;
    }

    /* Data Pendaftaran List */
    .swl-data-list {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .swl-data-row {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .swl-data-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #EDF7F1;
        color: #097A4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .swl-data-label {
        font-size: 0.78rem;
        color: #667085;
        margin-bottom: 2px;
    }

    .swl-data-val {
        font-size: 0.94rem;
        font-weight: 700;
        color: #132A1F;
    }

    /* Vertical Timeline Stepper */
    .swl-timeline {
        display: flex;
        flex-direction: column;
        gap: 6px;
        position: relative;
    }

    .swl-step {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 10px 12px;
        border-radius: 10px;
        position: relative;
    }

    .swl-step.is-current {
        background-color: #EDF7F1;
    }

    .swl-step-marker-col {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        flex-shrink: 0;
        width: 24px;
    }

    .swl-step-dot {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        z-index: 2;
    }

    .swl-step-dot.done {
        background-color: #097A4A;
        color: #FFFFFF;
    }

    .swl-step-dot.current {
        background-color: #FFFFFF;
        border: 5px solid #097A4A;
    }

    .swl-step-dot.pending {
        background-color: #FFFFFF;
        border: 2px solid #CBD5E1;
    }

    .swl-step-line {
        position: absolute;
        top: 22px;
        bottom: -24px;
        width: 2px;
        background-color: #DCE5E0;
        z-index: 1;
    }

    .swl-step-line.done {
        background-color: #097A4A;
    }

    .swl-step-title {
        font-size: 0.91rem;
        font-weight: 700;
        color: #132A1F;
        margin-bottom: 2px;
    }

    .swl-step-desc {
        font-size: 0.81rem;
        color: #5C6B63;
        line-height: 1.45;
        margin: 0;
    }

    /* Catatan Box */
    .swl-note-box {
        background-color: #FFF8E1;
        border: 1px solid #F3DFA2;
        border-radius: 12px;
        padding: 14px 18px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 0.86rem;
        color: #463814;
    }

    .swl-note-box i {
        color: #B47B09;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    /* Action Buttons */
    .swl-btn-primary {
        background-color: #097A4A;
        color: #FFFFFF;
        border: 1px solid #097A4A;
        border-radius: 10px;
        padding: 0.68rem 1.35rem;
        font-size: 0.9rem;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background-color 0.15s ease;
    }

    .swl-btn-primary:hover {
        background-color: #075F39;
        border-color: #075F39;
        color: #FFFFFF;
    }

    .swl-btn-secondary {
        background-color: #FFFFFF;
        color: #085A34;
        border: 1px solid #BBD8C8;
        border-radius: 10px;
        padding: 0.68rem 1.35rem;
        font-size: 0.9rem;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .swl-btn-secondary:hover {
        background-color: #EBF6F0;
        border-color: #097A4A;
        color: #085A34;
    }

    @media (max-width: 991.98px) {
        .swl-summary-card {
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .swl-summary-divider {
            width: 100%;
            height: 1px;
        }
    }

    @media (max-width: 575.98px) {
        .swl-banner {
            padding: 20px;
        }

        .swl-summary-card {
            padding: 18px;
        }

        .swl-summary-status {
            font-size: 1.35rem;
        }

        .swl-queue-value {
            font-size: 1.3rem;
        }
    }
</style>
@endpush

@section('content')
    <!-- 1. Banner Halaman -->
    <div class="swl-banner">
        <div>
            <h1>Status Waiting List</h1>
            <p>Pantau perkembangan pendaftaran Anda hingga konfirmasi keikutsertaan.</p>
        </div>
        <i class="bi bi-people-fill swl-banner-icon d-none d-sm-block" aria-hidden="true"></i>
    </div>

    <!-- 2. Kartu Status Saat Ini & Posisi Antrean -->
    <div class="swl-summary-card">
        <div>
            <div class="swl-summary-label">STATUS SAAT INI</div>
            <div class="swl-summary-status">{{ $statusSaatIni }}</div>
            <div class="mb-2">
                @include('partials.status-badge', ['status' => $statusSaatIni, 'size' => 'sm'])
            </div>
            <p class="swl-summary-desc">{{ $statusDeskripsi }}</p>
        </div>

        <div class="swl-summary-divider" aria-hidden="true"></div>

        <div class="swl-queue-wrap">
            <i class="bi bi-people swl-queue-icon" aria-hidden="true"></i>
            <div>
                <div class="swl-summary-label">POSISI ANTREAN</div>
                <div class="swl-queue-value">{{ $posisiAntrean }}</div>
                <p class="swl-queue-sub">{{ $posisiKeterangan }}</p>
            </div>
        </div>
    </div>

    <!-- 3. Data Pendaftaran & Tahapan Pendaftaran -->
    <div class="row g-3 mb-3">
        <!-- Kiri: Data Pendaftaran -->
        <div class="col-lg-6">
            <div class="iec-card h-100">
                <div class="iec-card-title mb-3">Data Pendaftaran</div>
                <div class="swl-data-list">
                    <div class="swl-data-row">
                        <span class="swl-data-icon" aria-hidden="true"><i class="bi bi-person"></i></span>
                        <div>
                            <div class="swl-data-label">Nama calon siswa</div>
                            <div class="swl-data-val">{{ $namaSiswa }}</div>
                        </div>
                    </div>

                    <div class="swl-data-row">
                        <span class="swl-data-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></span>
                        <div>
                            <div class="swl-data-label">Jenis kelas</div>
                            <div class="swl-data-val">{{ $jenisKelas }}</div>
                        </div>
                    </div>

                    <div class="swl-data-row">
                        <span class="swl-data-icon" aria-hidden="true"><i class="bi bi-layers"></i></span>
                        <div>
                            <div class="swl-data-label">Level</div>
                            <div class="swl-data-val">{{ $levelKelas }}</div>
                        </div>
                    </div>

                    <div class="swl-data-row">
                        <span class="swl-data-icon" aria-hidden="true"><i class="bi bi-calendar3"></i></span>
                        <div>
                            <div class="swl-data-label">Jadwal pembelajaran</div>
                            <div class="swl-data-val">{{ $jadwalPembelajaran }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kanan: Tahapan Pendaftaran -->
        <div class="col-lg-6">
            <div class="iec-card h-100">
                <div class="iec-card-title mb-3">Tahapan Pendaftaran</div>
                <div class="swl-timeline">
                    @foreach($tahapan as $idx => $step)
                        <div class="swl-step {{ $step['state'] === 'current' ? 'is-current' : '' }}">
                            <div class="swl-step-marker-col">
                                <span class="swl-step-dot {{ $step['state'] }}">
                                    @if($step['state'] === 'done')
                                        <i class="bi bi-check-lg"></i>
                                    @endif
                                </span>
                                @if($idx < count($tahapan) - 1)
                                    <span class="swl-step-line {{ $step['state'] === 'done' ? 'done' : '' }}"></span>
                                @endif
                            </div>
                            <div>
                                <div class="swl-step-title">{{ $step['judul'] }}</div>
                                <p class="swl-step-desc">{{ $step['deskripsi'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Catatan -->
    <div class="swl-note-box">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <div>
            <strong>Catatan:</strong> Penempatan kelas, level, dan jadwal sepenuhnya ditentukan oleh Owner IEC.
        </div>
    </div>

    <!-- 5. Tombol Aksi -->
    <div class="d-flex flex-wrap gap-3">
        <a href="{{ route('siswa.posisi-antrean') }}" class="swl-btn-primary">
            <i class="bi bi-list-ul" aria-hidden="true"></i>
            <span>Lihat Posisi Antrean</span>
        </a>
        @if(Route::has('siswa.notifikasi'))
            <a href="{{ route('siswa.notifikasi') }}" class="swl-btn-secondary">
                <i class="bi bi-bell" aria-hidden="true"></i>
                <span>Lihat Notifikasi</span>
            </a>
        @endif
    </div>
@endsection
