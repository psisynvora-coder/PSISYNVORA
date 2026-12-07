@extends('layouts.dashboard')

@section('title', 'Notifikasi - Siswa IEC')

@section('content')
    <!-- Banner -->
    <div class="dash-banner">
        <h2 class="fw-bold mb-1">Notifikasi</h2>
        <p class="mb-0 text-white-50">Informasi pendaftaran, perubahan antrean, dan penempatan kelas Anda.</p>
    </div>

    <!-- Filter Pills (Pendaftaran, Antrean, Penempatan) -->
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('siswa.notifications', ['category' => 'pendaftaran']) }}" class="btn btn-sm {{ $category === 'pendaftaran' ? 'btn-success fw-bold' : 'btn-light border text-secondary' }} px-3 py-1.5 rounded-pill">
            Pendaftaran
        </a>
        <a href="{{ route('siswa.notifications', ['category' => 'antrean']) }}" class="btn btn-sm {{ $category === 'antrean' ? 'btn-success fw-bold' : 'btn-light border text-secondary' }} px-3 py-1.5 rounded-pill">
            Antrean
        </a>
        <a href="{{ route('siswa.notifications', ['category' => 'penempatan']) }}" class="btn btn-sm {{ $category === 'penempatan' ? 'btn-success fw-bold' : 'btn-light border text-secondary' }} px-3 py-1.5 rounded-pill">
            Penempatan
        </a>
    </div>

    <!-- Notification List -->
    <div class="d-flex flex-column gap-3 mb-4">
        @forelse($notifications as $notif)
            <div class="dash-box p-4 mb-0 {{ !$notif->is_read ? 'border-success-subtle bg-white' : 'bg-light border-0' }}">
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="rounded-circle {{ !$notif->is_read ? 'bg-success' : 'bg-secondary' }} mt-1 flex-shrink-0" style="width: 12px; height: 12px;"></span>
                        <div>
                            <h5 class="fw-bold text-dark mb-1 fs-6">{{ $notif->title }}</h5>
                            <p class="text-secondary small mb-2">{{ $notif->message }}</p>
                            <span class="text-muted" style="font-size: 0.76rem;">
                                <i class="bi bi-clock me-1"></i> {{ $notif->created_at->diffForHumans() }}
                            </span>
                        </div>
                    </div>

                    <div class="text-end flex-shrink-0">
                        <span class="badge bg-light text-secondary border small text-capitalize mb-2 d-block">
                            {{ $notif->category }}
                        </span>
                        @if(!$notif->is_read)
                            <form action="{{ route('siswa.notifications.read', $notif->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-link text-success p-0 small text-decoration-none">
                                    <i class="bi bi-check2"></i> Tandai dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="dash-box text-center py-5">
                <i class="bi bi-bell-slash fs-1 text-muted d-block mb-2"></i>
                <h6 class="fw-bold text-dark">Belum ada notifikasi</h6>
                <p class="text-muted small mb-0">Tidak ada notifikasi dalam kategori ini.</p>
            </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div class="mb-4">
            {{ $notifications->links('pagination::bootstrap-5') }}
        </div>
    @endif

    <!-- Footnote -->
    <div class="text-muted small">
        <i class="bi bi-shield-lock me-1"></i> Notifikasi ini hanya menampilkan informasi pendaftaran Anda sendiri.
    </div>
@endsection

