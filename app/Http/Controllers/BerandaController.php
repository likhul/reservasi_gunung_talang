<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPendakian;
use App\Models\Jalur;
use App\Models\Reservasi;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    private const BULAN_ID = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index()
    {
        $hariIni = today();
        $jalur = Jalur::with('pengumumanAktif')->orderBy('id')->get()->each(function (Jalur $j) use ($hariIni) {
            $harian = $j->kuotaHarian()->whereDate('tanggal', $hariIni)->first();
            $efektif = $harian?->kuota_maksimal ?? $j->kuota_maksimal_per_hari;
            $terpakai = $harian?->kuota_terpakai ?? 0;

            $j->kuota_efektif_hari_ini = $efektif;
            $j->sisa_kuota_hari_ini = max(0, $efektif - $terpakai);
        });

        $kondisiPendakian = [
            'total_pendaki' => AnggotaPendakian::whereIn('status_kehadiran', ['hadir', 'sudah_checkout'])->count(),
            'sedang_mendaki' => AnggotaPendakian::where('status_kehadiran', 'hadir')
                ->whereHas('reservasi', fn ($q) => $q->where('status', 'pendakian_aktif'))
                ->count(),
            'wni' => AnggotaPendakian::whereIn('status_kehadiran', ['hadir', 'sudah_checkout'])
                ->whereHas('user', fn ($q) => $q->where('kewarganegaraan', 'WNI'))
                ->count(),
            'wna' => AnggotaPendakian::whereIn('status_kehadiran', ['hadir', 'sudah_checkout'])
                ->whereHas('user', fn ($q) => $q->where('kewarganegaraan', 'WNA'))
                ->count(),
        ];

        $cuaca = app(\App\Services\CuacaService::class)->ambilCuacaSaatIni();

        return view('public.landing', compact('jalur', 'kondisiPendakian', 'cuaca'));
    }

    public function panduan()
    {
        $pengumumanList = \App\Models\PengumumanJalur::with('jalur')
            ->latest('id')
            ->limit(20)
            ->get();

        return view('public.panduan', compact('pengumumanList'));
    }

    public function showJalur(Jalur $jalur)
    {
        $jalur->load('pengumumanAktif');
        $hariIni = today();
        $harian = $jalur->kuotaHarian()->whereDate('tanggal', $hariIni)->first();
        $efektif = (int) ($harian?->kuota_maksimal ?? $jalur->kuota_maksimal_per_hari);
        $terpakai = (int) ($harian?->kuota_terpakai ?? 0);

        $jalur->kuota_efektif_hari_ini = $efektif;
        $jalur->kuota_terpakai_hari_ini = $terpakai;
        $jalur->sisa_kuota_hari_ini = max(0, $efektif - $terpakai);

        $jalurLain = Jalur::whereKeyNot($jalur->id)->orderBy('id')->get();

        return view('public.jalur-show', compact('jalur', 'jalurLain'));
    }

    /** Endpoint publik agregat kuota bulanan per jalur (tanpa data pribadi pendaki). */
    public function kalenderKuota(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jalur_id' => ['required', 'integer', 'exists:jalur,id'],
            'bulan' => ['nullable', 'date_format:Y-m'],
        ]);

        $jalur = Jalur::findOrFail((int) $data['jalur_id']);
        $bulanIni = today()->startOfMonth();
        $batasMaks = $bulanIni->copy()->addMonths(3);

        $awal = ! empty($data['bulan'])
            ? Carbon::createFromFormat('Y-m', $data['bulan'])->startOfMonth()
            : $bulanIni->copy();

        if ($awal->lt($bulanIni)) {
            $awal = $bulanIni->copy();
        } elseif ($awal->gt($batasMaks)) {
            $awal = $batasMaks->copy();
        }

        $akhir = $awal->copy()->endOfMonth();
        $semuaJalur = Jalur::orderBy('id')->get();
        $tercatatSemua = \App\Models\KuotaHarian::whereIn('jalur_id', $semuaJalur->pluck('id'))
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->get()
            ->groupBy('jalur_id')
            ->map(fn ($items) => $items->keyBy(fn ($k) => $k->tanggal->toDateString()));
        $tercatat = $tercatatSemua->get($jalur->id, collect());

        $hariIni = today();
        $hari = [];
        for ($tgl = $awal->copy(); $tgl->lte($akhir); $tgl->addDay()) {
            $key = $tgl->toDateString();
            $row = $tercatat->get($key);
            $efektif = (int) ($row?->kuota_maksimal ?? $jalur->kuota_maksimal_per_hari);
            $terpakai = (int) ($row?->kuota_terpakai ?? 0);

            $lintasJalur = $semuaJalur->map(function (Jalur $j) use ($tercatatSemua, $key) {
                $r = $tercatatSemua->get($j->id)?->get($key);
                $ef = (int) ($r?->kuota_maksimal ?? $j->kuota_maksimal_per_hari);
                $tp = (int) ($r?->kuota_terpakai ?? 0);

                return [
                    'nama' => $j->nama_jalur,
                    'efektif' => $ef,
                    'sisa' => max(0, $ef - $tp),
                ];
            })->values()->all();

            $hari[] = [
                'tanggal' => $key,
                'angka' => $tgl->day,
                'lewat' => $tgl->lt($hariIni),
                'hari_ini' => $tgl->isSameDay($hariIni),
                'efektif' => $efektif,
                'terpakai' => $terpakai,
                'sisa' => max(0, $efektif - $terpakai),
                'lintas_jalur' => $lintasJalur,
            ];
        }

        return response()->json([
            'jalur_id' => $jalur->id,
            'nama_jalur' => $jalur->nama_jalur,
            'bulan' => $awal->format('Y-m'),
            'label_bulan' => self::BULAN_ID[$awal->month] . ' ' . $awal->year,
            'bisa_sebelum' => $awal->gt($bulanIni),
            'bisa_sesudah' => $awal->lt($batasMaks),
            'offset_senin' => $awal->dayOfWeekIso - 1, // 0 = Senin .. 6 = Minggu
            'hari' => $hari,
        ]);
    }
}
