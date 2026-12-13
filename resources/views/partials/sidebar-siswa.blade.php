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

<a href="{{ route('siswa.dashboard') }}" class="iec-sidebar-brand d-none d-lg-flex">
    <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC">
    <div>
        <div class="iec-sidebar-brand-title">IEC</div>
        <div class="iec-sidebar-brand-sub">International<br>English Course</div>
    </div>
</a>

<nav class="iec-sidebar-nav" aria-label="Menu Siswa">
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
            <span class="iec-sidebar-link-main"><i class="bi bi-credit-card"></i><span>Pembayaran</span></span>
        </a>
    @endif

    @if(!$hideDpAndQueueMenu)
        <a href="{{ route('siswa.posisi-antrean') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.posisi-antrean') || request()->routeIs('siswa.status-waiting-list') ? 'active' : '' }}" @if(request()->routeIs('siswa.posisi-antrean') || request()->routeIs('siswa.status-waiting-list')) aria-current="page" @endif>
            <span class="iec-sidebar-link-main"><i class="bi bi-list-ul"></i><span>Antrean Saya</span></span>
        </a>
    @else
        <a href="{{ route('siswa.status-waiting-list') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.status-waiting-list') ? 'active' : '' }}" @if(request()->routeIs('siswa.status-waiting-list')) aria-current="page" @endif>
            <span class="iec-sidebar-link-main"><i class="bi bi-list-ul"></i><span>Antrean Saya</span></span>
        </a>
    @endif

    <a href="{{ route('siswa.konfirmasi') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.konfirmasi') ? 'active' : '' }}" @if(request()->routeIs('siswa.konfirmasi')) aria-current="page" @endif>
        <span class="iec-sidebar-link-main"><i class="bi bi-check-circle"></i><span>Konfirmasi Kelas</span></span>
    </a>

    <a href="{{ route('siswa.chat.index') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.chat.*') ? 'active' : '' }}" @if(request()->routeIs('siswa.chat.*')) aria-current="page" @endif>
        <span class="iec-sidebar-link-main"><i class="bi bi-chat-dots"></i><span>Chat Owner</span></span>
    </a>

    <a href="#" class="iec-sidebar-link iec-siswa-logout js-iec-logout-trigger">
        <span class="iec-sidebar-link-main"><i class="bi bi-box-arrow-left"></i><span>Keluar</span></span>
    </a>
</nav>

<!-- Ilustrasi Siluet London & Big Ben di Bagian Bawah Sidebar -->
<div class="iec-siswa-london-art" aria-hidden="true">
    <svg viewBox="0 0 240 210" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- Westminster Palace left skyline -->
        <path d="M0 210V152H12V132L18 118L24 132V152H34V140H48V122L53 108L58 122V140H74V148H86V134L91 124L96 134V148H112V142H132V120L138 104L144 120V142H154V210H0Z" fill="#6EE7B7"/>
        <!-- Palace windows -->
        <g fill="#043425" opacity="0.55">
            <rect x="14" y="162" width="5" height="12" rx="2"/>
            <rect x="26" y="162" width="5" height="12" rx="2"/>
            <rect x="38" y="162" width="5" height="12" rx="2"/>
            <rect x="50" y="162" width="5" height="12" rx="2"/>
            <rect x="62" y="162" width="5" height="12" rx="2"/>
            <rect x="74" y="162" width="5" height="12" rx="2"/>
            <rect x="86" y="162" width="5" height="12" rx="2"/>
            <rect x="98" y="162" width="5" height="12" rx="2"/>
            <rect x="110" y="162" width="5" height="12" rx="2"/>
            <rect x="122" y="162" width="5" height="12" rx="2"/>
            <rect x="14" y="182" width="5" height="14" rx="2"/>
            <rect x="26" y="182" width="5" height="14" rx="2"/>
            <rect x="38" y="182" width="5" height="14" rx="2"/>
            <rect x="50" y="182" width="5" height="14" rx="2"/>
            <rect x="62" y="182" width="5" height="14" rx="2"/>
            <rect x="74" y="182" width="5" height="14" rx="2"/>
            <rect x="86" y="182" width="5" height="14" rx="2"/>
            <rect x="98" y="182" width="5" height="14" rx="2"/>
            <rect x="110" y="182" width="5" height="14" rx="2"/>
            <rect x="122" y="182" width="5" height="14" rx="2"/>
        </g>
        <!-- Big Ben Clock Tower -->
        <path d="M189 12L192 28H186L189 12Z" fill="#A7F3D0"/>
        <path d="M181 28L189 18L197 28L203 54H175L181 28Z" fill="#6EE7B7"/>
        <rect x="171" y="54" width="36" height="8" rx="1" fill="#A7F3D0"/>
        <rect x="167" y="62" width="44" height="44" rx="2" fill="#6EE7B7"/>
        <!-- Clock Face -->
        <circle cx="189" cy="84" r="14" fill="#043425" opacity="0.65"/>
        <circle cx="189" cy="84" r="11" fill="#D1FAE5"/>
        <path d="M189 77V84L194 87" stroke="#043425" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <!-- Tower Shaft -->
        <rect x="171" y="106" width="36" height="104" fill="#6EE7B7"/>
        <g fill="#043425" opacity="0.45">
            <rect x="176" y="114" width="4" height="88" rx="1"/>
            <rect x="183" y="114" width="4" height="88" rx="1"/>
            <rect x="191" y="114" width="4" height="88" rx="1"/>
            <rect x="198" y="114" width="4" height="88" rx="1"/>
        </g>
        <!-- Right extension -->
        <path d="M207 156H240V210H207V156Z" fill="#34D399" opacity="0.6"/>
    </svg>
</div>
