<?php

namespace Tests\Feature;

use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JalurKuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_dapat_mengelola_kuota_default_dan_rentang_tanggal_jalurnya(): void
    {
        $jalur = Jalur::factory()->create(['kuota_maksimal_per_hari' => 100]);
        $petugas = User::factory()->petugas($jalur->id)->create();

        $this->actingAs($petugas)->get(route('petugas.kuota.index'))->assertOk()->assertSee($jalur->nama_jalur);

        $this->actingAs($petugas)->put(route('petugas.kuota.default', $jalur), [
            'kuota_maksimal_per_hari' => 150,
        ])->assertSessionHasNoErrors();
        $this->assertSame(150, $jalur->fresh()->kuota_maksimal_per_hari);

        $mulai = today()->addDays(2)->toDateString();
        $selesai = today()->addDays(4)->toDateString();
        $this->actingAs($petugas)->put(route('petugas.kuota.tanggal', $jalur), [
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'kuota_maksimal' => 500,
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, KuotaHarian::where('jalur_id', $jalur->id)->where('kuota_maksimal', 500)->count());
    }

    public function test_petugas_jalur_a_tidak_dapat_mengubah_kuota_jalur_b(): void
    {
        $jalurA = Jalur::factory()->create(['kuota_maksimal_per_hari' => 100]);
        $jalurB = Jalur::factory()->create(['kuota_maksimal_per_hari' => 100]);
        $petugasA = User::factory()->petugas($jalurA->id)->create();

        $this->actingAs($petugasA)->put(route('petugas.kuota.default', $jalurB), [
            'kuota_maksimal_per_hari' => 200,
        ])->assertForbidden();

        $this->actingAs($petugasA)->put(route('petugas.kuota.tanggal', $jalurB), [
            'tanggal_mulai' => today()->addDay()->toDateString(),
            'kuota_maksimal' => 250,
        ])->assertForbidden();

        $this->assertSame(100, $jalurB->fresh()->kuota_maksimal_per_hari);
        $this->assertSame(0, KuotaHarian::where('jalur_id', $jalurB->id)->count());
    }

    public function test_kuota_baru_lebih_kecil_dari_kuota_terpakai_ditolak(): void
    {
        $jalur = Jalur::factory()->create(['kuota_maksimal_per_hari' => 100]);
        $petugas = User::factory()->petugas($jalur->id)->create();
        $tanggal = today()->addDays(3)->toDateString();

        KuotaHarian::create([
            'jalur_id' => $jalur->id,
            'tanggal' => $tanggal,
            'kuota_terpakai' => 25,
            'kuota_maksimal' => null,
        ]);

        // Kuota default < kuota_terpakai ditolak.
        $this->actingAs($petugas)->put(route('petugas.kuota.default', $jalur), [
            'kuota_maksimal_per_hari' => 20,
        ])->assertSessionHasErrors('kuota_maksimal_per_hari');
        $this->assertSame(100, $jalur->fresh()->kuota_maksimal_per_hari);

        // Kuota tanggal < kuota_terpakai ditolak.
        $this->actingAs($petugas)->put(route('petugas.kuota.tanggal', $jalur), [
            'tanggal_mulai' => $tanggal,
            'kuota_maksimal' => 24,
        ])->assertSessionHasErrors('kuota_maksimal');
        $this->assertNull(KuotaHarian::where('jalur_id', $jalur->id)->whereDate('tanggal', $tanggal)->first()->kuota_maksimal);

        // Kuota tanggal == kuota_terpakai diterima.
        $this->actingAs($petugas)->put(route('petugas.kuota.tanggal', $jalur), [
            'tanggal_mulai' => $tanggal,
            'kuota_maksimal' => 25,
        ])->assertSessionHasNoErrors();
        $this->assertSame(25, KuotaHarian::where('jalur_id', $jalur->id)->whereDate('tanggal', $tanggal)->first()->kuota_maksimal);
    }

    public function test_non_petugas_ditolak_mengelola_kuota(): void
    {
        $jalur = Jalur::factory()->create();
        $pendaki = User::factory()->create();

        $this->get(route('petugas.kuota.index'))->assertRedirect(route('login'));
        $this->actingAs($pendaki)->get(route('petugas.kuota.index'))->assertForbidden();
        $this->actingAs($pendaki)->put(route('petugas.kuota.default', $jalur), ['kuota_maksimal_per_hari' => 50])->assertForbidden();
    }
}
