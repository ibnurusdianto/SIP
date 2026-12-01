<!doctype html>
<html lang="id">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Dashboard Admin') | Sistem Informasi Perpustakaan</title>
    <meta name="description" content="Dashboard administrasi Sistem Informasi Perpustakaan untuk pengelolaan data buku, data anggota, peminjaman, dan pengembalian." />

    <script>
      (() => {
        'use strict';
        const root = document.documentElement;
        if (root.getAttribute('data-lte-color-mode') === 'off') {
          return;
        }
        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try {
          stored = localStorage.getItem(STORAGE_KEY);
        } catch {}
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') {
          resolved = stored;
        } else if (authored === 'dark' || authored === 'light') {
          resolved = authored;
        } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
          resolved = 'dark';
        }
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        if (resolved !== authored) {
          root.setAttribute('data-lte-theme-resolved', '');
        }
      })();
    </script>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/adminlte.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/admin-components.css') }}" />
    @stack('styles')
  </head>
  <body class="layout-fixed sidebar-expand-lg sidebar-mini bg-body-tertiary sip-dashboard">
    <a href="#konten-utama" class="skip-link visually-hidden-focusable p-2 bg-primary text-white position-absolute top-0 start-0 z-3">Lewati ke konten utama</a>

    <div class="app-wrapper">
      <nav class="app-header navbar navbar-expand bg-body shadow-xs">
        <div class="container-fluid">
          <ul class="navbar-nav align-items-center">
            <li class="nav-item">
              <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka atau tutup menu samping">
                <i class="bi bi-list fs-4"></i>
              </a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
              <a href="{{ url('/') }}" class="nav-link d-inline-flex align-items-center gap-1">
                <i class="bi bi-house-door" aria-hidden="true"></i>
                <span>Beranda Utama</span>
              </a>
            </li>
          </ul>

          <ul class="navbar-nav ms-auto align-items-center gap-1">
            <li class="nav-item">
              <a class="nav-link" href="#" data-lte-toggle="fullscreen" role="button" aria-label="Alihkan mode layar penuh">
                <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
              </a>
            </li>

            <li class="nav-item dropdown">
              <a class="nav-link" href="#" id="bd-theme" aria-label="Ganti mode tampilan" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-sun-fill" data-lte-theme-icon="light"></i>
                <i class="bi bi-moon-fill d-none" data-lte-theme-icon="dark"></i>
                <i class="bi bi-circle-half d-none" data-lte-theme-icon="auto"></i>
              </a>
              <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="bd-theme">
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="light" aria-pressed="false">
                    <i class="bi bi-sun-fill me-2"></i>
                    Terang
                  </button>
                </li>
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark" aria-pressed="false">
                    <i class="bi bi-moon-fill me-2"></i>
                    Gelap
                  </button>
                </li>
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center active" data-bs-theme-value="auto" aria-pressed="true">
                    <i class="bi bi-circle-half me-2"></i>
                    Otomatis
                  </button>
                </li>
              </ul>
            </li>

            @php
              $currentAdminName = auth()->user()->name ?? 'Hasna';
              $adminInitial = strtoupper(substr($currentAdminName, 0, 1));
            @endphp

            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                @if (auth()->user() && auth()->user()->profile_photo_url)
                  <img src="{{ auth()->user()->profile_photo_url }}" alt="" class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';" />
                  <span class="rounded-circle bg-primary text-white align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 14px; font-weight: bold; display: none;">
                    {{ $adminInitial }}
                  </span>
                @else
                  <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 14px; font-weight: bold;">
                    {{ $adminInitial }}
                  </span>
                @endif
                <span class="d-none d-md-inline fw-semibold text-truncate" style="max-width: 150px;">
                  {{ $currentAdminName }}
                </span>
              </a>
              <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end shadow-sm">
                <li class="user-header text-bg-primary p-3 text-center">
                  @if (auth()->user() && auth()->user()->profile_photo_url)
                    <img src="{{ auth()->user()->profile_photo_url }}" alt="" class="rounded-circle bg-white shadow-sm mb-2 mx-auto d-block" style="width: 60px; height: 60px; object-fit: cover;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';" />
                    <span class="rounded-circle bg-white text-primary shadow-sm mb-2 mx-auto align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 24px; font-weight: bold; display: none;">
                      {{ $adminInitial }}
                    </span>
                  @else
                    <span class="rounded-circle bg-white text-primary shadow-sm mb-2 mx-auto d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">
                      {{ $adminInitial }}
                    </span>
                  @endif
                  <p class="mb-0 fw-bold fs-6">{{ $currentAdminName }}</p>
                  <p class="small text-white-50 mb-0">Administrator Perpustakaan</p>
                </li>
                <li class="user-body p-3">
                  <div class="d-flex justify-content-between align-items-center mb-2 small">
                    <span class="text-secondary">Peran Akun:</span>
                    <span class="badge text-bg-primary">Admin</span>
                  </div>
                  <div class="d-flex justify-content-between align-items-center small">
                    <span class="text-secondary">Hak Akses:</span>
                    <span class="fw-semibold">Penuh (Katalog & Transaksi)</span>
                  </div>
                </li>
                <li class="user-footer p-2 bg-body-tertiary d-flex justify-content-between align-items-center gap-1">
                  <a href="{{ route('admin.profile.edit') }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-person-gear me-1"></i>Profil Saya
                  </a>
                  <a href="{{ url('/') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-house me-1"></i>Beranda
                  </a>
                  <form action="{{ route('logout') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                      <i class="bi bi-box-arrow-right me-1"></i>Keluar
                    </button>
                  </form>
                </li>
              </ul>
            </li>
          </ul>
        </div>
      </nav>

      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <div class="sidebar-brand sip-sidebar-brand border-bottom border-secondary border-opacity-25">
          <a href="{{ route('admin.dashboard') }}" class="brand-link sip-brand-link d-flex align-items-center text-decoration-none" aria-label="SIP Perpustakaan — Dashboard Admin">
            <span class="sip-brand-icon d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-3 flex-shrink-0" aria-hidden="true">
              <i class="bi bi-book-half"></i>
            </span>
            <div class="brand-text sip-brand-text d-flex flex-column text-start">
              <span class="sip-brand-title fw-bold text-white lh-1">SIP Perpustakaan</span>
              <span class="sip-brand-subtitle text-white-50 lh-sm">Panel Admin</span>
            </div>
          </a>
        </div>

        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Navigasi Menu Samping">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">
              <li class="nav-header text-uppercase fs-8 text-secondary px-3 py-1" style="font-size: 0.75rem;">Menu Utama</li>

              <li class="nav-item">
                <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-speedometer2"></i>
                  <p>Dashboard</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="{{ route('admin.buku.index') }}" class="nav-link {{ request()->routeIs('admin.buku.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-journal-bookmark"></i>
                  <p>Kelola Buku</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="{{ route('admin.kategori.index') }}" class="nav-link {{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-tags"></i>
                  <p>Kelola Kategori</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="{{ route('admin.anggota.index') }}" class="nav-link {{ request()->routeIs('admin.anggota.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-people"></i>
                  <p>Kelola Anggota</p>
                </a>
              </li>

              @if (auth()->user() && auth()->user()->isAdmin())
                <li class="nav-item">
                  <a href="{{ route('admin.admins.index') }}" class="nav-link {{ request()->routeIs('admin.admins.*') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-person-badge"></i>
                    <p>Data Admin</p>
                  </a>
                </li>
              @endif

              <li class="nav-item">
                <a href="{{ route('admin.peminjaman.index') }}" class="nav-link {{ request()->routeIs('admin.peminjaman.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-arrow-left-right"></i>
                  <p>Peminjaman Buku</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="{{ route('admin.pengembalian.index') }}" class="nav-link {{ request()->routeIs('admin.pengembalian.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-box-arrow-in-left"></i>
                  <p>Pengembalian Buku</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="{{ route('admin.denda.index') }}" class="nav-link {{ request()->routeIs('admin.denda.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-cash-coin"></i>
                  <p>Denda &amp; Pembayaran</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="{{ route('admin.laporan.index') }}" class="nav-link {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-file-earmark-bar-graph"></i>
                  <p>Laporan Peminjaman</p>
                </a>
              </li>

              <li class="nav-header text-uppercase fs-8 text-secondary px-3 py-1 mt-2" style="font-size: 0.75rem;">Pengaturan Sistem</li>

              <li class="nav-item">
                <a href="{{ route('admin.pengaturan.edit') }}" class="nav-link {{ request()->routeIs('admin.pengaturan.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-sliders"></i>
                  <p>Pengaturan Peminjaman</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="{{ route('admin.profile.edit') }}" class="nav-link {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-person-gear"></i>
                  <p>Profil Saya</p>
                </a>
              </li>

              <li class="nav-header text-uppercase fs-8 text-secondary px-3 py-1 mt-2" style="font-size: 0.75rem;">Portal Akses</li>

              <li class="nav-item">
                <a href="{{ url('/') }}" class="nav-link">
                  <i class="nav-icon bi bi-house"></i>
                  <p>Halaman Utama</p>
                </a>
              </li>
            </ul>
          </nav>
        </div>
      </aside>

      <main class="app-main" id="konten-utama" tabindex="-1">
        <div class="app-content-header py-3 border-bottom mb-3">
          <div class="container-fluid">
            <div class="row align-items-center gy-2">
              <div class="col-12 col-md-7">
                <h1 class="mb-1 fs-3 fw-bold text-body">@yield('page_title', 'Dashboard Admin')</h1>
                <p class="text-secondary mb-0">@yield('page_subtitle', 'Sistem Informasi Perpustakaan')</p>
              </div>
              <div class="col-12 col-md-5">
                <nav aria-label="Breadcrumb">
                  <ol class="breadcrumb float-md-end mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    @yield('breadcrumbs')
                  </ol>
                </nav>
              </div>
            </div>
          </div>
        </div>

        <div class="app-content">
          <div class="container-fluid">
            @if (session('success'))
              <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-3" role="alert">
                <i class="bi bi-check-circle-fill fs-5 me-2" aria-hidden="true"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
              </div>
            @endif

            @if (session('info'))
              <div class="alert alert-info alert-dismissible fade show d-flex align-items-center mb-3" role="alert">
                <i class="bi bi-info-circle-fill fs-5 me-2" aria-hidden="true"></i>
                <div>{{ session('info') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
              </div>
            @endif

            @if (session('error'))
              <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2" aria-hidden="true"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
              </div>
            @endif

            @if ($errors->any())
              <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon me-1"></i> Terdapat kesalahan pada formulir:</div>
                <ul class="mb-0 small ps-3">
                  @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                  @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
              </div>
            @endif

            @yield('content')
          </div>
        </div>
      </main>

      <footer class="app-footer">
        <div class="float-end d-none d-sm-inline small text-secondary">
          Sistem Informasi Perpustakaan
        </div>
        <div class="small text-secondary">
          Hak Cipta &copy; {{ date('Y') }} <strong>Sistem Informasi Perpustakaan</strong>.
        </div>
      </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="{{ asset('js/adminlte.js') }}"></script>

    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector('.sidebar-wrapper');
        const isMobile = window.innerWidth <= 992;
        if (sidebarWrapper && typeof OverlayScrollbarsGlobal !== 'undefined' && OverlayScrollbarsGlobal.OverlayScrollbars && !isMobile) {
          OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
              theme: 'os-theme-light',
              autoHide: 'leave',
              clickScroll: true,
            },
          });
        }
      });
    </script>
    @stack('scripts')
  </body>
</html>
