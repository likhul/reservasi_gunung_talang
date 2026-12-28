<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPendakian;
use App\Models\DokumenReservasi;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Menyajikan berkas privat dari disk local (storage/app/private) tanpa storage:link. */
class BerkasController extends Controller
{
    public function aktaNikah(Reservasi $reservasi, ?DokumenReservasi $dokumen = null): StreamedResponse
    {
        if ($dokumen) {
            abort_unless($dokumen->reservasi_id === $reservasi->id, 404);
            $path = $dokumen->file_akta_nikah;
        } else {
            $path = $reservasi->file_akta_nikah;
        }

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function buktiTransfer(Reservasi $reservasi, Pembayaran $pembayaran): StreamedResponse
    {
        abort_unless($pembayaran->reservasi_id === $reservasi->id, 404);
        $path = $pembayaran->bukti_transfer;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function identitasAnggota(Reservasi $reservasi, AnggotaPendakian $anggota): StreamedResponse
    {
        abort_unless(auth()->user()?->isPetugas(), 403);
        abort_unless($anggota->reservasi_id === $reservasi->id, 404);
        $path = $anggota->user?->file_identitas;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
