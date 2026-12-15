<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — International English Course')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/iec.css') }}?v={{ filemtime(public_path('css/iec.css')) }}">
    @if(Auth::check() && Auth::user()->hasRole('Admin'))
        <style>
            body.iec-admin-theme {
                background-color: #F6FAF7;
            }
            body.iec-admin-theme .iec-sidebar,
            body.iec-admin-theme #mobileSidebar {
                background: linear-gradient(180deg, #06523A 0%, #053F2D 70%, #043425 100%);
                border-right: none;
                color: #FFFFFF;
                overflow: hidden;
            }
            body.iec-admin-theme .iec-sidebar {
                width: 242px;
                padding: 20px 14px 16px;
                min-height: 100vh;
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                z-index: 1040;
                overflow-y: auto;
            }
            body.iec-admin-theme .iec-sidebar-brand {
                display: flex;
                align-items: center;
                gap: 11px;
                padding: 4px 8px 16px;
                margin-bottom: 6px;
                text-decoration: none;
                color: #FFFFFF;
                position: relative;
                z-index: 2;
            }
            body.iec-admin-theme .iec-sidebar-brand img {
                width: 42px;
                height: 42px;
                border-radius: 50%;
                background: #FFFFFF;
                padding: 2px;
                object-fit: cover;
                flex-shrink: 0;
            }
            body.iec-admin-theme .iec-sidebar-brand-title {
                font-size: 1.3rem;
                font-weight: 800;
                line-height: 1.05;
                color: #FFFFFF;
            }
            body.iec-admin-theme .iec-sidebar-brand-sub {
                font-size: 0.7rem;
                font-weight: 500;
                line-height: 1.25;
                color: rgba(236, 253, 245, 0.86);
                margin-top: 2px;
            }
            body.iec-admin-theme .iec-sidebar-nav {
                display: flex;
                flex-direction: column;
                gap: 3px;
                position: relative;
                z-index: 2;
            }
            body.iec-admin-theme .iec-sidebar-group {
                color: rgba(209, 250, 229, 0.72);
            }
            body.iec-admin-theme .iec-sidebar-link {
                color: rgba(236, 253, 245, 0.92);
                border-radius: 11px;
            }
            body.iec-admin-theme .iec-sidebar-link i {
                color: rgba(209, 250, 229, 0.9);
            }
            body.iec-admin-theme .iec-sidebar-link:hover {
                background-color: rgba(255, 255, 255, 0.11);
                color: #FFFFFF;
            }
            body.iec-admin-theme .iec-sidebar-link.active {
                background-color: #C4E8D0;
                color: #064E3B;
                font-weight: 700;
            }
            body.iec-admin-theme .iec-sidebar-link.active i {
                color: #064E3B;
            }
            body.iec-admin-theme .iec-sidebar-badge {
                background-color: #F59E0B;
                color: #132A1F;
            }
            body.iec-admin-theme .iec-sidebar hr,
            body.iec-admin-theme #mobileSidebar hr {
                border-color: rgba(255, 255, 255, 0.16) !important;
            }
            body.iec-admin-theme .iec-sidebar-link.text-danger {
                color: #FB923C !important;
            }
            body.iec-admin-theme .iec-sidebar-link.text-danger i {
                color: #FB923C !important;
            }
            body.iec-admin-theme .iec-sidebar-link.text-danger:hover {
                background-color: rgba(251, 146, 60, 0.16);
                color: #FDBA74 !important;
            }
            body.iec-admin-theme .iec-admin-london-art {
                position: absolute;
                left: 0;
                right: 0;
                bottom: 0;
                pointer-events: none;
                z-index: 1;
                opacity: 0.22;
                line-height: 0;
            }
            body.iec-admin-theme .iec-admin-london-art svg {
                width: 100%;
                height: auto;
                display: block;
            }
            body.iec-admin-theme #mobileSidebar .offcanvas-header {
                border-bottom-color: rgba(255, 255, 255, 0.14) !important;
                color: #FFFFFF;
                position: relative;
                z-index: 2;
            }
            body.iec-admin-theme #mobileSidebar .offcanvas-body {
                position: relative;
                z-index: 2;
            }
            body.iec-admin-theme #mobileSidebar .btn-close {
                filter: invert(1) grayscale(100%) brightness(200%);
            }
            @media (min-width: 992px) {
                body.iec-admin-theme .iec-navbar {
                    margin-left: 242px;
                    background-color: #F6FAF7;
                    border-bottom: none;
                    min-height: 64px;
                    padding: 0.65rem 1.75rem 0.25rem;
                    position: sticky;
                    top: 0;
                    z-index: 1020;
                }
                body.iec-admin-theme .iec-navbar .iec-brand {
                    display: none;
                }
                body.iec-admin-theme .iec-app-shell {
                    margin-left: 242px;
                    min-height: calc(100vh - 64px);
                }
                body.iec-admin-theme .iec-main {
                    padding: 12px 28px 44px;
                    max-width: 100%;
                    width: 100%;
                    margin: 0;
                }
            }
            @media (max-width: 991.98px) {
                body.iec-admin-theme .iec-sidebar {
                    display: none !important;
                }
                body.iec-admin-theme #mobileSidebar {
                    position: fixed !important;
                }
                body.iec-admin-theme .iec-app-shell {
                    display: block;
                    margin-left: 0;
                    min-height: auto;
                }
                body.iec-admin-theme .iec-main {
                    padding: 14px 14px 28px !important;
                    margin-top: 0 !important;
                }
                body.iec-admin-theme .iec-navbar {
                    background-color: #FFFFFF;
                    border-bottom: 2px solid #06523A;
                }
            }
            .iec-admin-search {
                position: relative;
                width: 320px;
                max-width: 100%;
            }
            .iec-admin-search input {
                width: 100%;
                border: 1px solid #DCE8E1;
                border-radius: 999px;
                padding: 0.45rem 3.5rem 0.45rem 2.3rem;
                font-size: 0.85rem;
                background-color: #FFFFFF;
                color: #132A1F;
            }
            .iec-admin-search input:focus {
                outline: none;
                border-color: #097A4A;
                background-color: #FFFFFF;
                box-shadow: 0 0 0 3px rgba(9, 122, 74, 0.1);
            }
            .iec-admin-search .bi-search {
                position: absolute;
                left: 0.85rem;
                top: 50%;
                transform: translateY(-50%);
                color: #64748B;
                font-size: 0.85rem;
                pointer-events: none;
            }
            .iec-admin-search-kbd {
                position: absolute;
                right: 0.7rem;
                top: 50%;
                transform: translateY(-50%);
                font-size: 0.68rem;
                font-weight: 700;
                color: #64748B;
                background: #F4FAF6;
                border: 1px solid #DCE8E1;
                border-radius: 6px;
                padding: 1px 6px;
                pointer-events: none;
            }
        </style>
    @elseif(Auth::check() && Auth::user()->hasRole('Siswa'))
        <style>
            body.iec-siswa-theme {
                background-color: #F6FAF7;
            }
            body.iec-siswa-theme .iec-sidebar,
            body.iec-siswa-theme #mobileSidebar {
                background: linear-gradient(180deg, #06523A 0%, #053F2D 68%, #043425 100%);
                border-right: none;
                color: #FFFFFF;
                overflow: hidden;
            }
            body.iec-siswa-theme .iec-sidebar {
                width: 242px;
                padding: 20px 14px 16px;
                min-height: 100vh;
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                z-index: 1040;
                overflow-y: auto;
            }
            body.iec-siswa-theme .iec-sidebar-brand {
                display: flex;
                align-items: center;
                gap: 11px;
                padding: 4px 8px 18px;
                margin-bottom: 10px;
                text-decoration: none;
                color: #FFFFFF;
                position: relative;
                z-index: 2;
            }
            body.iec-siswa-theme .iec-sidebar-brand img {
                width: 44px;
                height: 44px;
                border-radius: 50%;
                background: #FFFFFF;
                padding: 2px;
                object-fit: cover;
                flex-shrink: 0;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
            }
            body.iec-siswa-theme .iec-sidebar-brand-title {
                font-size: 1.35rem;
                font-weight: 800;
                line-height: 1.05;
                letter-spacing: 0.01em;
                color: #FFFFFF;
            }
            body.iec-siswa-theme .iec-sidebar-brand-sub {
                font-size: 0.72rem;
                font-weight: 500;
                line-height: 1.25;
                color: rgba(236, 253, 245, 0.86);
                margin-top: 2px;
            }
            body.iec-siswa-theme .iec-sidebar-nav {
                display: flex;
                flex-direction: column;
                gap: 6px;
                position: relative;
                z-index: 2;
            }
            body.iec-siswa-theme .iec-sidebar-link {
                color: rgba(255, 255, 255, 0.92);
                border-radius: 12px;
                padding: 11px 14px;
                font-size: 0.94rem;
                font-weight: 500;
                min-height: 45px;
            }
            body.iec-siswa-theme .iec-sidebar-link i {
                color: rgba(255, 255, 255, 0.9);
                font-size: 1.12rem;
            }
            body.iec-siswa-theme .iec-sidebar-link:hover {
                background-color: rgba(255, 255, 255, 0.12);
                color: #FFFFFF;
            }
            body.iec-siswa-theme .iec-sidebar-link.active {
                background-color: #BFE5CC;
                color: #064E3B;
                font-weight: 700;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }
            body.iec-siswa-theme .iec-sidebar-link.active i {
                color: #064E3B;
            }
            body.iec-siswa-theme .iec-sidebar-badge {
                background-color: #F59E0B;
                color: #132A1F;
            }
            body.iec-siswa-theme .iec-sidebar-link.iec-siswa-logout {
                color: #FB923C;
                margin-top: 10px;
            }
            body.iec-siswa-theme .iec-sidebar-link.iec-siswa-logout i {
                color: #FB923C;
            }
            body.iec-siswa-theme .iec-sidebar-link.iec-siswa-logout:hover {
                background-color: rgba(251, 146, 60, 0.15);
                color: #FDBA74;
            }
            body.iec-siswa-theme .iec-siswa-london-art {
                position: absolute;
                left: 0;
                right: 0;
                bottom: 0;
                pointer-events: none;
                z-index: 1;
                opacity: 0.24;
                line-height: 0;
            }
            body.iec-siswa-theme .iec-siswa-london-art svg {
                width: 100%;
                height: auto;
                display: block;
            }
            body.iec-siswa-theme #mobileSidebar .offcanvas-header {
                border-bottom: 1px solid rgba(255, 255, 255, 0.14) !important;
                color: #FFFFFF;
                position: relative;
                z-index: 2;
            }
            body.iec-siswa-theme #mobileSidebar .offcanvas-body {
                position: relative;
                z-index: 2;
                padding: 14px;
            }
            body.iec-siswa-theme #mobileSidebar .btn-close {
                filter: invert(1) grayscale(100%) brightness(200%);
            }
            /* Header kanan bersih menyatu dengan kanvas pada desktop */
            @media (min-width: 992px) {
                body.iec-siswa-theme .iec-navbar {
                    margin-left: 242px;
                    background-color: #F6FAF7;
                    border-bottom: none;
                    min-height: 60px;
                    padding: 0.65rem 2rem 0.25rem;
                    position: sticky;
                    top: 0;
                    z-index: 1020;
                }
                body.iec-siswa-theme .iec-navbar .iec-brand {
                    display: none;
                }
                body.iec-siswa-theme .iec-app-shell {
                    margin-left: 242px;
                    min-height: calc(100vh - 52px);
                }
                body.iec-siswa-theme .iec-main {
                    padding: 10px 28px 44px;
                    max-width: 100%;
                    width: 100%;
                    margin: 0;
                }
            }
            body.iec-siswa-theme .iec-role-pill {
                background: #FFFFFF;
                border: 1px solid #DCE8E1;
                color: #132A1F;
                font-weight: 600;
                padding: 7px 14px;
                border-radius: 999px;
                box-shadow: 0 1px 4px rgba(19, 42, 31, 0.04);
            }
            body.iec-siswa-theme .iec-role-pill:hover {
                border-color: #097A4A;
                color: #097A4A;
            }
            @media (max-width: 991.98px) {
                body.iec-siswa-theme .iec-sidebar {
                    display: none !important;
                }
                body.iec-siswa-theme #mobileSidebar {
                    position: fixed !important;
                }
                body.iec-siswa-theme .iec-app-shell {
                    display: block;
                    margin-left: 0;
                    min-height: auto;
                }
                body.iec-siswa-theme .iec-main {
                    padding: 14px 14px 28px !important;
                    margin-top: 0 !important;
                }
                body.iec-siswa-theme .iec-navbar {
                    background-color: #FFFFFF;
                    border-bottom: 2px solid #06523A;
                }
            }
        </style>
    @elseif(Auth::check() && Auth::user()->hasRole('Owner'))
        <style>
            body.iec-owner-theme {
                background-color: #F6FAF7;
            }
            body.iec-owner-theme .iec-sidebar,
            body.iec-owner-theme #mobileSidebar {
                background: linear-gradient(180deg, #06523A 0%, #053F2D 70%, #043425 100%);
                border-right: none;
                color: #FFFFFF;
                overflow: hidden;
            }
            body.iec-owner-theme .iec-sidebar {
                width: 242px;
                padding: 20px 14px 16px;
                min-height: 100vh;
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                z-index: 1040;
                overflow-y: auto;
            }
            body.iec-owner-theme .iec-sidebar-brand {
                display: flex;
                align-items: center;
                gap: 11px;
                padding: 4px 8px 16px;
                margin-bottom: 6px;
                text-decoration: none;
                color: #FFFFFF;
                position: relative;
                z-index: 2;
            }
            body.iec-owner-theme .iec-sidebar-brand img {
                width: 42px;
                height: 42px;
                border-radius: 50%;
                background: #FFFFFF;
                padding: 2px;
                object-fit: cover;
                flex-shrink: 0;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
            }
            body.iec-owner-theme .iec-sidebar-brand-title {
                font-size: 1.3rem;
                font-weight: 800;
                line-height: 1.05;
                color: #FFFFFF;
            }
            body.iec-owner-theme .iec-sidebar-brand-sub {
                font-size: 0.7rem;
                font-weight: 500;
                line-height: 1.25;
                color: rgba(236, 253, 245, 0.86);
                margin-top: 2px;
            }
            body.iec-owner-theme .iec-sidebar-nav {
                display: flex;
                flex-direction: column;
                gap: 3px;
                position: relative;
                z-index: 2;
            }
            body.iec-owner-theme .iec-sidebar-group {
                font-size: 0.7rem;
                font-weight: 700;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: rgba(209, 250, 229, 0.65);
                padding: 12px 12px 4px;
            }
            body.iec-owner-theme .iec-sidebar-link {
                color: rgba(236, 253, 245, 0.92);
                border-radius: 11px;
                padding: 9px 12px;
                font-size: 0.87rem;
                font-weight: 500;
                min-height: 40px;
                transition: background-color 0.16s ease, color 0.16s ease;
            }
            body.iec-owner-theme .iec-sidebar-link i {
                color: rgba(209, 250, 229, 0.88);
                font-size: 1.02rem;
            }
            body.iec-owner-theme .iec-sidebar-link:hover {
                background-color: rgba(255, 255, 255, 0.11);
                color: #FFFFFF;
            }
            body.iec-owner-theme .iec-sidebar-link.active {
                background-color: #C4E8D0;
                color: #064E3B;
                font-weight: 700;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }
            body.iec-owner-theme .iec-sidebar-link.active i {
                color: #064E3B;
            }
            body.iec-owner-theme .iec-sidebar-badge {
                background-color: #F59E0B;
                color: #132A1F;
                font-size: 0.74rem;
            }
            body.iec-owner-theme .iec-sidebar hr,
            body.iec-owner-theme #mobileSidebar hr {
                border-color: rgba(255, 255, 255, 0.16) !important;
            }
            body.iec-owner-theme .iec-sidebar-link.text-danger {
                color: #FB923C !important;
            }
            body.iec-owner-theme .iec-sidebar-link.text-danger i {
                color: #FB923C !important;
            }
            body.iec-owner-theme .iec-sidebar-link.text-danger:hover {
                background-color: rgba(251, 146, 60, 0.16);
                color: #FDBA74 !important;
            }
            body.iec-owner-theme .iec-owner-london-art {
                position: absolute;
                left: 0;
                right: 0;
                bottom: 0;
                pointer-events: none;
                z-index: 1;
                opacity: 0.2;
                line-height: 0;
            }
            body.iec-owner-theme .iec-owner-london-art svg {
                width: 100%;
                height: auto;
                display: block;
            }
            body.iec-owner-theme #mobileSidebar .offcanvas-header {
                border-bottom: 1px solid rgba(255, 255, 255, 0.14) !important;
                color: #FFFFFF;
                position: relative;
                z-index: 2;
            }
            body.iec-owner-theme #mobileSidebar .offcanvas-body {
                position: relative;
                z-index: 2;
                padding: 14px;
            }
            body.iec-owner-theme #mobileSidebar .btn-close {
                filter: invert(1) grayscale(100%) brightness(200%);
            }
            body.iec-owner-theme .iec-role-pill {
                background: #FFFFFF;
                border: 1px solid #DCE8E1;
                color: #132A1F;
                font-weight: 600;
                padding: 7px 14px;
                border-radius: 999px;
                box-shadow: 0 1px 4px rgba(19, 42, 31, 0.04);
            }
            body.iec-owner-theme .iec-role-pill:hover {
                border-color: #097A4A;
                color: #097A4A;
            }
            @media (min-width: 992px) {
                body.iec-owner-theme .iec-navbar {
                    margin-left: 242px;
                    background-color: #F6FAF7;
                    border-bottom: none;
                    min-height: 60px;
                    padding: 0.6rem 1.75rem 0.2rem;
                    position: sticky;
                    top: 0;
                    z-index: 1020;
                }
                body.iec-owner-theme .iec-navbar .iec-brand {
                    display: none;
                }
                body.iec-owner-theme .iec-app-shell {
                    margin-left: 242px;
                    min-height: calc(100vh - 60px);
                }
                body.iec-owner-theme .iec-main {
                    padding: 10px 28px 42px;
                    max-width: 100%;
                    width: 100%;
                    min-width: 0;
                    margin: 0;
                }
            }
            @media (max-width: 991.98px) {
                body.iec-owner-theme .iec-sidebar {
                    display: none !important;
                }
                body.iec-owner-theme #mobileSidebar {
                    position: fixed !important;
                }
                body.iec-owner-theme .iec-app-shell {
                    display: block;
                    margin-left: 0;
                    min-height: auto;
                }
                body.iec-owner-theme .iec-main {
                    padding: 14px 14px 28px !important;
                    margin-top: 0 !important;
                }
                body.iec-owner-theme .iec-navbar {
                    background-color: #FFFFFF;
                    border-bottom: 2px solid #06523A;
                }
            }
        </style>
    @endif
    @stack('styles')
