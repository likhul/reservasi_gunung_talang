@extends('layouts.app')

@section('title', '403 | Akses Ditolak')

@section('content')
    <div class="row justify-content-center py-5">
        <div class="col-md-7 col-lg-6">
            <div class="card text-center gt-callout-danger">
                <div class="card-body p-4 p-lg-5">
                    <div class="gt-label-micro mb-2" style="color: var(--gt-danger);">Kode 403</div>
                    <h1 class="h4 fw-bold mb-2">Akses Halaman Tidak Diizinkan</h1>
                    <p class="small text-muted mb-4">
                        {{ isset($exception) && $exception->getMessage() ? $exception->getMessage() : 'Akun yang sedang aktif tidak memiliki hak akses untuk membuka halaman ini.' }}
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        @auth
                            @if (auth()->user()->isPetugas() && Route::has('petugas.dashboard'))
                                <a href="{{ route('petugas.dashboard') }}" class="btn btn-primary btn-sm px-3">Buka Dashboard Petugas</a>
                            @elseif (Route::has('pendaki.dashboard'))
                                <a href="{{ route('pendaki.dashboard') }}" class="btn btn-primary btn-sm px-3">Buka Dashboard Pendaki</a>
                            @endif
                        @else
                            @if (Route::has('login'))
                                <a href="{{ route('login') }}" class="btn btn-primary btn-sm px-3">Masuk ke Akun</a>
                            @endif
                        @endauth
                        <a href="{{ url('/') }}" class="btn btn-outline-secondary btn-sm px-3">Kembali ke Beranda</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
