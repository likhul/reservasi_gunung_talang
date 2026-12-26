<?php

namespace App\Http\Controllers;

use App\Models\InformasiCuacaManual;
use App\Models\RiwayatCuacaManual;
use App\Services\CuacaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CuacaController extends Controller
{
    public function __construct(private CuacaService $cuaca) {}

    public function publik()
    {
        return view('public.cuaca');
    }

    public function index()
    {
        $this->cuaca->kedaluwarsakan();

        return view('petugas.cuaca-manual', [
            'aktif' => $this->cuaca->manualAktif(),
            'riwayat' => RiwayatCuacaManual::with('aktor')->latest('waktu_aksi')->latest('id')->limit(30)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->cuaca->buat($this->validasi($request), $request->user());

        return back()->with('success', 'Informasi cuaca manual dibuat.');
    }

    public function update(Request $request, InformasiCuacaManual $informasi): RedirectResponse
    {
        $this->cuaca->ubah($informasi, $this->validasi($request), $request->user());

        return back()->with('success', 'Informasi cuaca manual diperbarui.');
    }

    public function akhiri(Request $request, InformasiCuacaManual $informasi): RedirectResponse
    {
        $this->cuaca->akhiri($informasi, $request->user());

        return back()->with('success', 'Informasi cuaca manual diakhiri.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'kategori' => ['required', 'in:Normal,Waspada,Peringatan'],
            'keterangan' => ['required', 'string', 'max:1000'],
            'durasi_jam' => ['required', 'integer', 'min:1', 'max:6'],
        ]);
    }
}
