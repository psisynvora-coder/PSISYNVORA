@extends('layouts.dashboard')

@section('title', 'Tes & Penempatan Siswa — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .own-page-wrap {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    /* Header operasional bersih (selaras Monitoring, Evaluasi, & Aturan IEC) */
    .own-page-head {
        background: #FFFFFF;
        border: 1px solid #DFECE4;
        border-radius: 16px;
        padding: 1.2rem 1.4rem;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
    }

    .own-page-title {
        font-size: 1.38rem;
        font-weight: 800;
        color: #102A1E;
        letter-spacing: -0.02em;
        margin: 0 0 0.25rem 0;
        line-height: 1.25;
    }

    .own-page-sub {
        font-size: 0.86rem;
        color: #566B60;
        margin: 0;
        max-width: 640px;
    }

    /* Ringkasan angka inline tenang (mengganti 2 kartu ikon besar) */
    .tp-inline-stats {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1.15rem;
        background: #F6FAF7;
        border: 1px solid #DFECE4;
        border-radius: 12px;
        padding: 0.65rem 1rem;
    }

    .tp-inline-stat {
        display: flex;
        align-items: baseline;
        gap: 0.5rem;
    }

    .tp-inline-stat + .tp-inline-stat {
        padding-left: 1.15rem;
        border-left: 1px solid #D5E4DC;
    }

    .tp-inline-stat-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: #566B60;
    }

    .tp-inline-stat-val {
        font-size: 1.25rem;
        font-weight: 800;
        color: #06523A;
        line-height: 1;
    }

    .tp-inline-stat-val.is-amber {
        color: #B45309;
    }

    /* Panel kerja Split-View tunggal (mengurangi card bertumpuk) */
    .own-panel {
        background: #FFFFFF;
        border: 1px solid #DFECE4;
        border-radius: 16px;
        overflow: hidden;
    }

    .tp-split {
        display: grid;
        grid-template-columns: 350px minmax(0, 1fr);
        min-height: 410px;
    }

    .tp-pane-left {
        border-right: 1px solid #E8F0EB;
        display: flex;
        flex-direction: column;
        background: #FCFDFC;
    }

    .tp-pane-head {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #E8F0EB;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
    }

    .tp-pane-title {
        font-size: 0.92rem;
        font-weight: 800;
        color: #102A1E;
        margin: 0;
    }

    /* Daftar kandidat datar bersekat garis tipis */
    .tp-candidate-list {
        display: flex;
        flex-direction: column;
    }

    .tp-candidate-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.95rem 1.25rem;
        border-bottom: 1px solid #EEF4F0;
        border-left: 3px solid transparent;
        text-decoration: none;
        color: #132A1F;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .tp-candidate-row:hover {
        background: #F4FAF6;
    }

    .tp-candidate-row.is-selected {
        background: #EDF7F1;
        border-left-color: #06523A;
    }

    .tp-candidate-name {
        font-size: 0.9rem;
        font-weight: 700;
        color: #102A1E;
    }

    .tp-candidate-meta {
        font-size: 0.78rem;
        color: #5E7368;
        margin-top: 2px;
    }

    .tp-score-pill {
        font-size: 0.74rem;
        font-weight: 700;
        color: #085A34;
        background: #E4F4EB;
        padding: 0.2rem 0.58rem;
        border-radius: 999px;
        white-space: nowrap;
    }

    .tp-pending-pill {
        font-size: 0.74rem;
        font-weight: 700;
        color: #92400E;
        background: #FEF3C7;
        padding: 0.2rem 0.58rem;
        border-radius: 999px;
        white-space: nowrap;
    }

    /* Panel Kanan: Detail metadata datar + Form keputusan */
    .tp-pane-right {
        display: flex;
        flex-direction: column;
    }

    .tp-pane-body {
        padding: 1.35rem 1.5rem;
        flex: 1;
    }

    .tp-meta-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        padding-bottom: 1.15rem;
        margin-bottom: 1.25rem;
        border-bottom: 1px solid #E8F0EB;
    }

    .tp-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.85rem 1.75rem;
        flex: 1;
        min-width: 240px;
    }

    .tp-meta-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #6B7F74;
        margin-bottom: 2px;
    }

    .tp-meta-val {
        font-size: 0.88rem;
        font-weight: 700;
        color: #102A1E;
    }

    .tp-recorded-score {
        padding: 0.65rem 1rem;
        border-left: 3px solid #097A4A;
        background: #F4FAF6;
        border-radius: 0 10px 10px 0;
        min-width: 145px;
    }

    .tp-recorded-score-num {
        font-size: 1.4rem;
        font-weight: 800;
        color: #06523A;
        line-height: 1.1;
    }

    /* Tabel Riwayat Evaluasi */
    .tp-table-head {
        padding: 1.1rem 1.35rem;
        border-bottom: 1px solid #E8F0EB;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
    }

    .tp-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .tp-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.84rem;
        margin: 0;
    }

    .tp-table thead th {
        background: #F4F9F6;
        color: #264837;
        font-weight: 700;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 0.78rem 1.25rem;
        border-bottom: 1px solid #DFECE4;
        white-space: nowrap;
    }

    .tp-table tbody td {
        padding: 0.92rem 1.25rem;
        vertical-align: middle;
        border-bottom: 1px solid #EEF4F0;
        color: #1A2F24;
    }

    .tp-table tbody tr:last-child td {
        border-bottom: none;
    }

    .tp-table tbody tr:hover td {
        background: #FAFCFB;
    }

    .tp-detail-link {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.8rem;
        font-weight: 700;
        color: #06523A;
        text-decoration: none;
        padding: 0.3rem 0.65rem;
        border-radius: 8px;
        border: 1px solid #D5E4DC;
        background: #FFFFFF;
        transition: all 0.15s ease;
    }

    .tp-detail-link:hover {
        border-color: #097A4A;
        background: #F3FAF6;
        color: #06523A;
    }

    @media (max-width: 991.98px) {
        .tp-split {
            grid-template-columns: 1fr;
            min-height: 0;
        }

        .tp-pane-left {
            border-right: none;
            border-bottom: 1px solid #E8F0EB;
        }
    }

    @media (max-width: 575.98px) {
        .own-page-head,
        .tp-pane-head,
        .tp-pane-body,
        .tp-table-head {
            padding-left: 1.05rem;
            padding-right: 1.05rem;
        }

        .tp-meta-grid {
            grid-template-columns: 1fr;
        }

        .tp-inline-stats {
            width: 100%;
            justify-content: space-between;
        }
    }
