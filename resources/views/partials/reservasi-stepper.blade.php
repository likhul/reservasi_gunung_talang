@php
    $pakaiDokumen = $reservasi->dokumen->isNotEmpty() || $reservasi->status === 'menunggu_verifikasi_dokumen';
    $tahap = ['Pengajuan'];
    if ($pakaiDokumen) {
        $tahap[] = 'Verifikasi Dokumen';
    }
    $tahap = array_merge($tahap, ['Pembayaran', 'Lunas', 'Pendakian Aktif', 'Selesai']);

    $indeksAktif = match ($reservasi->status) {
        'menunggu_verifikasi_dokumen' => 1,
        'menunggu_pembayaran' => $pakaiDokumen ? 2 : 1,
        'lunas', 'menunggu_persetujuan_pembatalan' => $pakaiDokumen ? 3 : 2,
        'pendakian_aktif' => $pakaiDokumen ? 4 : 3,
        'selesai' => $pakaiDokumen ? 5 : 4,
        default => -1,
    };
@endphp

<div class="gt-stepper mb-4" aria-label="Tahap perjalanan reservasi">
    @foreach ($tahap as $idx => $label)
        @php
            $kelas = '';
            if ($reservasi->status === 'dibatalkan') {
                $kelas = $idx === 0 ? 'is-done' : '';
            } elseif ($idx < $indeksAktif) {
                $kelas = 'is-done';
            } elseif ($idx === $indeksAktif) {
                $kelas = $reservasi->status === 'menunggu_persetujuan_pembatalan' ? 'is-warning' : 'is-current';
            }
        @endphp
        <div class="gt-step {{ $kelas }}">
            <span class="gt-step-dot" aria-hidden="true"></span>
            <span>{{ $label }}</span>
        </div>
    @endforeach

    @if ($reservasi->status === 'menunggu_persetujuan_pembatalan')
        <div class="gt-step is-warning ms-auto">
            <span class="gt-step-dot" aria-hidden="true"></span>
            <span>Menunggu Persetujuan Pembatalan</span>
        </div>
    @elseif ($reservasi->status === 'dibatalkan')
        <div class="gt-step is-danger ms-auto">
            <span class="gt-step-dot" aria-hidden="true"></span>
            <span>Dibatalkan</span>
        </div>
    @endif
</div>
