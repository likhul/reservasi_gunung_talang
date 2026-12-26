<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'peran' => \App\Http\Middleware\EnsureRole::class,
            'reservasi.akses' => \App\Http\Middleware\EnsureReservasiAccess::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->isPetugas()
            ? route('petugas.dashboard')
            : route('pendaki.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