</style>
@endpush

@section('content')
    @php
        $kategoriOptions = $levels->pluck('jenis_kelas')->unique()->values();
        $levelOptions = $levels->pluck('nama_level')->unique()->values();
    @endphp

    <div class="own-page-wrap">
        <!-- 1. Header Bersih + Ringkasan Inline -->
        <header class="own-page-head">
            <div>
                <h1 class="own-page-title">Tes &amp; Penempatan Siswa</h1>
                <p class="own-page-sub">
                    Evaluasi hasil tes penempatan dan tetapkan kategori kelas serta level bagi calon siswa yang pernah kursus sebelumnya.
                </p>
            </div>
            <div class="tp-inline-stats" aria-label="Ringkasan Evaluasi Tes Penempatan">
                <div class="tp-inline-stat">
                    <span class="tp-inline-stat-label">Belum Dievaluasi</span>
                    <span class="tp-inline-stat-val {{ $pendingCandidates->count() > 0 ? 'is-amber' : '' }}">{{ $pendingCandidates->count() }}</span>
                </div>
                <div class="tp-inline-stat">
                    <span class="tp-inline-stat-label">Sudah Dievaluasi Owner</span>
                    <span class="tp-inline-stat-val">{{ $evaluatedCandidates->count() }}</span>
                </div>
            </div>
        </header>

        @include('partials.flash-alerts')

        <!-- 2. Panel Kerja Split-View (Daftar Kiri & Detail/Form Kanan) -->
        <section class="own-panel" aria-label="Evaluasi Calon Siswa Pernah Kursus">
            <div class="tp-split">
                <!-- Kiri: Daftar Menunggu Evaluasi -->
                <div class="tp-pane-left">
                    <div class="tp-pane-head">
                        <h2 class="tp-pane-title">Menunggu Evaluasi ({{ $pendingCandidates->count() }})</h2>
                    </div>

                    @if($pendingCandidates->isEmpty())
                        <div class="text-center text-iec-muted px-4 py-5" style="font-size: 0.86rem;">
                            <i class="bi bi-check-circle d-block fs-3 text-success mb-2" aria-hidden="true"></i>
                            Semua calon siswa dengan riwayat <strong>Pernah</strong> kursus sudah selesai dievaluasi.
                        </div>
                    @else
                        <div class="tp-candidate-list">
                            @foreach($pendingCandidates as $item)
                                @php
                                    $p = $item['pendaftaran'];
                                    $t = $item['tes'];
                                    $isSelected = $selectedItem && (int) $selectedItem['pendaftaran']->id === (int) $p->id;
                                @endphp
                                <a href="{{ route('owner.tes-penempatan', ['pendaftaran_id' => $p->id]) }}" class="tp-candidate-row {{ $isSelected ? 'is-selected' : '' }}">
                                    <div class="min-w-0">
                                        <div class="tp-candidate-name">{{ $p->siswa ? $p->siswa->nama : 'Siswa #' . $p->siswa_id }}</div>
                                        <div class="tp-candidate-meta">
                                            {{ $p->jenjang_pendidikan }} &bull; {{ $p->jadwal ? $p->jadwal->deskripsi : 'Belum ada jadwal' }}
                                        </div>
                                    </div>
                                    @if($t && $t->total_nilai !== null)
                                        <span class="tp-score-pill">Nilai: {{ rtrim(rtrim((string) $t->total_nilai, '0'), '.') }}</span>
                                    @else
                                        <span class="tp-pending-pill">Belum Dinilai</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Kanan: Detail Siswa & Formulir Keputusan Owner -->
                <div class="tp-pane-right">
                    <div class="tp-pane-head">
                        <h2 class="tp-pane-title">Detail Siswa &amp; Keputusan Penempatan</h2>
                    </div>

                    <div class="tp-pane-body">
                        @if(!$selectedItem)
                            <div class="text-center text-iec-muted py-5" style="font-size: 0.88rem;">
                                <i class="bi bi-person-lines-fill d-block fs-2 mb-2" aria-hidden="true"></i>
                                Pilih calon siswa dari daftar di sebelah kiri atau dari tabel riwayat di bawah untuk melihat detail dan menentukan kategori kelas serta levelnya.
                            </div>
                        @else
                            @php
                                $sp = $selectedItem['pendaftaran'];
                                $st = $selectedItem['tes'];
                                $currentJenis = old('jenis_kelas', $st?->level?->jenis_kelas ?? $sp->level?->jenis_kelas ?? '');
                                $currentLevel = old('nama_level', $st?->level?->nama_level ?? $sp->level?->nama_level ?? '');
                            @endphp

                            <!-- Detail Metadata Datar + Nilai Tercatat (Jika Ada) -->
                            <div class="tp-meta-bar">
                                <div class="tp-meta-grid">
                                    <div>
                                        <div class="tp-meta-label">Nama Siswa</div>
                                        <div class="tp-meta-val">{{ $sp->siswa ? $sp->siswa->nama : '-' }}</div>
                                    </div>
                                    <div>
                                        <div class="tp-meta-label">Jenjang Pendidikan</div>
                                        <div class="tp-meta-val">{{ $sp->jenjang_pendidikan }}</div>
                                    </div>
                                    <div>
                                        <div class="tp-meta-label">Nomor WhatsApp</div>
                                        <div class="tp-meta-val">{{ $sp->siswa ? $sp->siswa->no_whatsapp : '-' }}</div>
                                    </div>
                                    <div>
                                        <div class="tp-meta-label">Riwayat Kursus</div>
                                        <div class="tp-meta-val">{{ $sp->riwayat_kursus }}</div>
                                    </div>
                                    <div style="grid-column: 1 / -1;">
                                        <div class="tp-meta-label">Preferensi Jadwal Awal Siswa</div>
                                        <div class="tp-meta-val text-iec">{{ $sp->jadwal ? $sp->jadwal->deskripsi : 'Belum memilih jadwal' }}</div>
                                    </div>
                                </div>

                                @if($st && ($st->total_nilai !== null || !empty($st->komponen_nilai)))
                                    <div class="tp-recorded-score">
                                        <div class="tp-meta-label text-success">Nilai Tes Tercatat</div>
                                        @if($st->total_nilai !== null)
                                            <div class="tp-recorded-score-num">
                                                {{ rtrim(rtrim((string) $st->total_nilai, '0'), '.') }}
                                            </div>
                                        @endif
                                        @if(!empty($st->komponen_nilai) && is_array($st->komponen_nilai))
                                            <div class="text-iec-muted mt-1" style="font-size: 0.76rem;">
                                                @foreach($st->komponen_nilai as $komp)
                                                    <div>{{ $komp['nama'] ?? 'Komponen' }}: <strong>{{ $komp['nilai'] ?? '-' }}</strong></div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <!-- Formulir Evaluasi Owner (Backend Eksisting) -->
                            <form action="{{ route('owner.tes-penempatan.simpan', $sp->id) }}" method="POST">
                                @csrf
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="jenis_kelas" class="form-label iec-label">Kategori Kelas <span class="text-danger">*</span></label>
                                        <select id="jenis_kelas" name="jenis_kelas" class="form-select iec-select" required>
                                            <option value="">-- Pilih Kategori Kelas --</option>
                                            @foreach($kategoriOptions as $kat)
                                                <option value="{{ $kat }}" {{ $currentJenis === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nama_level" class="form-label iec-label">Level <span class="text-danger">*</span></label>
                                        <select id="nama_level" name="nama_level" class="form-select iec-select" required>
                                            <option value="">-- Pilih Level --</option>
                                            @foreach($levelOptions as $lvl)
                                                <option value="{{ $lvl }}" {{ $currentLevel === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="total_nilai" class="form-label iec-label">Nilai Tes (opsional)</label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            id="total_nilai"
                                            name="total_nilai"
                                            class="form-control iec-input"
                                            value="{{ old('total_nilai', $st?->total_nilai) }}"
                                            placeholder="Kosongkan jika tidak perlu diubah"
                                        >
                                    </div>
                                    <div class="col-md-6">
                                        <label for="catatan_owner" class="form-label iec-label">Catatan Evaluasi (opsional)</label>
                                        <input
                                            type="text"
                                            id="catatan_owner"
                                            name="catatan_owner"
                                            class="form-control iec-input"
                                            value="{{ old('catatan_owner', $st?->catatan_owner) }}"
                                            placeholder="Catatan singkat hasil tes"
                                        >
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                                    <span class="text-iec-muted" style="font-size: 0.79rem;">
                                        Kategori &amp; level langsung diterapkan ke akun siswa dan pantauan Admin.
                                    </span>
                                    <button type="submit" class="btn btn-iec px-4">
                                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan Keputusan Penempatan
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Tabel Riwayat Evaluasi Siswa Pernah Kursus -->
        <section class="own-panel" aria-label="Riwayat Evaluasi Siswa Pernah Kursus">
            <div class="tp-table-head">
                <h2 class="tp-pane-title">Riwayat Evaluasi Siswa Pernah Kursus ({{ $evaluatedCandidates->count() }})</h2>
            </div>
            <div class="tp-table-wrap">
                <table class="tp-table">
                    <thead>
                        <tr>
                            <th>Nama Siswa</th>
                            <th>Jenjang</th>
                            <th>Nilai Tes</th>
                            <th>Kategori &amp; Level Ditetapkan</th>
                            <th>Status Penempatan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($evaluatedCandidates as $ev)
                            @php
                                $ep = $ev['pendaftaran'];
                                $et = $ev['tes'];
                                $evLevel = $et && $et->level ? trim($et->level->jenis_kelas . ' ' . $et->level->nama_level) : ($ep->level ? trim($ep->level->jenis_kelas . ' ' . $ep->level->nama_level) : '-');
                                $evStatus = \App\Models\Pendaftaran::legacyStatusForAlur((string) ($ep->status_alur ?? '')) ?: ($ep->status ?? '-');
                            @endphp
                            <tr>
                                <td class="fw-semibold text-dark">{{ $ep->siswa ? $ep->siswa->nama : '-' }}</td>
                                <td>{{ $ep->jenjang_pendidikan }}</td>
                                <td>{{ $et && $et->total_nilai !== null ? rtrim(rtrim((string) $et->total_nilai, '0'), '.') : '—' }}</td>
                                <td class="fw-semibold text-iec">{{ $evLevel }}</td>
                                <td>@include('partials.status-badge', ['status' => $evStatus, 'size' => 'sm'])</td>
                                <td class="text-end">
                                    <a href="{{ route('owner.tes-penempatan', ['pendaftaran_id' => $ep->id]) }}" class="tp-detail-link">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-iec-muted py-4">
                                    Belum ada siswa pernah kursus yang selesai dievaluasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
