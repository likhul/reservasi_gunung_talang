<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests(); // tes tidak boleh menghubungi Open-Meteo sungguhan
    }

    /** Respons Open-Meteo minimal untuk Http::fake(). */
    protected function fakeOpenMeteoSukses(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response([
            'current' => [
                'time' => '2026-12-06T19:45', 'temperature_2m' => 11.5, 'precipitation' => 0.4,
                'weather_code' => 61, 'wind_speed_10m' => 18.2, 'wind_gusts_10m' => 31.0,
            ],
            'hourly' => ['time' => ['2026-12-06T19:00'], 'precipitation_probability' => [70]],
        ])]);
    }

    protected function fakeOpenMeteoGagal(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response('error', 500)]);
    }
}
