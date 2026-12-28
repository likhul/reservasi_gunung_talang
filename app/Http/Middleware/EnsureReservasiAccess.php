<?php

namespace App\Http\Middleware;

use App\Models\Reservasi;
use App\Services\SosService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Otorisasi per reservasi (parameter rute `{reservasi}`). Mode:
 * - `lihat` (default): ketua, anggota rombongan, atau petugas pos mana pun.
 * - `ketua`: hanya ketua kelompok (`reservasi.pendaki_id`).
 * - `petugas_jalur_naik`: petugas pos yang bertugas di jalur naik reservasi.
 */
class EnsureReservasiAccess
{
    public function handle(Request $request, Closure $next, string $mode = 'lihat'): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $reservasi = $request->route('reservasi');
        if (! $reservasi instanceof Reservasi) {
            $reservasi = Reservasi::findOrFail($reservasi);
        }

        $izin = match ($mode) {
            'lihat' => (
                $user->isPetugas() && (
                    $reservasi->jalur_naik_id === $user->jalur_id
                    || $reservasi->jalur_turun_id === $user->jalur_id
                    || $reservasi->laporanDarurat()->whereIn('status', SosService::STATUS_AKTIF)->exists()
                )
            )
                || $reservasi->pendaki_id === $user->id
                || $reservasi->anggota()->where('user_id', $user->id)->exists(),
            'ketua' => ! $user->isPetugas() && $reservasi->pendaki_id === $user->id,
            'petugas_jalur_naik' => $user->isPetugas() && $user->jalur_id === $reservasi->jalur_naik_id,
            default => false,
        };
        abort_unless($izin, 403, 'Anda tidak berhak mengakses reservasi ini.');

        return $next($request);
    }
}
