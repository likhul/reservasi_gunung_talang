<?php

namespace Database\Factories;

use App\Models\Jalur;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Reservasi>
 */
class ReservasiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pendaki_id' => User::factory(),
            'jalur_naik_id' => Jalur::factory(),
            'jalur_turun_id' => Jalur::factory(),
            'tanggal_pendakian' => now()->addDays(7)->toDateString(),
            'jumlah_pendaki' => 1,
            'status' => 'menunggu_verifikasi_dokumen',
        ];
    }
}
