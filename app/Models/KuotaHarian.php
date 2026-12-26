<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KuotaHarian extends Model
{
    protected $table = 'kuota_harian';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function jalur(): BelongsTo
    {
        return $this->belongsTo(Jalur::class);
    }
}
