@extends('layouts.app')

@section('title', 'E-Tiket Pendakian | ' . $reservasi->kode_pemesanan)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <a href="{{ route('pendaki.reservasi.show', $reservasi) }}" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Detail</a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm fw-semibold">Cetak / Simpan PDF</button>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <article class="card shadow-sm overflow-hidden">
                <div class="card-header py-3 text-white d-flex justify-content-between align-items-center" style="background-color: var(--gt-pine-dark);">
                    <div>
                        <div class="gt-hero-eyebrow mb-1">E-Tiket Resmi Pendakian</div>
                        <h1 class="h5 fw-bold mb-0">Gunung Talang &middot; 2.597 MDPL</h1>
                    </div>
                    @include('partials.status-badge', ['status' => $reservasi->status])
                </div>

                <div class="card-body p-4">
                    <div class="text-center pb-3 mb-3 border-bottom">
                        <div class="d-inline-block p-3 rounded border mb-2" style="background-color: var(--gt-bg);">
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(180)->margin(1)->generate(route('petugas.scan-qr.buka', $reservasi->kode_pemesanan)) !!}
                        </div>
                        <div class="gt-label-micro">Kode Pemesanan</div>
                        <div class="h4 fw-bold gt-mono mb-1" style="color: var(--gt-pine);">{{ $reservasi->kode_pemesanan }}</div>
                        <div class="small text-muted">Tunjukkan QR ini ke petugas pos saat check-in dan check-out.</div>
                    </div>

                    <dl class="row small mb-3">
                        <dt class="col-5 text-muted">Tanggal Pendakian</dt>
                        <dd class="col-7 fw-semibold gt-num text-end">{{ $reservasi->tanggal_pendakian->format('d-m-Y') }}</dd>

                        <dt class="col-5 text-muted">Jalur Naik</dt>
                        <dd class="col-7 fw-semibold text-end">{{ $reservasi->jalurNaik->nama_jalur }}</dd>

                        <dt class="col-5 text-muted">Rencana Jalur Turun</dt>
                        <dd class="col-7 fw-semibold text-end">{{ $reservasi->jalurTurun->nama_jalur }}</dd>

                        <dt class="col-5 text-muted">Ketua Rombongan</dt>
                        <dd class="col-7 fw-semibold text-end">{{ $reservasi->pendaki->nama }}</dd>

                        <dt class="col-5 text-muted">Jumlah Pendaki</dt>
                        <dd class="col-7 fw-semibold gt-num text-end">{{ $reservasi->jumlah_pendaki }} orang</dd>
                    </dl>

                    <div class="border-top pt-3">
                        <div class="gt-label-micro mb-2">Daftar Anggota Rombongan</div>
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
            </article>
        </div>
    </div>
@endsection
