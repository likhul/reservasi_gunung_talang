@extends('layouts.petugas')

@section('title', 'Penanganan SOS #' . $laporan->id)

@section('content')
    @php
        $sosAktif = in_array($laporan->status, ['baru', 'diterima', 'ditangani'], true);
    @endphp
    <div class="card border-0 mb-3 text-white" style="background-color: {{ $sosAktif ? 'var(--gt-danger)' : 'var(--gt-pine)' }};">
        <div class="card-body py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="small text-white-50 text-uppercase fw-bold">{{ $sosAktif ? 'SOS Aktif — Perlu Respons' : 'Laporan SOS Selesai' }}</div>
                <h1 class="h4 fw-bold mb-0 text-white">Laporan Darurat #{{ $laporan->id }}</h1>
            </div>
            <a href="{{ route('petugas.sos.index') }}" class="btn btn-outline-light btn-sm rounded-pill px-3">Kembali ke Daftar</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <dl class="row mb-0 small">
                <dt class="col-sm-3 text-muted">Status</dt>
                <dd class="col-sm-9">
                    @include('partials.status-badge', ['status' => $laporan->status])
                    @if ($laporan->is_tidak_sengaja)
                        <span class="gt-badge gt-badge-menunggu ms-1">Ditandai Tidak Sengaja oleh Pelapor</span>
                    @endif
                </dd>
                <dt class="col-sm-3 text-muted">Reservasi / Jalur</dt>
                <dd class="col-sm-9">
                    <a href="{{ route('petugas.reservasi.show', $laporan->reservasi) }}">#{{ $laporan->reservasi_id }}</a>
                    ({{ $laporan->reservasi->jalurNaik->nama_jalur }} &rarr; {{ $laporan->reservasi->jalurTurun->nama_jalur }})
                </dd>
                <dt class="col-sm-3 text-muted">Pelapor</dt>
                <dd class="col-sm-9">{{ $laporan->pelapor->nama }} (<span class="gt-num">{{ $laporan->pelapor->no_hp }}</span>)</dd>
                <dt class="col-sm-3 text-muted">Jenis &amp; Korban</dt>
                <dd class="col-sm-9">{{ str_replace('_', ' ', $laporan->jenis_kejadian) }} (<span class="gt-num">{{ $laporan->jumlah_korban }}</span> korban)</dd>
                <dt class="col-sm-3 text-muted">Keterangan</dt>
                <dd class="col-sm-9">{{ $laporan->keterangan }}</dd>
                <dt class="col-sm-3 text-muted">Lokasi GPS</dt>
                <dd class="col-sm-9">
                    @if ($laporan->latitude !== null && $laporan->longitude !== null)
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <code class="gt-mono">{{ $laporan->latitude }}, {{ $laporan->longitude }}</code>
                            @if ($laporan->akurasi) <span class="text-muted">(akurasi &plusmn;{{ $laporan->akurasi }} m)</span> @endif
                            <a href="https://maps.google.com/?q={{ $laporan->latitude }},{{ $laporan->longitude }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary gt-copy-btn">Buka di Google Maps</a>
                            <button type="button" class="btn btn-outline-secondary gt-copy-btn" data-copy-text="{{ $laporan->latitude }}, {{ $laporan->longitude }}" aria-label="Salin koordinat GPS">Salin</button>
                        </div>
                    @else
                        Tidak tersedia
                    @endif
                </dd>
                <dt class="col-sm-3 text-muted">Posisi Manual</dt>
                <dd class="col-sm-9">{{ $laporan->posisi_manual ?? '-' }}</dd>
                <dt class="col-sm-3 text-muted">Waktu Lapor</dt>
                <dd class="col-sm-9 gt-num">{{ $laporan->waktu_lapor->format('d-m-Y H:i') }} WIB</dd>
                <dt class="col-sm-3 text-muted">Respons Pertama</dt>
                <dd class="col-sm-9 gt-num">{{ $laporan->direspon_pertama_at ? $laporan->direspon_pertama_at->format('d-m-Y H:i') . ' WIB' : 'Belum direspons' }}</dd>
                <dt class="col-sm-3 text-muted">Catatan Penanganan Terakhir</dt>
                <dd class="col-sm-9">{{ $laporan->catatan_penanganan ?? '-' }}</dd>
            </dl>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white fw-semibold">
            {{ $laporan->status === 'selesai' ? 'Buka Kembali Laporan SOS' : 'Perbarui Status Penanganan' }}
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('petugas.sos.status', $laporan) }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="status" class="form-label">Status baru</label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @if ($laporan->status === 'selesai')
                                <option value="ditangani" selected>Ditangani (Buka Kembali)</option>
                            @else
                                @foreach (['diterima' => 'Diterima', 'ditangani' => 'Ditangani', 'selesai' => 'Selesai'] as $val => $lbl)
                                    <option value="{{ $val }}" @selected(old('status', $laporan->status) === $val)>{{ $lbl }}</option>
                                @endforeach
                            @endif
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label for="catatan_penanganan" class="form-label">
                            {{ $laporan->status === 'selesai' ? 'Alasan membuka kembali (wajib)' : 'Catatan penanganan (wajib saat menyelesaikan)' }}
                        </label>
                        <textarea id="catatan_penanganan" name="catatan_penanganan" rows="2" maxlength="2000"
                            class="form-control @error('catatan_penanganan') is-invalid @enderror">{{ old('catatan_penanganan') }}</textarea>
                        @error('catatan_penanganan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button type="submit" class="btn btn-danger btn-sm mt-3">
                    {{ $laporan->status === 'selesai' ? 'Buka Kembali ke Ditangani' : 'Simpan Perubahan Status' }}
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white fw-semibold">Riwayat Tindakan SOS</div>
        <div class="card-body">
            <ol class="gt-timeline mb-0">
                @foreach ($laporan->riwayat as $rw)
                    @php
                        $rwClass = $rw->status_sesudah === 'selesai' ? 'gt-timeline-item-positif' : ($rw->status_sesudah === 'baru' ? 'gt-timeline-item-darurat' : '');
                    @endphp
                    <li class="gt-timeline-item {{ $rwClass }}">
                        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-1">
                            <span class="fw-semibold small">{{ str_replace('_', ' ', $rw->aksi) }}</span>
                            <span class="small text-muted gt-num">{{ $rw->waktu_aksi->format('d-m-Y H:i') }} WIB</span>
                        </div>
                        <div class="small mt-1">
                            Status: {{ $rw->status_sebelum ?? '-' }} &rarr; <strong>{{ $rw->status_sesudah }}</strong>
                            &middot; Pelaku: {{ $rw->aktor?->nama ?? '-' }}
                        </div>
                        @if ($rw->catatan)
                            <div class="small text-muted mt-1">{{ $rw->catatan }}</div>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
@endsection
