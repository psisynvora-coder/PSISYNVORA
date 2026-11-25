@extends('layouts.dashboard')

@section('title', 'Notifikasi — Siswa IEC')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@section('content')
    <div class="iec-banner">
        <h1>Notifikasi</h1>
        <p>Informasi pendaftaran, verifikasi pembayaran, antrean, dan penempatan kelas untuk akun Anda.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 mb-3" style="border-radius: 10px; font-size: 0.86rem;">
            {{ session('success') }}
        </div>
    @endif

    @if($siswa)
        @php
            $waConsentAktif = $siswa->hasActiveWhatsappConsent();
        @endphp
        <div class="iec-card mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="fw-bold" style="font-size: 0.92rem; color: #162E24;">
                    Persetujuan Notifikasi WhatsApp:
                    <span class="{{ $waConsentAktif ? 'text-iec' : 'text-iec-muted' }}">
                        {{ $waConsentAktif ? 'Aktif' : 'Tidak Aktif' }}
                    </span>
                </div>
                <div class="text-iec-muted" style="font-size: 0.8rem;">
                    Notifikasi WhatsApp resmi IEC hanya dikirim untuk penempatan kelas dan konfirmasi keikutsertaan.
                </div>
            </div>
            <form action="{{ route('siswa.notifikasi.whatsapp-consent') }}" method="POST">
                @csrf
                @if($waConsentAktif)
                    <input type="hidden" name="action" value="revoke">
                    <button type="submit" class="btn btn-sm btn-iec-outline text-danger">Cabut Persetujuan</button>
                @else
                    <input type="hidden" name="action" value="grant">
                    <button type="submit" class="btn btn-sm btn-iec">Aktifkan Persetujuan</button>
                @endif
            </form>
        </div>
    @endif

    <!-- Filter Tabs -->
    <div class="iec-card p-2 mb-3 d-flex flex-wrap gap-2">
        <button type="button" class="iec-filter-tab active" data-filter="all">Semua</button>
        <button type="button" class="iec-filter-tab" data-filter="pendaftaran">Pendaftaran</button>
        <button type="button" class="iec-filter-tab" data-filter="antrean">Antrean</button>
        <button type="button" class="iec-filter-tab" data-filter="penempatan">Penempatan</button>
    </div>

    <!-- Notification List (strictly from logged-in student's own records) -->
    <div class="d-flex flex-column gap-3 mb-4" id="notifList">
        @forelse($notifikasiList as $notif)
            @php
                $cat = mb_strtolower((string) $notif->jenis_notifikasi);
                $waktu = $notif->tanggal_kirim
                    ? \Carbon\Carbon::parse($notif->tanggal_kirim)->format('d M Y, H:i')
                    : '-';
                $isRead = (bool) $notif->status_baca;
            @endphp
            <div class="iec-card notif-item" data-category="{{ $cat }}" style="{{ $isRead ? '' : 'border-left: 4px solid #097A4A;' }}">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="iec-dot {{ $isRead ? 'iec-dot-gray' : 'iec-dot-green' }} mt-2"></span>
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="text-iec fw-bold" style="font-size: 0.96rem;">{{ $notif->judul }}</span>
                                <span class="badge {{ $isRead ? 'bg-light text-secondary border' : 'bg-success-subtle text-success' }}" style="font-size: 0.7rem;">
                                    {{ $isRead ? 'Sudah dibaca' : 'Belum dibaca' }}
                                </span>
                            </div>
                            <div class="text-iec-muted mb-2" style="font-size: 0.88rem; line-height: 1.55;">{{ $notif->pesan }}</div>
                            <div class="text-iec-muted" style="font-size: 0.76rem;">
                                <i class="bi bi-clock me-1"></i>{{ $waktu }} WITA &bull; {{ $notif->jenis_notifikasi }}
                            </div>
                        </div>
                    </div>

                    @if(!$isRead)
                        <form action="{{ route('siswa.notifikasi.baca', $notif->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-iec-outline" style="font-size: 0.76rem; padding: 0.3rem 0.75rem;">
                                Tandai dibaca
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="iec-card">
                <div class="fw-bold mb-1" style="font-size: 0.95rem;">Belum ada notifikasi</div>
                <p class="text-iec-muted mb-0" style="font-size: 0.86rem;">
                    Notifikasi akan muncul otomatis ketika ada pembaruan penempatan kelas, verifikasi pembayaran, atau posisi antrean Anda.
                </p>
            </div>
        @endforelse
    </div>

    <div class="text-iec-muted" style="font-size: 0.82rem;">
        Notifikasi ini hanya menampilkan informasi milik akun Anda sendiri ({{ $namaSiswa }}).
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.iec-filter-tab').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.iec-filter-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const filter = btn.dataset.filter;
            document.querySelectorAll('.notif-item').forEach(item => {
                item.style.display = (filter === 'all' || item.dataset.category === filter) ? 'block' : 'none';
            });
        });
    });
</script>
@endpush
