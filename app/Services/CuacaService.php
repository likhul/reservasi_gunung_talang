<?php

namespace App\Services;

use App\Models\InformasiCuacaManual;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class CuacaService
{
    public const PESAN_TIDAK_TERSEDIA = 'Informasi cuaca sementara tidak tersedia. Kondisi cuaca di jalur pendakian belum dapat dipastikan.';

    private const CACHE_KEY = 'cuaca.api_terakhir';

    private const FRESH_KEY = 'cuaca.api_segar';

    private const FAIL_KEY = 'cuaca.api_gagal_cooldown';

    // Kode cuaca WMO (WMO weather interpretation codes).
    private const KODE_WMO = [
        0 => 'Cerah', 1 => 'Sebagian besar cerah', 2 => 'Berawan sebagian', 3 => 'Mendung',
        45 => 'Kabut', 48 => 'Kabut berembun beku',
        51 => 'Gerimis ringan', 53 => 'Gerimis sedang', 55 => 'Gerimis lebat',
        56 => 'Gerimis beku ringan', 57 => 'Gerimis beku lebat',
        61 => 'Hujan ringan', 63 => 'Hujan sedang', 65 => 'Hujan lebat',
        66 => 'Hujan beku ringan', 67 => 'Hujan beku lebat',
        71 => 'Salju ringan', 73 => 'Salju sedang', 75 => 'Salju lebat', 77 => 'Butiran salju',
        80 => 'Hujan lokal ringan', 81 => 'Hujan lokal sedang', 82 => 'Hujan lokal sangat lebat',
        85 => 'Hujan salju ringan', 86 => 'Hujan salju lebat',
        95 => 'Badai petir', 96 => 'Badai petir dengan hujan es ringan', 99 => 'Badai petir dengan hujan es lebat',
    ];

    // Empat parameter utama: label, satuan, konteks referensi (tanpa ambang buatan sendiri).
    private const UTAMA = [
        'precipitation' => ['Curah hujan', 'mm', 'Interpretasi intensitas hujan merujuk acuan BMKG/WMO.'],
        'wind_speed_10m' => ['Kecepatan angin (10 m)', 'km/jam', 'Interpretasi kecepatan angin merujuk acuan BMKG/WMO.'],
        'weather_code' => ['Kode cuaca', '', 'Kode cuaca WMO (weather interpretation code).'],
        'wind_gusts_10m' => ['Hembusan angin maksimum (10 m)', 'km/jam', 'Interpretasi hembusan angin merujuk acuan BMKG/WMO.'],
    ];

    private const PENDUKUNG = [
        'temperature_2m' => ['Suhu udara', '°C'],
        'precipitation_probability' => ['Probabilitas hujan', '%'],
    ];

    public function ambilCuacaSaatIni(): array
    {
        $this->kedaluwarsakan();

        if ($api = $this->ambilDariApi()) {
            Cache::forever(self::CACHE_KEY, $api); // hanya untuk fallback teknis, bukan kondisi terkini saat API gagal
            $this->gantikanManualDenganApi();

            return ['sumber' => 'api'] + $this->tampilkan($api) + $this->catatan();
        }

        if ($manual = $this->manualAktif()) {
            return ['sumber' => 'manual', 'manual' => $manual] + $this->catatan();
        }

        if ($cache = Cache::get(self::CACHE_KEY)) {
            return ['sumber' => 'cache', 'fetched_at' => $cache['fetched_at']] + $this->tampilkan($cache) + $this->catatan();
        }

        return ['sumber' => 'tidak_tersedia', 'pesan' => self::PESAN_TIDAK_TERSEDIA] + $this->catatan();
    }

    public function manualAktif(): ?InformasiCuacaManual
    {
        return InformasiCuacaManual::where('status', 'aktif')->where('berlaku_sampai', '>', now())->first();
    }

    /** Dipanggil juga saat data dibaca (tanpa bergantung cron): manual aktif yang lewat batas menjadi berakhir. */
    public function kedaluwarsakan(): void
    {
        DB::transaction(function () {
            InformasiCuacaManual::where('status', 'aktif')->where('berlaku_sampai', '<=', now())->lockForUpdate()->get()
                ->each(function (InformasiCuacaManual $info) {
                    $info->update(['status' => 'berakhir', 'diakhiri_at' => now()]);
                    $this->catat($info, 'kedaluwarsa', $info->kategori, null);
                });
        });
    }

    public function buat(array $data, User $petugas): InformasiCuacaManual
    {
        $this->kedaluwarsakan();

        // shortcut: MySQL tanpa partial unique index; keunikan "1 aktif" dijaga lewat transaksi + lock, bukan constraint DB.
        return DB::transaction(function () use ($data, $petugas) {
            if (InformasiCuacaManual::where('status', 'aktif')->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['kategori' => 'Sudah ada informasi cuaca manual aktif. Ubah atau akhiri terlebih dahulu.']);
            }

            $info = InformasiCuacaManual::create([
                'kategori' => $data['kategori'],
                'keterangan' => $data['keterangan'],
                'status' => 'aktif',
                'berlaku_mulai' => now(),
                'berlaku_sampai' => now()->addHours((int) $data['durasi_jam']),
                'dibuat_oleh' => $petugas->id,
            ]);
            $this->catat($info, 'buat', null, $petugas);

            return $info;
        });
    }

    public function ubah(InformasiCuacaManual $info, array $data, User $petugas): InformasiCuacaManual
    {
        return DB::transaction(function () use ($info, $data, $petugas) {
            $info = $this->kunciAktif($info);
            $sebelum = $info->kategori;
            $info->update([
                'kategori' => $data['kategori'],
                'keterangan' => $data['keterangan'],
                'berlaku_sampai' => now()->addHours((int) $data['durasi_jam']), // maks. 6 jam sejak diperbarui
                'diubah_terakhir_oleh' => $petugas->id,
            ]);
            $this->catat($info, 'ubah', $sebelum, $petugas);

            return $info;
        });
    }

    public function akhiri(InformasiCuacaManual $info, User $petugas): InformasiCuacaManual
    {
        return DB::transaction(function () use ($info, $petugas) {
            $info = $this->kunciAktif($info);
            $info->update(['status' => 'diakhiri_awal', 'diakhiri_oleh' => $petugas->id, 'diakhiri_at' => now()]);
            $this->catat($info, 'akhiri_awal', $info->kategori, $petugas);

            return $info;
        });
    }

    private function kunciAktif(InformasiCuacaManual $info): InformasiCuacaManual
    {
        $baru = InformasiCuacaManual::whereKey($info->id)->lockForUpdate()->first();
        if (! $baru || $baru->status !== 'aktif' || $baru->berlaku_sampai->lte(now())) {
            throw ValidationException::withMessages(['kategori' => 'Informasi cuaca manual ini sudah tidak aktif.']);
        }

        return $baru;
    }

    private function gantikanManualDenganApi(): void
    {
        DB::transaction(function () {
            InformasiCuacaManual::where('status', 'aktif')->lockForUpdate()->get()->each(function (InformasiCuacaManual $info) {
                $info->update(['status' => 'digantikan_api', 'diakhiri_at' => now()]);
                $this->catat($info, 'nonaktif_api_pulih', $info->kategori, null);
            });
        });
    }

    /** $aktor null = aksi otomatis sistem. */
    private function catat(InformasiCuacaManual $info, string $aksi, ?string $sebelum, ?User $aktor = null): void
    {
        $info->riwayat()->create([
            'aksi' => $aksi,
            'kategori_sebelum' => $sebelum,
            'kategori_sesudah' => in_array($aksi, ['buat', 'ubah'], true) ? $info->kategori : null,
            'keterangan_sesudah' => $info->keterangan,
            'berlaku_sampai_sesudah' => $info->berlaku_sampai,
            'aktor_id' => $aktor?->id,
            'waktu_aksi' => now(),
        ]);
    }

    private function ambilDariApi(): ?array
    {
        $pakaiCache = ! app()->runningUnitTests();
        $ttl = (int) config('cuaca.cache_ttl', 300);
        $cooldown = (int) config('cuaca.fail_cooldown', 60);

        if ($pakaiCache && $ttl > 0 && ($segar = Cache::get(self::FRESH_KEY))) {
            return $segar;
        }
        if ($pakaiCache && $cooldown > 0 && Cache::has(self::FAIL_KEY)) {
            return null;
        }

        try {
            $res = Http::connectTimeout(2)->timeout(3)->get(config('cuaca.url'), [
                'latitude' => config('cuaca.lat'),
                'longitude' => config('cuaca.lon'),
                'elevation' => config('cuaca.elevation'),
                'current' => 'temperature_2m,precipitation,weather_code,wind_speed_10m,wind_gusts_10m',
                'hourly' => 'temperature_2m,precipitation_probability,weather_code',
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
                'forecast_days' => 4,
                'timezone' => 'Asia/Jakarta',
            ]);
        } catch (Throwable) {
            if ($pakaiCache && $cooldown > 0) {
                Cache::put(self::FAIL_KEY, true, $cooldown);
            }

            return null;
        }

        $c = $res->successful() ? $res->json('current') : null;
        if (! is_array($c)) {
            if ($pakaiCache && $cooldown > 0) {
                Cache::put(self::FAIL_KEY, true, $cooldown);
            }

            return null;
        }
        foreach (array_keys(self::UTAMA) as $kunci) {
            if (! isset($c[$kunci]) || ! is_numeric($c[$kunci])) {
                if ($pakaiCache && $cooldown > 0) {
                    Cache::put(self::FAIL_KEY, true, $cooldown);
                }

                return null; // respons tidak lengkap dianggap gagal, bukan ditebak
            }
        }

        $jam = substr((string) ($c['time'] ?? ''), 0, 13).':00';
        $hourlyTimes = $res->json('hourly.time') ?? [];
        $hourlyTemps = $res->json('hourly.temperature_2m') ?? [];
        $hourlyProbs = $res->json('hourly.precipitation_probability') ?? [];
        $hourlyCodes = $res->json('hourly.weather_code') ?? [];
        $idx = array_search($jam, $hourlyTimes, true);

        $mulaiJam = $idx === false ? 0 : $idx;
        $prakiraanJam = [];
        for ($i = $mulaiJam; $i < min(count($hourlyTimes), $mulaiJam + 24); $i++) {
            $kode = isset($hourlyCodes[$i]) ? (int) $hourlyCodes[$i] : null;
            $prakiraanJam[] = [
                'jam' => substr((string) $hourlyTimes[$i], 11, 5),
                'suhu' => $hourlyTemps[$i] ?? null,
                'peluang_hujan' => $hourlyProbs[$i] ?? null,
                'kondisi' => $kode !== null ? (self::KODE_WMO[$kode] ?? '-') : '-',
            ];
        }

        $dailyTimes = $res->json('daily.time') ?? [];
        $dailyCodes = $res->json('daily.weather_code') ?? [];
        $dailyMax = $res->json('daily.temperature_2m_max') ?? [];
        $dailyMin = $res->json('daily.temperature_2m_min') ?? [];
        $dailyProb = $res->json('daily.precipitation_probability_max') ?? [];
        $prakiraanHarian = [];
        for ($i = 1; $i < min(count($dailyTimes), 4); $i++) {
            $kode = isset($dailyCodes[$i]) ? (int) $dailyCodes[$i] : null;
            $prakiraanHarian[] = [
                'tanggal' => (string) $dailyTimes[$i],
                'suhu_min' => $dailyMin[$i] ?? null,
                'suhu_max' => $dailyMax[$i] ?? null,
                'peluang_hujan' => $dailyProb[$i] ?? null,
                'kondisi' => $kode !== null ? (self::KODE_WMO[$kode] ?? '-') : '-',
            ];
        }

        $hasil = [
            'precipitation' => $c['precipitation'],
            'wind_speed_10m' => $c['wind_speed_10m'],
            'weather_code' => (int) $c['weather_code'],
            'wind_gusts_10m' => $c['wind_gusts_10m'],
            'temperature_2m' => $c['temperature_2m'] ?? null,
            'precipitation_probability' => $idx === false ? null : ($hourlyProbs[$idx] ?? null),
            'prakiraan_jam' => $prakiraanJam,
            'prakiraan_harian' => $prakiraanHarian,
            'fetched_at' => now()->toIso8601String(),
        ];

        if ($pakaiCache && $ttl > 0) {
            Cache::put(self::FRESH_KEY, $hasil, $ttl);
            Cache::forget(self::FAIL_KEY);
        }

        return $hasil;
    }

    private function tampilkan(array $data): array
    {
        $utama = [];
        foreach (self::UTAMA as $kunci => [$label, $satuan, $konteks]) {
            $nilai = $kunci === 'weather_code'
                ? ($data[$kunci].' — '.(self::KODE_WMO[$data[$kunci]] ?? 'kode WMO tidak dikenal'))
                : $data[$kunci];
            $utama[] = compact('label', 'satuan', 'nilai', 'konteks');
        }

        $pendukung = [];
        foreach (self::PENDUKUNG as $kunci => [$label, $satuan]) {
            $pendukung[] = ['label' => $label, 'satuan' => $satuan, 'nilai' => $data[$kunci]];
        }

        return [
            'utama' => $utama,
            'pendukung' => $pendukung,
            'prakiraan_jam' => $data['prakiraan_jam'] ?? [],
            'prakiraan_harian' => $data['prakiraan_harian'] ?? [],
            'diperbarui' => $data['fetched_at'],
        ];
    }

    private function catatan(): array
    {
        return [
            'disclaimer' => 'Data prakiraan Open-Meteo untuk kawasan puncak (acuan titik koordinat '
                .config('cuaca.lat').', '.config('cuaca.lon').', elevasi '.config('cuaca.elevation').' m), '
                .'bukan pengukuran tiap titik jalur dan bukan peringatan dini resmi BMKG.',
            'catatan_klasifikasi' => 'Klasifikasi cuaca otomatis belum diterapkan dan menunggu validasi ambang batas keselamatan khusus Gunung Talang dari pengelola atau pihak meteorologi yang kompeten.',
        ];
    }
}
