@extends('layouts.app')

@section('title', 'Masuk Petugas Pos')

@section('content')
    <div class="row justify-content-center py-3">
        <div class="col-lg-9 col-xl-8">
            <div class="gt-auth-split" data-reveal>
                <div class="gt-auth-aside">
                    <img src="{{ asset('images/hero-gunung-talang.jpg') }}" alt="Gunung Talang Sumatera Barat">
                    <div class="gt-auth-aside-body">
                        <div class="gt-hero-eyebrow mb-1">Portal Operasional Basecamp</div>
                        <h2 class="h4 fw-bold mb-1">Panel Petugas Pos</h2>
                        <p class="small gt-text-on-pine mb-0">Khusus petugas resmi Jalur Aia Batumbuk dan Bukik Bulek.</p>
                    </div>
                </div>
                <div class="p-4 p-lg-5 bg-white">
                    <h1 class="h4 fw-bold mb-1">Masuk Petugas Pos</h1>
                    <p class="small text-muted mb-4">Gunakan kredensial petugas basecamp yang terdaftar.</p>

                    <form method="POST" action="{{ route('petugas.login') }}" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email Petugas</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label small fw-semibold">Kata sandi</label>
                            <div class="input-group">
                                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle-password="password" aria-pressed="false" aria-label="Tampilkan atau sembunyikan kata sandi">Tampilkan</button>
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold">Masuk ke Panel Petugas &rarr;</button>
                    </form>

                    <p class="small text-muted text-center mt-4 mb-0">
                        Bukan petugas? <a href="{{ route('login') }}" class="fw-semibold" style="color: var(--gt-pine);">Masuk sebagai pendaki</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
