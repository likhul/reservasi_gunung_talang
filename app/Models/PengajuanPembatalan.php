<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanPembatalan extends Model
{
    protected $table = 'pengajuan_pembatalan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'diajukan_at' => 'datetime',
            'diputuskan_at' => 'datetime',
            'ditarik_at' => 'datetime',
        ];
    }

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class);
    }

    public function diajukanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function diputuskanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}
