<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\CuacaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\JalurKuotaController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\ReservasiController;
use App\Http\Controllers\SosController;
use App\Http\Controllers\StatistikController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/panduan-pemesanan', [BerandaController::class, 'panduan'])->name('panduan.pemesanan');
Route::get('/jalur/{jalur}', [BerandaController::class, 'showJalur'])->name('jalur.show');
Route::get('/kalender-kuota', [BerandaController::class, 'kalenderKuota'])
    ->middleware('throttle:60,1')
    ->name('kalender.kuota');
Route::get('/cuaca', [CuacaController::class, 'publik'])->name('cuaca.publik');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [AuthController::class, 'formRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
    Route::get('/masuk', [AuthController::class, 'formLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/pos-talang/masuk', [AuthController::class, 'formLoginPetugas'])->name('petugas.login');
    Route::post('/pos-talang/masuk', [AuthController::class, 'loginPetugas'])->middleware('throttle:10,1');
});
Route::get('/pos-talang', fn () => auth()->check() && auth()->user()->isPetugas()
    ? redirect()->route('petugas.dashboard')
    : redirect()->route('petugas.login'));
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'peran:pendaki'])->prefix('pendaki')->name('pendaki.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'pendaki'])->name('dashboard');

    Route::get('/reservasi', [ReservasiController::class, 'indexPendaki'])->name('reservasi.index');
    Route::get('/reservasi/buat', [ReservasiController::class, 'create'])->name('reservasi.create');
    Route::post('/reservasi', [ReservasiController::class, 'store'])->name('reservasi.store');
    Route::get('/reservasi/{reservasi}', [ReservasiController::class, 'showPendaki'])
        ->middleware('reservasi.akses:lihat')
        ->name('reservasi.show');
    Route::get('/reservasi/{reservasi}/e-tiket', [ReservasiController::class, 'eTiket'])
        ->middleware('reservasi.akses:lihat')
        ->name('reservasi.etiket');
    Route::post('/reservasi/{reservasi}/dokumen', [ReservasiController::class, 'unggahUlangDokumen'])
        ->middleware('reservasi.akses:ketua')
        ->name('reservasi.dokumen.unggah');
    Route::post('/reservasi/{reservasi}/batal', [ReservasiController::class, 'ajukanPembatalan'])
        ->middleware('reservasi.akses:ketua')
        ->name('reservasi.batal');
    Route::post('/reservasi/{reservasi}/batal/tarik', [ReservasiController::class, 'tarikPembatalan'])
        ->middleware('reservasi.akses:ketua')
        ->name('reservasi.batal.tarik');

    Route::get('/reservasi/{reservasi}/pembayaran', [PembayaranController::class, 'show'])
        ->middleware('reservasi.akses:lihat')
        ->name('pembayaran.show');
    Route::post('/reservasi/{reservasi}/pembayaran', [PembayaranController::class, 'unggahBukti'])
        ->middleware('reservasi.akses:ketua')
        ->name('pembayaran.unggah');
    Route::post('/reservasi/{reservasi}/inventory', [InventoryController::class, 'simpanBarang'])
        ->middleware('reservasi.akses:ketua')
        ->name('inventory.simpan');

    Route::get('/reservasi/{reservasi}/sos', [SosController::class, 'showPendaki'])
        ->middleware('reservasi.akses:lihat')
        ->name('sos.show');
    Route::post('/reservasi/{reservasi}/sos', [SosController::class, 'kirim'])
        ->middleware('reservasi.akses:lihat')
        ->name('sos.kirim');
    Route::post('/sos/{laporan}/tidak-sengaja', [SosController::class, 'tandaiTidakSengaja'])
        ->name('sos.tidak-sengaja');

    Route::get('/anggota/cari', [ReservasiController::class, 'lookupAnggota'])
        ->middleware('throttle:30,1')
        ->name('anggota.lookup');
    Route::get('/kuota/cek', [ReservasiController::class, 'cekKuota'])
        ->middleware('throttle:60,1')
        ->name('kuota.cek');
});

