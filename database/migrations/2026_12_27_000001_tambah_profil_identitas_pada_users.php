<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik', 30)->nullable()->change();
            $table->enum('kewarganegaraan', ['WNI', 'WNA'])->default('WNI')->after('nik');
            $table->string('jenis_identitas', 20)->nullable()->after('kewarganegaraan');
            $table->string('file_identitas', 255)->nullable()->after('jenis_identitas');
            $table->date('tanggal_lahir')->nullable()->after('jenis_kelamin');
            $table->string('no_hp_darurat', 20)->nullable()->after('no_hp');
            $table->string('alamat', 255)->nullable()->after('no_hp_darurat');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'kewarganegaraan',
                'jenis_identitas',
                'file_identitas',
                'tanggal_lahir',
                'no_hp_darurat',
                'alamat',
            ]);
            $table->char('nik', 16)->nullable()->change();
        });
    }
};
