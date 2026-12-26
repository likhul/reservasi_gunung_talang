<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservasi extends Model
{
    use HasFactory;

    protected $table = 'reservasi';

    protected $guarded = ['id'];

    public const STATUS_AKTIF = [
        'menunggu_verifikasi_dokumen', 'menunggu_pembayaran', 'lunas',
        'menunggu_persetujuan_pembatalan', 'pendakian_aktif',
    ];

    public const STATUS_NONAKTIF = ['selesai', 'dibatalkan'];

    protected function casts(): array
    {
        return [
            'tanggal_pendakian' => 'date',
            'dokumen_masuk_antrean_at' => 'datetime',
            'dokumen_diverifikasi_at' => 'datetime',
            'batas_unggah_ulang_dokumen' => 'datetime',
            'batas_pembayaran_at' => 'datetime',
            'checkin_at' => 'datetime',
            'checkout_at' => 'datetime',
            'kuota_dikembalikan_at' => 'datetime',
        ];
    }

    public function pendaki(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pendaki_id');
    }

    public function jalurNaik(): BelongsTo
    {
        return $this->belongsTo(Jalur::class, 'jalur_naik_id');
    }

    public function jalurTurun(): BelongsTo
    {
        return $this->belongsTo(Jalur::class, 'jalur_turun_id');
    }

    public function checkoutJalur(): BelongsTo
    {
        return $this->belongsTo(Jalur::class, 'checkout_jalur_id');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(AnggotaPendakian::class);
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenReservasi::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function pengajuanPembatalan(): HasMany
    {
        return $this->hasMany(PengajuanPembatalan::class);
    }

    public function inventoryLog(): HasOne
    {
        return $this->hasOne(InventoryLog::class);
    }

    public function laporanDarurat(): HasMany
    {
        return $this->hasMany(LaporanDarurat::class);
    }
}
