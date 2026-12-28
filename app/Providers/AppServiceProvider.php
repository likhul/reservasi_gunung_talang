<?php

namespace App\Providers;

use App\Services\CuacaService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (! env('DEBUGBAR_ENABLED', false)) {
            config(['debugbar.enabled' => false]);
        }
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        if (class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class) && ! env('DEBUGBAR_ENABLED', false)) {
            \Barryvdh\Debugbar\Facades\Debugbar::disable();
        }

        // Widget cuaca dipasang di landing, dasbor pendaki, dan dasbor petugas; data diambil hanya saat widget dirender.
        View::composer('partials.widget-cuaca', fn ($view) => $view->with('cuaca', app(CuacaService::class)->ambilCuacaSaatIni()));

        View::composer('layouts.app', function ($view) {
            $suhu = null;
            try {
                $cuaca = app(CuacaService::class)->ambilCuacaSaatIni();
                if (isset($cuaca['pendukung'][0]['nilai']) && $cuaca['pendukung'][0]['nilai'] !== null) {
                    $suhu = $cuaca['pendukung'][0]['nilai'] . ' ' . ($cuaca['pendukung'][0]['satuan'] ?? '°C');
                }
            } catch (\Throwable) {
                $suhu = null;
            }
            $view->with('suhuNavbar', $suhu);
        });
    }
}
