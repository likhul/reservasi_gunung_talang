<?php

namespace App\Services;

use App\Models\LaporanDarurat;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SosService
{
    public const STATUS_AKTIF = ['baru', 'diterima', 'ditangani'];

    /**
     * Mengirim laporan SOS baru atau memperbarui laporan aktif milik anggota yang sama pada reservasi terkait.
     *
     * @return array{laporan: LaporanDarurat, baru: bool}
     */
    public function kirimAtauPerbarui(Reservasi $reservasi, User $pelapor, array $data): array
    {
        return DB::transaction(function () use ($reservasi, $pelapor, $data) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();

            $anggota = $terkunci->anggota()->where('user_id', $pelapor->id)->lockForUpdate()->first();
            abort_unless(! $pelapor->isPetugas() && $anggota !== null, 403, 'Hanya ketua atau anggota rombongan terdaftar yang dapat mengirim SOS.');

            if ($terkunci->status !== 'pendakian_aktif') {
                throw ValidationException::withMessages([
                    'sos' => 'Pelaporan darurat (SOS) hanya tersedia saat status reservasi adalah pendakian aktif.',
                ]);
            }

            if ($anggota->status_kehadiran !== 'hadir') {
                throw ValidationException::withMessages([
                    'sos' => 'Pelaporan darurat (SOS) hanya dapat dikirim oleh anggota rombongan yang berstatus hadir.',
                ]);
            }

            $lat = isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : null;
            $lng = isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : null;
            $akurasi = isset($data['akurasi']) && $data['akurasi'] !== '' ? (float) $data['akurasi'] : null;
            $posisiManual = isset($data['posisi_manual']) ? trim((string) $data['posisi_manual']) : '';

            if (($lat === null || $lng === null) && $posisiManual === '') {
                throw ValidationException::withMessages([
                    'posisi_manual' => 'Posisi manual wajib diisi apabila koordinat GPS tidak tersedia.',
                ]);
            }

            $aktif = LaporanDarurat::where('reservasi_id', $terkunci->id)
                ->where('pelapor_id', $pelapor->id)
                ->whereIn('status', self::STATUS_AKTIF)
                ->lockForUpdate()
                ->first();

            $sekarang = now();

            if ($aktif) {
                // Satu anggota maksimal 1 SOS aktif per insiden: pengiriman lanjutan memperbarui laporan yang sama.
                $aktif->update([
                    'jenis_kejadian' => $data['jenis_kejadian'],
                    'keterangan' => $data['keterangan'],
                    'jumlah_korban' => (int) $data['jumlah_korban'],
                    'latitude' => $lat ?? $aktif->latitude,
                    'longitude' => $lng ?? $aktif->longitude,
                    'akurasi' => $akurasi ?? $aktif->akurasi,
                    'posisi_manual' => $posisiManual !== '' ? $posisiManual : $aktif->posisi_manual,
                ]);

                $aktif->riwayat()->create([
                    'aktor_id' => $pelapor->id,
                    'aksi' => 'pembaruan_pelapor',
                    'status_sebelum' => $aktif->status,
                    'status_sesudah' => $aktif->status,
                    'catatan' => $data['keterangan'],
                    'waktu_aksi' => $sekarang,
                ]);

                return ['laporan' => $aktif, 'baru' => false];
            }

            $laporan = LaporanDarurat::create([
                'reservasi_id' => $terkunci->id,
                'pelapor_id' => $pelapor->id,
                'jenis_kejadian' => $data['jenis_kejadian'],
                'keterangan' => $data['keterangan'],
                'jumlah_korban' => (int) $data['jumlah_korban'],
                'latitude' => $lat,
                'longitude' => $lng,
                'akurasi' => $akurasi,
                'posisi_manual' => $posisiManual !== '' ? $posisiManual : null,
                'status' => 'baru',
                'is_tidak_sengaja' => false,
                'waktu_lapor' => $sekarang,
            ]);

            $laporan->riwayat()->create([
                'aktor_id' => $pelapor->id,
                'aksi' => 'kirim',
                'status_sebelum' => null,
                'status_sesudah' => 'baru',
                'catatan' => $data['keterangan'],
                'waktu_aksi' => $sekarang,
            ]);

            return ['laporan' => $laporan, 'baru' => true];
        });
    }

    public function tandaiTidakSengaja(LaporanDarurat $laporan, User $pelapor, ?string $alasan = null): LaporanDarurat
    {
        return DB::transaction(function () use ($laporan, $pelapor, $alasan) {
            $terkunci = LaporanDarurat::whereKey($laporan->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $pelapor->isPetugas() && $terkunci->pelapor_id === $pelapor->id, 403, 'Anda tidak berhak menandai laporan SOS ini.');

            if (! in_array($terkunci->status, self::STATUS_AKTIF, true)) {
                throw ValidationException::withMessages([
                    'alasan' => 'Laporan yang sudah selesai tidak dapat ditandai ulang oleh pelapor.',
                ]);
            }

            $terkunci->update(['is_tidak_sengaja' => true]);

            $terkunci->riwayat()->create([
                'aktor_id' => $pelapor->id,
                'aksi' => 'tandai_tidak_sengaja',
                'status_sebelum' => $terkunci->status,
                'status_sesudah' => $terkunci->status,
                'catatan' => trim((string) $alasan) !== '' ? trim((string) $alasan) : 'Pelapor menandai laporan dikirim tidak sengaja.',
                'waktu_aksi' => now(),
            ]);

            return $terkunci;
        });
    }

    /**
     * Perubahan status oleh petugas basecamp mana pun (lintas kedua jalur).
     * Transisi ke `selesai` wajib catatan_penanganan; `selesai` -> `ditangani` (buka_kembali) wajib alasan.
     */
    public function ubahStatusPetugas(
        LaporanDarurat $laporan,
        User $petugas,
        string $statusBaru,
        ?string $catatan = null,
    ): LaporanDarurat {
        return DB::transaction(function () use ($laporan, $petugas, $statusBaru, $catatan) {
            abort_unless($petugas->isPetugas(), 403, 'Hanya petugas pos yang berhak menangani laporan SOS.');

            $terkunci = LaporanDarurat::whereKey($laporan->id)->lockForUpdate()->firstOrFail();
            $statusSebelum = $terkunci->status;
            $catatanBersih = trim((string) $catatan);

            $bukaKembali = $statusSebelum === 'selesai' && $statusBaru === 'ditangani';

            if ($statusSebelum === 'selesai' && ! $bukaKembali) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan yang sudah selesai hanya dapat dibuka kembali ke status ditangani.',
                ]);
            }

            if ($statusBaru === 'selesai' && $catatanBersih === '') {
                throw ValidationException::withMessages([
                    'catatan_penanganan' => 'Catatan penanganan wajib diisi sebelum menyelesaikan laporan SOS.',
                ]);
            }

            if ($bukaKembali && $catatanBersih === '') {
                throw ValidationException::withMessages([
                    'catatan_penanganan' => 'Alasan wajib diisi untuk membuka kembali laporan SOS yang sudah selesai.',
                ]);
            }

            $sekarang = now();
            $atribut = [
                'status' => $statusBaru,
                'ditangani_oleh' => $petugas->id,
            ];

            if ($terkunci->direspon_pertama_at === null) {
                $atribut['direspon_pertama_at'] = $sekarang;
            }

            if ($statusBaru === 'selesai') {
                $atribut['selesai_at'] = $sekarang;
                $atribut['catatan_penanganan'] = $catatanBersih;
            } elseif ($bukaKembali) {
                $atribut['selesai_at'] = null;
            } elseif ($catatanBersih !== '') {
                $atribut['catatan_penanganan'] = $catatanBersih;
            }

            $terkunci->update($atribut);

            $aksi = match (true) {
                $bukaKembali => 'buka_kembali',
                $statusBaru === 'diterima' => 'terima',
                $statusBaru === 'ditangani' => 'tangani',
                default => 'selesai',
            };

            $terkunci->riwayat()->create([
                'aktor_id' => $petugas->id,
                'aksi' => $aksi,
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => $statusBaru,
                'catatan' => $catatanBersih !== '' ? $catatanBersih : null,
                'waktu_aksi' => $sekarang,
            ]);

            return $terkunci;
        });
    }

    /**
     * Ringkasan read-only untuk polling dashboard kedua basecamp (15-30 detik).
     * Tidak pernah mengubah status atau membuat catatan duplikat.
     */
    public function ringkasanPolling(): array
    {
        $sekarang = now();
        $aktif = LaporanDarurat::with(['reservasi.jalurNaik', 'pelapor', 'ditanganiOleh'])
            ->whereIn('status', self::STATUS_AKTIF)
            ->orderBy('waktu_lapor')
            ->get();

        $daftar = $aktif->map(function (LaporanDarurat $l) use ($sekarang) {
            $belumDirespon = $l->direspon_pertama_at === null;
            $menit = $belumDirespon ? max(0, (int) floor($l->waktu_lapor->diffInSeconds($sekarang, false) / 60)) : 0;

            return [
                'id' => $l->id,
                'reservasi_id' => $l->reservasi_id,
                'jalur_naik' => $l->reservasi?->jalurNaik?->nama_jalur ?? '-',
                'pelapor' => $l->pelapor?->nama ?? '-',
                'jenis_kejadian' => $l->jenis_kejadian,
                'jumlah_korban' => $l->jumlah_korban,
                'status' => $l->status,
                'is_tidak_sengaja' => (bool) $l->is_tidak_sengaja,
                'waktu_lapor' => $l->waktu_lapor->toIso8601String(),
                'belum_direspon' => $belumDirespon,
                'menit_tanpa_respons' => $menit,
                'perlu_pengingat' => $belumDirespon && $menit >= 2,
                'jumlah_pengingat_2_menit' => $belumDirespon ? (int) floor($menit / 2) : 0,
                'eskalasi' => $belumDirespon && $menit >= 10,
                'url_detail' => route('petugas.sos.show', $l),
            ];
        })->values()->all();

        return [
            'server_time' => $sekarang->toIso8601String(),
            'total_aktif' => count($daftar),
            'total_belum_direspon' => count(array_filter($daftar, fn ($x) => $x['belum_direspon'])),
            'total_eskalasi' => count(array_filter($daftar, fn ($x) => $x['eskalasi'])),
            'laporan' => $daftar,
        ];
    }
}
