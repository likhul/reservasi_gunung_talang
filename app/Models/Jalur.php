<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Jalur extends Model
{
    use HasFactory;

    protected $table = 'jalur';

    // shortcut: guarded id saja untuk model domain; ganti ke $fillable bila ada input langsung dari request.
    protected $guarded = ['id'];

    public function petugas(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function kuotaHarian(): HasMany
    {
        return $this->hasMany(KuotaHarian::class);
    }

    public function reservasiNaik(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'jalur_naik_id');
    }

    public function pengumuman(): HasMany
    {
        return $this->hasMany(PengumumanJalur::class);
    }

    public function pengumumanAktif(): HasOne
    {
        return $this->hasOne(PengumumanJalur::class)->where('aktif', true)->latestOfMany();
    }

    /** Kuota efektif = kuota_maksimal tanggal tsb bila ada, jika tidak default jalur; dikurangi kuota terpakai. */
    public function sisaKuota(CarbonInterface $tanggal): int
    {
        $harian = $this->kuotaHarian()->whereDate('tanggal', $tanggal)->first();

        return max(0, ($harian?->kuota_maksimal ?? $this->kuota_maksimal_per_hari) - ($harian?->kuota_terpakai ?? 0));
    }
}
