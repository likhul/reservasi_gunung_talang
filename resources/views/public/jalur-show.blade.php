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

    @php
        $fotoJalur = str_contains(strtolower($jalur->nama_jalur), 'bukik')
            ? 'images/jalur-bukik-bulek.jpg'
            : 'images/jalur-aia-batumbuk.jpg';
        if (! file_exists(public_path($fotoJalur))) {
            $fotoJalur = 'images/hero-gunung-talang.jpg';
        }
    @endphp

    <div class="gt-jalur-banner mb-4" data-reveal>
        <img src="{{ asset($fotoJalur) }}" alt="Panorama jalur pendakian {{ $jalur->nama_jalur }} Gunung Talang">
        <div class="gt-jalur-banner-scrim" aria-hidden="true"></div>
        <div class="position-relative z-2 p-4 w-100 d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h1 class="h3 fw-bold mb-0 text-white">Jalur {{ $jalur->nama_jalur }}</h1>
                    @if ($jalur->status_operasional === 'tutup_sementara')
                        @include('partials.status-badge', ['status' => 'dibatalkan', 'label' => 'Tutup Sementara'])
                    @elseif ($jalur->status_operasional === 'pembatasan')
                        @include('partials.status-badge', ['status' => 'menunggu_pembayaran', 'label' => 'Pembatasan'])
                    @elseif ($sisa === 0)
                        @include('partials.status-badge', ['status' => 'dibatalkan', 'label' => 'Kuota Penuh'])
                    @else
                        @include('partials.status-badge', ['status' => 'lunas', 'label' => 'Tersedia'])
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-3 small gt-text-on-pine gt-num">
                    <span>2.597 mdpl</span>
                    @if ($jalur->estimasi_jam)<span>&middot; {{ $jalur->estimasi_jam }}</span>@endif
                    @if ($jalur->tingkat_kesulitan)<span>&middot; {{ $jalur->tingkat_kesulitan }}</span>@endif
                    @if ($jalur->jumlah_pos)<span>&middot; {{ str_contains(strtolower($jalur->nama_jalur), 'aia') ? $jalur->jumlah_pos . ' titik rambu' : $jalur->jumlah_pos . ' pos' }}</span>@endif
                </div>
            </div>
        </div>
    </div>

    @guest
        <div class="alert gt-callout-info border small d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4" data-reveal>
            <div>
                Silakan <strong>masuk</strong> ke akun Anda untuk melanjutkan reservasi di <strong>Jalur {{ $jalur->nama_jalur }}</strong>. Jika belum memiliki akun, silakan klik <strong>Daftar Akun</strong>.
            </div>
            <div class="d-flex gap-2 w-100 w-sm-auto justify-content-end">
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">Daftar Akun</a>
            </div>
        </div>
    @endguest

    @php
        $isBukik = str_contains(strtolower($jalur->nama_jalur), 'bukik');
        $biayaJalur = $isBukik
            ? [
                ['label' => 'Tiket Masuk (WNI)', 'harga' => 'Rp 15.000 / orang'],
                ['label' => 'Tiket Masuk (WNA)', 'harga' => 'Rp 50.000 / orang'],
                ['label' => 'Parkir Motor', 'harga' => 'Rp 10.000'],
                ['label' => 'Parkir Mobil', 'harga' => 'Rp 30.000'],
                ['label' => 'Ojek Pos 1 – Pos 2', 'harga' => 'Rp 30.000'],
                ['label' => 'Guide Lokal (opsional)', 'harga' => 'Rp 200.000 / hari'],
                ['label' => 'Guide WNA (wajib)', 'harga' => 'Rp 400.000'],
            ]
            : [
                ['label' => 'Tiket Masuk (WNI)', 'harga' => 'Rp 20.000 / orang'],
                ['label' => 'Tiket Masuk (WNA)', 'harga' => 'Rp 50.000 / orang'],
                ['label' => 'Parkir Motor', 'harga' => 'Rp 15.000'],
                ['label' => 'Parkir Mobil', 'harga' => 'Rp 25.000'],
                ['label' => 'Ojek Pos 2 – Rambu Anam', 'harga' => 'Rp 25.000'],
                ['label' => 'Guide Lokal (opsional)', 'harga' => 'Rp 250.000 / hari'],
                ['label' => 'Guide WNA (opsional)', 'harga' => 'Rp 500.000 / hari'],
                ['label' => 'Porter Lokal (opsional)', 'harga' => 'Rp 400.000 / hari'],
            ];
    @endphp

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri (7 kolom): Tabel Tarif, Informasi, Peraturan, dan Kalender Kuota --}}
        <div class="col-lg-7 d-flex flex-column gap-4" data-reveal>
            <section class="card">
                <div class="card-header bg-white fw-semibold">Harga Tiket &amp; Biaya Resmi {{ $jalur->nama_jalur }}</div>
                <div class="table-responsive">
                    <table class="table gt-table align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th>Jenis Biaya</th>
                                <th class="text-end">Tarif</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($biayaJalur as $item)
                                <tr>
                                    <td>{{ $item['label'] }}</td>
                                    <td class="text-end fw-semibold gt-num">{{ $item['harga'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <div class="card-header bg-white fw-semibold">Informasi Jalur</div>
                <div class="card-body">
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
                                <dt class="col-5 text-muted fw-normal">{{ str_contains(strtolower($jalur->nama_jalur), 'aia') ? 'Penanda jalur' : 'Jumlah pos' }}</dt>
                                <dd class="col-7 fw-semibold mb-1">{{ str_contains(strtolower($jalur->nama_jalur), 'aia') ? $jalur->jumlah_pos . ' titik rambu (R1–R54)' : $jalur->jumlah_pos . ' pos' }}</dd>
                            @endif
                            @if ($jalur->tingkat_kesulitan)
                                <dt class="col-5 text-muted fw-normal">Tingkat kesulitan</dt>
                                <dd class="col-7 fw-semibold mb-1">{{ $jalur->tingkat_kesulitan }}</dd>
                            @endif
                            @if ($jalur->tarif_masuk !== null)
                                <dt class="col-5 text-muted fw-normal">Tarif masuk WNI</dt>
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
                <div class="card-header bg-white fw-semibold">Peraturan &amp; Tata Tertib Pendakian</div>
                <div class="card-body p-0">
                    <div class="accordion accordion-flush" id="peraturanJalurAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#aturanUmum" aria-expanded="false" aria-controls="aturanUmum">
                                    Lihat seluruh peraturan, larangan &amp; sanksi pos
                                </button>
                            </h2>
                            <div id="aturanUmum" class="accordion-collapse collapse" data-bs-parent="#peraturanJalurAccordion">
                                <div class="accordion-body small text-muted">
                                    <ol class="mb-0 ps-3 d-flex flex-column gap-1 gt-prose">
                                        <li>Setiap pendaki wajib melapor sebelum naik dan sesudah turun pendakian.</li>
                                        <li>Minimal 2 orang per rombongan; pendaki tanpa registrasi awal dikenakan denda 2&times; lipat.</li>
                                        <li>
                                            Wajib melakukan registrasi barang/sampah (<em>Inventory Log</em>) dan membawa turun seluruh sampah
                                            (denda <strong class="text-body">{{ $isBukik ? 'Rp 50.000' : 'Rp 200.000' }}</strong> jika tidak membawa turun sampah).
                                        </li>
                                        <li>Dilarang memetik bunga atau mengambil tanaman warga (sanksi denda Rp 100.000 / mengembalikan ke tempat semula).</li>
                                        <li>
                                            @if ($isBukik)
                                                Dilarang mendirikan tenda di sepanjang jalur pendakian.
                                            @else
                                                Dilarang mendirikan tenda di sepanjang jalur pendakian; tenda hanya diperbolehkan 500 meter dari kawah dan dilarang mendekati area terlarang (kawah barat &amp; kawah timur).
                                            @endif
                                        </li>
                                        <li>Pendaki laki-laki dan perempuan dilarang satu tenda kecuali pasangan suami istri sah (wajib akta nikah), atau membawa guide posko.</li>
                                        @if ($isBukik)
                                            <li>Pendaki mancanegara (WNA) <strong class="text-body">diwajibkan</strong> membawa guide dari posko (Rp 400.000).</li>
                                        @endif
                                        <li>Wanita yang sedang datang bulan/berhalangan tidak diperkenankan melakukan pendakian.</li>
                                        <li>Berpakaian sopan dan menjaga etika selama berada di kawasan gunung (tidak takabur, berkata kotor, atau bersorak-sorak).</li>
                                        <li>Dilarang buang air besar (BAB) di sumber air.</li>
                                        <li>Apabila terjadi kecelakaan atau kondisi darurat, segera laporkan ke petugas posko atau gunakan fitur SOS.</li>
                                    </ol>
                                    @if ($isBukik)
                                        <div class="border-top mt-3 pt-2 gt-num">
                                            <strong class="text-body">Kontak Posko Bukik Bulek:</strong>
                                            0852-6393-8069 &middot; 0823-1025-4395 &middot; 0812-6795-8588 (Matrizal) &middot; 0852-8946-2605 (Dika)
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- Kolom Kanan (5 kolom): Jalur Pendakian Lainnya --}}
        <div class="col-lg-5 d-flex flex-column gap-4" data-reveal>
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
