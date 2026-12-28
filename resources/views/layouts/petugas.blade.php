<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#143326">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Petugas Pos | Gunung Talang')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/talang.css') }}">
    @livewireStyles
    @stack('styles')
</head>
<body class="has-tabbar">
    <div id="petugas-shell" class="gt-petugas-shell"
        @if (Route::has('petugas.sos.polling')) data-sos-polling-url="{{ route('petugas.sos.polling') }}" @endif>

        {{-- Top bar mobile (< lg) membuka sidebar sebagai offcanvas --}}
        <header class="d-lg-none d-flex align-items-center justify-content-between px-3 py-2 gt-sidebar shadow-sm sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarPetugas" aria-controls="sidebarPetugas" aria-label="Buka menu petugas">
                    &#9776;
                </button>
                <a class="text-white text-decoration-none fw-semibold" href="{{ Route::has('petugas.dashboard') ? route('petugas.dashboard') : url('/') }}">
                    Panel Petugas Pos
                </a>
            </div>
            @if (Route::has('petugas.sos.index'))
                <a href="{{ route('petugas.sos.index') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 text-warning small fw-semibold">
                    <span>SOS</span>
                    <span class="gt-badge gt-badge-darurat d-none" data-sos-sidebar-badge>0</span>
                </a>
            @endif
        </header>

        {{-- Sidebar hijau gelap: offcanvas di mobile, sticky collapsible di desktop (>= lg) --}}
        <aside id="sidebarPetugas" class="offcanvas-lg offcanvas-start gt-sidebar gt-sidebar-desktop d-flex flex-column" tabindex="-1" aria-labelledby="sidebarPetugasLabel">
            <div class="d-flex align-items-center justify-content-between p-3 border-bottom border-white border-opacity-10">
                <a id="sidebarPetugasLabel" class="text-white text-decoration-none fw-bold gt-sidebar-label" href="{{ Route::has('petugas.dashboard') ? route('petugas.dashboard') : url('/') }}">
                    Panel Petugas Pos
                    <div class="small fw-normal gt-text-on-pine">Gunung Talang</div>
                </a>
                <button type="button" id="btn-toggle-sidebar" class="btn btn-outline-light btn-sm d-none d-lg-inline-flex" aria-expanded="true" aria-label="Ciutkan atau lebarkan sidebar" title="Ciutkan sidebar">
                    &#9776;
                </button>
                <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebarPetugas" aria-label="Tutup menu"></button>
            </div>

            <nav class="p-2 flex-grow-1 overflow-auto" aria-label="Navigasi Panel Petugas">
                <div class="gt-sidebar-group">Utama</div>
                <ul class="list-unstyled mb-2 d-flex flex-column gap-1">
                    @if (Route::has('petugas.dashboard'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.dashboard') ? 'active' : '' }}" href="{{ route('petugas.dashboard') }}" title="Dashboard">
                                <span class="gt-sidebar-link-main">
                                    @include('partials.icon', ['name' => 'dashboard'])
                                    <span class="gt-sidebar-label">Dashboard</span>
                                </span>
                            </a>
                        </li>
                    @endif
                    @if (Route::has('petugas.sos.index'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.sos.*') ? 'active' : '' }}" href="{{ route('petugas.sos.index') }}" title="Laporan SOS">
                                <span class="gt-sidebar-link-main text-warning">
                                    @include('partials.icon', ['name' => 'sos'])
                                    <span class="gt-sidebar-label fw-semibold">Laporan SOS</span>
                                </span>
                                <span class="gt-badge gt-badge-darurat d-none" data-sos-sidebar-badge>0</span>
                            </a>
                        </li>
                    @endif
                    @if (Route::has('petugas.scan-qr.index'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.scan-qr.*') ? 'active' : '' }}" href="{{ route('petugas.scan-qr.index') }}" title="Scan QR Pos">
                                <span class="gt-sidebar-link-main">
                                    @include('partials.icon', ['name' => 'qr'])
                                    <span class="gt-sidebar-label">Scan QR Pos</span>
                                </span>
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="gt-sidebar-group">Operasional Jalur</div>
                <ul class="list-unstyled mb-2 d-flex flex-column gap-1">
                    @if (Route::has('petugas.reservasi.index'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.reservasi.*', 'petugas.inventory.*') ? 'active' : '' }}" href="{{ route('petugas.reservasi.index') }}" title="Reservasi">
                                <span class="gt-sidebar-link-main">
                                    @include('partials.icon', ['name' => 'reservasi'])
                                    <span class="gt-sidebar-label">Reservasi</span>
                                </span>
                            </a>
                        </li>
                    @endif
                    @if (Route::has('petugas.dokumen.index'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.dokumen.*') ? 'active' : '' }}" href="{{ route('petugas.dokumen.index') }}" title="Verifikasi Dokumen">
                                <span class="gt-sidebar-link-main">
                                    @include('partials.icon', ['name' => 'dokumen'])
                                    <span class="gt-sidebar-label">Verifikasi Dokumen</span>
                                </span>
                            </a>
                        </li>
                    @endif
                    @if (Route::has('petugas.pembayaran.index'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.pembayaran.*') ? 'active' : '' }}" href="{{ route('petugas.pembayaran.index') }}" title="Pembayaran">
                                <span class="gt-sidebar-link-main">
                                    @include('partials.icon', ['name' => 'pembayaran'])
                                    <span class="gt-sidebar-label">Pembayaran</span>
                                </span>
                            </a>
                        </li>
                    @endif
                    @if (Route::has('petugas.pembatalan.index'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.pembatalan.*') ? 'active' : '' }}" href="{{ route('petugas.pembatalan.index') }}" title="Pembatalan">
                                <span class="gt-sidebar-link-main">
                                    @include('partials.icon', ['name' => 'pembatalan'])
                                    <span class="gt-sidebar-label">Pembatalan</span>
                                </span>
                            </a>
                        </li>
                    @endif
                    @if (Route::has('petugas.kuota.index'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.kuota.*') ? 'active' : '' }}" href="{{ route('petugas.kuota.index') }}" title="Kuota Jalur">
                                <span class="gt-sidebar-link-main">
                                    @include('partials.icon', ['name' => 'kuota'])
                                    <span class="gt-sidebar-label">Kuota Jalur</span>
                                </span>
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="gt-sidebar-group">Lintas Basecamp</div>
                <ul class="list-unstyled mb-0 d-flex flex-column gap-1">
                    @if (Route::has('petugas.cuaca.index'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.cuaca.*') ? 'active' : '' }}" href="{{ route('petugas.cuaca.index') }}" title="Cuaca Manual">
                                <span class="gt-sidebar-link-main">
                                    @include('partials.icon', ['name' => 'cuaca'])
                                    <span class="gt-sidebar-label">Cuaca Manual</span>
                                </span>
                            </a>
                        </li>
                    @endif
                    @if (Route::has('petugas.statistik.index'))
                        <li>
                            <a class="gt-sidebar-link {{ request()->routeIs('petugas.statistik.*') ? 'active' : '' }}" href="{{ route('petugas.statistik.index') }}" title="Statistik Kunjungan">
                                <span class="gt-sidebar-link-main">
                                    @include('partials.icon', ['name' => 'statistik'])
                                    <span class="gt-sidebar-label">Statistik Kunjungan</span>
                                </span>
                            </a>
                        </li>
                    @endif
                </ul>
            </nav>

            @auth
                <div class="p-3 border-top border-white border-opacity-10">
                    <div class="gt-sidebar-meta mb-2">
                        <div class="small fw-semibold text-white">{{ auth()->user()->nama }}</div>
                        <div class="small gt-text-on-pine">Jalur {{ auth()->user()->jalur?->nama_jalur ?? '-' }}</div>
                    </div>
                    @if (Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-light btn-sm w-100">Keluar</button>
                        </form>
                    @endif
                </div>
            @endauth
        </aside>

        <div class="gt-petugas-main d-flex flex-column min-vh-100">
            {{-- Context Top Bar & Breadcrumb Desktop (>= lg) --}}
            <div class="gt-petugas-topbar d-none d-lg-flex align-items-center justify-content-between gap-3">
                <nav aria-label="Breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ Route::has('petugas.dashboard') ? route('petugas.dashboard') : url('/') }}" class="text-decoration-none" style="color: var(--gt-pine);">Panel Petugas</a>
                        </li>
                        <li class="breadcrumb-item active text-muted" aria-current="page">@yield('title', 'Dashboard')</li>
                    </ol>
                </nav>
                <div class="d-flex align-items-center gap-2 small">
                    @auth
                        <span class="gt-badge gt-badge-positif">Jalur Tugas: {{ auth()->user()->jalur?->nama_jalur ?? '-' }}</span>
                    @endauth
                    <span class="text-muted gt-num">{{ today()->format('d-m-Y') }} WIB</span>
                </div>
            </div>

            <main class="container-fluid px-3 px-lg-4 py-4 flex-grow-1">
                @include('partials.alerts')
                @yield('content')
            </main>
        </div>
    </div>

    <nav class="gt-tabbar no-print" aria-label="Navigasi cepat petugas">
        @if (Route::has('petugas.dashboard'))
            <a href="{{ route('petugas.dashboard') }}" class="{{ request()->routeIs('petugas.dashboard') ? 'active' : '' }}">
                @include('partials.icon', ['name' => 'dashboard', 'size' => 20])
                <span>Dashboard</span>
            </a>
        @endif
        @if (Route::has('petugas.reservasi.index'))
            <a href="{{ route('petugas.reservasi.index') }}" class="{{ request()->routeIs('petugas.reservasi.*') ? 'active' : '' }}">
                @include('partials.icon', ['name' => 'reservasi', 'size' => 20])
                <span>Reservasi</span>
            </a>
        @endif
        @if (Route::has('petugas.scan-qr.index'))
            <a href="{{ route('petugas.scan-qr.index') }}" class="{{ request()->routeIs('petugas.scan-qr.*') ? 'active' : '' }}">
                @include('partials.icon', ['name' => 'qr', 'size' => 20])
                <span>Scan QR</span>
            </a>
        @endif
        @if (Route::has('petugas.sos.index'))
            <a href="{{ route('petugas.sos.index') }}" class="{{ request()->routeIs('petugas.sos.*') ? 'active' : '' }}">
                @include('partials.icon', ['name' => 'sos', 'size' => 20])
                <span>SOS</span>
                <span class="gt-badge gt-badge-darurat gt-tabbar-badge d-none" data-sos-sidebar-badge>0</span>
            </a>
        @endif
        <button type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarPetugas" aria-controls="sidebarPetugas" aria-label="Buka semua menu petugas">
            @include('partials.icon', ['name' => 'dokumen', 'size' => 20])
            <span>Menu</span>
        </button>
    </nav>

    @include('partials.confirm-modal')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/ui-helpers.js') }}"></script>
    <script src="{{ asset('vendor/lenis/lenis.min.js') }}"></script>
    <script src="{{ asset('js/animasi.js') }}"></script>
    <script src="{{ asset('js/petugas-sidebar.js') }}"></script>
    <script src="{{ asset('js/sos-polling.js') }}"></script>
    @livewireScripts
    @stack('scripts')
</body>
</html>
