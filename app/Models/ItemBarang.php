<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemBarang extends Model
{
    protected $table = 'item_barang';

    protected $guarded = ['id'];

    public function inventoryLog(): BelongsTo
    {
        return $this->belongsTo(InventoryLog::class);
    }

    public function riwayatKoreksi(): HasMany
    {
        return $this->hasMany(RiwayatKoreksiInventory::class);
    }
}
