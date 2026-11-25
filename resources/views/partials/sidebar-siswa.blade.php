<a href="{{ route('siswa.dashboard') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.dashboard') ? 'active' : '' }}">Dashboard</a>
<a href="{{ route('siswa.informasi-kelas') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.informasi-kelas') ? 'active' : '' }}">Informasi Kelas</a>
<a href="{{ route('siswa.penawaran-jadwal') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.penawaran-jadwal') ? 'active' : '' }}">Penawaran Jadwal</a>
<a href="{{ route('siswa.pembayaran') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.pembayaran') ? 'active' : '' }}">Pembayaran DP</a>
<a href="{{ route('siswa.status-waiting-list') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.status-waiting-list') ? 'active' : '' }}">Status Waiting List</a>
<a href="{{ route('siswa.posisi-antrean') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.posisi-antrean') ? 'active' : '' }}">Posisi Antrean</a>
<a href="{{ route('siswa.konfirmasi') }}" class="iec-sidebar-link {{ request()->routeIs('siswa.konfirmasi') ? 'active' : '' }}">Konfirmasi Keikutsertaan</a>
<a href="#" class="iec-sidebar-link" onclick="event.preventDefault(); if (confirm('Apakah Anda yakin ingin keluar dari sistem?')) { document.getElementById('iec-logout-form').submit(); }">Logout</a>
