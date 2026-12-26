<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'nik')) {
                $table->char('nik', 16)->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'no_hp')) {
                $table->string('no_hp', 20)->nullable(); // wajib; diperketat di bawah
            }
            if (! Schema::hasColumn('users', 'jenis_kelamin')) {
                $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            }
            if (! Schema::hasColumn('users', 'kode_unik')) {
                $table->string('kode_unik', 12)->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['pendaki', 'petugas_pos'])->default('pendaki');
            }
            if (! Schema::hasColumn('users', 'jalur_id')) {
                $table->foreignId('jalur_id')->nullable()->constrained('jalur');
            }
        });

        // shortcut: baris lama tanpa no_hp dibiarkan NULL (tanpa isi palsu), kolom tetap nullable; tangani saat ada data nyata.
        if (! DB::table('users')->whereNull('no_hp')->exists()) {
            Schema::table('users', fn (Blueprint $table) => $table->string('no_hp', 20)->nullable(false)->change());
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'jalur_id')) {
                $table->dropConstrainedForeignId('jalur_id');
            }
            foreach (['nik', 'kode_unik'] as $kolom) {
                if (Schema::hasColumn('users', $kolom)) {
                    $table->dropUnique([$kolom]);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(array_values(array_filter(
                ['nik', 'no_hp', 'jenis_kelamin', 'kode_unik', 'role'],
                fn ($kolom) => Schema::hasColumn('users', $kolom)
            )));
        });
    }
};
