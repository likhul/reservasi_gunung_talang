<?php

namespace App\Http\Controllers;

use App\Models\Jalur;
use App\Models\LaporanDarurat;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Services\SosService;

class DashboardController extends Controller
{
    public function pendaki()
    {
        $user = auth()->user();

        $reservasiAktif = Reservasi::with(['jalurNaik', 'jalurTurun', 'inventoryLog'])
            ->whereIn('status', Reservasi::STATUS_AKTIF)
            ->where(fn ($q) => $q
                ->where('pendaki_id', $user->id)
                ->orWhereHas('anggota', fn ($a) => $a->where('user_id', $user->id)))
            ->orderBy('tanggal_pendakian')
            ->first();

        $hariIni = today();
        $jalurHariIni = Jalur::with('pengumumanAktif')->orderBy('id')->get()->each(function (Jalur $j) use ($hariIni) {
            $harian = $j->kuotaHarian()->whereDate('tanggal', $hariIni)->first();
            $efektif = $harian?->kuota_maksimal ?? $j->kuota_maksimal_per_hari;
            $terpakai = $harian?->kuota_terpakai ?? 0;

            $j->kuota_efektif_hari_ini = $efektif;
            $j->sisa_kuota_hari_ini = max(0, $efektif - $terpakai);
        });

        $reservasiTerbaru = Reservasi::with(['jalurNaik', 'jalurTurun'])
            ->where(fn ($q) => $q
                ->where('pendaki_id', $user->id)
                ->orWhereHas('anggota', fn ($a) => $a->where('user_id', $user->id)))
            ->latest('id')
            ->limit(5)
            ->get();

        return view('pendaki.dashboard', compact('user', 'reservasiAktif', 'jalurHariIni', 'reservasiTerbaru'));
    }

    public function petugas()
    {
        $user = auth()->user()->load('jalur');
        $jalurId = $user->jalur_id;

        $dokumenQuery = Reservasi::where('jalur_naik_id', $jalurId)
            ->where('status', 'menunggu_verifikasi_dokumen')
            ->whereHas('dokumen', fn ($q) => $q->where('status', 'menunggu_verifikasi'));

        $antrean = [
            'dokumen' => (clone $dokumenQuery)->count(),
            'dokumen_lewat_sla' => (clone $dokumenQuery)->where('dokumen_masuk_antrean_at', '<=', now()->subHours(24))->count(),
            'pembayaran' => Pembayaran::where('status', 'menunggu_verifikasi')
                ->whereHas('reservasi', fn ($q) => $q->where('jalur_naik_id', $jalurId)->where('status', 'menunggu_pembayaran'))
                ->count(),
            'pembatalan' => Reservasi::where('jalur_naik_id', $jalurId)
                ->where('status', 'menunggu_persetujuan_pembatalan')
                ->count(),
            'sos_aktif' => LaporanDarurat::whereIn('status', SosService::STATUS_AKTIF)->count(),
        ];

        $hariIni = today();
        $jalurHariIni = Jalur::with('pengumumanAktif')->whereKey($jalurId)->get()->each(function (Jalur $j) use ($hariIni) {
            $harian = $j->kuotaHarian()->whereDate('tanggal', $hariIni)->first();
            $efektif = $harian?->kuota_maksimal ?? $j->kuota_maksimal_per_hari;
            $terpakai = $harian?->kuota_terpakai ?? 0;

            $j->kuota_efektif_hari_ini = $efektif;
            $j->kuota_terpakai_hari_ini = $terpakai;
            $j->sisa_kuota_hari_ini = max(0, $efektif - $terpakai);
        });

        $terjadwalHariIni = Reservasi::where('jalur_naik_id', $jalurId)
            ->whereDate('tanggal_pendakian', $hariIni)
            ->whereIn('status', ['lunas', 'pendakian_aktif'])
            ->count();

        return view('petugas.dashboard', compact('user', 'antrean', 'jalurHariIni', 'terjadwalHariIni'));
    }
}
