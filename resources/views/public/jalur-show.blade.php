@extends('layouts.app')

@section('title', 'Jalur ' . $jalur->nama_jalur . ' | Gunung Talang')

@section('content')
    @php
        $efektif = (int) $jalur->kuota_efektif_hari_ini;
        $terpakai = (int) $jalur->kuota_terpakai_hari_ini;
        $sisa = (int) $jalur->sisa_kuota_hari_ini;
        $persenTerpakai = $efektif > 0 ? min(100, (int) round(($terpakai / $efektif) * 100)) : 0;
        $isPendakiLogin = auth()->check() && ! auth()->user()->isPetugas();
        $urlPesan = $isPendakiLogin
            ? route('pendaki.reservasi.create', ['jalur_naik_id' => $jalur->id])
            : (auth()->guest() ? route('register') : '');
        $urlKalenderPesan = $isPendakiLogin
            ? route('pendaki.reservasi.create')
            : (auth()->guest() ? route('register') : '');
    @endphp

    <nav aria-label="Breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('beranda') }}" class="text-decoration-none" style="color: var(--gt-pine);">Beranda</a></li>
            <li class="breadcrumb-item active text-muted" aria-current="page">Jalur {{ $jalur->nama_jalur }}</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0">Jalur {{ $jalur->nama_jalur }}</h1>
                @if ($sisa === 0)
                    @include('partials.status-badge', ['status' => 'dibatalkan', 'label' => 'Kuota Penuh'])
                @else
                    @include('partials.status-badge', ['status' => 'lunas', 'label' => 'Tersedia'])
                @endif
            </div>
            <p class="small text-muted mb-0">Jalur pendakian resmi Gunung Talang (2.597 mdpl).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($urlPesan)
                <a href="{{ $urlPesan }}" class="btn btn-primary btn-sm fw-semibold px-3">
                    {{ $isPendakiLogin ? 'Ajukan via ' . $jalur->nama_jalur : 'Daftar untuk Mendaki' }}
                </a>
            @endif
            <a href="{{ route('beranda') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri (7 kolom): Deskripsi, Ketentuan Pos, dan Kalender Kuota Jalur Ini --}}
        <div class="col-lg-7 d-flex flex-column gap-4" data-reveal>
            @php
                $fotoJalur = str_contains(strtolower($jalur->nama_jalur), 'bukik')
                    ? 'images/jalur-bukik-bulek.jpg'
                    : 'images/jalur-aia-batumbuk.jpg';
                if (! file_exists(public_path($fotoJalur))) {
                    $fotoJalur = 'images/hero-gunung-talang.jpg';
                }
            @endphp
            <section class="card">
                <div class="card-header bg-white fw-semibold">Informasi Jalur, Tarif &amp; Rekening</div>
                <div class="card-body">
                    <img src="{{ asset($fotoJalur) }}"
                         alt="Suasana jalur pendakian {{ $jalur->nama_jalur }} Gunung Talang"
                         class="gt-jalur-thumb mb-3"
                         width="640"
                         height="360"
                         loading="lazy">
                    <div class="text-body gt-prose mb-3">
                        {!! nl2br(e($jalur->deskripsi)) !!}
                    </div>
                    @if ($jalur->lokasi_basecamp || $jalur->estimasi_jam || $jalur->jumlah_pos || $jalur->tingkat_kesulitan || $jalur->tarif_masuk !== null)
                        <dl class="row small mb-0 border-top pt-3 gt-num">
                            @if ($jalur->lokasi_basecamp)
                                <dt class="col-5 text-muted fw-normal">Basecamp</dt>
                                <dd class="col-7 fw-semibold mb-1">{{ $jalur->lokasi_basecamp }}</dd>
                            @endif
                            @if ($jalur->estimasi_jam)
                                <dt class="col-5 text-muted fw-normal">Estimasi waktu</dt>
                                <dd class="col-7 fw-semibold mb-1">{{ $jalur->estimasi_jam }}</dd>
                            @endif
                            @if ($jalur->jumlah_pos)
                                <dt class="col-5 text-muted fw-normal">Jumlah pos</dt>
                                <dd class="col-7 fw-semibold mb-1">{{ $jalur->jumlah_pos }} pos</dd>
                            @endif
                            @if ($jalur->tingkat_kesulitan)
                                <dt class="col-5 text-muted fw-normal">Tingkat kesulitan</dt>
                                <dd class="col-7 fw-semibold mb-1">{{ $jalur->tingkat_kesulitan }}</dd>
                            @endif
                            @if ($jalur->tarif_masuk !== null)
                                <dt class="col-5 text-muted fw-normal">Tarif masuk</dt>
                                <dd class="col-7 fw-semibold mb-0">Rp {{ number_format($jalur->tarif_masuk, 0, ',', '.') }} / pendaki</dd>
                            @endif
                        </dl>
                    @endif
                    @if ($jalur->pengumumanAktif)
                        <div class="alert {{ $jalur->status_operasional === 'tutup_sementara' ? 'alert-danger' : 'alert-warning' }} small mt-3 mb-0">
                            <strong>{{ $jalur->pengumumanAktif->judul }}</strong><br>
                            {{ $jalur->pengumumanAktif->isi }}
                        </div>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="card-header bg-white fw-semibold">Ketentuan Pos Jalur {{ $jalur->nama_jalur }}</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3 d-flex flex-column gap-1 text-muted gt-prose">
                        <li><strong class="text-body">Minimal 2 orang</strong> per rombongan.</li>
                        <li><strong class="text-body">Akta nikah wajib</strong> untuk 2 orang beda jenis kelamin.</li>
                        <li><strong class="text-body">Check-in &amp; Inventory Log</strong> di pos jalur naik; bayar maks. 24 jam.</li>
                        <li><strong class="text-body">Check-out</strong> di pos mana pun (lintas basecamp).</li>
                    </ul>
                </div>
            </section>

            <section class="card" id="gt-kalender-kuota"
                data-api-url="{{ route('kalender.kuota') }}"
                data-default-jalur="{{ $jalur->id }}"
                data-bulan-awal="{{ today()->format('Y-m') }}"
                data-is-pendaki="{{ $isPendakiLogin ? '1' : '0' }}"
                data-pesan-url="{{ $urlKalenderPesan }}">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <span class="fw-semibold">Kalender Kuota {{ $jalur->nama_jalur }}</span>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="gt-cal-prev" class="btn btn-outline-secondary btn-sm" aria-label="Bulan sebelumnya">&lsaquo;</button>
                        <span id="gt-cal-bulan" class="fw-semibold small gt-num" style="min-width: 112px; text-align: center;">{{ today()->format('m-Y') }}</span>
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
                        <a id="gt-cal-detail-cta" href="{{ $urlKalenderPesan }}" class="btn btn-primary btn-sm d-none">Pesan Tanggal Ini</a>
                    </div>

                    <div class="d-flex flex-wrap gap-3 mt-2 small text-muted">
                        <span><span class="gt-cal-dot is-open"></span> Tersedia</span>
                        <span><span class="gt-cal-dot is-low"></span> Menipis (&le;20)</span>
                        <span><span class="gt-cal-dot is-full"></span> Penuh</span>
                    </div>
                </div>
            </section>
        </div>

        {{-- Kolom Kanan (5 kolom): Ringkasan Kuota Hari Ini, Jalur Lain, dan Cuaca --}}
        <div class="col-lg-5 d-flex flex-column gap-4" data-reveal>
            <section class="card">
                <div class="card-header bg-white fw-semibold">Kuota Hari Ini ({{ today()->format('d-m-Y') }})</div>
                <div class="card-body">
                    <div class="d-flex align-items-baseline gap-2 mb-2">
                        <span class="display-5 fw-bold gt-num" data-count-to="{{ $sisa }}" style="color: var(--gt-pine);">{{ $sisa }}</span>
                        <span class="small text-muted">sisa dari <strong class="gt-num">{{ $efektif }}</strong> pendaki</span>
                    </div>

                    <div class="progress mb-3" style="height: 6px;" role="progressbar" aria-label="Kuota terpakai" aria-valuenow="{{ $persenTerpakai }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ $persenTerpakai }}%; background-color: var(--gt-pine);"></div>
                    </div>

                    <dl class="row small mb-3 gt-num">
                        <dt class="col-7 text-muted fw-normal">Terdaftar hari ini</dt>
                        <dd class="col-5 text-end fw-semibold mb-1">{{ $terpakai }} pendaki</dd>
                        <dt class="col-7 text-muted fw-normal">Kuota default harian</dt>
                        <dd class="col-5 text-end fw-semibold mb-0">{{ $jalur->kuota_maksimal_per_hari }} pendaki</dd>
                    </dl>

                    @if ($urlPesan)
                        <a href="{{ $urlPesan }}" class="btn btn-primary w-100 fw-semibold">
                            {{ $isPendakiLogin ? 'Buat Reservasi Jalur ' . $jalur->nama_jalur : 'Daftar Akun Pendaki' }}
                        </a>
                    @endif
                </div>
            </section>

            @include('partials.widget-cuaca')

            @if ($jalurLain->isNotEmpty())
                <section class="card">
                    <div class="card-header bg-white fw-semibold">Jalur Pendakian Lainnya</div>
                    <div class="card-body d-flex flex-column gap-2">
                        @foreach ($jalurLain as $jl)
                            <a href="{{ route('jalur.show', $jl) }}" class="btn btn-outline-secondary btn-sm d-flex justify-content-between align-items-center">
                                <span>Jalur {{ $jl->nama_jalur }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/kalender-kuota.js') }}"></script>
@endpush
