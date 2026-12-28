<?php

namespace Database\Seeders;

use App\Models\Jalur;
use Illuminate\Database\Seeder;

class JalurSeeder extends Seeder
{
    // Idempoten: jalur yang sudah ada tidak ditimpa.
    public function run(): void
    {
        $data = [
            'Aia Batumbuk' => [
                'kuota_maksimal_per_hari' => 100,
                'lokasi_basecamp' => 'Nagari Aia Batumbuk, Kec. Gunung Talang, Kab. Solok (±1.454 mdpl)',
                'estimasi_jam' => '3–5 jam ke Cadas (R54)',
                'jumlah_pos' => 54,
                'tingkat_kesulitan' => 'Menengah',
                'tarif_masuk' => 20000,
                'deskripsi' => "Jalur pendakian Gunung Talang (2.597 mdpl) via Nagari Aia Batumbuk yang dikelola Pokdarwis Rambu Anam dengan jarak tempuh sekitar 6,6 km.\n\nJalur ini memakai sistem 54 titik rambu penanda (R1–R54). Titik penting meliputi R6 (sumber air yang disarankan untuk mengisi perbekalan), R46 (panorama danau vulkanik serta kawasan Hutan Mati dan Jembatan Shiratal Mustaqim), serta R54/Cadas (area perkemahan utama sebelum summit attack sekitar 30–45 menit ke puncak). Layanan ojek tersedia untuk segmen Pos 2 – Rambu Anam.",
            ],
            'Bukik Bulek' => [
                'kuota_maksimal_per_hari' => 100,
                'lokasi_basecamp' => 'Nagari Kampung Batu Dalam, Kec. Danau Kembar, Kab. Solok',
                'estimasi_jam' => '2–3 jam dari Pos 2',
                'jumlah_pos' => 2,
                'tingkat_kesulitan' => 'Mudah – Menengah',
                'tarif_masuk' => 15000,
                'deskripsi' => "Jalur resmi terbaru Gunung Talang (2.597 mdpl) via Bukik Bulek, Kampung Batu Dalam, yang dikenal lebih landai dan menjadi jalur tercepat menuju area perkemahan.\n\nPos 1 (basecamp) berada dekat kawasan Danau Bawah untuk registrasi, briefing, dan parkir kendaraan. Tersedia layanan ojek menuju Pos 2 yang dilengkapi pondok istirahat serta area camp. Dari Pos 2 menuju area camp/cadas ditempuh sekitar 1,5–2 jam perjalanan santai dengan panorama Danau Bawah dan gugusan awan.",
            ],
        ];

        foreach ($data as $nama => $atribut) {
            Jalur::firstOrCreate(['nama_jalur' => $nama], $atribut);
        }
    }
}
