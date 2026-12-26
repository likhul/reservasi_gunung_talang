<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPendakian;
use App\Models\ItemBarang;
use App\Models\Reservasi;
use App\Services\InventoryService;
use App\Services\KuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(
        private InventoryService $inventory,
        private KuotaService $kuota,
    ) {}

    public function simpanBarang(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.nama_barang' => ['required', 'string', 'max:100'],
            'items.*.satuan' => ['required', 'string', 'max:30'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $this->inventory->simpanBarangKetua($reservasi, $request->user(), $data['items']);

        return back()->with('success', 'Daftar barang bawaan (Inventory Log) berhasil disimpan.');
    }

    public function formCheckin(Reservasi $reservasi)
    {
        $reservasi->load([
            'pendaki',
            'jalurNaik',
            'jalurTurun',
            'anggota',
            'inventoryLog.item',
            'inventoryLog.riwayatKoreksi' => fn ($q) => $q->with(['itemBarang', 'dikoreksiOleh'])->latest('waktu_koreksi')->latest('id'),
        ]);

        return view('petugas.inventory.checkin', compact('reservasi'));
    }

    public function checkinAnggota(Request $request, Reservasi $reservasi, AnggotaPendakian $anggota): RedirectResponse
    {
        $data = $request->validate([
            'status_kehadiran' => ['required', 'in:hadir,tidak_hadir'],
        ]);

        $this->inventory->prosesCheckinAnggota($reservasi, $anggota, $request->user(), $data['status_kehadiran']);

        $pesan = $data['status_kehadiran'] === 'hadir'
            ? "Check-in anggota {$anggota->nama} dicatat hadir."
            : "Anggota {$anggota->nama} dicatat tidak hadir. Kuota belum dikembalikan hingga dikonfirmasi.";

        return back()->with('success', $pesan);
    }

    public function konfirmasiKuotaParsial(Request $request, Reservasi $reservasi, AnggotaPendakian $anggota): RedirectResponse
    {
        $dikembalikan = $this->kuota->kembalikanKuotaParsialAnggota($reservasi, $anggota, $request->user());

        $pesan = $dikembalikan
            ? "Kuota parsial (1 slot) untuk anggota tidak hadir {$anggota->nama} berhasil dikembalikan."
            : "Kuota parsial untuk {$anggota->nama} sudah pernah dikembalikan sebelumnya.";

        return back()->with('success', $pesan);
    }

    public function verifikasiBerangkat(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $this->inventory->verifikasiBerangkat($reservasi, $request->user());

        return back()->with('success', 'Inventory Log keberangkatan telah diverifikasi.');
    }

    public function koreksiCheckin(Request $request, Reservasi $reservasi, ItemBarang $item): RedirectResponse
    {
        $data = $request->validate([
            'jumlah_setelah_koreksi' => ['required', 'integer', 'min:0', 'max:10000'],
            'satuan' => ['required', 'string', 'max:30'],
            'alasan' => ['required', 'string', 'max:1000'],
        ]);

        $this->inventory->koreksiItem(
            $reservasi,
            $item,
            $request->user(),
            'check_in',
            (int) $data['jumlah_setelah_koreksi'],
            $data['satuan'],
            $data['alasan'],
        );

        return back()->with('success', "Koreksi check-in untuk {$item->nama_barang} berhasil dicatat.");
    }

    public function formCheckout(Reservasi $reservasi)
    {
        $reservasi->load([
            'pendaki',
            'jalurNaik',
            'jalurTurun',
            'anggota.checkoutJalur',
            'inventoryLog.item',
            'inventoryLog.riwayatKoreksi' => fn ($q) => $q->with(['itemBarang', 'dikoreksiOleh'])->latest('waktu_koreksi')->latest('id'),
        ]);

        return view('petugas.inventory.checkout', compact('reservasi'));
    }

    public function checkoutAnggota(Request $request, Reservasi $reservasi, AnggotaPendakian $anggota): RedirectResponse
    {
        $this->inventory->prosesCheckoutAnggota($reservasi, $anggota, $request->user());

        return back()->with('success', "Check-out anggota {$anggota->nama} berhasil dicatat.");
    }

    public function evaluasiCheckout(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $data = $request->validate([
            'jumlah_turun' => ['nullable', 'array'],
            'jumlah_turun.*' => ['required', 'integer', 'min:0', 'max:10000'],
            'catatan_pelanggaran' => ['nullable', 'string', 'max:1000'],
        ]);

        $log = $this->inventory->evaluasiCheckoutInventory(
            $reservasi,
            $request->user(),
            $data['jumlah_turun'] ?? [],
            $data['catatan_pelanggaran'] ?? null,
        );

        $pesan = $log->status === 'patuh'
            ? 'Evaluasi Inventory Log check-out selesai: status PATUH.'
            : 'Evaluasi Inventory Log check-out selesai: status ADA SELISIH beserta catatan pelanggaran.';

        return back()->with('success', $pesan);
    }

    public function koreksiCheckout(Request $request, Reservasi $reservasi, ItemBarang $item): RedirectResponse
    {
        $data = $request->validate([
            'jumlah_setelah_koreksi' => ['required', 'integer', 'min:0', 'max:10000'],
            'satuan' => ['required', 'string', 'max:30'],
            'alasan' => ['required', 'string', 'max:1000'],
        ]);

        $this->inventory->koreksiItem(
            $reservasi,
            $item,
            $request->user(),
            'check_out',
            (int) $data['jumlah_setelah_koreksi'],
            $data['satuan'],
            $data['alasan'],
        );

        return back()->with('success', "Koreksi check-out untuk {$item->nama_barang} berhasil dicatat.");
    }

    public function formScanQr()
    {
        return view('petugas.scan-qr', ['reservasiPilihan' => null]);
    }

    public function bukaDariQr(Request $request, string $kode_pemesanan)
    {
        return $this->arahkanKodePemesanan($request, $kode_pemesanan);
    }

    public function cariScanQr(Request $request)
    {
        $data = $request->validate([
            'kode_pemesanan' => ['required', 'string', 'max:255'],
        ], [
            'kode_pemesanan.required' => 'Masukkan atau pindai Kode Pemesanan terlebih dahulu.',
        ]);

        return $this->arahkanKodePemesanan($request, $data['kode_pemesanan']);
    }

    private function arahkanKodePemesanan(Request $request, string $kodeMentah)
    {
        $mentah = trim($kodeMentah);
        if (preg_match('/(PMS-[A-Z0-9]+)/i', $mentah, $m)) {
            $kode = strtoupper($m[1]);
        } else {
            $kode = strtoupper($mentah);
        }

        $reservasi = Reservasi::with(['pendaki', 'jalurNaik', 'jalurTurun', 'anggota'])
            ->where('kode_pemesanan', $kode)
            ->first();

        if (! $reservasi) {
            return redirect()->route('petugas.scan-qr.index')->withInput(['kode_pemesanan' => $kode])->withErrors([
                'kode_pemesanan' => "Kode pemesanan {$kode} tidak ditemukan.",
            ]);
        }

        $petugas = $request->user();
        $adalahJalurNaik = $petugas->jalur_id === $reservasi->jalur_naik_id;

        if ($reservasi->status === 'lunas') {
            if (! $adalahJalurNaik) {
                return redirect()->route('petugas.scan-qr.index')->withInput(['kode_pemesanan' => $kode])->withErrors([
                    'kode_pemesanan' => "Reservasi #{$reservasi->id} ({$kode}) terdaftar pada Jalur {$reservasi->jalurNaik->nama_jalur}. Check-in hanya dapat dilakukan oleh petugas jalur naik.",
                ]);
            }

            return redirect()->route('petugas.inventory.checkin', $reservasi);
        }

        if ($reservasi->status === 'pendakian_aktif') {
            $adaBelumCheckin = $reservasi->anggota->contains('status_kehadiran', 'belum_checkin');
            if ($adalahJalurNaik && $adaBelumCheckin) {
                return view('petugas.scan-qr', ['reservasiPilihan' => $reservasi]);
            }

            return redirect()->route('petugas.inventory.checkout', $reservasi);
        }

        if ($reservasi->status === 'selesai') {
            return redirect()->route('petugas.reservasi.show', $reservasi);
        }

        return redirect()->route('petugas.scan-qr.index')->withInput(['kode_pemesanan' => $kode])->withErrors([
            'kode_pemesanan' => "Reservasi #{$reservasi->id} ({$kode}) saat ini berstatus " . str_replace('_', ' ', $reservasi->status) . ' sehingga belum dapat dilakukan check-in atau check-out.',
        ]);
    }
}
