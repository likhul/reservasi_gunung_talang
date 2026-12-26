<?php

namespace Database\Seeders;

use App\Models\Jalur;
use Illuminate\Database\Seeder;

class JalurSeeder extends Seeder
{
    // Idempoten: jalur yang sudah ada tidak ditimpa.
    public function run(): void
    {
        foreach (['Aia Batumbuk', 'Bukik Bulek'] as $nama) {
            Jalur::firstOrCreate(['nama_jalur' => $nama], [
                'kuota_maksimal_per_hari' => 100,
                'deskripsi' => "Jalur pendakian resmi $nama, Gunung Talang (2.597 mdpl).\nTarif masuk: Rp 35.000 / pendaki.\nNomor rekening tujuan: (diisi pengelola).",
            ]);
        }
    }
}
