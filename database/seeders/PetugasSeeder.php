<?php

namespace Database\Seeders;

use App\Models\Jalur;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PetugasSeeder extends Seeder
{
    // Idempoten (firstOrCreate per email). Kata sandi acak hanya dibuat saat akun baru dibuat dan ditampilkan sekali.
    // Email dan no_hp di bawah adalah placeholder; ganti sebelum produksi.
    public function run(): void
    {
        foreach (['Aia Batumbuk' => 'aiabatumbuk', 'Bukik Bulek' => 'bukikbulek'] as $nama => $slug) {
            $jalur = Jalur::where('nama_jalur', $nama)->firstOrFail();
            $password = Str::password(16, symbols: false);

            $user = User::unguarded(fn () => User::firstOrCreate(
                ['email' => "petugas.$slug@gunungtalang.local"],
                [
                    'nama' => "Petugas $nama",
                    'no_hp' => $slug === 'aiabatumbuk' ? '081200000001' : '081200000002',
                    'password_hash' => $password,
                    'role' => User::ROLE_PETUGAS,
                    'jalur_id' => $jalur->id,
                ]
            ));

            if ($user->wasRecentlyCreated) {
                $this->command?->warn("Akun {$user->email} dibuat. Kata sandi awal: $password");
            }
        }
    }
}
