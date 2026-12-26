<?php

namespace Tests\Feature;

use App\Models\Jalur;
use App\Models\KuotaHarian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_publik_dapat_diakses_tanpa_login(): void
    {
        $this->fakeOpenMeteoSukses();

        $this->get('/')->assertOk()->assertSee('vendor/bootstrap/css/bootstrap.min.css');
    }

    public function test_beranda_menampilkan_jalur_dan_sisa_kuota_hari_ini(): void
    {
        $this->fakeOpenMeteoGagal();
        $biasa = Jalur::factory()->create(['nama_jalur' => 'Aia Batumbuk', 'kuota_maksimal_per_hari' => 100, 'deskripsi' => 'Tarif Rp 20.000, rekening 123']);
        $khusus = Jalur::factory()->create(['nama_jalur' => 'Bukik Bulek', 'kuota_maksimal_per_hari' => 100]);
        KuotaHarian::create(['jalur_id' => $khusus->id, 'tanggal' => today(), 'kuota_maksimal' => 500, 'kuota_terpakai' => 120]);
        KuotaHarian::create(['jalur_id' => $biasa->id, 'tanggal' => today(), 'kuota_terpakai' => 30]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Jalur Aia Batumbuk', '70', 'Tarif Rp 20.000, rekening 123'])
            ->assertSeeInOrder(['Jalur Bukik Bulek', '380'])
            ->assertSee('gt-kalender-kuota');

        $this->getJson(route('kalender.kuota', ['jalur_id' => $biasa->id, 'bulan' => today()->format('Y-m')]))
            ->assertOk()
            ->assertJsonPath('nama_jalur', 'Aia Batumbuk')
            ->assertJsonFragment([
                'tanggal' => today()->toDateString(),
                'efektif' => 100,
                'terpakai' => 30,
                'sisa' => 70,
            ]);

        $this->get(route('jalur.show', $biasa))->assertOk()
            ->assertSee('Jalur Aia Batumbuk')
            ->assertSee('Tarif Rp 20.000, rekening 123')
            ->assertSee('Jalur Bukik Bulek');
    }

    public function test_paginasi_memakai_bootstrap_lima_dan_partial_badge_status_konsisten(): void
    {
        $this->assertSame('pagination::bootstrap-5', Paginator::$defaultView);
        $this->assertFileExists(public_path('css/talang.css'));

        $this->assertStringContainsString('gt-badge-positif', view('partials.status-badge', ['status' => 'lunas'])->render());
        $this->assertStringContainsString('gt-badge-menunggu', view('partials.status-badge', ['status' => 'menunggu_pembayaran'])->render());
        $this->assertStringContainsString('gt-badge-aktif', view('partials.status-badge', ['status' => 'pendakian_aktif'])->render());
        $this->assertStringContainsString('gt-badge-darurat', view('partials.status-badge', ['status' => 'baru'])->render());
        $this->assertStringContainsString('gt-badge-kritis', view('partials.status-badge', ['status' => 'dibatalkan'])->render());
        $this->assertStringContainsString('gt-badge-netral', view('partials.status-badge', ['status' => 'tidak_hadir'])->render());
        $this->assertStringContainsString('gt-badge-menunggu', view('partials.status-badge', ['status' => 'Waspada', 'jenis' => 'cuaca_manual'])->render());
    }

    public function test_partial_ikon_empty_state_dan_stepper_merender_dengan_benar(): void
    {
        $this->assertStringContainsString('<svg', view('partials.icon', ['name' => 'sos'])->render());
        $this->assertStringContainsString('<svg', view('partials.icon', ['name' => 'hujan'])->render());

        $emptyHtml = view('partials.empty-state', [
            'judul' => 'Data kosong',
            'pesan' => 'Belum ada entri.',
            'ctaLabel' => 'Buat Baru',
            'ctaUrl' => '/contoh',
        ])->render();
        $this->assertStringContainsString('gt-empty-state', $emptyHtml);
        $this->assertStringContainsString('Buat Baru', $emptyHtml);

        $reservasiContoh = (object) [
            'status' => 'pendakian_aktif',
            'dokumen' => collect(['dummy']),
        ];
        $stepperHtml = view('partials.reservasi-stepper', [
            'reservasi' => $reservasiContoh,
        ])->render();
        $this->assertStringContainsString('gt-stepper', $stepperHtml);
        $this->assertStringContainsString('is-current', $stepperHtml);
        $this->assertStringContainsString('Verifikasi Dokumen', $stepperHtml);

        $css = file_get_contents(public_path('css/talang.css'));
        $this->assertStringContainsString('@keyframes gt-shimmer', $css);
        $this->assertStringContainsString('.gt-card-interactive', $css);
        $this->assertStringContainsString('.gt-sidebar.offcanvas-lg', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);

        $this->assertFileExists(public_path('js/ui-helpers.js'));
        $this->assertFileExists(public_path('fonts/plus-jakarta-sans-400.woff2'));
        $this->assertFileExists(public_path('fonts/plus-jakarta-sans-600.woff2'));
        $this->assertFileExists(public_path('fonts/plus-jakarta-sans-700.woff2'));
    }
}
