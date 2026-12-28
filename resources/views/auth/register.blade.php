@extends('layouts.app')

@section('title', 'Daftar Akun Pendaki')

@section('content')
    @php
        $kwnOld = old('kewarganegaraan', 'WNI');
        $opsiWni = ['KTP', 'SIM', 'KIA', 'Kartu Pelajar'];
        $opsiWna = ['Passport', 'KITAS'];
        $jenisAwal = old('jenis_identitas', $kwnOld === 'WNA' ? 'Passport' : 'KTP');
    @endphp

    <div class="row justify-content-center py-3">
        <div class="col-lg-10 col-xl-9">
            <div class="gt-auth-split" data-reveal>
                <div class="gt-auth-aside">
                    <img src="{{ asset('images/hero-gunung-talang.jpg') }}" alt="Gunung Talang Sumatera Barat">
                    <div class="gt-auth-aside-body">
                        <div class="gt-hero-eyebrow mb-1">2.597 MDPL</div>
                        <h2 class="h4 fw-bold mb-1">Mulai Perjalanan Anda</h2>
                    </div>
                </div>
                <div class="p-4 p-lg-5 bg-white">
                    <h1 class="h4 fw-bold mb-1">Daftar Akun Pendaki</h1>

                    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" novalidate>
                        @csrf

                        {{-- 1. Identitas Resmi --}}
                        <div class="gt-label-micro mb-2">1. Identitas Resmi</div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Kewarganegaraan</label>
                                <input type="hidden" id="kewarganegaraan" name="kewarganegaraan" value="{{ $kwnOld }}">
                                <div class="gt-jalur-picker" role="group" aria-label="Pilih kewarganegaraan">
                                    <button type="button" class="gt-jalur-option {{ $kwnOld === 'WNI' ? 'is-active' : '' }}" data-kwn-val="WNI" aria-pressed="{{ $kwnOld === 'WNI' ? 'true' : 'false' }}">WNI</button>
                                    <button type="button" class="gt-jalur-option {{ $kwnOld === 'WNA' ? 'is-active' : '' }}" data-kwn-val="WNA" aria-pressed="{{ $kwnOld === 'WNA' ? 'true' : 'false' }}">WNA</button>
                                </div>
                                @error('kewarganegaraan')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="jenis_identitas" class="form-label small fw-semibold">Jenis identitas</label>
                                <select id="jenis_identitas" name="jenis_identitas" class="form-select @error('jenis_identitas') is-invalid @enderror" required>
                                    @foreach ($kwnOld === 'WNA' ? $opsiWna : $opsiWni as $opsi)
                                        <option value="{{ $opsi }}" @selected($jenisAwal === $opsi)>{{ $opsi }}</option>
                                    @endforeach
                                </select>
                                @error('jenis_identitas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="nik" class="form-label small fw-semibold" id="label-nomor-identitas">
                                Nomor identitas ({{ $jenisAwal }})
                            </label>
                            <input type="text" id="nik" name="nik" value="{{ old('nik') }}" maxlength="30"
                                class="form-control gt-mono @error('nik') is-invalid @enderror" required>
                            @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="file_identitas" class="form-label small fw-semibold">Foto / Scan Identitas</label>
                            <div class="gt-dropzone" data-dropzone>
                                <input type="file" id="file_identitas" name="file_identitas" accept=".jpg,.jpeg,.png,.pdf"
                                    class="gt-dropzone-input @error('file_identitas') is-invalid @enderror" required>
                                <div class="small fw-semibold mb-1" style="color: var(--gt-pine);">Unggah Foto Identitas</div>
                                <div class="small text-muted" data-dropzone-info>JPG, PNG, atau PDF (maks. 5 MB). Disimpan privat untuk pencocokan petugas pos.</div>
                                <div class="mt-2 d-none" data-dropzone-preview></div>
                            </div>
                            @error('file_identitas')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        </div>

                        {{-- 2. Data Pribadi & Kontak Darurat --}}
                        <div class="gt-label-micro mt-4 mb-2 pt-3 border-top">2. Data Pribadi &amp; Kontak Darurat</div>
                        <div class="mb-3">
                            <label for="nama" class="form-label small fw-semibold">Nama lengkap</label>
                            <input type="text" id="nama" name="nama" value="{{ old('nama') }}" maxlength="100" class="form-control @error('nama') is-invalid @enderror" required>
                            @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="tanggal_lahir" class="form-label small fw-semibold">Tanggal lahir</label>
                                <input type="date" id="tanggal_lahir" name="tanggal_lahir" max="{{ today()->subDay()->toDateString() }}" value="{{ old('tanggal_lahir') }}" class="form-control @error('tanggal_lahir') is-invalid @enderror" required>
                                @error('tanggal_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Jenis kelamin</label>
                                <input type="hidden" id="jenis_kelamin" name="jenis_kelamin" value="{{ old('jenis_kelamin') }}">
                                <div class="gt-jalur-picker" role="group" aria-label="Pilih jenis kelamin">
                                    <button type="button" class="gt-jalur-option {{ old('jenis_kelamin') === 'L' ? 'is-active' : '' }}" data-jk-val="L" aria-pressed="{{ old('jenis_kelamin') === 'L' ? 'true' : 'false' }}">Laki-laki</button>
                                    <button type="button" class="gt-jalur-option {{ old('jenis_kelamin') === 'P' ? 'is-active' : '' }}" data-jk-val="P" aria-pressed="{{ old('jenis_kelamin') === 'P' ? 'true' : 'false' }}">Perempuan</button>
                                </div>
                                @error('jenis_kelamin')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="no_hp" class="form-label small fw-semibold">Nomor HP aktif</label>
                                <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" maxlength="16" placeholder="08..." class="form-control @error('no_hp') is-invalid @enderror" required>
                                @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="no_hp_darurat" class="form-label small fw-semibold">Nomor telepon darurat</label>
                                <input type="tel" id="no_hp_darurat" name="no_hp_darurat" value="{{ old('no_hp_darurat') }}" maxlength="16" placeholder="Keluarga / kerabat" class="form-control @error('no_hp_darurat') is-invalid @enderror" required>
                                @error('no_hp_darurat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="alamat" class="form-label small fw-semibold">Alamat / Kota domisili</label>
                            <input type="text" id="alamat" name="alamat" value="{{ old('alamat') }}" maxlength="255" placeholder="Sesuai KTP / kota asal" class="form-control @error('alamat') is-invalid @enderror" required>
                            @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        {{-- 3. Akun Login --}}
                        <div class="gt-label-micro mt-4 mb-2 pt-3 border-top">3. Akun Login</div>
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="150" class="form-control @error('email') is-invalid @enderror" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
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

                        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold">Daftar Akun Pendaki &rarr;</button>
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
        (function () {
            var opsi = {
                WNI: ['KTP', 'SIM', 'KIA', 'Kartu Pelajar'],
                WNA: ['Passport', 'KITAS'],
            };
            var kwnInput = document.getElementById('kewarganegaraan');
            var jenisSelect = document.getElementById('jenis_identitas');
            var labelNomor = document.getElementById('label-nomor-identitas');

            function updateLabel() {
                if (labelNomor && jenisSelect) {
                    labelNomor.textContent = 'Nomor identitas (' + jenisSelect.value + ')';
                }
            }

            document.querySelectorAll('[data-kwn-val]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var val = btn.getAttribute('data-kwn-val') || 'WNI';
                    if (kwnInput) kwnInput.value = val;
                    document.querySelectorAll('[data-kwn-val]').forEach(function (other) {
                        var aktif = other === btn;
                        other.classList.toggle('is-active', aktif);
                        other.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                    });
                    if (jenisSelect) {
                        jenisSelect.innerHTML = '';
                        (opsi[val] || opsi.WNI).forEach(function (item) {
                            var opt = document.createElement('option');
                            opt.value = item;
                            opt.textContent = item;
                            jenisSelect.appendChild(opt);
                        });
                    }
                    updateLabel();
                });
            });

            if (jenisSelect) jenisSelect.addEventListener('change', updateLabel);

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
        })();
    </script>
@endpush
