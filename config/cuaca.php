<?php

// Titik acuan kawasan puncak Gunung Talang (bukan pengukuran tiap titik jalur).
return [
    'url' => 'https://api.open-meteo.com/v1/forecast',
    'lat' => (float) env('CUACA_LAT', -0.97833),
    'lon' => (float) env('CUACA_LON', 100.67944),
    'elevation' => (float) env('CUACA_ELEVATION', 2597),
    'cache_ttl' => (int) env('CUACA_CACHE_TTL', 300),
    'fail_cooldown' => (int) env('CUACA_FAIL_COOLDOWN', 60),
];
