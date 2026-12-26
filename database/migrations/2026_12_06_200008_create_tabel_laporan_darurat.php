<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_darurat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->constrained('reservasi');
            $table->foreignId('pelapor_id')->constrained('users');
            $table->enum('jenis_kejadian', ['cedera', 'tersesat', 'cuaca_buruk', 'lainnya']);
            $table->text('keterangan');
            $table->unsignedInteger('jumlah_korban');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->float('akurasi')->nullable();
            $table->string('posisi_manual')->nullable();
            $table->enum('status', ['baru', 'diterima', 'ditangani', 'selesai']);
            $table->boolean('is_tidak_sengaja')->default(false);
            $table->text('catatan_penanganan')->nullable();
            $table->dateTime('waktu_lapor');
            $table->timestamp('direspon_pertama_at')->nullable();
            $table->timestamp('pengingat_terakhir_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->foreignId('ditangani_oleh')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['status', 'waktu_lapor']);
            $table->index(['reservasi_id', 'pelapor_id', 'status']);
        });

        Schema::create('riwayat_laporan_darurat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_darurat_id')->constrained('laporan_darurat');
            $table->foreignId('aktor_id')->constrained('users');
            $table->enum('aksi', ['kirim', 'pembaruan_pelapor', 'tandai_tidak_sengaja', 'terima', 'tangani', 'selesai', 'buka_kembali']);
            $table->string('status_sebelum', 30)->nullable();
            $table->string('status_sesudah', 30);
            $table->text('catatan')->nullable();
            $table->dateTime('waktu_aksi');
            $table->timestamps();
            $table->index(['laporan_darurat_id', 'waktu_aksi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_laporan_darurat');
        Schema::dropIfExists('laporan_darurat');
    }
};
