@extends('layouts.petugas')

@section('title', 'Rekap Statistik Kunjungan')

@section('content')
    <h1 class="h4 fw-bold mb-3">Rekap Statistik Kunjungan Pendakian</h1>

    <form method="GET" action="{{ route('petugas.statistik.index') }}" class="row g-2 align-items-end mb-4">
        <div class="col-6 col-md-3">
            <label for="tanggal_mulai" class="form-label small mb-1">Tanggal mulai</label>
            <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $tanggalMulai }}"
                class="form-control form-control-sm @error('tanggal_mulai') is-invalid @enderror">
            @error('tanggal_mulai')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-md-3">
            <label for="tanggal_selesai" class="form-label small mb-1">Tanggal selesai</label>
            <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $tanggalSelesai }}"
                class="form-control form-control-sm @error('tanggal_selesai') is-invalid @enderror">
            @error('tanggal_selesai')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-auto">
            <button type="submit" class="btn btn-primary btn-sm w-100">Tampilkan</button>
        </div>
    </form>

    <div class="card d-none d-md-block">
        <div class="card-header bg-white fw-semibold gt-num">
            Ringkasan Kunjungan Periode {{ \Carbon\Carbon::parse($tanggalMulai)->format('d-m-Y') }} s.d. {{ \Carbon\Carbon::parse($tanggalSelesai)->format('d-m-Y') }}
        </div>
        <div class="table-responsive">
            <table class="table gt-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Jalur Pendakian</th>
                        <th>Reservasi Non-Batal</th>
                        <th>Pendaki Terdaftar</th>
                        <th>Pendaki Aktual Hadir</th>
                        <th>Reservasi Selesai</th>
                        <th>Reservasi Dibatalkan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ringkasan as $baris)
                        <tr>
                            <td class="fw-semibold">{{ $baris['jalur']->nama_jalur }}</td>
                            <td class="gt-num">{{ $baris['total_reservasi'] }}</td>
                            <td class="gt-num">{{ $baris['total_pendaki_terdaftar'] }}</td>
                            <td class="gt-num">{{ $baris['total_pendaki_hadir'] }}</td>
                            <td class="gt-num">{{ $baris['total_selesai'] }}</td>
                            <td class="gt-num">{{ $baris['total_dibatalkan'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
                @if ($ringkasan->count() > 1)
                    <tfoot class="table-light fw-semibold">
                        <tr>
                            <td>Total Kedua Jalur</td>
                            <td class="gt-num">{{ $total['total_reservasi'] }}</td>
                            <td class="gt-num">{{ $total['total_pendaki_terdaftar'] }}</td>
                            <td class="gt-num">{{ $total['total_pendaki_hadir'] }}</td>
                            <td class="gt-num">{{ $total['total_selesai'] }}</td>
                            <td class="gt-num">{{ $total['total_dibatalkan'] }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Mobile: Kartu ringkasan per jalur tanpa scroll horizontal --}}
    <div class="d-md-none d-flex flex-column gap-2">
        @foreach ($ringkasan as $baris)
            <div class="gt-adaptive-item">
                <div class="fw-bold mb-2">Jalur {{ $baris['jalur']->nama_jalur }}</div>
                <div class="row g-2 small">
                    <div class="col-6">Non-Batal: <strong class="gt-num">{{ $baris['total_reservasi'] }}</strong></div>
                    <div class="col-6">Terdaftar: <strong class="gt-num">{{ $baris['total_pendaki_terdaftar'] }}</strong></div>
                    <div class="col-6">Aktual Hadir: <strong class="gt-num">{{ $baris['total_pendaki_hadir'] }}</strong></div>
                    <div class="col-6">Selesai: <strong class="gt-num">{{ $baris['total_selesai'] }}</strong></div>
                    <div class="col-12 text-muted">Dibatalkan: <strong class="gt-num">{{ $baris['total_dibatalkan'] }}</strong></div>
                </div>
            </div>
        @endforeach
        @if ($ringkasan->count() > 1)
            <div class="gt-adaptive-item" style="background-color: var(--gt-sage-soft);">
                <div class="fw-bold mb-2" style="color: var(--gt-pine);">Total Kedua Jalur</div>
                <div class="row g-2 small">
                    <div class="col-6">Non-Batal: <strong class="gt-num">{{ $total['total_reservasi'] }}</strong></div>
                    <div class="col-6">Terdaftar: <strong class="gt-num">{{ $total['total_pendaki_terdaftar'] }}</strong></div>
                    <div class="col-6">Aktual Hadir: <strong class="gt-num">{{ $total['total_pendaki_hadir'] }}</strong></div>
                    <div class="col-6">Selesai: <strong class="gt-num">{{ $total['total_selesai'] }}</strong></div>
                    <div class="col-12 text-muted">Dibatalkan: <strong class="gt-num">{{ $total['total_dibatalkan'] }}</strong></div>
                </div>
            </div>
        @endif
    </div>
@endsection
