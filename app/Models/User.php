<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PENDAKI = 'pendaki';

    public const ROLE_PETUGAS = 'petugas_pos';

    // role, jalur_id, kode_unik sengaja tidak mass-assignable: ditetapkan sistem, bukan input pengguna.
    protected $fillable = [
        'nama',
        'email',
        'nik',
        'kewarganegaraan',
        'jenis_identitas',
        'file_identitas',
        'no_hp',
        'no_hp_darurat',
        'alamat',
        'tanggal_lahir',
        'jenis_kelamin',
        'password_hash',
    ];

    protected $hidden = ['password_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'tanggal_lahir' => 'date',
            'password_hash' => 'hashed',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function jalur(): BelongsTo
    {
        return $this->belongsTo(Jalur::class);
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'pendaki_id');
    }

    public function keanggotaan(): HasMany
    {
        return $this->hasMany(AnggotaPendakian::class);
    }

    public function isPetugas(): bool
    {
        return $this->role === self::ROLE_PETUGAS;
    }

    /** Nomor identitas disamarkan untuk tampilan: hanya 4 karakter terakhir. */
    public function nikSamar(): ?string
    {
        if (! $this->nik) {
            return null;
        }
        $panjang = strlen($this->nik);

        return str_repeat('*', max(0, $panjang - 4)).substr($this->nik, -4);
    }
}
