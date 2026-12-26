@extends('layouts.petugas')

@section('title', 'Cuaca Manual')

@section('content')
    <h1 class="h4 fw-bold mb-1">Informasi Cuaca Manual</h1>
    <p class="text-muted small mb-3">Cadangan saat data otomatis gagal (maks. 1 aktif, 6 jam).</p>

    <div class="card mb-4">
        <div class="card-header bg-white fw-semibold">{{ $aktif ? 'Informasi manual aktif' : 'Buat informasi manual' }}</div>
        <div class="card-body">
            @if ($aktif)
                <p class="small text-muted gt-num">Berlaku sampai {{ $aktif->berlaku_sampai->format('d-m-Y H:i') }} WIB.</p>
            @endif
            <form method="POST" action="{{ $aktif ? route('petugas.cuaca.update', $aktif) : route('petugas.cuaca.store') }}">
                @csrf
                @if ($aktif) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="kategori" class="form-label">Kategori</label>
                        <select id="kategori" name="kategori" class="form-select @error('kategori') is-invalid @enderror" required>
                            @foreach (['Normal', 'Waspada', 'Peringatan'] as $k)
                                <option value="{{ $k }}" @selected(old('kategori', $aktif?->kategori) === $k)>{{ $k }}</option>
                            @endforeach
                        </select>
                        @error('kategori')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label for="durasi_jam" class="form-label">Durasi (jam, maks. 6)</label>
                        <input type="number" id="durasi_jam" name="durasi_jam" min="1" max="6" value="{{ old('durasi_jam', 6) }}" class="form-control @error('durasi_jam') is-invalid @enderror" required>
                        @error('durasi_jam')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="keterangan" class="form-label">Keterangan kondisi</label>
                        <textarea id="keterangan" name="keterangan" rows="3" maxlength="1000" class="form-control @error('keterangan') is-invalid @enderror" required>{{ old('keterangan', $aktif?->keterangan) }}</textarea>
                        @error('keterangan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-3">{{ $aktif ? 'Perbarui' : 'Simpan' }}</button>
            </form>
            @if ($aktif)
                <form method="POST" action="{{ route('petugas.cuaca.akhiri', $aktif) }}" class="mt-2"
                    data-confirm="Akhiri informasi cuaca manual ini lebih awal?"
                    data-confirm-title="Akhiri Cuaca Manual"
                    data-confirm-btn="Ya, Akhiri Sekarang"
                    data-confirm-variant="danger">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">Akhiri lebih awal</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white fw-semibold">Riwayat Perubahan Cuaca Manual</div>
        <div class="card-body">
            @if ($riwayat->isEmpty())
                @include('partials.empty-state', [
                    'judul' => 'Belum ada riwayat perubahan',
                    'pesan' => 'Riwayat pembuatan, pembaruan, dan pengakhiran cuaca manual akan tercatat di sini.',
                ])
            @else
                <ol class="gt-timeline mb-0">
                    @foreach ($riwayat as $r)
                        <li class="gt-timeline-item">
                            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-1">
                                <span class="fw-semibold small">{{ str_replace('_', ' ', $r->aksi) }}</span>
                                <span class="small text-muted gt-num">{{ $r->waktu_aksi->format('d-m-Y H:i') }} WIB</span>
                            </div>
                            <div class="small mt-1">
                                Kategori: {{ $r->kategori_sebelum ?? '-' }} &rarr; <strong>{{ $r->kategori_sesudah ?? '-' }}</strong>
                                &middot; Pelaku: {{ $r->aktor?->nama ?? 'Sistem' }}
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>
@endsection
