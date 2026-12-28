<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#143326">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Reservasi Pendakian Gunung Talang')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/talang.css') }}">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100 @auth @unless (auth()->user()->isPetugas()) has-tabbar @endunless @endauth">
    <nav class="navbar navbar-expand-lg navbar-light gt-navbar-light shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ url('/') }}">
                <span class="d-inline-flex align-items-center justify-content-center rounded" style="width: 30px; height: 30px; background-color: var(--gt-pine); color: #fff;">
                    @include('partials.icon', ['name' => 'rute', 'size' => 17])
                </span>
                <span>Gunung Talang</span>
                <span class="gt-brand-elev gt-num d-none d-sm-inline">2.597 MDPL</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarUtama" aria-controls="navbarUtama" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarUtama">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('beranda') ? 'active' : '' }}" href="{{ route('beranda') }}">Beranda</a>
                    </li>
                    @if (Route::has('panduan.pemesanan'))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('panduan.pemesanan') ? 'active' : '' }}" href="{{ route('panduan.pemesanan') }}">Informasi</a>
                        </li>
                    @endif
                    @guest
                        @if (Route::has('login'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('login') }}">Reservasi</a>
                            </li>
                        @endif
                    @elseif (! auth()->user()->isPetugas())
                        @if (Route::has('pendaki.reservasi.create'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('pendaki.reservasi.create') ? 'active' : '' }}" href="{{ route('pendaki.reservasi.create') }}">Pesan Tiket</a>
                            </li>
                        @endif
                        @if (Route::has('pendaki.dashboard'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('pendaki.dashboard') ? 'active' : '' }}" href="{{ route('pendaki.dashboard') }}">Dashboard</a>
                            </li>
                        @endif
                        @if (Route::has('pendaki.reservasi.index'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('pendaki.reservasi.index', 'pendaki.reservasi.show', 'pendaki.reservasi.etiket', 'pendaki.pembayaran.*', 'pendaki.sos.*') ? 'active' : '' }}" href="{{ route('pendaki.reservasi.index') }}">Riwayat</a>
                            </li>
                        @endif
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('petugas.dashboard') }}">Panel Petugas</a>
                        </li>
                    @endguest
                </ul>
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2 gt-nav-auth">
                    @if (! empty($suhuNavbar))
                        <li class="nav-item d-none d-lg-block">
                            <span class="badge rounded-pill border text-body fw-semibold gt-num px-3 py-2" style="background-color: var(--gt-sage-soft); border-color: var(--gt-border) !important;">
                                {{ $suhuNavbar }} &middot; Talang
                            </span>
                        </li>
                    @endif
                    @auth
                        <li class="nav-item text-muted small px-2 fw-semibold">
                            {{ auth()->user()->nama }}
                        </li>
                        @if (Route::has('logout'))
                            <li class="nav-item">
                                <form method="POST" action="{{ route('logout') }}" class="d-inline w-100">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3">Keluar</button>
                                </form>
                            </li>
                        @endif
                    @else
                        @if (Route::has('register'))
                            <li class="nav-item">
                                <a class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold" href="{{ route('register') }}">Daftar</a>
                            </li>
                        @endif
                        @if (Route::has('login'))
                            <li class="nav-item">
                                <a class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold" href="{{ route('login') }}">Masuk</a>
                            </li>
                        @endif
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    @hasSection('fullbleed')
        <main class="flex-grow-1">
            @yield('fullbleed')
        </main>
    @else
        <main class="container py-4 flex-grow-1">
            @include('partials.alerts')
            @yield('content')
        </main>
    @endif

    @guest
    <footer class="gt-footer py-3 mt-auto no-print">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold">Gunung Talang</span>
                    <span class="gt-brand-elev gt-num">2.597 MDPL</span>
                </div>
                <div class="d-flex flex-wrap gap-3 small">
                    <a href="{{ route('beranda') }}" class="gt-footer-link">Beranda</a>
                    @if (Route::has('panduan.pemesanan'))
                        <a href="{{ route('panduan.pemesanan') }}" class="gt-footer-link">Panduan</a>
                    @endif
                    <a href="{{ route('beranda') }}#kuota-jalur" class="gt-footer-link">Jalur Resmi</a>
                </div>
            </div>
            <div class="border-top border-white border-opacity-10 mt-2 pt-2 small gt-text-on-pine">
                &copy; {{ date('Y') }} Gunung Talang | All Right Reserved
            </div>
        </div>
    </footer>
    @endguest

    @auth
        @unless (auth()->user()->isPetugas())
            <nav class="gt-tabbar no-print" aria-label="Navigasi cepat pendaki">
                <a href="{{ route('pendaki.dashboard') }}" class="{{ request()->routeIs('pendaki.dashboard') ? 'active' : '' }}">
                    @include('partials.icon', ['name' => 'dashboard', 'size' => 22])
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('pendaki.reservasi.index') }}" class="{{ request()->routeIs('pendaki.reservasi.index', 'pendaki.reservasi.show', 'pendaki.pembayaran.*', 'pendaki.sos.*') ? 'active' : '' }}">
                    @include('partials.icon', ['name' => 'reservasi', 'size' => 22])
                    <span>Reservasi</span>
                </a>
                <a href="{{ route('pendaki.reservasi.create') }}" class="{{ request()->routeIs('pendaki.reservasi.create') ? 'active' : '' }}">
                    @include('partials.icon', ['name' => 'rute', 'size' => 22])
                    <span>Buat Baru</span>
                </a>
                <a href="{{ route('panduan.pemesanan') }}" class="{{ request()->routeIs('panduan.pemesanan') ? 'active' : '' }}">
                    @include('partials.icon', ['name' => 'dokumen', 'size' => 22])
                    <span>Panduan</span>
                </a>
            </nav>
        @endunless
    @endauth

    @include('partials.confirm-modal')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/ui-helpers.js') }}"></script>
    <script src="{{ asset('vendor/lenis/lenis.min.js') }}"></script>
    <script src="{{ asset('js/animasi.js') }}"></script>
    @stack('scripts')
</body>
</html>
