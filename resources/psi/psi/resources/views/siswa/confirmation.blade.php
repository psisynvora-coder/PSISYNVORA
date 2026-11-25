@extends('layouts.dashboard')

@section('title', 'Konfirmasi Keikutsertaan - Siswa IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner">
        <h2 class="fw-bold mb-1">Konfirmasi Keikutsertaan</h2>
        <p class="mb-0 text-white-50">Konfirmasi kesediaan mengikuti kelas setelah penempatan tersedia.</p>
    </div>

    <!-- Alert Status Penempatan -->
    @if(!$placement)
        <!-- Belum Ditempatkan -->
        <div class="dash-box mb-4 p-4 p-md-5">
            <h2 class="fw-bold mb-2" style="color: #92400e;">Belum tersedia</h2>
            <h5 class="fw-semibold text-dark mb-2">Anda masih berstatus Menunggu.</h5>
            <p class="text-secondary small mb-0" style="max-width: 600px;">
                Konfirmasi keikutsertaan baru dapat dilakukan setelah Admin menyelesaikan penempatan dan kelas final Anda ditampilkan.
            </p>
        </div>
    @else
        <!-- Sudah Ditempatkan: Form Konfirmasi -->
        <div class="dash-box mb-4 p-4 p-md-5 border-success">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="badge bg-success px-3 py-1.5 rounded-pill small">Penempatan Kelas Tersedia</span>
                <span class="text-muted small">Status saat ini: <strong class="text-capitalize">{{ $placement->confirmation_status }}</strong></span>
            </div>

            <h3 class="fw-bold text-dark mb-1">{{ $placement->classGroup?->name }}</h3>
            <p class="text-secondary small mb-3">
                <i class="bi bi-calendar3 me-1 text-success"></i> Jadwal Belajar: 
                <strong>{{ $placement->classGroup?->scheduleSlot?->label ?? 'Sesuai jadwal tersedia' }}</strong>
            </p>

            <form action="{{ route('siswa.confirmation.store') }}" method="POST" class="mt-4 pt-3 border-top">
                @csrf
                <label class="form-label fw-bold text-dark mb-2">Pilih Kesediaan Anda Mengikuti Kelas Ini:</label>
                
                <div class="d-flex flex-wrap gap-4 mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="status_bersedia" value="bersedia" {{ $placement->confirmation_status === 'bersedia' ? 'checked' : '' }} required>
                        <label class="form-check-label fw-semibold text-success small" for="status_bersedia">
                            <i class="bi bi-check-circle-fill me-1"></i> Bersedia Mengikuti Kelas
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="status_tidak" value="tidak_bersedia" {{ $placement->confirmation_status === 'tidak_bersedia' ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold text-danger small" for="status_tidak">
                            <i class="bi bi-x-circle-fill me-1"></i> Tidak Bersedia
                        </label>
                    </div>
                </div>

                <div class="mb-3" style="max-width: 500px;">
                    <label for="notes" class="form-label small text-muted">Catatan tambahan (opsional):</label>
                    <textarea name="notes" id="notes" class="form-control form-control-sm" rows="2" placeholder="Tuliskan catatan jika ada hal khusus...">{{ old('notes', $placement->notes) }}</textarea>
                </div>

                <button type="submit" class="btn btn-iec-primary px-4 py-2">
                    <i class="bi bi-send-check me-1"></i> Simpan Konfirmasi
                </button>
            </form>
        </div>
    @endif

    <!-- Ringkasan Pendaftaran Anda -->
    <div class="dash-box mb-4">
        <h5 class="fw-bold mb-4" style="color: var(--iec-green);">Ringkasan pendaftaran Anda</h5>

        <div class="row g-4">
            <div class="col-md-6">
                <span class="text-muted small d-block mb-1">Nama calon siswa</span>
                <h5 class="fw-bold text-dark mb-0">{{ $candidate?->name ?? auth()->user()->name }}</h5>
            </div>
            <div class="col-md-6">
                <span class="text-muted small d-block mb-1">Kelompok tujuan sementara</span>
                <h5 class="fw-bold text-dark mb-0">{{ $candidate?->targetLevel?->name ?? 'Belum ditentukan' }}</h5>
            </div>
            <div class="col-12">
                <span class="text-muted small d-block mb-1">Jadwal pilihan</span>
                <span class="fw-semibold text-dark">{{ $candidate?->preferredSchedule?->label ?? '—' }}</span>
            </div>
        </div>
    </div>

    <!-- Green Info Banner -->
    <div class="p-3.5 px-4 rounded-4 mb-4" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
        <span class="small fw-semibold text-secondary">
            <i class="bi bi-info-circle-fill text-success me-1"></i>
            Setelah ditempatkan, Anda akan diminta memilih "Bersedia" atau "Tidak bersedia" mengikuti kelas yang ditetapkan.
        </span>
    </div>

    <!-- Action Buttons -->
    <div class="d-flex flex-wrap gap-3">
        <a href="{{ route('siswa.waiting-list') }}" class="btn btn-iec-primary px-4 py-2">
            Lihat Status Waiting List
        </a>
        <a href="{{ route('siswa.notifications') }}" class="btn btn-iec-outline px-4 py-2">
            Buka Notifikasi
        </a>
    </div>
@endsection

