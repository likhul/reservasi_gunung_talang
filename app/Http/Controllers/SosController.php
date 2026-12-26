<?php

namespace App\Http\Controllers;

use App\Models\LaporanDarurat;
use App\Models\Reservasi;
use App\Services\SosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SosController extends Controller
{
    public function __construct(private SosService $sos) {}

    public function showPendaki(Request $request, Reservasi $reservasi)
    {
        $user = $request->user();
        $anggota = $reservasi->anggota()->where('user_id', $user->id)->first();
        abort_unless($anggota !== null, 403, 'Anda bukan anggota rombongan pada reservasi ini.');

        $laporanAktif = LaporanDarurat::with(['riwayat' => fn ($q) => $q->with('aktor')->latest('waktu_aksi')->latest('id')])
            ->where('reservasi_id', $reservasi->id)
            ->where('pelapor_id', $user->id)
            ->whereIn('status', SosService::STATUS_AKTIF)
            ->first();

        $riwayatLaporan = LaporanDarurat::with(['riwayat' => fn ($q) => $q->with('aktor')->latest('waktu_aksi')->latest('id')])
            ->where('reservasi_id', $reservasi->id)
            ->where('pelapor_id', $user->id)
            ->latest('waktu_lapor')
            ->get();

        return view('pendaki.sos.show', compact('reservasi', 'anggota', 'laporanAktif', 'riwayatLaporan'));
    }

    public function kirim(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $data = $request->validate([
            'jenis_kejadian' => ['required', 'in:cedera,tersesat,cuaca_buruk,lainnya'],
            'keterangan' => ['required', 'string', 'max:2000'],
            'jumlah_korban' => ['required', 'integer', 'min:1', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'akurasi' => ['nullable', 'numeric', 'min:0'],
            'posisi_manual' => ['nullable', 'string', 'max:255'],
        ]);

        $hasil = $this->sos->kirimAtauPerbarui($reservasi, $request->user(), $data);

        $pesan = $hasil['baru']
            ? 'Laporan darurat (SOS) berhasil dikirim ke kedua basecamp.'
            : 'Pembaruan kondisi berhasil ditambahkan pada laporan SOS aktif Anda.';

        return back()->with('success', $pesan);
    }

    public function tandaiTidakSengaja(Request $request, LaporanDarurat $laporan): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->sos->tandaiTidakSengaja($laporan, $request->user(), $data['alasan'] ?? null);

        return back()->with('success', 'Laporan SOS telah ditandai sebagai tidak sengaja dan dicatat pada riwayat.');
    }

    public function indexPetugas(Request $request)
    {
        // Lintas kedua jalur: sengaja tanpa filter jalur_id petugas.
        $query = LaporanDarurat::with(['reservasi.jalurNaik', 'pelapor', 'ditanganiOleh'])
            ->orderByRaw("CASE WHEN status = 'selesai' THEN 1 ELSE 0 END")
            ->orderBy('waktu_lapor');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return view('petugas.sos.index', [
            'laporan' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function showPetugas(LaporanDarurat $laporan)
    {
        $laporan->load([
            'reservasi.jalurNaik',
            'reservasi.jalurTurun',
            'pelapor',
            'ditanganiOleh',
            'riwayat' => fn ($q) => $q->with('aktor')->latest('waktu_aksi')->latest('id'),
        ]);

        return view('petugas.sos.show', compact('laporan'));
    }

    public function ubahStatus(Request $request, LaporanDarurat $laporan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:diterima,ditangani,selesai'],
            'catatan_penanganan' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->sos->ubahStatusPetugas($laporan, $request->user(), $data['status'], $data['catatan_penanganan'] ?? null);

        return back()->with('success', 'Status laporan SOS berhasil diperbarui dan dicatat pada riwayat.');
    }

    public function polling(): JsonResponse
    {
        return response()->json($this->sos->ringkasanPolling());
    }
}
