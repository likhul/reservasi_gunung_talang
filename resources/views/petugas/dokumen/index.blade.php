@extends('layouts.petugas')

@section('title', 'Verifikasi Dokumen Akta Nikah')

@section('content')
    <h1 class="h4 fw-bold mb-3">Antrean Verifikasi Akta Nikah</h1>

    @forelse ($antrean as $r)
        @php
            $dokAktif = $r->dokumen->where('status', 'menunggu_verifikasi')->sortByDesc('percobaan_ke')->first();
            $lewatSla = $r->dokumen_masuk_antrean_at && $r->dokumen_masuk_antrean_at->diffInHours(now()) >= 24;
        @endphp
        <div class="card gt-card-interactive mb-2">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small">
                    <strong class="gt-num">Reservasi #{{ $r->id }}</strong> &middot; {{ $r->pendaki->nama }}
                    <span class="gt-badge gt-badge-aktif ms-1">Percobaan ke-{{ $dokAktif?->percobaan_ke ?? 1 }}</span>
                </div>
                @if ($lewatSla)
                    <span class="gt-badge gt-badge-darurat">Melewati SLA 24 jam</span>
                @else
                    <span class="gt-badge gt-badge-positif">Dalam SLA 24 jam</span>
                @endif
            </div>
            <div class="card-body py-2 px-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small gt-num">
                    <span class="text-muted">
                        Naik: <strong class="text-body">{{ $r->tanggal_pendakian->format('d-m-Y') }}</strong> &middot;
                        Antrean: {{ $r->dokumen_masuk_antrean_at?->format('d-m-Y H:i') ?? '-' }} WIB &middot;
                        Tolak: {{ $r->jumlah_penolakan_dokumen }}x
                    </span>
                    @if ($dokAktif)
                        <a href="{{ route('berkas.akta-nikah', [$r, $dokAktif]) }}" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Berkas</a>
                    @endif
                </div>

                <form method="POST" action="{{ route('petugas.dokumen.verifikasi', $r) }}" class="row g-2 align-items-center">
                    @csrf
                    <div class="col-md">
                        <input type="text" name="catatan_penolakan" maxlength="1000" class="form-control form-control-sm" placeholder="Catatan penolakan (wajib jika ditolak)" aria-label="Catatan penolakan">
                    </div>
                    <div class="col-12 col-md-auto d-flex gap-2">
                        <button type="submit" name="keputusan" value="setujui" class="btn btn-primary btn-sm rounded-pill px-3 flex-grow-1">Setujui</button>
                        <button type="submit" name="keputusan" value="tolak" class="btn btn-danger btn-sm rounded-pill px-3 flex-grow-1">Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    @empty
        @include('partials.empty-state', [
            'judul' => 'Antrean verifikasi dokumen kosong',
            'pesan' => 'Belum ada dokumen menunggu verifikasi.',
        ])
    @endforelse

    <div class="mt-3">{{ $antrean->links() }}</div>
@endsection
