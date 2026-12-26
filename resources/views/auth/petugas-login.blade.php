@extends('layouts.app')

@section('title', 'Masuk Petugas Pos')

@section('content')
    <div class="row justify-content-center py-2">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header py-3 text-white" style="background-color: var(--gt-pine-dark);">
                    <div class="gt-hero-eyebrow mb-1">Portal Operasional Basecamp</div>
                    <h1 class="h5 fw-bold mb-0">Masuk Petugas Pos</h1>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted mb-4">Khusus petugas pos Jalur Aia Batumbuk dan Bukik Bulek.</p>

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
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Masuk ke Panel Petugas</button>
                    </form>

                    <p class="small text-muted text-center mt-3 mb-0">
                        Bukan petugas? <a href="{{ route('login') }}" class="fw-semibold" style="color: var(--gt-pine);">Masuk sebagai pendaki</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
