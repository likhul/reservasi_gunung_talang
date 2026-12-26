<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jalur', function (Blueprint $table) {
            $table->string('lokasi_basecamp', 150)->nullable()->after('deskripsi');
            $table->string('estimasi_jam', 50)->nullable()->after('lokasi_basecamp');
            $table->unsignedTinyInteger('jumlah_pos')->nullable()->after('estimasi_jam');
            $table->string('tingkat_kesulitan', 50)->nullable()->after('jumlah_pos');
            $table->unsignedInteger('tarif_masuk')->nullable()->after('tingkat_kesulitan');
            $table->enum('status_operasional', ['buka', 'pembatasan', 'tutup_sementara'])
                ->default('buka')
                ->after('tarif_masuk');
        });

        Schema::create('pengumuman_jalur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jalur_id')->constrained('jalur');
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->enum('status_jalur', ['buka', 'pembatasan', 'tutup_sementara']);
            $table->string('judul', 150);
            $table->text('isi');
            $table->boolean('aktif')->default(true);
            $table->timestamp('diakhiri_at')->nullable();
            $table->foreignId('diakhiri_oleh')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['jalur_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman_jalur');

        Schema::table('jalur', function (Blueprint $table) {
            $table->dropColumn([
                'lokasi_basecamp',
                'estimasi_jam',
                'jumlah_pos',
                'tingkat_kesulitan',
                'tarif_masuk',
                'status_operasional',
            ]);
        });
    }
};
