<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuota_harian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jalur_id')->constrained('jalur');
            $table->date('tanggal');
            $table->unsignedInteger('kuota_terpakai')->default(0);
            $table->unsignedInteger('kuota_maksimal')->nullable();
            $table->timestamps();
            $table->unique(['jalur_id', 'tanggal']);
        });

        Schema::create('reservasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaki_id')->constrained('users');
            $table->foreignId('jalur_naik_id')->constrained('jalur');
            $table->foreignId('jalur_turun_id')->constrained('jalur');
            $table->date('tanggal_pendakian');
            $table->unsignedInteger('jumlah_pendaki');
            $table->string('kode_bayar', 20)->nullable()->unique();
            $table->string('kode_pemesanan', 20)->nullable()->unique();
            $table->enum('status', [
                'menunggu_verifikasi_dokumen', 'menunggu_pembayaran', 'lunas',
                'menunggu_persetujuan_pembatalan', 'pendakian_aktif', 'selesai', 'dibatalkan',
            ]);
            $table->string('file_akta_nikah')->nullable();
            $table->timestamp('dokumen_masuk_antrean_at')->nullable();
            $table->foreignId('dokumen_diverifikasi_oleh')->nullable()->constrained('users');
            $table->timestamp('dokumen_diverifikasi_at')->nullable();
            $table->unsignedTinyInteger('jumlah_penolakan_dokumen')->default(0);
            $table->text('catatan_penolakan_dokumen')->nullable();
            $table->timestamp('batas_unggah_ulang_dokumen')->nullable();
            $table->timestamp('batas_pembayaran_at')->nullable();
            $table->timestamp('checkin_at')->nullable();
            $table->timestamp('checkout_at')->nullable();
            $table->foreignId('checkout_jalur_id')->nullable()->constrained('jalur');
            $table->timestamp('kuota_dikembalikan_at')->nullable();
            $table->unsignedInteger('kuota_dikembalikan_jumlah')->default(0);
            $table->string('alasan_pembatalan', 100)->nullable();
            $table->timestamps();
            $table->index(['jalur_naik_id', 'tanggal_pendakian', 'status']);
            $table->index(['tanggal_pendakian', 'status']);
            $table->index(['status', 'batas_unggah_ulang_dokumen']);
            $table->index(['status', 'batas_pembayaran_at']);
        });

        Schema::create('anggota_pendakian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->constrained('reservasi');
            $table->foreignId('user_id')->constrained('users');
            $table->string('nama', 100);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('kode_unik', 12);
            $table->boolean('is_ketua_kelompok')->default(false);
            $table->enum('status_kehadiran', ['belum_checkin', 'hadir', 'tidak_hadir', 'sudah_checkout'])->default('belum_checkin');
            $table->timestamp('checkin_at')->nullable();
            $table->foreignId('checkin_oleh')->nullable()->constrained('users');
            $table->timestamp('tidak_hadir_at')->nullable();
            $table->foreignId('tidak_hadir_oleh')->nullable()->constrained('users');
            $table->timestamp('kuota_dikembalikan_at')->nullable();
            $table->timestamp('checkout_at')->nullable();
            $table->foreignId('checkout_oleh')->nullable()->constrained('users');
            $table->foreignId('checkout_jalur_id')->nullable()->constrained('jalur');
            $table->timestamps();
            $table->unique(['reservasi_id', 'user_id']);
            $table->index(['user_id', 'reservasi_id']);
        });

        Schema::create('dokumen_reservasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->constrained('reservasi');
            $table->unsignedTinyInteger('percobaan_ke');
            $table->string('file_akta_nikah');
            $table->enum('status', ['menunggu_verifikasi', 'disetujui', 'ditolak', 'kedaluwarsa']);
            $table->dateTime('masuk_antrean_at');
            $table->timestamp('batas_unggah_ulang_at')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users');
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();
            $table->index(['reservasi_id', 'status']);
            $table->index(['status', 'batas_unggah_ulang_at']);
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->constrained('reservasi');
            $table->decimal('nominal', 12, 2)->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->enum('status', ['menunggu_bukti', 'menunggu_verifikasi', 'diterima', 'ditolak', 'kedaluwarsa']);
            $table->dateTime('batas_waktu');
            $table->timestamp('diunggah_at')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users');
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'batas_waktu']);
            $table->index(['reservasi_id', 'status']);
        });

        Schema::create('pengajuan_pembatalan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->constrained('reservasi');
            $table->foreignId('diajukan_oleh')->constrained('users');
            $table->enum('jenis', ['langsung_belum_lunas', 'permohonan_lunas']);
            $table->text('alasan_pengajuan')->nullable();
            $table->enum('status', ['selesai_otomatis', 'menunggu_persetujuan', 'disetujui', 'ditolak', 'ditarik_ketua']);
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users');
            $table->text('catatan_keputusan')->nullable();
            $table->dateTime('diajukan_at');
            $table->timestamp('diputuskan_at')->nullable();
            $table->timestamp('ditarik_at')->nullable();
            $table->timestamps();
            $table->index(['reservasi_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['pengajuan_pembatalan', 'pembayaran', 'dokumen_reservasi', 'anggota_pendakian', 'reservasi', 'kuota_harian'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
