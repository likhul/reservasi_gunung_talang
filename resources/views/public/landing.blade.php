@extends('layouts.app')

@section('title', 'Beranda | Reservasi Pendakian Gunung Talang')

@section('fullbleed')
    {{-- 1. Full-Bleed Editorial Hero --}}
    <section class="gt-hero-full py-5">
        <img src="{{ asset('images/hero-gunung-talang.jpg') }}"
            width="1024" height="682" fetchpriority="high" decoding="async"
            alt="Pemandangan Gunung Talang, Danau Kembar, dan area perkemahan pendaki saat matahari terbit"
            class="gt-hero-bg">
        <div class="gt-hero-scrim" aria-hidden="true"></div>
        <div class="container gt-hero-content py-2 py-lg-4">
            @include('partials.alerts')
            <div class="col-lg-8 mx-auto text-center">
                <div class="gt-hero-eyebrow mb-2">Selamat Datang di Website</div>
                <h1 class="gt-hero-title mb-3">Pendakian Gunung Talang</h1>
                <p class="lead fs-6 gt-hero-lead mx-auto mb-4">
                    Reservasi resmi Jalur Aia Batumbuk dan Bukik Bulek.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    @guest
                    @else
                        @if (auth()->user()->isPetugas())
                            <a href="{{ route('petugas.dashboard') }}" class="btn btn-light fw-semibold px-4" style="color: var(--gt-pine);">Buka Panel Petugas</a>
                        @endif
                    @endguest
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Band Stone: Jalur Resmi (Horizontal Scroll) + Kondisi Pendakian --}}
    <section id="kuota-jalur" class="gt-band-stone py-4 py-lg-5">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                <h2 class="h4 fw-bold mb-0">Jalur Pendakian</h2>
                <span class="small text-muted gt-num">Hari ini {{ today()->format('d-m-Y') }}</span>
            </div>

            @php
                $pengumumanAktif = $jalur->filter(fn ($j) => $j->pengumumanAktif !== null || $j->status_operasional !== 'buka');
            @endphp
            @if ($pengumumanAktif->isNotEmpty())
                <div class="d-flex flex-column gap-2 mb-3">
                    @foreach ($pengumumanAktif as $jp)
                        <div class="alert {{ $jp->status_operasional === 'tutup_sementara' ? 'alert-danger' : 'alert-warning' }} small mb-0">
                            <strong>Jalur {{ $jp->nama_jalur }} ({{ str_replace('_', ' ', $jp->status_operasional) }}):</strong>
                            @if ($jp->pengumumanAktif)
                                <strong>{{ $jp->pengumumanAktif->judul }}</strong> &mdash; {{ $jp->pengumumanAktif->isi }}
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="gt-jalur-scroll mb-4">
                @foreach ($jalur as $j)
                    @php
                        $efektif = (int) ($j->kuota_efektif_hari_ini ?? $j->kuota_maksimal_per_hari);
                        $sisa = (int) $j->sisa_kuota_hari_ini;
                        $terpakai = max(0, $efektif - $sisa);
                        $persenTerpakai = $efektif > 0 ? min(100, (int) round(($terpakai / $efektif) * 100)) : 0;
                        $fotoJalur = str_contains(strtolower($j->nama_jalur), 'bukik')
                            ? 'images/jalur-bukik-bulek.jpg'
                            : 'images/jalur-aia-batumbuk.jpg';
                        if (! file_exists(public_path($fotoJalur))) {
                            $fotoJalur = 'images/hero-gunung-talang.jpg';
                        }
                    @endphp
                    <article class="gt-jalur-panel position-relative" data-reveal>
                        <img src="{{ asset($fotoJalur) }}"
                             alt="Suasana jalur pendakian {{ $j->nama_jalur }} Gunung Talang"
                             class="gt-jalur-thumb mb-3"
                             width="640"
                             height="360"
                             loading="lazy">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span style="color: var(--gt-pine);">@include('partials.icon', ['name' => 'rute', 'size' => 20])</span>
                                <h3 class="h5 fw-bold mb-0">
                                    <a href="{{ route('jalur.show', $j) }}" class="stretched-link text-decoration-none text-reset">
                                        Jalur {{ $j->nama_jalur }}
                                    </a>
                                </h3>
                            </div>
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

                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <span class="display-6 fw-bold gt-num" data-count-to="{{ $sisa }}" style="color: var(--gt-pine);">{{ $sisa }}</span>
                            <span class="small text-muted">sisa kuota dari <strong class="gt-num">{{ $efektif }}</strong> pendaki</span>
                        </div>

                        <div class="progress mb-3" style="height: 6px;" role="progressbar" aria-label="Kuota terpakai Jalur {{ $j->nama_jalur }}" aria-valuenow="{{ $persenTerpakai }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ $persenTerpakai }}%; background-color: var(--gt-pine);"></div>
                        </div>

                        <div class="small text-muted border-top pt-2">
                            {!! nl2br(e($j->deskripsi)) !!}
                        </div>

                        <div class="mt-auto pt-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold" style="color: var(--gt-pine);">Detail jalur &rarr;</span>
                            @guest
                                <a href="{{ route('register') }}" class="btn btn-outline-primary btn-sm position-relative z-2">Daftar</a>
                            @elseif (! auth()->user()->isPetugas())
                                <a href="{{ route('pendaki.reservasi.create', ['jalur_naik_id' => $j->id]) }}" class="btn btn-outline-primary btn-sm position-relative z-2">Ajukan</a>
                            @endguest
                        </div>
                    </article>
                @endforeach
            </div>

            <section class="card w-100" data-reveal>
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Kondisi Pendakian Gunung Talang</h3>
                            <p class="small text-muted mb-0">Informasi Realtime Data Pengunjung Gunung Talang</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-6 col-lg-3">
                            <div class="h3 fw-bold gt-num mb-0" data-count-to="{{ $kondisiPendakian['total_pendaki'] ?? 0 }}" style="color: var(--gt-pine);">{{ $kondisiPendakian['total_pendaki'] ?? 0 }}</div>
                            <div class="small text-muted">Total Pendaki</div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="h3 fw-bold gt-num mb-0" data-count-to="{{ $kondisiPendakian['sedang_mendaki'] ?? 0 }}" style="color: var(--gt-pine);">{{ $kondisiPendakian['sedang_mendaki'] ?? 0 }}</div>
                            <div class="small text-muted">Sedang Mendaki</div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="h3 fw-bold gt-num mb-0" data-count-to="{{ $kondisiPendakian['terjadwal_hari_ini'] ?? 0 }}" style="color: var(--gt-pine);">{{ $kondisiPendakian['terjadwal_hari_ini'] ?? 0 }}</div>
                            <div class="small text-muted">Terjadwal Hari Ini</div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="h3 fw-bold gt-num mb-0" data-count-to="{{ $kondisiPendakian['selesai_mendaki'] ?? 0 }}" style="color: var(--gt-pine);">{{ $kondisiPendakian['selesai_mendaki'] ?? 0 }}</div>
                            <div class="small text-muted">Selesai Mendaki</div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </section>

    {{-- 3. Band Putih: Cuaca Kawasan Puncak --}}
    <section class="gt-band-white py-4 py-lg-5">
        <div class="container">
            @include('partials.widget-cuaca', ['tanpaKartu' => true])
        </div>
    </section>

    {{-- 4. Band Stone: Kalender Kuota (Paling Bawah Sesudah Cuaca) --}}
    @if ($jalur->isNotEmpty())
        @php
            $isPendakiLogin = auth()->check() && ! auth()->user()->isPetugas();
            $urlPesanKalender = $isPendakiLogin
                ? route('pendaki.reservasi.create')
                : (auth()->guest() ? route('register') : '');
        @endphp
        <section class="gt-band-stone py-4 py-lg-5">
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
                        <div class="gt-cal-weekdays" aria-hidden="true">
                            <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                        </div>
                        <div id="gt-cal-grid" class="gt-cal-grid"></div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                            <div id="gt-cal-detail-teks" class="small fw-semibold gt-num" aria-live="polite">Memuat kalender...</div>
                        </div>

                        <div class="d-flex flex-wrap gap-3 mt-2 small text-muted">
                            <span><span class="gt-cal-dot is-open"></span> Tersedia</span>
                            <span><span class="gt-cal-dot is-low"></span> Menipis (&le;20)</span>
                            <span><span class="gt-cal-dot is-full"></span> Penuh</span>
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
