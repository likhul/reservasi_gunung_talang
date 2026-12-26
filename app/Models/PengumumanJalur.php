<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengumumanJalur extends Model
{
    protected $table = 'pengumuman_jalur';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'diakhiri_at' => 'datetime',
        ];
    }

    public function jalur(): BelongsTo
    {
        return $this->belongsTo(Jalur::class);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function diakhiriOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diakhiri_oleh');
    }
}
