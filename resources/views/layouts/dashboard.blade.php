<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — International English Course')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/iec.css') }}">
    @stack('styles')
</head>
<body>
    <a href="#iec-main-content" class="iec-skip-link">Lewati ke konten utama</a>
    <nav class="navbar iec-navbar px-2 px-sm-3 px-lg-4">
        <div class="container-fluid px-0 flex-nowrap gap-2">
            <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                <button class="btn btn-iec-outline d-lg-none iec-mobile-menu-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Buka menu navigasi">
                    <i class="bi bi-list fs-4" aria-hidden="true"></i>
                </button>
                <a class="iec-brand min-w-0" href="{{ route('beranda') }}">
                    <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" class="iec-logo-img">
                    <span class="iec-brand-full">International English Course</span>
                    <span class="iec-brand-short d-none">IEC Parepare</span>
                </a>
            </div>

            <div class="dropdown">
                <a class="iec-role-pill dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun pengguna">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <span>@yield('role_label', 'Pengguna')</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius: 12px;">
                    <li>
                        <div class="dropdown-header">
                            <div class="fw-bold text-dark">{{ Auth::user()->name ?? 'Pengguna' }}</div>
                            <div class="small text-muted">{{ Auth::user()->username ?? '' }}</div>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger js-iec-logout-trigger" href="#">
                            <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Keluar
                        </a>
                    </li>
                </ul>
                <form id="iec-logout-form" action="{{ route('iec.logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </div>
    </nav>

    <!-- Mobile Sidebar Offcanvas -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel" style="width: 260px;">
        <div class="offcanvas-header border-bottom">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" class="iec-logo-img" style="width: 34px; height: 34px;">
                <span class="fw-bold" id="mobileSidebarLabel">Menu IEC</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-1">
            @yield('sidebar')
        </div>
    </div>

    <div class="iec-app-shell">
        <aside class="iec-sidebar">
            @yield('sidebar')
        </aside>

        <main id="iec-main-content" class="iec-main" tabindex="-1">
            @yield('content')
        </main>
    </div>

    <!-- Toast Notifikasi Penempatan Owner (Siswa & Admin) -->
    @if(!empty($siswaPlacementToast) || !empty($adminPlacementToastCount))
        <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1085; max-width: 100%;">
            @if(!empty($siswaPlacementToast))
                <div class="toast show border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true" style="border-radius: 14px; border-left: 5px solid #097A4A !important; max-width: 360px;">
                    <div class="toast-header bg-white border-bottom" style="border-radius: 14px 14px 0 0;">
                        <i class="bi bi-bell-fill text-iec me-2" aria-hidden="true"></i>
                        <strong class="me-auto text-dark">{{ $siswaPlacementToast->judul }}</strong>
                        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup"></button>
                    </div>
                    <div class="toast-body bg-white" style="border-radius: 0 0 14px 14px; font-size: 0.88rem;">
                        <p class="mb-3 text-iec-secondary">{{ $siswaPlacementToast->pesan }}</p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('siswa.pembayaran') }}" class="btn btn-sm btn-iec flex-grow-1">Bayar DP</a>
                            <form action="{{ route('siswa.notifikasi.baca', $siswaPlacementToast->id) }}" method="POST" class="flex-grow-1">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-iec-outline w-100">Tandai dibaca</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @if(!empty($adminPlacementToastCount) && $adminPlacementToastCount > 0)
                <div class="toast show border-0 shadow-lg" role="alert" aria-live="polite" aria-atomic="true" style="border-radius: 14px; border-left: 5px solid #D97706 !important; max-width: 360px;">
                    <div class="toast-header bg-white border-bottom" style="border-radius: 14px 14px 0 0;">
                        <i class="bi bi-info-circle-fill text-iec-amber me-2" aria-hidden="true"></i>
                        <strong class="me-auto text-dark">Penempatan Owner Baru</strong>
                        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup"></button>
                    </div>
                    <div class="toast-body bg-white" style="border-radius: 0 0 14px 14px; font-size: 0.88rem;">
                        <p class="mb-2 text-iec-secondary">
                            <strong>{{ $adminPlacementToastCount }} siswa baru ditetapkan Owner dan menunggu pembayaran DP.</strong>
                        </p>
                        <a href="{{ route('admin.verifikasi-pembayaran') }}" class="btn btn-sm btn-iec w-100">Buka Verifikasi Pembayaran</a>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- Modal Konfirmasi Aksi Penting (Bootstrap) -->
    <div class="modal fade" id="iecConfirmModal" tabindex="-1" aria-labelledby="iecConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 14px;">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec" id="iecConfirmModalLabel">Konfirmasi Tindakan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="iecConfirmModalBody" style="font-size: 15px;">
                    Apakah Anda yakin ingin melanjutkan tindakan ini?
                </div>
                <div class="modal-footer border-top d-flex gap-2">
                    <button type="button" class="btn btn-iec-outline flex-grow-1" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-iec flex-grow-1" id="iecConfirmModalProceed">Ya, Lanjutkan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Baris Tabel (Mobile Friendly) -->
    <div class="modal fade" id="iecDetailModal" tabindex="-1" aria-labelledby="iecDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="border-radius: 14px;">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-iec" id="iecDetailModalLabel">Detail Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="iecDetailModalBody" class="iec-detail-dl"></div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-iec w-100" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        (function () {
            // 1. Tutup sidebar offcanvas otomatis setelah link diklik di mobile
            const mobileSidebar = document.getElementById('mobileSidebar');
            if (mobileSidebar) {
                mobileSidebar.querySelectorAll('a.iec-sidebar-link').forEach(function (link) {
                    link.addEventListener('click', function () {
                        const instance = bootstrap.Offcanvas.getInstance(mobileSidebar);
                        if (instance) {
                            instance.hide();
                        }
                    });
                });
            }

            // 2. Modal Detail untuk tombol "Lihat" pada tabel lebar di layar kecil
            const detailModalEl = document.getElementById('iecDetailModal');
            const detailTitleEl = document.getElementById('iecDetailModalLabel');
            const detailBodyEl = document.getElementById('iecDetailModalBody');

            if (detailModalEl && detailTitleEl && detailBodyEl) {
                document.addEventListener('click', function (e) {
                    const btn = e.target.closest('.js-iec-detail');
                    if (!btn) return;

                    const title = btn.getAttribute('data-detail-title') || 'Detail Data';
                    let rows = [];
                    try {
                        rows = JSON.parse(btn.getAttribute('data-detail-rows') || '[]');
                    } catch (err) {
                        rows = [];
                    }

                    detailTitleEl.textContent = title;
                    detailBodyEl.innerHTML = '';

                    rows.forEach(function (item) {
                        if (!item || !item.label) return;
                        const rowDiv = document.createElement('div');
                        rowDiv.className = 'iec-detail-row';

                        const labelDiv = document.createElement('div');
                        labelDiv.className = 'iec-detail-label';
                        labelDiv.textContent = item.label;

                        const valueDiv = document.createElement('div');
                        valueDiv.className = 'iec-detail-value';
                        valueDiv.textContent = (item.value !== null && item.value !== undefined && String(item.value).trim() !== '')
                            ? String(item.value)
                            : '—';

                        rowDiv.appendChild(labelDiv);
                        rowDiv.appendChild(valueDiv);
                        detailBodyEl.appendChild(rowDiv);
                    });

                    const modal = bootstrap.Modal.getOrCreateInstance(detailModalEl);
                    modal.show();
                });
            }

            // 3. Modal Konfirmasi Bootstrap untuk Logout & tombol/form ber-atribut data-confirm
            const confirmModalEl = document.getElementById('iecConfirmModal');
            const confirmTitleEl = document.getElementById('iecConfirmModalLabel');
            const confirmBodyEl = document.getElementById('iecConfirmModalBody');
            const confirmProceedBtn = document.getElementById('iecConfirmModalProceed');
            let pendingConfirmAction = null;

            function setButtonLoading(btn) {
                if (!btn || btn.disabled) return;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
            }

            if (confirmModalEl && confirmBodyEl && confirmProceedBtn) {
                document.addEventListener('click', function (e) {
                    const logoutLink = e.target.closest('.js-iec-logout-trigger');
                    if (logoutLink) {
                        e.preventDefault();
                        if (confirmTitleEl) confirmTitleEl.textContent = 'Konfirmasi Keluar';
                        confirmBodyEl.textContent = 'Anda akan keluar dari akun IEC dan perlu masuk kembali untuk mengakses halaman ini.';
                        pendingConfirmAction = function () {
                            const form = document.getElementById('iec-logout-form');
                            if (form) form.submit();
                        };
                        bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
                        return;
                    }

                    const confirmBtn = e.target.closest('button[type="submit"][data-confirm]');
                    if (confirmBtn && !confirmBtn.dataset.confirmed) {
                        const form = confirmBtn.form;
                        if (form && !form.checkValidity()) {
                            return; // Biarkan validasi HTML5 tampil dulu
                        }
                        e.preventDefault();
                        if (confirmTitleEl) {
                            confirmTitleEl.textContent = confirmBtn.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan';
                        }
                        confirmBodyEl.textContent = confirmBtn.getAttribute('data-confirm');
                        pendingConfirmAction = function () {
                            confirmBtn.dataset.confirmed = '1';
                            if (form) {
                                // Pastikan name & value tombol tetap terkirim saat disubmit via JS
                                if (confirmBtn.name) {
                                    const hidden = document.createElement('input');
                                    hidden.type = 'hidden';
                                    hidden.name = confirmBtn.name;
                                    hidden.value = confirmBtn.value;
                                    form.appendChild(hidden);
                                }
                                setButtonLoading(confirmBtn);
                                form.submit();
                            }
                        };
                        bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
                    }
                });

                confirmProceedBtn.addEventListener('click', function () {
                    const action = pendingConfirmAction;
                    pendingConfirmAction = null;
                    bootstrap.Modal.getOrCreateInstance(confirmModalEl).hide();
                    if (typeof action === 'function') action();
                });
            }

            // 4. Spinner & nonaktifkan tombol saat form POST dikirim (cegah klik ganda)
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!form || form.method.toUpperCase() !== 'POST' || form.id === 'iec-logout-form') return;
                const submitter = e.submitter || form.querySelector('button[type="submit"]');
                if (!submitter || submitter.disabled) return;
                if (submitter.hasAttribute('data-confirm') && !submitter.dataset.confirmed) return;
                if (submitter.name) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = submitter.name;
                    hidden.value = submitter.value;
                    form.appendChild(hidden);
                }
                setButtonLoading(submitter);
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