Route::middleware(['auth', 'peran:petugas_pos'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'petugas'])->name('dashboard');
    Route::get('/scan-qr', [InventoryController::class, 'formScanQr'])->name('scan-qr.index');
    Route::get('/scan-qr/{kode_pemesanan}', [InventoryController::class, 'bukaDariQr'])->name('scan-qr.buka');
    Route::post('/scan-qr', [InventoryController::class, 'cariScanQr'])->name('scan-qr.cari');

    Route::get('/cuaca-manual', [CuacaController::class, 'index'])->name('cuaca.index');
    Route::post('/cuaca-manual', [CuacaController::class, 'store'])->name('cuaca.store');
    Route::put('/cuaca-manual/{informasi}', [CuacaController::class, 'update'])->name('cuaca.update');
    Route::post('/cuaca-manual/{informasi}/akhiri', [CuacaController::class, 'akhiri'])->name('cuaca.akhiri');

    Route::get('/kuota', [JalurKuotaController::class, 'index'])->name('kuota.index');
    Route::put('/kuota/{jalur}/default', [JalurKuotaController::class, 'updateDefault'])->name('kuota.default');
    Route::put('/kuota/{jalur}/tanggal', [JalurKuotaController::class, 'updateTanggal'])->name('kuota.tanggal');
    Route::put('/kuota/{jalur}/profil', [JalurKuotaController::class, 'updateProfil'])->name('kuota.profil');
    Route::post('/kuota/{jalur}/pengumuman', [JalurKuotaController::class, 'simpanPengumuman'])->name('kuota.pengumuman');
    Route::post('/pengumuman/{pengumuman}/akhiri', [JalurKuotaController::class, 'akhiriPengumuman'])->name('pengumuman.akhiri');

    Route::get('/reservasi', [ReservasiController::class, 'indexPetugas'])->name('reservasi.index');
    Route::get('/reservasi/{reservasi}', [ReservasiController::class, 'showPetugas'])
        ->middleware('reservasi.akses:lihat')
        ->name('reservasi.show');

    Route::get('/dokumen', [ReservasiController::class, 'indexDokumen'])->name('dokumen.index');
    Route::post('/dokumen/{reservasi}/verifikasi', [ReservasiController::class, 'verifikasiDokumen'])
        ->middleware('reservasi.akses:petugas_jalur_naik')
        ->name('dokumen.verifikasi');

    Route::get('/pembayaran', [PembayaranController::class, 'indexPetugas'])->name('pembayaran.index');
    Route::post('/pembayaran/{pembayaran}/verifikasi', [PembayaranController::class, 'verifikasi'])
        ->name('pembayaran.verifikasi');

    Route::get('/pembatalan', [ReservasiController::class, 'indexPembatalan'])->name('pembatalan.index');
    Route::post('/pembatalan/{reservasi}/putuskan', [ReservasiController::class, 'putuskanPembatalan'])
        ->middleware('reservasi.akses:petugas_jalur_naik')
        ->name('pembatalan.putuskan');

    Route::middleware('reservasi.akses:petugas_jalur_naik')->group(function () {
        Route::get('/reservasi/{reservasi}/checkin', [InventoryController::class, 'formCheckin'])->name('inventory.checkin');
        Route::post('/reservasi/{reservasi}/checkin/{anggota}', [InventoryController::class, 'checkinAnggota'])->name('inventory.checkin.anggota');
        Route::post('/reservasi/{reservasi}/tidak-hadir/{anggota}/kuota', [InventoryController::class, 'konfirmasiKuotaParsial'])->name('inventory.kuota-parsial');
        Route::post('/reservasi/{reservasi}/checkin-inventory', [InventoryController::class, 'verifikasiBerangkat'])->name('inventory.verifikasi-berangkat');
        Route::post('/reservasi/{reservasi}/item/{item}/koreksi-checkin', [InventoryController::class, 'koreksiCheckin'])->name('inventory.koreksi-checkin');
    });

    Route::middleware('reservasi.akses:lihat')->group(function () {
        Route::get('/reservasi/{reservasi}/checkout', [InventoryController::class, 'formCheckout'])->name('inventory.checkout');
        Route::post('/reservasi/{reservasi}/checkout/{anggota}', [InventoryController::class, 'checkoutAnggota'])->name('inventory.checkout.anggota');
        Route::post('/reservasi/{reservasi}/checkout-inventory', [InventoryController::class, 'evaluasiCheckout'])->name('inventory.evaluasi-checkout');
        Route::post('/reservasi/{reservasi}/item/{item}/koreksi-checkout', [InventoryController::class, 'koreksiCheckout'])->name('inventory.koreksi-checkout');
    });

    Route::get('/sos', [SosController::class, 'indexPetugas'])->name('sos.index');
    Route::get('/sos/polling', [SosController::class, 'polling'])->name('sos.polling');
    Route::get('/sos/{laporan}', [SosController::class, 'showPetugas'])->name('sos.show');
    Route::post('/sos/{laporan}/status', [SosController::class, 'ubahStatus'])->name('sos.status');

    Route::get('/statistik', [StatistikController::class, 'index'])->name('statistik.index');
});

Route::middleware(['auth', 'reservasi.akses:lihat'])->prefix('berkas')->name('berkas.')->group(function () {
    Route::get('/reservasi/{reservasi}/akta-nikah/{dokumen?}', [BerkasController::class, 'aktaNikah'])->name('akta-nikah');
    Route::get('/reservasi/{reservasi}/bukti-transfer/{pembayaran}', [BerkasController::class, 'buktiTransfer'])->name('bukti-transfer');
    Route::get('/reservasi/{reservasi}/identitas/{anggota}', [BerkasController::class, 'identitasAnggota'])->name('identitas-anggota');
});
