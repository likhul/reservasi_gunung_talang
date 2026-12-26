<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->unique()->constrained('reservasi');
            $table->enum('status', ['diisi', 'terverifikasi_berangkat', 'patuh', 'ada_selisih']);
            $table->text('catatan_pelanggaran')->nullable();
            $table->foreignId('dicatat_berangkat_oleh')->nullable()->constrained('users');
            $table->foreignId('dicatat_kembali_oleh')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('item_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_log_id')->constrained('inventory_logs');
            $table->string('nama_barang', 100);
            $table->string('satuan', 30);
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('jumlah_turun')->nullable();
            $table->timestamps();
        });

        Schema::create('riwayat_koreksi_inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_log_id')->constrained('inventory_logs');
            $table->foreignId('item_barang_id')->constrained('item_barang');
            $table->enum('tahap', ['check_in', 'check_out']);
            $table->unsignedInteger('jumlah_awal');
            $table->unsignedInteger('jumlah_setelah_koreksi');
            $table->integer('selisih');
            $table->string('satuan', 30);
            $table->text('alasan');
            $table->foreignId('dikoreksi_oleh')->constrained('users');
            $table->dateTime('waktu_koreksi');
            $table->timestamps();
            // Nama eksplisit: nama otomatis melebihi batas 64 karakter MySQL.
            $table->index(['inventory_log_id', 'item_barang_id', 'waktu_koreksi'], 'riwayat_koreksi_log_item_waktu_index');
        });
    }

    public function down(): void
    {
        foreach (['riwayat_koreksi_inventory', 'item_barang', 'inventory_logs'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
