@extends('layouts.dashboard')

@section('title', 'Tes & Penempatan Siswa — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@push('styles')
<style>
    .tp-head {
        border-left: 4px solid #097A4A;
        padding-left: 14px;
        margin-bottom: 20px;
    }

    .tp-head h1 {
        font-size: clamp(1.3rem, 2.2vw, 1.55rem);
        font-weight: 800;
        color: #132A1F;
        margin: 0 0 3px 0;
        letter-spacing: -0.02em;
    }

    .tp-head p {
        margin: 0;
        font-size: 0.87rem;
        color: #5C6B63;
    }

    .tp-stat {
        background: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-radius: 14px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .tp-stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .tp-stat-icon.amber {
        background: #FEF3C7;
        color: #B45309;
    }

    .tp-stat-icon.green {
        background: #E8F5EE;
        color: #097A4A;
    }

    .tp-candidate-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .tp-candidate-item {
        display: block;
        text-decoration: none;
        background: #FFFFFF;
        border: 1px solid #DCE8E1;
        border-radius: 12px;
        padding: 13px 15px;
        color: #132A1F;
        transition: all 0.15s ease;
    }

    .tp-candidate-item:hover {
        border-color: #097A4A;
        background: #FAFDFB;
    }

    .tp-candidate-item.is-selected {
        border-color: #097A4A;
        background: #F1FAF5;
        box-shadow: 0 0 0 2px rgba(9, 122, 74, 0.12);
    }

    .tp-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 16px;
        background: #F8FBF9;
        border: 1px solid #E5EFE9;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 18px;
    }

    .tp-detail-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748B;
        margin-bottom: 2px;
    }

    .tp-detail-val {
        font-size: 0.9rem;
        font-weight: 700;
        color: #132A1F;
    }

    .tp-score-box {
        background: #EDF7F1;
        border: 1px solid #CCE6D7;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    @media (max-width: 575.98px) {
        .tp-detail-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    @php
        $kategoriOptions = $levels->pluck('jenis_kelas')->unique()->values();
        $levelOptions = $levels->pluck('nama_level')->unique()->values();
    @endphp

    <!-- 1. Header -->
    <div class="tp-head">
        <h1>Tes &amp; Penempatan Siswa</h1>
        <p>Evaluasi hasil tes penempatan dan tetapkan kategori kelas serta level bagi calon siswa yang pernah kursus sebelumnya.</p>
    </div>

    @include('partials.flash-alerts')

    <!-- 2. Ringkasan Singkat -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6">
            <div class="tp-stat">
                <span class="tp-stat-icon amber" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
                <div>
                    <div class="text-iec-muted" style="font-size: 0.8rem; font-weight: 700;">Belum Dievaluasi (Pernah Kursus)</div>
                    <div class="fw-bold text-dark" style="font-size: 1.45rem; line-height: 1.15;">{{ $pendingCandidates->count() }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="tp-stat">
                <span class="tp-stat-icon green" aria-hidden="true"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <div class="text-iec-muted" style="font-size: 0.8rem; font-weight: 700;">Sudah Dievaluasi Owner</div>
                    <div class="fw-bold text-dark" style="font-size: 1.45rem; line-height: 1.15;">{{ $evaluatedCandidates->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Daftar Calon Siswa (Kiri) & Detail + Form Evaluasi Owner (Kanan) -->
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="iec-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="iec-card-title mb-0">Menunggu Evaluasi ({{ $pendingCandidates->count() }})</div>
                </div>

                @if($pendingCandidates->isEmpty())
                    <div class="text-center text-iec-muted py-4" style="font-size: 0.88rem;">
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
                            <a href="{{ route('owner.tes-penempatan', ['pendaftaran_id' => $p->id]) }}" class="tp-candidate-item {{ $isSelected ? 'is-selected' : '' }}">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.93rem;">{{ $p->siswa ? $p->siswa->nama : 'Siswa #' . $p->siswa_id }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.8rem;">
                                            {{ $p->jenjang_pendidikan }} &bull; {{ $p->jadwal ? $p->jadwal->deskripsi : 'Belum ada jadwal' }}
                                        </div>
                                    </div>
                                    @if($t && $t->total_nilai !== null)
                                        <span class="badge bg-success-subtle text-success fw-bold">Nilai: {{ rtrim(rtrim((string) $t->total_nilai, '0'), '.') }}</span>
                                    @else
                                        @include('partials.status-badge', ['status' => 'Belum Dinilai', 'tone' => 'yellow', 'size' => 'sm'])
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-7">
            <div class="iec-card h-100">
                <div class="iec-card-title mb-3">Detail Siswa &amp; Keputusan Penempatan</div>

                @if(!$selectedItem)
                    <div class="text-center text-iec-muted py-5" style="font-size: 0.9rem;">
                        <i class="bi bi-person-lines-fill d-block fs-2 mb-2" aria-hidden="true"></i>
                        Pilih calon siswa dari daftar di sebelah kiri untuk melihat detail dan menentukan kategori kelas serta levelnya.
                    </div>
                @else
                    @php
                        $sp = $selectedItem['pendaftaran'];
                        $st = $selectedItem['tes'];
                        $currentJenis = old('jenis_kelas', $st?->level?->jenis_kelas ?? $sp->level?->jenis_kelas ?? '');
                        $currentLevel = old('nama_level', $st?->level?->nama_level ?? $sp->level?->nama_level ?? '');
                    @endphp

                    <!-- Detail Calon Siswa -->
                    <div class="tp-detail-grid">
                        <div>
                            <div class="tp-detail-label">Nama Siswa</div>
                            <div class="tp-detail-val">{{ $sp->siswa ? $sp->siswa->nama : '-' }}</div>
                        </div>
                        <div>
                            <div class="tp-detail-label">Jenjang Pendidikan</div>
                            <div class="tp-detail-val">{{ $sp->jenjang_pendidikan }}</div>
                        </div>
                        <div>
                            <div class="tp-detail-label">Nomor WhatsApp</div>
                            <div class="tp-detail-val">{{ $sp->siswa ? $sp->siswa->no_whatsapp : '-' }}</div>
                        </div>
                        <div>
                            <div class="tp-detail-label">Riwayat Kursus</div>
                            <div class="tp-detail-val">{{ $sp->riwayat_kursus }}</div>
                        </div>
                        <div class="grid-column-span-2" style="grid-column: 1 / -1;">
                            <div class="tp-detail-label">Preferensi Jadwal Awal Siswa</div>
                            <div class="tp-detail-val text-iec">{{ $sp->jadwal ? $sp->jadwal->deskripsi : 'Belum memilih jadwal' }}</div>
                        </div>
                    </div>

                    <!-- Nilai Tes Tersedia (Jika sudah tersimpan di DB) -->
                    @if($st && ($st->total_nilai !== null || !empty($st->komponen_nilai)))
                        <div class="tp-score-box">
                            <div>
                                <div class="tp-detail-label text-success mb-0">Nilai Tes Tercatat di Database</div>
                                @if(!empty($st->komponen_nilai) && is_array($st->komponen_nilai))
                                    <div class="text-iec-muted mt-1" style="font-size: 0.8rem;">
                                        @foreach($st->komponen_nilai as $komp)
                                            <span class="me-2">{{ $komp['nama'] ?? 'Komponen' }}: <strong>{{ $komp['nilai'] ?? '-' }}</strong></span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            @if($st->total_nilai !== null)
                                <div class="fw-bold text-iec" style="font-size: 1.35rem;">
                                    {{ rtrim(rtrim((string) $st->total_nilai, '0'), '.') }}
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Formulir Evaluasi Owner -->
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

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                            <span class="text-iec-muted" style="font-size: 0.8rem;">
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

    <!-- 4. Riwayat Evaluasi Siswa Pernah Kursus -->
    <div class="iec-card">
        <div class="iec-card-title mb-3">Riwayat Evaluasi Siswa Pernah Kursus ({{ $evaluatedCandidates->count() }})</div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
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
                            <td class="fw-semibold">{{ $ep->siswa ? $ep->siswa->nama : '-' }}</td>
                            <td>{{ $ep->jenjang_pendidikan }}</td>
                            <td>{{ $et && $et->total_nilai !== null ? rtrim(rtrim((string) $et->total_nilai, '0'), '.') : '—' }}</td>
                            <td class="fw-semibold text-iec">{{ $evLevel }}</td>
                            <td>@include('partials.status-badge', ['status' => $evStatus, 'size' => 'sm'])</td>
                            <td class="text-end">
                                <a href="{{ route('owner.tes-penempatan', ['pendaftaran_id' => $ep->id]) }}" class="btn btn-sm btn-iec-outline">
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
    </div>
@endsection
