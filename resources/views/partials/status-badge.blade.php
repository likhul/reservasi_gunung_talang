@php
    $nilai = (string) ($status ?? '');
    $teks = $label ?? ($nilai !== '' ? str_replace('_', ' ', $nilai) : '-');
    $jenisBadge = $jenis ?? null;
    $kelasTambahan = $class ?? '';

    if ($jenisBadge === 'cuaca_manual') {
        $kelas = match ($nilai) {
            'Normal' => 'gt-badge-positif',
            'Waspada' => 'gt-badge-menunggu',
            'Peringatan' => 'gt-badge-darurat',
            default => 'gt-badge-netral',
        };
    } else {
        $kelas = match ($nilai) {
            'lunas', 'diterima', 'disetujui', 'hadir', 'sudah_checkout',
            'terverifikasi_berangkat', 'patuh', 'selesai' => 'gt-badge-positif',
            'menunggu_verifikasi_dokumen', 'menunggu_pembayaran',
            'menunggu_persetujuan_pembatalan', 'menunggu_bukti',
            'menunggu_verifikasi', 'menunggu_persetujuan',
            'ada_selisih', 'ditangani' => 'gt-badge-menunggu',
            'pendakian_aktif', 'diisi' => 'gt-badge-aktif',
            'baru' => 'gt-badge-darurat',
            'ditolak', 'dibatalkan', 'kedaluwarsa' => 'gt-badge-kritis',
            default => 'gt-badge-netral',
        };
    }
@endphp

<span class="gt-badge {{ $kelas }} {{ $kelasTambahan }}">{{ $teks }}</span>
