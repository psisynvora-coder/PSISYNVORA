@php
    $sidebarStatusAlur = null;
    if (isset($pendaftaran) && $pendaftaran && \Illuminate\Support\Facades\Schema::hasColumn('pendaftarans', 'status_alur')) {
        $sidebarStatusAlur = $pendaftaran->status_alur;
    } elseif (auth()->check() && \Illuminate\Support\Facades\Schema::hasColumn('pendaftarans', 'status_alur')) {
        $sidebarSiswa = auth()->user()->siswa()->first();
        if ($sidebarSiswa) {
            $sidebarStatusAlur = \App\Models\Pendaftaran::where('siswa_id', $sidebarSiswa->id)
                ->latest('id')
                ->value('status_alur');
        }
    }
    $hideDpAndQueueMenu = $sidebarStatusAlur === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS;
@endphp
<div class="iec-sidebar-group">Pendaftaran</div>
<a href="{{ route('siswa.dashboard') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.dashboard') ? 'active' : '' }}" @if(request()->routeIs('siswa.dashboard')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-house-door"></i><span>Dashboard</span></span>
</a>
<a href="{{ route('siswa.penawaran-jadwal') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.penawaran-jadwal') ? 'active' : '' }}" @if(request()->routeIs('siswa.penawaran-jadwal')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-calendar2-week"></i><span>Penawaran Jadwal</span></span>
    @if(!empty($sidebarBadges['siswa_penawaran']))
        <span class="iec-sidebar-badge">{{ $sidebarBadges['siswa_penawaran'] }}</span>
    @endif
</a>
@if(!$hideDpAndQueueMenu)
    <a href="{{ route('siswa.pembayaran') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.pembayaran') ? 'active' : '' }}" @if(request()->routeIs('siswa.pembayaran')) aria-current="page" @endif>
        <span class="iec-sidebar-link-main"><i class="bi bi-wallet2"></i><span>Pembayaran DP</span></span>
    </a>
@endif

<div class="iec-sidebar-group">Kelas &amp; Antrean</div>
<a href="{{ route('siswa.informasi-kelas') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.informasi-kelas') ? 'active' : '' }}" @if(request()->routeIs('siswa.informasi-kelas')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-book"></i><span>Informasi Kelas</span></span>
</a>
<a href="{{ route('siswa.status-waiting-list') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.status-waiting-list') ? 'active' : '' }}" @if(request()->routeIs('siswa.status-waiting-list')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-hourglass-split"></i><span>Status Waiting List</span></span>
</a>
@if(!$hideDpAndQueueMenu)
    <a href="{{ route('siswa.posisi-antrean') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.posisi-antrean') ? 'active' : '' }}" @if(request()->routeIs('siswa.posisi-antrean')) aria-current="page" @endif>
        <span class="iec-sidebar-link-main"><i class="bi bi-list-ol"></i><span>Posisi Antrean</span></span>
    </a>
@endif
<a href="{{ route('siswa.konfirmasi') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.konfirmasi') ? 'active' : '' }}" @if(request()->routeIs('siswa.konfirmasi')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-check2-circle"></i><span>Konfirmasi Keikutsertaan</span></span>
</a>

<hr class="my-2" style="border-color: #E4ECE7;">
<a href="#" class="iec-sidebar-link text-danger js-iec-logout-trigger">
    <span class="iec-sidebar-link-main"><i class="bi bi-box-arrow-right"></i><span>Keluar</span></span>
</a>
