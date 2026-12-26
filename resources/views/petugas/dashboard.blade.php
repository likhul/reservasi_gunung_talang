@extends('layouts.petugas')

@section('title', 'Dasbor Petugas')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">Dasbor Operasional Petugas</h1>
            <p class="small text-muted mb-0">{{ $user->nama }} &middot; bertugas di <strong>Jalur {{ $user->jalur?->nama_jalur ?? '-' }}</strong></p>
        </div>
        <span class="small text-muted gt-num">{{ today()->format('d-m-Y') }}</span>
    </div>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-3 rounded border bg-white">
        <div class="small">
            Terjadwal hari ini di jalur tugas: <strong class="gt-num" style="color: var(--gt-pine);">{{ $terjadwalHariIni }} rombongan</strong>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('petugas.scan-qr.index') }}" class="btn btn-primary btn-sm fw-semibold">Scan QR Check-in/Out</a>
            <a href="{{ route('petugas.kuota.index') }}" class="btn btn-outline-primary btn-sm">Kelola Jalur &amp; Pengumuman</a>
        </div>
    </div>

    {{-- Zona 1: Strip Keselamatan SOS Aktif Lintas Basecamp --}}
    <div id="sos-polling-banner" data-polling-url="{{ route('petugas.sos.polling') }}" class="mb-3"></div>

    @if ($antrean['sos_aktif'] > 0)
        <div class="card mb-4" style="border-color: var(--gt-danger); background-color: #FEF2F2;">
            <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                        style="width: 38px; height: 38px; background-color: var(--gt-danger); color: #fff;">
                        @include('partials.icon', ['name' => 'sos', 'size' => 18])
                    </span>
                    <div>
                        <div class="fw-bold text-danger">
                            SOS Aktif (Kedua Jalur): <span class="gt-num">{{ $antrean['sos_aktif'] }}</span> laporan membutuhkan respons
                        </div>
                        <div class="small text-muted">Semua petugas kedua basecamp berhak menerima dan menangani laporan lintas jalur.</div>
                    </div>
                </div>
                <a href="{{ route('petugas.sos.index') }}" class="btn btn-danger btn-sm">Tangani SOS Sekarang</a>
            </div>
        </div>
    @else
        <div class="card mb-4" style="border-color: var(--gt-sage); background-color: var(--gt-sage-soft);">
            <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2 small">
                    <span style="color: var(--gt-pine);">@include('partials.icon', ['name' => 'sos', 'size' => 16])</span>
                    <span class="fw-semibold" style="color: var(--gt-pine);">SOS Aktif (Kedua Jalur): <span class="gt-num">0</span></span>
                    <span class="text-muted">Tidak ada laporan darurat aktif di kedua jalur saat ini.</span>
                </div>
                <a href="{{ route('petugas.sos.index') }}" class="btn btn-outline-primary btn-sm">Buka Daftar SOS</a>
            </div>
        </div>
    @endif

    {{-- Zona 2: Baris Asimetris 7 : 5, Antrean Piket Jalur Tugas & Kuota Hari Ini --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Daftar Antrean Piket Jalur Tugas</span>
                    <span class="small text-muted">Jalur {{ $user->jalur?->nama_jalur ?? '-' }}</span>
                </div>
                <div class="card-body d-flex flex-column gap-2" data-stagger="70">
                    <div class="gt-piket-row">
                        <div class="d-flex align-items-center gap-3">
                            <span class="fs-4 fw-bold gt-num" data-count-to="{{ $antrean['dokumen'] }}" style="min-width: 2.25rem; color: {{ $antrean['dokumen'] > 0 ? 'var(--gt-amber)' : 'var(--gt-pine)' }};">{{ $antrean['dokumen'] }}</span>
                            <div>
                                <div class="fw-semibold small">Verifikasi Dokumen (Jalur Tugas)</div>
                                <div class="small text-muted">
                                    Akta nikah kelompok 2 orang berbeda jenis kelamin
                                    @if ($antrean['dokumen_lewat_sla'] > 0)
                                        <span class="gt-badge gt-badge-darurat ms-1">{{ $antrean['dokumen_lewat_sla'] }} &gt; SLA 24j</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('petugas.dokumen.index') }}" class="btn btn-outline-primary btn-sm">Buka Antrean</a>
                    </div>

                    <div class="gt-piket-row">
                        <div class="d-flex align-items-center gap-3">
                            <span class="fs-4 fw-bold gt-num" data-count-to="{{ $antrean['pembayaran'] }}" style="min-width: 2.25rem; color: {{ $antrean['pembayaran'] > 0 ? 'var(--gt-amber)' : 'var(--gt-pine)' }};">{{ $antrean['pembayaran'] }}</span>
                            <div>
                                <div class="fw-semibold small">Verifikasi Pembayaran (Jalur Tugas)</div>
                                <div class="small text-muted">Bukti transfer yang menunggu pemeriksaan petugas</div>
                            </div>
                        </div>
                        <a href="{{ route('petugas.pembayaran.index') }}" class="btn btn-outline-primary btn-sm">Buka Antrean</a>
                    </div>

                    <div class="gt-piket-row">
                        <div class="d-flex align-items-center gap-3">
                            <span class="fs-4 fw-bold gt-num" data-count-to="{{ $antrean['pembatalan'] }}" style="min-width: 2.25rem; color: {{ $antrean['pembatalan'] > 0 ? 'var(--gt-amber)' : 'var(--gt-pine)' }};">{{ $antrean['pembatalan'] }}</span>
                            <div>
                                <div class="fw-semibold small">Pembatalan Lunas (Jalur Tugas)</div>
                                <div class="small text-muted">Permohonan pembatalan reservasi yang sudah lunas</div>
                            </div>
                        </div>
                        <a href="{{ route('petugas.pembatalan.index') }}" class="btn btn-outline-primary btn-sm">Buka Antrean</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">Kuota Hari Ini ({{ today()->format('d-m-Y') }})</div>
                <div class="card-body d-flex flex-column gap-3">
                    @foreach ($jalurHariIni as $j)
                        @php
                            $efektif = (int) $j->kuota_efektif_hari_ini;
                            $terpakai = (int) $j->kuota_terpakai_hari_ini;
                            $persen = $efektif > 0 ? min(100, (int) round(($terpakai / $efektif) * 100)) : 0;
                        @endphp
                        <div class="p-3 rounded border" style="background-color: var(--gt-bg);">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold">Jalur {{ $j->nama_jalur }}</span>
                                <span class="small text-muted gt-num">Sisa <strong data-count-to="{{ $j->sisa_kuota_hari_ini }}">{{ $j->sisa_kuota_hari_ini }}</strong> / {{ $efektif }}</span>
                            </div>
                            <div class="progress mb-2" style="height: 6px;">
                                <div class="progress-bar" style="width: {{ $persen }}%; background-color: var(--gt-pine);"></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small text-muted gt-num">Terpakai: {{ $terpakai }} pendaki</span>
                                @if ($user->jalur_id === $j->id)
                                    <a href="{{ route('petugas.kuota.index') }}" class="btn btn-outline-primary btn-sm">Kelola Kuota</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Zona 3: Cuaca Kawasan Puncak & Akses Cepat Cuaca Manual --}}
    <div class="mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="small fw-semibold text-muted text-uppercase">Pemantauan Cuaca Kawasan Puncak</span>
        <a href="{{ route('petugas.cuaca.index') }}" class="btn btn-outline-secondary btn-sm">Kelola Cuaca Manual</a>
    </div>
    @include('partials.widget-cuaca')
@endsection
