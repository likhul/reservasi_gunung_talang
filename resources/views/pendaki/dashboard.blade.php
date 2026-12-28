@extends('layouts.app')

@section('title', 'Dashboard Pendaki')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4" data-reveal>
        <div>
            <h1 class="h4 fw-bold mb-0">Halo, {{ $user->nama }}</h1>
        </div>
        <a href="{{ route('pendaki.reservasi.create') }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">+ Buat Reservasi</a>
    </div>

    {{-- Strip Kode Unik Anggota ringkas --}}
    <div class="card mb-4" style="background: linear-gradient(120deg, var(--gt-pine-dark) 0%, var(--gt-pine) 100%); color: #fff;" data-reveal>
        <div class="card-body py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="small gt-text-on-pine">Kode Unik Anggota</div>
                <div class="d-flex align-items-center gap-2">
                    <span class="h4 fw-bold gt-mono mb-0">{{ $user->kode_unik }}</span>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-pill gt-copy-btn"
                        data-copy-text="{{ $user->kode_unik }}"
                        aria-label="Salin Kode Unik Anggota {{ $user->kode_unik }}">Salin</button>
                </div>
            </div>
            <div class="small gt-text-on-pine">
                NIK: <span class="gt-mono text-white">{{ $user->nikSamar() }}</span> &middot;
                {{ $user->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
            </div>
        </div>
    </div>

    {{-- Tindakan yang Diperlukan (Prioritas #1) --}}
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
                        'judul' => 'E-Tiket Siap Digunakan',
                        'ket' => 'Tunjukkan QR di basecamp Jalur ' . $reservasiAktif->jalurNaik->nama_jalur . '.',
                        'url' => $reservasiAktif->kode_pemesanan ? route('pendaki.reservasi.etiket', $reservasiAktif) : route('pendaki.reservasi.show', $reservasiAktif),
                        'btn' => 'Buka E-Tiket',
                        'gaya' => 'btn-primary',
                    ],
                'pendakian_aktif' => [
                    'judul' => 'Pendakian Sedang Berlangsung',
                    'ket' => 'Tunjukkan QR saat check-out atau gunakan tombol SOS jika darurat.',
                    'url' => $reservasiAktif->kode_pemesanan ? route('pendaki.reservasi.etiket', $reservasiAktif) : route('pendaki.reservasi.show', $reservasiAktif),
                    'btn' => 'E-Tiket QR',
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
                    <div class="gt-label-micro mb-1">Tindakan Diperlukan &middot; {{ $reservasiAktif->kode_pemesanan ?? '#' . $reservasiAktif->id }}</div>
                    <div class="fw-bold">{{ $aksiUtama['judul'] }}</div>
                    <div class="small text-muted">{{ $aksiUtama['ket'] }}</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ $aksiUtama['url'] }}" class="btn {{ $aksiUtama['gaya'] }} btn-sm rounded-pill px-3 fw-semibold">{{ $aksiUtama['btn'] }}</a>
                    @if ($reservasiAktif->status === 'pendakian_aktif')
                        <a href="{{ route('pendaki.sos.show', $reservasiAktif) }}" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold">SOS</a>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <div class="row g-4 align-items-start">
        {{-- Kiri (8 kolom): Reservasi Terbaru --}}
        <div class="col-lg-8" data-reveal>
            <section class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Reservasi Terbaru</span>
                    <a href="{{ route('pendaki.reservasi.index') }}" class="small fw-semibold text-decoration-none" style="color: var(--gt-pine);">Lihat Semua &rarr;</a>
                </div>
                @if ($reservasiTerbaru->isEmpty())
                    <div class="card-body">
                        @include('partials.empty-state', [
                            'ikon' => 'reservasi',
                            'judul' => 'Belum ada reservasi',
                            'pesan' => 'Siapkan Kode Unik teman satu rombongan (minimal 2 orang).',
                            'ctaLabel' => 'Buat Reservasi Pendakian',
                            'ctaUrl' => route('pendaki.reservasi.create'),
                        ])
                    </div>
                @else
                    <div class="table-responsive d-none d-md-block">
                        <table class="table gt-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Jalur</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($reservasiTerbaru as $r)
                                    <tr>
                                        <td class="gt-mono fw-semibold">{{ $r->kode_pemesanan ?? '#' . $r->id }}</td>
                                        <td>{{ $r->jalurNaik->nama_jalur }} &rarr; {{ $r->jalurTurun->nama_jalur }}</td>
                                        <td class="gt-num">{{ $r->tanggal_pendakian->format('d-m-Y') }}</td>
                                        <td>@include('partials.status-badge', ['status' => $r->status])</td>
                                        <td class="text-end"><a href="{{ route('pendaki.reservasi.show', $r) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Detail</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-md-none d-flex flex-column gap-2 p-3">
                        @foreach ($reservasiTerbaru as $r)
                            <div class="gt-adaptive-item">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div>
                                        <div class="fw-bold gt-mono">{{ $r->kode_pemesanan ?? '#' . $r->id }}</div>
                                        <div class="small text-muted gt-num">{{ $r->tanggal_pendakian->format('d-m-Y') }} &middot; {{ $r->jalurNaik->nama_jalur }}</div>
                                    </div>
                                    @include('partials.status-badge', ['status' => $r->status])
                                </div>
                                <a href="{{ route('pendaki.reservasi.show', $r) }}" class="btn btn-outline-primary btn-sm rounded-pill w-100 mt-1">Lihat Detail</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card" style="background-color: var(--gt-sage-soft); border-color: var(--gt-border);">
                <div class="card-body py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <div class="fw-bold" style="color: var(--gt-pine);">Siap Mendaki?</div>
                        <div class="small text-muted">Pastikan dokumen, perlengkapan wajib, dan Inventory Log sudah siap sebelum naik.</div>
                    </div>
                    <a href="{{ route('panduan.pemesanan') }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">Lihat Panduan &rarr;</a>
                </div>
            </section>
        </div>

        {{-- Kanan (4 kolom): Status Jalur Hari Ini + Cuaca --}}
        <div class="col-lg-4 d-flex flex-column gap-4" data-reveal>
            <section class="card">
                <div class="card-header bg-white fw-semibold">Status Jalur Hari Ini</div>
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

            @include('partials.widget-cuaca')
        </div>
    </div>
@endsection
