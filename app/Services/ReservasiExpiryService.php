<?php

namespace App\Services;

use App\Models\Reservasi;
use Illuminate\Support\Facades\DB;

class ReservasiExpiryService
{
    /**
     * Membersihkan reservasi kedaluwarsa (dokumen > 12 jam pasca penolakan ke-1 atau
     * pembayaran > 24 jam tanpa bukti menunggu_verifikasi/diterima).
     * Dijalankan di luar transaksi pemesanan baru; setiap reservasi diproses dalam transaksi singkat terpisah.
     */
    public function bersihkan(): int
    {
        $sekarang = now();
        $jumlahDibatalkan = 0;

        $kandidatDokumen = Reservasi::where('status', 'menunggu_verifikasi_dokumen')
            ->whereNotNull('batas_unggah_ulang_dokumen')
            ->where('batas_unggah_ulang_dokumen', '<=', $sekarang)
            ->whereDoesntHave('dokumen', fn ($q) => $q->where('status', 'menunggu_verifikasi'))
            ->pluck('id');

        foreach ($kandidatDokumen as $id) {
            if ($this->batalkanKedaluwarsa($id, 'menunggu_verifikasi_dokumen', 'dokumen_kedaluwarsa_12_jam')) {
                $jumlahDibatalkan++;
            }
        }

        $kandidatPembayaran = Reservasi::where('status', 'menunggu_pembayaran')
            ->whereNotNull('batas_pembayaran_at')
            ->where('batas_pembayaran_at', '<=', $sekarang)
            ->whereDoesntHave('pembayaran', fn ($q) => $q->whereIn('status', ['menunggu_verifikasi', 'diterima']))
            ->pluck('id');

        foreach ($kandidatPembayaran as $id) {
            if ($this->batalkanKedaluwarsa($id, 'menunggu_pembayaran', 'pembayaran_kedaluwarsa_24_jam')) {
                $jumlahDibatalkan++;
            }
        }

        return $jumlahDibatalkan;
    }

    private function batalkanKedaluwarsa(int $reservasiId, string $statusHarapan, string $alasan): bool
    {
        return DB::transaction(function () use ($reservasiId, $statusHarapan, $alasan) {
            $reservasi = Reservasi::whereKey($reservasiId)->lockForUpdate()->first();
            if (! $reservasi || $reservasi->status !== $statusHarapan || $reservasi->kuota_dikembalikan_at !== null) {
                return false;
            }

            if ($statusHarapan === 'menunggu_verifikasi_dokumen') {
                if (! $reservasi->batas_unggah_ulang_dokumen || $reservasi->batas_unggah_ulang_dokumen->gt(now())) {
                    return false;
                }
                if ($reservasi->dokumen()->where('status', 'menunggu_verifikasi')->exists()) {
                    return false;
                }
            } else {
                if (! $reservasi->batas_pembayaran_at || $reservasi->batas_pembayaran_at->gt(now())) {
                    return false;
                }
                if ($reservasi->pembayaran()->whereIn('status', ['menunggu_verifikasi', 'diterima'])->exists()) {
                    return false;
                }
                $reservasi->pembayaran()->where('status', 'menunggu_bukti')->update(['status' => 'kedaluwarsa']);
            }

            return app(KuotaService::class)->kembalikanKuota($reservasi, $alasan);
        });
    }
}
