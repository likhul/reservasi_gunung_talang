<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * Menguji migration users pada skema bawaan Laravel (name/password) dan skema database utama
 * yang sudah di-rename manual (nama/password_hash). SQLite :memory: dari phpunit.xml, tanpa RefreshDatabase.
 */
class MigrasiUsersTest extends TestCase
{
    private function jalankan(string $nama, string $arah = 'up'): void
    {
        $file = glob(database_path("migrations/*_$nama.php"))[0];
        (require $file)->{$arah}();
    }

    private function migrasiUsers(): void
    {
        foreach (['create_jalur_table', 'rename_kolom_users_ke_bahasa_indonesia', 'sesuaikan_panjang_kolom_users', 'tambah_kolom_domain_pada_users'] as $m) {
            $this->jalankan($m);
        }
    }

    private function skemaBawaan(): void
    {
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
    }

    private function skemaManual(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('email')->unique();
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password_hash');
            $t->rememberToken();
            $t->timestamps();
        });
    }

    private function kolom(): array
    {
        return collect(Schema::getColumns('users'))->keyBy('name')->all();
    }

    private function emailUnik(): bool
    {
        return collect(Schema::getIndexes('users'))->contains(fn ($i) => $i['unique'] && $i['columns'] === ['email']);
    }

    public function test_skema_bawaan_laravel_diubah_ke_skema_final(): void
    {
        $this->skemaBawaan();
        $this->migrasiUsers();
        $k = $this->kolom();

        foreach (['nama', 'password_hash', 'nik', 'no_hp', 'jenis_kelamin', 'kode_unik', 'role', 'jalur_id', 'email_verified_at'] as $nama) {
            $this->assertArrayHasKey($nama, $k, "kolom $nama");
        }
        foreach (['name', 'password'] as $nama) {
            $this->assertArrayNotHasKey($nama, $k, "kolom lama $nama");
        }
        $this->assertFalse($k['no_hp']['nullable']);
        $this->assertTrue($this->emailUnik());
    }

    public function test_skema_manual_database_utama_aman_dan_data_tetap(): void
    {
        $this->skemaManual();
        DB::table('users')->insert(['nama' => 'Budi', 'email' => 'budi@example.test', 'password_hash' => 'x']);

        $this->migrasiUsers();
        $this->jalankan('rename_kolom_users_ke_bahasa_indonesia'); // diulang: harus idempoten

        $this->assertSame('Budi', DB::table('users')->value('nama'));
        $this->assertSame('pendaki', DB::table('users')->value('role'));
        $this->assertTrue($this->kolom()['no_hp']['nullable'], 'no_hp tetap nullable bila ada baris lama tanpa no_hp');
        $this->assertTrue($this->emailUnik());
        $this->assertArrayNotHasKey('name', $this->kolom());
    }

    public function test_skema_manual_tanpa_data_memperketat_no_hp(): void
    {
        $this->skemaManual();
        $this->migrasiUsers();

        $this->assertFalse($this->kolom()['no_hp']['nullable']);
    }

    public function test_rollback_mengembalikan_skema_bawaan_dan_menjaga_unique_email(): void
    {
        $this->skemaBawaan();
        $this->migrasiUsers();

        foreach (['tambah_kolom_domain_pada_users', 'sesuaikan_panjang_kolom_users', 'rename_kolom_users_ke_bahasa_indonesia'] as $m) {
            $this->jalankan($m, 'down');
        }
        $k = $this->kolom();

        $this->assertArrayHasKey('name', $k);
        $this->assertArrayHasKey('password', $k);
        $this->assertArrayNotHasKey('nik', $k);
        $this->assertArrayNotHasKey('jalur_id', $k);
        $this->assertTrue($this->emailUnik());
    }

    public function test_kolom_lama_dan_baru_bersamaan_ditolak(): void
    {
        $this->skemaManual();
        Schema::table('users', fn (Blueprint $t) => $t->string('name')->nullable());

        $this->expectException(RuntimeException::class);
        $this->jalankan('rename_kolom_users_ke_bahasa_indonesia');
    }

    public function test_nilai_terlalu_panjang_menghentikan_penyesuaian_panjang(): void
    {
        $this->skemaManual();
        DB::table('users')->insert(['nama' => str_repeat('a', 150), 'email' => 'a@example.test', 'password_hash' => 'x']);

        $this->expectException(RuntimeException::class);
        $this->jalankan('sesuaikan_panjang_kolom_users');
    }
}
