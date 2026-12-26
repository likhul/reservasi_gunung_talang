<?php

namespace Tests\Feature;

use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\Pembayaran;
use App\Models\PengajuanPembatalan;
use App\Models\Reservasi;
use App\Models\User;
use App\Services\KuotaService;
use App\Services\ReservasiExpiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembayaranDanPembatalanTest extends TestCase
{
    use RefreshDatabase;

    private function buatReservasiMenungguBayar(): array
    {
        Storage::fake('local');
        $jalurA = Jalur::factory()->create(['nama_jalur' => 'Aia Batumbuk', 'kuota_maksimal_per_hari' => 10]);
        $jalurB = Jalur::factory()->create(['nama_jalur' => 'Bukik Bulek', 'kuota_maksimal_per_hari' => 10]);
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota = User::factory()->create(['jenis_kelamin' => 'L']);
        $petugasA = User::factory()->petugas($jalurA->id)->create();
        $petugasB = User::factory()->petugas($jalurB->id)->create();
        $tanggal = today()->addDays(6)->toDateString();

        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurB->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota->kode_unik],
        ])->assertRedirect();

        $reservasi = Reservasi::sole();

        return compact('jalurA', 'jalurB', 'ketua', 'anggota', 'petugasA', 'petugasB', 'tanggal', 'reservasi');
    }

    public function test_unggah_ulang_tidak_reset_batas_waktu_dan_tolak_unggah_saat_menunggu_verifikasi(): void
    {
        $ctx = $this->buatReservasiMenungguBayar();
        $r = $ctx['reservasi'];
        $batasAsli = $r->batas_pembayaran_at->toDateTimeString();

        // Unggah bukti pertama.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.pembayaran.unggah', $r), [
            'nominal' => 40000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti1.jpg', 50, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        // Unggah baru ditolak selama masih ada bukti menunggu_verifikasi.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.pembayaran.unggah', $r), [
            'nominal' => 40000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti-dobel.jpg', 50, 'image/jpeg'),
        ])->assertSessionHasErrors('bukti_transfer');

        $bayar1 = Pembayaran::sole();
        $this->assertSame('menunggu_verifikasi', $bayar1->status);

        // Petugas jalur lain ditolak 403.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.pembayaran.verifikasi', $bayar1), [
            'keputusan' => 'terima',
        ])->assertForbidden();

        // Petugas jalur naik menolak saat masih dalam batas 24 jam.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.pembayaran.verifikasi', $bayar1), [
            'keputusan' => 'tolak',
            'catatan_penolakan' => 'Nominal kurang',
        ])->assertSessionHasNoErrors();

        $this->assertSame('menunggu_pembayaran', $r->fresh()->status);

        // Majukan waktu 3 jam lalu unggah ulang -> batas_waktu tetap mewarisi batas asli (tidak reset).
        $this->travel(3)->hours();
        $this->actingAs($ctx['ketua'])->post(route('pendaki.pembayaran.unggah', $r), [
            'nominal' => 50000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti2.jpg', 50, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        $riwayat = Pembayaran::where('reservasi_id', $r->id)->orderBy('id')->get();
        $this->assertCount(2, $riwayat);
        $this->assertSame('ditolak', $riwayat[0]->status);
        $this->assertSame('menunggu_verifikasi', $riwayat[1]->status);
        $this->assertSame($batasAsli, $riwayat[1]->batas_waktu->toDateTimeString());
        $this->assertSame($batasAsli, $r->fresh()->batas_pembayaran_at->toDateTimeString());
    }

    public function test_bukti_tepat_waktu_tetap_bisa_disetujui_setelah_24_jam(): void
    {
        $ctx = $this->buatReservasiMenungguBayar();
        $r = $ctx['reservasi'];

        $this->actingAs($ctx['ketua'])->post(route('pendaki.pembayaran.unggah', $r), [
            'nominal' => 50000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 50, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        $bayar = Pembayaran::sole();
        // Lewati batas 24 jam.
        $this->travel(25)->hours();

        // Expiry tidak boleh membatalkan karena sudah ada bukti menunggu_verifikasi.
        $this->assertSame(0, app(ReservasiExpiryService::class)->bersihkan());
        $this->assertSame('menunggu_pembayaran', $r->fresh()->status);

        // Petugas tetap bisa menyetujui -> lunas + kode_pemesanan terbit.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.pembayaran.verifikasi', $bayar), [
            'keputusan' => 'terima',
        ])->assertSessionHasNoErrors();

        $r->refresh();
        $this->assertSame('lunas', $r->status);
        $this->assertNotNull($r->kode_pemesanan);
        $this->assertSame('diterima', $bayar->fresh()->status);
    }

    public function test_bukti_tepat_waktu_ditolak_pasca_24_jam_langsung_batal_dan_kuota_kembali(): void
    {
        $ctx = $this->buatReservasiMenungguBayar();
        $r = $ctx['reservasi'];

        $this->actingAs($ctx['ketua'])->post(route('pendaki.pembayaran.unggah', $r), [
            'nominal' => 50000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 50, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        $bayar = Pembayaran::sole();
        $this->travel(25)->hours();

        $this->actingAs($ctx['petugasA'])->post(route('petugas.pembayaran.verifikasi', $bayar), [
            'keputusan' => 'tolak',
            'catatan_penolakan' => 'Bukti tidak valid',
        ])->assertSessionHasNoErrors();

        $r->refresh();
        $this->assertSame('dibatalkan', $r->status);
        $this->assertSame('pembayaran_ditolak_lewat_batas', $r->alasan_pembatalan);
        $this->assertNotNull($r->kuota_dikembalikan_at);
        $this->assertSame(0, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));
    }

    public function test_tanpa_bukti_lewat_24_jam_kedaluwarsa_via_command(): void
    {
        $ctx = $this->buatReservasiMenungguBayar();
        $r = $ctx['reservasi'];

        $this->travel(25)->hours();
        $exit = Artisan::call('reservasi:bersihkan-kedaluwarsa');

        $this->assertSame(0, $exit);
        $this->assertSame('dibatalkan', $r->fresh()->status);
        $this->assertSame('pembayaran_kedaluwarsa_24_jam', $r->fresh()->alasan_pembatalan);
        $this->assertSame('kedaluwarsa', Pembayaran::sole()->status);
        $this->assertSame(0, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));
    }

    public function test_anggota_tidak_bisa_batal_dan_pembatalan_belum_lunas_langsung_selesai_otomatis(): void
    {
        $ctx = $this->buatReservasiMenungguBayar();
        $r = $ctx['reservasi'];

        // Anggota ditolak 403.
        $this->actingAs($ctx['anggota'])->post(route('pendaki.reservasi.batal', $r), [
            'alasan_pengajuan' => 'Ingin batal',
        ])->assertForbidden();

        // Ketua membatalkan belum lunas -> langsung batal + kuota kembali 1x.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.reservasi.batal', $r), [
            'alasan_pengajuan' => 'Batal jadwal',
        ])->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $r->fresh()->status);
        $this->assertSame('dibatalkan_ketua', $r->fresh()->alasan_pembatalan);
        $pengajuan = PengajuanPembatalan::sole();
        $this->assertSame('langsung_belum_lunas', $pengajuan->jenis);
        $this->assertSame('selesai_otomatis', $pengajuan->status);
        $this->assertSame(0, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));
    }

    public function test_pembatalan_lunas_penarikan_penolakan_dan_persetujuan_petugas_jalur_naik(): void
    {
        $ctx = $this->buatReservasiMenungguBayar();
        $r = $ctx['reservasi'];
        $r->update(['status' => 'lunas', 'kode_pemesanan' => 'PMS-TEST0001']);

        // 1. Ketua ajukan pembatalan lunas -> menunggu_persetujuan_pembatalan, kuota tetap ditahan (2).
        $this->actingAs($ctx['ketua'])->post(route('pendaki.reservasi.batal', $r), [
            'alasan_pengajuan' => 'Ada keperluan',
        ])->assertSessionHasNoErrors();
        $this->assertSame('menunggu_persetujuan_pembatalan', $r->fresh()->status);
        $this->assertSame(2, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));

        // Anggota tidak boleh menarik permohonan.
        $this->actingAs($ctx['anggota'])->post(route('pendaki.reservasi.batal.tarik', $r))->assertForbidden();

        // 2. Ketua menarik permohonan -> ditarik_ketua, kembali lunas.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.reservasi.batal.tarik', $r))->assertSessionHasNoErrors();
        $this->assertSame('lunas', $r->fresh()->status);
        $this->assertSame('ditarik_ketua', PengajuanPembatalan::latest('id')->first()->status);

        // 3. Ajukan ulang -> petugas jalur lain ditolak 403, petugas jalur naik menolak -> kembali lunas.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.reservasi.batal', $r))->assertSessionHasNoErrors();
        $this->actingAs($ctx['petugasB'])->post(route('petugas.pembatalan.putuskan', $r), ['keputusan' => 'setujui'])->assertForbidden();
        $this->actingAs($ctx['petugasA'])->post(route('petugas.pembatalan.putuskan', $r), [
            'keputusan' => 'tolak',
            'catatan_keputusan' => 'Sudah mendekati hari H',
        ])->assertSessionHasNoErrors();
        $this->assertSame('lunas', $r->fresh()->status);
        $this->assertSame('ditolak', PengajuanPembatalan::latest('id')->first()->status);

        // 4. Ajukan ulang -> petugas jalur naik menyetujui -> dibatalkan & kuota kembali 1x.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.reservasi.batal', $r))->assertSessionHasNoErrors();
        $this->actingAs($ctx['petugasA'])->post(route('petugas.pembatalan.putuskan', $r), [
            'keputusan' => 'setujui',
            'catatan_keputusan' => 'Disetujui, refund di luar sistem',
        ])->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $r->fresh()->status);
        $this->assertSame('disetujui', PengajuanPembatalan::latest('id')->first()->status);
        $this->assertSame(3, PengajuanPembatalan::where('reservasi_id', $r->id)->count());
        $this->assertSame(0, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));
    }

    public function test_pengembalian_kuota_berulang_tidak_mengurangi_kuota_dua_kali_atau_negatif(): void
    {
        $ctx = $this->buatReservasiMenungguBayar();
        $r = $ctx['reservasi'];
        $kuotaService = app(KuotaService::class);

        $this->assertTrue($kuotaService->kembalikanKuota($r, 'dibatalkan_ketua'));
        $this->assertFalse($kuotaService->kembalikanKuota($r, 'dibatalkan_ketua'));
        $this->assertFalse($kuotaService->kembalikanKuota($r->fresh(), 'pembayaran_kedaluwarsa_24_jam'));

        $terpakai = KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai');
        $this->assertSame(0, $terpakai);
    }

    public function test_halaman_pembayaran_dan_antrean_petugas_dapat_dirender(): void
    {
        $ctx = $this->buatReservasiMenungguBayar();
        $r = $ctx['reservasi'];

        $this->actingAs($ctx['ketua'])->get(route('pendaki.pembayaran.show', $r))->assertOk()->assertSee($r->kode_bayar);
        $this->actingAs($ctx['ketua'])->get(route('pendaki.reservasi.show', $r))->assertOk()->assertSee('Batalkan Reservasi');
        $this->actingAs($ctx['anggota'])->get(route('pendaki.reservasi.show', $r))->assertOk()->assertDontSee('Batalkan Reservasi');
        $this->actingAs($ctx['petugasA'])->get(route('petugas.pembayaran.index'))->assertOk();
        $this->actingAs($ctx['petugasA'])->get(route('petugas.pembatalan.index'))->assertOk();
    }
}
