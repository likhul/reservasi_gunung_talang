@extends('layouts.app')

@section('title', '404 | Halaman Tidak Ditemukan')

@section('content')
    <div class="row justify-content-center py-5">
        <div class="col-md-7 col-lg-6">
            <div class="card text-center">
                <div class="card-body p-4 p-lg-5">
                    <div class="gt-label-micro mb-2">Kode 404</div>
                    <h1 class="h4 fw-bold mb-2">Halaman Tidak Ditemukan</h1>
                    <p class="small text-muted mb-4">
                        Alamat yang Anda tuju tidak tersedia atau data reservasi sudah tidak ditemukan.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        @auth
                            @if (auth()->user()->isPetugas() && Route::has('petugas.dashboard'))
                                <a href="{{ route('petugas.dashboard') }}" class="btn btn-primary btn-sm px-3">Ke Dashboard Petugas</a>
                            @elseif (Route::has('pendaki.dashboard'))
                                <a href="{{ route('pendaki.dashboard') }}" class="btn btn-primary btn-sm px-3">Ke Dashboard Pendaki</a>
                            @endif
                        @endauth
                        <a href="{{ url('/') }}" class="btn btn-outline-secondary btn-sm px-3">Kembali ke Beranda</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
