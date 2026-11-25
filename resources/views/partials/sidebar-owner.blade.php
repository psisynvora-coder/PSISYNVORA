<a href="{{ route('owner.dashboard') }}" class="iec-sidebar-link {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}">Dashboard</a>
<a href="{{ route('owner.monitoring') }}" class="iec-sidebar-link {{ request()->routeIs('owner.monitoring') ? 'active' : '' }}">Monitoring Periode &amp; Ujian</a>
<a href="{{ route('owner.aturan') }}" class="iec-sidebar-link {{ request()->routeIs('owner.aturan') ? 'active' : '' }}">Aturan Pembukaan Kelas</a>
<a href="{{ route('owner.evaluasi') }}" class="iec-sidebar-link {{ request()->routeIs('owner.evaluasi') ? 'active' : '' }}">Evaluasi Pembukaan Kelas</a>
<a href="{{ route('owner.laporan') }}" class="iec-sidebar-link {{ request()->routeIs('owner.laporan') ? 'active' : '' }}">Laporan</a>
<a href="#" class="iec-sidebar-link" onclick="event.preventDefault(); if (confirm('Apakah Anda yakin ingin keluar dari sistem?')) { document.getElementById('iec-logout-form').submit(); }">Logout</a>
