<?php

namespace App\Services;

use App\Models\AnggotaPendakian;
use App\Models\InventoryLog;
use App\Models\ItemBarang;
use App\Models\Reservasi;
use App\Models\RiwayatKoreksiInventory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Ketua mengisi atau menyesuaikan daftar item barang setelah reservasi lunas
     * (dan sebelum verifikasi keberangkatan selesai).
     *
     * @param  array<int, array{id?: int|string|null, nama_barang: string, satuan: string, jumlah: int|string}>  $items
     */
    public function simpanBarangKetua(Reservasi $reservasi, User $ketua, array $items): InventoryLog
    {
        return DB::transaction(function () use ($reservasi, $ketua, $items) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $ketua->isPetugas() && $terkunci->pendaki_id === $ketua->id, 403, 'Hanya ketua kelompok yang dapat mengubah Inventory Log.');

            if (! in_array($terkunci->status, ['lunas', 'pendakian_aktif'], true)) {
                throw ValidationException::withMessages([
                    'items' => 'Inventory Log hanya dapat diisi setelah reservasi berstatus lunas.',
                ]);
            }

            $log = $terkunci->inventoryLog()->lockForUpdate()->first();
            if ($log && $log->status !== 'diisi') {
                throw ValidationException::withMessages([
                    'items' => 'Inventory Log sudah diverifikasi petugas dan tidak dapat diubah lagi oleh ketua.',
                ]);
            }

            if (! $log) {
                $log = $terkunci->inventoryLog()->create(['status' => 'diisi']);
            }

            $dipertahankanIds = [];
            foreach ($items as $row) {
                $id = isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null;
                $atribut = [
                    'nama_barang' => trim($row['nama_barang']),
                    'satuan' => trim($row['satuan']),
                    'jumlah' => (int) $row['jumlah'],
                ];

                if ($id) {
                    $existing = $log->item()->whereKey($id)->first();
                    if ($existing) {
                        $existing->update($atribut);
                        $dipertahankanIds[] = $existing->id;

                        continue;
                    }
                }

                $baru = $log->item()->create($atribut);
                $dipertahankanIds[] = $baru->id;
            }

            // Hapus hanya item yang dihapus ketua dan belum memiliki riwayat koreksi (menjaga integritas append-only).
            $log->item()
                ->whereNotIn('id', $dipertahankanIds)
                ->whereDoesntHave('riwayatKoreksi')
                ->delete();

            return $log->load('item');
        });
    }

    /**
     * Mencatat kehadiran anggota (hadir / tidak_hadir) oleh petugas jalur naik.
     * Anggota pertama yang hadir mengubah reservasi lunas -> pendakian_aktif.
     * Penetapan tidak_hadir TIDAK otomatis mengembalikan kuota.
     */
    public function prosesCheckinAnggota(
        Reservasi $reservasi,
        AnggotaPendakian $anggota,
        User $petugas,
        string $statusKehadiran,
    ): AnggotaPendakian {
        return DB::transaction(function () use ($reservasi, $anggota, $petugas, $statusKehadiran) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            abort_unless($petugas->isPetugas() && $petugas->jalur_id === $terkunci->jalur_naik_id, 403, 'Hanya petugas jalur naik yang dapat memproses check-in.');

            if (! in_array($terkunci->status, ['lunas', 'pendakian_aktif'], true)) {
                throw ValidationException::withMessages([
                    'status_kehadiran' => 'Check-in hanya berlaku untuk reservasi berstatus lunas atau pendakian aktif.',
                ]);
            }

            $anggotaTerkunci = AnggotaPendakian::whereKey($anggota->id)
                ->where('reservasi_id', $terkunci->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($anggotaTerkunci->status_kehadiran !== 'belum_checkin') {
                throw ValidationException::withMessages([
                    'status_kehadiran' => 'Status kehadiran anggota ini sudah dicatat sebelumnya.',
                ]);
            }

            $sekarang = now();

            if ($statusKehadiran === 'hadir') {
                $anggotaTerkunci->update([
                    'status_kehadiran' => 'hadir',
                    'checkin_at' => $sekarang,
                    'checkin_oleh' => $petugas->id,
                ]);

                if ($terkunci->status === 'lunas') {
                    $terkunci->update([
                        'status' => 'pendakian_aktif',
                        'checkin_at' => $sekarang,
                    ]);
                }

                return $anggotaTerkunci;
            }

            $anggotaTerkunci->update([
                'status_kehadiran' => 'tidak_hadir',
                'tidak_hadir_at' => $sekarang,
                'tidak_hadir_oleh' => $petugas->id,
            ]);

            $this->selesaikanJikaTuntas($terkunci, $petugas, $sekarang);

            return $anggotaTerkunci;
        });
    }

    public function verifikasiBerangkat(Reservasi $reservasi, User $petugas): InventoryLog
    {
        return DB::transaction(function () use ($reservasi, $petugas) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            abort_unless($petugas->isPetugas() && $petugas->jalur_id === $terkunci->jalur_naik_id, 403, 'Hanya petugas jalur naik yang dapat memverifikasi keberangkatan Inventory Log.');

            if (! in_array($terkunci->status, ['lunas', 'pendakian_aktif'], true)) {
                throw ValidationException::withMessages([
                    'inventory' => 'Verifikasi keberangkatan hanya berlaku pada reservasi lunas atau pendakian aktif.',
                ]);
            }

            $log = $terkunci->inventoryLog()->lockForUpdate()->first();
            if ($log && in_array($log->status, ['patuh', 'ada_selisih'], true)) {
                throw ValidationException::withMessages([
                    'inventory' => 'Inventory Log sudah dievaluasi pada tahap check-out.',
                ]);
            }
            if (! $log) {
                $log = $terkunci->inventoryLog()->create(['status' => 'diisi']);
            }

            $log->update([
                'status' => 'terverifikasi_berangkat',
                'dicatat_berangkat_oleh' => $petugas->id,
            ]);

            return $log;
        });
    }

    /**
     * Koreksi langsung jumlah item oleh petugas (check_in khusus petugas jalur naik; check_out petugas pos mana pun).
     * Wajib satuan & alasan, dicatat append-only ke riwayat_koreksi_inventory.
     */
    public function koreksiItem(
        Reservasi $reservasi,
        ItemBarang $item,
        User $petugas,
        string $tahap,
        int $jumlahBaru,
        string $satuan,
        string $alasan,
    ): RiwayatKoreksiInventory {
        return DB::transaction(function () use ($reservasi, $item, $petugas, $tahap, $jumlahBaru, $satuan, $alasan) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();

            if ($tahap === 'check_in') {
                abort_unless($petugas->isPetugas() && $petugas->jalur_id === $terkunci->jalur_naik_id, 403, 'Hanya petugas jalur naik yang dapat mengoreksi Inventory Log saat check-in.');
            } else {
                abort_unless($petugas->isPetugas(), 403, 'Hanya petugas pos yang dapat mengoreksi Inventory Log saat check-out.');
            }

            if (in_array($terkunci->status, ['selesai', 'dibatalkan'], true)) {
                throw ValidationException::withMessages([
                    'inventory' => 'Koreksi Inventory Log ditolak karena reservasi sudah selesai atau dibatalkan.',
                ]);
            }

            if ($tahap === 'check_in' && ! in_array($terkunci->status, ['lunas', 'pendakian_aktif'], true)) {
                throw ValidationException::withMessages([
                    'inventory' => 'Koreksi check-in Inventory Log hanya berlaku pada reservasi lunas atau pendakian aktif.',
                ]);
            }

            if ($tahap === 'check_out' && $terkunci->status !== 'pendakian_aktif') {
                throw ValidationException::withMessages([
                    'inventory' => 'Koreksi check-out Inventory Log hanya berlaku pada reservasi pendakian aktif.',
                ]);
            }

            $satuanBersih = trim($satuan);
            $alasanBersih = trim($alasan);
            if ($satuanBersih === '' || $alasanBersih === '') {
                throw ValidationException::withMessages([
                    'alasan' => 'Satuan dan alasan koreksi wajib diisi.',
                ]);
            }

            $log = $terkunci->inventoryLog()->lockForUpdate()->firstOrFail();
            if ($tahap === 'check_in' && in_array($log->status, ['patuh', 'ada_selisih'], true)) {
                throw ValidationException::withMessages([
                    'inventory' => 'Koreksi check-in tidak dapat dilakukan setelah evaluasi check-out Inventory Log tercatat.',
                ]);
            }

            $itemTerkunci = ItemBarang::whereKey($item->id)
                ->where('inventory_log_id', $log->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($tahap === 'check_in') {
                $jumlahAwal = (int) $itemTerkunci->jumlah;
                $itemTerkunci->update(['jumlah' => $jumlahBaru, 'satuan' => $satuanBersih]);
            } else {
                $jumlahAwal = $itemTerkunci->jumlah_turun !== null ? (int) $itemTerkunci->jumlah_turun : (int) $itemTerkunci->jumlah;
                $itemTerkunci->update(['jumlah_turun' => $jumlahBaru, 'satuan' => $satuanBersih]);
            }

            return RiwayatKoreksiInventory::create([
                'inventory_log_id' => $log->id,
                'item_barang_id' => $itemTerkunci->id,
                'tahap' => $tahap,
                'jumlah_awal' => $jumlahAwal,
                'jumlah_setelah_koreksi' => $jumlahBaru,
                'selisih' => $jumlahBaru - $jumlahAwal,
                'satuan' => $satuanBersih,
                'alasan' => $alasanBersih,
                'dikoreksi_oleh' => $petugas->id,
                'waktu_koreksi' => now(),
            ]);
        });
    }

    /**
     * Check-out per anggota oleh petugas pos mana pun (lintas jalur).
     * Reservasi menjadi selesai hanya jika tidak ada lagi anggota berstatus hadir maupun belum_checkin.
     */
    public function prosesCheckoutAnggota(Reservasi $reservasi, AnggotaPendakian $anggota, User $petugas): AnggotaPendakian
    {
        return DB::transaction(function () use ($reservasi, $anggota, $petugas) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            abort_unless($petugas->isPetugas(), 403, 'Hanya petugas pos yang dapat memproses check-out.');

            if ($terkunci->status !== 'pendakian_aktif') {
                throw ValidationException::withMessages([
                    'anggota' => 'Check-out hanya berlaku pada reservasi berstatus pendakian aktif.',
                ]);
            }

            $anggotaTerkunci = AnggotaPendakian::whereKey($anggota->id)
                ->where('reservasi_id', $terkunci->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($anggotaTerkunci->status_kehadiran !== 'hadir') {
                throw ValidationException::withMessages([
                    'anggota' => 'Hanya anggota berstatus hadir yang dapat melakukan check-out.',
                ]);
            }

            $sekarang = now();
            $anggotaTerkunci->update([
                'status_kehadiran' => 'sudah_checkout',
                'checkout_at' => $sekarang,
                'checkout_oleh' => $petugas->id,
                'checkout_jalur_id' => $petugas->jalur_id,
            ]);

            $this->selesaikanJikaTuntas($terkunci, $petugas, $sekarang);

            return $anggotaTerkunci;
        });
    }

    /**
     * Evaluasi Inventory Log saat check-out (petugas pos mana pun).
     * Rumus selisih: jumlah_turun - jumlah.
     * patuh hanya jika seluruh item memiliki selisih === 0; negatif maupun positif -> ada_selisih (wajib catatan_pelanggaran).
     *
     * @param  array<int|string, int|string>  $jumlahTurunMap  [item_id => jumlah_turun]
     */
    public function evaluasiCheckoutInventory(
        Reservasi $reservasi,
        User $petugas,
        array $jumlahTurunMap,
        ?string $catatanPelanggaran = null,
    ): InventoryLog {
        return DB::transaction(function () use ($reservasi, $petugas, $jumlahTurunMap, $catatanPelanggaran) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            abort_unless($petugas->isPetugas(), 403, 'Hanya petugas pos yang dapat mengevaluasi Inventory Log check-out.');

            if ($terkunci->status !== 'pendakian_aktif') {
                throw ValidationException::withMessages([
                    'jumlah_turun' => 'Evaluasi check-out Inventory Log hanya berlaku pada reservasi pendakian aktif.',
                ]);
            }

            $log = $terkunci->inventoryLog()->with('item')->lockForUpdate()->first();
            if (! $log) {
                $log = $terkunci->inventoryLog()->create(['status' => 'diisi']);
                $log->load('item');
            }

            $adaSelisih = false;

            foreach ($log->item as $item) {
                if (! array_key_exists($item->id, $jumlahTurunMap)) {
                    throw ValidationException::withMessages([
                        "jumlah_turun.{$item->id}" => "Jumlah turun untuk {$item->nama_barang} wajib diisi.",
                    ]);
                }

                $turun = (int) $jumlahTurunMap[$item->id];
                $item->update(['jumlah_turun' => $turun]);

                // Rumus resmi: jumlah_turun - jumlah.
                if (($turun - (int) $item->jumlah) !== 0) {
                    $adaSelisih = true;
                }
            }

            $catatan = trim((string) $catatanPelanggaran);
            if ($adaSelisih && $catatan === '') {
                throw ValidationException::withMessages([
                    'catatan_pelanggaran' => 'Catatan pelanggaran/sanksi wajib diisi apabila terdapat selisih barang bawaan.',
                ]);
            }

            $log->update([
                'status' => $adaSelisih ? 'ada_selisih' : 'patuh',
                'catatan_pelanggaran' => $adaSelisih ? $catatan : null,
                'dicatat_kembali_oleh' => $petugas->id,
            ]);

            $this->selesaikanJikaTuntas($terkunci, $petugas, now());

            return $log->load('item');
        });
    }

    /**
     * Reservasi menjadi selesai hanya jika: (1) masih pendakian_aktif, (2) seluruh anggota hadir sudah check-out
     * dan tidak ada anggota belum_checkin (anggota tidak berangkat sudah berstatus final tidak_hadir), serta
     * (3) evaluasi check-out Inventory Log sudah tercatat (patuh atau ada_selisih).
     */
    private function selesaikanJikaTuntas(Reservasi $reservasi, User $petugas, \Carbon\CarbonInterface $waktu): void
    {
        if ($reservasi->status !== 'pendakian_aktif') {
            return;
        }

        $masihBelumTuntas = $reservasi->anggota()
            ->whereIn('status_kehadiran', ['hadir', 'belum_checkin'])
            ->exists();

        if ($masihBelumTuntas) {
            return;
        }

        $inventoryTerevaluasi = $reservasi->inventoryLog()
            ->whereIn('status', ['patuh', 'ada_selisih'])
            ->exists();

        if (! $inventoryTerevaluasi) {
            return;
        }

        $jalurCheckout = $reservasi->anggota()
            ->whereNotNull('checkout_jalur_id')
            ->latest('checkout_at')
            ->value('checkout_jalur_id') ?? $petugas->jalur_id;

        $reservasi->update([
            'status' => 'selesai',
            'checkout_at' => $waktu,
            'checkout_jalur_id' => $jalurCheckout,
        ]);
    }
}
