<?php

namespace Tests\Feature;

use App\Models\DokumenReservasi;
use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\User;
use App\Services\ReservasiExpiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifikasiDokumenTest extends TestCase
{
    use RefreshDatabase;

    private function buatReservasiWajibAkta(): array
    {
        Storage::fake('local');
        $jalurA = Jalur::factory()->create(['nama_jalur' => 'Aia Batumbuk', 'kuota_maksimal_per_hari' => 10]);
        $jalurB = Jalur::factory()->create(['nama_jalur' => 'Bukik Bulek', 'kuota_maksimal_per_hari' => 10]);
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota = User::factory()->create(['jenis_kelamin' => 'P']);
        $petugasA = User::factory()->petugas($jalurA->id)->create();
        $petugasB = User::factory()->petugas($jalurB->id)->create();
        $tanggal = today()->addDays(5)->toDateString();

        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurB->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota->kode_unik],
            'file_akta_nikah' => UploadedFile::fake()->create('akta1.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $reservasi = Reservasi::sole();

        return compact('jalurA', 'jalurB', 'ketua', 'anggota', 'petugasA', 'petugasB', 'tanggal', 'reservasi');
    }

    public function test_sla_lebih_dari_24_jam_tidak_otomatis_membatalkan_reservasi(): void
    {
        $ctx = $this->buatReservasiWajibAkta();
        $ctx['reservasi']->update(['dokumen_masuk_antrean_at' => now()->subHours(30)]);

        $this->assertSame(0, app(ReservasiExpiryService::class)->bersihkan());
        $this->assertSame('menunggu_verifikasi_dokumen', $ctx['reservasi']->fresh()->status);

        $this->actingAs($ctx['petugasA'])
            ->get(route('petugas.dokumen.index'))
            ->assertOk()
            ->assertSee('Melewati SLA 24 jam');
    }

    public function test_persetujuan_dokumen_menerbitkan_kode_bayar_dan_batas_24_jam(): void
    {
        $ctx = $this->buatReservasiWajibAkta();

        // Petugas jalur lain ditolak 403.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.dokumen.verifikasi', $ctx['reservasi']), [
            'keputusan' => 'setujui',
        ])->assertForbidden();

        // Petugas jalur naik menyetujui.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.dokumen.verifikasi', $ctx['reservasi']), [
            'keputusan' => 'setujui',
        ])->assertSessionHasNoErrors();

        $r = $ctx['reservasi']->fresh();
        $this->assertSame('menunggu_pembayaran', $r->status);
        $this->assertNotNull($r->kode_bayar);
        $this->assertNotNull($r->batas_pembayaran_at);
        $this->assertEqualsWithDelta(24 * 3600, now()->diffInSeconds($r->batas_pembayaran_at), 10);
        $this->assertSame('disetujui', DokumenReservasi::sole()->status);
        $this->assertSame(1, Pembayaran::where('reservasi_id', $r->id)->where('status', 'menunggu_bukti')->count());
    }

    public function test_penolakan_pertama_beri_12_jam_unggah_ulang_simpan_riwayat_dan_penolakan_kedua_batal(): void
    {
        $ctx = $this->buatReservasiWajibAkta();
        $r = $ctx['reservasi'];

        // Penolakan ke-1 wajib catatan, memberi 12 jam, kuota tetap ditahan (2).
        $this->actingAs($ctx['petugasA'])->post(route('petugas.dokumen.verifikasi', $r), [
            'keputusan' => 'tolak',
            'catatan_penolakan' => 'Foto buram',
        ])->assertSessionHasNoErrors();

        $r->refresh();
        $this->assertSame('menunggu_verifikasi_dokumen', $r->status);
        $this->assertSame(1, $r->jumlah_penolakan_dokumen);
        $this->assertNotNull($r->batas_unggah_ulang_dokumen);
        $this->assertEqualsWithDelta(12 * 3600, now()->diffInSeconds($r->batas_unggah_ulang_dokumen), 10);
        $this->assertSame(2, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));

        // Anggota bukan ketua ditolak unggah ulang.
        $this->actingAs($ctx['anggota'])->post(route('pendaki.reservasi.dokumen.unggah', $r), [
            'file_akta_nikah' => UploadedFile::fake()->create('akta2.pdf', 100, 'application/pdf'),
        ])->assertForbidden();

        // Ketua unggah ulang -> percobaan_ke = 2, riwayat ke-1 tetap tersimpan.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.reservasi.dokumen.unggah', $r), [
            'file_akta_nikah' => UploadedFile::fake()->create('akta2.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $riwayat = DokumenReservasi::where('reservasi_id', $r->id)->orderBy('percobaan_ke')->get();
        $this->assertCount(2, $riwayat);
        $this->assertSame(['ditolak', 'menunggu_verifikasi'], $riwayat->pluck('status')->all());
        $this->assertSame('Foto buram', $riwayat[0]->catatan_penolakan);

        // Penolakan ke-2 -> batal dan kuota kembali 1x (menjadi 0).
        $this->actingAs($ctx['petugasA'])->post(route('petugas.dokumen.verifikasi', $r), [
            'keputusan' => 'tolak',
            'catatan_penolakan' => 'Dokumen tidak sesuai',
        ])->assertSessionHasNoErrors();

        $r->refresh();
        $this->assertSame('dibatalkan', $r->status);
        $this->assertSame('dokumen_ditolak_2x', $r->alasan_pembatalan);
        $this->assertNotNull($r->kuota_dikembalikan_at);
        $this->assertSame(2, $r->kuota_dikembalikan_jumlah);
        $this->assertSame(0, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));
    }

    public function test_kedaluwarsa_12_jam_tanpa_unggah_ulang_membatalkan_dan_mengembalikan_kuota_sekali(): void
    {
        $ctx = $this->buatReservasiWajibAkta();
        $r = $ctx['reservasi'];

        $this->actingAs($ctx['petugasA'])->post(route('petugas.dokumen.verifikasi', $r), [
            'keputusan' => 'tolak',
            'catatan_penolakan' => 'Kurang jelas',
        ])->assertSessionHasNoErrors();

        $r->update(['batas_unggah_ulang_dokumen' => now()->subMinute()]);

        $expiry = app(ReservasiExpiryService::class);
        $this->assertSame(1, $expiry->bersihkan());
        $this->assertSame(0, $expiry->bersihkan()); // idempoten

        $r->refresh();
        $this->assertSame('dibatalkan', $r->status);
        $this->assertSame('dokumen_kedaluwarsa_12_jam', $r->alasan_pembatalan);
        $this->assertSame(0, KuotaHarian::where('jalur_id', $ctx['jalurA']->id)->whereDate('tanggal', $ctx['tanggal'])->value('kuota_terpakai'));
    }
}
