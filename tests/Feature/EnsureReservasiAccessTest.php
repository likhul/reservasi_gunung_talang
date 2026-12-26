<?php

namespace Tests\Feature;

use App\Models\Jalur;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EnsureReservasiAccessTest extends TestCase
{
    use RefreshDatabase;

    private Reservasi $reservasi;

    private User $ketua;

    private User $anggota;

    protected function setUp(): void
    {
        parent::setUp();
        // Rute reservasi nyata baru ada di Tahap 4; middleware diuji lewat rute uji.
        foreach (['lihat' => 'reservasi.akses', 'ketua' => 'reservasi.akses:ketua', 'jalur' => 'reservasi.akses:petugas_jalur_naik'] as $uri => $mw) {
            Route::middleware(['web', 'auth', $mw])->get("/_uji/$uri/{reservasi}", fn () => 'ok');
        }

        $this->ketua = User::factory()->create();
        $this->anggota = User::factory()->create();
        $this->reservasi = Reservasi::factory()->create(['pendaki_id' => $this->ketua->id]);
        $this->reservasi->anggota()->create(['user_id' => $this->ketua->id, 'nama' => 'K', 'jenis_kelamin' => 'L', 'kode_unik' => 'GTK', 'is_ketua_kelompok' => true]);
        $this->reservasi->anggota()->create(['user_id' => $this->anggota->id, 'nama' => 'A', 'jenis_kelamin' => 'P', 'kode_unik' => 'GTA']);
    }

    private function url(string $mode): string
    {
        return "/_uji/$mode/{$this->reservasi->id}";
    }

    public function test_mode_lihat(): void
    {
        $asing = User::factory()->create();
        $petugas = User::factory()->petugas(Jalur::factory()->create()->id)->create();

        $this->actingAs($this->ketua)->get($this->url('lihat'))->assertOk();
        $this->actingAs($this->anggota)->get($this->url('lihat'))->assertOk();
        $this->actingAs($petugas)->get($this->url('lihat'))->assertOk();
        $this->actingAs($asing)->get($this->url('lihat'))->assertForbidden();
    }

    public function test_mode_ketua_menolak_anggota_dan_petugas(): void
    {
        $petugas = User::factory()->petugas(Jalur::factory()->create()->id)->create();

        $this->actingAs($this->ketua)->get($this->url('ketua'))->assertOk();
        $this->actingAs($this->anggota)->get($this->url('ketua'))->assertForbidden();
        $this->actingAs($petugas)->get($this->url('ketua'))->assertForbidden();
    }

    public function test_mode_petugas_jalur_naik(): void
    {
        $sesuai = User::factory()->petugas($this->reservasi->jalur_naik_id)->create();
        $lain = User::factory()->petugas($this->reservasi->jalur_turun_id)->create();

        $this->actingAs($sesuai)->get($this->url('jalur'))->assertOk();
        $this->actingAs($lain)->get($this->url('jalur'))->assertForbidden();
        $this->actingAs($this->ketua)->get($this->url('jalur'))->assertForbidden();
    }

    public function test_tamu_diarahkan_login_dan_reservasi_tak_ada_404(): void
    {
        $this->get($this->url('lihat'))->assertRedirect(route('login'));
        $this->actingAs($this->ketua)->get('/_uji/lihat/99999')->assertNotFound();
    }
}
