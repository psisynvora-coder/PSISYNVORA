<a href="{{ route('admin.dashboard') }}" class="iec-sidebar-brand d-none d-lg-flex">
    <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC">
    <div>
        <div class="iec-sidebar-brand-title">IEC</div>
        <div class="iec-sidebar-brand-sub">International<br>English Course</div>
    </div>
</a>

<nav class="iec-sidebar-nav" aria-label="Menu Admin">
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

    <hr class="my-2">
    <a href="#" class="iec-sidebar-link text-danger js-iec-logout-trigger">
        <span class="iec-sidebar-link-main"><i class="bi bi-box-arrow-left"></i><span>Keluar</span></span>
    </a>
</nav>

<div class="iec-admin-london-art" aria-hidden="true">
    <svg viewBox="0 0 240 190" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0 190V136H14V118L20 106L26 118V136H42V122L48 108L54 122V136H78V128L84 114L90 128V136H120V118L126 104L132 118V136H152V190H0Z" fill="#6EE7B7"/>
        <path d="M188 12L192 28H184L188 12Z" fill="#A7F3D0"/>
        <path d="M179 28L188 18L197 28L203 52H173L179 28Z" fill="#6EE7B7"/>
        <rect x="167" y="52" width="42" height="42" rx="2" fill="#6EE7B7"/>
        <circle cx="188" cy="73" r="12" fill="#043425" opacity="0.6"/>
        <circle cx="188" cy="73" r="9" fill="#D1FAE5"/>
        <rect x="171" y="94" width="34" height="96" fill="#6EE7B7"/>
        <path d="M205 142H240V190H205V142Z" fill="#34D399" opacity="0.6"/>
    </svg>
</div>
