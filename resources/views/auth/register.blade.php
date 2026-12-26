@extends('layouts.app')

@section('title', 'Daftar Akun Pendaki')

@section('content')
    <div class="row justify-content-center py-2">
        <div class="col-md-8 col-lg-6">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 fw-bold mb-1">Daftar Akun Pendaki</h1>
                    <p class="small text-muted mb-4">Daftar akun untuk memperoleh Kode Unik Anggota.</p>

                    <form method="POST" action="{{ route('register') }}" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="nama" class="form-label small fw-semibold">Nama lengkap</label>
                            <input type="text" id="nama" name="nama" value="{{ old('nama') }}" maxlength="100" class="form-control @error('nama') is-invalid @enderror" required>
                            @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="nik" class="form-label small fw-semibold">NIK (16 digit)</label>
                                <input type="text" id="nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" class="form-control gt-mono @error('nik') is-invalid @enderror" required>
                                @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Jenis kelamin</label>
                                <input type="hidden" id="jenis_kelamin" name="jenis_kelamin" value="{{ old('jenis_kelamin') }}">
                                <div class="gt-jalur-picker" role="group" aria-label="Pilih jenis kelamin">
                                    <button type="button"
                                        class="gt-jalur-option {{ old('jenis_kelamin') === 'L' ? 'is-active' : '' }}"
                                        data-jk-val="L"
                                        aria-pressed="{{ old('jenis_kelamin') === 'L' ? 'true' : 'false' }}">Laki-laki</button>
                                    <button type="button"
                                        class="gt-jalur-option {{ old('jenis_kelamin') === 'P' ? 'is-active' : '' }}"
                                        data-jk-val="P"
                                        aria-pressed="{{ old('jenis_kelamin') === 'P' ? 'true' : 'false' }}">Perempuan</button>
                                </div>
                                @error('jenis_kelamin')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="email" class="form-label small fw-semibold">Email</label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="150" class="form-control @error('email') is-invalid @enderror" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="no_hp" class="form-label small fw-semibold">Nomor HP aktif</label>
                                <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" maxlength="16" class="form-control @error('no_hp') is-invalid @enderror" required>
                                @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <label for="password" class="form-label small fw-semibold">Kata sandi (min. 8 karakter)</label>
                                <div class="input-group">
                                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle-password="password" aria-pressed="false" aria-label="Tampilkan atau sembunyikan kata sandi">Tampilkan</button>
                                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label for="password_confirmation" class="form-label small fw-semibold">Ulangi kata sandi</label>
                                <div class="input-group">
                                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle-password="password_confirmation" aria-pressed="false" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">Tampilkan</button>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Daftar Akun Pendaki</button>
                    </form>

                    <p class="small text-muted text-center mt-3 mb-0">
                        Sudah punya akun? <a href="{{ route('login') }}" class="fw-semibold" style="color: var(--gt-pine);">Masuk di sini</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-jk-val]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById('jenis_kelamin');
                if (!input) return;
                input.value = btn.getAttribute('data-jk-val') || '';
                document.querySelectorAll('[data-jk-val]').forEach(function (other) {
                    var aktif = other === btn;
                    other.classList.toggle('is-active', aktif);
                    other.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                });
            });
        });
    </script>
@endpush
