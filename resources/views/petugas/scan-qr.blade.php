@extends('layouts.petugas')

@section('title', 'Scan QR Check-in / Check-out')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Scan QR Check-in &amp; Check-out</h1>
        <a href="{{ route('petugas.reservasi.index') }}" class="btn btn-outline-secondary btn-sm">Buka Daftar Reservasi Manual</a>
    </div>

    @if ($reservasiPilihan)
        <div class="card gt-callout-pine mb-4">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="gt-label-micro mb-1">Reservasi Ditemukan</div>
                    <div class="fw-bold">
                        Reservasi #{{ $reservasiPilihan->id }} (<code class="gt-mono">{{ $reservasiPilihan->kode_pemesanan }}</code>) &middot; {{ $reservasiPilihan->pendaki->nama }}
                    </div>
                    <div class="small text-muted">
                        Jalur {{ $reservasiPilihan->jalurNaik->nama_jalur }} &rarr; {{ $reservasiPilihan->jalurTurun->nama_jalur }}
                        &middot; Tanggal {{ $reservasiPilihan->tanggal_pendakian->format('d-m-Y') }}
                        &middot; Status: <strong>pendakian aktif</strong> (masih ada anggota belum check-in).
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('petugas.inventory.checkin', $reservasiPilihan) }}" class="btn btn-primary btn-sm fw-semibold">Buka Check-in &amp; Inventory</a>
                    <a href="{{ route('petugas.inventory.checkout', $reservasiPilihan) }}" class="btn btn-outline-primary btn-sm fw-semibold">Buka Check-out &amp; Evaluasi</a>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri: Pemindai Kamera QR --}}
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Pemindai Kamera QR</span>
                    <div class="d-flex gap-2">
                        <button type="button" id="btn-mulai-scan" class="btn btn-primary btn-sm">Mulai Kamera</button>
                        <button type="button" id="btn-berhenti-scan" class="btn btn-outline-danger btn-sm d-none">Hentikan</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="gt-qr-video-wrap mb-3">
                        <div id="qr-placeholder" class="text-center text-muted small p-4">
                            <div class="mb-2" style="color: var(--gt-pine);">@include('partials.icon', ['name' => 'qr', 'size' => 36])</div>
                            <div class="fw-semibold mb-1">Kamera belum aktif</div>
                            <div>Tekan <strong>Mulai Kamera</strong> lalu arahkan ke QR Kode Pemesanan pada layar ponsel atau cetakan pendaki.</div>
                        </div>
                        <video id="qr-video" class="w-100 rounded d-none" playsinline muted></video>
                        <canvas id="qr-canvas" class="d-none"></canvas>
                    </div>
                    <div id="qr-status" class="small text-muted" role="status" aria-live="polite">
                        Siap memindai. Akses kamera tersedia pada localhost/127.0.0.1 atau HTTPS.
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Input Manual Kode Pemesanan --}}
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header bg-white fw-semibold">Input Manual Kode Pemesanan</div>
                <div class="card-body">
                    <p class="small text-muted mb-3">Jika perangkat tanpa kamera atau QR sulit terbaca, ketik Kode Pemesanan (contoh: <code class="gt-mono">PMS-8K4M2B7Q</code>) untuk langsung membuka halaman check-in atau check-out.</p>
                    <form method="POST" action="{{ route('petugas.scan-qr.cari') }}" id="form-scan-qr">
                        @csrf
                        <div class="mb-3">
                            <label for="kode_pemesanan" class="form-label small fw-semibold">Kode Pemesanan</label>
                            <input type="text" id="kode_pemesanan" name="kode_pemesanan"
                                value="{{ old('kode_pemesanan') }}" maxlength="30"
                                placeholder="PMS-XXXXXXXX"
                                class="form-control gt-mono text-uppercase @error('kode_pemesanan') is-invalid @enderror" required>
                            @error('kode_pemesanan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Cari &amp; Buka Reservasi</button>
                    </form>
                    <hr>
                    <div class="small text-muted">
                        <strong>Aturan pengarahan otomatis:</strong>
                        <ul class="mb-0 mt-1 ps-3">
                            <li>Status <strong>lunas</strong> membuka Check-in (khusus petugas jalur naik).</li>
                            <li>Status <strong>pendakian aktif</strong> membuka Check-out (lintas kedua basecamp).</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/qr/jsQR.min.js') }}"></script>
    <script src="{{ asset('js/scan-qr.js') }}"></script>
@endpush
