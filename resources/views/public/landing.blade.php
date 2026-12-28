@extends('layouts.app')

@section('title', 'Beranda | Reservasi Pendakian Gunung Talang')

@section('fullbleed')
    @php
        $totalSisaHariIni = $jalur->sum(fn ($j) => (int) ($j->sisa_kuota_hari_ini ?? 0));
        $pengumumanAktif = $jalur->filter(fn ($j) => $j->pengumumanAktif !== null || $j->status_operasional !== 'buka');
    @endphp

    {{-- 1. Full-Bleed Editorial Hero --}}
    <section class="gt-hero-full py-5 pb-5">
        <img src="{{ asset('images/hero-gunung-talang.jpg') }}"
            width="1024" height="682" fetchpriority="high" decoding="async"
            alt="Pemandangan Gunung Talang, Danau Kembar, dan area perkemahan pendaki saat matahari terbit"
            class="gt-hero-bg">
        <div class="gt-hero-scrim" aria-hidden="true"></div>
        <div class="container gt-hero-content py-3 py-lg-5">
            @include('partials.alerts')
            <div class="col-lg-8 mx-auto text-center">
                <div class="gt-hero-eyebrow mb-2">Selamat Datang di Website Resmi</div>
                <h1 class="gt-hero-title mb-3">Gunung Talang</h1>
                <p class="lead fs-6 gt-hero-lead mx-auto mb-4">
                </p>
            </div>
        </div>
    </section>

    {{-- 2. Floating 4-Pillar Summary Strip --}}
    <div class="container gt-hero-pillars-wrap mb-4" data-reveal>
        <div class="gt-hero-pillars" data-stagger="60">
            <div class="gt-pillar-item">
                <span class="gt-pillar-icon">@include('partials.icon', ['name' => 'rute', 'size' => 20])</span>
                <div>
                    <div class="fw-bold small"><span class="gt-num" data-count-to="{{ $jalur->count() }}">{{ $jalur->count() }}</span> Jalur Resmi</div>
                    <div class="small text-muted">Aia Batumbuk &amp; Bukik Bulek</div>
                </div>
            </div>
            <div class="gt-pillar-item">
                <span class="gt-pillar-icon">@include('partials.icon', ['name' => 'kuota', 'size' => 20])</span>
                <div>
                    <div class="fw-bold small"><span class="gt-num" data-count-to="{{ $totalSisaHariIni }}">{{ $totalSisaHariIni }}</span> Sisa Kuota</div>
                    <div class="small text-muted gt-num">Hari ini {{ today()->format('d-m-Y') }}</div>
                </div>
            </div>
            <div class="gt-pillar-item">
                <span class="gt-pillar-icon">@include('partials.icon', ['name' => 'reservasi', 'size' => 20])</span>
                <div>
                    <div class="fw-bold small"><span class="gt-num" data-count-to="{{ $kondisiPendakian['sedang_mendaki'] ?? 0 }}">{{ $kondisiPendakian['sedang_mendaki'] ?? 0 }}</span> Sedang Mendaki</div>
                    <div class="small text-muted">Data lapangan realtime</div>
                </div>
            </div>
            <div class="gt-pillar-item">
                <span class="gt-pillar-icon">@include('partials.icon', ['name' => 'dokumen', 'size' => 20])</span>
                <div>
                    <div class="fw-bold small">Zero Waste</div>
                    <div class="small text-muted">Pengendalian Inventory Log</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Strip Cuaca 1 Baris Ringkas (Opsi C) --}}
    @if (isset($cuaca) && in_array($cuaca['sumber'], ['api', 'cache'], true))
        @php
            $suhuStrip = $cuaca['pendukung'][0]['nilai'] ?? null;
            $kodeStrip = $cuaca['utama'][2]['nilai'] ?? '-';
            $anginStrip = $cuaca['utama'][1]['nilai'] ?? null;
        @endphp
        <div class="container mb-3" data-reveal>
            <a href="{{ route('cuaca.publik') }}" class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 rounded-3 border bg-white text-decoration-none text-body small">
                <span class="d-flex align-items-center gap-2">
                    <span style="color: var(--gt-pine);">@include('partials.icon', ['name' => 'cuaca', 'size' => 16])</span>
                    <strong class="gt-num" style="color: var(--gt-pine);">{{ $suhuStrip !== null ? $suhuStrip . ' °C' : 'Cuaca Puncak' }}</strong>
                    <span class="text-muted">&middot; {{ $kodeStrip }}@if ($anginStrip !== null) &middot; Angin {{ $anginStrip }} km/jam @endif</span>
                </span>
                <span class="fw-semibold" style="color: var(--gt-pine);">Lihat prakiraan &rarr;</span>
            </a>
        </div>
    @endif

    {{-- 3. Jalur Pendakian Horizontal + Panel Informasi Terbaru --}}
    <section id="kuota-jalur" class="py-4 py-lg-5">
        <div class="container">
            <div class="row g-4 align-items-start">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                        <div>
                            <div class="gt-label-micro mb-1">Jalur Pendakian</div>
                            <h2 class="h4 fw-bold mb-0">Pilih Jalur Pendakian Anda</h2>
                        </div>
                        <span class="small text-muted gt-num">Update {{ today()->format('d-m-Y') }}</span>
                    </div>

                    <div class="d-flex flex-column gap-3" data-stagger="70">
                        @foreach ($jalur as $j)
                            @php
                                $efektif = (int) ($j->kuota_efektif_hari_ini ?? $j->kuota_maksimal_per_hari);
                                $sisa = (int) $j->sisa_kuota_hari_ini;
                                $fotoJalur = str_contains(strtolower($j->nama_jalur), 'bukik')
                                    ? 'images/jalur-bukik-bulek.jpg'
                                    : 'images/jalur-aia-batumbuk.jpg';
                                if (! file_exists(public_path($fotoJalur))) {
                                    $fotoJalur = 'images/hero-gunung-talang.jpg';
                                }
                            @endphp
                            <article class="gt-jalur-card-h position-relative" data-reveal>
                                <div class="gt-jalur-card-h-media">
                                    <img src="{{ asset($fotoJalur) }}"
                                         alt="Suasana jalur pendakian {{ $j->nama_jalur }} Gunung Talang"
                                         width="640"
                                         height="360"
                                         loading="lazy">
                                </div>
                                <div class="gt-jalur-card-h-body">
                                    <div>
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <h3 class="h5 fw-bold mb-0">
                                                <a href="{{ route('jalur.show', $j) }}" class="stretched-link text-decoration-none text-reset">
                                                    Jalur {{ $j->nama_jalur }}
                                                </a>
                                            </h3>
                                            @if ($j->status_operasional === 'tutup_sementara')
                                                @include('partials.status-badge', ['status' => 'dibatalkan', 'label' => 'Tutup Sementara'])
                                            @elseif ($j->status_operasional === 'pembatasan')
                                                @include('partials.status-badge', ['status' => 'menunggu_pembayaran', 'label' => 'Pembatasan'])
                                            @elseif ($sisa === 0)
                                                @include('partials.status-badge', ['status' => 'dibatalkan', 'label' => 'Kuota Penuh'])
                                            @else
                                                @include('partials.status-badge', ['status' => 'lunas', 'label' => 'Tersedia'])
                                            @endif
                                        </div>

                                        <ul class="list-unstyled small text-muted mb-2 gt-num">
                                            <li><span>Ketinggian</span><strong class="text-body">2.597 mdpl</strong></li>
                                            <li><span>Estimasi</span><strong class="text-body">{{ $j->estimasi_jam ?? '4–6 jam' }}</strong></li>
                                            <li><span>Kesulitan</span><strong class="text-body">{{ $j->tingkat_kesulitan ?? 'Menengah' }}</strong></li>
                                            <li><span>Sisa kuota</span><strong style="color: var(--gt-pine);">{{ $sisa }} / {{ $efektif }}</strong></li>
                                        </ul>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                                        <span class="small fw-semibold" style="color: var(--gt-pine);">Lihat Detail Jalur &rarr;</span>
                                        @guest
                                        @elseif (! auth()->user()->isPetugas())
                                            <a href="{{ route('pendaki.reservasi.create', ['jalur_naik_id' => $j->id]) }}" class="btn btn-primary btn-sm rounded-pill px-3 position-relative z-2">Ajukan</a>
                                        @endguest
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <div class="col-lg-4 d-flex flex-column gap-3" data-reveal>
                    <aside class="gt-news-panel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold small" style="color: var(--gt-pine);">Informasi &amp; Pengumuman</span>
                            <a href="{{ route('panduan.pemesanan') }}" class="small fw-semibold text-decoration-none" style="color: var(--gt-pine);">Semua &rarr;</a>
                        </div>

                        @if ($pengumumanAktif->isNotEmpty())
                            <div class="d-flex flex-column gap-2 mb-3">
                                @foreach ($pengumumanAktif as $jp)
                                    <div class="bg-white rounded border p-3 small">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <strong class="text-body">{{ $jp->nama_jalur }}</strong>
                                            <span class="gt-badge {{ $jp->status_operasional === 'tutup_sementara' ? 'gt-badge-darurat' : 'gt-badge-menunggu' }}">
                                                {{ str_replace('_', ' ', $jp->status_operasional) }}
                                            </span>
                                        </div>
                                        @if ($jp->pengumumanAktif)
                                            <div class="fw-semibold">{{ $jp->pengumumanAktif->judul }}</div>
                                            <div class="text-muted">{{ $jp->pengumumanAktif->isi }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="bg-white rounded border p-3 small text-muted mb-3">
                                Kedua jalur pendakian beroperasi normal hari ini.
                            </div>
                        @endif

                        <div class="bg-white rounded border p-3">
                            <div class="fw-bold small mb-2">Kondisi Pendakian Gunung Talang</div>
                            <div class="row g-2 small">
                                <div class="col-6">
                                    <div class="h5 fw-bold gt-num mb-0" data-count-to="{{ $kondisiPendakian['total_pendaki'] ?? 0 }}" style="color: var(--gt-pine);">{{ $kondisiPendakian['total_pendaki'] ?? 0 }}</div>
                                    <div class="text-muted">Total Pendaki</div>
                                </div>
                                <div class="col-6">
                                    <div class="h5 fw-bold gt-num mb-0" data-count-to="{{ $kondisiPendakian['sedang_mendaki'] ?? 0 }}" style="color: var(--gt-pine);">{{ $kondisiPendakian['sedang_mendaki'] ?? 0 }}</div>
                                    <div class="text-muted">Sedang Mendaki</div>
                                </div>
                                <div class="col-6">
                                    <div class="h5 fw-bold gt-num mb-0" data-count-to="{{ $kondisiPendakian['wni'] ?? 0 }}" style="color: var(--gt-pine);">{{ $kondisiPendakian['wni'] ?? 0 }}</div>
                                    <div class="text-muted">Pendaki WNI</div>
                                </div>
                                <div class="col-6">
                                    <div class="h5 fw-bold gt-num mb-0" data-count-to="{{ $kondisiPendakian['wna'] ?? 0 }}" style="color: var(--gt-pine);">{{ $kondisiPendakian['wna'] ?? 0 }}</div>
                                    <div class="text-muted">Pendaki WNA</div>
                                </div>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Band Putih: Kalender Kuota (lebar penuh) --}}
    @if ($jalur->isNotEmpty())
        @php
            $isPendakiLogin = auth()->check() && ! auth()->user()->isPetugas();
            $urlPesanKalender = $isPendakiLogin
                ? route('pendaki.reservasi.create')
                : (auth()->guest() ? route('register') : '');
        @endphp
        <section class="gt-band-white py-4 py-lg-5 border-top">
            <div class="container">
                <div class="card w-100" id="gt-kalender-kuota" data-reveal
                    data-api-url="{{ route('kalender.kuota') }}"
                    data-bulan-awal="{{ today()->format('Y-m') }}"
                    data-is-pendaki="{{ $isPendakiLogin ? '1' : '0' }}"
                    data-pesan-url="{{ $urlPesanKalender }}">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 gt-cal-head-group">
                            <span class="fw-bold">Kalender Kuota</span>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Pilih jalur kalender">
                                @foreach ($jalur as $idx => $j)
                                    <button type="button"
                                        class="btn {{ $idx === 0 ? 'btn-primary' : 'btn-outline-secondary' }}"
                                        data-cal-jalur="{{ $j->id }}"
                                        aria-pressed="{{ $idx === 0 ? 'true' : 'false' }}">
                                        {{ $j->nama_jalur }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 gt-cal-nav-group">
                            <button type="button" id="gt-cal-prev" class="btn btn-outline-secondary btn-sm" aria-label="Bulan sebelumnya">&lsaquo;</button>
                            <span id="gt-cal-bulan" class="fw-semibold small gt-num text-center flex-grow-1" style="min-width: 112px;">{{ today()->format('m-Y') }}</span>
                            <button type="button" id="gt-cal-next" class="btn btn-outline-secondary btn-sm" aria-label="Bulan berikutnya">&rsaquo;</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 align-items-start">
                            <div class="col-md-7">
                                <div class="gt-cal-weekdays" aria-hidden="true">
                                    <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                                </div>
                                <div id="gt-cal-grid" class="gt-cal-grid"></div>

                                <div class="d-flex flex-wrap gap-3 mt-2 small text-muted">
                                    <span><span class="gt-cal-dot is-open"></span> Tersedia</span>
                                    <span><span class="gt-cal-dot is-low"></span> Menipis (&le;20)</span>
                                    <span><span class="gt-cal-dot is-full"></span> Penuh</span>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="p-3 rounded-3 border h-100" style="background-color: var(--gt-bg);">
                                    <div class="gt-label-micro mb-1">Detail Tanggal</div>
                                    <div id="gt-cal-tgl" class="fw-bold mb-2 gt-num">{{ today()->format('d-m-Y') }}</div>
                                    <dl class="row small mb-2 gt-num">
                                        <dt class="col-7 text-muted fw-normal">Kapasitas</dt>
                                        <dd class="col-5 text-end fw-semibold mb-1" id="gt-cal-efektif">-</dd>
                                        <dt class="col-7 text-muted fw-normal">Sudah Terisi</dt>
                                        <dd class="col-5 text-end fw-semibold mb-1" id="gt-cal-terpakai">-</dd>
                                        <dt class="col-7 text-muted fw-normal">Sisa Kuota</dt>
                                        <dd class="col-5 text-end fw-bold mb-0" style="color: var(--gt-pine);" id="gt-cal-sisa">-</dd>
                                    </dl>
                                    <div id="gt-cal-detail-teks" class="small text-muted gt-num mb-3" aria-live="polite">Memuat kalender...</div>
                                    <a id="gt-cal-detail-cta" href="{{ $urlPesanKalender }}" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold d-none">Pesan Tanggal Ini</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/kalender-kuota.js') }}"></script>
@endpush
