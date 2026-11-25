<a href="{{ route('admin.dashboard') }}" class="iec-sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
    <i class="bi bi-house-door me-2"></i><span>Dashboard</span>
</a>
<a href="{{ route('admin.calon-siswa') }}" class="iec-sidebar-link {{ request()->routeIs('admin.calon-siswa') ? 'active' : '' }}">
    <i class="bi bi-people me-2"></i><span>Data Calon Siswa</span>
</a>
<a href="{{ route('admin.verifikasi-pembayaran') }}" class="iec-sidebar-link {{ request()->routeIs('admin.verifikasi-pembayaran') ? 'active' : '' }}">
    <i class="bi bi-credit-card me-2"></i><span>Verifikasi Pembayaran</span>
</a>
<a href="{{ route('admin.pengaturan-qris') }}" class="iec-sidebar-link {{ request()->routeIs('admin.pengaturan-qris') ? 'active' : '' }}">
    <i class="bi bi-qr-code me-2"></i><span>Pengaturan QRIS</span>
</a>
<a href="{{ route('admin.waiting-list') }}" class="iec-sidebar-link {{ request()->routeIs('admin.waiting-list') ? 'active' : '' }}">
    <i class="bi bi-list-ul me-2"></i><span>Waiting List</span>
</a>
<a href="{{ route('admin.data-kelas') }}" class="iec-sidebar-link {{ request()->routeIs('admin.data-kelas') ? 'active' : '' }}">
    <i class="bi bi-book me-2"></i><span>Data Kelas</span>
</a>
<a href="{{ route('admin.proses-saw') }}" class="iec-sidebar-link {{ request()->routeIs('admin.proses-saw') ? 'active' : '' }}">
    <i class="bi bi-bar-chart me-2"></i><span>Proses SAW</span>
</a>
<a href="{{ route('admin.penempatan-siswa') }}" class="iec-sidebar-link {{ request()->routeIs('admin.penempatan-siswa') ? 'active' : '' }}">
    <i class="bi bi-mortarboard me-2"></i><span>Penempatan Siswa</span>
</a>
<a href="{{ route('admin.riwayat-whatsapp') }}" class="iec-sidebar-link {{ request()->routeIs('admin.riwayat-whatsapp') ? 'active' : '' }}">
    <i class="bi bi-whatsapp me-2"></i><span>Riwayat Notifikasi WhatsApp</span>
</a>
<hr class="my-2" style="border-color: #E4ECE7;">
<a href="#" class="iec-sidebar-link text-danger" onclick="event.preventDefault(); if (confirm('Apakah Anda yakin ingin keluar dari sistem?')) { document.getElementById('iec-logout-form').submit(); }">
    <i class="bi bi-box-arrow-right me-2"></i><span>Logout</span>
</a>
