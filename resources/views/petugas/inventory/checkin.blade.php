@extends('layouts.petugas')

@section('title', 'Check-in & Inventory Log #' . $reservasi->id)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Check-in &amp; Inventory Log: Reservasi #{{ $reservasi->id }}</h1>
        <a href="{{ route('petugas.reservasi.show', $reservasi) }}" class="btn btn-outline-secondary btn-sm">Kembali ke Detail</a>
    </div>

    <div class="card mb-4">
        <div class="card-body small d-flex flex-wrap align-items-center gap-2">
            <span>Status reservasi:</span> @include('partials.status-badge', ['status' => $reservasi->status])
            <span>| Jalur naik: <strong>{{ $reservasi->jalurNaik->nama_jalur }}</strong></span>
            <span>| Tanggal: <strong class="gt-num">{{ $reservasi->tanggal_pendakian->format('d-m-Y') }}</strong></span>
            <span>| Kode pemesanan: <code class="gt-mono">{{ $reservasi->kode_pemesanan ?? '-' }}</code></span>
        </div>
    </div>

    @php
        $logSudahDievaluasi = in_array($reservasi->inventoryLog?->status, ['patuh', 'ada_selisih'], true);
        $bolehKoreksiCheckin = in_array($reservasi->status, ['lunas', 'pendakian_aktif'], true) && ! $logSudahDievaluasi;
    @endphp

    {{-- Split-Workspace 2 Kolom pada Desktop (>= lg) --}}
    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri: Kehadiran & Ketidakhadiran Per Anggota --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white fw-semibold">Check-in &amp; Ketidakhadiran Per Anggota</div>
                <div class="table-responsive">
                    <table class="table gt-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Anggota</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reservasi->anggota as $a)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $a->nama }}</div>
                                        <div class="small text-muted">
                                            <code class="gt-mono">{{ $a->kode_unik }}</code> &middot; {{ $a->is_ketua_kelompok ? 'Ketua' : 'Anggota' }}
                                        </div>
                                        @if ($a->kuota_dikembalikan_at)
                                            <div class="small text-muted gt-num">Kuota dikembalikan ({{ $a->kuota_dikembalikan_at->format('d-m-Y H:i') }})</div>
                                        @endif
                                    </td>
                                    <td>
                                        @include('partials.status-badge', ['status' => $a->status_kehadiran])
                                        @if ($a->checkin_at)
                                            <div class="small text-muted gt-num mt-1">{{ $a->checkin_at->format('d-m-Y H:i') }}</div>
                                        @elseif ($a->tidak_hadir_at)
                                            <div class="small text-muted gt-num mt-1">{{ $a->tidak_hadir_at->format('d-m-Y H:i') }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($a->status_kehadiran === 'belum_checkin' && in_array($reservasi->status, ['lunas', 'pendakian_aktif'], true))
                                            <form method="POST" action="{{ route('petugas.inventory.checkin.anggota', [$reservasi, $a]) }}" class="d-flex flex-wrap gap-1">
                                                @csrf
                                                <button type="submit" name="status_kehadiran" value="hadir" class="btn btn-primary btn-sm">Catat Hadir</button>
                                                <button type="submit" name="status_kehadiran" value="tidak_hadir" class="btn btn-outline-warning btn-sm">Catat Tidak Hadir</button>
                                            </form>
                                        @elseif ($a->status_kehadiran === 'tidak_hadir' && $a->kuota_dikembalikan_at === null)
                                            <form method="POST" action="{{ route('petugas.inventory.kuota-parsial', [$reservasi, $a]) }}" class="d-inline"
                                                data-confirm="Konfirmasi bahwa anggota ini benar-benar tidak ikut mendaki dan kembalikan 1 slot kuota?"
                                                data-confirm-title="Konfirmasi Pengembalian Kuota Parsial"
                                                data-confirm-btn="Ya, Kembalikan 1 Kuota"
                                                data-confirm-variant="primary">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-primary btn-sm">Konfirmasi Kembalikan 1 Kuota</button>
                                            </form>
                                        @else
                                            <span class="small text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Inventory Log Keberangkatan & Riwayat Koreksi (Timeline) --}}
        <div class="col-lg-6 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Pemeriksaan &amp; Koreksi Inventory Log Keberangkatan</span>
                    @if ($reservasi->inventoryLog)
                        @include('partials.status-badge', ['status' => $reservasi->inventoryLog->status])
                    @endif
                </div>
                <div class="card-body">
                    @if (! $reservasi->inventoryLog || $reservasi->inventoryLog->item->isEmpty())
                        <p class="small text-muted mb-3">Ketua kelompok belum mengisi daftar barang bawaan.</p>
                    @else
                        @if ($bolehKoreksiCheckin)
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                                <span class="small text-muted">
                                    Ceklis pemeriksaan fisik: <strong class="gt-num" style="color: var(--gt-pine);" data-checklist-counter="checkin">0 / {{ $reservasi->inventoryLog->item->count() }}</strong> barang
                                </span>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-checklist-all="checkin">Ceklis Semua</button>
                            </div>
                        @endif
                        <div class="d-flex flex-column gap-3 mb-3">
                            @foreach ($reservasi->inventoryLog->item as $item)
                                <div class="p-3 rounded border" style="background-color: var(--gt-bg);" data-checklist-row>
                                    <div class="d-flex justify-content-between align-items-baseline gap-2 mb-2">
                                        @if ($bolehKoreksiCheckin)
                                            <label class="form-check d-flex align-items-center gap-2 mb-0" for="cek-naik-{{ $item->id }}">
                                                <input type="checkbox" id="cek-naik-{{ $item->id }}" class="form-check-input mt-0" data-checklist-item="checkin">
                                                <span class="fw-semibold">{{ $item->nama_barang }}</span>
                                            </label>
                                        @else
                                            <span class="fw-semibold">{{ $item->nama_barang }}</span>
                                        @endif
                                        <span class="small text-muted gt-num">Naik: <strong>{{ $item->jumlah }}</strong> {{ $item->satuan }}</span>
                                    </div>
                                    @if ($bolehKoreksiCheckin)
                                        <form method="POST" action="{{ route('petugas.inventory.koreksi-checkin', [$reservasi, $item]) }}" class="row g-2 align-items-center">
                                            @csrf
                                            <div class="col-4 col-sm-3">
                                                <input type="number" name="jumlah_setelah_koreksi" min="0" value="{{ $item->jumlah }}" class="form-control form-control-sm" aria-label="Jumlah setelah koreksi" required>
                                            </div>
                                            <div class="col-8 col-sm-3">
                                                <input type="text" name="satuan" value="{{ $item->satuan }}" maxlength="30" class="form-control form-control-sm" placeholder="Satuan" required>
                                            </div>
                                            <div class="col-12 col-sm-4">
                                                <input type="text" name="alasan" maxlength="1000" class="form-control form-control-sm" placeholder="Alasan koreksi (wajib)" required>
                                            </div>
                                            <div class="col-12 col-sm-2 d-grid">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Koreksi</button>
                                            </div>
                                        </form>
                                    @else
                                        <span class="small text-muted">Koreksi dikunci</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($bolehKoreksiCheckin)
                        <div class="alert alert-warning small py-2 mb-2 d-none" role="alert" data-checklist-warning="checkin"></div>
                        <form method="POST" action="{{ route('petugas.inventory.verifikasi-berangkat', $reservasi) }}"
                            @if ($reservasi->inventoryLog && $reservasi->inventoryLog->item->isNotEmpty()) data-checklist-form="checkin" @endif>
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">Verifikasi Inventory Log Berangkat</button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($reservasi->inventoryLog && $reservasi->inventoryLog->riwayatKoreksi->isNotEmpty())
                <div class="card">
                    <div class="card-header bg-white fw-semibold">Riwayat Koreksi Inventory (Hanya-Baca)</div>
                    <div class="card-body">
                        <ol class="gt-timeline mb-0">
                            @foreach ($reservasi->inventoryLog->riwayatKoreksi as $rk)
                                <li class="gt-timeline-item">
                                    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-1">
                                        <span class="fw-semibold small">{{ $rk->itemBarang?->nama_barang ?? '-' }} &middot; {{ str_replace('_', ' ', $rk->tahap) }}</span>
                                        <span class="small text-muted gt-num">{{ $rk->waktu_koreksi->format('d-m-Y H:i') }} WIB</span>
                                    </div>
                                    <div class="small gt-num mt-1">
                                        {{ $rk->jumlah_awal }} &rarr; {{ $rk->jumlah_setelah_koreksi }} {{ $rk->satuan }}
                                        (selisih: <strong>{{ $rk->selisih >= 0 ? '+' . $rk->selisih : $rk->selisih }}</strong>)
                                    </div>
                                    <div class="small text-muted mt-1">{{ $rk->alasan }} &middot; oleh {{ $rk->dikoreksiOleh?->nama ?? '-' }}</div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/inventory-form.js') }}"></script>
@endpush
