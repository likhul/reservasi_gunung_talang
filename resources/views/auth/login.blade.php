@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="row justify-content-center py-2">
        <div class="col-md-6 col-lg-5">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 fw-bold mb-1">Masuk Pendaki</h1>
                    <p class="small text-muted mb-4">Masuk dengan akun pendaki Anda untuk mengajukan dan memantau reservasi.</p>

                    <form method="POST" action="{{ route('login') }}" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email</label>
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
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Masuk</button>
                    </form>

                    <p class="small text-muted text-center mt-3 mb-0">
                        Belum punya akun pendaki? <a href="{{ route('register') }}" class="fw-semibold" style="color: var(--gt-pine);">Daftar di sini</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
