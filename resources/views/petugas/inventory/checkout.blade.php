@extends('layouts.petugas')

@section('title', 'Check-out & Inventory Log #' . $reservasi->id)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Check-out &amp; Evaluasi Inventory Log: Reservasi #{{ $reservasi->id }}</h1>
        <a href="{{ route('petugas.reservasi.show', $reservasi) }}" class="btn btn-outline-secondary btn-sm">Kembali ke Detail</a>
    </div>

    <div class="card mb-4">
        <div class="card-body small d-flex flex-wrap align-items-center gap-2">
            <span>Status reservasi:</span> @include('partials.status-badge', ['status' => $reservasi->status])
            <span>| Jalur naik: <strong>{{ $reservasi->jalurNaik->nama_jalur }}</strong></span>
            <span>| Jalur turun rencana: <strong>{{ $reservasi->jalurTurun->nama_jalur }}</strong></span>
            <span>| Kode pemesanan: <code class="gt-mono">{{ $reservasi->kode_pemesanan ?? '-' }}</code></span>
        </div>
    </div>

    {{-- Split-Workspace 2 Kolom pada Desktop (>= lg) --}}
    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri: Check-out Per Anggota (Lintas Basecamp) --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white fw-semibold">Check-out Per Anggota (Lintas Basecamp)</div>
                <div class="table-responsive">
                    <table class="table gt-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Anggota</th>
                                <th>Status &amp; Pos</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reservasi->anggota as $a)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $a->nama }}</div>
                                        <code class="gt-mono small">{{ $a->kode_unik }}</code>
                                    </td>
                                    <td>
                                        @include('partials.status-badge', ['status' => $a->status_kehadiran])
                                        @if ($a->checkout_at)
                                            <div class="small text-muted gt-num mt-1">
                                                {{ $a->checkoutJalur?->nama_jalur ?? '-' }} ({{ $a->checkout_at->format('d-m-Y H:i') }})
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($a->status_kehadiran === 'hadir' && $reservasi->status === 'pendakian_aktif')
                                            <form method="POST" action="{{ route('petugas.inventory.checkout.anggota', [$reservasi, $a]) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm">Catat Check-out</button>
                                            </form>
                                        @elseif ($a->status_kehadiran === 'tidak_hadir')
                                            <span class="small text-muted">Tidak wajib check-out</span>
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

        {{-- Kolom Kanan: Evaluasi Barang Bawaan & Riwayat Koreksi (Timeline) --}}
        <div class="col-lg-6 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Evaluasi Barang Bawaan Saat Check-out</span>
                    @if ($reservasi->inventoryLog)
                        @include('partials.status-badge', ['status' => $reservasi->inventoryLog->status])
                    @endif
                </div>
                <div class="card-body">
                    @if ($reservasi->status !== 'pendakian_aktif')
                        @if (! $reservasi->inventoryLog || $reservasi->inventoryLog->item->isEmpty())
                            <p class="small text-muted mb-0">Tidak ada daftar barang pada Inventory Log reservasi ini.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table gt-table align-middle mb-0">
                                    <thead><tr><th>Barang</th><th>Satuan</th><th>Naik</th><th>Turun</th><th>Selisih</th></tr></thead>
                                    <tbody>
                                        @foreach ($reservasi->inventoryLog->item as $item)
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
                        @if ($reservasi->inventoryLog?->catatan_pelanggaran)
                            <div class="alert alert-warning small mt-3 mb-0">Catatan pelanggaran/sanksi: {{ $reservasi->inventoryLog->catatan_pelanggaran }}</div>
                        @endif
                    @elseif (! $reservasi->inventoryLog || $reservasi->inventoryLog->item->isEmpty())
                        <p class="small text-muted mb-2">Tidak ada daftar barang pada Inventory Log reservasi ini. Catat evaluasi check-out (patuh) untuk melengkapi syarat penyelesaian reservasi.</p>
                        <form method="POST" action="{{ route('petugas.inventory.evaluasi-checkout', $reservasi) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">Catat Evaluasi Check-out (Tanpa Barang / Patuh)</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('petugas.inventory.evaluasi-checkout', $reservasi) }}" id="form-checkout-inventory" data-checklist-form="checkout">
                            @csrf
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="small text-muted">
                                    Ceklis pemeriksaan turun: <strong class="gt-num" style="color: var(--gt-pine);" data-checklist-counter="checkout">0 / {{ $reservasi->inventoryLog->item->count() }}</strong> barang
                                </span>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-checklist-all="checkout">Ceklis Semua</button>
                            </div>
                            <div class="table-responsive mb-3">
                                <table class="table gt-table align-middle">
                                    <thead><tr><th style="width: 44px">Cek</th><th>Barang</th><th>Naik</th><th>Turun</th><th>Selisih</th></tr></thead>
                                    <tbody>
                                        @foreach ($reservasi->inventoryLog->item as $item)
                                            @php
                                                $nilaiTurun = old("jumlah_turun.{$item->id}", $item->jumlah_turun ?? $item->jumlah);
                                            @endphp
                                            <tr data-checklist-row>
                                                <td>
                                                    <input type="checkbox" id="cek-turun-{{ $item->id }}" class="form-check-input"
                                                        data-checklist-item="checkout"
                                                        aria-label="Tandai {{ $item->nama_barang }} sudah diperiksa turun">
                                                </td>
                                                <td>
                                                    <label for="cek-turun-{{ $item->id }}" class="fw-semibold mb-0">{{ $item->nama_barang }}</label>
                                                    <div class="small text-muted">{{ $item->satuan }}</div>
                                                </td>
                                                <td class="gt-num">{{ $item->jumlah }}</td>
                                                <td style="width: 110px">
                                                    <input type="number" min="0" max="10000"
                                                        name="jumlah_turun[{{ $item->id }}]"
                                                        value="{{ $nilaiTurun }}"
                                                        data-jumlah-naik="{{ $item->jumlah }}"
                                                        data-selisih-target="selisih-{{ $item->id }}"
                                                        class="form-control form-control-sm input-jumlah-turun" required>
                                                </td>
                                                <td><span id="selisih-{{ $item->id }}" class="fw-semibold gt-num">{{ (int) $nilaiTurun - (int) $item->jumlah }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="mb-3">
                                <label for="catatan_pelanggaran" class="form-label small fw-semibold">Catatan pelanggaran / sanksi (wajib jika ada selisih &ne; 0)</label>
                                <textarea id="catatan_pelanggaran" name="catatan_pelanggaran" rows="2" maxlength="1000"
                                    class="form-control form-control-sm @error('catatan_pelanggaran') is-invalid @enderror">{{ old('catatan_pelanggaran', $reservasi->inventoryLog->catatan_pelanggaran) }}</textarea>
                                @error('catatan_pelanggaran')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="alert alert-warning small py-2 mb-2 d-none" role="alert" data-checklist-warning="checkout"></div>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan Evaluasi Check-out</button>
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
