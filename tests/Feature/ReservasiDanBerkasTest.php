<?php

namespace Tests\Feature;

use App\Models\DokumenReservasi;
use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\User;
use App\Services\KuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ReservasiDanBerkasTest extends TestCase
{
    use RefreshDatabase;

    private function jalurSepasang(): array
    {
        return [
            Jalur::factory()->create(['nama_jalur' => 'Aia Batumbuk', 'kuota_maksimal_per_hari' => 10]),
            Jalur::factory()->create(['nama_jalur' => 'Bukik Bulek', 'kuota_maksimal_per_hari' => 10]),
        ];
    }

    public function test_reservasi_mengurangi_kuota_dan_ditolak_bila_tidak_cukup(): void
    {
        [$jalurA, $jalurB] = $this->jalurSepasang();
        $tanggal = today()->addDays(5)->toDateString();
        KuotaHarian::create(['jalur_id' => $jalurA->id, 'tanggal' => $tanggal, 'kuota_maksimal' => 2, 'kuota_terpakai' => 0]);

        $ketua1 = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota1 = User::factory()->create(['jenis_kelamin' => 'L']);

        $this->actingAs($ketua1)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurB->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota1->kode_unik],
        ])->assertRedirect();

        $this->assertSame(2, KuotaHarian::where('jalur_id', $jalurA->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));

        // Slot sudah penuh (2/2), reservasi berikutnya harus ditolak.
        $ketua2 = User::factory()->create(['jenis_kelamin' => 'P']);
        $anggota2 = User::factory()->create(['jenis_kelamin' => 'P']);
        $this->actingAs($ketua2)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota2->kode_unik],
        ])->assertSessionHasErrors('tanggal_pendakian');

        $this->assertSame(1, Reservasi::count());
        $this->assertSame(2, KuotaHarian::where('jalur_id', $jalurA->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));
    }

    public function test_reservasi_ganda_tanggal_sama_ditolak_lintas_jalur_termasuk_menunggu_persetujuan_pembatalan(): void
    {
        [$jalurA, $jalurB] = $this->jalurSepasang();
        $tanggal = today()->addDays(6)->toDateString();

        $ketua1 = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota = User::factory()->create(['jenis_kelamin' => 'L']);
        $ketua2 = User::factory()->create(['jenis_kelamin' => 'L']);

        // Reservasi pertama di jalur A, lalu ubah ke menunggu_persetujuan_pembatalan (masih aktif).
        $this->actingAs($ketua1)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota->kode_unik],
        ])->assertRedirect();
        Reservasi::first()->update(['status' => 'menunggu_persetujuan_pembatalan']);

        // Ketua 1 mencoba pesan lagi di jalur B pada tanggal sama -> ditolak.
        $anggotaLain = User::factory()->create(['jenis_kelamin' => 'L']);
        $this->actingAs($ketua1)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurB->id,
            'jalur_turun_id' => $jalurB->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggotaLain->kode_unik],
        ])->assertSessionHasErrors('tanggal_pendakian');

        // Ketua 2 mengajak anggota yang sama di jalur B pada tanggal sama -> ditolak.
        $this->actingAs($ketua2)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurB->id,
            'jalur_turun_id' => $jalurB->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota->kode_unik],
        ])->assertSessionHasErrors('tanggal_pendakian');

        $this->assertSame(1, Reservasi::count());
    }

    public function test_reservasi_baru_diperbolehkan_bila_reservasi_lama_selesai_atau_dibatalkan(): void
    {
        [$jalurA, $jalurB] = $this->jalurSepasang();
        $tanggal = today()->addDays(7)->toDateString();
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);

        foreach (['selesai', 'dibatalkan'] as $statusLama) {
            $lama = Reservasi::factory()->create([
                'pendaki_id' => $ketua->id,
                'jalur_naik_id' => $jalurA->id,
                'jalur_turun_id' => $jalurA->id,
                'tanggal_pendakian' => $tanggal,
                'status' => $statusLama,
            ]);
            $lama->anggota()->create([
                'user_id' => $ketua->id,
                'nama' => $ketua->nama,
                'jenis_kelamin' => $ketua->jenis_kelamin,
                'kode_unik' => $ketua->kode_unik,
                'is_ketua_kelompok' => true,
            ]);
        }

        $anggotaBaru = User::factory()->create(['jenis_kelamin' => 'L']);
        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurB->id,
            'jalur_turun_id' => $jalurB->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggotaBaru->kode_unik],
        ])->assertRedirect();

        $this->assertSame(3, Reservasi::count());
    }

    public function test_pendakian_sendiri_satu_orang_ditolak(): void
    {
        [$jalurA] = $this->jalurSepasang();
        $tanggal = today()->addDays(7)->toDateString();
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);

        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
        ])->assertSessionHasErrors('anggota_kode_unik');

        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [''],
        ])->assertSessionHasErrors('anggota_kode_unik');

        $this->assertSame(0, Reservasi::count());
    }

    public function test_dua_orang_beda_jenis_kelamin_wajib_akta_nikah_dan_tanpa_kode_bayar(): void
    {
        Storage::fake('local');
        [$jalurA] = $this->jalurSepasang();
        $tanggal = today()->addDays(8)->toDateString();
        $ketuaL = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggotaP = User::factory()->create(['jenis_kelamin' => 'P']);

        // Tanpa akta nikah -> ditolak, kuota tidak berkurang.
        $this->actingAs($ketuaL)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggotaP->kode_unik],
        ])->assertSessionHasErrors('file_akta_nikah');
        $this->assertSame(0, Reservasi::count());

        // Dengan akta nikah -> masuk menunggu_verifikasi_dokumen tanpa kode_bayar.
        $file = UploadedFile::fake()->create('akta.pdf', 100, 'application/pdf');
        $this->actingAs($ketuaL)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggotaP->kode_unik],
            'file_akta_nikah' => $file,
        ])->assertRedirect();

        $reservasi = Reservasi::sole();
        $this->assertSame('menunggu_verifikasi_dokumen', $reservasi->status);
        $this->assertNull($reservasi->kode_bayar);
        $this->assertNotNull($reservasi->dokumen_masuk_antrean_at);
        $this->assertNotNull($reservasi->file_akta_nikah);
        Storage::disk('local')->assertExists($reservasi->file_akta_nikah);

        $dok = DokumenReservasi::sole();
        $this->assertSame(1, $dok->percobaan_ke);
        $this->assertSame('menunggu_verifikasi', $dok->status);
        $this->assertSame(0, Pembayaran::count());
        $this->assertSame(2, $reservasi->anggota()->count());
        $this->assertSame(1, $reservasi->anggota()->where('is_ketua_kelompok', true)->count());
    }

    public function test_komposisi_lain_langsung_menunggu_pembayaran_dengan_kode_bayar(): void
    {
        [$jalurA] = $this->jalurSepasang();
        $ketuaL = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggotaL = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggotaP = User::factory()->create(['jenis_kelamin' => 'P']);

        // 2 orang sesama jenis dan 3 orang beda jenis -> keduanya tidak wajib akta nikah.
        $skenario = [
            [today()->addDays(10)->toDateString(), [$anggotaL->kode_unik]],
            [today()->addDays(11)->toDateString(), [$anggotaL->kode_unik, $anggotaP->kode_unik]],
        ];

        foreach ($skenario as [$tanggal, $kodeTambahan]) {
            $this->actingAs($ketuaL)->post(route('pendaki.reservasi.store'), [
                'jalur_naik_id' => $jalurA->id,
                'jalur_turun_id' => $jalurA->id,
                'tanggal_pendakian' => $tanggal,
                'anggota_kode_unik' => $kodeTambahan,
            ])->assertRedirect();
        }

        $semua = Reservasi::orderBy('id')->get();
        $this->assertCount(2, $semua);
        foreach ($semua as $r) {
            $this->assertSame('menunggu_pembayaran', $r->status);
            $this->assertNotNull($r->kode_bayar);
            $this->assertNotNull($r->batas_pembayaran_at);
            $this->assertSame(1, $r->pembayaran()->where('status', 'menunggu_bukti')->count());
        }
    }

    public function test_anggota_duplikat_dan_kode_ketua_dalam_rombongan_ditolak(): void
    {
        [$jalurA] = $this->jalurSepasang();
        $tanggal = today()->addDays(12)->toDateString();
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota = User::factory()->create(['jenis_kelamin' => 'L']);

        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggota->kode_unik, $anggota->kode_unik],
        ])->assertSessionHasErrors('anggota_kode_unik');

        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$ketua->kode_unik],
        ])->assertSessionHasErrors('anggota_kode_unik');
    }

    public function test_kegagalan_transaksi_melakukan_rollback_kuota_dan_menghapus_berkas(): void
    {
        Storage::fake('local');
        [$jalurA] = $this->jalurSepasang();
        $tanggal = today()->addDays(13)->toDateString();
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggotaP = User::factory()->create(['jenis_kelamin' => 'P']);

        // Simulasikan kegagalan saat menyimpan dokumen_reservasi di tengah transaksi.
        DokumenReservasi::creating(function () {
            throw new RuntimeException('Simulasi gagal DB');
        });

        try {
            app(KuotaService::class)->pesan($ketua, [
                'jalur_naik_id' => $jalurA->id,
                'jalur_turun_id' => $jalurA->id,
                'tanggal_pendakian' => $tanggal,
                'anggota_kode_unik' => [$anggotaP->kode_unik],
            ], UploadedFile::fake()->create('akta.pdf', 50, 'application/pdf'));
            $this->fail('Seharusnya melempar RuntimeException');
        } catch (RuntimeException) {
            // diharapkan
        } finally {
            DokumenReservasi::flushEventListeners();
        }

        $this->assertSame(0, Reservasi::count());
        $this->assertSame(0, (int) KuotaHarian::where('jalur_id', $jalurA->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));
        $this->assertSame([], Storage::disk('local')->allFiles('akta-nikah'));
    }

    public function test_pembersihan_kedaluwarsa_melepas_kuota_sebelum_reservasi_baru(): void
    {
        [$jalurA] = $this->jalurSepasang();
        $tanggal = today()->addDays(14)->toDateString();
        KuotaHarian::create(['jalur_id' => $jalurA->id, 'tanggal' => $tanggal, 'kuota_maksimal' => 2, 'kuota_terpakai' => 2]);

        $lama = Reservasi::factory()->create([
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
            'jumlah_pendaki' => 2,
            'status' => 'menunggu_pembayaran',
            'batas_pembayaran_at' => now()->subMinute(),
        ]);
        $lama->pembayaran()->create(['status' => 'menunggu_bukti', 'batas_waktu' => now()->subMinute()]);

        $ketuaBaru = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggotaBaru = User::factory()->create(['jenis_kelamin' => 'L']);
        $this->actingAs($ketuaBaru)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => $tanggal,
            'anggota_kode_unik' => [$anggotaBaru->kode_unik],
        ])->assertRedirect();

        $this->assertSame('dibatalkan', $lama->fresh()->status);
        $this->assertSame('pembayaran_kedaluwarsa_24_jam', $lama->fresh()->alasan_pembatalan);
        $this->assertSame(2, KuotaHarian::where('jalur_id', $jalurA->id)->whereDate('tanggal', $tanggal)->value('kuota_terpakai'));
    }

    public function test_berkas_privat_hanya_dapat_diakses_pihak_berhak(): void
    {
        Storage::fake('local');
        [$jalurA] = $this->jalurSepasang();
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota = User::factory()->create(['jenis_kelamin' => 'P']);
        $asing = User::factory()->create(['jenis_kelamin' => 'L']);
        $petugas = User::factory()->petugas($jalurA->id)->create();

        $pathAkta = 'akta-nikah/uji-akta.pdf';
        $pathBukti = 'bukti-transfer/uji-bukti.jpg';
        Storage::disk('local')->put($pathAkta, 'isi-akta');
        Storage::disk('local')->put($pathBukti, 'isi-bukti');

        $reservasi = Reservasi::factory()->create([
            'pendaki_id' => $ketua->id,
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'file_akta_nikah' => $pathAkta,
        ]);
        $reservasi->anggota()->create(['user_id' => $ketua->id, 'nama' => $ketua->nama, 'jenis_kelamin' => 'L', 'kode_unik' => $ketua->kode_unik, 'is_ketua_kelompok' => true]);
        $reservasi->anggota()->create(['user_id' => $anggota->id, 'nama' => $anggota->nama, 'jenis_kelamin' => 'P', 'kode_unik' => $anggota->kode_unik]);
        $dok = $reservasi->dokumen()->create(['percobaan_ke' => 1, 'file_akta_nikah' => $pathAkta, 'status' => 'menunggu_verifikasi', 'masuk_antrean_at' => now()]);
        $bayar = $reservasi->pembayaran()->create(['bukti_transfer' => $pathBukti, 'status' => 'menunggu_verifikasi', 'batas_waktu' => now()->addDay()]);

        $urlAkta = route('berkas.akta-nikah', [$reservasi, $dok]);
        $urlBukti = route('berkas.bukti-transfer', [$reservasi, $bayar]);

        // Tamu -> 302 login.
        $this->get($urlAkta)->assertRedirect(route('login'));
        $this->get($urlBukti)->assertRedirect(route('login'));

        // Pendaki asing -> 403.
        $this->actingAs($asing)->get($urlAkta)->assertForbidden();
        $this->actingAs($asing)->get($urlBukti)->assertForbidden();

        // Ketua, anggota terdaftar, dan petugas -> 200.
        foreach ([$ketua, $anggota, $petugas] as $berhak) {
            $this->actingAs($berhak)->get($urlAkta)->assertOk();
            $this->actingAs($berhak)->get($urlBukti)->assertOk();
        }

        // Dokumen milik reservasi lain tidak boleh diakses lewat ID reservasi berbeda -> 404.
        $reservasiLain = Reservasi::factory()->create(['pendaki_id' => $ketua->id]);
        $this->actingAs($ketua)->get(route('berkas.akta-nikah', [$reservasiLain, $dok]))->assertNotFound();
    }

    public function test_lookup_kode_unik_tidak_membocorkan_pii(): void
    {
        $ketua = User::factory()->create();
        $target = User::factory()->create([
            'nama' => 'Siti Rahma',
            'nik' => '1371999999990001',
            'email' => 'siti@example.test',
            'no_hp' => '081299998888',
            'jenis_kelamin' => 'P',
            'kode_unik' => 'GTSITI01',
        ]);

        $res = $this->actingAs($ketua)->getJson(route('pendaki.anggota.lookup', ['kode_unik' => 'gtsiti01']))
            ->assertOk()
            ->assertExactJson([
                'nama' => 'Siti Rahma',
                'jenis_kelamin' => 'P',
                'kode_unik' => 'GTSITI01',
            ]);

        $raw = $res->getContent();
        $this->assertStringNotContainsString($target->nik, $raw);
        $this->assertStringNotContainsString($target->email, $raw);
        $this->assertStringNotContainsString($target->no_hp, $raw);

        $this->actingAs($ketua)->getJson(route('pendaki.anggota.lookup', ['kode_unik' => 'TIDAKADA']))->assertNotFound();
        auth()->logout();
        $this->getJson(route('pendaki.anggota.lookup', ['kode_unik' => 'GTSITI01']))->assertUnauthorized();
    }

    public function test_halaman_reservasi_pendaki_dan_petugas_dapat_dirender_tanpa_kebocoran_nik(): void
    {
        [$jalurA] = $this->jalurSepasang();
        $ketua = User::factory()->create(['nik' => '1371888877776666', 'jenis_kelamin' => 'L']);
        $anggota = User::factory()->create(['jenis_kelamin' => 'L']);
        $petugas = User::factory()->petugas($jalurA->id)->create();

        $this->actingAs($ketua)->get(route('pendaki.reservasi.create'))
            ->assertOk()
            ->assertSee('js/reservasi-form.js')
            ->assertSee('modal-konfirmasi-reservasi');
        $this->actingAs($ketua)->post(route('pendaki.reservasi.store'), [
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => today()->addDays(4)->toDateString(),
            'anggota_kode_unik' => [$anggota->kode_unik],
        ])->assertRedirect();

        $reservasi = Reservasi::sole();
        $this->actingAs($ketua)->get(route('pendaki.reservasi.index'))->assertOk()->assertSee($reservasi->kode_bayar);
        $this->actingAs($ketua)->get(route('pendaki.reservasi.show', $reservasi))
            ->assertOk()
            ->assertSee($reservasi->kode_bayar)
            ->assertSee('Status Reservasi:')
            ->assertSee('Status Pembayaran:')
            ->assertSee('accordion-detail-reservasi');
        $this->actingAs($petugas)->get(route('petugas.reservasi.index'))->assertOk()->assertSee($ketua->nama);
        $this->actingAs($petugas)->get(route('petugas.reservasi.index', ['q' => $reservasi->kode_bayar]))
            ->assertOk()
            ->assertSee($ketua->nama);
        $this->actingAs($petugas)->get(route('petugas.reservasi.index', ['q' => 'KODE-TIDAK-ADA']))
            ->assertOk()
            ->assertDontSee($ketua->nama);
        $this->actingAs($ketua)->getJson(route('pendaki.kuota.cek', [
            'jalur_id' => $jalurA->id,
            'tanggal' => today()->addDays(4)->toDateString(),
        ]))->assertOk()->assertExactJson([
            'efektif' => 10,
            'terpakai' => 2,
            'sisa' => 8,
        ]);
        $this->actingAs($petugas)->get(route('petugas.reservasi.show', $reservasi))
            ->assertOk()
            ->assertSee('Status Reservasi:')
            ->assertSee('Status Pembayaran:')
            ->assertSee('************6666')
            ->assertDontSee('1371888877776666');

        $this->fakeOpenMeteoGagal();
        $this->actingAs($petugas)->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Dasbor Operasional Petugas')
            ->assertSee('Verifikasi Dokumen (Jalur Tugas)')
            ->assertSee('SOS Aktif (Kedua Jalur)')
            ->assertSee('Kuota Hari Ini');
    }
}
