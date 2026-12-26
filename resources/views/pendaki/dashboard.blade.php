@extends('layouts.app')

@section('title', 'Dasbor Pendaki')

@section('content')
    <div class="mb-4">
        <h1 class="h4 fw-bold mb-0">Halo, {{ $user->nama }}</h1>
    </div>

    @if ($reservasiAktif)
        @php
            $aksiUtama = match ($reservasiAktif->status) {
                'menunggu_pembayaran' => [
                    'judul' => 'Unggah Bukti Pembayaran',
                    'ket' => 'Selesaikan sebelum ' . ($reservasiAktif->batas_pembayaran_at?->format('d-m-Y H:i') ?? '-') . ' WIB.',
                    'url' => route('pendaki.pembayaran.show', $reservasiAktif),
                    'btn' => 'Bayar Sekarang',
                    'gaya' => 'btn-primary',
                ],
                'menunggu_verifikasi_dokumen' => $reservasiAktif->batas_unggah_ulang_dokumen
                    ? [
                        'judul' => 'Unggah Ulang Akta Nikah',
                        'ket' => 'Batas unggah ulang sampai ' . $reservasiAktif->batas_unggah_ulang_dokumen->format('d-m-Y H:i') . ' WIB.',
                        'url' => route('pendaki.reservasi.show', $reservasiAktif),
                        'btn' => 'Unggah Ulang',
                        'gaya' => 'btn-primary',
                    ]
                    : [
                        'judul' => 'Menunggu Verifikasi Akta Nikah',
                        'ket' => 'Dokumen sedang diperiksa petugas jalur ' . $reservasiAktif->jalurNaik->nama_jalur . '.',
                        'url' => route('pendaki.reservasi.show', $reservasiAktif),
                        'btn' => 'Lihat Detail',
                        'gaya' => 'btn-outline-primary',
                    ],
                'lunas' => ! $reservasiAktif->inventoryLog
                    ? [
                        'judul' => 'Isi Inventory Log Barang Bawaan',
                        'ket' => 'Wajib diisi sebelum check-in pada ' . $reservasiAktif->tanggal_pendakian->format('d-m-Y') . '.',
                        'url' => route('pendaki.reservasi.show', $reservasiAktif),
                        'btn' => 'Isi Inventory Log',
                        'gaya' => 'btn-primary',
                    ]
                    : [
                        'judul' => 'Siap Check-in di Basecamp',
                        'ket' => 'Tunjukkan kode QR reservasi kepada petugas Jalur ' . $reservasiAktif->jalurNaik->nama_jalur . '.',
                        'url' => route('pendaki.reservasi.show', $reservasiAktif),
                        'btn' => 'Lihat QR Check-in',
                        'gaya' => 'btn-primary',
                    ],
                'pendakian_aktif' => [
                    'judul' => 'Pendakian Sedang Berlangsung',
                    'ket' => 'Tunjukkan QR saat check-out atau gunakan tombol SOS jika darurat.',
                    'url' => route('pendaki.reservasi.show', $reservasiAktif),
                    'btn' => 'Lihat QR Check-out',
                    'gaya' => 'btn-primary',
                ],
                default => [
                    'judul' => 'Pengajuan Pembatalan Diproses',
                    'ket' => 'Menunggu keputusan petugas Jalur ' . $reservasiAktif->jalurNaik->nama_jalur . '.',
                    'url' => route('pendaki.reservasi.show', $reservasiAktif),
                    'btn' => 'Cek Status',
                    'gaya' => 'btn-outline-primary',
                ],
            };
        @endphp
        <section class="card mb-4 border-start border-4" style="border-left-color: var(--gt-pine) !important;" data-reveal>
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3 py-3">
                <div>
                    <div class="gt-label-micro mb-1">Aksi Berikutnya &middot; {{ $reservasiAktif->kode_pemesanan }}</div>
                    <div class="fw-bold">{{ $aksiUtama['judul'] }}</div>
                    <div class="small text-muted">{{ $aksiUtama['ket'] }}</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ $aksiUtama['url'] }}" class="btn {{ $aksiUtama['gaya'] }} btn-sm fw-semibold px-3">{{ $aksiUtama['btn'] }}</a>
                    @if ($reservasiAktif->status === 'pendakian_aktif')
                        <a href="{{ route('pendaki.sos.show', $reservasiAktif) }}" class="btn btn-outline-danger btn-sm fw-semibold">SOS</a>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <div class="row g-4 align-items-start">
        {{-- Kiri (5 kolom): Mountain Pass Identitas Pendaki --}}
        <div class="col-lg-5" data-reveal>
            <section class="gt-pass shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="gt-hero-eyebrow">Kartu Identitas Pendaki</span>
                    <span class="small gt-text-on-pine">Gunung Talang</span>
                </div>

                <div class="mb-3">
                    <div class="small gt-text-on-pine">Kode Unik Anggota</div>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 my-1">
                        <div class="gt-pass-code gt-mono">{{ $user->kode_unik }}</div>
                        <button type="button" class="btn btn-outline-light btn-sm gt-copy-btn"
                            data-copy-text="{{ $user->kode_unik }}"
                            aria-label="Salin Kode Unik Anggota {{ $user->kode_unik }}">Salin</button>
                    </div>
                    <div class="small gt-text-on-pine">Berikan kode ini ke ketua rombongan.</div>
                </div>

                <div class="border-top border-white border-opacity-25 pt-3 mb-4">
                    <dl class="row small mb-0">
                        <dt class="col-5 gt-text-on-pine fw-normal">NIK (disamarkan)</dt>
                        <dd class="col-7 gt-mono mb-1">{{ $user->nikSamar() }}</dd>
                        <dt class="col-5 gt-text-on-pine fw-normal">Jenis kelamin</dt>
                        <dd class="col-7 mb-0">{{ $user->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                    </dl>
                </div>

                <div class="d-grid gap-2">
                    <a href="{{ route('pendaki.reservasi.create') }}" class="btn btn-light fw-semibold" style="color: var(--gt-pine);">Buat Reservasi Pendakian</a>
                    <a href="{{ route('pendaki.reservasi.index') }}" class="btn btn-outline-light btn-sm">Lihat Riwayat Reservasi</a>
                </div>
            </section>
        </div>

        {{-- Kanan (7 kolom): Reservasi Aktif + Weather Telemetry Strip --}}
        <div class="col-lg-7 d-flex flex-column gap-4" data-reveal>
            @php
                $langkah = [
                    'menunggu_verifikasi_dokumen' => 'Akta nikah sedang diperiksa petugas.',
                    'menunggu_pembayaran' => 'Unggah bukti transfer sebelum batas 24 jam.',
                    'lunas' => 'Isi Inventory Log, lalu tunjukkan QR saat check-in.',
                    'menunggu_persetujuan_pembatalan' => 'Menunggu keputusan petugas.',
                    'pendakian_aktif' => 'Tunjukkan QR saat check-out.',
                ];
            @endphp
            <section class="card">
                <div class="card-header bg-white fw-semibold">Reservasi Saya</div>
                @if ($reservasiAktif)
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-bold gt-num">{{ $reservasiAktif->tanggal_pendakian->format('d-m-Y') }}</div>
                                <div class="small text-muted">{{ $reservasiAktif->jalurNaik->nama_jalur }} &rarr; {{ $reservasiAktif->jalurTurun->nama_jalur }} &middot; {{ $reservasiAktif->jumlah_pendaki }} orang</div>
                            </div>
                            @include('partials.status-badge', ['status' => $reservasiAktif->status])
                        </div>
                        <p class="small mb-3">{{ $langkah[$reservasiAktif->status] ?? '' }}</p>
                        <a href="{{ route('pendaki.reservasi.show', $reservasiAktif) }}" class="btn btn-primary btn-sm">Buka Detail Reservasi</a>
                    </div>
                @else
                    <div class="card-body">
                        @include('partials.empty-state', [
                            'ikon' => 'reservasi',
                            'judul' => 'Belum ada reservasi aktif',
                            'pesan' => 'Siapkan Kode Unik teman satu rombongan (minimal 2 orang).',
                            'ctaLabel' => 'Buat Reservasi Pendakian',
                            'ctaUrl' => route('pendaki.reservasi.create'),
                        ])
                    </div>
                @endif
            </section>

            @include('partials.widget-cuaca')

            <section class="card">
                <div class="card-header bg-white fw-semibold">Status &amp; Sisa Kuota Jalur Hari Ini</div>
                <div class="card-body d-flex flex-column gap-2">
                    @foreach ($jalurHariIni as $j)
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border rounded p-2 px-3">
                            <div>
                                <div class="fw-semibold small">Jalur {{ $j->nama_jalur }}</div>
                                @if ($j->pengumumanAktif)
                                    <div class="small text-muted">{{ $j->pengumumanAktif->judul }}</div>
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="small gt-num fw-semibold" style="color: var(--gt-pine);">{{ $j->sisa_kuota_hari_ini }} / {{ $j->kuota_efektif_hari_ini }}</span>
                                <span class="gt-badge {{ $j->status_operasional === 'tutup_sementara' ? 'gt-badge-darurat' : ($j->status_operasional === 'pembatasan' ? 'gt-badge-menunggu' : 'gt-badge-positif') }}">
                                    {{ str_replace('_', ' ', $j->status_operasional) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
