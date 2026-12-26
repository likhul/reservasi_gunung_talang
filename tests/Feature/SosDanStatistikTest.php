<?php

namespace Tests\Feature;

use App\Models\Jalur;
use App\Models\LaporanDarurat;
use App\Models\Reservasi;
use App\Models\RiwayatLaporanDarurat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SosDanStatistikTest extends TestCase
{
    use RefreshDatabase;

    private function buatPendakianAktif(): array
    {
        $jalurA = Jalur::factory()->create(['nama_jalur' => 'Aia Batumbuk']);
        $jalurB = Jalur::factory()->create(['nama_jalur' => 'Bukik Bulek']);
        $ketua = User::factory()->create(['jenis_kelamin' => 'L']);
        $anggota = User::factory()->create(['jenis_kelamin' => 'L']);
        $asing = User::factory()->create(['jenis_kelamin' => 'P']);
        $petugasA = User::factory()->petugas($jalurA->id)->create();
        $petugasB = User::factory()->petugas($jalurB->id)->create();

        $reservasi = Reservasi::factory()->create([
            'pendaki_id' => $ketua->id,
            'jalur_naik_id' => $jalurA->id,
            'jalur_turun_id' => $jalurB->id,
            'tanggal_pendakian' => today()->toDateString(),
            'jumlah_pendaki' => 2,
            'status' => 'pendakian_aktif',
            'checkin_at' => now()->subHour(),
        ]);
        $reservasi->anggota()->create([
            'user_id' => $ketua->id, 'nama' => $ketua->nama, 'jenis_kelamin' => 'L',
            'kode_unik' => $ketua->kode_unik, 'is_ketua_kelompok' => true, 'status_kehadiran' => 'hadir', 'checkin_at' => now()->subHour(),
        ]);
        $reservasi->anggota()->create([
            'user_id' => $anggota->id, 'nama' => $anggota->nama, 'jenis_kelamin' => 'L',
            'kode_unik' => $anggota->kode_unik, 'is_ketua_kelompok' => false, 'status_kehadiran' => 'hadir', 'checkin_at' => now()->subHour(),
        ]);

        return compact('jalurA', 'jalurB', 'ketua', 'anggota', 'asing', 'petugasA', 'petugasB', 'reservasi');
    }

    public function test_sos_ditolak_jika_bukan_pendakian_aktif_atau_bukan_anggota(): void
    {
        $ctx = $this->buatPendakianAktif();
        $r = $ctx['reservasi'];
        $payload = [
            'jenis_kejadian' => 'cedera',
            'keterangan' => 'Kaki terkilir',
            'jumlah_korban' => 1,
            'posisi_manual' => 'Pos 2',
        ];

        // Pendaki asing (bukan anggota) ditolak 403.
        $this->actingAs($ctx['asing'])->post(route('pendaki.sos.kirim', $r), $payload)->assertForbidden();
        $this->actingAs($ctx['asing'])->get(route('pendaki.sos.show', $r))->assertForbidden();

        // Status bukan pendakian_aktif ditolak.
        $r->update(['status' => 'lunas']);
        $this->actingAs($ctx['ketua'])->post(route('pendaki.sos.kirim', $r), $payload)->assertSessionHasErrors('sos');
        $this->assertSame(0, LaporanDarurat::count());
    }

    public function test_sos_hanya_boleh_dikirim_anggota_berstatus_hadir(): void
    {
        $ctx = $this->buatPendakianAktif();
        $r = $ctx['reservasi'];
        $payload = [
            'jenis_kejadian' => 'cedera',
            'keterangan' => 'Minta bantuan',
            'jumlah_korban' => 1,
            'posisi_manual' => 'Pos 2',
        ];

        $anggotaRecord = $r->anggota()->where('user_id', $ctx['anggota']->id)->firstOrFail();

        foreach (['belum_checkin', 'tidak_hadir', 'sudah_checkout'] as $statusNonHadir) {
            $anggotaRecord->update(['status_kehadiran' => $statusNonHadir]);

            $this->actingAs($ctx['anggota'])
                ->post(route('pendaki.sos.kirim', $r), $payload)
                ->assertSessionHasErrors('sos');

            $this->actingAs($ctx['anggota'])
                ->get(route('pendaki.sos.show', $r))
                ->assertOk()
                ->assertDontSee('Kirim Laporan SOS');

            $this->actingAs($ctx['anggota'])
                ->get(route('pendaki.reservasi.show', $r))
                ->assertOk()
                ->assertDontSee(route('pendaki.sos.show', $r));
        }

        $this->assertSame(0, LaporanDarurat::count());

        // Kembalikan ke status hadir -> diperbolehkan mengirim SOS dan kedua petugas tetap bisa menanganinya.
        $anggotaRecord->update(['status_kehadiran' => 'hadir']);
        $this->actingAs($ctx['anggota'])->post(route('pendaki.sos.kirim', $r), $payload)->assertSessionHasNoErrors();
        $laporan = LaporanDarurat::sole();

        $this->actingAs($ctx['petugasB'])->post(route('petugas.sos.status', $laporan), [
            'status' => 'diterima',
            'catatan_penanganan' => 'Basecamp B menerima lintas jalur',
        ])->assertSessionHasNoErrors();
        $this->assertSame('diterima', $laporan->fresh()->status);
    }

    public function test_ketua_dan_anggota_dapat_kirim_sos_dengan_gps_atau_posisi_manual_dan_wajib_salah_satu(): void
    {
        $ctx = $this->buatPendakianAktif();
        $r = $ctx['reservasi'];

        // Koordinat dan posisi_manual sama-sama kosong -> ditolak.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.sos.kirim', $r), [
            'jenis_kejadian' => 'tersesat',
            'keterangan' => 'Kabut tebal',
            'jumlah_korban' => 1,
        ])->assertSessionHasErrors('posisi_manual');

        // Ketua kirim dengan posisi_manual (GPS gagal) -> berhasil.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.sos.kirim', $r), [
            'jenis_kejadian' => 'tersesat',
            'keterangan' => 'Kabut tebal di jalur',
            'jumlah_korban' => 2,
            'posisi_manual' => 'Pos 2 Aia Batumbuk',
        ])->assertSessionHasNoErrors();

        // Anggota terdaftar kirim dengan GPS -> berhasil (1 SOS aktif per anggota).
        $this->actingAs($ctx['anggota'])->post(route('pendaki.sos.kirim', $r), [
            'jenis_kejadian' => 'cedera',
            'keterangan' => 'Terpeleset',
            'jumlah_korban' => 1,
            'latitude' => -0.97833,
            'longitude' => 100.67944,
            'akurasi' => 12.5,
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, LaporanDarurat::count());
        $this->assertSame(2, RiwayatLaporanDarurat::where('aksi', 'kirim')->count());
    }

    public function test_satu_sos_aktif_per_anggota_pembaruan_tidak_sengaja_dan_tidak_bisa_dihapus(): void
    {
        $ctx = $this->buatPendakianAktif();
        $r = $ctx['reservasi'];

        // Kirim pertama.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.sos.kirim', $r), [
            'jenis_kejadian' => 'cedera',
            'keterangan' => 'Cedera ringan',
            'jumlah_korban' => 1,
            'posisi_manual' => 'Pos 1',
        ])->assertSessionHasNoErrors();

        // Kirim kedua saat masih aktif -> memperbarui laporan yang sama, tidak membuat laporan baru.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.sos.kirim', $r), [
            'jenis_kejadian' => 'cedera',
            'keterangan' => 'Kondisi memburuk, butuh tandu',
            'jumlah_korban' => 1,
            'posisi_manual' => 'Pos 1 atas',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, LaporanDarurat::count());
        $laporan = LaporanDarurat::sole();
        $this->assertSame('Kondisi memburuk, butuh tandu', $laporan->keterangan);
        $this->assertSame(['kirim', 'pembaruan_pelapor'], RiwayatLaporanDarurat::orderBy('id')->pluck('aksi')->all());

        // Anggota lain tidak boleh menandai laporan milik ketua.
        $this->actingAs($ctx['anggota'])->post(route('pendaki.sos.tidak-sengaja', $laporan))->assertForbidden();

        // Pelapor menandai tidak sengaja -> tercatat di riwayat.
        $this->actingAs($ctx['ketua'])->post(route('pendaki.sos.tidak-sengaja', $laporan), [
            'alasan' => 'Salah pencet tombol',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($laporan->fresh()->is_tidak_sengaja);
        $this->assertSame('tandai_tidak_sengaja', RiwayatLaporanDarurat::latest('id')->first()->aksi);

        // Tidak ada rute DELETE untuk SOS.
        $adaDeleteSos = collect(Route::getRoutes()->getRoutes())
            ->contains(fn ($route) => in_array('DELETE', $route->methods(), true) && str_contains($route->uri(), 'sos'));
        $this->assertFalse($adaDeleteSos);
    }

    public function test_penanganan_sos_lintas_basecamp_wajib_catatan_selesai_dan_buka_kembali(): void
    {
        $ctx = $this->buatPendakianAktif();
        $r = $ctx['reservasi'];

        $this->actingAs($ctx['ketua'])->post(route('pendaki.sos.kirim', $r), [
            'jenis_kejadian' => 'cuaca_buruk',
            'keterangan' => 'Badai angin kencang',
            'jumlah_korban' => 2,
            'posisi_manual' => 'Shelter cadas',
        ]);
        $laporan = LaporanDarurat::sole();

        // Petugas basecamp B (jalur berbeda!) dapat melihat daftar, detail, dan menerima SOS dari jalur A.
        $this->actingAs($ctx['petugasB'])->get(route('petugas.sos.index'))->assertOk()->assertSee('Aia Batumbuk')->assertSee($ctx['ketua']->nama);
        $this->actingAs($ctx['petugasB'])->get(route('petugas.sos.show', $laporan))->assertOk()->assertSee('Badai angin kencang')->assertSee('Shelter cadas');
        $this->actingAs($ctx['petugasB'])->post(route('petugas.sos.status', $laporan), [
            'status' => 'diterima',
            'catatan_penanganan' => 'Basecamp B menerima laporan',
        ])->assertSessionHasNoErrors();
        $this->assertSame('diterima', $laporan->fresh()->status);
        $this->assertNotNull($laporan->fresh()->direspon_pertama_at);

        // Petugas basecamp A ikut menangani laporan yang sama -> ditangani.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.sos.status', $laporan), [
            'status' => 'ditangani',
            'catatan_penanganan' => 'Tim evakuasi basecamp A bergerak',
        ])->assertSessionHasNoErrors();
        $this->assertSame('ditangani', $laporan->fresh()->status);

        // Penyelesaian tanpa catatan_penanganan ditolak.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.sos.status', $laporan), [
            'status' => 'selesai',
            'catatan_penanganan' => '',
        ])->assertSessionHasErrors('catatan_penanganan');

        // Penyelesaian dengan catatan_penanganan berhasil.
        $this->actingAs($ctx['petugasA'])->post(route('petugas.sos.status', $laporan), [
            'status' => 'selesai',
            'catatan_penanganan' => 'Pendaki sudah tiba aman di pos',
        ])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $laporan->fresh()->status);
        $this->assertNotNull($laporan->fresh()->selesai_at);

        // Buka kembali tanpa alasan ditolak.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.sos.status', $laporan), [
            'status' => 'ditangani',
            'catatan_penanganan' => '',
        ])->assertSessionHasErrors('catatan_penanganan');

        // Buka kembali oleh petugas basecamp B dengan alasan wajib -> status ditangani, aksi buka_kembali.
        $this->actingAs($ctx['petugasB'])->post(route('petugas.sos.status', $laporan), [
            'status' => 'ditangani',
            'catatan_penanganan' => 'Satu anggota masih membutuhkan pemeriksaan lanjutan',
        ])->assertSessionHasNoErrors();
        $this->assertSame('ditangani', $laporan->fresh()->status);
        $this->assertNull($laporan->fresh()->selesai_at);

        $aksi = RiwayatLaporanDarurat::where('laporan_darurat_id', $laporan->id)->orderBy('id')->pluck('aksi')->all();
        $this->assertSame(['kirim', 'terima', 'tangani', 'selesai', 'buka_kembali'], $aksi);
    }

    public function test_polling_pengingat_2_menit_eskalasi_10_menit_dan_tanpa_duplikasi(): void
    {
        $ctx = $this->buatPendakianAktif();
        $r = $ctx['reservasi'];

        $laporan = LaporanDarurat::create([
            'reservasi_id' => $r->id,
            'pelapor_id' => $ctx['ketua']->id,
            'jenis_kejadian' => 'cedera',
            'keterangan' => 'Darurat',
            'jumlah_korban' => 1,
            'posisi_manual' => 'Pos 3',
            'status' => 'baru',
            'waktu_lapor' => now()->subMinutes(4),
        ]);
        $laporan->riwayat()->create([
            'aktor_id' => $ctx['ketua']->id, 'aksi' => 'kirim', 'status_sesudah' => 'baru', 'waktu_aksi' => now()->subMinutes(4),
        ]);

        // 4 menit tanpa respons -> pengingat ke-2 (tiap 2 menit), belum eskalasi.
        $this->actingAs($ctx['petugasB'])->getJson(route('petugas.sos.polling'))
            ->assertOk()
            ->assertJsonPath('total_aktif', 1)
            ->assertJsonPath('total_belum_direspon', 1)
            ->assertJsonPath('total_eskalasi', 0)
            ->assertJsonPath('laporan.0.perlu_pengingat', true)
            ->assertJsonPath('laporan.0.jumlah_pengingat_2_menit', 2)
            ->assertJsonPath('laporan.0.eskalasi', false);

        // 12 menit tanpa respons -> eskalasi = true.
        $laporan->update(['waktu_lapor' => now()->subMinutes(12)]);
        $this->actingAs($ctx['petugasA'])->getJson(route('petugas.sos.polling'))
            ->assertOk()
            ->assertJsonPath('total_eskalasi', 1)
            ->assertJsonPath('laporan.0.eskalasi', true);

        // Polling berulang tidak membuat laporan atau riwayat duplikat dan tidak mengubah status.
        $this->actingAs($ctx['petugasA'])->getJson(route('petugas.sos.polling'))->assertOk();
        $this->assertSame(1, LaporanDarurat::count());
        $this->assertSame(1, RiwayatLaporanDarurat::count());
        $this->assertSame('baru', $laporan->fresh()->status);
    }

    public function test_statistik_kunjungan_sesuai_periode_dan_terpisah_per_jalur_serta_otorisasi(): void
    {
        $jalurA = Jalur::factory()->create(['nama_jalur' => 'Aia Batumbuk']);
        $jalurB = Jalur::factory()->create(['nama_jalur' => 'Bukik Bulek']);
        $petugasA = User::factory()->petugas($jalurA->id)->create();
        $pendaki = User::factory()->create();

        // Reservasi 1 (dalam periode, Jalur A, selesai, 2 hadir).
        $r1 = Reservasi::factory()->create([
            'jalur_naik_id' => $jalurA->id, 'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => '2026-12-10', 'jumlah_pendaki' => 2, 'status' => 'selesai',
        ]);
        $r1->anggota()->create(['user_id' => User::factory()->create()->id, 'nama' => 'A1', 'jenis_kelamin' => 'L', 'kode_unik' => 'GTA1', 'status_kehadiran' => 'sudah_checkout']);
        $r1->anggota()->create(['user_id' => User::factory()->create()->id, 'nama' => 'A2', 'jenis_kelamin' => 'L', 'kode_unik' => 'GTA2', 'status_kehadiran' => 'sudah_checkout']);

        // Reservasi 2 (dalam periode, Jalur B, pendakian_aktif, 3 terdaftar, 1 hadir).
        $r2 = Reservasi::factory()->create([
            'jalur_naik_id' => $jalurB->id, 'jalur_turun_id' => $jalurB->id,
            'tanggal_pendakian' => '2026-12-12', 'jumlah_pendaki' => 3, 'status' => 'pendakian_aktif',
        ]);
        $r2->anggota()->create(['user_id' => User::factory()->create()->id, 'nama' => 'B1', 'jenis_kelamin' => 'L', 'kode_unik' => 'GTB1', 'status_kehadiran' => 'hadir']);

        // Reservasi 3 (di luar periode, Jalur A -> tidak boleh terhitung).
        Reservasi::factory()->create([
            'jalur_naik_id' => $jalurA->id, 'jalur_turun_id' => $jalurA->id,
            'tanggal_pendakian' => '2026-11-01', 'jumlah_pendaki' => 5, 'status' => 'selesai',
        ]);

        // Otorisasi: tamu 302, pendaki 403 untuk statistik & SOS petugas.
        $this->get(route('petugas.statistik.index'))->assertRedirect(route('login'));
        $this->actingAs($pendaki)->get(route('petugas.statistik.index'))->assertForbidden();
        $this->actingAs($pendaki)->get(route('petugas.sos.index'))->assertForbidden();
        $this->actingAs($pendaki)->getJson(route('petugas.sos.polling'))->assertForbidden();

        // Petugas melihat statistik periode 2026-12-01 s.d. 2026-12-31.
        $res = $this->actingAs($petugasA)->get(route('petugas.statistik.index', [
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
        ]))->assertOk();

        $ringkasan = $res->viewData('ringkasan')->keyBy(fn ($b) => $b['jalur']->nama_jalur);
        $this->assertSame(1, $ringkasan['Aia Batumbuk']['total_reservasi']);
        $this->assertSame(2, $ringkasan['Aia Batumbuk']['total_pendaki_terdaftar']);
        $this->assertSame(2, $ringkasan['Aia Batumbuk']['total_pendaki_hadir']);
        $this->assertSame(1, $ringkasan['Bukik Bulek']['total_reservasi']);
        $this->assertSame(3, $ringkasan['Bukik Bulek']['total_pendaki_terdaftar']);
        $this->assertSame(1, $ringkasan['Bukik Bulek']['total_pendaki_hadir']);
    }
}
