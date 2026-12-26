<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatCuacaManual extends Model
{
    protected $table = 'riwayat_cuaca_manual';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'berlaku_sampai_sesudah' => 'datetime',
            'waktu_aksi' => 'datetime',
        ];
    }

    public function informasiCuacaManual(): BelongsTo
    {
        return $this->belongsTo(InformasiCuacaManual::class);
    }

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_id');
    }
}
