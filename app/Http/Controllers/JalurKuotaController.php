<?php

namespace App\Http\Controllers;

use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\PengumumanJalur;
use App\Services\KuotaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JalurKuotaController extends Controller
{
    public function __construct(private KuotaService $kuota) {}

    public function index(Request $request)
    {
        $jalur = $request->user()->jalur;
        abort_unless($jalur !== null, 403, 'Akun petugas belum ditugaskan pada jalur pendakian.');

        $kuotaHarian = KuotaHarian::where('jalur_id', $jalur->id)
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->limit(60)
            ->get();

        $pengumumanAktif = $jalur->pengumumanAktif()->first();
        $riwayatPengumuman = $jalur->pengumuman()->with(['dibuatOleh', 'diakhiriOleh'])->latest('id')->limit(10)->get();

        return view('petugas.kuota', compact('jalur', 'kuotaHarian', 'pengumumanAktif', 'riwayatPengumuman'));
    }

    public function updateDefault(Request $request, Jalur $jalur): RedirectResponse
    {
        abort_unless($request->user()->jalur_id === $jalur->id, 403, 'Petugas hanya boleh mengelola kuota jalur tugasnya.');

        $data = $request->validate([
            'kuota_maksimal_per_hari' => ['required', 'integer', 'min:1', 'max:5000'],
        ]);

        $this->kuota->ubahKuotaDefault($jalur, (int) $data['kuota_maksimal_per_hari']);

        return back()->with('success', "Kuota default Jalur {$jalur->nama_jalur} berhasil diperbarui.");
    }

    public function updateTanggal(Request $request, Jalur $jalur): RedirectResponse
    {
        abort_unless($request->user()->jalur_id === $jalur->id, 403, 'Petugas hanya boleh mengelola kuota jalur tugasnya.');

        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'kuota_maksimal' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ]);

        $mulai = Carbon::parse($data['tanggal_mulai']);
        $selesai = isset($data['tanggal_selesai']) ? Carbon::parse($data['tanggal_selesai']) : $mulai->copy();

        if ($mulai->diffInDays($selesai) > 365) {
            return back()->withErrors(['tanggal_selesai' => 'Rentang tanggal maksimal 365 hari.'])->withInput();
        }

        $kuota = isset($data['kuota_maksimal']) && $data['kuota_maksimal'] !== ''
            ? (int) $data['kuota_maksimal']
            : null;

        $jumlahHari = $this->kuota->ubahKuotaTanggal($jalur, $mulai, $selesai, $kuota);

        return back()->with('success', "Kuota Jalur {$jalur->nama_jalur} berhasil diperbarui untuk {$jumlahHari} hari.");
    }

    public function updateProfil(Request $request, Jalur $jalur): RedirectResponse
    {
        abort_unless($request->user()->jalur_id === $jalur->id, 403, 'Petugas hanya boleh memperbarui profil jalur tugasnya.');

        $data = $request->validate([
            'lokasi_basecamp' => ['nullable', 'string', 'max:150'],
            'estimasi_jam' => ['nullable', 'string', 'max:50'],
            'jumlah_pos' => ['nullable', 'integer', 'min:1', 'max:20'],
            'tingkat_kesulitan' => ['nullable', 'string', 'max:50'],
            'tarif_masuk' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'deskripsi' => ['required', 'string', 'max:2000'],
        ]);

        $jalur->update($data);

        return back()->with('success', "Profil detail Jalur {$jalur->nama_jalur} berhasil disimpan.");
    }

    public function simpanPengumuman(Request $request, Jalur $jalur): RedirectResponse
    {
        abort_unless($request->user()->jalur_id === $jalur->id, 403, 'Petugas hanya boleh menerbitkan pengumuman jalur tugasnya.');

        $data = $request->validate([
            'status_jalur' => ['required', 'in:buka,pembatasan,tutup_sementara'],
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $jalur, $data) {
            $jalur->pengumuman()->where('aktif', true)->update([
                'aktif' => false,
                'diakhiri_at' => now(),
                'diakhiri_oleh' => $request->user()->id,
            ]);

            $jalur->pengumuman()->create([
                'dibuat_oleh' => $request->user()->id,
                'status_jalur' => $data['status_jalur'],
                'judul' => $data['judul'],
                'isi' => $data['isi'],
                'aktif' => true,
            ]);

            $jalur->update(['status_operasional' => $data['status_jalur']]);
        });

        return back()->with('success', "Status dan pengumuman Jalur {$jalur->nama_jalur} berhasil diterbitkan.");
    }

    public function akhiriPengumuman(Request $request, PengumumanJalur $pengumuman): RedirectResponse
    {
        abort_unless($request->user()->jalur_id === $pengumuman->jalur_id, 403, 'Petugas hanya boleh mengakhiri pengumuman jalur tugasnya.');

        DB::transaction(function () use ($request, $pengumuman) {
            $pengumuman->update([
                'aktif' => false,
                'diakhiri_at' => now(),
                'diakhiri_oleh' => $request->user()->id,
            ]);
            $pengumuman->jalur()->update(['status_operasional' => 'buka']);
        });

        return back()->with('success', 'Pengumuman diakhiri dan status jalur kembali menjadi buka.');
    }
}
