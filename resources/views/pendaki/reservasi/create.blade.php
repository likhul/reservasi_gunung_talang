@extends('layouts.app')

@section('title', 'Buat Reservasi Pendakian')

@section('content')
    <div class="mb-3" data-reveal>
        <div class="gt-label-micro mb-1">Formulir Resmi</div>
        <h1 class="h4 fw-bold mb-1">Pengajuan Reservasi Pendakian</h1>
        <p class="small text-muted mb-0">Pilih rute perjalanan, tambahkan anggota rombongan, dan lengkapi dokumen bila diperlukan.</p>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4" role="tablist" aria-label="Tahapan pengajuan reservasi" data-reveal>
        <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold btn-primary" data-wizard-tab="1">1. Detail Perjalanan</button>
        <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold btn-outline-secondary" data-wizard-tab="2">2. Anggota Rombongan</button>
        <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold btn-outline-secondary" data-wizard-tab="3">3. Dokumen &amp; Review</button>
    </div>

    <form method="POST" action="{{ route('pendaki.reservasi.store') }}" enctype="multipart/form-data"
        id="form-reservasi"
        data-lookup-url="{{ route('pendaki.anggota.lookup') }}"
        data-kuota-url="{{ route('pendaki.kuota.cek') }}"
        data-ketua-nama="{{ $ketua->nama }}"
        data-ketua-kode="{{ $ketua->kode_unik }}"
        data-ketua-jk="{{ $ketua->jenis_kelamin }}">
        @csrf

        <div class="row g-4 align-items-start">
            {{-- Kolom Kiri (8 kolom): Input 3 Langkah --}}
            <div class="col-lg-8">
                <div class="card mb-4" data-wizard-panel="1">
                    <div class="card-header bg-white fw-semibold">1. Detail Perjalanan</div>
                    <div class="card-body">
                        <div class="row g-3">
                            @php
                                $jalurNaikDipilih = old('jalur_naik_id', request('jalur_naik_id'));
                                $jalurTurunDipilih = old('jalur_turun_id');
                            @endphp
                            <div class="col-md-4">
                                <label for="jalur_naik_id" class="form-label small fw-semibold">Jalur naik</label>
                                <select id="jalur_naik_id" name="jalur_naik_id" class="d-none @error('jalur_naik_id') is-invalid @enderror" required>
                                    <option value="">Pilih jalur naik...</option>
                                    @foreach ($jalur as $j)
                                        <option value="{{ $j->id }}" @selected($jalurNaikDipilih == $j->id)>{{ $j->nama_jalur }}</option>
                                    @endforeach
                                </select>
                                <div class="gt-jalur-picker" role="group" aria-label="Pilih jalur naik">
                                    @foreach ($jalur as $j)
                                        <button type="button"
                                            class="gt-jalur-option {{ $jalurNaikDipilih == $j->id ? 'is-active' : '' }}"
                                            data-sync-select="jalur_naik_id"
                                            data-value="{{ $j->id }}"
                                            aria-pressed="{{ $jalurNaikDipilih == $j->id ? 'true' : 'false' }}">
                                            {{ $j->nama_jalur }}
                                        </button>
                                    @endforeach
                                </div>
                                @error('jalur_naik_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="jalur_turun_id" class="form-label small fw-semibold">Jalur turun</label>
                                <select id="jalur_turun_id" name="jalur_turun_id" class="d-none @error('jalur_turun_id') is-invalid @enderror" required>
                                    <option value="">Pilih jalur turun...</option>
                                    @foreach ($jalur as $j)
                                        <option value="{{ $j->id }}" @selected($jalurTurunDipilih == $j->id)>{{ $j->nama_jalur }}</option>
                                    @endforeach
                                </select>
                                <div class="gt-jalur-picker" role="group" aria-label="Pilih jalur turun">
                                    @foreach ($jalur as $j)
                                        <button type="button"
                                            class="gt-jalur-option {{ $jalurTurunDipilih == $j->id ? 'is-active' : '' }}"
                                            data-sync-select="jalur_turun_id"
                                            data-value="{{ $j->id }}"
                                            aria-pressed="{{ $jalurTurunDipilih == $j->id ? 'true' : 'false' }}">
                                            {{ $j->nama_jalur }}
                                        </button>
                                    @endforeach
                                </div>
                                @error('jalur_turun_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="tanggal_pendakian" class="form-label small fw-semibold">Tanggal pendakian</label>
                                <input type="date" id="tanggal_pendakian" name="tanggal_pendakian"
                                    min="{{ today()->toDateString() }}" value="{{ old('tanggal_pendakian', request('tanggal')) }}"
                                    class="form-control @error('tanggal_pendakian') is-invalid @enderror" required>
                                @error('tanggal_pendakian')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-3 pt-3 border-top">
                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold" data-wizard-next="2">Lanjut ke Anggota &rarr;</button>
                        </div>
                    </div>
                </div>

                <div class="card mb-4 d-none" data-wizard-panel="2">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">2. Anggota Rombongan</span>
                        <span class="gt-badge gt-badge-positif"><span id="total-pendaki" class="gt-num">1</span>&nbsp;orang</span>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">Anda otomatis menjadi ketua. <strong>Minimal 2 orang</strong>: tambahkan anggota lewat Kode Unik.</p>

                        <div class="table-responsive mb-3">
                            <table class="table gt-table gt-table-anggota align-middle">
                                <thead><tr><th>Nama</th><th>Kode Unik</th><th>Jenis Kelamin</th><th>Peran</th><th></th></tr></thead>
                                <tbody id="daftar-anggota">
                                    <tr>
                                        <td class="fw-semibold">{{ $ketua->nama }}</td>
                                        <td><code class="gt-mono">{{ $ketua->kode_unik }}</code></td>
                                        <td>{{ $ketua->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                                        <td><span class="gt-badge gt-badge-positif">Ketua (Terkunci)</span></td>
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="row g-2 align-items-end">
                            <div class="col-sm-7">
                                <label for="input-kode-unik" class="form-label small fw-semibold">Tambah anggota (Kode Unik Anggota)</label>
                                <input type="text" id="input-kode-unik" class="form-control gt-mono" maxlength="12" placeholder="Contoh: GTAB23CD">
                            </div>
                            <div class="col-auto">
                                <button type="button" id="btn-tambah-anggota" class="btn btn-outline-primary">Cari &amp; Tambah</button>
                            </div>
                        </div>
                        <div id="lookup-pesan" class="small text-danger mt-2" role="status" aria-live="polite"></div>
                        @error('anggota_kode_unik')<div class="small text-danger mt-1">{{ $message }}</div>@enderror

                        <div id="hidden-anggota-inputs">
                            @foreach (old('anggota_kode_unik', []) as $kode)
                                @if (trim((string) $kode) !== '')
                                    <input type="hidden" name="anggota_kode_unik[]" value="{{ $kode }}" data-old-kode="1">
                                @endif
                            @endforeach
                        </div>
                        <div class="d-flex justify-content-between mt-3 pt-3 border-top">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-wizard-next="1">&larr; Kembali</button>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold" data-wizard-next="3">Lanjut ke Review &rarr;</button>
                        </div>
                    </div>
                </div>

                <div class="d-none" data-wizard-panel="3">
                    <div class="card mb-4 d-none" id="blok-akta-nikah" style="border-color: var(--gt-warning);">
                    <div class="card-header fw-semibold" style="background-color: var(--gt-warning-soft); color: var(--gt-warning);">
                        3. Unggah Akta Nikah (Wajib)
                    </div>
                    <div class="card-body">
                        <p class="small mb-2">Rombongan terdiri dari tepat 2 orang dengan jenis kelamin berbeda, sehingga wajib mengunggah akta nikah (JPG/PNG/PDF, maks. 5 MB).</p>
                        <div class="gt-dropzone" data-dropzone>
                            <input type="file" id="file_akta_nikah" name="file_akta_nikah" accept=".jpg,.jpeg,.png,.pdf"
                                class="gt-dropzone-input @error('file_akta_nikah') is-invalid @enderror">
                            <div class="small fw-semibold mb-1" style="color: var(--gt-pine);">Unggah Berkas Akta Nikah</div>
                            <div class="small text-muted" data-dropzone-info>Klik untuk memilih berkas atau seret ke area ini (JPG, PNG, PDF, maks. 5 MB).</div>
                            <div class="mt-2 d-none" data-dropzone-preview></div>
                        </div>
                        @error('file_akta_nikah')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>
                    <div class="card mb-4">
                        <div class="card-body small">
                            <div class="fw-semibold mb-1">Siap Mengajukan Reservasi?</div>
                            <p class="text-muted mb-3">Periksa kembali jalur naik, jalur turun, tanggal, dan daftar anggota pada panel Ringkasan Pengajuan sebelum menekan <strong>Ajukan Reservasi</strong>.</p>
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-wizard-next="2">&larr; Kembali ke Anggota</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan (4 kolom, sticky di desktop): Ringkasan Langsung --}}
            <div class="col-lg-4">
                <aside class="card gt-sticky-col">
                    <div class="card-header bg-white fw-semibold">Ringkasan Pengajuan</div>
                    <div class="card-body small">
                        <dl class="row mb-3">
                            <dt class="col-5 text-muted fw-normal">Rute</dt>
                            <dd class="col-7 fw-semibold mb-1" id="ringkasan-rute">Belum dipilih</dd>
                            <dt class="col-5 text-muted fw-normal">Tanggal</dt>
                            <dd class="col-7 fw-semibold mb-1" id="ringkasan-tanggal">Belum dipilih</dd>
                            <dt class="col-5 text-muted fw-normal">Sisa Kuota</dt>
                            <dd class="col-7 mb-1 gt-num" id="ringkasan-kuota"><span class="text-muted">Pilih jalur &amp; tanggal</span></dd>
                            <dt class="col-5 text-muted fw-normal">Pendaki</dt>
                            <dd class="col-7 fw-semibold gt-num mb-1" id="ringkasan-jumlah">1 orang</dd>
                            <dt class="col-5 text-muted fw-normal">Akta Nikah</dt>
                            <dd class="col-7 mb-0" id="ringkasan-akta">Tidak diwajibkan</dd>
                        </dl>

                        <div class="border-top pt-2 mb-3">
                            <div class="text-muted fw-semibold mb-1">Anggota terdaftar:</div>
                            <ul class="mb-0 ps-3" id="ringkasan-daftar-anggota">
                                <li>{{ $ketua->nama }} (<span class="gt-mono">{{ $ketua->kode_unik }}</span>), Ketua</li>
                            </ul>
                        </div>

                        <div id="ringkasan-minimal-warning" class="small text-warning fw-semibold mb-2">
                            Tambahkan minimal 1 anggota lagi (minimal 2 orang per rombongan).
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" id="btn-ajukan-reservasi" class="btn btn-primary fw-semibold">Ajukan Reservasi</button>
                            <a href="{{ route('pendaki.reservasi.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </form>

    {{-- Modal Ringkasan & Konfirmasi Pengajuan Reservasi --}}
    <div class="modal fade" id="modal-konfirmasi-reservasi" tabindex="-1" aria-labelledby="modalKonfirmasiLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold" id="modalKonfirmasiLabel">Konfirmasi Pengajuan Reservasi</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body small">
                    <p class="text-muted mb-3">Periksa kembali data perjalanan dan rombongan Anda sebelum mengirim. Komposisi ketua dan anggota tidak dapat diubah setelah reservasi aktif.</p>
                    <dl class="row mb-2">
                        <dt class="col-5 text-muted">Jalur Naik &rarr; Turun</dt>
                        <dd class="col-7 fw-semibold" id="konf-rute">-</dd>
                        <dt class="col-5 text-muted">Tanggal Pendakian</dt>
                        <dd class="col-7 fw-semibold" id="konf-tanggal">-</dd>
                        <dt class="col-5 text-muted">Jumlah Pendaki</dt>
                        <dd class="col-7 fw-semibold" id="konf-jumlah">-</dd>
                        <dt class="col-5 text-muted">Akta Nikah</dt>
                        <dd class="col-7" id="konf-akta">-</dd>
                    </dl>
                    <div class="border-top pt-2">
                        <div class="text-muted fw-semibold mb-1">Daftar Rombongan:</div>
                        <ul class="mb-0 ps-3" id="konf-daftar-anggota"></ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Periksa Lagi</button>
                    <button type="button" id="btn-konfirmasi-kirim-reservasi" class="btn btn-primary btn-sm fw-semibold">Ya, Ajukan Reservasi</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-sync-select]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-sync-select');
                var select = document.getElementById(targetId);
                if (!select) return;
                select.value = btn.getAttribute('data-value') || '';
                document.querySelectorAll('[data-sync-select="' + targetId + '"]').forEach(function (other) {
                    var aktif = other === btn;
                    other.classList.toggle('is-active', aktif);
                    other.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                });
                select.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        function tampilkanStepWizard(step) {
            document.querySelectorAll('[data-wizard-panel]').forEach(function (panel) {
                panel.classList.toggle('d-none', panel.getAttribute('data-wizard-panel') !== String(step));
            });
            document.querySelectorAll('[data-wizard-tab]').forEach(function (tab) {
                var aktif = tab.getAttribute('data-wizard-tab') === String(step);
                tab.classList.toggle('btn-primary', aktif);
                tab.classList.toggle('btn-outline-secondary', !aktif);
            });
        }
        document.querySelectorAll('[data-wizard-tab], [data-wizard-next]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var step = btn.getAttribute('data-wizard-tab') || btn.getAttribute('data-wizard-next');
                if (step) {
                    tampilkanStepWizard(step);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
        });
    </script>
    <script src="{{ asset('js/reservasi-form.js') }}"></script>
@endpush
