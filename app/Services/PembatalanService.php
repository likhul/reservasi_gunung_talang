<?php

namespace App\Services;

use App\Models\PengajuanPembatalan;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PembatalanService
{
    public function __construct(private KuotaService $kuota) {}

    public function ajukan(Reservasi $reservasi, User $ketua, ?string $alasan = null): PengajuanPembatalan
    {
        return DB::transaction(function () use ($reservasi, $ketua, $alasan) {
            $reservasi = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $ketua->isPetugas() && $reservasi->pendaki_id === $ketua->id, 403, 'Hanya ketua kelompok yang boleh membatalkan reservasi.');

            $sekarang = now();

            if (in_array($reservasi->status, ['menunggu_verifikasi_dokumen', 'menunggu_pembayaran'], true)) {
                $pengajuan = $reservasi->pengajuanPembatalan()->create([
                    'diajukan_oleh' => $ketua->id,
                    'jenis' => 'langsung_belum_lunas',
                    'alasan_pengajuan' => $alasan,
                    'status' => 'selesai_otomatis',
                    'diajukan_at' => $sekarang,
                    'diputuskan_at' => $sekarang,
                ]);

                $this->kuota->kembalikanKuota($reservasi, 'dibatalkan_ketua');

                return $pengajuan;
            }

            if ($reservasi->status === 'lunas') {
                $pengajuan = $reservasi->pengajuanPembatalan()->create([
                    'diajukan_oleh' => $ketua->id,
                    'jenis' => 'permohonan_lunas',
                    'alasan_pengajuan' => $alasan,
                    'status' => 'menunggu_persetujuan',
                    'diajukan_at' => $sekarang,
                ]);

                // Kuota tetap ditahan hingga petugas jalur naik menyetujui pembatalan.
                $reservasi->update(['status' => 'menunggu_persetujuan_pembatalan']);

                return $pengajuan;
            }

            throw ValidationException::withMessages([
                'pembatalan' => 'Reservasi tidak dapat dibatalkan pada status saat ini.',
            ]);
        });
    }

    public function tarik(Reservasi $reservasi, User $ketua): PengajuanPembatalan
    {
        return DB::transaction(function () use ($reservasi, $ketua) {
            $reservasi = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $ketua->isPetugas() && $reservasi->pendaki_id === $ketua->id, 403, 'Hanya ketua kelompok yang boleh menarik permohonan pembatalan.');

            if ($reservasi->status !== 'menunggu_persetujuan_pembatalan') {
                throw ValidationException::withMessages([
                    'pembatalan' => 'Tidak ada permohonan pembatalan yang dapat ditarik.',
                ]);
            }

            $pengajuan = $reservasi->pengajuanPembatalan()
                ->where('status', 'menunggu_persetujuan')
                ->latest('id')
                ->firstOrFail();

            $pengajuan->update([
                'status' => 'ditarik_ketua',
                'ditarik_at' => now(),
            ]);

            $reservasi->update(['status' => 'lunas']);

            return $pengajuan;
        });
    }

    public function putuskan(Reservasi $reservasi, User $petugas, bool $setuju, ?string $catatan = null): PengajuanPembatalan
    {
        return DB::transaction(function () use ($reservasi, $petugas, $setuju, $catatan) {
            $reservasi = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            abort_unless($petugas->isPetugas() && $petugas->jalur_id === $reservasi->jalur_naik_id, 403, 'Hanya petugas jalur naik yang dapat memutuskan pembatalan ini.');

            if ($reservasi->status !== 'menunggu_persetujuan_pembatalan') {
                throw ValidationException::withMessages([
                    'keputusan' => 'Reservasi ini tidak sedang menunggu persetujuan pembatalan.',
                ]);
            }

            $pengajuan = $reservasi->pengajuanPembatalan()
                ->where('status', 'menunggu_persetujuan')
                ->latest('id')
                ->firstOrFail();

            $pengajuan->update([
                'status' => $setuju ? 'disetujui' : 'ditolak',
                'diputuskan_oleh' => $petugas->id,
                'catatan_keputusan' => $catatan,
                'diputuskan_at' => now(),
            ]);

            if ($setuju) {
                // Pengembalian kuota anti-ganda; pengembalian uang berada di luar sistem.
                $this->kuota->kembalikanKuota($reservasi, 'dibatalkan_ketua');
            } else {
                $reservasi->update(['status' => 'lunas']);
            }

            return $pengajuan;
        });
    }
}
