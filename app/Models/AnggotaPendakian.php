<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnggotaPendakian extends Model
{
    protected $table = 'anggota_pendakian';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_ketua_kelompok' => 'boolean',
            'checkin_at' => 'datetime',
            'tidak_hadir_at' => 'datetime',
            'kuota_dikembalikan_at' => 'datetime',
            'checkout_at' => 'datetime',
        ];
    }

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checkinOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checkin_oleh');
    }

    public function tidakHadirOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tidak_hadir_oleh');
    }

    public function checkoutOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checkout_oleh');
    }

    public function checkoutJalur(): BelongsTo
    {
        return $this->belongsTo(Jalur::class, 'checkout_jalur_id');
    }
}
