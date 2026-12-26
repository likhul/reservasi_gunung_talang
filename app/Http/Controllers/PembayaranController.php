<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Services\KuotaService;
use App\Services\ReservasiExpiryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PembayaranController extends Controller
{
    public function __construct(
        private KuotaService $kuota,
        private ReservasiExpiryService $expiry,
    ) {}

    public function show(Request $request, Reservasi $reservasi)
    {
        $this->expiry->bersihkan();
        $reservasi->refresh()->load([
            'jalurNaik',
            'jalurTurun',
            'pembayaran' => fn ($q) => $q->orderBy('id'),
        ]);

        return view('pendaki.pembayaran.show', [
            'reservasi' => $reservasi,
            'isKetua' => $reservasi->pendaki_id === $request->user()->id,
        ]);
    }

    public function unggahBukti(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $data = $request->validate([
            'nominal' => ['required', 'numeric', 'min:1', 'max:999999999.99'],
            'bukti_transfer' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $this->expiry->bersihkan();

        $pathBukti = null;
        try {
            DB::transaction(function () use ($request, $reservasi, $data, &$pathBukti) {
                $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();

                if ($terkunci->status !== 'menunggu_pembayaran') {
                    throw ValidationException::withMessages([
                        'bukti_transfer' => 'Reservasi tidak berada pada status menunggu pembayaran.',
                    ]);
                }

                if (! $terkunci->batas_pembayaran_at || now()->gt($terkunci->batas_pembayaran_at)) {
                    throw ValidationException::withMessages([
                        'bukti_transfer' => 'Batas waktu pembayaran 24 jam telah berakhir.',
                    ]);
                }

                if ($terkunci->pembayaran()->whereIn('status', ['menunggu_verifikasi', 'diterima'])->exists()) {
                    throw ValidationException::withMessages([
                        'bukti_transfer' => 'Masih ada bukti pembayaran yang sedang menunggu verifikasi atau sudah diterima.',
                    ]);
                }

                $pathBukti = app(\App\Services\KompresiGambarService::class)
                    ->simpanPrivat($request->file('bukti_transfer'), 'bukti-transfer');

                $sekarang = now();
                $slotAwal = $terkunci->pembayaran()->where('status', 'menunggu_bukti')->latest('id')->first();

                if ($slotAwal) {
                    $slotAwal->update([
                        'nominal' => $data['nominal'],
                        'bukti_transfer' => $pathBukti,
                        'status' => 'menunggu_verifikasi',
                        'diunggah_at' => $sekarang,
                    ]);
                } else {
                    // Unggah ulang setelah ditolak: buat baris riwayat baru dengan batas_waktu asli (tanpa reset).
                    $terkunci->pembayaran()->create([
                        'nominal' => $data['nominal'],
                        'bukti_transfer' => $pathBukti,
                        'status' => 'menunggu_verifikasi',
                        'batas_waktu' => $terkunci->batas_pembayaran_at,
                        'diunggah_at' => $sekarang,
                    ]);
                }
            });
        } catch (Throwable $e) {
            if ($pathBukti) {
                Storage::disk('local')->delete($pathBukti);
            }
            throw $e;
        }

        return back()->with('success', 'Bukti transfer berhasil diunggah dan menunggu verifikasi petugas jalur naik.');
    }

    public function indexPetugas(Request $request)
    {
        $this->expiry->bersihkan();

        $jalurId = $request->user()->jalur_id;
        abort_unless($jalurId !== null, 403, 'Akun petugas belum ditugaskan pada jalur pendakian.');

        $antrean = Pembayaran::with(['reservasi.pendaki', 'reservasi.jalurNaik'])
            ->where('status', 'menunggu_verifikasi')
            ->whereHas('reservasi', fn ($q) => $q
                ->where('jalur_naik_id', $jalurId)
                ->where('status', 'menunggu_pembayaran'))
            ->orderBy('diunggah_at')
            ->paginate(15);

        return view('petugas.pembayaran.index', compact('antrean'));
    }

    public function verifikasi(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:terima,tolak'],
            'catatan_penolakan' => ['required_if:keputusan,tolak', 'nullable', 'string', 'max:1000'],
        ]);

        $petugas = $request->user();
        $dibatalkanLewatBatas = false;

        DB::transaction(function () use ($pembayaran, $data, $petugas, &$dibatalkanLewatBatas) {
            $reservasi = Reservasi::whereKey($pembayaran->reservasi_id)->lockForUpdate()->firstOrFail();
            abort_unless($petugas->isPetugas() && $petugas->jalur_id === $reservasi->jalur_naik_id, 403, 'Hanya petugas jalur naik yang dapat memverifikasi pembayaran ini.');

            $bayarTerkunci = Pembayaran::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();
            if ($bayarTerkunci->status !== 'menunggu_verifikasi' || $reservasi->status !== 'menunggu_pembayaran') {
                throw ValidationException::withMessages([
                    'keputusan' => 'Bukti pembayaran ini sudah diproses atau reservasi tidak menunggu pembayaran.',
                ]);
            }

            $sekarang = now();

            if ($data['keputusan'] === 'terima') {
                $bayarTerkunci->update([
                    'status' => 'diterima',
                    'diverifikasi_oleh' => $petugas->id,
                    'diverifikasi_at' => $sekarang,
                ]);

                $reservasi->update([
                    'status' => 'lunas',
                    'kode_pemesanan' => $this->kuota->buatKodePemesanan(),
                ]);

                return;
            }

            $bayarTerkunci->update([
                'status' => 'ditolak',
                'catatan_penolakan' => $data['catatan_penolakan'],
                'diverifikasi_oleh' => $petugas->id,
                'diverifikasi_at' => $sekarang,
            ]);

            // Jika ditolak setelah batas waktu 24 jam lewat, langsung batalkan tanpa kesempatan unggah ulang.
            if ($reservasi->batas_pembayaran_at && $sekarang->gt($reservasi->batas_pembayaran_at)) {
                $this->kuota->kembalikanKuota($reservasi, 'pembayaran_ditolak_lewat_batas');
                $dibatalkanLewatBatas = true;
            }
        });

        $pesan = match (true) {
            $data['keputusan'] === 'terima' => 'Pembayaran diterima. Status reservasi menjadi lunas dan kode pemesanan telah diterbitkan.',
            $dibatalkanLewatBatas => 'Pembayaran ditolak setelah batas 24 jam berakhir. Reservasi dibatalkan dan kuota dikembalikan.',
            default => 'Pembayaran ditolak. Ketua kelompok masih dapat mengunggah ulang bukti sebelum batas waktu asli habis.',
        };

        return back()->with('success', $pesan);
    }
}
