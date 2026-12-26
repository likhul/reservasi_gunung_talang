<?php

namespace Tests\Feature\Integration;

use App\Models\DokumenReservasi;
use App\Models\InformasiCuacaManual;
use App\Models\InventoryLog;
use App\Models\ItemBarang;
use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\LaporanDarurat;
use App\Models\Pembayaran;
use App\Models\PengajuanPembatalan;
use App\Models\Reservasi;
use App\Models\RiwayatCuacaManual;
use App\Models\RiwayatLaporanDarurat;
use App\Models\User;
use App\Services\KuotaService;
use App\Services\ReservasiExpiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReservasiEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private function siapkanJalurDanPetugas(): array
    {
        $jalurA = Jalur::factory()->create(['nama_jalur' => 'Aia Batumbuk', 'kuota_maksimal_per_hari' => 10]);
        $jalurB = Jalur::factory()->create(['nama_jalur' => 'Bukik Bulek', 'kuota_maksimal_per_hari' => 10]);
        $petugasA = User::factory()->petugas($jalurA->id)->create(['nama' => 'Petugas Aia Batumbuk']);
        $petugasB = User::factory()->petugas($jalurB->id)->create(['nama' => 'Petugas Bukik Bulek']);

        return compact('jalurA', 'jalurB', 'petugasA', 'petugasB');
    }

    public function test_skenario_a_alur_lengkap_registrasi_hingga_pendakian_selesai(): void
    {
        Storage::fake('local');
        $this->fakeOpenMeteoSukses();
        $env = $this->siapkanJalurDanPetugas();
        $tanggal = today()->addDays(5)->toDateString();

        // 1. Daftarkan 2 pendaki berbeda jenis kelamin.
        $this->post('/daftar', [
            'nama' => 'Andi Pratama',
            'nik' => '1371010101010101',
            'email' => 'andi@example.test',
            'no_hp' => '081234560001',
            'jenis_kelamin' => 'L',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('pendaki.dashboard'));
        $ketua = User::firstWhere('email', 'andi@example.test');
        $this->post('/keluar');

        $this->post('/daftar', [
            'nama' => 'Siti Aisyah',
            'nik' => '1371010101010102',
            'email' => 'siti@example.test',
            'no_hp' => '081234560002',
            'jenis_kelamin' => 'P',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('pendaki.dashboard'));
        $anggota = User::firstWhere('email', 'siti@example.test');
        $this->post('/keluar');

        // 2 & 3. Buat reservasi 2 orang beda jenis kelamin dengan akta nikah -> kuota tertahan 2.
        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $env['jalurA']->id,
            'jalur_turun_id' => $env['jalurB']->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota->kode_unik],
            'file_akta_nikah' => UploadedFile::fake()->create('akta1.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $reservasi = Reservasi::sole();
        $this->assertSame('menunggu_verifikasi_dokumen', $reservasi->status);
        $this->assertNull($reservasi->kode_bayar);
        $this->assertSame(2, KuotaHarian::where('jalur_id', $env['jalurA']->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));

        // 4. Petugas jalur naik menolak dokumen ke-1 -> batas unggah ulang 12 jam, kuota tetap 2.
        $this->actingAs($env['petugasA'])->post(route('petugas.dokumen.verifikasi', $reservasi), [
            'keputusan' => 'tolak',
            'catatan_penolakan' => 'Scan kurang jelas',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, $reservasi->fresh()->jumlah_penolakan_dokumen);
        $this->assertNotNull($reservasi->fresh()->batas_unggah_ulang_dokumen);
        $this->assertSame(2, KuotaHarian::where('jalur_id', $env['jalurA']->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));

        // 5. Ketua unggah ulang dalam batas 12 jam -> percobaan_ke = 2, riwayat ke-1 tetap tersimpan.
        $this->travel(4)->hours();
        $this->actingAs($ketua)->post(route('pendaki.reservasi.dokumen.unggah', $reservasi), [
            'file_akta_nikah' => UploadedFile::fake()->create('akta2.pdf', 80, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, DokumenReservasi::where('reservasi_id', $reservasi->id)->count());

        // 6. Petugas menyetujui dokumen -> menunggu_pembayaran, kode_bayar & batas 24 jam terbit.
        $this->actingAs($env['petugasA'])->post(route('petugas.dokumen.verifikasi', $reservasi), [
            'keputusan' => 'setujui',
        ])->assertSessionHasNoErrors();
        $reservasi->refresh();
        $this->assertSame('menunggu_pembayaran', $reservasi->status);
        $this->assertNotNull($reservasi->kode_bayar);
        $batasBayarAsli = $reservasi->batas_pembayaran_at->toDateTimeString();

        // 7. Ketua unggah bukti pembayaran ke-1.
        $this->actingAs($ketua)->post(route('pendaki.pembayaran.unggah', $reservasi), [
            'nominal' => 40000,
            'bukti_transfer' => UploadedFile::fake()->create('bayar1.jpg', 50, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $bayar1 = Pembayaran::sole();

        // 8. Petugas menolak bukti pembayaran ke-1.
        $this->actingAs($env['petugasA'])->post(route('petugas.pembayaran.verifikasi', $bayar1), [
            'keputusan' => 'tolak',
            'catatan_penolakan' => 'Nominal belum sesuai',
        ])->assertSessionHasNoErrors();

        // 9. Ketua unggah ulang bukti ke-2 (setelah 5 jam) -> batas waktu 24 jam asli TIDAK direset.
        $this->travel(5)->hours();
        $this->actingAs($ketua)->post(route('pendaki.pembayaran.unggah', $reservasi), [
            'nominal' => 50000,
            'bukti_transfer' => UploadedFile::fake()->create('bayar2.jpg', 50, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $bayar2 = Pembayaran::latest('id')->first();
        $this->assertSame(2, Pembayaran::where('reservasi_id', $reservasi->id)->count());
        $this->assertSame($batasBayarAsli, $bayar2->batas_waktu->toDateTimeString());

        // 10. Petugas menerima pembayaran -> lunas + kode_pemesanan terbit.
        $this->actingAs($env['petugasA'])->post(route('petugas.pembayaran.verifikasi', $bayar2), [
            'keputusan' => 'terima',
        ])->assertSessionHasNoErrors();
        $reservasi->refresh();
        $this->assertSame('lunas', $reservasi->status);
        $this->assertNotNull($reservasi->kode_pemesanan);

        // 11. Ketua mengisi Inventory Log.
        $this->actingAs($ketua)->post(route('pendaki.inventory.simpan', $reservasi), [
            'items' => [
                ['nama_barang' => 'Botol air', 'satuan' => 'botol', 'jumlah' => 4],
                ['nama_barang' => 'Bungkus mie', 'satuan' => 'bungkus', 'jumlah' => 3],
            ],
        ])->assertSessionHasNoErrors();
        $log = InventoryLog::sole();
        $items = ItemBarang::where('inventory_log_id', $log->id)->orderBy('id')->get();

        // 12 & 13. Check-in per anggota: ketua hadir (-> pendakian_aktif), anggota tidak_hadir + kuota parsial 1x.
        $daftarAnggota = $reservasi->anggota()->orderBy('id')->get();
        $aKetua = $daftarAnggota[0];
        $aAnggota = $daftarAnggota[1];

        $this->actingAs($env['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$reservasi, $aKetua]), [
            'status_kehadiran' => 'hadir',
        ])->assertSessionHasNoErrors();
        $this->assertSame('pendakian_aktif', $reservasi->fresh()->status);

        $this->actingAs($env['petugasA'])->post(route('petugas.inventory.checkin.anggota', [$reservasi, $aAnggota]), [
            'status_kehadiran' => 'tidak_hadir',
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, KuotaHarian::where('jalur_id', $env['jalurA']->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));

        // Konfirmasi pengembalian kuota parsial 1x (dan panggil ulang harus idempoten).
        $this->actingAs($env['petugasA'])->post(route('petugas.inventory.kuota-parsial', [$reservasi, $aAnggota]))->assertSessionHasNoErrors();
        $this->actingAs($env['petugasA'])->post(route('petugas.inventory.kuota-parsial', [$reservasi, $aAnggota]))->assertSessionHasNoErrors();
        $this->assertSame(1, KuotaHarian::where('jalur_id', $env['jalurA']->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));
        $this->assertSame(1, $reservasi->fresh()->kuota_dikembalikan_jumlah);

        $this->actingAs($env['petugasA'])->post(route('petugas.inventory.verifikasi-berangkat', $reservasi))->assertSessionHasNoErrors();

        // 14, 15, 16. Anggota tidak_hadir ditolak kirim SOS; anggota hadir (ketua) mengirim SOS -> petugas menangani & buka kembali.
        $this->actingAs($anggota)->post(route('pendaki.sos.kirim', $reservasi), [
            'jenis_kejadian' => 'cedera',
            'keterangan' => 'Tidak boleh lolos',
            'jumlah_korban' => 1,
            'posisi_manual' => 'Rumah',
        ])->assertSessionHasErrors('sos');

        $this->actingAs($ketua)->post(route('pendaki.sos.kirim', $reservasi), [
            'jenis_kejadian' => 'cedera',
            'keterangan' => 'Kaki kram di Pos 2',
            'jumlah_korban' => 1,
            'posisi_manual' => 'Pos 2 Aia Batumbuk',
        ])->assertSessionHasNoErrors();
        $sos = LaporanDarurat::sole();

        $this->actingAs($env['petugasB'])->post(route('petugas.sos.status', $sos), [
            'status' => 'diterima',
            'catatan_penanganan' => 'Basecamp B menerima',
        ])->assertSessionHasNoErrors();
        $this->actingAs($env['petugasA'])->post(route('petugas.sos.status', $sos), [
            'status' => 'ditangani',
            'catatan_penanganan' => 'Tim menuju lokasi',
        ])->assertSessionHasNoErrors();
        $this->actingAs($env['petugasA'])->post(route('petugas.sos.status', $sos), [
            'status' => 'selesai',
            'catatan_penanganan' => 'Korban berhasil dievakuasi',
        ])->assertSessionHasNoErrors();
        $this->actingAs($env['petugasB'])->post(route('petugas.sos.status', $sos), [
            'status' => 'ditangani',
            'catatan_penanganan' => 'Perlu pemeriksaan ulang di pos',
        ])->assertSessionHasNoErrors();
        $this->assertSame('ditangani', $sos->fresh()->status);
        $this->assertSame(['kirim', 'terima', 'tangani', 'selesai', 'buka_kembali'], RiwayatLaporanDarurat::orderBy('id')->pluck('aksi')->all());

        // 17 & 18. Check-out di jalur berbeda (Petugas B) + Inventory Log ada_selisih (wajib catatan_pelanggaran).
        $this->actingAs($env['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $reservasi), [
            'jumlah_turun' => [$items[0]->id => 3, $items[1]->id => 3],
            'catatan_pelanggaran' => '',
        ])->assertSessionHasErrors('catatan_pelanggaran');

        $this->actingAs($env['petugasB'])->post(route('petugas.inventory.evaluasi-checkout', $reservasi), [
            'jumlah_turun' => [$items[0]->id => 3, $items[1]->id => 3],
            'catatan_pelanggaran' => 'Sanksi teguran kurang 1 botol',
        ])->assertSessionHasNoErrors();
        $this->assertSame('ada_selisih', $log->fresh()->status);

        // 19. Check-out ketua (satu-satunya yang hadir; anggota lainnya tidak_hadir) -> reservasi selesai.
        $this->actingAs($env['petugasB'])->post(route('petugas.inventory.checkout.anggota', [$reservasi, $aKetua]))
            ->assertSessionHasNoErrors();

        $reservasi->refresh();
        $this->assertSame('selesai', $reservasi->status);
        $this->assertSame($env['jalurB']->id, $reservasi->checkout_jalur_id);
        $this->assertNotNull($reservasi->checkout_at);

        // Setelah reservasi selesai, koreksi Inventory ditolak.
        $this->actingAs($env['petugasA'])->post(route('petugas.inventory.koreksi-checkin', [$reservasi, $items[0]]), [
            'jumlah_setelah_koreksi' => 1,
            'satuan' => 'botol',
            'alasan' => 'Ditolak karena selesai',
        ])->assertSessionHasErrors('inventory');
        $this->actingAs($env['petugasB'])->post(route('petugas.inventory.koreksi-checkout', [$reservasi, $items[0]]), [
            'jumlah_setelah_koreksi' => 1,
            'satuan' => 'botol',
            'alasan' => 'Ditolak karena selesai',
        ])->assertSessionHasErrors('inventory');
    }

    public function test_skenario_b_pembatalan_lunas_penarikan_anti_duplikasi_dan_kuota_sekali(): void
    {
        $env = $this->siapkanJalurDanPetugas();
        $tanggal = today()->addDays(8)->toDateString();
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota = User::factory()->create(['jenis_kelamin' => 'L']);

        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $env['jalurA']->id,
            'jalur_turun_id' => $env['jalurA']->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota->kode_unik],
        ])->assertRedirect();

        $reservasi = Reservasi::sole();
        $reservasi->update(['status' => 'lunas', 'kode_pemesanan' => 'PMS-INT00001']);
        $this->assertSame(2, KuotaHarian::where('jalur_id', $env['jalurA']->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));

        // Ketua ajukan pembatalan -> menunggu_persetujuan_pembatalan.
        $this->actingAs($ketua)->post(route('pendaki.reservasi.batal', $reservasi), [
            'alasan_pengajuan' => 'Jadwal berubah',
        ])->assertSessionHasNoErrors();
        $this->assertSame('menunggu_persetujuan_pembatalan', $reservasi->fresh()->status);

        // Selama menunggu persetujuan pembatalan, reservasi duplikat lintas jalur tetap ditolak.
        $anggotaLain = User::factory()->create(['jenis_kelamin' => 'L']);
        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $env['jalurB']->id,
            'jalur_turun_id' => $env['jalurB']->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggotaLain->kode_unik],
        ])->assertSessionHasErrors('tanggal_pendakian');

        // Ketua menarik pengajuan -> kembali lunas.
        $this->actingAs($ketua)->post(route('pendaki.reservasi.batal.tarik', $reservasi))->assertSessionHasNoErrors();
        $this->assertSame('lunas', $reservasi->fresh()->status);

        // Ketua mengajukan kembali -> petugas jalur naik menyetujui -> dibatalkan & kuota kembali tepat 1x.
        $this->actingAs($ketua)->post(route('pendaki.reservasi.batal', $reservasi))->assertSessionHasNoErrors();
        $this->actingAs($env['petugasA'])->post(route('petugas.pembatalan.putuskan', $reservasi), [
            'keputusan' => 'setujui',
            'catatan_keputusan' => 'Disetujui',
        ])->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $reservasi->fresh()->status);
        $this->assertSame(0, KuotaHarian::where('jalur_id', $env['jalurA']->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));

        // Panggilan kembalikanKuota ulang tidak mengurangi kuota kedua kali.
        $this->assertFalse(app(KuotaService::class)->kembalikanKuota($reservasi->fresh(), 'dibatalkan_ketua'));
        $this->assertSame(0, KuotaHarian::where('jalur_id', $env['jalurA']->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));
        $this->assertSame(['ditarik_ketua', 'disetujui'], PengajuanPembatalan::orderBy('id')->pluck('status')->all());
    }

    public function test_skenario_c_pembayaran_pasca_tenggat_dan_tanpa_reset_batas_waktu(): void
    {
        Storage::fake('local');
        $env = $this->siapkanJalurDanPetugas();
        $ketua1 = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota1 = User::factory()->create(['jenis_kelamin' => 'L']);
        $ketua2 = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota2 = User::factory()->create(['jenis_kelamin' => 'L']);
        $tgl1 = today()->addDays(9)->toDateString();
        $tgl2 = today()->addDays(10)->toDateString();

        // Kasus 1: Bukti diunggah tepat waktu, ditolak, diunggah ulang (tanpa reset tenggat), lalu disetujui SETELAH 24 jam.
        $this->actingAs($ketua1)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $env['jalurA']->id,
            'jalur_turun_id' => $env['jalurA']->id,
            'tanggal_pendakian' => $tgl1,
            'anggota_kode_unik' => [$anggota1->kode_unik],
        ])->assertRedirect();
        $r1 = Reservasi::latest('id')->first();
        $batasAsli1 = $r1->batas_pembayaran_at->toDateTimeString();

        $this->actingAs($ketua1)->post(route('pendaki.pembayaran.unggah', $r1), [
            'nominal' => 20000,
            'bukti_transfer' => UploadedFile::fake()->create('b1.jpg', 30, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $this->actingAs($env['petugasA'])->post(route('petugas.pembayaran.verifikasi', $r1->pembayaran()->latest('id')->first()), [
            'keputusan' => 'tolak',
            'catatan_penolakan' => 'Kurang jelas',
        ])->assertSessionHasNoErrors();

        $this->travel(10)->hours();
        $this->actingAs($ketua1)->post(route('pendaki.pembayaran.unggah', $r1), [
            'nominal' => 25000,
            'bukti_transfer' => UploadedFile::fake()->create('b2.jpg', 30, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $bayar1Baru = $r1->pembayaran()->latest('id')->first();
        $this->assertSame($batasAsli1, $bayar1Baru->batas_waktu->toDateTimeString());

        // Lewati tenggat 24 jam total (+15 jam lagi = 25 jam).
        $this->travel(15)->hours();
        $this->assertSame(0, app(ReservasiExpiryService::class)->bersihkan());
        $this->actingAs($env['petugasA'])->post(route('petugas.pembayaran.verifikasi', $bayar1Baru), [
            'keputusan' => 'terima',
        ])->assertSessionHasNoErrors();
        $this->assertSame('lunas', $r1->fresh()->status);

        // Kasus 2: Bukti diunggah tepat waktu, tetapi ditolak SETELAH tenggat -> langsung dibatalkan & kuota kembali.
        $this->actingAs($ketua2)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $env['jalurA']->id,
            'jalur_turun_id' => $env['jalurA']->id,
            'tanggal_pendakian' => $tgl2,
            'anggota_kode_unik' => [$anggota2->kode_unik],
        ])->assertRedirect();
        $r2 = Reservasi::latest('id')->first();

        $this->actingAs($ketua2)->post(route('pendaki.pembayaran.unggah', $r2), [
            'nominal' => 25000,
            'bukti_transfer' => UploadedFile::fake()->create('b3.jpg', 30, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $bayar2 = $r2->pembayaran()->latest('id')->first();

        $this->travel(25)->hours();
        $this->actingAs($env['petugasA'])->post(route('petugas.pembayaran.verifikasi', $bayar2), [
            'keputusan' => 'tolak',
            'catatan_penolakan' => 'Rekening tujuan salah',
        ])->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $r2->fresh()->status);
        $this->assertSame('pembayaran_ditolak_lewat_batas', $r2->fresh()->alasan_pembatalan);
        $this->assertSame(0, KuotaHarian::where('jalur_id', $env['jalurA']->id)->whereDate('tanggal', $tgl2)->value('kuota_terpakai'));
    }

    public function test_skenario_d_fallback_informasi_cuaca_manual_kedaluwarsa_dan_pemulihan_api(): void
    {
        $env = $this->siapkanJalurDanPetugas();

        // Urutan respons Open-Meteo: gagal -> gagal -> gagal -> pulih.
        Http::fake([
            'api.open-meteo.com/*' => Http::sequence()
                ->pushStatus(500)
                ->pushStatus(500)
                ->pushStatus(500)
                ->push([
                    'current' => [
                        'time' => '2026-12-06T21:00',
                        'temperature_2m' => 12.0,
                        'precipitation' => 0.2,
                        'weather_code' => 2,
                        'wind_speed_10m' => 14.5,
                        'wind_gusts_10m' => 25.0,
                    ],
                    'hourly' => ['time' => ['2026-12-06T21:00'], 'precipitation_probability' => [40]],
                ]),
        ]);

        // 1 & 2. API gagal; petugas buat informasi cuaca manual (6 jam).
        $this->actingAs($env['petugasA'])->post(route('petugas.cuaca.store'), [
            'kategori' => 'Waspada',
            'keterangan' => 'Angin kencang di puncak',
            'durasi_jam' => 6,
        ])->assertSessionHasNoErrors();

        // 3. Selama < 6 jam, informasi manual tampil sebagai fallback aktif.
        $this->get('/cuaca')->assertOk()->assertSee('Angin kencang di puncak')->assertSee('Waspada');

        // 4. Setelah > 6 jam, manual kedaluwarsa dan tidak digunakan lagi (tidak menyatakan aman/Normal).
        $this->travel(7)->hours();
        $this->get('/cuaca')->assertOk()
            ->assertDontSee('Angin kencang di puncak')
            ->assertSee('Informasi cuaca sementara tidak tersedia');
        $this->assertSame('berakhir', InformasiCuacaManual::latest('id')->first()->status);

        // Buat manual baru, lalu simulasikan API kembali pulih.
        $this->actingAs($env['petugasB'])->post(route('petugas.cuaca.store'), [
            'kategori' => 'Peringatan',
            'keterangan' => 'Hujan lebat di pos 1',
            'durasi_jam' => 3,
        ])->assertSessionHasNoErrors();
        $manualBaru = InformasiCuacaManual::latest('id')->first();

        // Pastikan masih aktif saat API gagal.
        $this->get('/cuaca')->assertOk()->assertSee('Hujan lebat di pos 1');

        // 5 & 6. API kembali tersedia -> data API menjadi sumber aktif (tanpa klasifikasi otomatis) & manual digantikan_api.
        $this->get('/cuaca')->assertOk()
            ->assertSee('Curah hujan')
            ->assertSee('menunggu validasi ambang batas')
            ->assertDontSee('Hujan lebat di pos 1');
        $this->assertSame('digantikan_api', $manualBaru->fresh()->status);

        // 7. Seluruh riwayat perubahan cuaca manual tersimpan.
        $aksi = RiwayatCuacaManual::orderBy('id')->pluck('aksi')->all();
        $this->assertSame(['buat', 'kedaluwarsa', 'buat', 'nonaktif_api_pulih'], $aksi);
    }
}
