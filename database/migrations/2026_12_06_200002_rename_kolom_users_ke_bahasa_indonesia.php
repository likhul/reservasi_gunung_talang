<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kondisional: database utama sudah di-rename manual lewat phpMyAdmin, database baru/testing belum.
return new class extends Migration
{
    private const KOLOM = ['name' => 'nama', 'password' => 'password_hash'];

    public function up(): void
    {
        foreach (self::KOLOM as $lama => $baru) {
            if (Schema::hasColumn('users', $lama) && Schema::hasColumn('users', $baru)) {
                throw new RuntimeException("Kolom users.$lama dan users.$baru ada bersamaan; selesaikan manual agar data tidak tertimpa.");
            }
        }

        Schema::table('users', function (Blueprint $table) {
            foreach (self::KOLOM as $lama => $baru) {
                if (Schema::hasColumn('users', $lama)) {
                    $table->renameColumn($lama, $baru);
                }
            }
        });
    }

    // Mengembalikan ke skema bawaan Laravel (name, password), hanya bila kolom asal masih ada.
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (self::KOLOM as $lama => $baru) {
                if (Schema::hasColumn('users', $baru) && ! Schema::hasColumn('users', $lama)) {
                    $table->renameColumn($baru, $lama);
                }
            }
        });
    }
};
