<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryLog extends Model
{
    protected $table = 'inventory_logs';

    protected $guarded = ['id'];

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class);
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemBarang::class);
    }

    public function riwayatKoreksi(): HasMany
    {
        return $this->hasMany(RiwayatKoreksiInventory::class);
    }

    public function dicatatBerangkatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_berangkat_oleh');
    }

    public function dicatatKembaliOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_kembali_oleh');
    }
}
