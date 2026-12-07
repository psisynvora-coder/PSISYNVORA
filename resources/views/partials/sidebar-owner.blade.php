<a href="{{ route('owner.dashboard') }}" class="iec-sidebar-brand d-none d-lg-flex">
    <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC">
    <div>
        <div class="iec-sidebar-brand-title">IEC</div>
        <div class="iec-sidebar-brand-sub">International<br>English Course</div>
    </div>
</a>

<nav class="iec-sidebar-nav" aria-label="Menu Owner">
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

    <div class="iec-sidebar-group">Pengelolaan &amp; Laporan</div>
    <a href="{{ route('owner.pengaturan-qris') }}" class="iec-sidebar-link {{ request()->routeIs('owner.pengaturan-qris*') ? 'active' : '' }}" @if(request()->routeIs('owner.pengaturan-qris*')) aria-current="page" @endif>
        <span class="iec-sidebar-link-main"><i class="bi bi-qr-code"></i><span>Pengaturan QRIS</span></span>
    </a>
    <a href="{{ route('owner.admins.index') }}" class="iec-sidebar-link {{ request()->routeIs('owner.admins.*') ? 'active' : '' }}" @if(request()->routeIs('owner.admins.*')) aria-current="page" @endif>
        <span class="iec-sidebar-link-main"><i class="bi bi-person-gear"></i><span>Kelola Akun Admin</span></span>
    </a>
    <a href="{{ route('owner.laporan') }}" class="iec-sidebar-link {{ request()->routeIs('owner.laporan') ? 'active' : '' }}" @if(request()->routeIs('owner.laporan')) aria-current="page" @endif>
        <span class="iec-sidebar-link-main"><i class="bi bi-file-earmark-bar-graph"></i><span>Laporan Operasional</span></span>
    </a>

    <hr class="my-2">
    <a href="#" class="iec-sidebar-link text-danger js-iec-logout-trigger">
        <span class="iec-sidebar-link-main"><i class="bi bi-box-arrow-left"></i><span>Keluar</span></span>
    </a>
</nav>

<div class="iec-owner-london-art" aria-hidden="true">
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
