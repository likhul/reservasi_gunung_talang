@extends('layouts.petugas')

@section('title', 'Verifikasi Pembayaran')

@section('content')
    <h1 class="h4 fw-bold mb-3">Antrean Verifikasi Pembayaran</h1>

    @forelse ($antrean as $p)
        @php
            $r = $p->reservasi;
            $lewatBatas = $r->batas_pembayaran_at && now()->gt($r->batas_pembayaran_at);
        @endphp
        <div class="card gt-card-interactive mb-2">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small">
                    <strong class="gt-num">Reservasi #{{ $r->id }}</strong> &middot; {{ $r->pendaki->nama }} (<code class="gt-mono">{{ $r->kode_bayar }}</code>)
                </div>
                @if ($lewatBatas)
                    <span class="gt-badge gt-badge-menunggu">Verifikasi Pasca Batas 24 Jam</span>
                @endif
            </div>
            <div class="card-body py-2 px-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small gt-num">
                    <span class="text-muted">
                        Naik: <strong class="text-body">{{ $r->tanggal_pendakian->format('d-m-Y') }}</strong> ({{ $r->jumlah_pendaki }} org) &middot;
                        Nominal: <strong class="text-body">Rp {{ number_format((float) $p->nominal, 0, ',', '.') }}</strong> &middot;
                        Batas: {{ $p->batas_waktu->format('d-m-Y H:i') }} WIB
                    </span>
                    <a href="{{ route('berkas.bukti-transfer', [$r, $p]) }}" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Bukti</a>
                </div>

                <form method="POST" action="{{ route('petugas.pembayaran.verifikasi', $p) }}" class="row g-2 align-items-center">
                    @csrf
                    <div class="col-md">
                        <input type="text" name="catatan_penolakan" maxlength="1000" class="form-control form-control-sm" placeholder="Catatan penolakan (wajib jika ditolak)" aria-label="Catatan penolakan">
                    </div>
                    <div class="col-12 col-md-auto d-flex gap-2">
                        <button type="submit" name="keputusan" value="terima" class="btn btn-primary btn-sm rounded-pill px-3 flex-grow-1">Terima (Lunas)</button>
                        <button type="submit" name="keputusan" value="tolak" class="btn btn-danger btn-sm rounded-pill px-3 flex-grow-1">Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    @empty
        @include('partials.empty-state', [
            'judul' => 'Antrean verifikasi pembayaran kosong',
            'pesan' => 'Belum ada bukti transfer menunggu verifikasi.',
        ])
    @endforelse

    <div class="mt-3">{{ $antrean->links() }}</div>
@endsection
