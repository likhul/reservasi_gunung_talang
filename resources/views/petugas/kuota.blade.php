@extends('layouts.petugas')

@section('title', 'Kelola Kuota Jalur')

@section('content')
    <h1 class="h4 fw-bold mb-3">Kelola Kuota Jalur {{ $jalur->nama_jalur }}</h1>

    <div class="row g-4 mb-4">
        <div class="col-md-5">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">Kuota Default Harian</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('petugas.kuota.default', $jalur) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="kuota_maksimal_per_hari" class="form-label">Kuota maksimal per hari</label>
                            <input type="number" id="kuota_maksimal_per_hari" name="kuota_maksimal_per_hari" min="1" max="5000"
                                value="{{ old('kuota_maksimal_per_hari', $jalur->kuota_maksimal_per_hari) }}"
                                class="form-control @error('kuota_maksimal_per_hari') is-invalid @enderror" required>
                            @error('kuota_maksimal_per_hari')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Kuota Default</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">Kuota Khusus per Tanggal / Rentang Tanggal</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('petugas.kuota.tanggal', $jalur) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-sm-4">
                                <label for="tanggal_mulai" class="form-label">Tanggal mulai</label>
                                <input type="date" id="tanggal_mulai" name="tanggal_mulai" min="{{ today()->toDateString() }}"
                                    value="{{ old('tanggal_mulai', today()->toDateString()) }}"
                                    class="form-control @error('tanggal_mulai') is-invalid @enderror" required>
                                @error('tanggal_mulai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-4">
                                <label for="tanggal_selesai" class="form-label">Tanggal selesai (opsional)</label>
                                <input type="date" id="tanggal_selesai" name="tanggal_selesai" min="{{ today()->toDateString() }}"
                                    value="{{ old('tanggal_selesai') }}"
                                    class="form-control @error('tanggal_selesai') is-invalid @enderror">
                                @error('tanggal_selesai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-4">
                                <label for="kuota_maksimal" class="form-label">Kuota khusus</label>
                                <input type="number" id="kuota_maksimal" name="kuota_maksimal" min="1" max="5000"
                                    value="{{ old('kuota_maksimal') }}" placeholder="Kosong = default"
                                    class="form-control @error('kuota_maksimal') is-invalid @enderror">
                                @error('kuota_maksimal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">Terapkan Kuota Tanggal</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Status &amp; Pengumuman Jalur {{ $jalur->nama_jalur }}</span>
                    <span class="gt-badge {{ $jalur->status_operasional === 'tutup_sementara' ? 'gt-badge-darurat' : ($jalur->status_operasional === 'pembatasan' ? 'gt-badge-menunggu' : 'gt-badge-positif') }}">
                        {{ str_replace('_', ' ', $jalur->status_operasional) }}
                    </span>
                </div>
                <div class="card-body">
                    @if ($pengumumanAktif)
                        <div class="alert alert-info small mb-3">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <strong>Aktif: {{ $pengumumanAktif->judul }}</strong>
                                    <div>{{ $pengumumanAktif->isi }}</div>
                                </div>
                                <form method="POST" action="{{ route('petugas.pengumuman.akhiri', $pengumumanAktif) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Akhiri</button>
                                </form>
                            </div>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('petugas.kuota.pengumuman', $jalur) }}">
                        @csrf
                        <div class="mb-2">
                            <label for="status_jalur" class="form-label small fw-semibold">Status operasional jalur</label>
                            <select id="status_jalur" name="status_jalur" class="form-select form-select-sm" required>
                                @foreach (['buka' => 'Buka Normal', 'pembatasan' => 'Pembatasan / Waspada', 'tutup_sementara' => 'Tutup Sementara (Blokir Reservasi)'] as $val => $lbl)
                                    <option value="{{ $val }}" @selected(old('status_jalur', $jalur->status_operasional) === $val)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label for="judul_pengumuman" class="form-label small fw-semibold">Judul pengumuman</label>
                            <input type="text" id="judul_pengumuman" name="judul" maxlength="150" value="{{ old('judul') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-3">
                            <label for="isi_pengumuman" class="form-label small fw-semibold">Isi pengumuman</label>
                            <textarea id="isi_pengumuman" name="isi" rows="2" maxlength="2000" class="form-control form-control-sm" required>{{ old('isi') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Terbitkan Status &amp; Pengumuman</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">Profil Detail Jalur {{ $jalur->nama_jalur }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('petugas.kuota.profil', $jalur) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-2 mb-2">
                            <div class="col-sm-6">
                                <label for="lokasi_basecamp" class="form-label small">Lokasi basecamp</label>
                                <input type="text" id="lokasi_basecamp" name="lokasi_basecamp" maxlength="150" value="{{ old('lokasi_basecamp', $jalur->lokasi_basecamp) }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-sm-6">
                                <label for="estimasi_jam" class="form-label small">Estimasi waktu</label>
                                <input type="text" id="estimasi_jam" name="estimasi_jam" maxlength="50" placeholder="mis. 4-6 jam" value="{{ old('estimasi_jam', $jalur->estimasi_jam) }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-4">
                                <label for="jumlah_pos" class="form-label small">Jumlah pos</label>
                                <input type="number" id="jumlah_pos" name="jumlah_pos" min="1" max="20" value="{{ old('jumlah_pos', $jalur->jumlah_pos) }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-4">
                                <label for="tingkat_kesulitan" class="form-label small">Kesulitan</label>
                                <input type="text" id="tingkat_kesulitan" name="tingkat_kesulitan" maxlength="50" placeholder="Menengah" value="{{ old('tingkat_kesulitan', $jalur->tingkat_kesulitan) }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-4">
                                <label for="tarif_masuk" class="form-label small">Tarif (Rp)</label>
                                <input type="number" id="tarif_masuk" name="tarif_masuk" min="0" value="{{ old('tarif_masuk', $jalur->tarif_masuk) }}" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="deskripsi_jalur" class="form-label small">Deskripsi jalur</label>
                            <textarea id="deskripsi_jalur" name="deskripsi" rows="2" maxlength="2000" class="form-control form-control-sm" required>{{ old('deskripsi', $jalur->deskripsi) }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-primary btn-sm">Simpan Profil Jalur</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white fw-semibold">Daftar Kuota Harian Tercatat (Mulai Hari Ini)</div>
        @if ($kuotaHarian->isEmpty())
            <div class="card-body">
                @include('partials.empty-state', [
                    'judul' => 'Belum ada kuota harian khusus',
                    'pesan' => 'Semua tanggal mendatang saat ini mengikuti kuota default jalur (' . $jalur->kuota_maksimal_per_hari . ' pendaki/hari).',
                ])
            </div>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table gt-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kuota Efektif</th>
                            <th>Terpakai</th>
                            <th>Sisa</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kuotaHarian as $k)
                            @php
                                $efektif = $k->kuota_maksimal ?? $jalur->kuota_maksimal_per_hari;
                            @endphp
                            <tr>
                                <td class="gt-num">{{ $k->tanggal->format('d-m-Y') }}</td>
                                <td class="gt-num">{{ $efektif }}</td>
                                <td class="gt-num">{{ $k->kuota_terpakai }}</td>
                                <td class="gt-num fw-semibold">{{ max(0, $efektif - $k->kuota_terpakai) }}</td>
                                <td class="small text-muted">{{ $k->kuota_maksimal !== null ? 'Kuota khusus' : 'Mengikuti default jalur' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-md-none d-flex flex-column gap-2 p-3">
                @foreach ($kuotaHarian as $k)
                    @php
                        $efektif = $k->kuota_maksimal ?? $jalur->kuota_maksimal_per_hari;
                        $sisa = max(0, $efektif - $k->kuota_terpakai);
                    @endphp
                    <div class="gt-adaptive-item">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold gt-num">{{ $k->tanggal->format('d-m-Y') }}</span>
                            <span class="small fw-semibold gt-num" style="color: var(--gt-pine);">Sisa {{ $sisa }} / {{ $efektif }}</span>
                        </div>
                        <div class="small text-muted">
                            Terpakai <strong class="gt-num">{{ $k->kuota_terpakai }}</strong> &middot; {{ $k->kuota_maksimal !== null ? 'Kuota khusus' : 'Default jalur' }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
