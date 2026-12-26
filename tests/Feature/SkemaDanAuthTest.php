<?php

namespace Tests\Feature;

use App\Models\AnggotaPendakian;
use App\Models\InformasiCuacaManual;
use App\Models\InventoryLog;
use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\LaporanDarurat;
use App\Models\Reservasi;
use App\Models\User;
use Database\Seeders\JalurSeeder;
use Database\Seeders\PetugasSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SkemaDanAuthTest extends TestCase
{
    use RefreshDatabase;

    private function dataUser(array $extra = []): array
    {
        return $extra + ['nama' => 'Budi', 'email' => 'budi@example.test', 'no_hp' => '081234567890', 'password_hash' => 'rahasia123'];
    }

    public function test_autentikasi_memakai_password_hash(): void
    {
        $user = User::create($this->dataUser());

        $this->assertSame('password_hash', $user->getAuthPasswordName());
        $this->assertNotSame('rahasia123', $user->password_hash);
        $this->assertTrue(Hash::check('rahasia123', $user->password_hash));
        $this->assertTrue(Auth::attempt(['email' => 'budi@example.test', 'password' => 'rahasia123']));
        Auth::logout();
        $this->assertFalse(Auth::attempt(['email' => 'budi@example.test', 'password' => 'salah']));
    }

    public function test_password_hash_disembunyikan_dan_role_tidak_bisa_diisi_massal(): void
    {
        $user = User::create($this->dataUser(['role' => 'petugas_pos', 'jalur_id' => 99, 'kode_unik' => 'X']));

        $this->assertArrayNotHasKey('password_hash', $user->toArray());
        $this->assertSame('pendaki', $user->fresh()->role);
        $this->assertNull($user->fresh()->jalur_id);
    }

    public function test_nik_disamarkan(): void
    {
        $this->assertSame('************3456', User::factory()->make(['nik' => '1234567890123456'])->nikSamar());
        $this->assertNull(User::factory()->petugas()->make()->nikSamar());
    }

    public function test_unique_email_nik_dan_kode_unik(): void
    {
        $a = User::factory()->create(['nik' => '1111111111111111', 'kode_unik' => 'GT000001']);

        foreach ([['email' => $a->email], ['nik' => '1111111111111111'], ['kode_unik' => 'GT000001']] as $bentrok) {
            try {
                User::factory()->create($bentrok);
                $this->fail('Seharusnya melanggar unique: '.key($bentrok));
            } catch (QueryException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_no_hp_wajib_dan_role_default_pendaki(): void
    {
        $this->assertSame('pendaki', User::create($this->dataUser())->fresh()->role);

        $this->expectException(QueryException::class);
        User::create(['nama' => 'Tanpa HP', 'email' => 'x@example.test', 'password_hash' => 'x']);
    }

    public function test_foreign_key_ditegakkan(): void
    {
        $this->expectException(QueryException::class);
        Reservasi::factory()->create(['jalur_naik_id' => 9999]);
    }

    public function test_unique_kuota_anggota_dan_inventory(): void
    {
        $jalur = Jalur::factory()->create();
        KuotaHarian::create(['jalur_id' => $jalur->id, 'tanggal' => '2027-01-01']);
        $reservasi = Reservasi::factory()->create();
        $user = User::factory()->create();
        $anggota = ['reservasi_id' => $reservasi->id, 'user_id' => $user->id, 'nama' => 'A', 'jenis_kelamin' => 'L', 'kode_unik' => 'GT1'];
        AnggotaPendakian::create($anggota);
        InventoryLog::create(['reservasi_id' => $reservasi->id, 'status' => 'diisi']);

        $duplikat = [
            fn () => KuotaHarian::create(['jalur_id' => $jalur->id, 'tanggal' => '2027-01-01']),
            fn () => AnggotaPendakian::create($anggota),
            fn () => InventoryLog::create(['reservasi_id' => $reservasi->id, 'status' => 'diisi']),
        ];
        foreach ($duplikat as $buat) {
            try {
                $buat();
                $this->fail('Seharusnya melanggar unique constraint');
            } catch (QueryException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_relasi_antartabel(): void
    {
        $petugas = User::factory()->petugas(Jalur::factory()->create()->id)->create();
        $reservasi = Reservasi::factory()->create(['pendaki_id' => $petugas->id]);
        $a = $reservasi->anggota()->create(['user_id' => $petugas->id, 'nama' => 'A', 'jenis_kelamin' => 'L', 'kode_unik' => 'GT1', 'is_ketua_kelompok' => true]);
        $reservasi->dokumen()->create(['percobaan_ke' => 1, 'file_akta_nikah' => 'f.pdf', 'status' => 'menunggu_verifikasi', 'masuk_antrean_at' => now()]);
        $reservasi->pembayaran()->create(['status' => 'menunggu_bukti', 'batas_waktu' => now()->addDay(), 'nominal' => 150000]);
        $reservasi->pengajuanPembatalan()->create(['diajukan_oleh' => $petugas->id, 'jenis' => 'langsung_belum_lunas', 'status' => 'selesai_otomatis', 'diajukan_at' => now()]);
        $log = $reservasi->inventoryLog()->create(['status' => 'diisi']);
        $item = $log->item()->create(['nama_barang' => 'Air mineral', 'satuan' => 'botol', 'jumlah' => 3]);
        $item->riwayatKoreksi()->create(['inventory_log_id' => $log->id, 'tahap' => 'check_in', 'jumlah_awal' => 3, 'jumlah_setelah_koreksi' => 2, 'selisih' => -1, 'satuan' => 'botol', 'alasan' => 'koreksi', 'dikoreksi_oleh' => $petugas->id, 'waktu_koreksi' => now()]);
        $laporan = LaporanDarurat::create(['reservasi_id' => $reservasi->id, 'pelapor_id' => $petugas->id, 'jenis_kejadian' => 'cedera', 'keterangan' => 'k', 'jumlah_korban' => 1, 'status' => 'baru', 'waktu_lapor' => now()]);
        $laporan->riwayat()->create(['aktor_id' => $petugas->id, 'aksi' => 'kirim', 'status_sesudah' => 'baru', 'waktu_aksi' => now()]);
        $cuaca = InformasiCuacaManual::create(['kategori' => 'Normal', 'keterangan' => 'k', 'status' => 'aktif', 'berlaku_mulai' => now(), 'berlaku_sampai' => now()->addHours(6), 'dibuat_oleh' => $petugas->id]);
        $cuaca->riwayat()->create(['aksi' => 'buat', 'waktu_aksi' => now()]);

        $this->assertTrue($petugas->isPetugas());
        $this->assertSame($petugas->jalur_id, $petugas->jalur->id);
        $this->assertSame($petugas->id, $reservasi->pendaki->id);
        $this->assertTrue($a->reservasi->is($reservasi));
        $this->assertTrue($a->user->is($petugas));
        $this->assertSame(1, $reservasi->dokumen()->count());
        $this->assertSame(1, $reservasi->pengajuanPembatalan()->count());
        $this->assertSame('150000.00', $reservasi->pembayaran()->first()->nominal);
        $this->assertTrue($reservasi->inventoryLog->item->first()->riwayatKoreksi->first()->dikoreksiOleh->is($petugas));
        $this->assertTrue($laporan->riwayat->first()->laporanDarurat->is($laporan));
        $this->assertCount(1, $cuaca->riwayat);
        $this->assertCount(1, $petugas->reservasi);
        $this->assertCount(1, $petugas->keanggotaan);
        $this->assertContains($reservasi->status, Reservasi::STATUS_AKTIF);
    }

    public function test_seeder_idempoten(): void
    {
        foreach ([1, 2] as $_) {
            $this->seed(JalurSeeder::class);
            $this->seed(PetugasSeeder::class);
        }

        $this->assertSame(2, Jalur::count());
        $this->assertSame(2, User::where('role', 'petugas_pos')->count());
        $this->assertSame(0, User::where('role', 'petugas_pos')->whereNull('jalur_id')->count());
        $this->assertSame(2, User::where('role', 'petugas_pos')->distinct('jalur_id')->count('jalur_id'));
    }
}
