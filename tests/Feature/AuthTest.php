<?php

namespace Tests\Feature;

use App\Models\Jalur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeOpenMeteoSukses();
    }

    private function dataDaftar(array $ubah = []): array
    {
        return $ubah + [
            'nama' => 'Budi Santoso', 'nik' => '1371010101010001', 'email' => 'budi@example.test',
            'no_hp' => '081234567890', 'jenis_kelamin' => 'L',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ];
    }

    public function test_registrasi_menyimpan_hash_kode_unik_dan_role_pendaki(): void
    {
        $this->post('/daftar', $this->dataDaftar())->assertRedirect(route('pendaki.dashboard'));

        $user = User::firstWhere('email', 'budi@example.test');
        $this->assertSame('pendaki', $user->role);
        $this->assertMatchesRegularExpression('/^GT[A-Z2-9]{6}$/', $user->kode_unik);
        $this->assertNotSame('rahasia123', $user->password_hash);
        $this->assertTrue(Hash::check('rahasia123', $user->password_hash));
        $this->assertAuthenticatedAs($user);

        $this->get(route('pendaki.dashboard'))->assertOk()->assertSee($user->kode_unik)->assertDontSee('1371010101010001');
    }

    public function test_registrasi_memaksa_role_dan_mengabaikan_input_sensitif(): void
    {
        $jalur = Jalur::factory()->create();
        $this->post('/daftar', $this->dataDaftar(['role' => 'petugas_pos', 'jalur_id' => $jalur->id, 'kode_unik' => 'HACKED', 'email_verified_at' => now()]))
            ->assertRedirect();

        $user = User::firstWhere('email', 'budi@example.test');
        $this->assertSame('pendaki', $user->role);
        $this->assertNull($user->jalur_id);
        $this->assertNotSame('HACKED', $user->kode_unik);
        $this->assertNull($user->email_verified_at);
    }

    public function test_nik_dan_email_duplikat_ditolak(): void
    {
        User::factory()->create(['nik' => '1371010101010001', 'email' => 'lama@example.test']);

        $this->post('/daftar', $this->dataDaftar(['email' => 'baru@example.test']))->assertSessionHasErrors('nik');
        $this->post('/daftar', $this->dataDaftar(['nik' => '1371010101010002', 'email' => 'lama@example.test']))->assertSessionHasErrors('email');
        $this->assertSame(1, User::count());
    }

    public function test_validasi_registrasi(): void
    {
        $this->post('/daftar', $this->dataDaftar(['nik' => '123']))->assertSessionHasErrors('nik');
        $this->post('/daftar', $this->dataDaftar(['jenis_kelamin' => 'X']))->assertSessionHasErrors('jenis_kelamin');
        $this->post('/daftar', $this->dataDaftar(['password' => 'pendek', 'password_confirmation' => 'pendek']))->assertSessionHasErrors('password');
        $this->post('/daftar', $this->dataDaftar(['password_confirmation' => 'beda']))->assertSessionHasErrors('password');
        $this->post('/daftar', $this->dataDaftar(['no_hp' => 'abc']))->assertSessionHasErrors('no_hp');
        $this->assertSame(0, User::count());
    }

    public function test_login_pendaki_dan_petugas_diarahkan_sesuai_peran(): void
    {
        User::factory()->create(['email' => 'p@example.test']);
        User::factory()->petugas(Jalur::factory()->create()->id)->create(['email' => 'o@example.test']);

        $this->post('/masuk', ['email' => 'p@example.test', 'password' => 'password'])->assertRedirect(route('pendaki.dashboard'));
        $this->post('/keluar');
        $this->post('/masuk', ['email' => 'o@example.test', 'password' => 'password'])->assertRedirect(route('petugas.dashboard'));
        $this->get(route('petugas.dashboard'))->assertOk();
    }

    public function test_login_gagal_dengan_kata_sandi_salah(): void
    {
        User::factory()->create(['email' => 'p@example.test']);

        $this->post('/masuk', ['email' => 'p@example.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_membaca_kolom_password_hash(): void
    {
        $user = User::factory()->create(['email' => 'p@example.test']);
        DB::table('users')->where('id', $user->id)->update(['password_hash' => Hash::make('baru12345')]);

        $this->assertFalse(Auth::validate(['email' => 'p@example.test', 'password' => 'password']));
        $this->assertTrue(Auth::validate(['email' => 'p@example.test', 'password' => 'baru12345']));
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest();
        $this->get(route('pendaki.dashboard'))->assertRedirect(route('login'));
    }

    public function test_pengguna_login_tidak_bisa_membuka_form_login_dan_daftar(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/masuk')->assertRedirect(route('pendaki.dashboard'));
        $this->get('/daftar')->assertRedirect(route('pendaki.dashboard'));
    }

    public function test_pembatasan_peran_dan_tamu(): void
    {
        $pendaki = User::factory()->create();
        $petugas = User::factory()->petugas(Jalur::factory()->create()->id)->create();

        $this->get(route('pendaki.dashboard'))->assertRedirect(route('login'));
        $this->get(route('petugas.dashboard'))->assertRedirect(route('login'));

        $this->actingAs($pendaki)->get(route('petugas.dashboard'))->assertForbidden();
        $this->actingAs($pendaki)->get(route('petugas.cuaca.index'))->assertForbidden();
        $this->actingAs($petugas)->get(route('pendaki.dashboard'))->assertForbidden();
    }

    public function test_form_login_dan_daftar_dapat_dibuka_tamu(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Masuk');
        $this->get('/daftar')->assertOk()->assertSee('NIK');
    }
}
