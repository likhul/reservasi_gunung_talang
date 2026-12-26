<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenReservasi extends Model
{
    protected $table = 'dokumen_reservasi';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'masuk_antrean_at' => 'datetime',
            'batas_unggah_ulang_at' => 'datetime',
            'diverifikasi_at' => 'datetime',
        ];
    }

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class);
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
