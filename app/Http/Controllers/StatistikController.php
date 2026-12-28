<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPendakian;
use App\Models\Jalur;
use App\Models\Reservasi;
use Illuminate\Http\Request;

class StatistikController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $tanggalMulai = $data['tanggal_mulai'] ?? today()->startOfMonth()->toDateString();
        $tanggalSelesai = $data['tanggal_selesai'] ?? today()->endOfMonth()->toDateString();

        $jalurList = Jalur::whereKey($request->user()->jalur_id)->get();

        $ringkasan = $jalurList->map(function (Jalur $jalur) use ($tanggalMulai, $tanggalSelesai) {
            $base = Reservasi::where('jalur_naik_id', $jalur->id)
                ->whereDate('tanggal_pendakian', '>=', $tanggalMulai)
                ->whereDate('tanggal_pendakian', '<=', $tanggalSelesai);

            $reservasiAktifSelesai = (clone $base)->whereNotIn('status', ['dibatalkan']);
            $reservasiSelesai = (clone $base)->where('status', 'selesai');
            $reservasiBatal = (clone $base)->where('status', 'dibatalkan');

            $pendakiHadir = AnggotaPendakian::whereIn('status_kehadiran', ['hadir', 'sudah_checkout'])
                ->whereHas('reservasi', fn ($q) => $q
                    ->where('jalur_naik_id', $jalur->id)
                    ->whereDate('tanggal_pendakian', '>=', $tanggalMulai)
                    ->whereDate('tanggal_pendakian', '<=', $tanggalSelesai)
                    ->whereIn('status', ['pendakian_aktif', 'selesai']))
                ->count();

            return [
                'jalur' => $jalur,
                'total_reservasi' => (clone $reservasiAktifSelesai)->count(),
                'total_pendaki_terdaftar' => (int) (clone $reservasiAktifSelesai)->sum('jumlah_pendaki'),
                'total_pendaki_hadir' => $pendakiHadir,
                'total_selesai' => (clone $reservasiSelesai)->count(),
                'total_dibatalkan' => (clone $reservasiBatal)->count(),
            ];
        });

        $total = [
            'total_reservasi' => $ringkasan->sum('total_reservasi'),
            'total_pendaki_terdaftar' => $ringkasan->sum('total_pendaki_terdaftar'),
            'total_pendaki_hadir' => $ringkasan->sum('total_pendaki_hadir'),
            'total_selesai' => $ringkasan->sum('total_selesai'),
            'total_dibatalkan' => $ringkasan->sum('total_dibatalkan'),
        ];

        return view('petugas.statistik.index', compact('tanggalMulai', 'tanggalSelesai', 'ringkasan', 'total'));
    }
}
