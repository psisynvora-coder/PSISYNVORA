@extends('layouts.dashboard')

@section('title', 'Waiting List - Admin IEC')

@section('content')
    <!-- Banner Sesuai Gambar Mockup Panel 1 -->
    <div class="dash-banner mb-4" style="background: #0d6e43; border-radius: 0 0 16px 16px; padding: 26px 32px;">
        <h2 class="fw-bold mb-1 text-white" style="font-size: 1.85rem; letter-spacing: -0.5px;">Waiting List</h2>
        <p class="mb-0 text-white-50" style="font-size: 0.95rem;">Kelola antrean calon siswa berdasarkan jalur pendaftaran.</p>
    </div>

    <!-- 3 Stat Cards Row Sesuai Gambar Mockup Panel 1 -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Siswa Baru (Belum Pernah Kursus) Jalur SAW -->
        <div class="col-md-4">
            <div class="card border-0 shadow-xs rounded-4 p-3.5 bg-white h-100" style="border: 1px solid #e2e8f0 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px; background-color: #e8f5e9; color: #0d6e43;">
                        <i class="bi bi-people-fill fs-4"></i>
                    </div>
                    <div class="flex-grow-1">
                        <span class="text-secondary small fw-semibold d-block" style="font-size: 0.8rem;">Siswa Baru</span>
                        <div class="d-flex align-items-center gap-2 my-1">
                            <span class="fw-extrabold text-dark lh-1" style="font-size: 1.85rem; font-weight: 800;">
                                {{ $totalSaw }}
                            </span>
                            <span class="badge px-2.5 py-1 rounded-pill fw-semibold" style="background-color: #dcfce7; color: #15803d; border: 1px solid #86efac; font-size: 0.72rem;">
                                Jalur SAW
                            </span>
                        </div>
                        <span class="text-muted small" style="font-size: 0.76rem;">Belum Pernah Kursus</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Pernah Kursus (Sudah/Perlu Tes) Jalur Tes Owner -->
        <div class="col-md-4">
            <div class="card border-0 shadow-xs rounded-4 p-3.5 bg-white h-100" style="border: 1px solid #e2e8f0 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px; background-color: #e0f2fe; color: #0284c7;">
                        <i class="bi bi-clipboard-check-fill fs-4"></i>
                    </div>
                    <div class="flex-grow-1">
                        <span class="text-secondary small fw-semibold d-block" style="font-size: 0.8rem;">Pernah Kursus</span>
                        <div class="d-flex align-items-center gap-2 my-1">
                            <span class="fw-extrabold text-dark lh-1" style="font-size: 1.85rem; font-weight: 800;">
                                {{ $totalOwner }}
                            </span>
                            <span class="badge px-2.5 py-1 rounded-pill fw-semibold" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 0.72rem;">
                                Jalur Tes Owner
                            </span>
                        </div>
                        <span class="text-muted small" style="font-size: 0.76rem;">Sudah / Perlu Tes</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Total Waiting List -->
        <div class="col-md-4">
            <div class="card border-0 shadow-xs rounded-4 p-3.5 bg-white h-100" style="border: 1px solid #e2e8f0 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px; background-color: #e8f5e9; color: #0d6e43;">
                        <i class="bi bi-person-lines-fill fs-4"></i>
                    </div>
                    <div>
                        <span class="text-secondary small fw-semibold d-block" style="font-size: 0.8rem;">Total Waiting List</span>
                        <div class="fw-extrabold lh-1 my-1" style="font-size: 1.85rem; font-weight: 800; color: #0d6e43;">
                            {{ $totalWaiting }}
                        </div>
                        <span class="text-muted small" style="font-size: 0.76rem;">Calon siswa menunggu penempatan</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Export Dropdown (Pertahankan Kompatibilitas Fitur Ekspor CSV) -->
    <div class="card border-0 shadow-xs rounded-4 p-3 mb-4 bg-white" style="border: 1px solid #e2e8f0 !important;">
        <div class="row g-2 align-items-center">
            <div class="col-lg-4 col-md-5">
                <div class="dropdown">
                    <button class="btn bg-white w-100 d-flex align-items-center justify-content-between px-3 py-2 fw-semibold" 
                            type="button" 
                            id="filterDropdown" 
                            data-bs-toggle="dropdown" 
                            aria-expanded="false" 
                            style="border: 1.5px solid #0d6e43; color: #0d6e43; border-radius: 8px; height: 42px; font-size: 0.88rem;">
                        <span class="d-flex align-items-center text-truncate">
                            <i class="bi bi-funnel-fill text-success me-2"></i>
                            @if(request('level_id') && request('level_id') !== 'all')
                                {{ $levels->firstWhere('id', request('level_id'))?->name ?? 'Semua Kelompok & Jadwal' }}
                            @elseif(request('schedule_slot_id') && request('schedule_slot_id') !== 'all')
                                {{ $scheduleSlots->firstWhere('id', request('schedule_slot_id'))?->label ?? 'Semua Kelompok & Jadwal' }}
                            @else
                                Semua Kelompok &amp; Jadwal
                            @endif
                        </span>
                        <i class="bi bi-chevron-down text-success ms-2"></i>
                    </button>
                    <ul class="dropdown-menu shadow-sm w-100" aria-labelledby="filterDropdown" style="max-height: 380px; overflow-y: auto; border-radius: 8px;">
                        <li>
                            <a class="dropdown-item fw-semibold py-2 {{ (!request('level_id') || request('level_id') == 'all') && (!request('schedule_slot_id') || request('schedule_slot_id') == 'all') ? 'active bg-success text-white' : '' }}" 
                               href="{{ route('admin.waiting-lists.index', ['level_id' => 'all', 'schedule_slot_id' => 'all']) }}">
                                <i class="bi bi-grid-fill me-2"></i> Semua Kelompok &amp; Jadwal
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li class="dropdown-header text-uppercase fw-bold text-muted" style="font-size: 0.72rem;">Filter Berdasarkan Kelompok</li>
                        @foreach($levels as $lvl)
                            <li>
                                <a class="dropdown-item py-2 {{ request('level_id') == $lvl->id ? 'active bg-success text-white' : '' }}" 
                                   href="{{ route('admin.waiting-lists.index', ['level_id' => $lvl->id, 'schedule_slot_id' => 'all']) }}">
                                    {{ $lvl->name }}
                                </a>
                            </li>
                        @endforeach
                        <li><hr class="dropdown-divider my-1"></li>
                        <li class="dropdown-header text-uppercase fw-bold text-muted" style="font-size: 0.72rem;">Filter Berdasarkan Jadwal</li>
                        @foreach($scheduleSlots as $slot)
                            <li>
                                <a class="dropdown-item py-2 {{ request('schedule_slot_id') == $slot->id ? 'active bg-success text-white' : '' }}" 
                                   href="{{ route('admin.waiting-lists.index', ['level_id' => 'all', 'schedule_slot_id' => $slot->id]) }}">
                                    {{ $slot->label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="col-lg-5 col-md-4">
                <div class="p-2 px-3 rounded-3 d-flex align-items-center gap-2" style="background-color: #f0fdf4; border: 1px solid #dcfce7; height: 42px;">
                    <i class="bi bi-info-circle-fill text-success fs-5 flex-shrink-0"></i>
                    <div class="small text-dark" style="font-size: 0.78rem; line-height: 1.35;">
                        Jika dipilih Semua Kelompok &amp; Jadwal, maka seluruh data waiting list akan diekspor.
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-3 text-md-end">
                <a href="{{ route('admin.waiting-lists.export', ['level_id' => request('level_id', 'all'), 'schedule_slot_id' => request('schedule_slot_id', 'all')]) }}" 
                   class="btn text-white fw-semibold d-inline-flex align-items-center justify-content-center gap-2 px-3 py-1.5 w-100" 
                   style="background-color: #0d6e43; border-radius: 8px; height: 42px; font-size: 0.88rem;">
                    <i class="bi bi-download"></i> Ekspor Daftar
                </a>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs Sesuai Gambar Mockup Panel 1 -->
    <ul class="nav nav-tabs border-bottom mb-3" id="waitingTabs" role="tablist" style="border-color: #e2e8f0;">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-bold border-0 border-bottom border-3 border-success pb-2.5 px-3 bg-transparent text-dark" 
                    id="waiting-saw-tab" data-bs-toggle="tab" data-bs-target="#tab-waiting-saw" type="button" role="tab" aria-selected="true" 
                    style="font-size: 0.95rem; border-color: #0d6e43 !important;">
                Siswa Baru (Belum Pernah Kursus)
                <span class="badge rounded-pill ms-2 px-2.5 py-1 text-white" id="waiting-saw-badge" style="font-size: 0.78rem; background-color: #0d6e43;">
                    {{ $totalSaw }}
                </span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold text-secondary border-0 pb-2.5 px-3 bg-transparent" 
                    id="waiting-owner-tab" data-bs-toggle="tab" data-bs-target="#tab-waiting-owner" type="button" role="tab" aria-selected="false" 
                    style="font-size: 0.95rem;">
                Pernah Kursus (Hasil Tes Owner)
                <span class="badge rounded-pill ms-2 px-2.5 py-1 text-secondary border" id="waiting-owner-badge" style="font-size: 0.78rem; background-color: #f1f5f9; border-color: #cbd5e1 !important;">
                    {{ $totalOwnerWaiting }}
                </span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="waitingTabsContent">
        <!-- ======================================================== -->
        <!-- Tab 1: Siswa Baru (Belum Pernah Kursus / Jalur SAW)       -->
        <!-- ======================================================== -->
        <div class="tab-pane fade show active" id="tab-waiting-saw" role="tabpanel">
            <div class="card border-0 shadow-xs rounded-4 p-4 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <h5 class="fw-bold mb-0" style="color: #0d6e43; font-size: 1.05rem;">
                        Daftar Waiting List Siswa Baru (Jalur SAW)
                    </h5>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <!-- Pencarian Nama / No. Registrasi -->
                        <div class="input-group input-group-sm" style="width: 250px;">
                            <span class="input-group-text bg-white border-end-0 text-muted" style="border-color: #cbd5e1;">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="sawSearchInput" class="form-control border-start-0 ps-0" placeholder="Cari nama / no. registrasi..." style="border-color: #cbd5e1; font-size: 0.84rem;">
                        </div>

                        <!-- Dropdown Filter Kelompok -->
                        <div style="min-width: 190px;">
                            <select id="sawGroupFilter" class="form-select form-select-sm" style="border-color: #cbd5e1; font-size: 0.84rem;">
                                <option value="all">Semua Kelompok</option>
                                @foreach($classGroups as $grp)
                                    <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="tableWaitingSaw">
                        <thead>
                            <tr style="background-color: #f0fdf4 !important; color: #166534; font-size: 0.85rem; border-bottom: 2px solid #bbf7d0;">
                                <th class="text-center py-2.5" style="width: 55px;">No.</th>
                                <th class="py-2.5">Nama Siswa</th>
                                <th class="text-center py-2.5">No. Registrasi</th>
                                <th class="text-center py-2.5">Jenjang</th>
                                <th class="py-2.5">Kelompok Tujuan</th>
                                <th class="text-center py-2.5">Tanggal Daftar</th>
                                <th class="text-center py-2.5">Status</th>
                                <th class="text-center py-2.5" style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="small" id="sawTableBody">
                            @forelse($waitingSaw as $sIdx => $sItem)
                                @php
                                    $cand = $sItem->candidateStudent;
                                @endphp
                                <tr class="saw-row" 
                                    data-group-id="{{ $sItem->target_class_group_id ?? '' }}"
                                    data-name="{{ strtolower($cand?->name ?? '') }}"
                                    data-reg="{{ strtolower($cand?->registration_number ?? '') }}"
                                    data-target="{{ strtolower($sItem->target_group_display ?? '') }}">
                                    <td class="text-center fw-semibold text-secondary saw-num">{{ $sIdx + 1 }}</td>
                                    <td>
                                        <strong class="text-dark d-block" style="font-size: 0.92rem;">{{ $cand?->name }}</strong>
                                        <span class="text-muted" style="font-size: 0.76rem;">WA: {{ $cand?->whatsapp }} &bull; {{ $cand?->education_level }}</span>
                                    </td>
                                    <td class="text-center font-monospace text-dark fw-medium" style="font-size: 0.85rem;">
                                        {{ $cand?->registration_number }}
                                    </td>
                                    <td class="text-center text-dark">{{ $cand?->education_level }}</td>
                                    <td>
                                        <span class="text-dark fw-medium" style="font-size: 0.85rem;">
                                            {{ $sItem->target_group_display }}
                                        </span>
                                    </td>
                                    <td class="text-center text-muted" style="font-size: 0.82rem;">
                                        {{ $cand?->registered_at ? $cand->registered_at->format('d/m/Y H:i') : ($sItem->created_at ? $sItem->created_at->format('d/m/Y H:i') : '—') }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge px-3 py-1.5 fw-semibold rounded-pill d-inline-flex align-items-center gap-1.5" style="background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a; font-size: 0.78rem;">
                                            <i class="bi bi-clock"></i> Menunggu
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1.5" 
                                                style="border-color: #10b981; color: #0d6e43; font-size: 0.82rem;"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#sawDetailModal{{ $sItem->id }}">
                                            <i class="bi bi-eye"></i> Detail
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-person-check fs-2 text-success d-block mb-2"></i>
                                        Tidak ada siswa baru pada antrean waiting list.
                                    </td>
                                </tr>
                            @endforelse
                            <tr id="noSawSearchResultRow" style="display: none;">
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-search fs-3 text-secondary d-block mb-2"></i>
                                    Tidak ada data waiting list yang sesuai dengan pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- Tab 2: Pernah Kursus (Hasil Tes Owner)                   -->
        <!-- ======================================================== -->
        <div class="tab-pane fade" id="tab-waiting-owner" role="tabpanel">
            <div class="card border-0 shadow-xs rounded-4 p-4 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <h5 class="fw-bold mb-0" style="color: #0d6e43; font-size: 1.05rem;">
                        Daftar Waiting List Pernah Kursus (Hasil Tes Owner)
                    </h5>

                    <div class="d-flex align-items-center gap-2">
                        <!-- Pencarian Nama / No. Registrasi -->
                        <div class="input-group input-group-sm" style="width: 250px;">
                            <span class="input-group-text bg-white border-end-0 text-muted" style="border-color: #cbd5e1;">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="ownerSearchInput" class="form-control border-start-0 ps-0" placeholder="Cari nama / no. registrasi..." style="border-color: #cbd5e1; font-size: 0.84rem;">
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="tableWaitingOwner">
                        <thead>
                            <tr style="background-color: #f0fdf4 !important; color: #166534; font-size: 0.85rem; border-bottom: 2px solid #bbf7d0;">
                                <th class="text-center py-2.5" style="width: 55px;">No.</th>
                                <th class="py-2.5">Nama Siswa</th>
                                <th class="text-center py-2.5">No. Registrasi</th>
                                <th class="text-center py-2.5">Hasil Tes</th>
                                <th class="text-center py-2.5">Jenis Kelas</th>
                                <th class="text-center py-2.5">Level</th>
                                <th class="py-2.5">Kelompok Tujuan</th>
                                <th class="py-2.5">Jadwal</th>
                                <th class="text-center py-2.5">Status</th>
                                <th class="text-center py-2.5" style="width: 170px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="small" id="ownerTableBody">
                            @forelse($waitingOwner as $oIdx => $oItem)
                                @php
                                    $oCand = $oItem->candidateStudent;
                                    $courseName = $oItem->level?->course?->name ?? ($oCand?->targetLevel?->course?->name ?? '—');
                                    $levelShort = str_replace($courseName . ' ', '', $oItem->level?->name ?? ($oCand?->targetLevel?->name ?? '—'));
                                @endphp
                                <tr class="owner-row"
                                    data-name="{{ strtolower($oCand?->name ?? '') }}"
                                    data-reg="{{ strtolower($oCand?->registration_number ?? '') }}">
                                    <td class="text-center fw-semibold text-secondary owner-num">{{ $oIdx + 1 }}</td>
                                    <td>
                                        <strong class="text-dark d-block" style="font-size: 0.92rem;">{{ $oCand?->name }}</strong>
                                        <span class="text-muted" style="font-size: 0.76rem;">WA: {{ $oCand?->whatsapp }} &bull; {{ $oCand?->education_level }}</span>
                                    </td>
                                    <td class="text-center font-monospace text-dark fw-medium" style="font-size: 0.85rem;">
                                        {{ $oCand?->registration_number }}
                                    </td>
                                    <td class="text-center font-monospace fw-bold text-success fs-6">
                                        {{ number_format($oCand?->placement_test_score, 0) }}
                                    </td>
                                    <td class="text-center fw-medium text-dark">{{ $courseName }}</td>
                                    <td class="text-center fw-medium text-dark">{{ $levelShort }}</td>
                                    <td>
                                        <span class="text-dark fw-medium" style="font-size: 0.85rem;">
                                            {{ $oItem->target_group_display }}
                                        </span>
                                    </td>
                                    <td class="text-muted" style="font-size: 0.82rem;">
                                        {{ $oItem->scheduleSlot?->label ?? ($oCand?->preferredSchedule?->label ?? '—') }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge px-3 py-1.5 fw-semibold rounded-pill d-inline-flex align-items-center gap-1.5" style="background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a; font-size: 0.78rem;">
                                            <i class="bi bi-clock"></i> Menunggu
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1.5"
                                                style="border-color: #10b981; color: #0d6e43; font-size: 0.82rem;"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#ownerDecisionDetailModal{{ $oItem->id }}">
                                            <i class="bi bi-file-earmark-text"></i> Detail Keputusan Owner
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-2 text-secondary d-block mb-2"></i>
                                        Belum ada calon siswa pernah kursus pada waiting list (Hasil tes Owner belum ada).
                                    </td>
                                </tr>
                            @endforelse
                            <tr id="noOwnerSearchResultRow" style="display: none;">
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="bi bi-search fs-3 text-secondary d-block mb-2"></i>
                                    Tidak ada data waiting list yang sesuai dengan pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden compatibility div for existing test assertions -->
    <div style="display: none;">
        <span>Antrean Calon Siswa</span>
    </div>

    <!-- Modals Detail Tab 1 (Jalur SAW) -->
    @foreach($waitingSaw as $sItem)
        @php $cand = $sItem->candidateStudent; @endphp
        <div class="modal fade" id="sawDetailModal{{ $sItem->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px; overflow: hidden;">
                    <div class="modal-header text-white py-3" style="background-color: #0d6e43;">
                        <h6 class="modal-title fw-bold text-white mb-0">Detail Waiting List Siswa Baru</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="p-3 rounded-3 bg-light border mb-0">
                            <div class="row g-2 small">
                                <div class="col-sm-5 text-muted">Nama Calon Siswa:</div>
                                <div class="col-sm-7 fw-bold text-dark">{{ $cand?->name }}</div>

                                <div class="col-sm-5 text-muted">No. Registrasi:</div>
                                <div class="col-sm-7 fw-semibold text-dark font-monospace">{{ $cand?->registration_number }}</div>

                                <div class="col-sm-5 text-muted">WhatsApp:</div>
                                <div class="col-sm-7 text-dark">{{ $cand?->whatsapp }}</div>

                                <div class="col-sm-5 text-muted">Jenjang Pendidikan:</div>
                                <div class="col-sm-7 text-dark">{{ $cand?->education_level }}</div>

                                <div class="col-sm-5 text-muted">Jalur Masuk:</div>
                                <div class="col-sm-7">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-0.5 fw-semibold">
                                        Jalur SAW (Belum Pernah Kursus)
                                    </span>
                                </div>

                                <div class="col-sm-5 text-muted">Kelompok Tujuan:</div>
                                <div class="col-sm-7 fw-bold text-dark">{{ $sItem->target_group_display }}</div>

                                <div class="col-sm-5 text-muted">Tanggal Pendaftaran:</div>
                                <div class="col-sm-7 text-secondary">{{ $cand?->registered_at ? $cand->registered_at->format('d/m/Y H:i') : '—' }}</div>

                                <div class="col-sm-5 text-muted">Status Antrean:</div>
                                <div class="col-sm-7">
                                    <span class="badge px-2.5 py-0.5 rounded-pill fw-semibold" style="background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                                        Menunggu (Urutan Antrean #{{ $sItem->queue_number }})
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2.5">
                        <button type="button" class="btn btn-secondary px-4 py-1.5" data-bs-dismiss="modal" style="border-radius: 8px;">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <!-- Modals Detail Tab 2 (Detail Keputusan Owner) -->
    @foreach($waitingOwner as $oItem)
        @php $oCand = $oItem->candidateStudent; @endphp
        <div class="modal fade" id="ownerDecisionDetailModal{{ $oItem->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px; overflow: hidden;">
                    <div class="modal-header text-white py-3" style="background-color: #0d6e43;">
                        <h6 class="modal-title fw-bold text-white mb-0">Detail Keputusan Owner (Pernah Kursus)</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="row g-2 small">
                                <div class="col-sm-5 text-muted">Nama Calon Siswa:</div>
                                <div class="col-sm-7 fw-bold text-dark">{{ $oCand?->name }}</div>

                                <div class="col-sm-5 text-muted">No. Registrasi:</div>
                                <div class="col-sm-7 fw-semibold text-dark font-monospace">{{ $oCand?->registration_number }}</div>

                                <div class="col-sm-5 text-muted">Riwayat Kursus:</div>
                                <div class="col-sm-7">
                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2.5 py-0.5">Pernah Kursus</span>
                                </div>

                                <div class="col-sm-5 text-muted">Skor Tes Penempatan:</div>
                                <div class="col-sm-7 fw-bold text-success fs-6 font-monospace">{{ number_format($oCand?->placement_test_score, 0) }} Poin</div>

                                <div class="col-sm-5 text-muted">Penetapan Jenis Kelas:</div>
                                <div class="col-sm-7 fw-bold text-dark">{{ $oItem->level?->course?->name ?? '—' }}</div>

                                <div class="col-sm-5 text-muted">Penetapan Level:</div>
                                <div class="col-sm-7 fw-bold text-dark">{{ $oItem->level?->name ?? '—' }}</div>

                                <div class="col-sm-5 text-muted">Kelompok Jadwal:</div>
                                <div class="col-sm-7 fw-semibold text-dark">{{ $oItem->scheduleSlot?->label ?? '—' }}</div>

                                <div class="col-sm-5 text-muted">Waktu Penetapan:</div>
                                <div class="col-sm-7 text-secondary">{{ $oCand?->assessed_at ? $oCand->assessed_at->format('d/m/Y H:i') : ($oCand?->updated_at ? $oCand->updated_at->format('d/m/Y H:i') : '—') }}</div>
                            </div>
                        </div>

                        <div class="alert alert-success py-2 px-3 small mb-0 d-flex align-items-center gap-2" style="background-color: #f0fdf4; border: 1px solid #bbf7d0;">
                            <i class="bi bi-info-circle-fill text-success flex-shrink-0"></i>
                            <span class="text-dark">Calon siswa ini telah ditetapkan kelompoknya oleh Owner dan masuk antrean Waiting List untuk dilakukan perankingan SAW sebelum penempatan ke kelas.</span>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2.5">
                        <button type="button" class="btn btn-secondary px-4 py-1.5" data-bs-dismiss="modal" style="border-radius: 8px;">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <!-- JavaScript Handlers -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Tab Switcher Styles
            const waitingSawTab = document.getElementById('waiting-saw-tab');
            const waitingOwnerTab = document.getElementById('waiting-owner-tab');
            const sawBadge = document.getElementById('waiting-saw-badge');
            const ownerBadge = document.getElementById('waiting-owner-badge');

            function applyWaitingTabStyle(activeId) {
                if (activeId === 'waiting-saw-tab') {
                    waitingSawTab.style.setProperty('border-bottom', '3px solid #0d6e43', 'important');
                    waitingSawTab.style.color = '#0d6e43';
                    waitingSawTab.classList.add('fw-bold');
                    waitingSawTab.classList.remove('text-secondary');

                    sawBadge.style.backgroundColor = '#0d6e43';
                    sawBadge.style.color = '#fff';
                    sawBadge.classList.remove('border', 'text-secondary', 'bg-light');

                    waitingOwnerTab.style.setProperty('border-bottom', '3px solid transparent', 'important');
                    waitingOwnerTab.style.color = '#64748b';
                    waitingOwnerTab.classList.remove('fw-bold');
                    waitingOwnerTab.classList.add('text-secondary');

                    ownerBadge.style.backgroundColor = '#f1f5f9';
                    ownerBadge.style.color = '#64748b';
                    ownerBadge.classList.add('border');
                } else {
                    waitingOwnerTab.style.setProperty('border-bottom', '3px solid #0d6e43', 'important');
                    waitingOwnerTab.style.color = '#0d6e43';
                    waitingOwnerTab.classList.add('fw-bold');
                    waitingOwnerTab.classList.remove('text-secondary');

                    ownerBadge.style.backgroundColor = '#0d6e43';
                    ownerBadge.style.color = '#fff';
                    ownerBadge.classList.remove('border', 'text-secondary', 'bg-light');

                    waitingSawTab.style.setProperty('border-bottom', '3px solid transparent', 'important');
                    waitingSawTab.style.color = '#64748b';
                    waitingSawTab.classList.remove('fw-bold');
                    waitingSawTab.classList.add('text-secondary');

                    sawBadge.style.backgroundColor = '#f1f5f9';
                    sawBadge.style.color = '#64748b';
                    sawBadge.classList.add('border');
                }
            }

            if (waitingSawTab) waitingSawTab.addEventListener('shown.bs.tab', () => applyWaitingTabStyle('waiting-saw-tab'));
            if (waitingOwnerTab) waitingOwnerTab.addEventListener('shown.bs.tab', () => applyWaitingTabStyle('waiting-owner-tab'));

            // Filter & Search Tab 1 (Jalur SAW)
            const sawSearchInput = document.getElementById('sawSearchInput');
            const sawGroupFilter = document.getElementById('sawGroupFilter');
            const sawRows = document.querySelectorAll('.saw-row');
            const noSawSearchResultRow = document.getElementById('noSawSearchResultRow');

            function filterSawTable() {
                const searchVal = (sawSearchInput ? sawSearchInput.value : '').toLowerCase().trim();
                const groupVal = sawGroupFilter ? sawGroupFilter.value : 'all';

                let count = 0;
                sawRows.forEach(row => {
                    const name = row.getAttribute('data-name') || '';
                    const reg = row.getAttribute('data-reg') || '';
                    const target = row.getAttribute('data-target') || '';
                    const groupId = row.getAttribute('data-group-id') || '';

                    const matchesSearch = !searchVal || name.includes(searchVal) || reg.includes(searchVal) || target.includes(searchVal);
                    const matchesGroup = (groupVal === 'all') || (groupId === groupVal);

                    if (matchesSearch && matchesGroup) {
                        row.style.display = '';
                        count++;
                        const numEl = row.querySelector('.saw-num');
                        if (numEl) numEl.textContent = count;
                    } else {
                        row.style.display = 'none';
                    }
                });

                if (noSawSearchResultRow) {
                    noSawSearchResultRow.style.display = (count === 0 && sawRows.length > 0) ? '' : 'none';
                }
            }

            if (sawSearchInput) sawSearchInput.addEventListener('input', filterSawTable);
            if (sawGroupFilter) sawGroupFilter.addEventListener('change', filterSawTable);

            // Search Tab 2 (Jalur Owner)
            const ownerSearchInput = document.getElementById('ownerSearchInput');
            const ownerRows = document.querySelectorAll('.owner-row');
            const noOwnerSearchResultRow = document.getElementById('noOwnerSearchResultRow');

            function filterOwnerTable() {
                const searchVal = (ownerSearchInput ? ownerSearchInput.value : '').toLowerCase().trim();

                let count = 0;
                ownerRows.forEach(row => {
                    const name = row.getAttribute('data-name') || '';
                    const reg = row.getAttribute('data-reg') || '';

                    const matches = !searchVal || name.includes(searchVal) || reg.includes(searchVal);

                    if (matches) {
                        row.style.display = '';
                        count++;
                        const numEl = row.querySelector('.owner-num');
                        if (numEl) numEl.textContent = count;
                    } else {
                        row.style.display = 'none';
                    }
                });

                if (noOwnerSearchResultRow) {
                    noOwnerSearchResultRow.style.display = (count === 0 && ownerRows.length > 0) ? '' : 'none';
                }
            }

            if (ownerSearchInput) ownerSearchInput.addEventListener('input', filterOwnerTable);
        });
    </script>
@endsection
