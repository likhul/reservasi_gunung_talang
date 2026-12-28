@php
    $tanpaKartu = (bool) ($tanpaKartu ?? false);
    $ikonCuaca = ['hujan', 'angin', 'cuaca', 'hembusan'];
@endphp

<div class="{{ $tanpaKartu ? 'gt-telemetry-compact' : 'card mb-4' }}">
    <div class="{{ $tanpaKartu ? 'd-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2' : 'card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2' }}">
        <div>
            @if ($tanpaKartu)
                <h2 class="h5 fw-bold mb-0">Cuaca Kawasan Puncak <span class="small fw-normal text-muted">&middot; 2.597 mdpl</span></h2>
            @else
                <span class="fw-semibold">Informasi Cuaca Kawasan Puncak</span>
            @endif
        </div>
        @php
            $waktuCuaca = $cuaca['diperbarui'] ?? $cuaca['fetched_at'] ?? null;
            $labelWaktu = $waktuCuaca ? \Carbon\Carbon::parse($waktuCuaca)->timezone(config('app.timezone'))->format('d-m-Y H:i') . ' WIB' : null;
        @endphp
        @if ($cuaca['sumber'] === 'api')
            <span class="small text-muted gt-num">Open-Meteo{!! $labelWaktu ? ' &middot; Diperbarui ' . e($labelWaktu) : '' !!}</span>
        @elseif ($cuaca['sumber'] === 'cache')
            <span class="gt-badge gt-badge-menunggu">Data Kedaluwarsa{!! $labelWaktu ? ' (' . e($labelWaktu) . ')' : '' !!}</span>
        @elseif ($cuaca['sumber'] === 'manual')
            <span class="gt-badge gt-badge-aktif">Cadangan Manual Petugas</span>
        @endif
    </div>

    <div class="{{ $tanpaKartu ? '' : 'card-body' }}">
        @if ($cuaca['sumber'] === 'manual')
            @php
                $m = $cuaca['manual'];
            @endphp
            <div class="alert alert-info small mb-3">
                Data otomatis sedang tidak dapat diambil. Berikut informasi manual dari petugas basecamp
                (berlaku sampai <strong>{{ $m->berlaku_sampai->format('d-m-Y H:i') }} WIB</strong>).
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                @include('partials.status-badge', ['status' => $m->kategori, 'jenis' => 'cuaca_manual'])
                <small class="text-muted">kategori manual petugas</small>
            </div>
            <p class="mb-0">{{ $m->keterangan }}</p>
        @elseif ($cuaca['sumber'] === 'tidak_tersedia')
            <div class="alert alert-warning mb-0">{{ $cuaca['pesan'] }}</div>
        @else
            @if ($cuaca['sumber'] === 'cache')
                <div class="alert alert-warning small mb-3">
                    Data terbaru tidak dapat diambil. Berikut data terakhir yang berhasil diambil pada
                    <strong>{{ \Carbon\Carbon::parse($cuaca['fetched_at'])->timezone(config('app.timezone'))->format('d-m-Y H:i') }} WIB</strong>
                    dan <strong>sudah kedaluwarsa</strong>; jangan dianggap sebagai kondisi saat ini.
                </div>
            @endif

            @if ($tanpaKartu)
                @php
                    $kodeCuaca = $cuaca['utama'][2] ?? null;
                    $metrikLain = array_values(array_filter([
                        $cuaca['utama'][0] ?? null,
                        $cuaca['utama'][1] ?? null,
                        $cuaca['utama'][3] ?? null,
                    ]));
                    $ikonMetrik = ['hujan', 'angin', 'hembusan'];
                @endphp
                <div class="gt-weather-panel" data-reveal>
                    <div class="gt-weather-hero">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="gt-hero-eyebrow">2.597 MDPL &middot; Puncak</span>
                            <span style="color: var(--gt-sand);">@include('partials.icon', ['name' => 'cuaca', 'size' => 20])</span>
                        </div>
                        <div>
                            <div class="small gt-text-on-pine mb-1">{{ $kodeCuaca['label'] ?? 'Kode cuaca' }}</div>
                            <div class="h3 fw-bold mb-0 gt-num">{{ $kodeCuaca['nilai'] ?? '-' }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-4 border-top border-white border-opacity-15 pt-3">
                            @foreach ($cuaca['pendukung'] as $p)
                                <div>
                                    <div class="small gt-text-on-pine">{{ $p['label'] }}</div>
                                    <div class="h5 fw-bold mb-0 gt-num">
                                        {{ $p['nilai'] ?? '-' }}{{ $p['nilai'] !== null ? ' ' . $p['satuan'] : '' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="gt-weather-metrics">
                        @foreach ($metrikLain as $idx => $p)
                            <div class="gt-weather-metric" title="{{ $p['konteks'] }}">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="gt-weather-icon">@include('partials.icon', ['name' => $ikonMetrik[$idx] ?? 'cuaca', 'size' => 18])</span>
                                    <span class="small fw-semibold text-muted">{{ $p['label'] }}</span>
                                </div>
                                <div class="h5 fw-bold mb-0 gt-num gt-weather-metric-val" style="color: var(--gt-ink);">
                                    {{ $p['nilai'] }}
                                    @if ($p['satuan'] !== '')
                                        <span class="small fw-normal text-muted">{{ $p['satuan'] }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if (! empty($cuaca['prakiraan_jam']))
                    <div class="mt-3">
                        <div class="gt-label-micro mb-2">Prakiraan 24 Jam (Tiap 1 Jam)</div>
                        <div class="gt-weather-hourly" role="list" aria-label="Prakiraan cuaca 24 jam">
                            @foreach ($cuaca['prakiraan_jam'] as $jamItem)
                                <div class="gt-weather-hour-card" role="listitem">
                                    <div class="small text-muted gt-num">{{ $jamItem['jam'] }}</div>
                                    <div class="fw-bold gt-num" style="color: var(--gt-pine);">{{ $jamItem['suhu'] !== null ? round($jamItem['suhu']) . '°C' : '-' }}</div>
                                    <div class="small text-muted" style="font-size: 0.66rem; line-height: 1.2;">{{ $jamItem['kondisi'] }}</div>
                                    @if ($jamItem['peluang_hujan'] !== null)
                                        <div class="small gt-num" style="font-size: 0.66rem; color: var(--gt-info);">{{ $jamItem['peluang_hujan'] }}%</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (! empty($cuaca['prakiraan_harian']))
                    <div class="mt-3 pt-3 border-top">
                        <div class="gt-label-micro mb-2">Prakiraan 3 Hari Ke Depan</div>
                        <div class="d-flex flex-column gap-2">
                            @foreach ($cuaca['prakiraan_harian'] as $hariItem)
                                <div class="d-flex justify-content-between align-items-center gap-2 border rounded-3 px-3 py-2 bg-white small">
                                    <div>
                                        <div class="fw-semibold gt-num">{{ \Carbon\Carbon::parse($hariItem['tanggal'])->format('d-m-Y') }}</div>
                                        <div class="text-muted">{{ $hariItem['kondisi'] }}</div>
                                    </div>
                                    <div class="text-end gt-num">
                                        <div class="fw-bold" style="color: var(--gt-pine);">
                                            {{ $hariItem['suhu_min'] !== null ? round($hariItem['suhu_min']) : '-' }}° &ndash; {{ $hariItem['suhu_max'] !== null ? round($hariItem['suhu_max']) : '-' }}°C
                                        </div>
                                        @if ($hariItem['peluang_hujan'] !== null)
                                            <div class="text-muted">Hujan {{ $hariItem['peluang_hujan'] }}%</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                {{-- Weather Telemetry Strip: 4 Parameter Utama (2x2 rapi di kolom sempit) --}}
                <div class="gt-telemetry-grid is-2col mb-2" data-stagger="65">
                    @foreach ($cuaca['utama'] as $idx => $p)
                        <div class="gt-telemetry-cell" title="{{ $p['konteks'] }}">
                            <div class="d-flex align-items-center gap-2 text-muted small fw-semibold mb-1">
                                <span style="color: var(--gt-pine);">@include('partials.icon', ['name' => $ikonCuaca[$idx] ?? 'cuaca', 'size' => 16])</span>
                                <span>{{ $p['label'] }}</span>
                            </div>
                            <div class="gt-telemetry-value fs-5 mb-0">
                                {{ $p['nilai'] }}
                                @if ($p['satuan'] !== '')
                                    <span class="fs-6 fw-normal text-muted">{{ $p['satuan'] }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3 small text-muted pt-1">
                    @foreach ($cuaca['pendukung'] as $p)
                        <span>
                            {{ $p['label'] }}:
                            <strong class="gt-num text-body">{{ $p['nilai'] ?? '-' }}{{ $p['nilai'] !== null ? ' ' . $p['satuan'] : '' }}</strong>
                        </span>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>
