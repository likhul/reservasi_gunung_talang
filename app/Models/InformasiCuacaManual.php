<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InformasiCuacaManual extends Model
{
    protected $table = 'informasi_cuaca_manual';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'berlaku_mulai' => 'datetime',
            'berlaku_sampai' => 'datetime',
            'diakhiri_at' => 'datetime',
        ];
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatCuacaManual::class);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function diubahTerakhirOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_terakhir_oleh');
    }

    public function diakhiriOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diakhiri_oleh');
    }
}
