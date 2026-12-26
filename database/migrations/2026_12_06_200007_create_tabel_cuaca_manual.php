<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('informasi_cuaca_manual', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', ['Normal', 'Waspada', 'Peringatan']);
            $table->text('keterangan');
            $table->enum('status', ['aktif', 'berakhir', 'diakhiri_awal', 'digantikan_api']);
            $table->dateTime('berlaku_mulai');
            $table->dateTime('berlaku_sampai');
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->foreignId('diubah_terakhir_oleh')->nullable()->constrained('users');
            $table->foreignId('diakhiri_oleh')->nullable()->constrained('users');
            $table->timestamp('diakhiri_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'berlaku_sampai']);
        });

        Schema::create('riwayat_cuaca_manual', function (Blueprint $table) {
            $table->id();
            $table->foreignId('informasi_cuaca_manual_id')->constrained('informasi_cuaca_manual');
            $table->enum('aksi', ['buat', 'ubah', 'akhiri_awal', 'nonaktif_api_pulih', 'kedaluwarsa']);
            $table->string('kategori_sebelum', 20)->nullable();
            $table->string('kategori_sesudah', 20)->nullable();
            $table->text('keterangan_sesudah')->nullable();
            $table->timestamp('berlaku_sampai_sesudah')->nullable();
            $table->foreignId('aktor_id')->nullable()->constrained('users');
            $table->dateTime('waktu_aksi');
            $table->timestamps();
            $table->index(['informasi_cuaca_manual_id', 'waktu_aksi'], 'riwayat_cuaca_info_waktu_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_cuaca_manual');
        Schema::dropIfExists('informasi_cuaca_manual');
    }
};
