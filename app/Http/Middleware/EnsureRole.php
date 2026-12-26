<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /** Pemakaian: `peran:pendaki` atau `peran:petugas_pos`. */
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }
        abort_unless(in_array($user->role, $peran, true), 403, 'Anda tidak berhak mengakses halaman ini.');

        return $next($request);
    }
}
