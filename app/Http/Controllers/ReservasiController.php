<?php

namespace App\Http\Controllers;

use App\Models\Jalur;
use App\Models\KuotaHarian;
use App\Models\Reservasi;
use App\Models\User;
use App\Services\KuotaService;
use App\Services\PembatalanService;
use App\Services\ReservasiExpiryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReservasiController extends Controller
{
    public function __construct(
        private KuotaService $kuota,
        private ReservasiExpiryService $expiry,
        private PembatalanService $pembatalan,
    ) {}

    public function indexPendaki(Request $request)
    {
        $this->expiry->bersihkan();

        $userId = $request->user()->id;
        $reservasi = Reservasi::with(['jalurNaik', 'jalurTurun', 'pendaki'])
            ->where(fn ($q) => $q
                ->where('pendaki_id', $userId)
                ->orWhereHas('anggota', fn ($a) => $a->where('user_id', $userId)))
            ->latest('id')
            ->paginate(15);

        return view('pendaki.reservasi.index', compact('reservasi'));
    }

    public function create(Request $request)
    {
        $jalur = Jalur::orderBy('id')->get();
        $ketua = $request->user();

        return view('pendaki.reservasi.create', compact('jalur', 'ketua'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jalur_naik_id' => ['required', 'integer', 'exists:jalur,id'],
            'jalur_turun_id' => ['required', 'integer', 'exists:jalur,id'],
            'tanggal_pendakian' => ['required', 'date', 'after_or_equal:today'],
            'anggota_kode_unik' => ['required', 'array', 'min:1', 'max:20'],
            'anggota_kode_unik.*' => ['nullable', 'string', 'max:12'],
            'file_akta_nikah' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'anggota_kode_unik.required' => 'Pendakian tidak dapat dilakukan sendiri. Tambahkan minimal 1 anggota rombongan (minimal 2 orang).',
            'anggota_kode_unik.min' => 'Pendakian tidak dapat dilakukan sendiri. Tambahkan minimal 1 anggota rombongan (minimal 2 orang).',
        ]);

        $reservasi = $this->kuota->pesan(
            $request->user(),
            $data,
            $request->file('file_akta_nikah'),
        );

        $pesan = $reservasi->status === 'menunggu_verifikasi_dokumen'
            ? 'Reservasi berhasil diajukan dan masuk antrean verifikasi akta nikah.'
            : "Reservasi berhasil diajukan. Kode bayar Anda: {$reservasi->kode_bayar}";

        return redirect()->route('pendaki.reservasi.show', $reservasi)->with('success', $pesan);
    }

    public function showPendaki(Request $request, Reservasi $reservasi)
    {
        $this->expiry->bersihkan();
        $reservasi->refresh()->load([
            'jalurNaik',
            'jalurTurun',
            'pendaki',
            'anggota.checkoutJalur',
            'anggota.user',
            'dokumen' => fn ($q) => $q->orderBy('percobaan_ke'),
            'pembayaran' => fn ($q) => $q->orderBy('id'),
            'pengajuanPembatalan' => fn ($q) => $q->latest('id'),
            'inventoryLog.item',
            'inventoryLog.riwayatKoreksi' => fn ($q) => $q->with(['itemBarang', 'dikoreksiOleh'])->latest('waktu_koreksi')->latest('id'),
        ]);

        return view('pendaki.reservasi.show', [
            'reservasi' => $reservasi,
            'isKetua' => $reservasi->pendaki_id === $request->user()->id,
        ]);
    }

    public function eTiket(Reservasi $reservasi)
    {
        if (! $reservasi->kode_pemesanan || ! in_array($reservasi->status, ['lunas', 'pendakian_aktif'], true)) {
            return redirect()->route('pendaki.reservasi.show', $reservasi)
                ->withErrors(['etiket' => 'E-Tiket hanya tersedia setelah reservasi berstatus lunas atau pendakian aktif.']);
        }

        $reservasi->load(['jalurNaik', 'jalurTurun', 'pendaki', 'anggota']);

        return view('pendaki.reservasi.etiket', compact('reservasi'));
    }

    /** Endpoint lookup Kode Unik Anggota: hanya mengembalikan nama, jenis_kelamin, dan kode_unik (tanpa PII lain). */
    public function lookupAnggota(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode_unik' => ['required', 'string', 'max:12'],
        ]);

        $kode = strtoupper(trim($data['kode_unik']));
        $user = User::where('role', User::ROLE_PENDAKI)
            ->where('kode_unik', $kode)
            ->first(['nama', 'jenis_kelamin', 'kode_unik']);

        if (! $user) {
            return response()->json(['message' => 'Kode Unik Anggota tidak ditemukan.'], 404);
        }

        return response()->json([
            'nama' => $user->nama,
            'jenis_kelamin' => $user->jenis_kelamin,
            'kode_unik' => $user->kode_unik,
        ]);
    }

    /** Endpoint pratinjau sisa kuota harian untuk formulir reservasi pendaki. */
    public function cekKuota(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jalur_id' => ['required', 'integer', 'exists:jalur,id'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $this->expiry->bersihkan();

        $jalur = Jalur::findOrFail((int) $data['jalur_id']);
        $kuota = KuotaHarian::where('jalur_id', $jalur->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->first();

        $efektif = (int) ($kuota?->kuota_maksimal ?? $jalur->kuota_maksimal_per_hari);
        $terpakai = (int) ($kuota?->kuota_terpakai ?? 0);

        return response()->json([
            'efektif' => $efektif,
            'terpakai' => $terpakai,
            'sisa' => max(0, $efektif - $terpakai),
        ]);
    }

    public function unggahUlangDokumen(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $request->validate([
            'file_akta_nikah' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $this->expiry->bersihkan();

        $pathBaru = null;
        try {
            DB::transaction(function () use ($request, $reservasi, &$pathBaru) {
                $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();

                if (
                    $terkunci->status !== 'menunggu_verifikasi_dokumen'
                    || $terkunci->jumlah_penolakan_dokumen !== 1
                    || ! $terkunci->batas_unggah_ulang_dokumen
                    || $terkunci->batas_unggah_ulang_dokumen->lt(now())
                    || $terkunci->dokumen()->where('status', 'menunggu_verifikasi')->exists()
                ) {
                    throw ValidationException::withMessages([
                        'file_akta_nikah' => 'Unggah ulang akta nikah tidak tersedia atau batas waktu 12 jam telah berakhir.',
                    ]);
                }

                $pathBaru = app(\App\Services\KompresiGambarService::class)
                    ->simpanPrivat($request->file('file_akta_nikah'), 'akta-nikah');

                $sekarang = now();
                $terkunci->dokumen()->create([
                    'percobaan_ke' => 2,
                    'file_akta_nikah' => $pathBaru,
                    'status' => 'menunggu_verifikasi',
                    'masuk_antrean_at' => $sekarang,
                ]);

                $terkunci->update([
                    'file_akta_nikah' => $pathBaru,
                    'dokumen_masuk_antrean_at' => $sekarang,
                    'batas_unggah_ulang_dokumen' => null,
                ]);
            });
        } catch (Throwable $e) {
            if ($pathBaru) {
                Storage::disk('local')->delete($pathBaru);
            }
            throw $e;
        }

        return back()->with('success', 'Akta nikah percobaan ke-2 berhasil diunggah dan masuk antrean verifikasi.');
    }

    public function ajukanPembatalan(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $data = $request->validate([
            'alasan_pengajuan' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->expiry->bersihkan();
        $pengajuan = $this->pembatalan->ajukan($reservasi, $request->user(), $data['alasan_pengajuan'] ?? null);

        $pesan = $pengajuan->jenis === 'langsung_belum_lunas'
            ? 'Reservasi berhasil dibatalkan dan kuota telah dikembalikan.'
            : 'Permohonan pembatalan reservasi lunas diajukan. Menunggu persetujuan petugas jalur naik.';

        return back()->with('success', $pesan);
    }

    public function tarikPembatalan(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $this->pembatalan->tarik($reservasi, $request->user());

        return back()->with('success', 'Permohonan pembatalan berhasil ditarik. Status reservasi kembali lunas.');
    }

    public function indexPetugas(Request $request)
    {
        $this->expiry->bersihkan();

        $jalurId = $request->user()->jalur_id;
        $query = Reservasi::with(['jalurNaik', 'jalurTurun', 'pendaki'])
            ->where(fn ($q) => $q
                ->where('jalur_naik_id', $jalurId)
                ->orWhere('jalur_turun_id', $jalurId))
            ->latest('id');

        if ($request->filled('jalur_naik_id')) {
            $query->where('jalur_naik_id', $request->integer('jalur_naik_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('tanggal_pendakian')) {
            $query->whereDate('tanggal_pendakian', $request->string('tanggal_pendakian'));
        }
        if ($request->filled('q')) {
            $cari = '%' . trim((string) $request->input('q')) . '%';
            $query->where(fn ($q) => $q
                ->where('kode_pemesanan', 'like', $cari)
                ->orWhere('kode_bayar', 'like', $cari)
                ->orWhereHas('pendaki', fn ($u) => $u->where('nama', 'like', $cari)));
        }

        return view('petugas.reservasi.index', [
            'reservasi' => $query->paginate(20)->withQueryString(),
            'jalurList' => Jalur::orderBy('id')->get(),
        ]);
    }

    public function showPetugas(Reservasi $reservasi)
    {
        $this->expiry->bersihkan();
        $reservasi->refresh()->load([
            'jalurNaik',
            'jalurTurun',
            'pendaki',
            'anggota.checkoutJalur',
            'anggota.user',
            'dokumen' => fn ($q) => $q->orderBy('percobaan_ke'),
            'pembayaran' => fn ($q) => $q->orderBy('id'),
            'pengajuanPembatalan' => fn ($q) => $q->latest('id'),
            'inventoryLog.item',
            'inventoryLog.riwayatKoreksi' => fn ($q) => $q->with(['itemBarang', 'dikoreksiOleh'])->latest('waktu_koreksi')->latest('id'),
        ]);

        return view('petugas.reservasi.show', compact('reservasi'));
    }

    public function indexDokumen(Request $request)
    {
        $this->expiry->bersihkan();

        $jalurId = $request->user()->jalur_id;
        abort_unless($jalurId !== null, 403, 'Akun petugas belum ditugaskan pada jalur pendakian.');

        $antrean = Reservasi::with(['pendaki', 'jalurNaik', 'dokumen' => fn ($q) => $q->orderBy('percobaan_ke')])
            ->where('jalur_naik_id', $jalurId)
            ->where('status', 'menunggu_verifikasi_dokumen')
            ->whereHas('dokumen', fn ($q) => $q->where('status', 'menunggu_verifikasi'))
            ->orderBy('dokumen_masuk_antrean_at')
            ->paginate(15);

        return view('petugas.dokumen.index', compact('antrean'));
    }

    public function verifikasiDokumen(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:setujui,tolak'],
            'catatan_penolakan' => ['required_if:keputusan,tolak', 'nullable', 'string', 'max:1000'],
        ]);

        $petugas = $request->user();

        DB::transaction(function () use ($reservasi, $data, $petugas) {
            $terkunci = Reservasi::whereKey($reservasi->id)->lockForUpdate()->firstOrFail();

            $dokumenAktif = $terkunci->dokumen()
                ->where('status', 'menunggu_verifikasi')
                ->latest('percobaan_ke')
                ->first();

            if ($terkunci->status !== 'menunggu_verifikasi_dokumen' || ! $dokumenAktif) {
                throw ValidationException::withMessages([
                    'keputusan' => 'Tidak ada berkas akta nikah yang menunggu verifikasi pada reservasi ini.',
                ]);
            }

            $sekarang = now();

            if ($data['keputusan'] === 'setujui') {
                $batasBayar = $sekarang->copy()->addHours(24);
                $kodeBayar = $this->kuota->buatKodeBayar();

                $dokumenAktif->update([
                    'status' => 'disetujui',
                    'diverifikasi_oleh' => $petugas->id,
                    'diverifikasi_at' => $sekarang,
                ]);

                $terkunci->update([
                    'status' => 'menunggu_pembayaran',
                    'kode_bayar' => $kodeBayar,
                    'batas_pembayaran_at' => $batasBayar,
                    'dokumen_diverifikasi_oleh' => $petugas->id,
                    'dokumen_diverifikasi_at' => $sekarang,
                    'batas_unggah_ulang_dokumen' => null,
                ]);

                $terkunci->pembayaran()->create([
                    'status' => 'menunggu_bukti',
                    'batas_waktu' => $batasBayar,
                ]);

                return;
            }

            $penolakanKe = $terkunci->jumlah_penolakan_dokumen + 1;
            $batasUlang = $penolakanKe === 1 ? $sekarang->copy()->addHours(12) : null;

            $dokumenAktif->update([
                'status' => 'ditolak',
                'catatan_penolakan' => $data['catatan_penolakan'],
                'batas_unggah_ulang_at' => $batasUlang,
                'diverifikasi_oleh' => $petugas->id,
                'diverifikasi_at' => $sekarang,
            ]);

            $terkunci->update([
                'jumlah_penolakan_dokumen' => $penolakanKe,
                'catatan_penolakan_dokumen' => $data['catatan_penolakan'],
                'dokumen_diverifikasi_oleh' => $petugas->id,
                'dokumen_diverifikasi_at' => $sekarang,
                'batas_unggah_ulang_dokumen' => $batasUlang,
            ]);

            if ($penolakanKe >= 2) {
                $this->kuota->kembalikanKuota($terkunci, 'dokumen_ditolak_2x');
            }
        });

        $pesan = $data['keputusan'] === 'setujui'
            ? 'Akta nikah disetujui. Kode bayar dan batas pembayaran 24 jam telah diterbitkan.'
            : 'Akta nikah ditolak dan status reservasi telah diperbarui.';

        return back()->with('success', $pesan);
    }

    public function indexPembatalan(Request $request)
    {
        $jalurId = $request->user()->jalur_id;
        abort_unless($jalurId !== null, 403, 'Akun petugas belum ditugaskan pada jalur pendakian.');

        $antrean = Reservasi::with(['pendaki', 'jalurNaik', 'pengajuanPembatalan' => fn ($q) => $q->latest('id')])
            ->where('jalur_naik_id', $jalurId)
            ->where('status', 'menunggu_persetujuan_pembatalan')
            ->latest('updated_at')
            ->paginate(15);

        return view('petugas.pembatalan.index', compact('antrean'));
    }

    public function putuskanPembatalan(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:setujui,tolak'],
            'catatan_keputusan' => ['nullable', 'string', 'max:1000'],
        ]);

        $setuju = $data['keputusan'] === 'setujui';
        $this->pembatalan->putuskan($reservasi, $request->user(), $setuju, $data['catatan_keputusan'] ?? null);

        $pesan = $setuju
            ? 'Permohonan pembatalan disetujui dan kuota telah dikembalikan. Pengembalian uang diproses di luar sistem.'
            : 'Permohonan pembatalan ditolak. Status reservasi kembali lunas.';

        return back()->with('success', $pesan);
    }
}
