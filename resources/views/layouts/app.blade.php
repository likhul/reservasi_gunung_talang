<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Reservasi Pendakian Gunung Talang')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    @stack('styles')
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ url('/') }}">
                Pendakian Gunung Talang
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarUtama" aria-controls="navbarUtama" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarUtama">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ url('/') }}">Beranda</a>
                    </li>
                    @auth
                        @if (Route::has('pendaki.reservasi.index'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('pendaki.reservasi.index') }}">Riwayat Reservasi</a>
                            </li>
                        @endif
                        @if (Route::has('pendaki.reservasi.create'))
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('pendaki.reservasi.create') }}">Buat Reservasi</a>
                            </li>
                        @endif
                    @endauth
                </ul>
                <ul class="navbar-nav ms-auto">
                    @auth
                        <li class="nav-item d-flex align-items-center me-2 text-white-50 small">
                            {{ auth()->user()->nama ?? auth()->user()->name ?? 'Pengguna' }}
                        </li>
                        @if (Route::has('logout'))
                            <li class="nav-item">
                                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-light btn-sm">Keluar</button>
                                </form>
                            </li>
                        @endif
                    @else
                        @if (Route::has('login'))
                            <li class="nav-item me-2">
                                <a class="btn btn-outline-light btn-sm" href="{{ route('login') }}">Masuk</a>
                            </li>
                        @endif
                        @if (Route::has('register'))
                            <li class="nav-item">
                                <a class="btn btn-light btn-sm text-success fw-semibold" href="{{ route('register') }}">Daftar</a>
                            </li>
                        @endif
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        @include('partials.alerts')
        @yield('content')
    </main>

    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container text-center text-muted small">
            Sistem Reservasi Pendakian Gunung Talang &mdash; Jalur Aia Batumbuk &amp; Bukik Bulek
        </div>
    </footer>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
