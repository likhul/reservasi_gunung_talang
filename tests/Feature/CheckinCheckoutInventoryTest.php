<?php

namespace Tests\Feature;

use App\Models\InventoryLog;
use App\Models\ItemBarang;
use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\Reservasi;
use App\Models\RiwayatKoreksiInventory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckinCheckoutInventoryTest extends TestCase
{
    use RefreshDatabase;

    /** Membuat reservasi lunas 3 orang di Jalur A (rencana turun Jalur B). */
    private function buatReservasiLunas(): array
    {
        $jalurA = Jalur::factory()->create(['nama_jalur' => 'Aia Batumbuk', 'kuota_maksimal_per_hari' => 10]);
        $jalurB = Jalur::factory()->create(['nama_jalur' => 'Bukik Bulek', 'kuota_maksimal_per_hari' => 10]);
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota1 = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota2 = User::factory()->create(['jenis_kelamin' => 'P']);
        $petugasA = User::factory()->petugas($jalurA->id)->create();
        $petugasB = User::factory()->petugas($jalurB->id)->create();
        $tanggal = today()->addDays(2)->toDateString();

        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurB->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota1->kode_unik, $anggota2->kode_unik],
        ])->assertRedirect();

        $reservasi = Reservasi::latest('id')->firstOrFail();
        $reservasi->update(['status' => 'lunas', 'kode_pemesanan' => 'PMS-CHK'.str_pad((string) $reservasi->id, 5, '0', STR_PAD_LEFT)]);
        $daftar = $reservasi->anggota()->orderBy('id')->get();

        return [
            'jalurA' => $jalurA,
            'jalurB' => $jalurB,
            'ketua' => $ketua,
            'anggota1' => $anggota1,
            'anggota2' => $anggota2,
            'petugasA' => $petugasA,
            'petugasB' => $petugasB,
            'tanggal' => $tanggal,
            'reservasi' => $reservasi,
            'aKetua' => $daftar[0],
            'aSatu' => $daftar[1],
            'aDua' => $daftar[2],
        ];
    }

    public function test_checkin_dan_konfirmasi_tidak_hadir_hanya_petugas_jalur_naik(): void
    {
        $ctx = $this->buatReservasiLunas();
        $r = $ctx['reservasi'];

        // Petugas jalur B ditolak 403 untuk check-in dan konfirmasi kuota parsial.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aKetua']]), [
            'status_kehadiran' => 'hadir',
        ])->assertForbidden();
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.kuota-parsial', [$r, $ctx['aDua']]))->assertForbidden();

        // Petugas jalur A (jalur naik) berhasil check-in anggota pertama -> reservasi menjadi pendakian_aktif.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aKetua']]), [
            'status_kehadiran' => 'hadir',
        ])->assertSessionHasNoErrors();

        $r->refresh();
        $this->assertSame('pendakian_aktif', $r->status);
        $this->assertNotNull($r->checkin_at);
        $this->assertSame('hadir', $ctx['aKetua']->fresh()->status_kehadiran);
        $this->assertNotNull($ctx['aKetua']->fresh()->checkin_at);
    }

    public function test_kuota_parsial_tidak_hadir_idempoten_dan_anggota_hadir_ditolak(): void
    {
        $ctx = $this->buatReservasiLunas();
        $r = $ctx['reservasi'];

        // Catat aKetua hadir, aDua tidak_hadir.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aKetua']]), [
            'status_kehadiran' => 'hadir',
        ])->assertSessionHasNoErrors();
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aDua']]), [
            'status_kehadiran' => 'tidak_hadir',
        ])->assertSessionHasNoErrors();

        // Status tidak_hadir saja TIDAK otomatis mengurangi kuota (masih 3).
        $this->assertNull($ctx['aDua']->fresh()->checkin_at);
        $this->assertNotNull($ctx['aDua']->fresh()->tidak_hadir_at);
        $this->assertSame(3, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));

        // Anggota yang sudah hadir ditolak bila dicoba dikembalikan kuotanya.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.kuota-parsial', [$r, $ctx['aKetua']]))
            ->assertSessionHasErrors('anggota');

        // Konfirmasi eksplisit petugas jalur naik -> kurangi tepat 1 kuota (3 -> 2).
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.kuota-parsial', [$r, $ctx['aDua']]))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));
        $this->assertSame(1, $r->fresh()->kuota_dikembalikan_jumlah);
        $this->assertNotNull($ctx['aDua']->fresh()->kuota_dikembalikan_at);

        // Pemanggilan ulang bersifat idempoten (kuota tetap 2, tidak berkurang lagi).
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.kuota-parsial', [$r, $ctx['aDua']]))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));
        $this->assertSame(1, $r->fresh()->kuota_dikembalikan_jumlah);
    }

    public function test_checkout_lintas_jalur_dan_syarat_penyelesaian_reservasi(): void
    {
        $ctx = $this->buatReservasiLunas();
        $r = $ctx['reservasi'];

        // aKetua & aSatu hadir; aDua masih belum_checkin.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aKetua']]), ['status_kehadiran' => 'hadir']);
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aSatu']]), ['status_kehadiran' => 'hadir']);

        // Petugas jalur B (jalur lain) melakukan check-out aKetua -> masih ada aSatu (hadir) & aDua (belum_checkin), tetap pendakian_aktif.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.checkout.anggota', [$r, $ctx['aKetua']]))
            ->assertSessionHasNoErrors();
        $this->assertSame('sudah_checkout', $ctx['aKetua']->fresh()->status_kehadiran);
        $this->assertSame($ctx['jalurB']->id, $ctx['aKetua']->fresh()->checkout_jalur_id);
        $this->assertSame('pendakian_aktif', $r->fresh()->status);

        // Check-out aSatu -> masih ada aDua (belum_checkin) dan belum ada evaluasi Inventory -> tetap pendakian_aktif.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.checkout.anggota', [$r, $ctx['aSatu']]))
            ->assertSessionHasNoErrors();
        $this->assertSame('pendakian_aktif', $r->fresh()->status);

        // Evaluasi Inventory tercatat, tetapi aDua masih belum_checkin -> tetap pendakian_aktif.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r))
            ->assertSessionHasNoErrors();
        $this->assertSame('pendakian_aktif', $r->fresh()->status);

        // Setelah aDua berstatus final tidak_hadir -> seluruh syarat terpenuhi, reservasi menjadi selesai.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aDua']]), [
            'status_kehadiran' => 'tidak_hadir',
        ])->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('selesai', $r->status);
        $this->assertNotNull($r->checkout_at);
        $this->assertSame($ctx['jalurB']->id, $r->checkout_jalur_id);

        // Skenario 2: semua hadir check-out dan aDua sudah tidak_hadir, namun evaluasi Inventory belum tercatat -> tetap pendakian_aktif.
        $ctx2 = $this->buatReservasiLunas();
        $r2 = $ctx2['reservasi'];
        $this->actingAs($ctx2['ketua'])->post(route('pendaki.inventory.simpan', $r2), [
            'items' => [['nama_barang' => 'Botol air', 'satuan' => 'botol', 'jumlah' => 2]],
        ])->assertSessionHasNoErrors();
        $item2 = ItemBarang::where('inventory_log_id', $r2->inventoryLog->id)->sole();

        $this->actingAs($ctx2['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r2, $ctx2['aKetua']]), ['status_kehadiran' => 'hadir']);
        $this->actingAs($ctx2['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r2, $ctx2['aSatu']]), ['status_kehadiran' => 'hadir']);
        $this->actingAs($ctx2['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r2, $ctx2['aDua']]), ['status_kehadiran' => 'tidak_hadir']);

        $this->actingAs($ctx2['petugasB'])->post(route('petugas.inventory.checkout.anggota', [$r2, $ctx2['aKetua']]))->assertSessionHasNoErrors();
        $this->actingAs($ctx2['petugasB'])->post(route('petugas.inventory.checkout.anggota', [$r2, $ctx2['aSatu']]))->assertSessionHasNoErrors();
        $this->assertSame('pendakian_aktif', $r2->fresh()->status);

        // Evaluasi check-out dengan selisih tanpa catatan ditolak dan reservasi belum selesai.
        $this->actingAs($ctx2['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r2), [
            'jumlah_turun' => [$item2->id => 1],
            'catatan_pelanggaran' => '',
        ])->assertSessionHasErrors('catatan_pelanggaran');
        $this->assertSame('pendakian_aktif', $r2->fresh()->status);

        // Setelah evaluasi Inventory tercatat -> reservasi otomatis menjadi selesai.
        $this->actingAs($ctx2['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r2), [
            'jumlah_turun' => [$item2->id => 2],
        ])->assertSessionHasNoErrors();
        $r2->refresh();
        $this->assertSame('selesai', $r2->status);
        $this->assertNotNull($r2->checkout_at);
        $this->assertSame($ctx2['jalurB']->id, $r2->checkout_jalur_id);
        $this->assertSame('patuh', $r2->inventoryLog->fresh()->status);
    }

    public function test_inventory_log_patuh_selisih_negatif_positif_wajib_sanksi_dan_riwayat_koreksi(): void
    {
        $ctx = $this->buatReservasiLunas();
        $r = $ctx['reservasi'];

        // Anggota bukan ketua ditolak mengisi Inventory Log.
        $this->actingAs($ctx['anggota1'])->post(route('pendaki.inventory.simpan', $r), [
            'items' => [['nama_barang' => 'Botol air', 'satuan' => 'botol', 'jumlah' => 4]],
        ])->assertForbidden();

        // Ketua mengisi daftar barang.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.inventory.simpan', $r), [
            'items' => [
                ['nama_barang' => 'Botol air mineral', 'satuan' => 'botol', 'jumlah' => 4],
                ['nama_barang' => 'Mie instan', 'satuan' => 'bungkus', 'jumlah' => 6],
            ],
        ])->assertSessionHasNoErrors();

        $log = InventoryLog::sole();
        $items = ItemBarang::where('inventory_log_id', $log->id)->orderBy('id')->get();
        $botol = $items[0];
        $mie = $items[1];

        // Check-in 1 anggota agar pendakian_aktif.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aKetua']]), ['status_kehadiran' => 'hadir']);

        // Koreksi tanpa satuan atau alasan ditolak.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.koreksi-checkin', [$r, $botol]), [
            'jumlah_setelah_koreksi' => 5,
            'satuan' => '',
            'alasan' => 'Tambah 1 botol',
        ])->assertSessionHasErrors('satuan');
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.koreksi-checkin', [$r, $botol]), [
            'jumlah_setelah_koreksi' => 5,
            'satuan' => 'botol',
            'alasan' => '',
        ])->assertSessionHasErrors('alasan');

        // Koreksi ke-1 & ke-2 tersimpan append-only tanpa menimpa catatan sebelumnya.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.koreksi-checkin', [$r, $botol]), [
            'jumlah_setelah_koreksi' => 5,
            'satuan' => 'botol',
            'alasan' => 'Ditemukan 1 botol tambahan di tas',
        ])->assertSessionHasNoErrors();
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.koreksi-checkin', [$r, $botol]), [
            'jumlah_setelah_koreksi' => 4,
            'satuan' => 'botol',
            'alasan' => '1 botol ditinggal di basecamp',
        ])->assertSessionHasNoErrors();

        $riwayat = RiwayatKoreksiInventory::where('item_barang_id', $botol->id)->orderBy('id')->get();
        $this->assertCount(2, $riwayat);
        $this->assertSame([1, -1], $riwayat->pluck('selisih')->all());
        $this->assertSame('Ditemukan 1 botol tambahan di tas', $riwayat[0]->alasan);
        $this->assertSame(4, $botol->fresh()->jumlah);

        // Verifikasi berangkat oleh petugas jalur naik.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.verifikasi-berangkat', $r))->assertSessionHasNoErrors();
        $this->assertSame('terverifikasi_berangkat', $log->fresh()->status);

        // Check-out evaluasi 1: selisih negatif tanpa catatan_pelanggaran -> ditolak!
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r), [
            'jumlah_turun' => [$botol->id => 3, $mie->id => 6],
            'catatan_pelanggaran' => '',
        ])->assertSessionHasErrors('catatan_pelanggaran');

        // Check-out evaluasi 2: selisih negatif dengan catatan_pelanggaran -> ada_selisih.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r), [
            'jumlah_turun' => [$botol->id => 3, $mie->id => 6],
            'catatan_pelanggaran' => 'Teguran tertulis kurang 1 botol',
        ])->assertSessionHasNoErrors();
        $this->assertSame('ada_selisih', $log->fresh()->status);

        // Check-out evaluasi 3: selisih positif (kelebihan barang) tanpa catatan -> ditolak; dengan catatan -> ada_selisih.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r), [
            'jumlah_turun' => [$botol->id => 5, $mie->id => 6],
            'catatan_pelanggaran' => '',
        ])->assertSessionHasErrors('catatan_pelanggaran');
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r), [
            'jumlah_turun' => [$botol->id => 5, $mie->id => 6],
            'catatan_pelanggaran' => 'Kelebihan 1 botol dicatat untuk verifikasi sanksi',
        ])->assertSessionHasNoErrors();
        $this->assertSame('ada_selisih', $log->fresh()->status);

        // Check-out evaluasi 4: seluruh item jumlah_turun === jumlah -> patuh.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r), [
            'jumlah_turun' => [$botol->id => 4, $mie->id => 6],
        ])->assertSessionHasNoErrors();
        $this->assertSame('patuh', $log->fresh()->status);
        $this->assertNull($log->fresh()->catatan_pelanggaran);
    }

    public function test_koreksi_dan_evaluasi_inventory_ditolak_saat_selesai_atau_dibatalkan_dan_riwayat_tetap_tampil(): void
    {
        $ctx = $this->buatReservasiLunas();
        $r = $ctx['reservasi'];

        $this->actingAs($ctx['ketua'])->post(route('pendaki.inventory.simpan', $r), [
            'items' => [['nama_barang' => 'Botol air', 'satuan' => 'botol', 'jumlah' => 4]],
        ])->assertSessionHasNoErrors();
        $item = ItemBarang::where('inventory_log_id', $r->inventoryLog->id)->sole();

        // Check-in 1 hadir, 2 tidak_hadir + 1 koreksi check-in sebagai riwayat lama.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aKetua']]), ['status_kehadiran' => 'hadir']);
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aSatu']]), ['status_kehadiran' => 'tidak_hadir']);
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aDua']]), ['status_kehadiran' => 'tidak_hadir']);
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.koreksi-checkin', [$r, $item]), [
            'jumlah_setelah_koreksi' => 5,
            'satuan' => 'botol',
            'alasan' => 'Koreksi awal di basecamp',
        ])->assertSessionHasNoErrors();

        // Evaluasi check-out & check-out anggota -> selesai.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r), [
            'jumlah_turun' => [$item->id => 5],
        ])->assertSessionHasNoErrors();
        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.checkout.anggota', [$r, $ctx['aKetua']]))
            ->assertSessionHasNoErrors();
        $this->assertSame('selesai', $r->fresh()->status);

        // Koreksi check-in, koreksi check-out, dan evaluasi ulang DITOLAK setelah reservasi selesai.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.koreksi-checkin', [$r, $item]), [
            'jumlah_setelah_koreksi' => 9,
            'satuan' => 'botol',
            'alasan' => 'Coba ubah setelah selesai',
        ])->assertSessionHasErrors('inventory');

        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.koreksi-checkout', [$r, $item]), [
            'jumlah_setelah_koreksi' => 2,
            'satuan' => 'botol',
            'alasan' => 'Coba ubah checkout setelah selesai',
        ])->assertSessionHasErrors('inventory');

        $this->actingAs($ctx['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $r), [
            'jumlah_turun' => [$item->id => 1],
            'catatan_pelanggaran' => 'Ubah paksa',
        ])->assertSessionHasErrors('jumlah_turun');

        $this->assertSame(5, $item->fresh()->jumlah);
        $this->assertSame(5, $item->fresh()->jumlah_turun);
        $this->assertSame(1, RiwayatKoreksiInventory::where('item_barang_id', $item->id)->count());

        // Riwayat koreksi lama tetap dapat dilihat pada tampilan pendaki dan petugas (hanya-baca).
        $this->actingAs($ctx['ketua'])->get(route('pendaki.reservasi.show', $r))->assertOk()->assertSee('Koreksi awal di basecamp');
        $this->actingAs($ctx['petugasA'])->get(route('petugas.inventory.checkin', $r))
            ->assertOk()
            ->assertSee('Koreksi awal di basecamp')
            ->assertSee('Koreksi dikunci');
        $this->actingAs($ctx['petugasB'])->get(route('petugas.inventory.checkout', $r))
            ->assertOk()
            ->assertSee('Koreksi awal di basecamp')
            ->assertDontSee('Simpan Evaluasi Check-out');

        // Reservasi dibatalkan juga menolak koreksi check-in dan check-out sambil mempertahankan riwayat lama.
        $ctxBatal = $this->buatReservasiLunas();
        $rBatal = $ctxBatal['reservasi'];
        $this->actingAs($ctxBatal['ketua'])->post(route('pendaki.inventory.simpan', $rBatal), [
            'items' => [['nama_barang' => 'Kaleng', 'satuan' => 'kaleng', 'jumlah' => 2]],
        ])->assertSessionHasNoErrors();
        $itemBatal = ItemBarang::where('inventory_log_id', $rBatal->inventoryLog->id)->sole();
        $this->actingAs($ctxBatal['petugasA'])->post(route('petugas.inventory.koreksi-checkin', [$rBatal, $itemBatal]), [
            'jumlah_setelah_koreksi' => 3,
            'satuan' => 'kaleng',
            'alasan' => 'Riwayat sebelum dibatalkan',
        ])->assertSessionHasNoErrors();
        $rBatal->update(['status' => 'dibatalkan']);

        $this->actingAs($ctxBatal['petugasA'])->post(route('petugas.inventory.koreksi-checkin', [$rBatal, $itemBatal]), [
            'jumlah_setelah_koreksi' => 1,
            'satuan' => 'kaleng',
            'alasan' => 'Ditolak saat batal',
        ])->assertSessionHasErrors('inventory');
        $this->actingAs($ctxBatal['petugasB'])->post(route('petugas.inventory.koreksi-checkout', [$rBatal, $itemBatal]), [
            'jumlah_setelah_koreksi' => 1,
            'satuan' => 'kaleng',
            'alasan' => 'Ditolak saat batal',
        ])->assertSessionHasErrors('inventory');
        $this->assertSame(3, $itemBatal->fresh()->jumlah);
        $this->actingAs($ctxBatal['ketua'])->get(route('pendaki.reservasi.show', $rBatal))
            ->assertOk()
            ->assertSee('Riwayat sebelum dibatalkan');
    }

    public function test_halaman_checkin_checkout_dan_detail_inventory_dapat_dirender(): void
    {
        $ctx = $this->buatReservasiLunas();
        $r = $ctx['reservasi'];

        $this->actingAs($ctx['ketua'])->get(route('pendaki.reservasi.show', $r))->assertOk()->assertSee('js/inventory-form.js');
        $this->actingAs($ctx['petugasA'])->get(route('petugas.inventory.checkin', $r))->assertOk()->assertSee('Catat Hadir');
        $this->actingAs($ctx['petugasB'])->get(route('petugas.inventory.checkin', $r))->assertForbidden();
        $this->actingAs($ctx['petugasB'])->get(route('petugas.inventory.checkout', $r))->assertOk()->assertSee('js/inventory-form.js');
    }

    public function test_qr_code_pendaki_dan_scan_qr_petugas_sesuai_status_dan_jalur(): void
    {
        $ctx = $this->buatReservasiLunas();
        $r = $ctx['reservasi'];

        // 1. Pendaki melihat blok QR Code (URL universal) pada detail reservasi saat lunas.
        $this->actingAs($ctx['ketua'])->get(route('pendaki.reservasi.show', $r))
            ->assertOk()
            ->assertSee('data-qr-code="' . route('petugas.scan-qr.buka', $r->kode_pemesanan) . '"', false)
            ->assertSee('vendor/qr/qrcode.min.js');

        // 1b. Scan universal lewat kamera HP (GET URL QR langsung) -> redirect ke Check-in.
        $this->actingAs($ctx['petugasA'])->get(route('petugas.scan-qr.buka', $r->kode_pemesanan))
            ->assertRedirect(route('petugas.inventory.checkin', $r));

        // 2. Halaman Scan QR hanya untuk petugas (pendaki 403).
        $this->actingAs($ctx['ketua'])->get(route('petugas.scan-qr.index'))->assertForbidden();
        $this->actingAs($ctx['petugasA'])->get(route('petugas.scan-qr.index'))
            ->assertOk()
            ->assertSee('vendor/qr/jsQR.min.js')
            ->assertSee('Buka Daftar Reservasi Manual');

        // 3. Kode pemesanan tidak ditemukan -> error.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.scan-qr.cari'), [
            'kode_pemesanan' => 'PMS-TIDAKADA',
        ])->assertSessionHasErrors('kode_pemesanan');

        // 4. Status lunas: petugas jalur lain ditolak, petugas jalur naik langsung ke halaman Check-in.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.scan-qr.cari'), [
            'kode_pemesanan' => $r->kode_pemesanan,
        ])->assertSessionHasErrors('kode_pemesanan');

        $this->actingAs($ctx['petugasA'])->post(route('petugas.scan-qr.cari'), [
            'kode_pemesanan' => strtolower($r->kode_pemesanan),
        ])->assertRedirect(route('petugas.inventory.checkin', $r));

        // 5. Status pendakian_aktif (masih ada anggota belum_checkin):
        //    petugas jalur naik mendapat halaman pilihan Check-in/Check-out; petugas jalur lain langsung ke Check-out.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$r, $ctx['aKetua']]), [
            'status_kehadiran' => 'hadir',
        ])->assertSessionHasNoErrors();

        $this->actingAs($ctx['petugasA'])->post(route('petugas.scan-qr.cari'), [
            'kode_pemesanan' => $r->kode_pemesanan,
        ])->assertOk()
            ->assertSee('Buka Check-in')
            ->assertSee('Buka Check-out');

        $this->actingAs($ctx['petugasB'])->post(route('petugas.scan-qr.cari'), [
            'kode_pemesanan' => $r->kode_pemesanan,
        ])->assertRedirect(route('petugas.inventory.checkout', $r));
    }
}
