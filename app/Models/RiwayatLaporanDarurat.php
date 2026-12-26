<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatLaporanDarurat extends Model
{
    protected $table = 'riwayat_laporan_darurat';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['waktu_aksi' => 'datetime'];
    }

    public function laporanDarurat(): BelongsTo
    {
        return $this->belongsTo(LaporanDarurat::class);
    }

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_id');
    }
}
