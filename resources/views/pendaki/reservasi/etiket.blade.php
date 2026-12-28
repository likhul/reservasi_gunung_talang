@extends('layouts.app')

@section('title', 'E-Tiket Pendakian | ' . $reservasi->kode_pemesanan)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <a href="{{ route('pendaki.reservasi.show', $reservasi) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">&larr; Kembali ke Detail</a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">Cetak / Simpan PDF</button>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <article class="card border-0 shadow overflow-hidden text-white" style="background: linear-gradient(165deg, var(--gt-pine-dark) 0%, var(--gt-pine) 100%);" data-reveal>
                <div class="card-body p-4 text-center">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="gt-hero-eyebrow">E-Tiket Pendakian</span>
                        @include('partials.status-badge', ['status' => $reservasi->status])
                    </div>

                    <h1 class="h4 fw-bold mb-1 text-white">Gunung Talang</h1>
                    <div class="small gt-text-on-pine mb-3">2.597 MDPL &middot; Kab. Solok, Sumatera Barat</div>

                    <div class="d-inline-block bg-white p-3 rounded-3 shadow-sm mb-3">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(188)->margin(1)->generate(route('petugas.scan-qr.buka', $reservasi->kode_pemesanan)) !!}
                    </div>

                    <div class="small gt-text-on-pine">Kode Pemesanan</div>
                    <div class="h4 fw-bold gt-mono mb-3" style="color: var(--gt-sand);">{{ $reservasi->kode_pemesanan }}</div>

                    <div class="bg-white text-dark rounded-3 p-3 text-start mb-3">
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted fw-normal">Tanggal</dt>
                            <dd class="col-7 fw-bold gt-num text-end mb-1">{{ $reservasi->tanggal_pendakian->format('d-m-Y') }}</dd>

                            <dt class="col-5 text-muted fw-normal">Jalur Naik</dt>
                            <dd class="col-7 fw-bold text-end mb-1">{{ $reservasi->jalurNaik->nama_jalur }}</dd>

                            <dt class="col-5 text-muted fw-normal">Jalur Turun</dt>
                            <dd class="col-7 fw-bold text-end mb-1">{{ $reservasi->jalurTurun->nama_jalur }}</dd>

                            <dt class="col-5 text-muted fw-normal">Anggota</dt>
                            <dd class="col-7 fw-bold gt-num text-end mb-0">{{ $reservasi->jumlah_pendaki }} orang</dd>
                        </dl>

                        <div class="border-top mt-2 pt-2">
                            <div class="gt-label-micro mb-1">Rombongan</div>
                            <ul class="list-unstyled small mb-0 d-flex flex-column gap-1">
                                @foreach ($reservasi->anggota as $idx => $a)
                                    <li class="d-flex justify-content-between align-items-center">
                                        <span>{{ $idx + 1 }}. {{ $a->nama }} @if ($a->is_ketua_kelompok)<span class="text-muted">(Ketua)</span>@endif</span>
                                        <span class="gt-mono text-muted">{{ $a->kode_unik }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <div class="small gt-text-on-pine">Tunjukkan QR ini ke petugas pos saat check-in &amp; check-out.</div>
                </div>
            </article>
        </div>
    </div>
@endsection
