<div>
    @php
        $statusLabel = [
            '' => 'Semua Status',
            'menunggu_verifikasi_dokumen' => 'Verifikasi Akta',
            'menunggu_pembayaran' => 'Menunggu Bayar',
            'lunas' => 'Lunas',
            'menunggu_persetujuan_pembatalan' => 'Ajuan Batal',
            'pendakian_aktif' => 'Pendakian Aktif',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];
        $adaFilter = $q !== '' || $status !== '' || $tanggal_pendakian !== '';
    @endphp

    <div class="row g-2 mb-3 align-items-center">
        <div class="col-12 col-md-5">
            <input type="search" wire:model.live.debounce.300ms="q" class="form-control form-control-sm" placeholder="Cari nama ketua / PMS / BYR..." aria-label="Cari reservasi">
        </div>
        <div class="col-7 col-md-4">
            <input type="date" wire:model.live="tanggal_pendakian" class="form-control form-control-sm" aria-label="Tanggal pendakian">
        </div>
        <div class="col-5 col-md-auto d-flex align-items-center gap-2">
            @if ($adaFilter)
                <button type="button" wire:click="resetFilter" class="btn btn-outline-secondary btn-sm">Reset</button>
            @endif
            <span wire:loading class="small text-muted">Memuat...</span>
        </div>
    </div>

    <div class="gt-filter-chips mb-3" role="group" aria-label="Filter status">
        @foreach ($statusLabel as $st => $label)
            <button type="button" wire:click="setStatus('{{ $st }}')"
                class="gt-filter-chip {{ $status === $st ? 'is-active' : '' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div wire:loading.block wire:target="q,status,tanggal_pendakian,setStatus,resetFilter,gotoPage,nextPage,previousPage" class="mb-3">
        <div class="d-flex flex-column gap-2" role="status" aria-busy="true">
            @for ($i = 0; $i < 3; $i++)
                <div class="gt-skeleton-card">
                    <span class="gt-skeleton gt-skeleton-line" style="width: 42%;"></span>
                    <span class="gt-skeleton gt-skeleton-line" style="width: 78%;"></span>
                </div>
            @endfor
            <span class="visually-hidden">Memuat daftar reservasi...</span>
        </div>
    </div>

    <div wire:loading.remove wire:target="q,status,tanggal_pendakian,setStatus,resetFilter,gotoPage,nextPage,previousPage">
    @if ($reservasi->isEmpty())
        @include('partials.empty-state', [
            'judul' => 'Belum ada data reservasi',
            'pesan' => 'Tidak ditemukan reservasi pendakian sesuai filter yang dipilih.',
        ])
    @else
        {{-- Desktop: Tabel Operasional Terstruktur --}}
        <div class="card d-none d-md-block">
            <div class="table-responsive">
                <table class="table gt-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ketua</th>
                            <th>Tanggal</th>
                            <th>Jalur Naik / Turun</th>
                            <th>Pendaki</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservasi as $r)
                            <tr wire:key="res-row-{{ $r->id }}">
                                <td class="fw-semibold gt-num">#{{ $r->id }}</td>
                                <td>{{ $r->pendaki->nama }}</td>
                                <td class="gt-num">{{ $r->tanggal_pendakian->format('d-m-Y') }}</td>
                                <td>{{ $r->jalurNaik->nama_jalur }} &rarr; {{ $r->jalurTurun->nama_jalur }}</td>
                                <td class="gt-num">{{ $r->jumlah_pendaki }}</td>
                                <td>@include('partials.status-badge', ['status' => $r->status])</td>
                                <td class="text-end"><a href="{{ route('petugas.reservasi.show', $r) }}" class="btn btn-outline-primary btn-sm">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile: Adaptive List tanpa scroll horizontal --}}
        <div class="d-md-none d-flex flex-column gap-2">
            @foreach ($reservasi as $r)
                <div class="gt-adaptive-item" wire:key="res-card-{{ $r->id }}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="fw-bold gt-num">#{{ $r->id }} &middot; {{ $r->pendaki->nama }}</div>
                            <div class="small text-muted gt-num">{{ $r->tanggal_pendakian->format('d-m-Y') }} &middot; {{ $r->jumlah_pendaki }} pendaki</div>
                        </div>
                        @include('partials.status-badge', ['status' => $r->status])
                    </div>
                    <div class="small text-muted mb-2">{{ $r->jalurNaik->nama_jalur }} &rarr; {{ $r->jalurTurun->nama_jalur }}</div>
                    <a href="{{ route('petugas.reservasi.show', $r) }}" class="btn btn-outline-primary btn-sm w-100">Lihat Detail</a>
                </div>
            @endforeach
        </div>

        <div class="mt-3">
            {{ $reservasi->links() }}
        </div>
    @endif
    </div>
</div>