</head>
<body class="{{ Auth::check() && Auth::user()->hasRole('Admin') ? 'iec-admin-theme' : (Auth::check() && Auth::user()->hasRole('Siswa') ? 'iec-siswa-theme' : (Auth::check() && Auth::user()->hasRole('Owner') ? 'iec-owner-theme' : '')) }}">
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

            @php
                $isSiswaRole = Auth::check() && Auth::user()->hasRole('Siswa');
                $bellCount = $isSiswaRole
                    ? (int) ($sidebarBadges['siswa_notifikasi'] ?? 0)
                    : (int) ($adminPlacementToastCount ?? 0);
            @endphp

            <div class="d-flex align-items-center gap-2 pe-1">
                @if(Auth::check() && Auth::user()->hasRole('Admin'))
                    <form action="{{ route('admin.calon-siswa') }}" method="GET" class="iec-admin-search d-none d-md-block m-0">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input
                            type="search"
                            id="iecAdminQuickSearch"
                            name="search"
                            value="{{ request()->routeIs('admin.calon-siswa') ? request('search') : '' }}"
                            placeholder="Cari siswa, WA, atau kelas..."
                            aria-label="Cari calon siswa"
                        >
                        <span class="iec-admin-search-kbd">Ctrl+K</span>
                    </form>
                @endif
                <!-- Ikon Lonceng Notifikasi di Bagian Atas -->
                <div class="dropdown">
                    <button
                        class="btn btn-light position-relative d-inline-flex align-items-center justify-content-center border"
                        type="button"
                        id="iecNotifBellBtn"
                        data-bs-toggle="dropdown"
                        data-bs-auto-close="outside"
                        aria-expanded="false"
                        aria-label="Notifikasi"
                        style="width: 38px; height: 38px; border-radius: 999px; border-color: #DCE8E1 !important; color: #162E24;"
                    >
                        <i class="bi bi-bell{{ $bellCount > 0 ? '-fill text-iec' : '' }}" style="font-size: 1.05rem;" aria-hidden="true"></i>
                        @if($bellCount > 0)
                            <span
                                class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                style="font-size: 0.66rem; padding: 0.25em 0.48em;"
                            >
                                {{ $bellCount > 99 ? '99+' : $bellCount }}
                            </span>
                        @endif
                    </button>

                    <div class="dropdown-menu dropdown-menu-end shadow-lg border p-0" aria-labelledby="iecNotifBellBtn" style="width: 360px; max-width: calc(100vw - 24px); border-radius: 14px; overflow: hidden;">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom" style="background: #F4FAF6;">
                            <span class="fw-bold text-iec" style="font-size: 0.88rem;">
                                <i class="bi bi-bell-fill me-1" aria-hidden="true"></i>Notifikasi
                            </span>
                            @if($bellCount > 0)
                                <span class="badge bg-success-subtle text-success">{{ $bellCount }} belum dibaca</span>
                            @endif
                        </div>

                        <div class="p-3 d-flex flex-column gap-2" style="max-height: 380px; overflow-y: auto;">
                            @if($isSiswaRole)
                                @forelse($siswaHeaderNotifications ?? collect() as $notif)
                                    @php
                                        $isUnread = !$notif->status_baca;
                                    @endphp
                                    <div class="p-2 rounded-3 border" style="background: {{ $isUnread ? '#F2FAF5' : '#FFFFFF' }}; border-color: {{ $isUnread ? '#B7DFC8' : '#E5ECE8' }} !important;">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div class="fw-bold text-dark" style="font-size: 0.84rem; line-height: 1.3;">
                                                @if($isUnread)
                                                    <span class="d-inline-block rounded-circle bg-success me-1" style="width: 7px; height: 7px; vertical-align: middle;"></span>
                                                @endif
                                                {{ $notif->judul }}
                                            </div>
                                            <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">{{ $notif->jenis_notifikasi }}</span>
                                        </div>
                                        <p class="mb-2 text-iec-secondary" style="font-size: 0.8rem; line-height: 1.45;">{{ $notif->pesan }}</p>
                                        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                            <span class="text-iec-muted" style="font-size: 0.72rem;">
                                                {{ $notif->tanggal_kirim ? \Carbon\Carbon::parse($notif->tanggal_kirim)->format('d M Y, H:i') . ' WITA' : '' }}
                                            </span>
                                            <div class="d-flex align-items-center gap-1">
                                                @if($notif->jenis_notifikasi === 'Penempatan')
                                                    <a href="{{ route('siswa.penawaran-jadwal') }}" class="btn btn-sm btn-iec py-0 px-2" style="font-size: 0.72rem;">Konfirmasi</a>
                                                @endif
                                                @if($isUnread)
                                                    <form action="{{ route('siswa.notifikasi.baca', $notif->id) }}" method="POST" class="m-0">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-iec-outline py-0 px-2" style="font-size: 0.72rem;">Tandai dibaca</button>
                                                    </form>
                                                @else
                                                    <span class="text-iec-muted" style="font-size: 0.72rem;">Sudah dibaca</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center text-iec-muted py-3" style="font-size: 0.84rem;">
                                        <i class="bi bi-bell-slash d-block fs-4 mb-1" aria-hidden="true"></i>
                                        Belum ada notifikasi saat ini.
                                    </div>
                                @endforelse
                            @elseif(!empty($adminPlacementToastCount) && $adminPlacementToastCount > 0)
                                <div class="p-2 rounded-3 border" style="background: #FFFDF5; border-color: #F3E0A3 !important;">
                                    <div class="fw-bold text-dark mb-1" style="font-size: 0.86rem;">
                                        <i class="bi bi-info-circle-fill text-iec-amber me-1" aria-hidden="true"></i>Penempatan Owner Baru
                                    </div>
                                    <p class="mb-2 text-iec-secondary" style="font-size: 0.82rem; line-height: 1.5;">
                                        <strong>{{ $adminPlacementToastCount }} siswa baru ditetapkan Owner dan menunggu pembayaran DP.</strong>
                                    </p>
                                    <a href="{{ route('admin.verifikasi-pembayaran') }}" class="btn btn-sm btn-iec w-100" style="font-size: 0.78rem;">Buka Verifikasi Pembayaran</a>
                                </div>
                            @else
                                <div class="text-center text-iec-muted py-3" style="font-size: 0.84rem;">
                                    <i class="bi bi-bell-slash d-block fs-4 mb-1" aria-hidden="true"></i>
                                    Belum ada notifikasi baru saat ini.
                                </div>
                            @endif
                        </div>

                        @if($isSiswaRole)
                            <div class="border-top text-center py-2" style="background: #FAFDFB;">
                                <a href="{{ route('siswa.notifikasi') }}" class="text-iec fw-semibold text-decoration-none" style="font-size: 0.82rem;">
                                    Lihat Semua Notifikasi
                                </a>
                            </div>
                        @elseif(Auth::check() && Auth::user()->hasRole('Admin'))
                            <div class="border-top d-flex justify-content-between align-items-center px-3 py-2 gap-2" style="background: #FAFDFB;">
                                <a href="{{ route('admin.riwayat-whatsapp') }}" class="text-iec fw-semibold text-decoration-none" style="font-size: 0.82rem;">
                                    Lihat Semua Notifikasi
                                </a>
                                <a href="{{ route('admin.riwayat-whatsapp') }}" class="btn btn-sm btn-iec-outline py-0 px-2" style="font-size: 0.76rem;">
                                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Riwayat WhatsApp
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Menu Profil Pengguna -->
                <div class="dropdown">
                    <a class="iec-role-pill dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun pengguna">
                        <i class="bi bi-person-circle" aria-hidden="true"></i>
                        <span class="text-truncate" style="max-width: 165px;">
                            @if($isSiswaRole)
                                {{ Auth::user()->name ?? 'Siswa' }}
                            @else
                                @yield('role_label', 'Pengguna')
                            @endif
                        </span>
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
                            <a class="dropdown-item" href="{{ route('account.settings') }}">
                                <i class="bi bi-person-gear me-2 text-iec" aria-hidden="true"></i>Pengaturan Akun, Email &amp; WhatsApp
                            </a>
                        </li>
                        @if(Auth::check() && Auth::user()->hasRole('Owner'))
                            <li>
                                <a class="dropdown-item" href="{{ route('owner.admins.index') }}">
                                    <i class="bi bi-people me-2 text-iec" aria-hidden="true"></i>Kelola Akun Admin
                                </a>
                            </li>
                        @endif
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
        </div>
    </nav>

    <!-- Mobile Sidebar Offcanvas -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel" style="width: min(280px, 84vw);">
        <div class="offcanvas-header border-bottom">
            <div class="d-flex align-items-center gap-2 pe-1">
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

    <!-- Notifikasi dipindahkan ke ikon lonceng di header atas agar tidak menutupi konten bawah -->

    <!-- Modal Konfirmasi Aksi Penting & Logout (Minimalis — Konsisten Owner, Admin, Siswa) -->
    <div class="modal fade" id="iecConfirmModal" tabindex="-1" aria-labelledby="iecConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 390px; margin-left: auto; margin-right: auto;">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; padding: 1.35rem 1.45rem;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h5 class="modal-title fw-bold mb-0" id="iecConfirmModalLabel" style="font-size: 1.1rem; color: #132A1F;">Konfirmasi Keluar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup" style="font-size: 0.78rem;"></button>
                </div>
                <div class="mb-4" id="iecConfirmModalBody" style="font-size: 0.94rem; color: #475569; line-height: 1.55;">
                    Apakah Anda yakin ingin keluar dari akun IEC?
                </div>
                <div class="d-flex gap-2">
                    <button
                        type="button"
                        class="btn flex-grow-1 fw-semibold"
                        data-bs-dismiss="modal"
                        style="min-height: 44px; border-radius: 10px; background: #FFFFFF; border: 1px solid #CFDAD3; color: #334155; font-size: 0.92rem;"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-iec flex-grow-1 fw-semibold"
                        id="iecConfirmModalProceed"
                        style="min-height: 44px; border-radius: 10px; font-size: 0.92rem;"
                    >
                        Ya, Keluar
                    </button>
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
                        confirmBodyEl.textContent = 'Apakah Anda yakin ingin keluar dari akun IEC?';
                        confirmProceedBtn.textContent = 'Ya, Keluar';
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
                        confirmProceedBtn.textContent = confirmBtn.getAttribute('data-confirm-label') || 'Ya, Lanjutkan';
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

            // 4. Toggle tampilkan/sembunyikan kata sandi di halaman dashboard (Kelola Akun Admin, dll.)
            document.addEventListener('click', function (e) {
                const toggleBtn = e.target.closest('.js-toggle-password');
                if (!toggleBtn) return;
                const targetId = toggleBtn.getAttribute('data-target');
                const input = targetId ? document.getElementById(targetId) : null;
                if (!input) return;

                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                toggleBtn.setAttribute('title', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                const icon = toggleBtn.querySelector('i');
                if (icon) {
                    icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
            });

            // 5. Spinner & nonaktifkan tombol saat form POST dikirim (cegah klik ganda)
            // Shortcut Ctrl+K untuk fokus ke pencarian cepat Admin
            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    const searchInput = document.getElementById('iecAdminQuickSearch');
                    if (searchInput) {
                        e.preventDefault();
                        searchInput.focus();
                        searchInput.select();
                    }
                }
            });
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
