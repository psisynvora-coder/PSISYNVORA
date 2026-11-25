<div class="iec-sidebar-group">Pendaftaran</div>
<a href="{{ route('admin.dashboard') }}" class="iec-sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-house-door"></i><span>Dashboard</span></span>
</a>
<a href="{{ route('admin.calon-siswa') }}" class="iec-sidebar-link {{ request()->routeIs('admin.calon-siswa') ? 'active' : '' }}" @if(request()->routeIs('admin.calon-siswa')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-people"></i><span>Data Calon Siswa</span></span>
    @if(!empty($sidebarBadges['admin_menunggu_owner']))
        <span class="iec-sidebar-badge">{{ $sidebarBadges['admin_menunggu_owner'] }}</span>
    @endif
</a>
<a href="{{ route('admin.verifikasi-pembayaran') }}" class="iec-sidebar-link {{ request()->routeIs('admin.verifikasi-pembayaran') ? 'active' : '' }}" @if(request()->routeIs('admin.verifikasi-pembayaran')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-credit-card"></i><span>Verifikasi Pembayaran</span></span>
    @if(!empty($sidebarBadges['admin_verifikasi']))
        <span class="iec-sidebar-badge">{{ $sidebarBadges['admin_verifikasi'] }}</span>
    @endif
</a>
<a href="{{ route('admin.pengaturan-qris') }}" class="iec-sidebar-link {{ request()->routeIs('admin.pengaturan-qris') ? 'active' : '' }}" @if(request()->routeIs('admin.pengaturan-qris')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-qr-code"></i><span>Pengaturan QRIS</span></span>
</a>

<div class="iec-sidebar-group">Kelas &amp; Antrean</div>
<a href="{{ route('admin.waiting-list') }}" class="iec-sidebar-link {{ request()->routeIs('admin.waiting-list') ? 'active' : '' }}" @if(request()->routeIs('admin.waiting-list')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-list-ul"></i><span>Waiting List</span></span>
</a>
<a href="{{ route('admin.data-kelas') }}" class="iec-sidebar-link {{ request()->routeIs('admin.data-kelas') ? 'active' : '' }}" @if(request()->routeIs('admin.data-kelas')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-book"></i><span>Data Kelas</span></span>
</a>
<a href="{{ route('admin.proses-saw') }}" class="iec-sidebar-link {{ request()->routeIs('admin.proses-saw') ? 'active' : '' }}" @if(request()->routeIs('admin.proses-saw')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-bar-chart"></i><span>Pengurutan Prioritas</span></span>
</a>
<a href="{{ route('admin.penempatan-siswa') }}" class="iec-sidebar-link {{ request()->routeIs('admin.penempatan-siswa') ? 'active' : '' }}" @if(request()->routeIs('admin.penempatan-siswa')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-mortarboard"></i><span>Penempatan Siswa</span></span>
</a>

<div class="iec-sidebar-group">Notifikasi</div>
<a href="{{ route('admin.riwayat-whatsapp') }}" class="iec-sidebar-link {{ request()->routeIs('admin.riwayat-whatsapp') ? 'active' : '' }}" @if(request()->routeIs('admin.riwayat-whatsapp')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-bell"></i><span>Riwayat Notifikasi</span></span>
</a>

<hr class="my-2" style="border-color: #E4ECE7;">
<a href="#" class="iec-sidebar-link text-danger js-iec-logout-trigger">
    <span class="iec-sidebar-link-main"><i class="bi bi-box-arrow-right"></i><span>Keluar</span></span>
</a>
