@extends('layouts.app')

@section('title', 'Pelaporan Darurat (SOS) | Reservasi #' . $reservasi->id)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold text-danger mb-0">Pelaporan Darurat (SOS) Reservasi #{{ $reservasi->id }}</h1>
        <a href="{{ route('pendaki.reservasi.show', $reservasi) }}" class="btn btn-outline-secondary btn-sm">Kembali ke Detail</a>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2 px-3 small d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-muted">Tetap tenang, pastikan posisi rombongan aman, dan aktifkan GPS atau tulis patok/pos terdekat sebelum mengirim.</span>
            <a href="{{ route('panduan.pemesanan') }}" class="fw-semibold text-decoration-none" style="color: var(--gt-pine);">Panduan Darurat &rarr;</a>
        </div>
    </div>

    @if ($reservasi->status !== 'pendakian_aktif')
        <div class="alert alert-warning">
            Fitur pelaporan darurat (SOS) hanya aktif ketika status reservasi adalah <strong>pendakian aktif</strong>.
            Status saat ini: <strong>{{ str_replace('_', ' ', $reservasi->status) }}</strong>.
        </div>
    @elseif ($anggota->status_kehadiran !== 'hadir')
        <div class="alert alert-warning">
            Fitur pengiriman pelaporan darurat (SOS) hanya tersedia bagi anggota rombongan dengan status kehadiran <strong>hadir</strong>.
            Status kehadiran Anda saat ini: <strong>{{ str_replace('_', ' ', $anggota->status_kehadiran) }}</strong>.
        </div>
    @else
        <div class="card mb-4" style="border-color: var(--gt-danger);">
            <div class="card-header text-white fw-semibold d-flex align-items-center gap-2" style="background-color: var(--gt-danger);">
                @include('partials.icon', ['name' => 'sos', 'size' => 18])
                <span>{{ $laporanAktif ? 'Perbarui Laporan SOS Aktif #' . $laporanAktif->id : 'Kirim Laporan Darurat (SOS) Baru' }}</span>
            </div>
            <div class="card-body">
                @if ($laporanAktif)
                    <div class="alert alert-info small">
                        Anda sudah memiliki laporan SOS aktif (status: <strong>{{ str_replace('_', ' ', $laporanAktif->status) }}</strong>).
                        Pengiriman di bawah ini akan tercatat sebagai <strong>pembaruan pada laporan yang sama</strong>.
                    </div>
                @endif

                <form method="POST" action="{{ route('pendaki.sos.kirim', $reservasi) }}" id="form-sos-pendaki">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="jenis_kejadian" class="form-label small fw-semibold">Jenis kejadian</label>
                            <select id="jenis_kejadian" name="jenis_kejadian" class="form-select @error('jenis_kejadian') is-invalid @enderror" required>
                                @foreach (['cedera' => 'Cedera', 'tersesat' => 'Tersesat', 'cuaca_buruk' => 'Cuaca Buruk', 'lainnya' => 'Lainnya'] as $val => $lbl)
                                    <option value="{{ $val }}" @selected(old('jenis_kejadian', $laporanAktif?->jenis_kejadian) === $val)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                            @error('jenis_kejadian')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label for="jumlah_korban" class="form-label small fw-semibold">Jumlah korban</label>
                            <input type="number" id="jumlah_korban" name="jumlah_korban" min="1" max="100"
                                value="{{ old('jumlah_korban', $laporanAktif?->jumlah_korban ?? 1) }}"
                                class="form-control @error('jumlah_korban') is-invalid @enderror" required>
                            @error('jumlah_korban')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Koordinat GPS (otomatis / opsional)</label>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" id="btn-ambil-gps" class="btn btn-outline-primary btn-sm">Ambil Lokasi GPS</button>
                                <span id="gps-status" class="small text-muted align-self-center gt-mono" aria-live="polite">
                                    {{ $laporanAktif && $laporanAktif->latitude !== null && $laporanAktif->longitude !== null ? "Tersimpan ({$laporanAktif->latitude}, {$laporanAktif->longitude})" : 'Belum diambil' }}
                                </span>
                            </div>
                            <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude', $laporanAktif?->latitude) }}">
                            <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude', $laporanAktif?->longitude) }}">
                            <input type="hidden" id="akurasi" name="akurasi" value="{{ old('akurasi', $laporanAktif?->akurasi) }}">
                        </div>
                        <div class="col-12">
                            <label for="posisi_manual" class="form-label small fw-semibold">Posisi manual (wajib jika GPS tidak tersedia)</label>
                            <input type="text" id="posisi_manual" name="posisi_manual" maxlength="255"
                                value="{{ old('posisi_manual', $laporanAktif?->posisi_manual) }}"
                                class="form-control @error('posisi_manual') is-invalid @enderror"
                                placeholder="Contoh: Sekitar Pos 2 jalur Aia Batumbuk, dekat simpang pohon besar">
                            @error('posisi_manual')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="keterangan" class="form-label small fw-semibold">Keterangan kondisi &amp; kebutuhan bantuan</label>
                            <textarea id="keterangan" name="keterangan" rows="3" maxlength="2000"
                                class="form-control @error('keterangan') is-invalid @enderror" required>{{ old('keterangan') }}</textarea>
                            @error('keterangan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-danger mt-3 fw-semibold gt-sos-btn w-100 w-md-auto px-4">
                        {{ $laporanAktif ? 'Kirim Pembaruan SOS' : 'Kirim Laporan SOS' }}
                    </button>
                </form>

                @if ($laporanAktif && ! $laporanAktif->is_tidak_sengaja)
                    <hr>
                    <form method="POST" action="{{ route('pendaki.sos.tidak-sengaja', $laporanAktif) }}"
                        data-confirm="Tandai laporan SOS ini sebagai tidak sengaja? Laporan tetap tersimpan di riwayat dan tidak dapat dihapus."
                        data-confirm-title="Konfirmasi Laporan Tidak Sengaja"
                        data-confirm-btn="Ya, Tandai Tidak Sengaja"
                        data-confirm-variant="primary">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-md-8">
                                <label for="alasan" class="form-label small mb-1">Tandai laporan dikirim tidak sengaja (laporan tidak dapat dihapus)</label>
                                <input type="text" id="alasan" name="alasan" maxlength="500" class="form-control form-control-sm" placeholder="Keterangan singkat (opsional)">
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Tandai Tidak Sengaja</button>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header bg-white fw-semibold">Status &amp; Riwayat Laporan SOS Anda</div>
        <div class="card-body">
            @forelse ($riwayatLaporan as $lap)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                        <strong>Laporan #{{ $lap->id }} ({{ str_replace('_', ' ', $lap->jenis_kejadian) }})</strong>
                        <div class="d-flex flex-wrap gap-1">
                            @if ($lap->is_tidak_sengaja)
                                <span class="gt-badge gt-badge-menunggu">Ditandai Tidak Sengaja</span>
                            @endif
                            @include('partials.status-badge', ['status' => $lap->status])
                        </div>
                    </div>
                    <p class="small text-muted mb-3">
                        Waktu lapor: {{ $lap->waktu_lapor->format('d-m-Y H:i') }} WIB &middot;
                        Korban: {{ $lap->jumlah_korban }} &middot;
                        Lokasi: <span class="gt-mono">{{ $lap->latitude !== null && $lap->longitude !== null ? "{$lap->latitude}, {$lap->longitude}" : ($lap->posisi_manual ?? '-') }}</span>
                    </p>
                    <ol class="gt-timeline">
                        @foreach ($lap->riwayat as $rw)
                            @php
                                $dot = match ($rw->status_sesudah) { 'selesai' => 'is-positif', 'baru' => 'is-kritis', default => 'is-menunggu' };
                            @endphp
                            <li class="gt-timeline-item">
                                <span class="gt-timeline-dot {{ $dot }}" aria-hidden="true"></span>
                                <div class="small">
                                    <strong>{{ str_replace('_', ' ', $rw->aksi) }}</strong>
                                    oleh {{ $rw->aktor?->nama ?? '-' }}
                                    <span class="text-muted">({{ $rw->waktu_aksi->format('d-m-Y H:i') }} WIB)</span>
                                </div>
                                @if ($rw->catatan)
                                    <div class="small text-muted">{{ $rw->catatan }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @empty
                @include('partials.empty-state', [
                    'ikon' => 'sos',
                    'judul' => 'Belum ada laporan SOS',
                    'pesan' => 'Belum ada laporan darurat yang dikirim pada reservasi ini.',
                ])
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/sos-pendaki.js') }}"></script>
@endpush
