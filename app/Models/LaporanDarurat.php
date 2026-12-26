<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanDarurat extends Model
{
    protected $table = 'laporan_darurat';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_tidak_sengaja' => 'boolean',
            'waktu_lapor' => 'datetime',
            'direspon_pertama_at' => 'datetime',
            'pengingat_terakhir_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class);
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function ditanganiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatLaporanDarurat::class);
    }
}
