<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;

class KompresiGambarService
{
    /**
     * Menyimpan berkas privat (akta nikah / bukti transfer) ke disk local,
     * dengan kompresi otomatis untuk file gambar agar hemat ruang dan cepat dibuka petugas.
     */
    public function simpanPrivat(UploadedFile $file, string $direktori): string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png'], true) || ! extension_loaded('gd')) {
            $path = $file->store($direktori, 'local');
            if ($path === false) {
                throw new \RuntimeException('Gagal menyimpan berkas unggahan.');
            }

            return $path;
        }

        try {
            $manager = ImageManager::gd();
            $image = $manager->read($file->getRealPath());
            $image->scaleDown(width: 1600, height: 1600);
            $encoded = $image->toJpeg(quality: 82);

            $path = trim($direktori, '/') . '/' . Str::random(40) . '.jpg';
            if (! Storage::disk('local')->put($path, (string) $encoded)) {
                throw new \RuntimeException('Gagal menyimpan berkas gambar terkompresi.');
            }

            return $path;
        } catch (\Throwable) {
            $path = $file->store($direktori, 'local');
            if ($path === false) {
                throw new \RuntimeException('Gagal menyimpan berkas unggahan.');
            }

            return $path;
        }
    }
}
