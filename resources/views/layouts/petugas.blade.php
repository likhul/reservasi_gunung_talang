<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Petugas Pos — Gunung Talang')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    @stack('styles')
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid px-lg-4">
            <a class="navbar-brand fw-semibold" href="{{ Route::has('petugas.dashboard') ? route('petugas.dashboard') : url('/') }}">
                Panel Petugas Pos
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPetugas" aria-controls="navbarPetugas" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarPetugas">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    @if (Route::has('petugas.dashboard'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('petugas.dashboard') }}">Dasbor</a></li>
                    @endif
                    @if (Route::has('petugas.reservasi.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('petugas.reservasi.index') }}">Reservasi</a></li>
                    @endif
                    @if (Route::has('petugas.dokumen.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('petugas.dokumen.index') }}">Verifikasi Dokumen</a></li>
                    @endif
                    @if (Route::has('petugas.pembayaran.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('petugas.pembayaran.index') }}">Pembayaran</a></li>
                    @endif
                    @if (Route::has('petugas.pembatalan.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('petugas.pembatalan.index') }}">Pembatalan</a></li>
                    @endif
                    @if (Route::has('petugas.kuota.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('petugas.kuota.index') }}">Kuota Jalur</a></li>
                    @endif
                    @if (Route::has('petugas.sos.index'))
                        <li class="nav-item"><a class="nav-link text-warning fw-semibold" href="{{ route('petugas.sos.index') }}">Laporan SOS</a></li>
                    @endif
                    @if (Route::has('petugas.cuaca.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('petugas.cuaca.index') }}">Cuaca Manual</a></li>
                    @endif
                    @if (Route::has('petugas.statistik.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('petugas.statistik.index') }}">Statistik</a></li>
                    @endif
                </ul>
                <ul class="navbar-nav ms-auto">
                    @auth
                        <li class="nav-item d-flex align-items-center me-2 text-white-50 small">
                            Petugas: {{ auth()->user()->nama ?? auth()->user()->name ?? 'Petugas' }}
                        </li>
                        @if (Route::has('logout'))
                            <li class="nav-item">
                                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-light btn-sm">Keluar</button>
                                </form>
                            </li>
                        @endif
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="container-fluid px-lg-4 py-4 flex-grow-1">
        @include('partials.alerts')
        @yield('content')
    </main>

    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container-fluid px-lg-4 text-center text-muted small">
            Panel Operasional Pos Pendakian Gunung Talang
        </div>
    </footer>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
