@extends('layouts.petugas')

@section('title', 'Laporan Darurat (SOS) Lintas Basecamp')

@section('content')
    <h1 class="h4 fw-bold mb-3">Laporan Darurat (SOS) Lintas Basecamp</h1>

    <div id="sos-polling-banner" data-polling-url="{{ route('petugas.sos.polling') }}" class="mb-3"></div>

    @php
        $sosStatusLabel = [
            '' => 'Semua Status',
            'baru' => 'Baru',
            'diterima' => 'Diterima',
            'ditangani' => 'Ditangani',
            'selesai' => 'Selesai',
        ];
    @endphp
    <div class="gt-filter-chips mb-3" role="navigation" aria-label="Filter status SOS">
        @foreach ($sosStatusLabel as $st => $label)
            <a href="{{ route('petugas.sos.index', $st === '' ? [] : ['status' => $st]) }}"
                class="gt-filter-chip {{ (string) request('status') === $st ? 'is-active' : '' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($laporan->isEmpty())
        @include('partials.empty-state', [
            'judul' => 'Belum ada laporan darurat (SOS)',
            'pesan' => 'Tidak ada laporan darurat yang tercatat sesuai filter saat ini.',
        ])
    @else
        {{-- Desktop: Tabel Operasional --}}
        <div class="card d-none d-md-block">
            <div class="table-responsive">
                <table class="table gt-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Waktu Lapor</th>
                            <th>Jalur Naik</th>
                            <th>Pelapor</th>
                            <th>Kejadian</th>
                            <th>Status</th>
                            <th>Respons</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($laporan as $l)
                            @php
                                $belumDirespon = $l->direspon_pertama_at === null && $l->status !== 'selesai';
                                $menit = $belumDirespon ? (int) floor($l->waktu_lapor->diffInSeconds(now(), false) / 60) : 0;
                            @endphp
                            <tr class="{{ $belumDirespon && $menit >= 10 ? 'table-danger' : ($belumDirespon ? 'table-warning' : '') }}">
                                <td class="fw-semibold gt-num">#{{ $l->id }}</td>
                                <td class="small gt-num">{{ $l->waktu_lapor->format('d-m-Y H:i') }}</td>
                                <td>{{ $l->reservasi?->jalurNaik?->nama_jalur ?? '-' }}</td>
                                <td>{{ $l->pelapor?->nama ?? '-' }}</td>
                                <td>
                                    {{ str_replace('_', ' ', $l->jenis_kejadian) }} ({{ $l->jumlah_korban }} korban)
                                    @if ($l->is_tidak_sengaja)
                                        <span class="gt-badge gt-badge-menunggu ms-1">Tidak sengaja</span>
                                    @endif
                                </td>
                                <td>@include('partials.status-badge', ['status' => $l->status])</td>
                                <td class="small">
                                    @if ($belumDirespon)
                                        <span class="text-danger fw-semibold gt-num">Belum direspons ({{ max(0, $menit) }} mnt)</span>
                                        @if ($menit >= 10)
                                            <span class="gt-badge gt-badge-darurat ms-1">ESKALASI</span>
                                        @elseif ($menit >= 2)
                                            <span class="gt-badge gt-badge-menunggu ms-1">Pengingat</span>
                                        @endif
                                    @else
                                        <span class="gt-num">{{ $l->direspon_pertama_at?->format('d-m-Y H:i') ?? '-' }}</span>
                                    @endif
                                </td>
                                <td class="text-end"><a href="{{ route('petugas.sos.show', $l) }}" class="btn btn-outline-danger btn-sm">Tangani</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile: Adaptive List tanpa scroll horizontal --}}
        <div class="d-md-none d-flex flex-column gap-2">
            @foreach ($laporan as $l)
                @php
                    $belumDirespon = $l->direspon_pertama_at === null && $l->status !== 'selesai';
                    $menit = $belumDirespon ? (int) floor($l->waktu_lapor->diffInSeconds(now(), false) / 60) : 0;
                @endphp
                <div class="gt-adaptive-item" @if ($belumDirespon && $menit >= 10) style="border-color: var(--gt-danger); background-color: #FEF2F2;" @endif>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="fw-bold gt-num">#{{ $l->id }} &middot; {{ $l->pelapor?->nama ?? '-' }}</div>
                            <div class="small text-muted gt-num">{{ $l->waktu_lapor->format('d-m-Y H:i') }} WIB &middot; {{ $l->reservasi?->jalurNaik?->nama_jalur ?? '-' }}</div>
                        </div>
                        @include('partials.status-badge', ['status' => $l->status])
                    </div>
                    <div class="small mb-2">
                        {{ str_replace('_', ' ', $l->jenis_kejadian) }} ({{ $l->jumlah_korban }} korban)
                        @if ($l->is_tidak_sengaja)
                            <span class="gt-badge gt-badge-menunggu ms-1">Tidak sengaja</span>
                        @endif
                    </div>
                    <div class="small mb-2">
                        @if ($belumDirespon)
                            <span class="text-danger fw-semibold gt-num">Belum direspons ({{ max(0, $menit) }} mnt)</span>
                            @if ($menit >= 10)
                                <span class="gt-badge gt-badge-darurat ms-1">ESKALASI</span>
                            @elseif ($menit >= 2)
                                <span class="gt-badge gt-badge-menunggu ms-1">Pengingat</span>
                            @endif
                        @else
                            <span class="text-muted gt-num">Respons: {{ $l->direspon_pertama_at?->format('d-m-Y H:i') ?? '-' }}</span>
                        @endif
                    </div>
                    <a href="{{ route('petugas.sos.show', $l) }}" class="btn btn-outline-danger btn-sm w-100">Tangani Laporan</a>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-3">{{ $laporan->links() }}</div>
@endsection
