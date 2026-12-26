<?php

use App\Services\ReservasiExpiryService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('reservasi:bersihkan-kedaluwarsa', function (ReservasiExpiryService $expiry) {
    $jumlah = $expiry->bersihkan();
    $this->info("Pembersihan selesai. {$jumlah} reservasi kedaluwarsa dibatalkan.");
})->purpose('Membatalkan reservasi kedaluwarsa (dokumen 12 jam / pembayaran 24 jam) dan mengembalikan kuota.');

Schedule::command('reservasi:bersihkan-kedaluwarsa')->everyFiveMinutes()->withoutOverlapping();
