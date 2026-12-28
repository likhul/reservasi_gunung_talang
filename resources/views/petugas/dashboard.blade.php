@extends('layouts.petugas')

@section('title', 'Dashboard Petugas')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" data-reveal>
        <div>
            <h1 class="h4 fw-bold mb-0">Dashboard Operasional Petugas</h1>
            <p class="small text-muted mb-0">{{ $user->nama }} &middot; bertugas di <strong>Jalur {{ $user->jalur?->nama_jalur ?? '-' }}</strong></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('petugas.scan-qr.index') }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">Scan QR Check-in/Out</a>
            <a href="{{ route('petugas.kuota.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Kelola Jalur</a>
        </div>
    </div>

    {{-- Zona 1: Polling SOS Lintas Basecamp --}}
    <div id="sos-polling-banner" data-polling-url="{{ route('petugas.sos.polling') }}" class="mb-3"></div>

    {{-- 4 Kartu Metrik Operasional Sejajar --}}
    <div class="row g-3 mb-4" data-stagger="60">
        <div class="col-6 col-xl-3">
            <a href="{{ route('petugas.dokumen.index') }}" class="card text-decoration-none text-reset h-100">
                <div class="card-body py-3">
                    <div class="small text-muted mb-1">Verifikasi Dokumen</div>
                    <div class="h3 fw-bold gt-num mb-0" data-count-to="{{ $antrean['dokumen'] }}" style="color: {{ $antrean['dokumen'] > 0 ? 'var(--gt-warning)' : 'var(--gt-pine)' }};">{{ $antrean['dokumen'] }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('petugas.pembayaran.index') }}" class="card text-decoration-none text-reset h-100">
                <div class="card-body py-3">
                    <div class="small text-muted mb-1">Verifikasi Pembayaran</div>
                    <div class="h3 fw-bold gt-num mb-0" data-count-to="{{ $antrean['pembayaran'] }}" style="color: {{ $antrean['pembayaran'] > 0 ? 'var(--gt-warning)' : 'var(--gt-pine)' }};">{{ $antrean['pembayaran'] }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('petugas.reservasi.index') }}" class="card text-decoration-none text-reset h-100">
                <div class="card-body py-3">
                    <div class="small text-muted mb-1">Terjadwal Hari Ini</div>
                    <div class="h3 fw-bold gt-num mb-0" data-count-to="{{ $terjadwalHariIni }}" style="color: var(--gt-pine);">{{ $terjadwalHariIni }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('petugas.sos.index') }}" class="card text-decoration-none text-reset h-100" @if ($antrean['sos_aktif'] > 0) style="border-color: var(--gt-danger); background-color: var(--gt-danger-soft);" @endif>
                <div class="card-body py-3">
                    <div class="small {{ $antrean['sos_aktif'] > 0 ? 'text-danger fw-semibold' : 'text-muted' }} mb-1">Laporan SOS Aktif</div>
                    <div class="h3 fw-bold gt-num mb-0" data-count-to="{{ $antrean['sos_aktif'] }}" style="color: {{ $antrean['sos_aktif'] > 0 ? 'var(--gt-danger)' : 'var(--gt-pine)' }};">{{ $antrean['sos_aktif'] }}</div>
                </div>
            </a>
        </div>
    </div>

    {{-- Zona 2: 2 Kolom Seimbang (Antrean Piket Kiri, Kuota + Cuaca Kanan) --}}
    <div class="row g-4 align-items-start">
        <div class="col-lg-7 d-flex flex-column gap-4" data-reveal>
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Antrean Piket Jalur Tugas</span>
                    <span class="small text-muted">Jalur {{ $user->jalur?->nama_jalur ?? '-' }}</span>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <div class="gt-piket-row">
                        <div>
                            <div class="fw-semibold small">
                                Verifikasi Akta Nikah
                                @if ($antrean['dokumen_lewat_sla'] > 0)
                                    <span class="gt-badge gt-badge-darurat ms-1">{{ $antrean['dokumen_lewat_sla'] }} &gt; SLA 24j</span>
                                @endif
                            </div>
                            <div class="small text-muted gt-num">{{ $antrean['dokumen'] }} menunggu pemeriksaan</div>
                        </div>
                        <a href="{{ route('petugas.dokumen.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Buka</a>
                    </div>
                    <div class="gt-piket-row">
                        <div>
                            <div class="fw-semibold small">Verifikasi Pembayaran</div>
                            <div class="small text-muted gt-num">{{ $antrean['pembayaran'] }} bukti transfer menunggu</div>
                        </div>
                        <a href="{{ route('petugas.pembayaran.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Buka</a>
                    </div>
                    <div class="gt-piket-row">
                        <div>
                            <div class="fw-semibold small">Pembatalan Lunas</div>
                            <div class="small text-muted gt-num">{{ $antrean['pembatalan'] }} permohonan menunggu</div>
                        </div>
                        <a href="{{ route('petugas.pembatalan.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Buka</a>
                    </div>
                </div>
            </div>

            <div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold text-muted text-uppercase">Cuaca Puncak</span>
                    <a href="{{ route('petugas.cuaca.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Cuaca Manual</a>
                </div>
                @include('partials.widget-cuaca', ['tanpaKartu' => true])
            </div>
        </div>

        <div class="col-lg-5" data-reveal>
            <div class="card">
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
                                    <a href="{{ route('petugas.kuota.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Kelola</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
