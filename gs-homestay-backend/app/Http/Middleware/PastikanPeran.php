<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian pada rute:  ->middleware('role:admin')  atau  ->middleware('role:host,admin')
 * Nilai memakai istilah API: tamu | host | admin. Peran tidak cocok => 403.
 */
class PastikanPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $diizinkan = array_values(array_filter(array_map(
            fn (string $p) => Peran::tryFromApi($p),
            $peran
        )));

        $akun = $request->user();

        if ($akun === null || ! in_array($akun->peran, $diizinkan, true)) {
            return ApiResponse::error('Anda tidak memiliki akses.', 403);
        }

        return $next($request);
    }
}
