@extends('layouts.app')

@section('title', 'Riwayat Reservasi')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Riwayat Reservasi Saya</h1>
        <a href="{{ route('pendaki.reservasi.create') }}" class="btn btn-primary btn-sm">Buat Reservasi</a>
    </div>

    @if ($reservasi->isEmpty())
        @include('partials.empty-state', [
            'ikon' => 'reservasi',
            'judul' => 'Belum ada reservasi pendakian',
            'pesan' => 'Buat reservasi baru atau gabung lewat Kode Unik Anggota.',
            'ctaLabel' => 'Buat Reservasi Pertama',
            'ctaUrl' => route('pendaki.reservasi.create'),
        ])
    @else
        {{-- Desktop & Tablet (>= md): Structured Table --}}
        <div class="card d-none d-md-block">
            <div class="table-responsive">
                <table class="table gt-table align-middle">
                    <thead>
                        <tr>
                            <th>Reservasi</th>
                            <th>Tanggal</th>
                            <th>Jalur Naik &rarr; Turun</th>
                            <th>Pendaki</th>
                            <th>Status Reservasi</th>
                            <th>Kode Bayar</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservasi as $r)
                            <tr>
                                <td class="fw-semibold">#{{ $r->id }}</td>
                                <td class="gt-num">{{ $r->tanggal_pendakian->format('d-m-Y') }}</td>
                                <td>{{ $r->jalurNaik->nama_jalur }} &rarr; {{ $r->jalurTurun->nama_jalur }}</td>
                                <td class="gt-num">{{ $r->jumlah_pendaki }} orang</td>
                                <td>@include('partials.status-badge', ['status' => $r->status])</td>
                                <td class="gt-mono small">{{ $r->kode_bayar ?? '-' }}</td>
                                <td class="text-end"><a href="{{ route('pendaki.reservasi.show', $r) }}" class="btn btn-outline-primary btn-sm">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile (< md): Adaptive List tanpa horizontal scroll --}}
        <div class="d-md-none d-flex flex-column gap-3">
            @foreach ($reservasi as $r)
                <article class="gt-adaptive-item">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <strong class="gt-num">Reservasi #{{ $r->id }}</strong>
                        @include('partials.status-badge', ['status' => $r->status])
                    </div>
                    <div class="small mb-1">
                        {{ $r->jalurNaik->nama_jalur }} &rarr; {{ $r->jalurTurun->nama_jalur }}
                    </div>
                    <div class="small text-muted mb-3">
                        {{ $r->tanggal_pendakian->format('d-m-Y') }} &middot; {{ $r->jumlah_pendaki }} orang
                        @if ($r->kode_bayar)
                            &middot; <span class="gt-mono">{{ $r->kode_bayar }}</span>
                        @endif
                    </div>
                    <a href="{{ route('pendaki.reservasi.show', $r) }}" class="btn btn-outline-primary btn-sm w-100">Lihat Detail Reservasi</a>
                </article>
            @endforeach
        </div>

        <div class="mt-3">{{ $reservasi->links() }}</div>
    @endif
@endsection
