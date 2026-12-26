<?php

namespace App\Services;

use App\Models\AnggotaPendakian;
use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\Reservasi;
use App\Models\User;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class KuotaService
{
    private const HURUF_KODE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private AturanRombonganService $aturanRombongan,
        private ReservasiExpiryService $expiry,
    ) {}

    public function ubahKuotaDefault(Jalur $jalur, int $kuotaBaru): Jalur
    {
        return DB::transaction(function () use ($jalur, $kuotaBaru) {
            $jalur = Jalur::whereKey($jalur->id)->lockForUpdate()->firstOrFail();

            $bentrok = KuotaHarian::where('jalur_id', $jalur->id)
                ->whereNull('kuota_maksimal')
                ->whereDate('tanggal', '>=', today())
                ->where('kuota_terpakai', '>', $kuotaBaru)
                ->orderBy('tanggal')
                ->lockForUpdate()
                ->first();

            if ($bentrok) {
                throw ValidationException::withMessages([
                    'kuota_maksimal_per_hari' => "Kuota default baru ({$kuotaBaru}) lebih kecil dari kuota terpakai pada {$bentrok->tanggal->format('d-m-Y')} ({$bentrok->kuota_terpakai}).",
                ]);
            }

            $jalur->update(['kuota_maksimal_per_hari' => $kuotaBaru]);

            return $jalur;
        });
    }

    public function ubahKuotaTanggal(
        Jalur $jalur,
        CarbonInterface $tanggalMulai,
        CarbonInterface $tanggalSelesai,
        ?int $kuotaMaksimal,
    ): int {
        return DB::transaction(function () use ($jalur, $tanggalMulai, $tanggalSelesai, $kuotaMaksimal) {
            $jalur = Jalur::whereKey($jalur->id)->lockForUpdate()->firstOrFail();
            $diubah = 0;

            foreach (CarbonPeriod::create($tanggalMulai->toDateString(), $tanggalSelesai->toDateString()) as $tgl) {
                $tanggalStr = $tgl->toDateString();
                $kuota = $this->kunciKuotaHarian($jalur->id, $tanggalStr);
                $efektif = $kuotaMaksimal ?? $jalur->kuota_maksimal_per_hari;

                if ($efektif < $kuota->kuota_terpakai) {
                    throw ValidationException::withMessages([
                        'kuota_maksimal' => "Kuota baru ({$efektif}) pada tanggal {$tgl->format('d-m-Y')} lebih kecil dari kuota yang sudah terpakai ({$kuota->kuota_terpakai}).",
                    ]);
                }

                $kuota->update(['kuota_maksimal' => $kuotaMaksimal]);
                $diubah++;
            }

            return $diubah;
        });
    }

    /**
     * Mengajukan reservasi baru secara atomik dengan penguncian kanonis:
     * users (urut id) -> kuota_harian.
     *
     * @param  array{jalur_naik_id: int|string, jalur_turun_id: int|string, tanggal_pendakian: string, anggota_kode_unik?: array<int, string|null>}  $data
     */
    public function pesan(User $ketua, array $data, ?UploadedFile $fileAktaNikah = null): Reservasi
    {
        $hasil = $this->aturanRombongan->resolveAnggota($ketua, $data['anggota_kode_unik'] ?? []);
        $anggota = $hasil['anggota'];
        $wajibAkta = $hasil['wajib_akta_nikah'];

        if ($wajibAkta && ! $fileAktaNikah) {
            throw ValidationException::withMessages([
                'file_akta_nikah' => 'Akta nikah wajib diunggah untuk rombongan tepat 2 orang dengan jenis kelamin berbeda.',
            ]);
        }

        // Jalankan pembersihan kedaluwarsa di luar dan sebelum transaksi pemesanan agar tidak memicu deadlock.
        $this->expiry->bersihkan();

        $pathAkta = null;
        try {
            return DB::transaction(function () use ($ketua, $data, $anggota, $wajibAkta, $fileAktaNikah, &$pathAkta) {
                $memberIds = $anggota->pluck('id')->sort()->values()->all();
                $tanggal = $data['tanggal_pendakian'];
                $jalurNaik = Jalur::whereKey((int) $data['jalur_naik_id'])->lockForUpdate()->firstOrFail();
                if ($jalurNaik->status_operasional === 'tutup_sementara') {
                    throw ValidationException::withMessages([
                        'jalur_naik_id' => "Jalur {$jalurNaik->nama_jalur} sedang ditutup sementara. Silakan pilih jalur lain atau pantau pengumuman pos.",
                    ]);
                }
                $jalurTurunId = (int) $data['jalur_turun_id'];
                $jumlahPendaki = $anggota->count();

                // 1. Kunci baris users kandidat anggota terurut naik id.
                User::whereIn('id', $memberIds)->orderBy('id')->lockForUpdate()->get();

                // 2. Cegah reservasi aktif ganda pada tanggal yang sama lintas jalur.
                $bentrok = AnggotaPendakian::query()
                    ->whereIn('anggota_pendakian.user_id', $memberIds)
                    ->whereHas('reservasi', fn ($q) => $q
                        ->whereDate('tanggal_pendakian', $tanggal)
                        ->whereIn('status', Reservasi::STATUS_AKTIF))
                    ->with('user')
                    ->first();

                if ($bentrok) {
                    throw ValidationException::withMessages([
                        'tanggal_pendakian' => "Pendaki {$bentrok->user->nama} ({$bentrok->user->kode_unik}) sudah terdaftar pada reservasi aktif lain pada tanggal tersebut.",
                    ]);
                }

                // 3. Buat/kunci baris kuota_harian secara atomik lalu periksa sisa kuota efektif.
                $kuota = $this->kunciKuotaHarian($jalurNaik->id, $tanggal);
                $kuotaEfektif = $kuota->kuota_maksimal ?? $jalurNaik->kuota_maksimal_per_hari;

                if ($kuota->kuota_terpakai + $jumlahPendaki > $kuotaEfektif) {
                    $sisa = max(0, $kuotaEfektif - $kuota->kuota_terpakai);
                    throw ValidationException::withMessages([
                        'tanggal_pendakian' => "Kuota jalur {$jalurNaik->nama_jalur} pada tanggal tersebut tidak mencukupi (sisa {$sisa}, dibutuhkan {$jumlahPendaki}).",
                    ]);
                }

                // 4. Simpan berkas privat (disk local -> storage/app/private) bila wajib akta nikah.
                if ($wajibAkta && $fileAktaNikah) {
                    $pathAkta = app(KompresiGambarService::class)->simpanPrivat($fileAktaNikah, 'akta-nikah');
                }

                $sekarang = now();
                $batasBayar = $wajibAkta ? null : $sekarang->copy()->addHours(24);

                $reservasi = Reservasi::create([
                    'pendaki_id' => $ketua->id,
                    'jalur_naik_id' => $jalurNaik->id,
                    'jalur_turun_id' => $jalurTurunId,
                    'tanggal_pendakian' => $tanggal,
                    'jumlah_pendaki' => $jumlahPendaki,
                    'kode_bayar' => $wajibAkta ? null : $this->buatKodeBayar(),
                    'status' => $wajibAkta ? 'menunggu_verifikasi_dokumen' : 'menunggu_pembayaran',
                    'file_akta_nikah' => $pathAkta,
                    'dokumen_masuk_antrean_at' => $wajibAkta ? $sekarang : null,
                    'batas_pembayaran_at' => $batasBayar,
                ]);

                foreach ($anggota as $user) {
                    $reservasi->anggota()->create([
                        'user_id' => $user->id,
                        'nama' => $user->nama,
                        'jenis_kelamin' => $user->jenis_kelamin,
                        'kode_unik' => $user->kode_unik,
                        'is_ketua_kelompok' => $user->id === $ketua->id,
                    ]);
                }

                if ($wajibAkta) {
                    $reservasi->dokumen()->create([
                        'percobaan_ke' => 1,
                        'file_akta_nikah' => $pathAkta,
                        'status' => 'menunggu_verifikasi',
                        'masuk_antrean_at' => $sekarang,
                    ]);
                } else {
                    $reservasi->pembayaran()->create([
                        'status' => 'menunggu_bukti',
                        'batas_waktu' => $batasBayar,
                    ]);
                }

                $kuota->kuota_terpakai += $jumlahPendaki;
                $kuota->save();

                return $reservasi;
            });
        } catch (Throwable $e) {
            if ($pathAkta) {
                Storage::disk('local')->delete($pathAkta);
            }
            throw $e;
        }
    }

    private function kunciKuotaHarian(int $jalurId, string $tanggal): KuotaHarian
    {
        $kuota = KuotaHarian::where('jalur_id', $jalurId)
            ->whereDate('tanggal', $tanggal)
            ->lockForUpdate()
            ->first();

        if ($kuota) {
            return $kuota;
        }

        $sekarang = now();
        DB::table('kuota_harian')->insertOrIgnore([
            'jalur_id' => $jalurId,
            'tanggal' => $tanggal,
            'kuota_terpakai' => 0,
            'kuota_maksimal' => null,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        return KuotaHarian::where('jalur_id', $jalurId)
            ->whereDate('tanggal', $tanggal)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Mengembalikan seluruh sisa kuota ditahan milik reservasi secara atomik & idempoten (anti-ganda).
     * Urutan lock kanonis: reservasi -> kuota_harian.
     */
    public function kembalikanKuota(Reservasi $reservasi, string $alasanPembatalan): bool
    {
        return DB::transaction(function () use ($reservasi, $alasanPembatalan) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->first();
            if (! $terkunci || $terkunci->status === 'dibatalkan' || $terkunci->kuota_dikembalikan_at !== null) {
                return false;
            }

            $sisaKuota = max(0, $terkunci->jumlah_pendaki - $terkunci->kuota_dikembalikan_jumlah);
            if ($sisaKuota > 0) {
                $kuota = KuotaHarian::where('jalur_id', $terkunci->jalur_naik_id)
                    ->whereDate('tanggal', $terkunci->tanggal_pendakian)
                    ->lockForUpdate()
                    ->first();

                if ($kuota) {
                    $kuota->kuota_terpakai = max(0, $kuota->kuota_terpakai - $sisaKuota);
                    $kuota->save();
                }
            }

            $terkunci->update([
                'status' => 'dibatalkan',
                'alasan_pembatalan' => $alasanPembatalan,
                'kuota_dikembalikan_jumlah' => $terkunci->jumlah_pendaki,
                'kuota_dikembalikan_at' => now(),
            ]);

            return true;
        });
    }

    /**
     * Mengembalikan tepat 1 slot kuota secara parsial setelah petugas jalur naik mengonfirmasi
     * anggota berstatus tidak_hadir (checkin_at === null) benar-benar tidak mengikuti pendakian.
     * Urutan lock kanonis: reservasi -> anggota_pendakian -> kuota_harian.
     */
    public function kembalikanKuotaParsialAnggota(Reservasi $reservasi, AnggotaPendakian $anggota, User $petugas): bool
    {
        return DB::transaction(function () use ($reservasi, $anggota, $petugas) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            abort_unless(
                $petugas->isPetugas() && $petugas->jalur_id === $terkunci->jalur_naik_id,
                403,
                'Hanya petugas jalur naik yang dapat mengonfirmasi pengembalian kuota parsial.'
            );

            $anggotaTerkunci = AnggotaPendakian::whereKey($anggota->id)
                ->where('reservasi_id', $terkunci->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($anggotaTerkunci->checkin_at !== null || $anggotaTerkunci->status_kehadiran !== 'tidak_hadir') {
                throw ValidationException::withMessages([
                    'anggota' => 'Pengembalian kuota parsial hanya berlaku untuk anggota berstatus tidak hadir yang belum pernah check-in.',
                ]);
            }

            // Guard anti-ganda: pemanggilan berulang bersifat idempoten.
            if (
                $anggotaTerkunci->kuota_dikembalikan_at !== null
                || $terkunci->kuota_dikembalikan_at !== null
                || $terkunci->kuota_dikembalikan_jumlah >= $terkunci->jumlah_pendaki
            ) {
                return false;
            }

            $kuota = KuotaHarian::where('jalur_id', $terkunci->jalur_naik_id)
                ->whereDate('tanggal', $terkunci->tanggal_pendakian)
                ->lockForUpdate()
                ->first();

            if ($kuota) {
                $kuota->kuota_terpakai = max(0, $kuota->kuota_terpakai - 1);
                $kuota->save();
            }

            $anggotaTerkunci->update(['kuota_dikembalikan_at' => now()]);
            $terkunci->update(['kuota_dikembalikan_jumlah' => $terkunci->kuota_dikembalikan_jumlah + 1]);

            return true;
        });
    }

    public function buatKodeBayar(): string
    {
        do {
            $kode = 'BYR-';
            for ($i = 0; $i < 8; $i++) {
                $kode .= self::HURUF_KODE[random_int(0, strlen(self::HURUF_KODE) - 1)];
            }
        } while (Reservasi::where('kode_bayar', $kode)->exists());

        return $kode;
    }

    public function buatKodePemesanan(): string
    {
        do {
            $kode = 'PMS-';
            for ($i = 0; $i < 8; $i++) {
                $kode .= self::HURUF_KODE[random_int(0, strlen(self::HURUF_KODE) - 1)];
            }
        } while (Reservasi::where('kode_pemesanan', $kode)->exists());

        return $kode;
    }
}
