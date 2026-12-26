<?php

namespace App\Livewire\Petugas;

use App\Models\Jalur;
use App\Models\Reservasi;
use App\Services\ReservasiExpiryService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DaftarReservasi extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $jalur_naik_id = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $tanggal_pendakian = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['q', 'jalur_naik_id', 'status', 'tanggal_pendakian'], true)) {
            $this->resetPage();
        }
    }

    public function setJalur(string $jalurId): void
    {
        $this->jalur_naik_id = $jalurId;
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['q', 'jalur_naik_id', 'status', 'tanggal_pendakian']);
        $this->resetPage();
    }

    public function render(ReservasiExpiryService $expiry)
    {
        $expiry->bersihkan();

        $query = Reservasi::with(['jalurNaik', 'jalurTurun', 'pendaki'])->latest('id');

        if ($this->jalur_naik_id !== '') {
            $query->where('jalur_naik_id', (int) $this->jalur_naik_id);
        }
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }
        if ($this->tanggal_pendakian !== '') {
            $query->whereDate('tanggal_pendakian', $this->tanggal_pendakian);
        }
        if (trim($this->q) !== '') {
            $cari = '%' . trim($this->q) . '%';
            $query->where(fn ($q) => $q
                ->where('kode_pemesanan', 'like', $cari)
                ->orWhere('kode_bayar', 'like', $cari)
                ->orWhereHas('pendaki', fn ($u) => $u->where('nama', 'like', $cari)));
        }

        return view('livewire.petugas.daftar-reservasi', [
            'reservasi' => $query->paginate(20),
            'jalurList' => Jalur::orderBy('id')->get(),
        ]);
    }
}
