@extends('layouts.petugas')

@section('title', 'Persetujuan Pembatalan Lunas')

@section('content')
    <h1 class="h4 fw-bold mb-3">Permohonan Pembatalan Reservasi Lunas</h1>

    @forelse ($antrean as $r)
        @php
            $pengajuan = $r->pengajuanPembatalan->where('status', 'menunggu_persetujuan')->first();
        @endphp
        <div class="card gt-card-interactive mb-2">
            <div class="card-header bg-white py-2 small">
                <strong class="gt-num">Reservasi #{{ $r->id }}</strong> &middot; {{ $r->pendaki->nama }} (<code class="gt-mono">{{ $r->kode_pemesanan }}</code>)
            </div>
            <div class="card-body py-2 px-3">
                <div class="small mb-2 gt-num text-muted">
                    Naik: <strong class="text-body">{{ $r->tanggal_pendakian->format('d-m-Y') }}</strong> ({{ $r->jumlah_pendaki }} org) &middot;
                    Diajukan: {{ $pengajuan?->diajukan_at?->format('d-m-Y H:i') ?? '-' }} WIB &middot;
                    Alasan: <span class="text-body">{{ $pengajuan?->alasan_pengajuan ?: '-' }}</span>
                </div>

                <form method="POST" action="{{ route('petugas.pembatalan.putuskan', $r) }}" class="row g-2 align-items-center">
                    @csrf
                    <div class="col-md">
                        <input type="text" name="catatan_keputusan" maxlength="1000" class="form-control form-control-sm" placeholder="Catatan keputusan (opsional)" aria-label="Catatan keputusan">
                    </div>
                    <div class="col-12 col-md-auto d-flex gap-2">
                        <button type="submit" name="keputusan" value="setujui" class="btn btn-danger btn-sm rounded-pill px-3 flex-grow-1">Setujui Pembatalan</button>
                        <button type="submit" name="keputusan" value="tolak" class="btn btn-outline-secondary btn-sm rounded-pill px-3 flex-grow-1">Tolak (Tetap Lunas)</button>
                    </div>
                </form>
            </div>
        </div>
    @empty
        @include('partials.empty-state', [
            'judul' => 'Tidak ada permohonan pembatalan lunas',
            'pesan' => 'Belum ada permohonan pembatalan menunggu keputusan.',
        ])
    @endforelse

    <div class="mt-3">{{ $antrean->links() }}</div>
@endsection
