@extends('layouts.app')

@section('title', 'Pembayaran Reservasi #' . $reservasi->id)

@section('content')
    @php
        $pembayaranTerakhir = $reservasi->pembayaran->last();
        $adaMenungguVerifikasi = $reservasi->pembayaran->contains('status', 'menunggu_verifikasi');
        $bolehUnggah = $isKetua
            && $reservasi->status === 'menunggu_pembayaran'
            && $reservasi->batas_pembayaran_at
            && now()->lte($reservasi->batas_pembayaran_at)
            && ! $adaMenungguVerifikasi;
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">Pembayaran Reservasi #{{ $reservasi->id }}</h1>
            <div class="d-flex flex-wrap align-items-center gap-2 small">
                <span class="text-muted">Status Reservasi:</span>
                @include('partials.status-badge', ['status' => $reservasi->status])
                <span class="text-muted ms-1">Status Pembayaran:</span>
                @if ($pembayaranTerakhir)
                    @include('partials.status-badge', ['status' => $pembayaranTerakhir->status])
                @else
                    @include('partials.status-badge', ['status' => '', 'label' => 'Belum diterbitkan'])
                @endif
            </div>
        </div>
        <a href="{{ route('pendaki.reservasi.show', $reservasi) }}" class="btn btn-outline-secondary btn-sm">Kembali ke Detail</a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <dl class="row mb-0 small">
                <dt class="col-sm-4 text-muted">Kode Bayar</dt>
                <dd class="col-sm-8 d-flex flex-wrap align-items-center gap-2">
                    <code class="fs-5 fw-bold gt-mono">{{ $reservasi->kode_bayar ?? '-' }}</code>
                    @if ($reservasi->kode_bayar)
                        <button type="button" class="btn btn-outline-primary gt-copy-btn"
                            data-copy-text="{{ $reservasi->kode_bayar }}"
                            aria-label="Salin Kode Bayar">Salin</button>
                    @endif
                </dd>
                @if ($reservasi->batas_pembayaran_at)
                    <dt class="col-sm-4 text-muted">Batas Pembayaran (24 Jam)</dt>
                    <dd class="col-sm-8">
                        {{ $reservasi->batas_pembayaran_at->format('d-m-Y H:i') }} WIB
                        <span class="gt-badge gt-badge-menunggu ms-1" data-countdown="{{ $reservasi->batas_pembayaran_at->toIso8601String() }}"></span>
                    </dd>
                @endif
                <dt class="col-sm-4 text-muted">Informasi Tarif &amp; Rekening ({{ $reservasi->jalurNaik->nama_jalur }})</dt>
                <dd class="col-sm-8 text-muted">{!! nl2br(e($reservasi->jalurNaik->deskripsi)) !!}</dd>
            </dl>
        </div>
    </div>

    @if ($bolehUnggah)
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">Unggah Bukti Transfer</div>
            <div class="card-body">
                <form method="POST" action="{{ route('pendaki.pembayaran.unggah', $reservasi) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="nominal" class="form-label small fw-semibold">Nominal transfer (Rp)</label>
                            <input type="number" id="nominal" name="nominal" min="1" step="0.01" value="{{ old('nominal') }}"
                                class="form-control @error('nominal') is-invalid @enderror" required>
                            @error('nominal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label for="bukti_transfer" class="form-label small fw-semibold">Berkas bukti transfer (JPG/PNG/PDF, maks. 5 MB)</label>
                            <div class="gt-dropzone" data-dropzone>
                                <input type="file" id="bukti_transfer" name="bukti_transfer" accept=".jpg,.jpeg,.png,.pdf"
                                    class="gt-dropzone-input @error('bukti_transfer') is-invalid @enderror" required>
                                <div class="small fw-semibold mb-1" style="color: var(--gt-pine);">Unggah Bukti Transfer</div>
                                <div class="small text-muted" data-dropzone-info>Klik untuk memilih berkas atau seret ke area ini (JPG, PNG, PDF, maks. 5 MB).</div>
                                <div class="mt-2 d-none" data-dropzone-preview></div>
                            </div>
                            @error('bukti_transfer')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3 fw-semibold">Kirim Bukti Transfer</button>
                </form>
            </div>
        </div>
    @elseif ($adaMenungguVerifikasi)
        <div class="alert alert-info small">Bukti transfer Anda sedang menunggu verifikasi petugas jalur naik.</div>
    @endif

    <div class="card">
        <div class="card-header bg-white fw-semibold">Riwayat Percobaan Pembayaran</div>
        <div class="card-body">
            @if ($reservasi->pembayaran->isEmpty())
                @include('partials.empty-state', ['ikon' => 'pembayaran', 'judul' => 'Belum ada catatan pembayaran'])
            @else
                <ol class="gt-timeline">
                    @foreach ($reservasi->pembayaran as $i => $p)
                        @php
                            $dot = match ($p->status) { 'diterima' => 'is-positif', 'ditolak', 'kedaluwarsa' => 'is-kritis', default => 'is-menunggu' };
                        @endphp
                        <li class="gt-timeline-item">
                            <span class="gt-timeline-dot {{ $dot }}" aria-hidden="true"></span>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <span class="fw-semibold small">Percobaan #{{ $i + 1 }} &middot; {{ $p->nominal !== null ? 'Rp ' . number_format((float) $p->nominal, 0, ',', '.') : 'Menunggu unggah bukti' }}</span>
                                @include('partials.status-badge', ['status' => $p->status])
                            </div>
                            <div class="small text-muted mb-1">
                                Diunggah: {{ $p->diunggah_at ? $p->diunggah_at->format('d-m-Y H:i') . ' WIB' : '-' }} &middot;
                                Batas: {{ $p->batas_waktu->format('d-m-Y H:i') }} WIB
                            </div>
                            @if ($p->catatan_penolakan)
                                <div class="small text-danger mb-2">Catatan penolakan: {{ $p->catatan_penolakan }}</div>
                            @endif
                            @if ($p->bukti_transfer)
                                <a href="{{ route('berkas.bukti-transfer', [$reservasi, $p]) }}" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Bukti Transfer</a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>
@endsection
