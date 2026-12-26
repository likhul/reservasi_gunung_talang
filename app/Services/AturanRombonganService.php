<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class AturanRombonganService
{
    /**
     * Resolve anggota dari database berdasarkan kode_unik (tidak mempercayai jenis_kelamin/jumlah dari form).
     * Ketua otomatis menjadi anggota ke-1.
     *
     * @param  array<int, string|null>  $kodeUnikTambahan
     * @return array{anggota: Collection<int, User>, wajib_akta_nikah: bool}
     */
    public function resolveAnggota(User $ketua, array $kodeUnikTambahan = []): array
    {
        if ($ketua->role !== User::ROLE_PENDAKI || ! $ketua->jenis_kelamin || ! $ketua->kode_unik) {
            throw ValidationException::withMessages([
                'anggota_kode_unik' => 'Akun ketua harus merupakan pendaki dengan data profil lengkap.',
            ]);
        }

        $kodeBersih = [];
        foreach ($kodeUnikTambahan as $kode) {
            $k = strtoupper(trim((string) $kode));
            if ($k === '') {
                continue;
            }
            if ($k === strtoupper($ketua->kode_unik)) {
                throw ValidationException::withMessages([
                    'anggota_kode_unik' => 'Ketua kelompok sudah otomatis menjadi anggota pertama dan tidak perlu dimasukkan lagi.',
                ]);
            }
            if (in_array($k, $kodeBersih, true)) {
                throw ValidationException::withMessages([
                    'anggota_kode_unik' => "Kode Unik Anggota {$k} dimasukkan lebih dari sekali dalam satu rombongan.",
                ]);
            }
            $kodeBersih[] = $k;
        }

        $anggota = collect([$ketua]);

        if ($kodeBersih !== []) {
            $ditemukan = User::where('role', User::ROLE_PENDAKI)
                ->whereIn('kode_unik', $kodeBersih)
                ->get()
                ->keyBy(fn (User $u) => strtoupper((string) $u->kode_unik));

            foreach ($kodeBersih as $k) {
                $user = $ditemukan->get($k);
                if (! $user || ! $user->jenis_kelamin) {
                    throw ValidationException::withMessages([
                        'anggota_kode_unik' => "Kode Unik Anggota {$k} tidak ditemukan atau profil pendaki belum lengkap.",
                    ]);
                }
                $anggota->push($user);
            }
        }

        if ($anggota->count() < 2) {
            throw ValidationException::withMessages([
                'anggota_kode_unik' => 'Pendakian tidak dapat dilakukan sendiri. Rombongan minimal terdiri dari 2 orang (ketua dan minimal 1 anggota).',
            ]);
        }

        return [
            'anggota' => $anggota,
            'wajib_akta_nikah' => $this->wajibAktaNikah($anggota),
        ];
    }

    /** Wajib akta nikah hanya untuk rombongan tepat 2 orang dengan jenis kelamin berbeda. */
    public function wajibAktaNikah(Collection $anggota): bool
    {
        return $anggota->count() === 2
            && $anggota[0]->jenis_kelamin !== $anggota[1]->jenis_kelamin;
    }
}
