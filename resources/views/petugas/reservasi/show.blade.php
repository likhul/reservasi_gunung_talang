@extends('layouts.petugas')

@section('title', 'Detail Reservasi #' . $reservasi->id)

@section('content')
    @php
        $pembayaranTerakhir = $reservasi->pembayaran->last();
        $log = $reservasi->inventoryLog;
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-2">Detail Reservasi #{{ $reservasi->id }}</h1>
            <div class="d-flex flex-wrap align-items-center gap-2 small">
                <span class="text-muted">Status Reservasi:</span>
                @include('partials.status-badge', ['status' => $reservasi->status])
                <span class="text-muted ms-1">Status Pembayaran:</span>
                @if ($pembayaranTerakhir)
                    @include('partials.status-badge', ['status' => $pembayaranTerakhir->status])
                @else
                    @include('partials.status-badge', ['status' => '', 'label' => 'Belum diterbitkan'])
                @endif
            </div>
        </div>
        <a href="{{ route('petugas.reservasi.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white fw-semibold">Informasi Reservasi</div>
        <div class="card-body">
            <dl class="row mb-0 small">
                <dt class="col-sm-4 text-muted">Ketua Kelompok</dt>
                <dd class="col-sm-8 fw-semibold">{{ $reservasi->pendaki->nama }} (NIK: <span class="gt-mono">{{ $reservasi->pendaki->nikSamar() }}</span>)</dd>
                <dt class="col-sm-4 text-muted">Tanggal Pendakian</dt>
                <dd class="col-sm-8 gt-num">{{ $reservasi->tanggal_pendakian->format('d-m-Y') }}</dd>
                <dt class="col-sm-4 text-muted">Jalur Naik / Turun</dt>
                <dd class="col-sm-8">{{ $reservasi->jalurNaik->nama_jalur }} &rarr; {{ $reservasi->jalurTurun->nama_jalur }}</dd>
                <dt class="col-sm-4 text-muted">Jumlah Pendaki</dt>
                <dd class="col-sm-8 gt-num">{{ $reservasi->jumlah_pendaki }} orang</dd>
                <dt class="col-sm-4 text-muted">Kode Bayar</dt>
                <dd class="col-sm-8"><code class="gt-mono">{{ $reservasi->kode_bayar ?? '-' }}</code></dd>
                <dt class="col-sm-4 text-muted">Kode Pemesanan</dt>
                <dd class="col-sm-8"><code class="gt-mono">{{ $reservasi->kode_pemesanan ?? '-' }}</code></dd>
                @if ($reservasi->alasan_pembatalan)
                    <dt class="col-sm-4 text-muted">Alasan Pembatalan</dt>
                    <dd class="col-sm-8">{{ str_replace('_', ' ', $reservasi->alasan_pembatalan) }}</dd>
                @endif
                @if ($reservasi->file_akta_nikah)
                    <dt class="col-sm-4 text-muted">Berkas Akta Nikah</dt>
                    <dd class="col-sm-8">
                        <a href="{{ route('berkas.akta-nikah', $reservasi) }}" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Akta Nikah</a>
                    </dd>
                @endif
            </dl>
            <div class="mt-3 d-flex flex-wrap gap-2">
                @if (auth()->user()->jalur_id === $reservasi->jalur_naik_id && in_array($reservasi->status, ['lunas', 'pendakian_aktif'], true))
                    <a href="{{ route('petugas.inventory.checkin', $reservasi) }}" class="btn btn-primary btn-sm">Halaman Check-in &amp; Inventory</a>
                @endif
                @if (in_array($reservasi->status, ['pendakian_aktif', 'selesai'], true))
                    <a href="{{ route('petugas.inventory.checkout', $reservasi) }}" class="btn btn-outline-primary btn-sm">Halaman Check-out &amp; Evaluasi</a>
                @endif
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white fw-semibold">Anggota Rombongan</div>
        <div class="table-responsive">
            <table class="table gt-table align-middle mb-0">
                <thead><tr><th>Nama</th><th>Kode Unik</th><th>Identitas</th><th>Kontak Darurat</th><th>Kehadiran</th></tr></thead>
                <tbody>
                    @foreach ($reservasi->anggota as $a)
                        @php $u = $a->user; @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $a->nama }}</div>
                                <div class="small text-muted">{{ $a->is_ketua_kelompok ? 'Ketua' : 'Anggota' }} &middot; {{ $a->jenis_kelamin === 'L' ? 'L' : 'P' }}</div>
                            </td>
                            <td><code class="gt-mono">{{ $a->kode_unik }}</code></td>
                            <td class="small">
                                @if ($u)
                                    <div class="gt-mono">{{ $u->kewarganegaraan ?? 'WNI' }} &middot; {{ $u->jenis_identitas ?? 'KTP' }}</div>
                                    <div class="gt-mono text-muted">{{ $u->nik }}</div>
                                    @if ($u->file_identitas)
                                        <a href="{{ route('berkas.identitas-anggota', [$reservasi, $a]) }}" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill mt-1">Lihat Identitas</a>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="small gt-num">{{ $u?->no_hp_darurat ?? '-' }}</td>
                            <td>@include('partials.status-badge', ['status' => $a->status_kehadiran])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($reservasi->pembayaran->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">Riwayat Pembayaran</div>
            <div class="card-body">
                <ol class="gt-timeline mb-0">
                    @foreach ($reservasi->pembayaran as $i => $p)
                        @php
                            $itemClass = $p->status === 'terverifikasi' ? 'gt-timeline-item-positif' : ($p->status === 'ditolak' ? 'gt-timeline-item-darurat' : '');
                        @endphp
                        <li class="gt-timeline-item {{ $itemClass }}">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="fw-semibold small">Percobaan #{{ $i + 1 }}</span>
                                    <span class="small text-muted gt-num ms-1">{{ $p->nominal !== null ? 'Rp ' . number_format((float) $p->nominal, 0, ',', '.') : '-' }}</span>
                                </div>
                                @include('partials.status-badge', ['status' => $p->status])
                            </div>
                            <div class="small text-muted gt-num mt-1">
                                Diunggah: {{ $p->diunggah_at ? $p->diunggah_at->format('d-m-Y H:i') . ' WIB' : '-' }}
                            </div>
                            @if ($p->catatan_penolakan)
                                <div class="small text-danger mt-1">Catatan: {{ $p->catatan_penolakan }}</div>
                            @endif
                            @if ($p->bukti_transfer)
                                <div class="mt-2">
                                    <a href="{{ route('berkas.bukti-transfer', [$reservasi, $p]) }}" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Bukti</a>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    @endif

    @if ($reservasi->dokumen->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">Riwayat Verifikasi Akta Nikah</div>
            <div class="card-body">
                <ol class="gt-timeline mb-0">
                    @foreach ($reservasi->dokumen as $d)
                        @php
                            $dokClass = $d->status === 'disetujui' ? 'gt-timeline-item-positif' : ($d->status === 'ditolak' ? 'gt-timeline-item-darurat' : '');
                        @endphp
                        <li class="gt-timeline-item {{ $dokClass }}">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="fw-semibold small">Percobaan ke-{{ $d->percobaan_ke }}</span>
                                @include('partials.status-badge', ['status' => $d->status])
                            </div>
                            <div class="small text-muted gt-num mt-1">
                                Masuk antrean: {{ $d->masuk_antrean_at->format('d-m-Y H:i') }} WIB
                            </div>
                            @if ($d->catatan_penolakan)
                                <div class="small text-danger mt-1">Catatan: {{ $d->catatan_penolakan }}</div>
                            @endif
                            <div class="mt-2">
                                <a href="{{ route('berkas.akta-nikah', [$reservasi, $d]) }}" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Berkas</a>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    @endif

    @if ($log)
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Ringkasan Inventory Log</span>
                @include('partials.status-badge', ['status' => $log->status])
            </div>
            <div class="card-body">
                @if ($log->item->isEmpty())
                    <p class="small text-muted mb-0">Tidak ada item barang tercatat.</p>
                @else
                    <div class="table-responsive">
                        <table class="table gt-table align-middle mb-0">
                            <thead><tr><th>Nama Barang</th><th>Satuan</th><th>Naik</th><th>Turun</th><th>Selisih</th></tr></thead>
                            <tbody>
                                @foreach ($log->item as $item)
                                    <tr>
                                        <td>{{ $item->nama_barang }}</td>
                                        <td>{{ $item->satuan }}</td>
                                        <td class="gt-num">{{ $item->jumlah }}</td>
                                        <td class="gt-num">{{ $item->jumlah_turun ?? '-' }}</td>
                                        <td class="gt-num fw-semibold">{{ $item->jumlah_turun !== null ? ($item->jumlah_turun - $item->jumlah) : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if ($log->catatan_pelanggaran)
                    <div class="alert alert-warning small mt-3 mb-0">Catatan pelanggaran/sanksi: {{ $log->catatan_pelanggaran }}</div>
                @endif
            </div>
        </div>
    @endif
@endsection
