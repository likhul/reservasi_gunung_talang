<?php

namespace Tests\Feature;

use App\Models\InformasiCuacaManual;
use App\Models\Jalur;
use App\Models\RiwayatCuacaManual;
use App\Models\User;
use App\Services\CuacaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CuacaTest extends TestCase
{
    use RefreshDatabase;

    private function petugas(): User
    {
        return User::factory()->petugas(Jalur::factory()->create()->id)->create();
    }

    private function manual(User $petugas, array $ubah = []): InformasiCuacaManual
    {
        return InformasiCuacaManual::create($ubah + [
            'kategori' => 'Waspada', 'keterangan' => 'Kabut tebal di pos 2', 'status' => 'aktif',
            'berlaku_mulai' => now()->subHour(), 'berlaku_sampai' => now()->addHours(3), 'dibuat_oleh' => $petugas->id,
        ]);
    }

    public function test_publik_tanpa_login_melihat_empat_parameter_utama_tanpa_status_otomatis(): void
    {
        $this->fakeOpenMeteoSukses();

        $this->get('/cuaca')->assertOk()
            ->assertSee('Curah hujan')->assertSee('0.4')
            ->assertSee('Kecepatan angin')->assertSee('18.2')
            ->assertSee('61 — Hujan ringan')
            ->assertSee('Hembusan angin maksimum')->assertSee('31')
            ->assertSee('Suhu udara')->assertSee('11.5')
            ->assertSee('Probabilitas hujan')->assertSee('70')
            ->assertSee('BMKG/WMO')
            ->assertSee('bukan peringatan dini resmi BMKG')
            ->assertSee('menunggu validasi ambang batas')
            ->assertDontSee('Waspada')->assertDontSee('Peringatan')->assertDontSee('Normal');
    }

    public function test_api_berhasil_menggantikan_manual_aktif_dan_mencatat_riwayat(): void
    {
        $this->fakeOpenMeteoSukses();
        $info = $this->manual($this->petugas());

        $this->get('/cuaca')->assertOk()->assertDontSee('Kabut tebal di pos 2');

        $this->assertSame('digantikan_api', $info->fresh()->status);
        $r = RiwayatCuacaManual::sole();
        $this->assertSame('nonaktif_api_pulih', $r->aksi);
        $this->assertNull($r->aktor_id);
    }

    public function test_api_gagal_dengan_manual_aktif_menampilkan_manual(): void
    {
        $this->fakeOpenMeteoGagal();
        $this->manual($this->petugas());

        $this->get('/cuaca')->assertOk()->assertSee('Kabut tebal di pos 2')->assertSee('Waspada');
    }

    public function test_manual_lewat_batas_otomatis_kedaluwarsa_lalu_pesan_tidak_tersedia(): void
    {
        $this->fakeOpenMeteoGagal();
        $info = $this->manual($this->petugas(), ['berlaku_sampai' => now()->subMinute()]);

        $this->get('/cuaca')->assertOk()
            ->assertSee(CuacaService::PESAN_TIDAK_TERSEDIA)
            ->assertDontSee('Kabut tebal di pos 2')->assertDontSee('Normal');

        $this->assertSame('berakhir', $info->fresh()->status);
        $this->assertSame('kedaluwarsa', RiwayatCuacaManual::sole()->aksi);
    }

    public function test_api_gagal_tanpa_manual_dan_tanpa_cache_menampilkan_pesan_resmi(): void
    {
        $this->fakeOpenMeteoGagal();

        $this->get('/')->assertOk()->assertSee(CuacaService::PESAN_TIDAK_TERSEDIA)
            ->assertDontSee('Curah hujan')->assertDontSee('Normal');
    }

    public function test_api_gagal_dengan_cache_lama_menampilkan_peringatan_kedaluwarsa(): void
    {
        \Illuminate\Support\Facades\Http::fake(['api.open-meteo.com/*' => \Illuminate\Support\Facades\Http::sequence()
            ->push(['current' => ['time' => '2026-12-06T19:45', 'temperature_2m' => 11.5, 'precipitation' => 0.4, 'weather_code' => 61, 'wind_speed_10m' => 18.2, 'wind_gusts_10m' => 31.0]])
            ->pushStatus(500)]);
        $this->get('/cuaca')->assertOk()->assertDontSee('sudah kedaluwarsa');

        $this->get('/cuaca')->assertOk()->assertSee('sudah kedaluwarsa')->assertSee('0.4');
    }

    public function test_respons_api_tidak_lengkap_dianggap_gagal(): void
    {
        \Illuminate\Support\Facades\Http::fake(['api.open-meteo.com/*' => \Illuminate\Support\Facades\Http::response(['current' => ['precipitation' => 1]])]);

        $this->get('/cuaca')->assertOk()->assertSee(CuacaService::PESAN_TIDAK_TERSEDIA);
    }

    public function test_cuaca_tampil_di_dasbor_pendaki_dan_petugas(): void
    {
        $this->fakeOpenMeteoSukses();

        $this->actingAs(User::factory()->create())->get(route('pendaki.dashboard'))->assertOk()->assertSee('Curah hujan');
        $this->actingAs($this->petugas())->get(route('petugas.dashboard'))->assertOk()->assertSee('Curah hujan');
    }

    public function test_kelola_cuaca_manual_ditolak_untuk_non_petugas(): void
    {
        $info = $this->manual($this->petugas());
        $data = ['kategori' => 'Normal', 'keterangan' => 'x', 'durasi_jam' => 2];

        $this->get(route('petugas.cuaca.index'))->assertRedirect(route('login'));
        $this->post(route('petugas.cuaca.store'), $data)->assertRedirect(route('login'));

        $pendaki = User::factory()->create();
        $this->actingAs($pendaki)->get(route('petugas.cuaca.index'))->assertForbidden();
        $this->actingAs($pendaki)->post(route('petugas.cuaca.store'), $data)->assertForbidden();
        $this->actingAs($pendaki)->put(route('petugas.cuaca.update', $info), $data)->assertForbidden();
        $this->actingAs($pendaki)->post(route('petugas.cuaca.akhiri', $info))->assertForbidden();
    }

    public function test_dua_petugas_basecamp_berbeda_dapat_membuat_mengubah_dan_mengakhiri(): void
    {
        $a = $this->petugas();
        $b = $this->petugas();

        $this->actingAs($a)->post(route('petugas.cuaca.store'), ['kategori' => 'Waspada', 'keterangan' => 'Hujan deras', 'durasi_jam' => 4])
            ->assertSessionHasNoErrors();
        $info = InformasiCuacaManual::sole();
        $this->assertSame('aktif', $info->status);
        $this->assertEqualsWithDelta(4 * 3600, $info->berlaku_mulai->diffInSeconds($info->berlaku_sampai), 5);

        $this->actingAs($b)->put(route('petugas.cuaca.update', $info), ['kategori' => 'Peringatan', 'keterangan' => 'Badai', 'durasi_jam' => 2])
            ->assertSessionHasNoErrors();
        $info->refresh();
        $this->assertSame('Peringatan', $info->kategori);
        $this->assertSame($b->id, $info->diubah_terakhir_oleh);

        $this->actingAs($a)->post(route('petugas.cuaca.akhiri', $info))->assertSessionHasNoErrors();
        $info->refresh();
        $this->assertSame('diakhiri_awal', $info->status);
        $this->assertSame($a->id, $info->diakhiri_oleh);

        $riwayat = RiwayatCuacaManual::orderBy('id')->get();
        $this->assertSame(['buat', 'ubah', 'akhiri_awal'], $riwayat->pluck('aksi')->all());
        $this->assertSame([$a->id, $b->id, $a->id], $riwayat->pluck('aktor_id')->all());
        $this->assertSame('Waspada', $riwayat[1]->kategori_sebelum);
        $this->assertSame('Peringatan', $riwayat[1]->kategori_sesudah);
    }

    public function test_hanya_satu_manual_aktif_dan_durasi_maksimal_6_jam(): void
    {
        $petugas = $this->petugas();
        $data = ['kategori' => 'Normal', 'keterangan' => 'Cerah', 'durasi_jam' => 3];

        $this->actingAs($petugas)->post(route('petugas.cuaca.store'), $data)->assertSessionHasNoErrors();
        $this->actingAs($petugas)->post(route('petugas.cuaca.store'), $data)->assertSessionHasErrors('kategori');
        $this->assertSame(1, InformasiCuacaManual::count());

        InformasiCuacaManual::query()->update(['status' => 'berakhir']);
        $this->actingAs($petugas)->post(route('petugas.cuaca.store'), ['durasi_jam' => 7] + $data)->assertSessionHasErrors('durasi_jam');
        $this->actingAs($petugas)->post(route('petugas.cuaca.store'), ['kategori' => 'Aman'] + $data)->assertSessionHasErrors('kategori');
    }

    public function test_ubah_dan_akhiri_ditolak_bila_sudah_tidak_aktif(): void
    {
        $petugas = $this->petugas();
        $info = $this->manual($petugas, ['berlaku_sampai' => now()->subMinute()]);
        $data = ['kategori' => 'Normal', 'keterangan' => 'x', 'durasi_jam' => 2];

        $this->actingAs($petugas)->put(route('petugas.cuaca.update', $info), $data)->assertSessionHasErrors('kategori');
        $this->actingAs($petugas)->post(route('petugas.cuaca.akhiri', $info))->assertSessionHasErrors('kategori');
        $this->assertSame(0, RiwayatCuacaManual::count());
    }

    public function test_halaman_kelola_menampilkan_aktif_dan_riwayat(): void
    {
        $petugas = $this->petugas();
        $this->actingAs($petugas)->post(route('petugas.cuaca.store'), ['kategori' => 'Waspada', 'keterangan' => 'Kabut', 'durasi_jam' => 2]);

        $this->get(route('petugas.cuaca.index'))->assertOk()->assertSee('Informasi manual aktif')->assertSee('buat')->assertSee($petugas->nama);
    }
}
