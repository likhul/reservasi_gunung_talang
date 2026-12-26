@extends('layouts.app')

@section('title', 'Detail Reservasi #' . $reservasi->id)

@section('content')
    @php
        $anggotaSaya = $reservasi->anggota->firstWhere('user_id', auth()->id());
        $pembayaranTerakhir = $reservasi->pembayaran->last();
        $log = $reservasi->inventoryLog;
        $bolehUnggahUlangAkta = $isKetua
            && $reservasi->status === 'menunggu_verifikasi_dokumen'
            && $reservasi->jumlah_penolakan_dokumen === 1
            && $reservasi->batas_unggah_ulang_dokumen
            && now()->lte($reservasi->batas_unggah_ulang_dokumen)
            && ! $reservasi->dokumen->contains('status', 'menunggu_verifikasi');
        $bolehIsiInventory = $isKetua
            && in_array($reservasi->status, ['lunas', 'pendakian_aktif'], true)
            && (! $log || $log->status === 'diisi');
        $bolehSos = $reservasi->status === 'pendakian_aktif' && $anggotaSaya?->status_kehadiran === 'hadir';
        $bolehBatal = $isKetua && in_array($reservasi->status, ['menunggu_verifikasi_dokumen', 'menunggu_pembayaran', 'lunas'], true);
    @endphp

    {{-- Header dengan 2 status terpisah (PRD F14) + badge peran --}}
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
                <span class="gt-badge {{ $isKetua ? 'gt-badge-positif' : 'gt-badge-netral' }} ms-1">
                    {{ $isKetua ? 'Ketua Kelompok' : 'Anggota Rombongan' }}
                </span>
            </div>
        </div>
        <a href="{{ route('pendaki.reservasi.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    {{-- Horizontal Progress Stepper (Keputusan #3) --}}
    @include('partials.reservasi-stepper', ['reservasi' => $reservasi])

    {{-- Lompat cepat di HP agar tidak perlu scroll panjang --}}
    <div class="d-flex d-md-none gap-2 mb-3 no-print overflow-auto pb-1">
        <a href="#ringkasan-reservasi" class="btn btn-outline-secondary btn-sm flex-shrink-0">Ringkasan</a>
        <a href="#daftar-anggota-card" class="btn btn-outline-secondary btn-sm flex-shrink-0">Anggota ({{ $reservasi->anggota->count() }})</a>
        <a href="#accordion-detail-reservasi" class="btn btn-outline-secondary btn-sm flex-shrink-0">Inventory &amp; Riwayat</a>
    </div>

    {{-- Kartu Aksi Prioritas sesuai status & peran saat ini --}}
    @if ($bolehSos)
        <div class="card gt-callout-danger mb-4 shadow-sm">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-start gap-2">
                    <span class="text-danger mt-1">@include('partials.icon', ['name' => 'sos', 'size' => 20])</span>
                    <div>
                        <div class="fw-bold text-danger">Pendakian Aktif: Fitur Darurat (SOS) Tersedia</div>
                        <div class="small text-muted">Gunakan hanya untuk keadaan darurat selama pendakian. Kedua basecamp menerima laporan secara langsung.</div>
                    </div>
                </div>
                <a href="{{ route('pendaki.sos.show', $reservasi) }}" class="btn btn-danger fw-semibold gt-sos-btn d-inline-flex align-items-center px-3">Pelaporan Darurat (SOS)</a>
            </div>
        </div>
    @elseif ($bolehUnggahUlangAkta)
        <div class="card gt-callout-warning mb-4">
            <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: var(--gt-warning-soft); color: var(--gt-warning);">
                <span>Aksi Diperlukan: Unggah Ulang Akta Nikah (Percobaan ke-2)</span>
                <span class="gt-badge gt-badge-menunggu" data-countdown="{{ $reservasi->batas_unggah_ulang_dokumen->toIso8601String() }}"></span>
            </div>
            <div class="card-body bg-white">
                <p class="small mb-2">Catatan penolakan ke-1: <strong>{{ $reservasi->catatan_penolakan_dokumen }}</strong></p>
                <form method="POST" action="{{ route('pendaki.reservasi.dokumen.unggah', $reservasi) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-2">
                        <div class="gt-dropzone" data-dropzone>
                            <input type="file" name="file_akta_nikah" accept=".jpg,.jpeg,.png,.pdf"
                                class="gt-dropzone-input @error('file_akta_nikah') is-invalid @enderror" required>
                            <div class="small fw-semibold mb-1" style="color: var(--gt-pine);">Unggah Ulang Akta Nikah</div>
                            <div class="small text-muted" data-dropzone-info>Klik untuk memilih berkas atau seret ke area ini (JPG, PNG, PDF, maks. 5 MB).</div>
                            <div class="mt-2 d-none" data-dropzone-preview></div>
                        </div>
                        @error('file_akta_nikah')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm fw-semibold">Unggah Ulang Akta Nikah</button>
                </form>
            </div>
        </div>
    @elseif ($isKetua && $reservasi->status === 'menunggu_pembayaran')
        <div class="card gt-callout-warning mb-4">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-semibold">Aksi Diperlukan: Selesaikan Pembayaran (Kode: <code class="gt-mono">{{ $reservasi->kode_bayar }}</code>)</div>
                    @if ($reservasi->batas_pembayaran_at)
                        <div class="small text-muted">
                            Batas 24 jam: {{ $reservasi->batas_pembayaran_at->format('d-m-Y H:i') }} WIB
                            <span class="gt-badge gt-badge-menunggu ms-1" data-countdown="{{ $reservasi->batas_pembayaran_at->toIso8601String() }}"></span>
                        </div>
                    @endif
                </div>
                <a href="{{ route('pendaki.pembayaran.show', $reservasi) }}" class="btn btn-primary btn-sm fw-semibold">Halaman Pembayaran</a>
            </div>
        </div>
    @elseif ($isKetua && $reservasi->status === 'menunggu_persetujuan_pembatalan')
        <div class="card gt-callout-info mb-4">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small">Permohonan pembatalan reservasi lunas sedang menunggu keputusan petugas jalur naik. Kuota tetap ditahan hingga diputuskan.</span>
                <form method="POST" action="{{ route('pendaki.reservasi.batal.tarik', $reservasi) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-sm">Tarik Permohonan Pembatalan</button>
                </form>
            </div>
        </div>
    @endif

    {{-- Ringkasan & Anggota --}}
    @php
        $tampilkanQr = $reservasi->kode_pemesanan && in_array($reservasi->status, ['lunas', 'pendakian_aktif'], true);
    @endphp
    <div class="card mb-4" id="ringkasan-reservasi">
        <div class="card-header bg-white fw-semibold">Ringkasan Reservasi</div>
        <div class="card-body">
            <div class="row g-4 align-items-center">
                <div class="{{ $tampilkanQr ? 'col-md-8' : 'col-12' }}">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Tanggal Pendakian</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $reservasi->tanggal_pendakian->format('d-m-Y') }}</dd>
                        <dt class="col-sm-4 text-muted">Jalur Naik / Turun</dt>
                        <dd class="col-sm-8">{{ $reservasi->jalurNaik->nama_jalur }} &rarr; {{ $reservasi->jalurTurun->nama_jalur }}</dd>
                        <dt class="col-sm-4 text-muted">Jumlah Pendaki</dt>
                        <dd class="col-sm-8">{{ $reservasi->jumlah_pendaki }} orang</dd>
                        <dt class="col-sm-4 text-muted">Kode Bayar</dt>
                        <dd class="col-sm-8 d-flex align-items-center gap-2">
                            <code class="gt-mono">{{ $reservasi->kode_bayar ?? '-' }}</code>
                            @if ($reservasi->kode_bayar)
                                <button type="button" class="btn btn-outline-secondary gt-copy-btn"
                                    data-copy-text="{{ $reservasi->kode_bayar }}"
                                    aria-label="Salin Kode Bayar">Salin</button>
                            @endif
                        </dd>
                        <dt class="col-sm-4 text-muted">Kode Pemesanan</dt>
                        <dd class="col-sm-8 d-flex align-items-center gap-2">
                            <code class="gt-mono">{{ $reservasi->kode_pemesanan ?? '-' }}</code>
                            @if ($reservasi->kode_pemesanan)
                                <button type="button" class="btn btn-outline-secondary gt-copy-btn"
                                    data-copy-text="{{ $reservasi->kode_pemesanan }}"
                                    aria-label="Salin Kode Pemesanan">Salin</button>
                            @endif
                        </dd>
                        @if ($reservasi->alasan_pembatalan)
                            <dt class="col-sm-4 text-muted">Alasan Pembatalan</dt>
                            <dd class="col-sm-8">{{ str_replace('_', ' ', $reservasi->alasan_pembatalan) }}</dd>
                        @endif
                    </dl>
                </div>

                @if ($tampilkanQr)
                    <div class="col-md-4 text-center">
                        <div class="d-inline-flex flex-column align-items-center p-3 rounded border" style="background-color: var(--gt-bg);">
                            <div class="gt-qr-box mb-2" aria-label="Kode QR Reservasi {{ $reservasi->kode_pemesanan }}">
                                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(168)->margin(1)->generate(route('petugas.scan-qr.buka', $reservasi->kode_pemesanan)) !!}
                            </div>
                            <code class="gt-mono fw-bold small">{{ $reservasi->kode_pemesanan }}</code>
                            <div class="small text-muted text-center mt-1" style="max-width: 20ch;">
                                Tunjukkan QR ini ke petugas pos saat check-in dan check-out.
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-3 d-flex flex-wrap gap-2 no-print">
                @if (in_array($reservasi->status, ['lunas', 'pendakian_aktif'], true))
                    @if ($reservasi->kode_pemesanan)
                        <a href="{{ route('pendaki.reservasi.etiket', $reservasi) }}" class="btn btn-primary btn-sm fw-semibold">Buka E-Tiket QR</a>
                    @endif
                    <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm">Cetak Ringkasan</button>
                @endif
                @if (in_array($reservasi->status, ['menunggu_pembayaran', 'lunas', 'menunggu_persetujuan_pembatalan'], true) || $reservasi->pembayaran->isNotEmpty())
                    <a href="{{ route('pendaki.pembayaran.show', $reservasi) }}" class="btn btn-outline-primary btn-sm">Halaman Pembayaran</a>
                @endif
                @if ($reservasi->file_akta_nikah)
                    <a href="{{ route('berkas.akta-nikah', $reservasi) }}" target="_blank" class="btn btn-outline-secondary btn-sm">Lihat Akta Nikah Terakhir</a>
                @endif
            </div>
        </div>
    </div>

    <div class="card mb-4" id="daftar-anggota-card">
        <div class="card-header bg-white fw-semibold">Daftar Anggota Rombongan</div>
        <div class="table-responsive">
            <table class="table gt-table align-middle">
                <thead><tr><th>Nama</th><th>Kode Unik</th><th>Jenis Kelamin</th><th>Peran</th><th>Kehadiran</th></tr></thead>
                <tbody>
                    @foreach ($reservasi->anggota as $a)
                        <tr>
                            <td class="fw-semibold">{{ $a->nama }}</td>
                            <td><code class="gt-mono">{{ $a->kode_unik }}</code></td>
                            <td>{{ $a->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                            <td>{{ $a->is_ketua_kelompok ? 'Ketua' : 'Anggota' }}</td>
                            <td>@include('partials.status-badge', ['status' => $a->status_kehadiran])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Accordion Bootstrap 5 dengan Vertical Activity Timeline untuk riwayat kronologis --}}
    <div class="accordion" id="accordion-detail-reservasi">
        @if ($bolehIsiInventory || $log)
            @php
                $bukaInventory = $bolehIsiInventory || $log?->status === 'ada_selisih';
            @endphp
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading-inventory">
                    <button class="accordion-button {{ $bukaInventory ? '' : 'collapsed' }} fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-inventory" aria-expanded="{{ $bukaInventory ? 'true' : 'false' }}" aria-controls="collapse-inventory">
                        <span class="me-2">Inventory Log (Barang Bawaan Berpotensi Sampah)</span>
                        @if ($log)
                            @include('partials.status-badge', ['status' => $log->status])
                        @endif
                    </button>
                </h2>
                <div id="collapse-inventory" class="accordion-collapse collapse {{ $bukaInventory ? 'show' : '' }}" aria-labelledby="heading-inventory">
                    <div class="accordion-body">
                        @if ($bolehIsiInventory)
                            <p class="small text-muted">Ketua kelompok mengisi dan dapat menyesuaikan daftar barang bawaan sebelum diverifikasi petugas saat check-in.</p>
                            <form method="POST" action="{{ route('pendaki.inventory.simpan', $reservasi) }}" id="form-inventory-ketua">
                                @csrf
                                <div class="table-responsive mb-2">
                                    <table class="table table-sm align-middle">
                                        <thead><tr><th>Nama Barang</th><th>Satuan</th><th>Jumlah</th><th></th></tr></thead>
                                        <tbody id="inventory-items-body">
                                            @php
                                                $daftarItem = old('items', $log ? $log->item->map(fn ($x) => ['id' => $x->id, 'nama_barang' => $x->nama_barang, 'satuan' => $x->satuan, 'jumlah' => $x->jumlah])->all() : [['nama_barang' => '', 'satuan' => '', 'jumlah' => 1]]);
                                            @endphp
                                            @foreach ($daftarItem as $idx => $it)
                                                <tr class="inventory-row">
                                                    <td>
                                                        @if (! empty($it['id']))
                                                            <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $it['id'] }}">
                                                        @endif
                                                        <input type="text" name="items[{{ $idx }}][nama_barang]" value="{{ $it['nama_barang'] ?? '' }}" maxlength="100" class="form-control form-control-sm" placeholder="Contoh: Botol air mineral" required>
                                                    </td>
                                                    <td><input type="text" name="items[{{ $idx }}][satuan]" value="{{ $it['satuan'] ?? '' }}" maxlength="30" class="form-control form-control-sm" placeholder="botol / bungkus" required></td>
                                                    <td style="width: 110px"><input type="number" name="items[{{ $idx }}][jumlah]" value="{{ $it['jumlah'] ?? 1 }}" min="1" max="10000" class="form-control form-control-sm" required></td>
                                                    <td><button type="button" class="btn btn-outline-danger btn-sm btn-hapus-item">Hapus</button></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" id="btn-tambah-item" class="btn btn-outline-secondary btn-sm me-2">+ Tambah Barang</button>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan Inventory Log</button>
                            </form>
                        @elseif ($log)
                            <div class="table-responsive">
                                <table class="table gt-table">
                                    <thead><tr><th>Nama Barang</th><th>Satuan</th><th>Naik</th><th>Turun</th><th>Selisih</th></tr></thead>
                                    <tbody>
                                        @foreach ($log->item as $item)
                                            <tr>
                                                <td>{{ $item->nama_barang }}</td>
                                                <td>{{ $item->satuan }}</td>
                                                <td class="gt-num">{{ $item->jumlah }}</td>
                                                <td class="gt-num">{{ $item->jumlah_turun ?? '-' }}</td>
                                                <td class="gt-num">{{ $item->jumlah_turun !== null ? ($item->jumlah_turun - $item->jumlah) : '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if ($log->catatan_pelanggaran)
                                <div class="alert alert-warning small mt-3 mb-0">Catatan pelanggaran/sanksi: {{ $log->catatan_pelanggaran }}</div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($reservasi->dokumen->isNotEmpty())
            @php
                $bukaDokumen = $reservasi->status === 'menunggu_verifikasi_dokumen';
            @endphp
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading-dokumen">
                    <button class="accordion-button {{ $bukaDokumen ? '' : 'collapsed' }} fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-dokumen" aria-expanded="{{ $bukaDokumen ? 'true' : 'false' }}" aria-controls="collapse-dokumen">
                        Riwayat Verifikasi Akta Nikah ({{ $reservasi->dokumen->count() }})
                    </button>
                </h2>
                <div id="collapse-dokumen" class="accordion-collapse collapse {{ $bukaDokumen ? 'show' : '' }}" aria-labelledby="heading-dokumen">
                    <div class="accordion-body">
                        <ol class="gt-timeline">
                            @foreach ($reservasi->dokumen as $d)
                                @php
                                    $dot = match ($d->status) { 'disetujui' => 'is-positif', 'ditolak', 'kedaluwarsa' => 'is-kritis', default => 'is-menunggu' };
                                @endphp
                                <li class="gt-timeline-item">
                                    <span class="gt-timeline-dot {{ $dot }}" aria-hidden="true"></span>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <span class="fw-semibold small">Percobaan ke-{{ $d->percobaan_ke }}</span>
                                        @include('partials.status-badge', ['status' => $d->status])
                                    </div>
                                    <div class="small text-muted mb-1">Masuk antrean: {{ $d->masuk_antrean_at->format('d-m-Y H:i') }} WIB</div>
                                    @if ($d->catatan_penolakan)
                                        <div class="small text-danger mb-1">Catatan: {{ $d->catatan_penolakan }}</div>
                                    @endif
                                    <a href="{{ route('berkas.akta-nikah', [$reservasi, $d]) }}" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Berkas</a>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </div>
        @endif

        @if ($reservasi->pembayaran->isNotEmpty())
            @php
                $bukaPembayaran = $reservasi->status === 'menunggu_pembayaran';
            @endphp
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading-pembayaran">
                    <button class="accordion-button {{ $bukaPembayaran ? '' : 'collapsed' }} fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-pembayaran" aria-expanded="{{ $bukaPembayaran ? 'true' : 'false' }}" aria-controls="collapse-pembayaran">
                        Riwayat Pembayaran ({{ $reservasi->pembayaran->count() }})
                    </button>
                </h2>
                <div id="collapse-pembayaran" class="accordion-collapse collapse {{ $bukaPembayaran ? 'show' : '' }}" aria-labelledby="heading-pembayaran">
                    <div class="accordion-body">
                        <ol class="gt-timeline">
                            @foreach ($reservasi->pembayaran as $i => $p)
                                @php
                                    $dot = match ($p->status) { 'diterima' => 'is-positif', 'ditolak', 'kedaluwarsa' => 'is-kritis', default => 'is-menunggu' };
                                @endphp
                                <li class="gt-timeline-item">
                                    <span class="gt-timeline-dot {{ $dot }}" aria-hidden="true"></span>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <span class="fw-semibold small">Percobaan #{{ $i + 1 }} &middot; {{ $p->nominal !== null ? 'Rp ' . number_format((float) $p->nominal, 0, ',', '.') : 'Belum ada nominal' }}</span>
                                        @include('partials.status-badge', ['status' => $p->status])
                                    </div>
                                    <div class="small text-muted">
                                        Diunggah: {{ $p->diunggah_at ? $p->diunggah_at->format('d-m-Y H:i') . ' WIB' : '-' }}
                                    </div>
                                    @if ($p->catatan_penolakan)
                                        <div class="small text-danger mt-1">Catatan: {{ $p->catatan_penolakan }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </div>
        @endif

        @if ($log && $log->riwayatKoreksi->isNotEmpty())
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading-koreksi">
                    <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-koreksi" aria-expanded="false" aria-controls="collapse-koreksi">
                        Riwayat Koreksi Inventory (Hanya-Baca, {{ $log->riwayatKoreksi->count() }})
                    </button>
                </h2>
                <div id="collapse-koreksi" class="accordion-collapse collapse" aria-labelledby="heading-koreksi">
                    <div class="accordion-body">
                        <ol class="gt-timeline">
                            @foreach ($log->riwayatKoreksi as $rk)
                                <li class="gt-timeline-item">
                                    <span class="gt-timeline-dot is-menunggu" aria-hidden="true"></span>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <span class="fw-semibold small">
                                            {{ $rk->itemBarang?->nama_barang ?? '-' }}:
                                            <span class="gt-num">{{ $rk->jumlah_awal }} &rarr; {{ $rk->jumlah_setelah_koreksi }} {{ $rk->satuan }}</span>
                                            ({{ $rk->selisih >= 0 ? '+' . $rk->selisih : $rk->selisih }})
                                        </span>
                                        <span class="gt-badge gt-badge-netral">{{ str_replace('_', ' ', $rk->tahap) }}</span>
                                    </div>
                                    <div class="small text-muted">{{ $rk->waktu_koreksi->format('d-m-Y H:i') }} WIB &middot; oleh {{ $rk->dikoreksiOleh?->nama ?? '-' }}</div>
                                    <div class="small mt-1">Alasan: {{ $rk->alasan }}</div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </div>
        @endif

        @if ($bolehBatal)
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading-batal">
                    <button class="accordion-button collapsed fw-semibold text-danger" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-batal" aria-expanded="false" aria-controls="collapse-batal">
                        Pembatalan Reservasi (Khusus Ketua)
                    </button>
                </h2>
                <div id="collapse-batal" class="accordion-collapse collapse" aria-labelledby="heading-batal">
                    <div class="accordion-body">
                        <p class="small text-muted mb-2">
                            @if ($reservasi->status === 'lunas')
                                Pembatalan reservasi lunas memerlukan persetujuan petugas jalur naik. Pengembalian uang diproses di luar sistem.
                            @else
                                Reservasi belum lunas akan dibatalkan langsung dan kuota dikembalikan.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('pendaki.reservasi.batal', $reservasi) }}"
                            data-confirm="Yakin ingin mengajukan pembatalan reservasi ini?"
                            data-confirm-title="Konfirmasi Pembatalan Reservasi"
                            data-confirm-btn="Ya, Batalkan"
                            data-confirm-variant="danger">
                            @csrf
                            <div class="mb-2">
                                <input type="text" name="alasan_pengajuan" maxlength="1000" class="form-control form-control-sm" placeholder="Alasan pembatalan (opsional)">
                            </div>
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                {{ $reservasi->status === 'lunas' ? 'Ajukan Pembatalan Lunas' : 'Batalkan Reservasi' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/inventory-form.js') }}"></script>
@endpush
