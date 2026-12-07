<div class="iec-sidebar-group">Pendaftaran</div>
<a href="{{ route('owner.dashboard') }}" class="iec-sidebar-link {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}" @if(request()->routeIs('owner.dashboard')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-house-door"></i><span>Dashboard</span></span>
    @if(!empty($sidebarBadges['owner_pending']))
        <span class="iec-sidebar-badge">{{ $sidebarBadges['owner_pending'] }}</span>
    @endif
</a>
<a href="{{ route('owner.tes-penempatan') }}" class="iec-sidebar-link {{ request()->routeIs('owner.tes-penempatan*') ? 'active' : '' }}" @if(request()->routeIs('owner.tes-penempatan*')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-clipboard-check"></i><span>Tes &amp; Penempatan Siswa</span></span>
</a>

<div class="iec-sidebar-group">Kelas &amp; Antrean</div>
<a href="{{ route('owner.monitoring') }}" class="iec-sidebar-link {{ request()->routeIs('owner.monitoring') ? 'active' : '' }}" @if(request()->routeIs('owner.monitoring')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-calendar-check"></i><span>Monitoring Periode &amp; Ujian</span></span>
</a>
<a href="{{ route('owner.aturan') }}" class="iec-sidebar-link {{ request()->routeIs('owner.aturan') ? 'active' : '' }}" @if(request()->routeIs('owner.aturan')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-sliders"></i><span>Aturan Pembukaan Kelas</span></span>
</a>
<a href="{{ route('owner.evaluasi') }}" class="iec-sidebar-link {{ request()->routeIs('owner.evaluasi') ? 'active' : '' }}" @if(request()->routeIs('owner.evaluasi')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-clipboard2-check"></i><span>Evaluasi Pembukaan Kelas</span></span>
</a>

<div class="iec-sidebar-group">Keuangan &amp; Pengelolaan</div>
<a href="{{ route('owner.pengaturan-qris') }}" class="iec-sidebar-link {{ request()->routeIs('owner.pengaturan-qris*') ? 'active' : '' }}" @if(request()->routeIs('owner.pengaturan-qris*')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-qr-code"></i><span>Pengaturan QRIS</span></span>
</a>
<a href="{{ route('owner.admins.index') }}" class="iec-sidebar-link {{ request()->routeIs('owner.admins.*') ? 'active' : '' }}" @if(request()->routeIs('owner.admins.*')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-person-gear"></i><span>Kelola Akun Admin</span></span>
</a>
<a href="{{ route('owner.laporan') }}" class="iec-sidebar-link {{ request()->routeIs('owner.laporan') ? 'active' : '' }}" @if(request()->routeIs('owner.laporan')) aria-current="page" @endif>
    <span class="iec-sidebar-link-main"><i class="bi bi-file-earmark-bar-graph"></i><span>Laporan &amp; Keuangan</span></span>
</a>

<hr class="my-2" style="border-color: #E4ECE7;">
<a href="#" class="iec-sidebar-link text-danger js-iec-logout-trigger">
    <span class="iec-sidebar-link-main"><i class="bi bi-box-arrow-right"></i><span>Keluar</span></span>
</a>
