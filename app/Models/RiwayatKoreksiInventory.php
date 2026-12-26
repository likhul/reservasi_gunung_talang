<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatKoreksiInventory extends Model
{
    protected $table = 'riwayat_koreksi_inventory';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['waktu_koreksi' => 'datetime'];
    }

    public function inventoryLog(): BelongsTo
    {
        return $this->belongsTo(InventoryLog::class);
    }

    public function itemBarang(): BelongsTo
    {
        return $this->belongsTo(ItemBarang::class);
    }

    public function dikoreksiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikoreksi_oleh');
    }
}
