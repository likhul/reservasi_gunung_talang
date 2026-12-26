<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// nama 255 -> 100, email 255 -> 150 sesuai docs/DATABASE.md. Unique index email dipertahankan.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['nama' => 100, 'email' => 150] as $kolom => $maks) {
            foreach (DB::table('users')->pluck($kolom) as $nilai) {
                if (mb_strlen($nilai) > $maks) {
                    throw new RuntimeException("users.$kolom berisi nilai lebih dari $maks karakter; dipersingkat manual dahulu agar tidak terpotong.");
                }
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('nama', 100)->change();
            $table->string('email', 150)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nama', 255)->change();
            $table->string('email', 255)->change();
        });
    }
};
